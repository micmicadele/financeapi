<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\JvDvsharing;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TakeUpExpenseService
{
    private const BAESA_BRANCH = '011';

    public function extract(string $brcode, string $bookdate, string $jvno, ?string $currentJvNo = null): array
    {
        $period = Carbon::parse($bookdate);
        $currentJvNo = trim((string) ($currentJvNo ?: $jvno));

        if ($brcode !== self::BAESA_BRANCH) {
            return $this->errorResponse(
                'Take Up Expense is available for Baesa only.',
                $brcode,
                $bookdate,
                $jvno,
                ['branch' => ['This action is only available for Baesa in the workflow.']]
            );
        }

        $expenseRows = $this->expenseRows($brcode, $jvno);

        if ($expenseRows->isEmpty()) {
            return $this->errorResponse(
                'No Take Up Expense entries found.',
                $brcode,
                $bookdate,
                $jvno,
                ['entries' => ['No sharing rows matched the Take Up Expense rules.']]
            );
        }

        $entries = $this->buildTakeUpEntries($expenseRows);
        $rows = $entries
            ->values()
            ->map(fn (array $row, int $index) => $this->responseRow($row, $index));
        $shareArray = $this->buildShareArray($brcode, $currentJvNo, $expenseRows);
        $details = $this->buildDetails($expenseRows);
        $particulars = 'To take up sharing of expenses for the month of '.$period->format('F Y');

        return [
            'success' => true,
            'message' => 'Take Up Expense extracted successfully.',
            'meta' => [
                'branch_code' => $brcode,
                'bookdate' => $period->format('Y-m-d'),
                'jvno' => $jvno,
                'particulars' => $particulars,
                'record_count' => $rows->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => round($rows->sum(fn (array $row) => $row['amounts']['debit']), 2),
                'total_credit' => round($rows->sum(fn (array $row) => $row['amounts']['credit']), 2),
            ],
            'data' => $rows->all(),
            'entries' => $rows->all(),
            'shareArray' => $shareArray->all(),
            'details' => $details->all(),
            'particulars' => $particulars,
            'transferTakeup' => 'takeupexpense',
            'warnings' => [],
            'errors' => [],
        ];
    }

    private function expenseRows(string $brcode, string $jvno): Collection
    {
        return JvDvsharing::query()
            ->selectRaw('? as branchCode', [self::BAESA_BRANCH])
            ->selectRaw('acctcode as accountCode')
            ->selectRaw('MAX(acctname) as accountName')
            ->selectRaw('ROUND(SUM(COALESCE(debit, 0)), 2) as debit')
            ->selectRaw('ROUND(SUM(COALESCE(credit, 0)), 2) as credit')
            ->where('jvno', $jvno)
            ->where('brcode', $brcode)
            ->where('source', self::BAESA_BRANCH)
            ->where($this->expenseAccountPredicate('acctcode'))
            ->groupBy('acctcode')
            ->orderByRaw($this->accountOrderSql('acctcode'))
            ->orderBy('acctcode')
            ->get()
            ->map(fn ($row) => $this->normalizeRow($row));
    }

    private function buildTakeUpEntries(Collection $expenseRows): Collection
    {
        $rows = $this->expenseDebitEntries($expenseRows);

        // Credited the total source 011 net amount to this account.
        $managementFee = round($expenseRows
            ->filter(fn (array $row) => $row['branchCode'] === self::BAESA_BRANCH)
            ->sum(fn (array $row) => $this->netAmount($row)), 2);

        if ($managementFee != 0.0) {
            $rows->push($this->jvEntry(
                '400 400-31',
                'MISCELLANEOUS INCOME - MANAGEMENT FEE',
                0,
                $managementFee
            ));
        }

        return $rows;
    }

    private function expenseDebitEntries(Collection $expenseRows): Collection
    {
        return $this->expenseDebitDefinitions()
            ->map(function (array $definition) use ($expenseRows) {
                $total = $this->sumNetForPrefixes($expenseRows, [$definition['prefix']], strlen($definition['prefix']));

                return $this->jvEntry($definition['code'], $definition['name'], $total, 0);
            })
            ->filter(fn (array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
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
            ['prefix' => '1000', 'code' => '1000 000', 'name' => 'CONFIDENTIAL EXPENSES'],
            ['prefix' => '1100', 'code' => '1100 000', 'name' => 'CENTRAL DEPARTMENT EXPENSES'],
        ]);
    }

    private function sumNetForPrefixes(Collection $rows, array $prefixes, int $length): float
    {
        return round($rows
            ->filter(fn (array $row) => in_array(substr($row['accountCode'], 0, $length), $prefixes, true))
            ->sum(fn (array $row) => $this->netAmount($row)), 2);
    }

    private function netAmount(array $row): float
    {
        return round((float) $row['debit'] - (float) $row['credit'], 2);
    }

    private function jvEntry(string $accountCode, string $accountName, float $debit, float $credit): array
    {
        return [
            'branchCode' => '',
            'accountCode' => $accountCode,
            'accountName' => $accountName,
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
        ];
    }

    private function buildShareArray(string $brcode, string $jvno, Collection $expenseRows): Collection
    {
        return $expenseRows
            ->map(fn (array $row) => [
                'source' => $brcode,
                'brcode' => $brcode,
                'jvnumber' => $jvno,
                'acctcode' => $row['accountCode'],
                'acctname' => $row['accountName'],
                'debit' => $row['debit'],
                'credit' => $row['credit'],
            ])
            ->values();
    }

    private function buildDetails(Collection $expenseRows): Collection
    {
        return $expenseRows
            ->values()
            ->map(fn (array $row, int $index) => [
                'id' => 'takeup-expense-detail-'.($index + 1),
                'accountCode' => $row['accountCode'],
                'accountName' => $row['accountName'],
                'taxpayer' => '',
                'tin' => '',
                'particulars' => '',
                'gross' => '',
                'debit' => $row['debit'],
                'credit' => $row['credit'],
            ]);
    }

    private function normalizeRow(object $row): array
    {
        return [
            'branchCode' => trim((string) $row->branchCode),
            'accountCode' => trim((string) $row->accountCode),
            'accountName' => trim((string) $row->accountName),
            'debit' => round((float) $row->debit, 2),
            'credit' => round((float) $row->credit, 2),
        ];
    }

    private function responseRow(array $row, int $index): array
    {
        return [
            'id' => 'take-up-expense-'.$row['accountCode'].'-'.$index,
            'branchCode' => $row['branchCode'],
            'accountCode' => $row['accountCode'],
            'accountName' => $row['accountName'],
            'debit' => $row['debit'],
            'credit' => $row['credit'],
            'account' => [
                'code' => $row['accountCode'],
                'name' => $row['accountName'],
            ],
            'amounts' => [
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'formatted_debit' => $row['debit'] == 0.0 ? '' : number_format($row['debit'], 2),
                'formatted_credit' => $row['credit'] == 0.0 ? '' : number_format($row['credit'], 2),
            ],
            'tags' => [
                'branch_code' => $row['branchCode'],
                'transfer_type' => 'takeupexpense',
            ],
        ];
    }

    private function expenseAccountPredicate(string $column): callable
    {
        return function ($query) use ($column) {
            $query
                ->whereRaw("LEFT({$column}, 3) IN ('901', '902', '903', '904', '905', '906')")
                ->orWhereRaw("LEFT({$column}, 4) = '1000'")
                ->orWhereRaw("LEFT({$column}, 4) = '1100'");
        };
    }

    private function accountOrderSql(string $column): string
    {
        return "CASE
            WHEN LEFT({$column}, 3) IN ('901', '902', '903', '904', '905', '906') THEN 1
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
            'transferTakeup' => 'takeupexpense',
            'warnings' => [],
            'errors' => $errors,
        ];
    }
}
