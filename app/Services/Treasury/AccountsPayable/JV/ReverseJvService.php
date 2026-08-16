<?php

namespace App\Services\Treasury\AccountsPayable\JV;

use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Libraries\PIS\LBBranch;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReverseJvService
{
    private const SHARING_SERIES = ['04', '05'];

    private const SHARING_ACCOUNTS = [
        '901' => ['code' => '901 100', 'name' => 'FINANCE DEPARTMENT'],
        '902' => ['code' => '902 100', 'name' => 'MARKETING DEPARTMENT'],
        '903' => ['code' => '903 100', 'name' => 'ADMINISTRATION DEPARTMENT'],
        '904' => ['code' => '904 100', 'name' => 'HUMAN RESOURCE/PERSONNEL DEPARTMENT'],
        '905' => ['code' => '905 100', 'name' => 'MANAGEMENT INFORMATION SYSTEM DEPARTMENT'],
        '906' => ['code' => '906 100', 'name' => 'OFFICE OF THE PRESIDENT'],
        '1000' => ['code' => '1000 000', 'name' => 'EXECUTIVE EXPENSES'],
        '1100' => ['code' => '1100 000', 'name' => 'CENTRAL DEPARTMENT EXPENSES'],
        '700 540' => ['code' => '700 540', 'name' => 'MANAGEMENT FEE'],
        '400 400-31' => ['code' => '400 400-31', 'name' => 'MISCELLANEOUS INCOME - MANAGEMENT FEE'],
    ];

    public function extract(array $payload): array
    {
        $mybrcode = trim((string) $payload['mybrcode']);
        $brcode = trim((string) $payload['brcode']);
        $myjvnum = trim((string) ($payload['myjvnum'] ?? '')) ?: null;
        $jvnos = trim((string) $payload['jvnos']);

        $jvNumbers = $this->parseJvNumbers($jvnos);

        if ($jvNumbers->isEmpty()) {
            return $this->errorResponse('Please provide at least one JV number.', $brcode, false, false);
        }

        $validation = $this->validateJvEntries($brcode, $jvNumbers);

        if (! $validation['valid']) {
            return $this->errorResponse($validation['message'], $brcode, false, false, $validation['errors']);
        }

        $sharingMode = $this->detectSharing($brcode, $jvNumbers);
        $grouped = $this->getGroupedEntries($brcode, $jvNumbers);
        $detailsMode = $grouped['details_mode'];
        $details = $this->reverseEntries($grouped['entries'], $sharingMode);
        $entries = $sharingMode
            ? $this->buildSharingFaceEntries($details)
            : $details;

        if ($entries->isEmpty()) {
            return $this->errorResponse('No reversible JV entries found.', $brcode, $detailsMode, $sharingMode);
        }

        if ($myjvnum) {
            $this->saveReverseDetails(
                $mybrcode,
                $myjvnum,
                $detailsMode ? $details : collect(),
            );
        }

        return $this->formatResponse(
            $mybrcode,
            $brcode,
            $myjvnum,
            $jvNumbers,
            $detailsMode,
            $sharingMode,
            $entries,
            $detailsMode ? $details : collect(),
        );
    }

    public function parseJvNumbers(string $jvNumbersText): Collection
    {
        return collect(explode(',', $jvNumbersText))
            ->map(fn ($jvNumber) => trim($jvNumber))
            ->filter()
            ->unique()
            ->values();
    }

    public function detectSharing(string $brcode, Collection $jvNumbers): bool
    {
        $isSharingSeries = $jvNumbers->contains(function (string $jvno) {
            $segments = explode('-', $jvno);
            $series = collect($segments)->last();

            return in_array(substr($series, 0, 2), self::SHARING_SERIES, true)
                || str_contains($jvno, '-04')
                || str_contains($jvno, '-05');
        });

        if ($isSharingSeries) {
            return true;
        }

        return JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereIn('jvnumber', $jvNumbers)
            ->where('transtype', 'reversalsharing')
            ->exists();
    }

    public function getBranchLocation(string $brcode): string
    {
        return (string) (LBBranch::query()->where('BrCode', $brcode)->value('BrLoc') ?? '');
    }

    public function validateJvEntries(string $brcode, Collection $jvNumbers): array
    {
        $existing = JvDvHead::query()
            ->where('brcode', $brcode)
            ->whereIn('jvnumber', $jvNumbers)
            ->where('cancelled', 0)
            ->pluck('jvnumber')
            ->map(fn ($jvno) => trim((string) $jvno));

        if ($existing->isEmpty()) {
            return [
                'valid' => false,
                'message' => 'No Record Found',
                'errors' => ['jvnos' => $jvNumbers->all()],
            ];
        }

        return ['valid' => true, 'message' => '', 'errors' => []];
    }

    private function getGroupedEntries(string $brcode, Collection $jvNumbers): array
    {
        $entries = collect();
        $detailsMode = false;

        foreach ($jvNumbers as $jvNumber) {
            $detailRows = JvDvBodyDetail::query()
                ->select('acctcode', 'acctname', 'debit', 'credit')
                ->where('brcode', $brcode)
                ->where('jvnumber', $jvNumber)
                ->where('cancelled', 0)
                ->get();

            if ($detailRows->isNotEmpty()) {
                $detailsMode = true;
                $entries = $entries->merge($detailRows);
                continue;
            }

            $bodyRows = JvDvBody::query()
                ->select('acctcode', 'acctname', 'debit', 'credit')
                ->where('brcode', $brcode)
                ->where('jvnumber', $jvNumber)
                ->where('cancelled', 0)
                ->get();

            $entries = $entries->merge($bodyRows);
        }

        return [
            'details_mode' => $detailsMode,
            'entries' => $this->groupEntriesByAccountCode($entries),
        ];
    }

    public function groupEntriesByAccountCode(Collection $entries): Collection
    {
        return $entries
            ->reduce(function (Collection $carry, $row) {
                $acctcode = trim((string) $row->acctcode);

                if ($acctcode === '') {
                    return $carry;
                }

                $existing = $carry->get($acctcode, [
                    'acctcode' => $acctcode,
                    'acctname' => trim((string) $row->acctname),
                    'debit' => 0,
                    'credit' => 0,
                ]);

                $existing['debit'] = round((float) $existing['debit'] + (float) $row->debit, 2);
                $existing['credit'] = round((float) $existing['credit'] + (float) $row->credit, 2);

                return $carry->put($acctcode, $existing);
            }, collect())
            ->values()
            ->filter(fn (array $row) => $row['debit'] != 0.0 || $row['credit'] != 0.0)
            ->values();
    }

    public function reverseEntries(Collection $entries, bool $sharingMode): Collection
    {
        return $entries
            ->map(function (array $entry) use ($sharingMode) {
                $sharingAccount = $this->sharingAccountFor($entry['acctcode']);

                return [
                    'acctcode' => $entry['acctcode'],
                    'acctname' => $entry['acctname'],
                    // Reverse the entries: original credit
                    // becomes debit, original debit becomes credit.
                    'debit' => round((float) $entry['credit'], 2),
                    'credit' => round((float) $entry['debit'], 2),
                    'sharing' => $sharingMode,
                    'sharing_account' => $sharingAccount,
                ];
            })
            ->values();
    }

    public function buildSharingFaceEntries(Collection $entries): Collection
    {
        $totals = [];

        foreach ($entries as $entry) {
            $sharingAccount = $this->sharingAccountFor($entry['acctcode']);

            if (! $sharingAccount) {
                continue;
            }

            $code = $sharingAccount['code'];

            if (! isset($totals[$code])) {
                $totals[$code] = [
                    'acctcode' => $code,
                    'acctname' => $sharingAccount['name'],
                    'debit' => 0,
                    'credit' => 0,
                    'sharing' => true,
                    'sharing_account' => $sharingAccount,
                ];
            }

            $totals[$code]['debit'] += (float) $entry['debit'];
            $totals[$code]['credit'] += (float) $entry['credit'];
        }

        return collect($totals)
            ->flatMap(function (array $entry) {
                $rows = [];
                $debit = round((float) $entry['debit'], 2);
                $credit = round((float) $entry['credit'], 2);

                if ($debit > 0) {
                    $rows[] = array_merge($entry, [
                        'debit' => $debit,
                        'credit' => 0,
                    ]);
                }

                if ($credit > 0) {
                    $rows[] = array_merge($entry, [
                        'debit' => 0,
                        'credit' => $credit,
                    ]);
                }

                return $rows;
            })
            ->values();
    }

    public function buildDetailEntries(string $targetBrcode, string $targetJvNumber, Collection $entries): array
    {
        return $entries
            ->map(fn (array $entry) => [
                'brcode' => $targetBrcode,
                'jvnumber' => $targetJvNumber,
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'taxpayer' => '',
                'tin' => '',
                'gross' => 0,
                'debit' => $entry['debit'],
                'credit' => $entry['credit'],
                'details' => '',
                'remarks' => '',
                'atc_code' => '',
            ])
            ->all();
    }

    public function saveReverseDetails(string $targetBrcode, string $targetJvNumber, Collection $entries): void
    {
        $payload = $this->buildDetailEntries($targetBrcode, $targetJvNumber, $entries);

        DB::connection('tfinance')->transaction(function () use ($targetBrcode, $targetJvNumber, $payload) {
            JvDvDetail::query()
                ->where('brcode', $targetBrcode)
                ->where('jvnumber', $targetJvNumber)
                ->delete();

            if ($payload !== []) {
                JvDvDetail::query()->insert($payload);
            }
        });
    }

    public function computeTotals(Collection $entries): array
    {
        return [
            'total_debit' => round($entries->sum('debit'), 2),
            'total_credit' => round($entries->sum('credit'), 2),
        ];
    }

    public function formatResponse(
        string $mybrcode,
        string $brcode,
        ?string $myjvnum,
        Collection $jvNumbers,
        bool $detailsMode,
        bool $sharingMode,
        Collection $entries,
        Collection $detailEntries
    ): array {
        $totals = $this->computeTotals($entries);
        $rows = $entries->map(fn (array $entry, int $index) => $this->responseRow($entry, $index, $detailsMode))->all();
        $details = $detailEntries->map(fn (array $entry, int $index) => $this->responseRow($entry, $index, true))->all();
        $particulars = 'To reverse entry made in JV#'.$jvNumbers->implode(',').' ('.$this->getBranchLocation($brcode).')';

        return [
            'success' => true,
            'message' => 'JV reversal extracted successfully.',
            'meta' => [
                'branch_code' => $brcode,
                'branch_location' => $this->getBranchLocation($brcode),
                'source_brcode' => $brcode,
                'target_brcode' => $mybrcode,
                'jvno' => $myjvnum,
                'target_jvnumber' => $myjvnum,
                'jv_numbers' => $jvNumbers->all(),
                'details_mode' => $detailsMode,
                'sharing_mode' => $sharingMode,
                'record_count' => $entries->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => $totals,
            'data' => $rows,
            'entries' => $rows,
            'details' => $details,
            'particulars' => $particulars,
            'transferTakeup' => $sharingMode ? 'reversalsharing' : '',
            'warnings' => [],
            'errors' => [],
        ];
    }

    private function responseRow(array $entry, int $index, bool $detailsMode): array
    {
        $debit = round((float) $entry['debit'], 2);
        $credit = round((float) $entry['credit'], 2);

        return [
            'id' => 'reverse-'.$entry['acctcode'].'-'.$index,
            'acctcode' => $entry['acctcode'],
            'acctname' => $entry['acctname'],
            'amounts' => [
                'debit' => $debit,
                'credit' => $credit,
                'formatted_debit' => $debit == 0.0 ? '' : number_format($debit, 2),
                'formatted_credit' => $credit == 0.0 ? '' : number_format($credit, 2),
            ],
            'tags' => [
                'sharing' => (bool) $entry['sharing'],
                'details' => $detailsMode,
                'sharing_account' => $entry['sharing_account'],
            ],
        ];
    }

    private function sharingAccountFor(string $acctcode): ?array
    {
        $acctcode = trim($acctcode);

        if (isset(self::SHARING_ACCOUNTS[$acctcode])) {
            return self::SHARING_ACCOUNTS[$acctcode];
        }

        $prefix = substr($acctcode, 0, 4);

        if (isset(self::SHARING_ACCOUNTS[$prefix])) {
            return self::SHARING_ACCOUNTS[$prefix];
        }

        $prefix = substr($acctcode, 0, 3);

        return self::SHARING_ACCOUNTS[$prefix] ?? null;
    }

    private function errorResponse(string $message, string $targetBranchCode, bool $detailsMode, bool $sharingMode, array $errors = []): array
    {
        return [
            'success' => false,
            'message' => $message,
            'meta' => [
                'branch_location' => $this->getBranchLocation($targetBranchCode),
                'details_mode' => $detailsMode,
                'sharing_mode' => $sharingMode,
                'record_count' => 0,
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => [
                'total_debit' => 0,
                'total_credit' => 0,
            ],
            'data' => [],
            'warnings' => [],
            'errors' => $errors ?: [$message],
        ];
    }
}
