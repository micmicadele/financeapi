<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvsharing;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TakeUpSharingService
{
    private const HO_BRANCH = '003';

    private const MAIN_BRANCHES = ['003', '001'];

    private const LEGACY_BLOCKED_BRANCHES = ['004', '005'];

    private const BRANCH_COMPLETENESS_PERIOD_MONTH = 5;

    private const BRANCH_COMPLETENESS_PERIOD_YEAR = 2017;

    public function extract(string $brcode, string $bookdate, string $jvno, ?string $currentJvNo = null): array
    {
        $period = Carbon::parse($bookdate);
        $currentJvNo = trim((string) ($currentJvNo ?: $jvno));

        if (in_array($brcode, self::LEGACY_BLOCKED_BRANCHES, true)) {
            return $this->errorResponse(
                'Take Up Sharing is not available for this branch.',
                $brcode,
                $bookdate,
                $jvno,
                ['branch' => ['This action is only available for this branch.']]
            );
        }

        if ($this->previouslyExtracted($brcode, $period)) {
            return $this->errorResponse(
                'Previously extracted',
                $brcode,
                $bookdate,
                $jvno,
                ['takeup' => ['Previously extracted']]
            );
        }

        if ($brcode === self::HO_BRANCH) {
            $completion = $this->validateHoBranchCompletion($period);

            if (! $completion['valid']) {
                return $this->errorResponse(
                    "Incomplete list of branch as of yet\n\nCompiled: " . $completion['compiled'],
                    $brcode,
                    $bookdate,
                    $jvno,
                    ['branches' => $completion]
                );
            }
        }

        $sharingRows = $brcode === self::HO_BRANCH
            ? $this->headOfficeSharingRows($brcode, $jvno)
            : $this->branchSharingRows($brcode, $jvno);

        if ($sharingRows->isEmpty()) {
            return $this->errorResponse(
                'No Take Up Sharing entries found.',
                $brcode,
                $bookdate,
                $jvno,
                ['entries' => ['No sharing rows matched the Take Up Sharing rules.']]
            );
        }

        $entries = $this->buildTakeUpEntries($brcode, $sharingRows);

        $rows = $entries
            ->values()
            ->map(fn(array $row, int $index) => $this->responseRow($row, $index));
        $shareArray = $this->buildShareArray($brcode, $currentJvNo, $sharingRows);
        $details = $this->buildDetails($sharingRows);
        $particulars = $this->buildParticulars($brcode, $period);

        return [
            'success' => true,
            'message' => 'Take Up Sharing extracted successfully.',
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => Carbon::parse($bookdate)->format('Y-m-d'),
                'jvno' => $jvno,
                'particulars' => $particulars,
                'record_count' => $rows->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => round($rows->sum(fn(array $row) => $row['amounts']['debit']), 2),
                'total_credit' => round($rows->sum(fn(array $row) => $row['amounts']['credit']), 2),
            ],
            'data' => $rows->all(),
            'entries' => $rows->all(),
            'shareArray' => $shareArray->all(),
            'details' => $details->all(),
            'particulars' => $particulars,
            'transferTakeup' => 'takeup',
            'warnings' => [],
            'errors' => [],
        ];
    }

    private function previouslyExtracted(string $brcode, Carbon $period): bool
    {
        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereRaw('MONTH(bookdate) = ?', [$period->month])
            ->whereRaw('YEAR(bookdate) = ?', [$period->year])
            ->where('cancelled', 0)
            ->where('transtype', 'takeup')
            ->exists();
    }

    private function validateHoBranchCompletion(Carbon $period): array
    {
        $branchesWithExpenses = $this->compiledBranchesWithExpenses();

        $completedTransferCount = JvDvHead::query()
            ->whereRaw('MONTH(bookdate) = ?', [$period->month])
            ->whereRaw('YEAR(bookdate) = ?', [$period->year])
            ->where('cancelled', 0)
            ->where('transtype', 'transfer')
            ->distinct()
            ->count('brcode');

        $completedWithCurrentBranch = $completedTransferCount + 1;

        return [
            'valid' => $completedWithCurrentBranch >= $branchesWithExpenses['counter'],
            'compiled' => $branchesWithExpenses['compiled'],
            'required_count' => $branchesWithExpenses['counter'],
            'completed_count_with_current_branch' => $completedWithCurrentBranch,
        ];
    }

    private function compiledBranchesWithExpenses(): array
    {
        $compiled = '';
        $counter = 0;

        $this->branchesWithExpensesForCompletion()
            ->each(function (string $branch) use (&$compiled, &$counter) {

                // Keep the same branch-count behavior
                if (stripos($compiled, $branch) < 0) {
                    $counter++;

                    if ($compiled === '') {
                        $compiled = trim($branch);
                    }

                    $compiled .= ',' . trim($branch);
                }
            });

        if ($compiled === '') {
            $compiled = $this->branchesWithExpensesForCompletion()->implode(',');
        }

        return [
            'counter' => $counter,
            'compiled' => $compiled,
        ];
    }

    private function branchesWithExpensesForCompletion(): Collection
    {
        $dvBranches = DB::connection('tfinance')
            ->table('tDvHead')
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })
            ->select('tDvHead.brcode')
            ->whereRaw('MONTH(tDvHead.dvdate) = ?', [self::BRANCH_COMPLETENESS_PERIOD_MONTH])
            ->whereRaw('YEAR(tDvHead.dvdate) = ?', [self::BRANCH_COMPLETENESS_PERIOD_YEAR])
            ->where('tDvHead.cancelled', 0)
            ->where('tDvHead.brcode', '<>', self::HO_BRANCH)
            ->where($this->expenseAccountPredicate('tDvBody.acctcode'))
            ->distinct();

        $jvBranches = DB::connection('tfinance')
            ->table('tJvDvHead')
            ->leftJoin('tJvDvBody', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
            })
            ->select('tJvDvHead.brcode')
            ->where('tJvDvHead.brcode', '<>', self::HO_BRANCH)
            ->whereRaw('MONTH(tJvDvHead.bookdate) = ?', [self::BRANCH_COMPLETENESS_PERIOD_MONTH])
            ->whereRaw('YEAR(tJvDvHead.bookdate) = ?', [self::BRANCH_COMPLETENESS_PERIOD_YEAR])
            ->where('tJvDvHead.cancelled', 0)
            ->where('tJvDvBody.cancelled', 0)
            ->where($this->expenseAccountPredicate('tJvDvBody.acctcode'))
            ->distinct();

        return DB::connection('tfinance')
            ->query()
            ->fromSub($dvBranches->union($jvBranches), 'branches')
            ->select('brcode')
            ->distinct()
            ->orderBy('brcode')
            ->pluck('brcode')
            ->map(fn($branch) => trim((string) $branch))
            ->filter()
            ->values();
    }

    private function headOfficeSharingRows(string $brcode, string $jvno): Collection
    {
        $myjvno = substr($jvno, 0, 7);

        // Preserve each sharing record for preview and JV body detail storage.
        $query = JvDvsharing::query()
            ->selectRaw('source as branchCode')
            ->selectRaw('acctcode')
            ->addSelect('uid', 'jvno', 'acctname', 'debit', 'credit')
            ->whereRaw('LEFT(jvno, 7) = ?', [$myjvno])
            ->where('brcode', $brcode)
            ->where('source', '<>', self::HO_BRANCH);

        return JvDvsharing::applyCancelledFilter($query)
            ->where($this->sharingAccountPredicate('acctcode'))
            ->orderByRaw($this->accountOrderSql('acctcode'))
            ->orderBy('acctcode')
            ->orderBy('source')
            ->orderBy('uid')
            ->get()
            ->map(fn($row) => $this->normalizeSharingRow($row));
    }

    private function branchSharingRows(string $brcode, string $jvno): Collection
    {
        // Duplicate account codes can represent separate source records.
        $query = JvDvsharing::query()
            ->selectRaw('? as branchCode', [self::HO_BRANCH])
            ->selectRaw('acctcode')
            ->addSelect('uid', 'jvno', 'acctname', 'debit', 'credit')
            ->where('jvno', $jvno)
            ->where('brcode', $brcode)
            ->where('source', self::HO_BRANCH);

        return JvDvsharing::applyCancelledFilter($query)
            ->where($this->sharingAccountPredicate('acctcode'))
            ->orderByRaw($this->accountOrderSql('acctcode'))
            ->orderBy('acctcode')
            ->orderBy('uid')
            ->get()
            ->map(fn($row) => $this->normalizeSharingRow($row));
    }

    private function buildTakeUpEntries(string $brcode, Collection $sharingRows): Collection
    {
        return in_array($brcode, self::MAIN_BRANCHES, true)
            ? $this->buildHeadOfficeTakeUpEntries($sharingRows)
            : $this->buildBranchTakeUpEntries($brcode, $sharingRows);
    }

    private function buildBranchTakeUpEntries(string $brcode, Collection $sharingRows): Collection
    {
        $rows = $this->expenseDebitEntries($sharingRows);
        $total = round($rows->sum(fn(array $row) => $this->netAmount($row)), 2);

        if ($total != 0.0) {
            $rows->push($this->jvEntry('700 540', 'MANAGEMENT FEE', 0, $total));
        }

        return $rows;
    }

    private function buildHeadOfficeTakeUpEntries(Collection $sharingRows): Collection
    {
        $rows = $this->expenseDebitEntries($sharingRows);

        // Keep the same branch and advances mapping
        $this->advanceCreditDefinitions()
            ->each(function (array $definition) use ($sharingRows, $rows) {
                $total = round($sharingRows
                    ->filter(fn(array $row) => $row['branchCode'] === $definition['branch'])
                    ->sum(fn(array $row) => $this->netAmount($row)), 2);

                if ($total != 0.0) {
                    $rows->push($this->jvEntry($definition['code'], $definition['name'], 0, $total));
                }
            });

        return $rows;
    }

    private function expenseDebitEntries(Collection $sharingRows): Collection
    {
        // Map each source record to its posting account; Apply JV combines them.
        $definitions = $this->expenseDebitDefinitions();

        return $sharingRows
            ->map(function (array $row) use ($definitions) {
                $definition = $definitions->first(fn(array $item) =>
                    str_starts_with($row['acctcode'], $item['prefix'])
                );

                return $this->jvEntry(
                    $definition['code'] ?? $row['acctcode'],
                    $definition['name'] ?? $row['acctname'],
                    $row['debit'],
                    $row['credit']
                );
            })
            ->filter(fn($row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
            ->values();
    }

    private function expenseDebitDefinitions(): Collection
    {
        return collect([
            ['prefix' => '901', 'code' => '901 100', 'name' => 'FINANCE DEPARTMENT'],
            ['prefix' => '902', 'code' => '902 100', 'name' => 'MARKETING DEPARTMENT'],
            ['prefix' => '903', 'code' => '903 100', 'name' => 'ADMINISTRATION DEPARTMENT'],
            ['prefix' => '904', 'code' => '904 100', 'name' => 'HUMAN RESOURCE/PERSONNEL DEPARTMENT'],
            ['prefix' => '905', 'code' => '905 100', 'name' => 'MANAGEMENT INFORMATION SYSTEM DEPARTMENT'],
            ['prefix' => '906', 'code' => '906 100', 'name' => 'OFFICE OF THE PRESIDENT'],
            ['prefix' => '1000', 'code' => '1000 000', 'name' => 'EXECUTIVE EXPENSES'],
            ['prefix' => '1100', 'code' => '1100 000', 'name' => 'CENTRAL DEPARTMENT EXPENSES'],
        ]);
    }

    private function advanceCreditDefinitions(): Collection
    {
        return collect([
            ['branch' => '011', 'code' => '200 1000-01', 'name' => 'ADVANCES FROM EGMPC BAESA'],
            ['branch' => '003', 'code' => '200 1000-03', 'name' => 'ADVANCES FROM LIPA CITY EGMPC'],
            ['branch' => '004', 'code' => '200 1000-04', 'name' => 'ADVANCES FROM BATANGAS'],
            ['branch' => '005', 'code' => '200 1000-05', 'name' => 'ADVANCES FROM EGMPC DAGUPAN'],
            ['branch' => '009', 'code' => '200 1000-09', 'name' => 'ADVANCES FROM PENAFRANCIA'],
            ['branch' => '010', 'code' => '200 1000-10', 'name' => "ADVANCES FROM BLOSSOMVILLE REALTY DEV`T CORP."],
            ['branch' => '018', 'code' => '200 1000-11', 'name' => 'ADVANCES FROM EGMPC STA ROSA'],
            ['branch' => '019', 'code' => '200 1000-12', 'name' => 'ADVANCES FROM EGMPC CONCEPCION'],
            ['branch' => '020', 'code' => '200 1000-13', 'name' => 'ADVANCES FROM CABUYAO VENTURES'],
            ['branch' => '021', 'code' => '200 1000-14', 'name' => 'ADVANCES FROM KINGS CROSS AND DEVELOPMENT CORP.'],
        ]);
    }

    private function sumNetForPrefixes(Collection $rows, array $prefixes, int $length): float
    {
        return round($rows
            ->filter(fn(array $row) => in_array(substr($row['acctcode'], 0, $length), $prefixes, true))
            ->sum(fn(array $row) => $this->netAmount($row)), 2);
    }

    private function netAmount(array $row): float
    {
        return round((float) $row['debit'] - (float) $row['credit'], 2);
    }

    private function jvEntry(string $acctcode, string $acctname, float $debit, float $credit): array
    {
        return [
            'branchCode' => '',
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            ...$this->postingAmounts($debit, $credit),
        ];
    }

    private function postingAmounts(float $debit, float $credit): array
    {
        // Move signed adjustments to the opposite side without netting away
        // the expense detail or changing its effect on the account balance.
        return [
            'debit' => round(max($debit, 0) + max(-$credit, 0), 2),
            'credit' => round(max($credit, 0) + max(-$debit, 0), 2),
        ];
    }

    private function buildShareArray(string $brcode, string $jvno, Collection $sharingRows): Collection
    {
        return $sharingRows
            ->map(fn(array $row) => [
                'source' => $brcode,
                'brcode' => $row['branchCode'],
                'jvnumber' => $jvno,
                'acctcode' => $row['acctcode'],
                'acctname' => $row['acctname'],
                'debit' => $row['debit'],
                'credit' => $row['credit'],
            ])
            ->values();
    }

    private function buildDetails(Collection $sharingRows): Collection
    {
        return $sharingRows
            ->values()
            ->map(fn(array $row, int $index) => [
                'id' => 'takeup-sharing-detail-' . ($index + 1),
                'sourceUid' => $row['sourceUid'],
                'branchCode' => $row['branchCode'],
                'sourceJvNo' => $row['sourceJvNo'],
                'acctcode' => $row['acctcode'],
                'acctname' => $row['acctname'],
                'taxpayer' => '',
                'tin' => '',
                'particulars' => '',
                'gross' => '',
                'remarks' => 'Source branch ' . $row['branchCode'] . ', JV ' . $row['sourceJvNo'],
                ...$this->postingAmounts($row['debit'], $row['credit']),
            ]);
    }

    private function buildParticulars(string $brcode, Carbon $period): string
    {
        if (in_array($brcode, self::MAIN_BRANCHES, true)) {
            return 'To take up sharing of expenses for the month of ' . $period->format('F Y');
        }

        return 'To take up sharing of Head Office, Executive expense and Central Services for the month of ' . $period->format('F Y');
    }

    private function normalizeSharingRow(object $row): array
    {
        return [
            'sourceUid' => $row->uid,
            'sourceJvNo' => trim((string) $row->jvno),
            'branchCode' => trim((string) $row->branchCode),
            'acctcode' => trim((string) $row->acctcode),
            'acctname' => trim((string) $row->acctname),
            'debit' => round((float) $row->debit, 2),
            'credit' => round((float) $row->credit, 2),
        ];
    }

    private function responseRow(array $row, int $index): array
    {
        return [
            'id' => 'take-up-sharing-' . $row['acctcode'] . '-' . $index,
            'branchCode' => $row['branchCode'],
            'acctcode' => $row['acctcode'],
            'acctname' => $row['acctname'],
            'debit' => $row['debit'],
            'credit' => $row['credit'],
            'amounts' => [
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'formatted_debit' => $row['debit'] == 0.0 ? '' : number_format($row['debit'], 2),
                'formatted_credit' => $row['credit'] == 0.0 ? '' : number_format($row['credit'], 2),
            ],
            'tags' => [
                'branch_code' => $row['branchCode'],
                'transfer_type' => 'takeup',
            ],
        ];
    }

    private function expenseAccountPredicate(string $column): callable
    {
        return function ($query) use ($column) {
            $query
                ->whereRaw("LEFT({$column}, 3) IN ('901', '902', '903', '904', '905', '906', '907')")
                ->orWhereRaw("LEFT({$column}, 4) IN ('1000', '1100')");
        };
    }

    private function sharingAccountPredicate(string $column): callable
    {
        return function ($query) use ($column) {
            $query
                ->whereRaw("LEFT({$column}, 3) IN ('901', '902', '903', '904', '905', '906', '907')")
                ->orWhereRaw("LEFT({$column}, 4) = '1000'")
                ->orWhereRaw("LEFT({$column}, 4) = '1100'");
        };
    }

    private function accountOrderSql(string $column): string
    {
        return "CASE
            WHEN LEFT({$column}, 3) IN ('901', '902', '903', '904', '905', '906', '907') THEN 1
            WHEN LEFT({$column}, 4) = '1000' THEN 2
            WHEN LEFT({$column}, 4) = '1100' THEN 3
            ELSE 4
        END";
    }

    private function errorResponse(string $message, string $brcode, string $bookdate, string $jvno, array $errors): array
    {
        return [
            'success' => false,
            'message' => $message,
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => $bookdate,
                'jvno' => $jvno,
                'record_count' => 0,
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => 0,
                'total_credit' => 0,
            ],
            'data' => [],
            'entries' => [],
            'shareArray' => [],
            'details' => [],
            'transferTakeup' => 'takeup',
            'warnings' => [],
            'errors' => $errors,
        ];
    }
}
