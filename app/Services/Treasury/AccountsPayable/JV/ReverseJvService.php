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
        '901' => ['code' => '901 100', 'name' => 'CREMATORY BRANCH 901'],
        '902' => ['code' => '902 100', 'name' => 'CREMATORY BRANCH 902'],
        '903' => ['code' => '903 100', 'name' => 'CREMATORY BRANCH 903'],
        '904' => ['code' => '904 100', 'name' => 'CREMATORY BRANCH 904'],
        '905' => ['code' => '905 100', 'name' => 'CREMATORY BRANCH 905'],
        '906' => ['code' => '906 100', 'name' => 'CREMATORY BRANCH 906'],
        '907' => ['code' => '907 100', 'name' => 'CREMATORY BRANCH 907'],
    ];

    public function extract(string $targetBranchCode, string $sourceBranchCode, ?string $targetJvNumber, string $jvNumbersText): array
    {
        $jvNumbers = $this->parseJvNumbers($jvNumbersText);

        if ($jvNumbers->isEmpty()) {
            return $this->errorResponse('Please provide at least one JV number.', $targetBranchCode, false, false);
        }

        $validation = $this->validateJvEntries($sourceBranchCode, $jvNumbers);

        if (! $validation['valid']) {
            return $this->errorResponse($validation['message'], $targetBranchCode, false, false, $validation['errors']);
        }

        $sharingMode = $this->detectSharing($jvNumbers);
        $detailsMode = $this->hasDetailEntries($sourceBranchCode, $jvNumbers);
        $groupedEntries = $this->getGroupedEntries($sourceBranchCode, $jvNumbers, $detailsMode);
        $reversedEntries = $this->reverseEntries($groupedEntries, $sharingMode);

        if ($reversedEntries->isEmpty()) {
            return $this->errorResponse('No reversible JV entries found.', $targetBranchCode, $detailsMode, $sharingMode);
        }

        return $this->formatResponse(
            $targetBranchCode,
            $sourceBranchCode,
            $targetJvNumber,
            $jvNumbers,
            $detailsMode,
            $sharingMode,
            $reversedEntries,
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

    public function detectSharing(Collection $jvNumbers): bool
    {
        return $jvNumbers->contains(function (string $jvno) {
            $segments = explode('-', $jvno);
            $series = collect($segments)->last();

            return in_array(substr($series, 0, 2), self::SHARING_SERIES, true)
                || str_contains($jvno, '-04')
                || str_contains($jvno, '-05');
        });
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

        $missing = $jvNumbers->diff($existing)->values();

        if ($missing->isNotEmpty()) {
            return [
                'valid' => false,
                'message' => 'Some JV numbers were not found.',
                'errors' => ['jvnos' => $missing->all()],
            ];
        }

        return ['valid' => true, 'message' => '', 'errors' => []];
    }

    public function hasDetailEntries(string $brcode, Collection $jvNumbers): bool
    {
        return JvDvBodyDetail::query()
            ->where('brcode', $brcode)
            ->whereIn('jvnumber', $jvNumbers)
            ->where('cancelled', 0)
            ->exists();
    }

    public function getGroupedEntries(string $brcode, Collection $jvNumbers, bool $detailsMode): Collection
    {
        $model = $detailsMode ? JvDvBodyDetail::query() : JvDvBody::query();

        // This single grouped query keeps the same accounting values while
        // avoiding query-in-loop work.
        return $model
            ->select('acctcode', 'acctname')
            ->selectRaw('SUM(COALESCE(debit, 0)) as debit')
            ->selectRaw('SUM(COALESCE(credit, 0)) as credit')
            ->where('brcode', $brcode)
            ->whereIn('jvnumber', $jvNumbers)
            ->where('cancelled', 0)
            ->groupBy('acctcode', 'acctname')
            ->get()
            ->map(fn ($row) => [
                'acctcode' => trim((string) $row->acctcode),
                'acctname' => trim((string) $row->acctname),
                'debit' => round((float) $row->debit, 2),
                'credit' => round((float) $row->credit, 2),
            ])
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

    public function buildDetailEntries(string $targetBrcode, string $targetJvNumber, Collection $entries): array
    {
        return $entries
            ->map(fn (array $entry) => [
                'brcode' => $targetBrcode,
                'jvnumber' => $targetJvNumber,
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'debit' => $entry['debit'],
                'credit' => $entry['credit'],
                'remarks' => 'Reverse JV',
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
        string $targetBranchCode,
        string $sourceBranchCode,
        ?string $targetJvNumber,
        Collection $jvNumbers,
        bool $detailsMode,
        bool $sharingMode,
        Collection $entries
    ): array {
        $totals = $this->computeTotals($entries);

        return [
            'success' => true,
            'message' => 'JV reversal extracted successfully.',
            'meta' => [
                'branch_location' => $this->getBranchLocation($targetBranchCode),
                'source_brcode' => $sourceBranchCode,
                'target_brcode' => $targetBranchCode,
                'target_jvnumber' => $targetJvNumber,
                'jv_numbers' => $jvNumbers->all(),
                'details_mode' => $detailsMode,
                'sharing_mode' => $sharingMode,
                'record_count' => $entries->count(),
                'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
            'summary' => $totals,
            'data' => $entries->map(fn (array $entry, int $index) => $this->responseRow($entry, $index, $detailsMode))->all(),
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
