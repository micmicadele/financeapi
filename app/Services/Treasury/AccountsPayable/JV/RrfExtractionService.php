<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RrfExtractionService
{
    private const DEFAULT_REVOLVING_FUND_CODE = '100 100-02-54';

    private const DEFAULT_VARIOUS_PAYABLE_CODE = '200 100';

    public function extract(string $brcode, string $rrfno, string $dvno): array
    {
        $branch = LBBranch::find($brcode);
        $company = trim((string) ($branch?->Company ?? ''));
        [$revolvingFundCode, $variousPayableCode] = $this->accountCodesForCompany($company);
        $rrfNumbers = $this->parseRrfNumbers($rrfno);

        $rfvHeads = RFVHead::query()
            ->select('rfvnum', 'brcode', 'rrfnum', 'jvnum')
            ->where('brcode', $brcode)
            ->whereIn('rrfnum', $rrfNumbers)
            ->where('cancelled', 0)
            ->get();

        if ($rfvHeads->isEmpty()) {
            return $this->emptyResponse($brcode, $rrfno, $dvno, 'RRF number not found.');
        }

        $rfvNumbers = $rfvHeads
            ->filter(fn ($head) => (int) $head->jvnum <= 0)
            ->pluck('rfvnum')
            ->filter()
            ->values();
        $jvNumbers = $rfvHeads
            ->pluck('jvnum')
            ->filter(fn ($jvNumber) => (int) $jvNumber > 0)
            ->values();

        $rfvRows = $this->getGroupedRfvRows($brcode, $rfvNumbers, $revolvingFundCode);
        $jvRows = $this->getGroupedJvRows($brcode, $jvNumbers);

        $rows = $rfvRows
            ->merge($jvRows)
            ->groupBy('acctcode')
            ->map(fn (Collection $group) => [
                'acctcode' => $group->first()['acctcode'],
                'acctname' => $group->first()['acctname'],
                'debit' => round($group->sum('debit'), 2),
                'credit' => round($group->sum('credit'), 2),
                'source' => $group->contains(fn ($row) => $row['source'] === 'JV') ? 'JV' : 'RFV',
            ])
            ->values();

        $rows = $this->formatPreviewRows($rows, $revolvingFundCode, $variousPayableCode);

        if ($rows->isEmpty()) {
            return $this->emptyResponse($brcode, $rrfno, $dvno, 'No extractable accounting entries found.');
        }

        $totalDebit = round($rows->sum('debit'), 2);
        $totalCredit = round($rows->sum('credit'), 2);
        $warnings = [];

        if (round(abs($totalDebit - $totalCredit), 2) > 0) {
            $warnings[] = 'Extracted RRF entries are not balanced.';
        }

        return [
            'success' => true,
            'message' => 'RRF extracted successfully.',
            'meta' => [
                'brcode' => $brcode,
                'rrfno' => $rrfno,
                'dvno' => $dvno,
                'record_count' => $rows->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'is_balanced' => round(abs($totalDebit - $totalCredit), 2) === 0.0,
            ],
            'data' => $rows->values()->map(fn (array $row, int $index) => $this->responseRow($row, $index))->all(),
            'warnings' => $warnings,
            'errors' => [],
        ];
    }

    private function parseRrfNumbers(string $rrfno): array
    {
        $numbers = collect(explode(',', $rrfno))
            ->map(fn ($number) => trim($number))
            ->filter(fn ($number) => $number !== '')
            ->values()
            ->all();

        return $numbers === [] ? [$rrfno] : $numbers;
    }

    private function getGroupedRfvRows(string $brcode, Collection $rfvNumbers, string $revolvingFundCode): Collection
    {
        if ($rfvNumbers->isEmpty()) {
            return collect();
        }

        $cashAccounts = DB::connection('tfinance')
            ->table('tCashAccts')
            ->where('brcode', $brcode)
            ->pluck('AcctCode')
            ->map(fn ($code) => trim((string) $code))
            ->filter()
            ->values()
            ->all();

        // Group RFV rows first, then fix cash accounts
        // without changing original data.
        return RFVBody::query()
            ->select('acctcode', 'acctname')
            ->selectRaw('SUM(COALESCE(debit, 0)) as debit')
            ->selectRaw('SUM(COALESCE(credit, 0)) as credit')
            ->where('brcode', $brcode)
            ->whereIn('rfvnum', $rfvNumbers)
            ->where('acctcode', '<>', '02111')
            ->groupBy('acctcode', 'acctname')
            ->get()
            ->map(function ($row) use ($cashAccounts, $revolvingFundCode) {
                $acctcode = trim((string) $row->acctcode);

                return [
                    'acctcode' => in_array($acctcode, $cashAccounts, true) ? $revolvingFundCode : $acctcode,
                    'acctname' => in_array($acctcode, $cashAccounts, true) ? 'REVOLVING FUND' : trim((string) $row->acctname),
                    'debit' => (float) $row->debit,
                    'credit' => (float) $row->credit,
                    'source' => 'RFV',
                ];
            });
    }

    private function getGroupedJvRows(string $brcode, Collection $jvNumbers): Collection
    {
        if ($jvNumbers->isEmpty()) {
            return collect();
        }

        // Some RRF records come from JV entries,
        // so group them first per account.
        $bodyTable = (new JvBody())->getTable();
        $headTable = (new JvHead())->getTable();

        return JvBody::query()
            ->leftJoin($headTable, function ($join) use ($bodyTable, $headTable) {
                $join->on("{$headTable}.brcode", '=', "{$bodyTable}.brcode")
                    ->on("{$headTable}.jvnum", '=', "{$bodyTable}.jvnum");
            })
            ->selectRaw("{$bodyTable}.acctcode")
            ->selectRaw("{$bodyTable}.acctname")
            ->selectRaw("SUM(COALESCE({$bodyTable}.debit, 0)) as debit")
            ->selectRaw("SUM(COALESCE({$bodyTable}.credit, 0)) as credit")
            ->where("{$headTable}.cancelled", 0)
            ->where("{$bodyTable}.brcode", $brcode)
            ->whereIn("{$bodyTable}.jvnum", $jvNumbers)
            ->where("{$bodyTable}.acctcode", '<>', '02111')
            ->groupBy("{$bodyTable}.acctcode", "{$bodyTable}.acctname")
            ->get()
            ->map(fn ($row) => [
                'acctcode' => trim((string) $row->acctcode),
                'acctname' => trim((string) $row->acctname),
                'debit' => (float) $row->debit,
                'credit' => (float) $row->credit,
                'source' => 'JV',
            ]);
    }

    private function formatPreviewRows(Collection $rows, string $revolvingFundCode, string $variousPayableCode): Collection
    {
        $formatted = collect();
        $fundDebit = 0.0;
        $fundCredit = 0.0;

        foreach ($rows as $row) {
            if (in_array($row['acctcode'], [$revolvingFundCode, $variousPayableCode], true)) {
                $fundDebit += (float) $row['debit'];
                $fundCredit += (float) $row['credit'];
                continue;
            }

            if ((float) $row['debit'] > 0) {
                $formatted->push($this->previewRow($row, (float) $row['debit'], 0.0));
            }

            if ((float) $row['credit'] > 0) {
                $formatted->push($this->previewRow($row, 0.0, (float) $row['credit']));
            }
        }

        if ($fundDebit > 0) {
            $formatted->push($this->previewRow($this->revolvingFundRow($revolvingFundCode), $fundDebit, 0.0, true));
        }

        if ($fundCredit > 0) {
            $formatted->push($this->previewRow($this->revolvingFundRow($revolvingFundCode), 0.0, $fundCredit, true));
        }

        return $formatted->values();
    }

    private function previewRow(array $row, float $debit, float $credit, bool $isRevolvingFund = false): array
    {
        return [
            'acctcode' => $row['acctcode'],
            'acctname' => $isRevolvingFund ? 'REVOLVING FUND' : ($row['acctname'] ?? $this->accountName($row['acctcode'])),
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'source' => $row['source'],
            'is_revolving_fund' => $isRevolvingFund,
        ];
    }

    private function revolvingFundRow(string $revolvingFundCode): array
    {
        return [
            'acctcode' => $revolvingFundCode,
            'acctname' => 'REVOLVING FUND',
            'source' => 'RFV',
        ];
    }

    private function responseRow(array $row, int $index): array
    {
        $debit = round((float) $row['debit'], 2);
        $credit = round((float) $row['credit'], 2);

        return [
            'id' => $row['acctcode'].'-'.$index,
            'acctcode' => $row['acctcode'],
            'acctname' => $row['acctname'] ?? 'NOT DEFINED',
            'amounts' => [
                'debit' => $debit,
                'credit' => $credit,
                'formatted_debit' => $debit == 0.0 ? '' : number_format($debit, 2),
                'formatted_credit' => $credit == 0.0 ? '' : number_format($credit, 2),
            ],
            'tags' => [
                'is_revolving_fund' => (bool) ($row['is_revolving_fund'] ?? false),
                'source' => $row['source'],
            ],
        ];
    }

    private function accountName(string $acctcode): string
    {
        return (string) (LBCoa::query()->where('acctcode', $acctcode)->value('acctname') ?? 'NOT DEFINED');
    }

    private function accountCodesForCompany(string $company): array
    {
        return match ($company) {
            'MORTUARY' => ['100 100-02-03', self::DEFAULT_VARIOUS_PAYABLE_CODE],
            'VENTURES' => ['100 100-02-01', '200 200'],
            'KIA' => ['100 100-02-02', '200 200'],
            default => [self::DEFAULT_REVOLVING_FUND_CODE, self::DEFAULT_VARIOUS_PAYABLE_CODE],
        };
    }

    private function emptyResponse(string $brcode, string $rrfno, string $dvno, string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'meta' => [
                'brcode' => $brcode,
                'rrfno' => $rrfno,
                'dvno' => $dvno,
                'record_count' => 0,
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => 0,
                'total_credit' => 0,
                'is_balanced' => true,
            ],
            'data' => [],
            'warnings' => [],
            'errors' => [$message],
        ];
    }
}
