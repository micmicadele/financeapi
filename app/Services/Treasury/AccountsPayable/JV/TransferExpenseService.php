<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvsharing;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransferExpenseService
{
    private const HO_BRANCH = '003';

    /**
     * These are the account prefixes used to classify transfer expenses.
     * Keeping them in one list avoids repeating the same prefix checks.
     */
    private const EXPENSE_GROUPS = [
        'department' => ['901', '902', '903', '904', '905', '906', '907'],
        'executive' => ['1000'],
        'central' => ['1100'],
    ];

    private const DEPARTMENT_CLEARING_ACCOUNTS = [
        '901 100',
        '902 100',
        '903 100',
        '904 100',
        '905 100',
        '906 100',
        '907 100',
    ];

    private const TAKEUP_CLEARING_ACCOUNTS = [
        ...self::DEPARTMENT_CLEARING_ACCOUNTS,
        '1000 000',
        '1100 000',
    ];

    public function extract(string $brcode, string $bookdate): array
    {
        $bookdate = Carbon::parse($bookdate)->format('Y-m-d');
        [$startDate, $endDate] = $this->periodBounds($bookdate);
        $warnings = [];

        if ($this->validateExistingTransfer($brcode, $startDate, $endDate)) {
            return $this->errorResponse(
                'Transfer expense has already been extracted for this branch and book date.',
                $brcode,
                $bookdate,
                ['transfer' => ['Existing transfer expense found.']]
            );
        }

        $completion = $this->validateBranchCompleteness($brcode, $startDate, $endDate);

        if (! $completion['valid']) {
            return $this->errorResponse(
                'Branch list is incomplete for transfer expense extraction.',
                $brcode,
                $bookdate,
                ['branches' => $completion['missing']]
            );
        }

        $expenseRows = $this->getExpenseEntries($brcode, $startDate, $endDate);
        $aggregated = $this->aggregateExpenses($expenseRows);

        if ($aggregated->isEmpty()) {
            return $this->errorResponse(
                'No transfer expense entries found.',
                $brcode,
                $bookdate,
                ['entries' => ['No JV, DV, CRJ, or sharing expenses matched the transfer rules.']]
            );
        }

        $entries = $this->buildPreviewRows($aggregated);
        $summary = $this->computeBranchTotals($entries);

        if (round(abs($summary['total_debit'] - $summary['total_credit']), 2) > 0) {
            $warnings[] = 'Transfer expense preview is not balanced.';
        }

        return $this->formatResponse(
            $brcode,
            $bookdate,
            $entries,
            $summary,
            $this->buildDetails($expenseRows),
            $warnings,
            $expenseRows
        );
    }

    public function validateTransferExists(string $brcode, string $startDate, string $endDate): bool
    {
        return $this->validateExistingTransfer($brcode, $startDate, $endDate);
    }

    public function validateExistingTransfer(string $brcode, string $startDate, string $endDate): bool
    {
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->where($this->monthYearPredicate('bookdate', $startDate))
            ->where('cancelled', 0)
            ->where('transtype', 'transfer')
            ->exists();
    }

    public function validateBranchCompletion(string $brcode, string $startDate, string $endDate): array
    {
        return $this->validateBranchCompleteness($brcode, $startDate, $endDate);
    }

    public function validateBranchCompleteness(string $brcode, string $startDate, string $endDate): array
    {
        if ($brcode !== self::HO_BRANCH) {
            return ['valid' => true, 'missing' => []];
        }

        $branchesWithExpenses = collect()
            ->merge($this->dvBranchesWithExpenses($startDate))
            ->merge($this->jvBranchesWithExpenses($startDate))
            ->unique()
            ->values();

        $transferredBranches = JvDvHead::query()
            ->select('brcode')
            ->where($this->monthYearPredicate('bookdate', $startDate))
            ->where('cancelled', 0)
            ->where('transtype', 'transfer')
            ->distinct()
            ->pluck('brcode')
            ->map(fn($branch) => trim((string) $branch))
            ->filter()
            ->values();

        return [
            'valid' => $transferredBranches->count() + 1 >= $branchesWithExpenses->count(),
            'missing' => [
                'compiled' => $branchesWithExpenses->implode(','),
                'required_count' => $branchesWithExpenses->count(),
                'completed_count_with_current_branch' => $transferredBranches->count() + 1,
            ],
        ];
    }

    public function getExpenseEntries(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->getJvExpenses($brcode, $startDate, $endDate),
            $this->getDvExpenses($brcode, $startDate, $endDate),
            $this->getCrjExpenses($brcode, $startDate, $endDate),
            $this->getHoSharingEntries($brcode, $startDate, $endDate),
            $this->getHoTakeupEntries($brcode, $startDate, $endDate)
        );
    }

    public function getJvExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->jvBodyRows($brcode, $startDate, ['901', '902', '903', '904', '905', '906'], 'JV-DEPARTMENT'),
            $this->jvBodyRows($brcode, $startDate, ['1000'], 'JV-EXECUTIVE'),
            $this->jvBodyRows($brcode, $startDate, ['1100'], 'JV-CENTRAL')
        );
    }

    public function getDvExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->dvRows($brcode, $startDate, ['901', '902', '903', '904', '905', '906', '907'], 'DV-DEPARTMENT'),
            $this->dvRows($brcode, $startDate, ['1000'], 'DV-EXECUTIVE'),
            $this->dvRows($brcode, $startDate, ['1100'], 'DV-CENTRAL')
        );
    }

    public function getCrjExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->crjRows($brcode, $startDate, ['901', '902', '903', '904', '905', '906', '907'], 'CRJ-DEPARTMENT'),
            $this->crjRows($brcode, $startDate, ['1000'], 'CRJ-EXECUTIVE'),
            $this->crjRows($brcode, $startDate, ['1100'], 'CRJ-CENTRAL')
        );
    }

    public function getSharingExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->getHoSharingEntries($brcode, $startDate, $endDate);
    }

    public function getHoSharingEntries(string $brcode, string $startDate, string $endDate): Collection
    {
        if ($brcode !== self::HO_BRANCH) {
            return collect();
        }

        return $this->mergeExpenseCollections(
            $this->hoSharingRows($startDate, ['901', '902', '903', '904', '905', '906', '907'], self::DEPARTMENT_CLEARING_ACCOUNTS),
            $this->hoSharingRows($startDate, ['1000'], ['1000 000']),
            $this->hoSharingRows($startDate, ['1100'], ['1100 000'])
        );
    }

    private function hoSharingRows(string $startDate, array $prefixes, array $excludedAccounts): Collection
    {
        $query = JvDvsharing::query()
            ->selectRaw("'SHARING' as source")
            ->select('acctcode', 'acctname')
            ->selectRaw('jvno as reference, source as source_branch, NULL as source_date')
            ->selectRaw('COALESCE(debit, 0) as debit')
            ->selectRaw('COALESCE(credit, 0) as credit')
            ->where('brcode', self::HO_BRANCH)
            ->whereRaw('LEFT(jvno, 7) = ?', [$this->periodJvPrefix($startDate)])
            ->where('source', '<>', self::HO_BRANCH);

        return JvDvsharing::applyCancelledFilter($query)
            ->whereNotIn('acctcode', $excludedAccounts)
            ->where($this->accountPrefixPredicate('acctcode', $prefixes, false))
            ->orderBy('acctcode')
            ->get()
            ->map(fn($row) => $this->normalizeExpenseRow($row, 'SHARING', true));
    }

    public function getHoTakeupEntries(string $brcode, string $startDate, string $endDate): Collection
    {
        if ($brcode !== self::HO_BRANCH) {
            return collect();
        }

        $table = (new JvDvBody())->getTable();

        return JvDvBody::query()
            ->leftJoin('tJvDvHead', function ($join) use ($table) {
                $join->on('tJvDvHead.brcode', '=', "{$table}.brcode")
                    ->on('tJvDvHead.jvnumber', '=', "{$table}.jvnumber");
            })
            ->selectRaw("'TAKEUP' as source")
            ->selectRaw("{$table}.acctcode")
            ->selectRaw("{$table}.acctname")
            ->selectRaw("tJvDvHead.jvnumber as reference, tJvDvHead.brcode as source_branch, tJvDvHead.bookdate as source_date")
            ->selectRaw("COALESCE({$table}.debit, 0) as debit")
            ->selectRaw("COALESCE({$table}.credit, 0) as credit")
            ->where('tJvDvHead.cancelled', 0)
            ->where("{$table}.cancelled", 0)
            ->where("{$table}.brcode", $brcode)
            ->where("{$table}.jvnumber", $this->periodJvPrefix($startDate) . '-05')
            ->whereNotIn("{$table}.acctcode", self::TAKEUP_CLEARING_ACCOUNTS)
            ->where($this->accountPrefixPredicate("{$table}.acctcode", ['901', '902', '903', '904', '905', '906', '907', '1000', '1100'], true))
            ->orderBy("{$table}.acctcode")
            ->get()
            ->map(fn($row) => $this->normalizeExpenseRow($row, 'TAKEUP', true));
    }

    public function mergeExpenseCollections(Collection ...$collections): Collection
    {
        return collect($collections)->flatMap(fn(Collection $collection) => $collection)->values();
    }

    public function aggregateExpenses(Collection $expenses): Collection
    {
        // Use collection grouping instead of repeated manual looping and totaling.
        return $expenses
            ->filter(fn(array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
            ->groupBy('acctcode')
            ->map(function (Collection $group) {
                $first = $group->first();

                return [
                    'acctcode' => $first['acctcode'],
                    'acctname' => $first['acctname'],
                    'debit' => round($group->sum('debit'), 2),
                    'credit' => round($group->sum('credit'), 2),
                    'source' => $group->pluck('source')->unique()->implode('+'),
                    'group' => $this->expenseGroupFor($first['acctcode']),
                    'sharing' => $group->contains(fn(array $row) => $row['sharing']),
                ];
            })
            ->filter(fn(array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
            ->sortBy('acctcode')
            ->values();
    }

    public function buildTransferEntries(Collection $expenses): Collection
    {
        return $this->buildPreviewRows($expenses);
    }

    public function buildPreviewRows(Collection $expenses): Collection
    {
        return $this->distributeSharing($expenses)
            ->map(fn(array $row, int $index) => $this->responseRow($row, $index))
            ->filter(fn(array $row) => $this->hasEntryAmount($row))
            ->values();
    }

    public function buildParticulars(string $brcode, string $bookdate): string
    {
        $period = Carbon::parse($bookdate)->format('F Y');

        if ($brcode == '003' || $brcode == '001') {
            return 'To transfer sharing of expenses for the month of ' . $period;
        }

        return 'To transfer Head Office expense to Main for the month of ' . $period;
    }

    public function computeDepartmentTotals(Collection $entries): Collection
    {
        return $entries
            ->groupBy(fn(array $row) => $row['tags']['group'])
            ->map(fn(Collection $group) => [
                'debit' => round($group->sum(fn(array $row) => $row['amounts']['debit']), 2),
                'credit' => round($group->sum(fn(array $row) => $row['amounts']['credit']), 2),
            ]);
    }

    public function computeBranchTotals(Collection $entries): array
    {
        return [
            'total_debit' => round($entries->sum(fn(array $row) => $row['amounts']['debit']), 2),
            'total_credit' => round($entries->sum(fn(array $row) => $row['amounts']['credit']), 2),
        ];
    }

    public function distributeSharing(Collection $expenses): Collection
    {
        return $this->buildShareDistribution($expenses);
    }

    public function buildShareDistribution(Collection $expenses): Collection
    {
        // Keep the computed amounts unchanged and store sharing
        //info separately for preview/apply handling.
        $shareArray = $this->buildShareArray($expenses);

        return $expenses->map(function (array $row) use ($shareArray) {
            return [
                ...$row,
                'share' => $shareArray->get($row['acctcode'], []),
            ];
        });
    }

    public function buildShareArray(Collection $expenses): Collection
    {
        return $expenses
            ->filter(fn(array $row) => $row['sharing'])
            ->groupBy('group')
            ->map(fn(Collection $group) => [
                'debit' => round($group->sum('debit'), 2),
                'credit' => round($group->sum('credit'), 2),
            ]);
    }

    public function buildJvEntries(Collection $entries): array
    {
        return $this->applyTransferEntries($entries);
    }

    public function applyTransferEntries(Collection $entries): array
    {
        return $entries
            ->filter(fn(array $entry) => $this->hasEntryAmount($entry))
            ->map(fn(array $entry) => [
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'debit' => $entry['amounts']['debit'],
                'credit' => $entry['amounts']['credit'],
            ])
            ->values()
            ->all();
    }

    private function hasEntryAmount(array $row): bool
    {
        $amounts = $row['amounts'] ?? $row;

        return (float) ($amounts['debit'] ?? 0) != 0.0
            || (float) ($amounts['credit'] ?? 0) != 0.0;
    }

    public function formatResponse(
        string $brcode,
        string $bookdate,
        Collection $entries,
        array $summary,
        Collection $details,
        array $warnings = [],
        ?Collection $sourceRows = null
    ): array
    {
        $rows = $entries->all();
        $particulars = $this->buildParticulars($brcode, $bookdate);

        return [
            'success' => true,
            'message' => 'Transfer expense extracted successfully.',
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => $bookdate,
                'particulars' => $particulars,
                'sharing_mode' => $entries->contains(fn(array $row) => $row['tags']['sharing']),
                'department_totals' => $this->computeDepartmentTotals($entries),
                'record_count' => $entries->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => $summary,
            'data' => $rows,
            'entries' => $rows,
            'preview_details' => ($sourceRows ?? collect())->values()->map(fn(array $row, int $index) => [
                ...$row,
                'id' => 'transfer-source-' . ($index + 1),
            ])->all(),
            'details' => $details->all(),
            'entryAccountDetails' => $details->all(),
            'transferTakeup' => 'transferexpense',
            'warnings' => $warnings,
            'errors' => [],
        ];
    }

    /**
     * Build JV detail rows from extracted expenses without collapsing to control accounts.
     */
    private function buildDetails(Collection $expenseRows): Collection
    {
        return $expenseRows
            ->groupBy('acctcode')
            ->map(function (Collection $group) {
                $first = $group->first();
                $debit = round($group->sum('debit'), 2);
                $credit = round($group->sum('credit'), 2);

                return [
                    'acctcode' => $first['acctcode'],
                    'acctname' => $first['acctname'],
                    'taxpayer' => '',
                    'tin' => '',
                    'particulars' => '',
                    'gross' => '',
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            })
            ->filter(fn(array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
            ->sortBy('acctcode')
            ->values()
            ->map(fn(array $row, int $index) => [
                'id' => 'transfer-expense-detail-' . ($index + 1),
                'acctcode' => $row['acctcode'],
                'acctname' => $row['acctname'],
                'taxpayer' => '',
                'tin' => '',
                'particulars' => '',
                'gross' => '',
                'debit' => $row['debit'],
                'credit' => $row['credit'],
            ]);
    }

    private function jvBodyRows(string $brcode, string $startDate, array $prefixes, string $source): Collection
    {
        $table = (new JvDvBody())->getTable();

        // Keep individual JV lines for review before Apply JV.
        return JvDvBody::query()
            ->leftJoin('tJvDvHead', function ($join) use ($table) {
                $join->on('tJvDvHead.brcode', '=', "{$table}.brcode")
                    ->on('tJvDvHead.jvnumber', '=', "{$table}.jvnumber");
            })
            ->selectRaw('? as source', [$source])
            ->selectRaw("{$table}.acctcode")
            ->selectRaw("{$table}.acctname")
            ->selectRaw("tJvDvHead.jvnumber as reference, tJvDvHead.brcode as source_branch, tJvDvHead.bookdate as source_date")
            ->selectRaw("COALESCE({$table}.debit, 0) as debit")
            ->selectRaw("COALESCE({$table}.credit, 0) as credit")
            ->where('tJvDvHead.cancelled', 0)
            ->where("{$table}.cancelled", 0)
            ->where('tJvDvHead.brcode', $brcode)
            ->where($this->monthYearPredicate('tJvDvHead.bookdate', $startDate))
            ->whereNotIn('tJvDvHead.jvnumber', $this->takeupJvNumbers($brcode, $startDate))
            ->where($this->accountPrefixPredicate("{$table}.acctcode", $prefixes, true))
            ->orderBy("{$table}.acctcode")
            ->get()
            ->map(fn($row) => $this->normalizeExpenseRow($row, $source));
    }

    private function dvRows(string $brcode, string $startDate, array $prefixes, string $source): Collection
    {
        $table = 'tDvBody';

        // Keep individual DV lines for review before Apply JV.
        return DB::connection('tfinance')
            ->table('tDvHead')
            ->leftJoin($table, function ($join) use ($table) {
                $join->on('tDvHead.brcode', '=', "{$table}.brcode")
                    ->on('tDvHead.dvnumber', '=', "{$table}.dvnumber");
            })
            ->selectRaw('? as source', [$source])
            ->select("{$table}.acctcode", "{$table}.acctname")
            ->selectRaw("tDvHead.dvnumber as reference, tDvHead.brcode as source_branch, tDvHead.dvdate as source_date")
            ->selectRaw("COALESCE({$table}.debit, 0) as debit")
            ->selectRaw("COALESCE({$table}.credit, 0) as credit")
            ->where('tDvHead.brcode', $brcode)
            ->where($this->monthYearPredicate('tDvHead.dvdate', $startDate))
            ->where($this->activeDvPredicate())
            ->where($this->accountPrefixPredicate("{$table}.acctcode", $prefixes, true))
            ->orderBy("{$table}.acctcode")
            ->get()
            ->map(fn($row) => $this->normalizeExpenseRow($row, $source));
    }

    private function crjRows(string $brcode, string $startDate, array $prefixes, string $source): Collection
    {
        // Keep individual CRJ lines for review before Apply JV.
        return DB::connection('tfinance')
            ->table('fin_tbl_crjsundries')
            ->leftJoin('fin_tbl_crjhead', function ($join) {
                $join->on('fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->on('fin_tbl_crjsundries.ornumber', '=', 'fin_tbl_crjhead.ornumber');
            })
            ->leftJoin('lbCoA', 'fin_tbl_crjsundries.acctcode', '=', 'lbCoA.acctcode')
            ->selectRaw('? as source', [$source])
            ->select('fin_tbl_crjsundries.acctcode')
            ->selectRaw('fin_tbl_crjhead.ornumber as reference, fin_tbl_crjhead.brcode as source_branch, fin_tbl_crjhead.ordate as source_date')
            ->selectRaw("COALESCE(lbCoA.acctname, fin_tbl_crjsundries.acctcode) as acctname")
            ->selectRaw('COALESCE(fin_tbl_crjsundries.debit, 0) as debit')
            ->selectRaw('COALESCE(fin_tbl_crjsundries.credit, 0) as credit')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjhead.orstatus', 'GOOD')
            ->where($this->monthYearPredicate('fin_tbl_crjhead.ordate', $startDate))
            ->where($this->accountPrefixPredicate('fin_tbl_crjsundries.acctcode', $prefixes, true))
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->get()
            ->map(fn($row) => $this->normalizeExpenseRow($row, $source));
    }

    private function normalizeExpenseRow(object $row, string $source, bool $sharing = false): array
    {
        $acctcode = trim((string) $row->acctcode);

        return [
            'acctcode' => $acctcode,
            'acctname' => trim((string) ($row->acctname ?: $acctcode)),
            'debit' => round((float) $row->debit, 2),
            'credit' => round((float) $row->credit, 2),
            'source' => $source,
            'reference' => trim((string) ($row->reference ?? '')),
            'source_branch' => trim((string) ($row->source_branch ?? '')),
            'source_date' => $row->source_date ? Carbon::parse($row->source_date)->format('Y-m-d') : '',
            'group' => $this->expenseGroupFor($acctcode),
            'sharing' => $sharing,
        ];
    }

    private function responseRow(array $row, int $index): array
    {
        $debit = round((float) $row['debit'], 2);
        $credit = round((float) $row['credit'], 2);

        return [
            'id' => 'transfer-' . $row['acctcode'] . '-' . $index,
            'branchCode' => '',
            'acctcode' => $row['acctcode'],
            'acctname' => $row['acctname'],
            'debit' => $debit,
            'credit' => $credit,
            'amounts' => [
                'debit' => $debit,
                'credit' => $credit,
                'formatted_debit' => $debit == 0.0 ? '' : number_format($debit, 2),
                'formatted_credit' => $credit == 0.0 ? '' : number_format($credit, 2),
            ],
            'tags' => [
                'source' => $row['source'],
                'group' => $row['group'],
                'sharing' => (bool) $row['sharing'],
                'transfer_type' => 'expense',
                'share' => $row['share'] ?? [],
            ],
        ];
    }

    private function expenseGroupFor(string $acctcode): string
    {
        $compact = str_replace(' ', '', $acctcode);

        foreach (self::EXPENSE_GROUPS as $group => $prefixes) {
            if (collect($prefixes)->contains(fn(string $prefix) => str_starts_with($compact, $prefix))) {
                return $group;
            }
        }

        return 'expense';
    }

    private function expenseAccountPredicate(string $column): callable
    {
        return $this->accountPrefixPredicate(
            $column,
            collect(self::EXPENSE_GROUPS)->flatten()->values()->all(),
            false
        );
    }

    private function accountPrefixPredicate(string $column, array $prefixes, bool $excludeTransferClearing): callable
    {
        return function ($query) use ($column, $prefixes, $excludeTransferClearing) {
            $query->where(function ($prefixQuery) use ($column, $prefixes) {
                foreach (array_values($prefixes) as $index => $prefix) {
                    $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                    $length = strlen($prefix);

                    $prefixQuery->{$method}("LEFT({$column}, {$length}) = ?", [$prefix]);
                }
            });

            if ($excludeTransferClearing) {
                $query->whereRaw("LEFT({$column}, 7) <> ?", ['901 420']);
            }
        };
    }

    private function takeupJvNumbers(string $brcode, string $startDate): Collection
    {
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->where($this->monthYearPredicate('bookdate', $startDate))
            ->where('cancelled', 0)
            ->where('transtype', 'takeup')
            ->pluck('jvnumber');
    }

    private function dvBranchesWithExpenses(string $startDate): Collection
    {
        return DB::connection('tfinance')
            ->table('tDvHead')
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })
            ->select('tDvHead.brcode')
            ->where('tDvHead.brcode', '<>', self::HO_BRANCH)
            ->where($this->monthYearPredicate('tDvHead.dvdate', $startDate))
            ->where($this->activeDvPredicate())
            ->where($this->expenseAccountPredicate('tDvBody.acctcode'))
            ->distinct()
            ->pluck('tDvHead.brcode')
            ->map(fn($branch) => trim((string) $branch))
            ->filter()
            ->values();
    }

    private function jvBranchesWithExpenses(string $startDate): Collection
    {
        return JvDvHead::query()
            ->leftJoin('tJvDvBody', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
            })
            ->select('tJvDvHead.brcode')
            ->where('tJvDvHead.brcode', '<>', self::HO_BRANCH)
            ->where('tJvDvHead.cancelled', 0)
            ->where('tJvDvBody.cancelled', 0)
            ->where($this->monthYearPredicate('tJvDvHead.bookdate', $startDate))
            ->where($this->expenseAccountPredicate('tJvDvBody.acctcode'))
            ->distinct()
            ->pluck('tJvDvHead.brcode')
            ->map(fn($branch) => trim((string) $branch))
            ->filter();
    }

    private function periodBounds(string $bookdate): array
    {
        $period = Carbon::parse($bookdate);

        return [
            $period->copy()->startOfMonth()->format('Y-m-d'),
            $period->copy()->endOfMonth()->format('Y-m-d'),
        ];
    }

    private function periodJvPrefix(string $startDate): string
    {
        return Carbon::parse($startDate)->format('Y-m');
    }

    private function monthYearPredicate(string $column, string $periodDate): callable
    {
        $period = Carbon::parse($periodDate);

        return function ($query) use ($column, $period) {
            $query
                ->whereRaw("MONTH({$column}) = ?", [$period->month])
                ->whereRaw("YEAR({$column}) = ?", [$period->year]);
        };
    }

    private function activeDvPredicate(): callable
    {
        return function ($query) {
            $query
                ->where('tDvHead.cancelled', 0)
                ->orWhere(function ($cancelled) {
                    $cancelled
                        ->where('tDvHead.jvnumber', '<>', '')
                        ->whereColumn('tDvHead.dvdate', '<', 'tDvHead.canceldate');
                });
        };
    }

    private function errorResponse(string $message, string $brcode, string $bookdate, array $errors): array
    {
        return [
            'success' => false,
            'message' => $message,
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => $bookdate,
                'sharing_mode' => false,
                'record_count' => 0,
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => 0,
                'total_credit' => 0,
            ],
            'data' => [],
            'entries' => [],
            'details' => [],
            'transferTakeup' => 'transferexpense',
            'warnings' => [],
            'errors' => $errors,
        ];
    }
}
