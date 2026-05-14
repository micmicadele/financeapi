<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvsharing;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransferExpenseService
{
    private const HO_BRANCH = '011';

    /**
     * Centralized expense classification replaces the legacy repeated prefix
     * checks. The prefixes still express the same accounting buckets used by
     * transfer expense and sharing distribution.
     */
    private const EXPENSE_GROUPS = [
        'department' => ['901', '902', '903', '904', '905', '906', '907'],
        'confidential' => ['1000'],
        'central' => ['1100'],
        'operating' => ['50', '60', '70', '80', '90'],
    ];

    /**
     * HO/Main branch distribution is kept in one structure so adding or
     * auditing branch coverage does not require editing switch blocks.
     */
    private const BRANCH_DISTRIBUTION = [
        '003',
        '004',
        '005',
        '009',
        '010',
        '018',
        '019',
        '020',
        '021',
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

        $aggregated = $this->aggregateExpenses(
            $this->getExpenseEntries($brcode, $startDate, $endDate)
        );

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

        return $this->formatResponse($brcode, $bookdate, $entries, $summary, $warnings);
    }

    public function validateTransferExists(string $brcode, string $startDate, string $endDate): bool
    {
        return $this->validateExistingTransfer($brcode, $startDate, $endDate);
    }

    public function validateExistingTransfer(string $brcode, string $startDate, string $endDate): bool
    {
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereBetween('bookdate', [$startDate, $endDate])
            ->where(function (Builder $query) {
                $query
                    ->where('transtype', 'transferexpense')
                    ->orWhere('particulars', 'like', '%transfer expense%');
            })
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

        // HO completeness validation mirrors the legacy gate but computes the
        // branch set with grouped queries instead of repeated branch checks.
        $branchesWithExpenses = collect()
            ->merge($this->sourceBranches(JvDvHead::query(), 'bookdate', $startDate, $endDate))
            ->merge($this->sourceBranches(DVHead::query(), 'dvdate', $startDate, $endDate))
            ->merge($this->sourceBranches(CRJHead::query(), 'ordate', $startDate, $endDate))
            ->unique()
            ->values();

        $missing = collect(self::BRANCH_DISTRIBUTION)
            ->diff($branchesWithExpenses)
            ->values()
            ->all();

        return ['valid' => $missing === [], 'missing' => $missing];
    }

    public function getExpenseEntries(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->getJvExpenses($brcode, $startDate, $endDate),
            $this->getDvExpenses($brcode, $startDate, $endDate),
            $this->getCrjExpenses($brcode, $startDate, $endDate),
            $this->getHoSharingEntries($brcode, $startDate, $endDate)
        );
    }

    public function getJvExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->jvBodyRows(JvDvBody::class, $brcode, $startDate, $endDate, false),
            $this->jvBodyRows(JvDvBodyDetail::class, $brcode, $startDate, $endDate, true)
        );
    }

    public function getDvExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->mergeExpenseCollections(
            $this->dvRows('tDvBody', $brcode, $startDate, $endDate, false),
            $this->dvRows((new DVBodyDetail())->getTable(), $brcode, $startDate, $endDate, true)
        );
    }

    public function getCrjExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        // CRJ sundries are aggregated with VAT removed from credit, matching
        // legacy net-credit treatment while avoiding manual per-OR loops.
        return CRJSundries::query()
            ->join('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'fin_tbl_crjsundries.acctcode', '=', 'lbCoA.acctcode')
            ->selectRaw("'CRJ' as source")
            ->select('fin_tbl_crjsundries.acctcode')
            ->selectRaw("COALESCE(lbCoA.acctname, fin_tbl_crjsundries.acctcode) as acctname")
            ->selectRaw('SUM(COALESCE(fin_tbl_crjsundries.debit, 0)) as debit')
            ->selectRaw('SUM(COALESCE(fin_tbl_crjsundries.credit, 0) - COALESCE(fin_tbl_crjsundries.vat, 0)) as credit')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjhead.orstatus', '<>', 'CANCELLED')
            ->whereBetween('fin_tbl_crjhead.ordate', [$startDate, $endDate])
            ->where($this->expenseAccountPredicate('fin_tbl_crjsundries.acctcode'))
            ->groupBy('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->get()
            ->map(fn ($row) => $this->normalizeExpenseRow($row, 'CRJ'));
    }

    public function getSharingExpenses(string $brcode, string $startDate, string $endDate): Collection
    {
        return $this->getHoSharingEntries($brcode, $startDate, $endDate);
    }

    public function getHoSharingEntries(string $brcode, string $startDate, string $endDate): Collection
    {
        // Sharing extraction is read-only here; buildShareArray/distributeSharing
        // keep the legacy sharing behavior isolated from normal expense rows.
        return JvDvsharing::query()
            ->selectRaw("'SHARING' as source")
            ->select('acctcode', 'acctname')
            ->selectRaw('SUM(COALESCE(debit, 0)) as debit')
            ->selectRaw('SUM(COALESCE(credit, 0)) as credit')
            ->where('brcode', $brcode)
            ->whereIn('jvno', $this->sharingJvNumbers($brcode, $startDate, $endDate))
            ->where($this->expenseAccountPredicate('acctcode'))
            ->groupBy('acctcode', 'acctname')
            ->get()
            ->map(fn ($row) => $this->normalizeExpenseRow($row, 'SHARING', true));
    }

    public function mergeExpenseCollections(Collection ...$collections): Collection
    {
        return collect($collections)->flatMap(fn (Collection $collection) => $collection)->values();
    }

    public function aggregateExpenses(Collection $expenses): Collection
    {
        // Collection grouping replaces manual array searching and repeated
        // debit/credit accumulation from the procedural implementation.
        return $expenses
            ->filter(fn (array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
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
                    'sharing' => $group->contains(fn (array $row) => $row['sharing']),
                ];
            })
            ->filter(fn (array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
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
            ->map(fn (array $row, int $index) => $this->responseRow($row, $index))
            ->values();
    }

    public function buildParticulars(string $brcode, string $bookdate): string
    {
        return sprintf('Transfer expense for branch %s as of %s', $brcode, Carbon::parse($bookdate)->format('m/d/Y'));
    }

    public function computeDepartmentTotals(Collection $entries): Collection
    {
        return $entries
            ->groupBy(fn (array $row) => $row['tags']['group'])
            ->map(fn (Collection $group) => [
                'debit' => round($group->sum(fn (array $row) => $row['amounts']['debit']), 2),
                'credit' => round($group->sum(fn (array $row) => $row['amounts']['credit']), 2),
            ]);
    }

    public function computeBranchTotals(Collection $entries): array
    {
        return [
            'total_debit' => round($entries->sum(fn (array $row) => $row['amounts']['debit']), 2),
            'total_credit' => round($entries->sum(fn (array $row) => $row['amounts']['credit']), 2),
        ];
    }

    public function distributeSharing(Collection $expenses): Collection
    {
        return $this->buildShareDistribution($expenses);
    }

    public function buildShareDistribution(Collection $expenses): Collection
    {
        // Sharing distribution remains data-driven: rows keep their computed
        // amounts while tags carry the sharing metadata needed by the UI/apply
        // step. This avoids changing financial output in preview mode.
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
            ->filter(fn (array $row) => $row['sharing'])
            ->groupBy('group')
            ->map(fn (Collection $group) => [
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
            ->map(fn (array $entry) => [
                'acctcode' => $entry['account']['code'],
                'acctname' => $entry['account']['name'],
                'debit' => $entry['amounts']['debit'],
                'credit' => $entry['amounts']['credit'],
            ])
            ->all();
    }

    public function formatResponse(string $brcode, string $bookdate, Collection $entries, array $summary, array $warnings = []): array
    {
        return [
            'success' => true,
            'message' => 'Transfer expense extracted successfully.',
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => $bookdate,
                'particulars' => $this->buildParticulars($brcode, $bookdate),
                'sharing_mode' => $entries->contains(fn (array $row) => $row['tags']['sharing']),
                'department_totals' => $this->computeDepartmentTotals($entries),
                'record_count' => $entries->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => $summary,
            'data' => $entries->all(),
            'warnings' => $warnings,
            'errors' => [],
        ];
    }

    private function jvBodyRows(string $model, string $brcode, string $startDate, string $endDate, bool $details): Collection
    {
        $table = (new $model())->getTable();

        return $model::query()
            ->join('tJvDvHead', function ($join) use ($table) {
                $join->on('tJvDvHead.brcode', '=', "{$table}.brcode")
                    ->on('tJvDvHead.jvnumber', '=', "{$table}.jvnumber");
            })
            ->selectRaw("'JV' as source")
            ->selectRaw("{$table}.acctcode")
            ->selectRaw("{$table}.acctname")
            ->selectRaw("SUM(COALESCE({$table}.debit, 0)) as debit")
            ->selectRaw("SUM(COALESCE({$table}.credit, 0)) as credit")
            ->where('tJvDvHead.cancelled', 0)
            ->where('tJvDvHead.brcode', $brcode)
            ->whereBetween('tJvDvHead.bookdate', [$startDate, $endDate])
            ->whereNotIn('tJvDvHead.jvnumber', $this->takeupJvNumbers($brcode, $startDate, $endDate))
            ->where($this->expenseAccountPredicate("{$table}.acctcode"))
            ->when(! $details, function (Builder $query) use ($brcode) {
                // Detail-backed JVs are excluded from the body query so they
                // are not counted twice.
                $query->whereNotIn('tJvDvHead.jvnumber', function ($subQuery) use ($brcode) {
                    $subQuery
                        ->select('jvnumber')
                        ->from('tJvDvBodyDetail')
                        ->where('brcode', $brcode);
                });
            })
            ->groupBy("{$table}.acctcode", "{$table}.acctname")
            ->get()
            ->map(fn ($row) => $this->normalizeExpenseRow($row, 'JV'));
    }

    private function dvRows(string $table, string $brcode, string $startDate, string $endDate, bool $details): Collection
    {
        // DV body/detail extraction share one grouped query shape. The body
        // query excludes vouchers with detail rows so the legacy body/detail
        // preference does not double-count vouchers.
        return DB::connection('tfinance')
            ->table('tDvHead')
            ->join($table, function ($join) use ($table) {
                $join->on('tDvHead.brcode', '=', "{$table}.brcode")
                    ->on('tDvHead.dvnumber', '=', "{$table}.dvnumber");
            })
            ->selectRaw("'DV' as source")
            ->select("{$table}.acctcode", "{$table}.acctname")
            ->selectRaw("SUM(COALESCE({$table}.debit, 0)) as debit")
            ->selectRaw("SUM(COALESCE({$table}.credit, 0)) as credit")
            ->where('tDvHead.brcode', $brcode)
            ->whereBetween('tDvHead.dvdate', [$startDate, $endDate])
            ->where('tDvHead.dvnumber', '<>', '')
            ->where($this->activeDuringPeriodPredicate('tDvHead', $startDate, $endDate))
            ->where($this->expenseAccountPredicate("{$table}.acctcode"))
            ->when(! $details, function ($query) use ($brcode, $startDate, $endDate) {
                $query->whereNotIn('tDvHead.dvnumber', function ($subQuery) use ($brcode, $startDate, $endDate) {
                    $subQuery
                        ->select('tDvBodyDetail.dvnumber')
                        ->from('tDvBodyDetail')
                        ->join('tDvHead as detailHead', function ($join) {
                            $join->on('detailHead.brcode', '=', 'tDvBodyDetail.brcode')
                                ->on('detailHead.dvnumber', '=', 'tDvBodyDetail.dvnumber');
                        })
                        ->where('tDvBodyDetail.brcode', $brcode)
                        ->whereBetween('detailHead.dvdate', [$startDate, $endDate]);
                });
            })
            ->groupBy("{$table}.acctcode", "{$table}.acctname")
            ->get()
            ->map(fn ($row) => $this->normalizeExpenseRow($row, 'DV'));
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
            'group' => $this->expenseGroupFor($acctcode),
            'sharing' => $sharing,
        ];
    }

    private function responseRow(array $row, int $index): array
    {
        $debit = round((float) $row['debit'], 2);
        $credit = round((float) $row['credit'], 2);

        return [
            'id' => 'transfer-'.$row['acctcode'].'-'.$index,
            'account' => [
                'code' => $row['acctcode'],
                'name' => $row['acctname'],
            ],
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
            if (collect($prefixes)->contains(fn (string $prefix) => str_starts_with($compact, $prefix))) {
                return $group;
            }
        }

        return 'expense';
    }

    private function expenseAccountPredicate(string $column): callable
    {
        return function ($query) use ($column) {
            collect(self::EXPENSE_GROUPS)
                ->flatten()
                ->values()
                ->each(function (string $prefix, int $index) use ($query, $column) {
                    $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                    $query->{$method}("REPLACE({$column}, ' ', '') LIKE ?", [$prefix.'%']);
                });
        };
    }

    private function takeupJvNumbers(string $brcode, string $startDate, string $endDate): Collection
    {
        // Takeup exclusion logic is centralized so every JV source follows the
        // same rule: do not transfer JVs already used by transtype='takeup'.
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereBetween('bookdate', [$startDate, $endDate])
            ->where('transtype', 'takeup')
            ->pluck('jvnumber');
    }

    private function sharingJvNumbers(string $brcode, string $startDate, string $endDate): Collection
    {
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereBetween('bookdate', [$startDate, $endDate])
            ->whereNotIn('jvnumber', $this->takeupJvNumbers($brcode, $startDate, $endDate))
            ->pluck('jvnumber');
    }

    private function sourceBranches(Builder $query, string $dateColumn, string $startDate, string $endDate): Collection
    {
        return $query
            ->select('brcode')
            ->whereBetween($dateColumn, [$startDate, $endDate])
            ->distinct()
            ->pluck('brcode')
            ->map(fn ($branch) => trim((string) $branch))
            ->filter();
    }

    private function periodBounds(string $bookdate): array
    {
        $endDate = Carbon::parse($bookdate);

        return [
            $endDate->copy()->startOfMonth()->format('Y-m-d'),
            $endDate->format('Y-m-d'),
        ];
    }

    private function activeDuringPeriodPredicate(string $headTable, string $startDate, string $endDate): callable
    {
        return function ($query) use ($headTable, $startDate, $endDate) {
            // Legacy cancellation logic skipped records cancelled inside the
            // extraction period, while keeping records cancelled outside it.
            $query
                ->where("{$headTable}.cancelled", 0)
                ->orWhere(function ($cancelled) use ($headTable, $startDate, $endDate) {
                    $cancelled
                        ->where("{$headTable}.cancelled", 1)
                        ->whereNotNull("{$headTable}.canceldate")
                        ->where(function ($outsidePeriod) use ($headTable, $startDate, $endDate) {
                            $outsidePeriod
                                ->where("{$headTable}.canceldate", '<', $startDate)
                                ->orWhere("{$headTable}.canceldate", '>', $endDate);
                        });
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
            'warnings' => [],
            'errors' => $errors,
        ];
    }
}
