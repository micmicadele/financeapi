<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use App\Models\Finance\CRJjvEntry;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\StringHelperCtrl;
use App\Models\Finance\CancelContract;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Services\Finance\AccountsReceivable\CRJ\CRJCacheService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CashReceiptsJournalCtrl extends Controller
{
    private const VAT_RATE_NORMALIZED  = 0.12;
    private const VAT_DIVISOR          = 1.12;
    private const DEFAULT_CONTRACT_YEAR = 1976;
    private const FALLBACK_CASH_ACCOUNT = '100 900-01';
    private const BINAN_BRCODE          = '002';

    // Source-ledger acctcode corrections (invalid codes in tSlBody/tOrDetail → valid COA code).
    // 502 250-04 does not exist in lbCoA; the intended account is 502 260-04
    // (COLLECTION EXPENSE - CREDIT CARD). Mirrors legacy crjgatherdata1 acctcode-remap block.
    private const ACCTCODE_REMAP = [
        '502 250-04' => '502 260-04',
    ];

    private CashReceiptsJournalHelpers  $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Check if previous data are posted; returns an error message string, or null if all clear.
    protected function checkIfPosted(object $details): ?string
    {
        $crjhead = CRJHead::where('brcode', $details->brcode)
            ->whereBetween('ordate', [$details->prevdate1, $details->prevdate2])
            ->where('posted', 0)
            ->first();

        if ($crjhead) {
            return "NOTICE: Previous month not yet posted!";
        }

        $is_posted = CRJHead::where('brcode', $details->brcode)
            ->whereBetween('ordate', [$details->start_period, $details->end_period])
            ->where('posted', 1)
            ->first();

        if ($is_posted) {
            return "NOTICE: Record already posted";
        }

        return null;
    }

    public function postedCRJ(Request $request): JsonResponse
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode     = trim($request->brcode);
        $startdate  = Carbon::parse($date_periods->start_period);
        $enddate    = Carbon::parse($date_periods->end_period);

        // Single query for the whole month; group by date in PHP — O(1 query) instead of O(days queries).
        $rowsByDate = CRJHead::where('brcode', $brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->select('ordate', 'posted')
            ->get()
            ->groupBy('ordate');

        $statusByDate = [];
        $current = $startdate->copy();

        while ($current->lte($enddate)) {
            $disdate = $current->format('m/d/Y');
            $dayRows = $rowsByDate->get($disdate);

            if (!$dayRows || $dayRows->isEmpty()) {
                $label = 'no data';
            } elseif ($dayRows->where('posted', 1)->count() < $dayRows->count()) {
                $label = 'not posted';
            } else {
                $label = 'POSTED';
            }

            $statusByDate[] = ['brcode' => $brcode, 'ordate' => "$disdate - $label"];
            $current->addDay();
        }

        return response()->json($statusByDate, 200);
    }

    public function postCrj(Request $request): JsonResponse
    {
        $selectedDate = new DateHelperCtrl();
        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode    = $request->brcode;
        $date1     = $date_periods->start_period;
        $date2     = $date_periods->end_period;
        $ordate1   = [$date1, $date2];
        $stampedBy = (string) $request->EmpId . ' [' . date('mdYHi') . ']';
        $jvno1     = Carbon::parse($date1)->format('Y-m') . '-01';
        $jvno2     = Carbon::parse($date2)->format('Y-m') . '-03';
        $today     = date('m/d/Y');
        $monthof   = Carbon::parse($date1)->format('F Y');
        $user      = Auth::user();

        $rschk = tJvDvHead::where('brcode', $brcode)
            ->whereIn('jvnumber', [$jvno1, $jvno2])
            ->where('cancelled', 0)
            ->get();

        if ($rschk->isNotEmpty()) {
            return response()->json(['message' => "ERROR: Either JV # $jvno1 OR $jvno2 exists!"], 400);
        }

        try {

            DB::beginTransaction();

            DB::connection('tfin')
                ->table('fin_tbl_crjhead')
                ->where('brcode', $brcode)
                ->whereBetween('ordate', $ordate1)
                ->update([
                    'posted'   => 1,
                    'postedBy' => $stampedBy,
                ]);

            // Creation of JV
            $sign1 = "";
            $sign2 = "";
            $sign3 = "";

            $rssign = tJvDvHead::select('preparedby', 'checkedby', 'approvedby')
                ->where('brcode', $brcode)
                ->where('cancelled', 0)
                ->orderByDesc('jvdate')
                ->first();

            if ($rssign) {
                $sign1 = trim(strtoupper($rssign->preparedby));
                $sign2 = trim(strtoupper($rssign->checkedby));
                $sign3 = trim(strtoupper($rssign->approvedby));
            }

            // JV -> 01: Realization of GPR
            $this->createJvBlock($brcode, $jvno1, $date1, $date2, $today, $monthof, $sign1, $sign2, $sign3, $stampedBy);

            // JV -> 03: Adjustment on rebates and discounts
            $this->createJvBlock($brcode, $jvno2, $date1, $date2, $today, $monthof, $sign1, $sign2, $sign3, $stampedBy);

            // Backfill areaid for any CRJHead rows that are missing it.
            // Single JOIN UPDATE replaces the previous N individual updates — O(1 query).
            DB::update(
                "
                UPDATE h
                   SET h.areaid = d.areaid
                  FROM TFINANCE.dbo.fin_tbl_crjhead h
                 INNER JOIN TFINANCE.dbo.fin_tbl_crjlot_detail d
                         ON h.contractnumber = d.contractnumber
                        AND d.areaid <> ''
                 WHERE h.brcode = ?
                   AND (h.areaid IS NULL OR h.areaid = '')
                   AND h.contractnumber <> ''
                   AND h.ordate BETWEEN ? AND ?",
                [$brcode, $date1, $date2]
            );

            DB::commit();


            return response()->json(['message' => "Please print JV No. $jvno1 and $jvno2"], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function unpostCrj(Request $request): JsonResponse
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode = $request->brcode;
        $date1 = $date_periods->start_period;
        $date2 = $date_periods->end_period;
        $stampedBy = (string) $request->wc_empid . ' [' . date('mdYHi') . ']';
        $jvno1     = Carbon::parse($date1)->format('Y-m') . '-01';
        $jvno2     = Carbon::parse($date1)->format('Y-m') . '-03';
        $user      = Auth::user();

        $allowedEmpIds = [176, 552, 910];
        if ($user?->DEPARTMENT !== 'MIS' && !in_array((int) $user?->UserId, $allowedEmpIds)) {
            return response()->json(['message' => 'Unauthorized: Only MIS department may unpost CRJ.'], 403);
        }

        try {
            DB::beginTransaction();

            tJvDvHead::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBody::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBodyDetail::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            JvDvAr::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();

            CRJHead::where('brcode', $brcode)
                ->whereBetween('ordate', [$date1, $date2])
                ->update([
                    'posted'  => 0,
                    'remarks' => $stampedBy,
                ]);

            DB::commit();


            return response()->json(['message' => "CRJ Successfully unposted with JV # $jvno1 and $jvno2"], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * RECALCULATE — force a full rebuild of the period.
     *
     * Re-runs the extraction (rebuilds the fin_tbl_crj* tables, inheriting getAllData's guards:
     * previous-month-unposted / already-posted → 400, head office → 400) and, on success, resets
     * the branch-level cache: the 12-hour warm cooldown and the Layer-1 lookup caches
     * (areaGPR / lot-type / expand maps). The per-print PDF + view-data caches are NOT cleared here
     * because those keys depend on the caller's company_code and exact date range; instead the UI
     * re-prints with force=true, which makes each crjprint* controller bypass its cache read and
     * overwrite its own entry with a freshly-computed report.
     */
    public function recalculate(Request $request, CRJCacheService $cache)
    {
        $response = $this->getAllData($request);

        if ($response->getStatusCode() === 200) {
            $brcode = trim((string) $request->brcode);
            $period = sprintf('%04d-%02d', (int) $request->year, (int) $request->month); // YYYY-MM
            $cache->clearBranchCache($brcode, $period, $period);
        }

        return $response;
    }

    public function getAllData(Request $request)
    {
        set_time_limit(0);
        $selectedDate = new DateHelperCtrl();

        $validated = $request->validate([
            'brcode'       => 'required|string|max:10',
            'month' => 'required',
            'year'   => 'required',
        ]);

        if (!$validated) {
            return response()->json(['message' => 'Invalid input. Please provide brcode, start_period, and end_period in the correct format.'], 400);
        }

        $brcode      = trim($request->brcode);
        $user        = Auth::user();
        $dateRange   = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        [$dateFrom, $dateTo, $periodRange, $prevMonthRange] = $this->buildPeriodRanges($dateRange->start_period, $dateRange->end_period);

        $postCheck = (object) [
            'brcode'       => $brcode,
            'start_period' => $dateFrom,
            'end_period'   => $dateTo,
            'prevdate1'    => $prevMonthRange[0],
            'prevdate2'    => $prevMonthRange[1],
        ];

        if ($errorMsg = $this->checkIfPosted($postCheck)) {
            return response()->json(['message' => $errorMsg], 400);
        }

        if ($brcode === '001') {
            return response()->json(['message' => 'ERROR: Head Office?'], 400);
        }

        $iarsDb = $this->resolveIarsDb($brcode);

        try {
            DB::beginTransaction();

            $this->clearExistingCrjData($brcode, $periodRange);

            $cashAccountSet = $this->buildCashAccountSet($iarsDb, $brcode);

            if ($this->hasUnpostedOfficialReceipts($iarsDb, $brcode, [$dateFrom, $dateTo])) {
                DB::rollBack();
                return response()->json(['message' => 'NOTICE: There are unposted ORs!'], 400);
            }

            $officialReceipts   = $this->fetchOfficialReceipts($iarsDb, $brcode, [$dateFrom, $dateTo]);
            $processedContracts = [];
            $balanceErrors      = [];

            foreach ($officialReceipts as $receipt) {
                $error = $this->processOfficialReceipt(
                    $iarsDb,
                    $brcode,
                    $receipt,
                    $cashAccountSet,
                    [$dateFrom, $dateTo],
                    $periodRange,
                    $processedContracts,
                    $balanceErrors
                );

                if ($error instanceof JsonResponse) {
                    DB::rollBack();
                    return $error;
                }
            }

            $this->syncCancelledContracts($iarsDb, $brcode, $dateTo);

            if ($brcode === self::BINAN_BRCODE) {
                $this->applyBinanAccountRemaps($brcode);
            }

            DB::commit();


            return response()->json([
                'new_contracts'  => $processedContracts,
                'balance_errors' => $balanceErrors,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    // Period / date helpers

    // Returns [$dateFrom, $dateTo, $periodRange, $prevMonthRange].
    private function buildPeriodRanges(string $startPeriod, string $endPeriod): array
    {
        $dateFrom       = date('m/d/Y H:i', strtotime($startPeriod . ' 0:00'));
        $dateTo         = date('m/d/Y H:i', strtotime($endPeriod . ' 23:59'));
        $prevMonthStart = Carbon::parse($startPeriod)->startOfMonth()->subMonth();

        return [
            $dateFrom,
            $dateTo,
            [$startPeriod, $endPeriod],
            [
                $prevMonthStart->format('Y-m-d'),
                $prevMonthStart->copy()->endOfMonth()->format('Y-m-d'),
            ],
        ];
    }

    // Setup / teardown helpers

    private function clearExistingCrjData(string $brcode, array $periodRange): void
    {
        $existingUids = CRJHead::where('brcode', $brcode)
            ->whereBetween('ordate', $periodRange)
            ->pluck('uid');

        if ($existingUids->isNotEmpty()) {
            CRJHead::whereIn('uid', $existingUids)->delete();
            CRJLot::whereIn('headuid', $existingUids)->delete();
            CRJLotDetail::whereIn('headuid', $existingUids)->delete();
            CRJSundries::whereIn('headuid', $existingUids)->delete();
        }
    }

    private function buildCashAccountSet(string $iarsDb, string $brcode): array
    {
        $set = [];
        DB::table("{$iarsDb}.dbo.tCashAccounts")
            ->whereRaw("LEFT(acctcode, 7) = '100 100'")
            ->where('brcode', $brcode)
            ->select('acctcode')
            ->orderBy('acctcode')
            ->get()
            ->each(function ($row) use (&$set) {
                $code = strtoupper(trim($row->acctcode));
                if (substr($code, 0, 8) !== '100 1000') {
                    $set[$code] = true;
                }
            });

        return $set;
    }

    private function hasUnpostedOfficialReceipts(string $iarsDb, string $brcode, array $dateRange): bool
    {
        return DB::table("{$iarsDb}.dbo.tOrMast")
            ->leftJoin("{$iarsDb}.dbo.tOrDetail", 'tOrMast.UniqueId', '=', 'tOrDetail.headuid')
            ->where('tOrMast.brcode', $brcode)
            ->whereBetween('tOrMast.ordate', $dateRange)
            ->where('tOrMast.posted', 0)
            ->where('tOrMast.cancelled', 0)
            ->exists();
    }

    private function fetchOfficialReceipts(string $iarsDb, string $brcode, array $dateRange): Collection
    {
        return DB::table("{$iarsDb}.dbo.tOrMast")
            ->select(
                'uniqueid',
                'recfromname',
                'orsource',
                'ornumber',
                'ordate',
                'refdoc',
                'refnumber',
                'checknumber',
                'bankname',
                'amount',
                'chkamount',
                'cardamount'
            )
            ->selectRaw('COALESCE(cancelled, 0) AS cancelled, vat')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', $dateRange)
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->orderBy('ordate')
            ->get();
    }

    // Main per-OR processor

    // Processes one official receipt row.
    // Returns a JsonResponse on hard failure, null on success.
    // Ledger mismatches are collected into $balanceErrors (not a hard failure).
    // Mutates $processedContracts and $balanceErrors in place.
    private function processOfficialReceipt(
        string $iarsDb,
        string $brcode,
        object $receipt,
        array  $cashAccountSet,
        array  $dateRange,
        array  $periodRange,
        array  &$processedContracts,
        array  &$balanceErrors
    ): ?JsonResponse {
        $orId        = intval($receipt->uniqueid);
        $payee       = StringHelperCtrl::toHtml($receipt->recfromname);
        $rawSource   = trim($receipt->orsource);
        $orNumber    = trim($receipt->ornumber);
        $orDate      = $receipt->ordate;
        $refDocType  = intval($receipt->refdoc);
        $refNumber   = strtoupper(trim($receipt->refnumber));
        $cashAmount  = round(floatval($receipt->amount), 2);
        $checkAmount = round(floatval($receipt->chkamount), 2);
        $cardAmount  = round(floatval($receipt->cardamount), 2);
        $isCancelled = intval($receipt->cancelled) === 1;
        $vatRate     = floatval($receipt->vat);

        if ($vatRate >= 1) {
            $vatRate = self::VAT_RATE_NORMALIZED;
        }

        $totalAmount         = $cashAmount + $checkAmount + $cardAmount;
        $orStatus            = $isCancelled ? 'CANCELLED' : 'GOOD';
        $matchedCashAccounts = $this->resolveMatchedCashAccounts($iarsDb, $orId, $cashAccountSet, $periodRange);

        [$contractNumber, $contractYear, $trivantageType] = $this->resolveContractInfo(
            $iarsDb,
            $brcode,
            $refDocType,
            $refNumber
        );

        $areaId        = $this->resolveHeadAreaId($iarsDb, $refDocType, $refNumber, $contractNumber);
        $normalizedSrc = $this->normalizeOrSource($brcode, $rawSource);

        CRJHead::create([
            'brcode'         => $brcode,
            'orsource'       => $normalizedSrc,
            'ornumber'       => $orNumber,
            'ordate'         => $orDate,
            'contractnumber' => $contractNumber,
            'payee'          => trim($payee),
            'amount'         => $totalAmount,
            'cash'           => $cashAmount,
            'card'           => $cardAmount,
            'chk'            => $checkAmount,
            'orstatus'       => $orStatus,
            'netvat'         => 0,
            'vat'            => 0,
            'vatincome'      => 0,
            'vatrate'        => 0,
            'origsource'     => $rawSource,
            'areaid'         => $areaId,
        ]);

        if ($isCancelled) {
            return null;
        }

        $headUid = CRJHead::where('brcode', $brcode)
            ->where('orsource', $normalizedSrc)
            ->where('ornumber', $orNumber)
            ->whereBetween('ordate', $dateRange)
            ->orderByDesc('uid')
            ->value('uid') ?? 0;

        // Accumulates vatable amount, vatincome, and the effective vatrate for the head update.
        $vatAccumulator = ['vatable' => 0.0, 'vatincome' => 0.0, 'vatrate' => $vatRate];

        if ($contractNumber !== '') {
            $mismatch = $this->processContractedReceipt(
                $iarsDb,
                $brcode,
                $orNumber,
                $contractNumber,
                $contractYear,
                $trivantageType,
                $normalizedSrc,
                $headUid,
                $matchedCashAccounts,
                $dateRange,
                $vatAccumulator,
                $processedContracts
            );

            if ($mismatch !== null) {
                // CamelCase keys alongside the display fields ($mismatch's ornumber/orsource/...)
                // are what ORReposting::repost expects to unpost+rebuild this OR. OrSource must
                // stay RAW (not $normalizedSrc) — contractPayments looks up tOrMast/tOrDetail by
                // the source as originally posted, and normalizeOrSource rewrites it for branch 021.
                $balanceErrors[] = array_merge($mismatch, [
                    'OrNumber'  => $orNumber,
                    'OrSource'  => $rawSource,
                    'RefDoc'    => $refDocType,
                    'RefNumber' => $contractNumber,
                    'RefDate'   => $orDate,
                    'Cash'      => $totalAmount,
                ]);
                return null;
            }
        } else {
            $error = $this->processNonContractedReceipt(
                $iarsDb,
                $brcode,
                $orId,
                $orNumber,
                $refNumber,
                $normalizedSrc,
                $headUid,
                $periodRange,
                $vatAccumulator
            );

            if ($error instanceof JsonResponse) {
                return $error;
            }
        }

        if ($vatAccumulator['vatrate'] > 0 && $vatAccumulator['vatable'] > 0) {
            $computedVat = $vatAccumulator['vatable']
                - round($vatAccumulator['vatable'] / (1 + $vatAccumulator['vatrate']), 2);

            CRJHead::where('brcode', $brcode)
                ->where('orsource', $normalizedSrc)
                ->where('ornumber', $orNumber)
                ->update([
                    'netvat'    => round($vatAccumulator['vatable'] / (1 + $vatAccumulator['vatrate']), 2),
                    'vatrate'   => $vatAccumulator['vatrate'],
                    'vat'       => $computedVat,
                    'vatincome' => $vatAccumulator['vatincome'],
                ]);
        }

        return null;
    }

    // Per-OR: cash-account lookup
    private function resolveMatchedCashAccounts(string $iarsDb, int $orId, array $cashAccountSet, array $periodRange): array
    {
        $matched = [];

        DB::table("{$iarsDb}.dbo.tOrDetail")
            ->select('glcode', 'glname', 'debit')
            ->where('headuid', $orId)
            // ->whereBetween('TrDate', $periodRange) // TODO: ISSUE #1: old vs new OR Entry
            ->get()
            ->each(function ($row) use ($cashAccountSet, &$matched) {
                $code = strtoupper(trim($row->glcode));
                if (isset($cashAccountSet[$code])) {
                    $matched[] = [
                        'cashcode' => $code,
                        'cashname' => strtoupper(str_replace(['Ã\'', 'Ñ'], 'N', trim($row->glname))),
                        'cashamt'  => round(floatval($row->debit), 2),
                    ];
                }
            });

        return $matched;
    }

    // Per-OR: contract resolution

    // Returns [$contractNumber, $contractYear, $trivantageType].
    private function resolveContractInfo(
        string $iarsDb,
        string $brcode,
        int    $refDocType,
        string $refNumber
    ): array {
        $columnMap = [3 => 'tPNPA.OPNumber', 4 => 'tPNPA.ContractNumber'];

        if (!isset($columnMap[$refDocType])) {
            return ['', self::DEFAULT_CONTRACT_YEAR, ''];
        }

        $row = DB::table("{$iarsDb}.dbo.tPNPA")
            ->leftJoin("{$iarsDb}.dbo.tTrivPlan", 'tPNPA.ContractNumber', '=', 'tTrivPlan.ContractNumber')
            ->where('tPNPA.BrCode', $brcode)
            ->where($columnMap[$refDocType], $refNumber)
            ->select('tPNPA.ContractNumber', 'tPNPA.ContractYear', 'tTrivPlan.TrivType')
            ->first();

        if (!$row) {
            return ['', self::DEFAULT_CONTRACT_YEAR, ''];
        }

        return [
            strtoupper(trim($row->ContractNumber)),
            intval($row->ContractYear),
            is_null($row->TrivType) ? '' : strtoupper(trim($row->TrivType)),
        ];
    }

    // Contracted OR path
    // Returns null on success, or a mismatch record array when the ledger does not balance.

    private function processContractedReceipt(
        string $iarsDb,
        string $brcode,
        string $orNumber,
        string $contractNumber,
        int    $contractYear,
        string $trivantageType,
        string $normalizedSrc,
        int    $headUid,
        array  $matchedCashAccounts,
        array  $dateRange,
        array  &$vatAccumulator,
        array  &$processedContracts
    ): ?array {
        $contractLots = $this->fetchContractLots($iarsDb, $brcode, $contractNumber);

        $ledgerEntry = DB::table("{$iarsDb}.dbo.tSlBody")
            ->select(
                'cashinbank',
                'mimonth',
                'contreclot',
                'contrecplan',
                'intinclot',
                'intincplan',
                'acctcode',
                'debit',
                'credit',
                'insuranceprem'
            )
            ->whereIn('refdoc', ['OR', 'SM', 'BC', 'CSBI', 'BOC'])
            ->where('contractnumber', $contractNumber)
            ->where('refnumber', $orNumber)
            ->where('brcode', $brcode)
            ->first();

        if (!$ledgerEntry) {
            return null;
        }

        $parsed = $this->parseLedgerEntry($ledgerEntry);

        // Classify mimonth payment types; also handles the no-mimonth fallback.
        $payAmounts = $this->classifyPaymentTypes(
            $parsed['monthTypeLines'],
            $parsed['principalLines'],
            $parsed['interestLines'],
            $parsed['mimonthRaw']
        );

        $this->writeMiMonthOrFallbackLots(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $iarsDb,
            $contractNumber,
            $contractYear,
            $contractLots,
            $headUid,
            $payAmounts,
            $vatAccumulator,
            $processedContracts
        );

        $fallbackCashWritten = $this->writeCashInBankSundries(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $headUid,
            $contractYear,
            $parsed['cashInBank'],
            $matchedCashAccounts
        );

        $this->writeEpiPrincipalSundry(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $headUid,
            $contractYear,
            $parsed['epiPrincipal'],
            $trivantageType,
            $vatAccumulator
        );

        $this->writeEpiInterestSundry(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $headUid,
            $contractYear,
            $parsed['epiInterest'],
            $trivantageType,
            $vatAccumulator
        );

        $this->writeInsuranceSundry(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $headUid,
            $contractYear,
            $parsed['insurance'],
            $vatAccumulator
        );

        [$extraDebit, $extraCredit] = $this->writeAdditionalLedgerSundries(
            $brcode,
            $normalizedSrc,
            $orNumber,
            $headUid,
            $contractYear,
            $contractNumber,
            $contractLots,
            $parsed,
            $vatAccumulator,
            $fallbackCashWritten
        );

        // Ledger balance verification
        $ledgerCredit = round(
            $extraCredit
                + $parsed['insurance']
                + $parsed['epiPrincipal']
                + $parsed['epiInterest']
                + $payAmounts['dp'][0]          + $payAmounts['dp'][1]
                + $payAmounts['fp'][0]          + $payAmounts['fp'][1]
                + $payAmounts['installment'][0] + $payAmounts['installment'][1]
                + $payAmounts['cash'][0]        + $payAmounts['cash'][1],
            2
        );
        $ledgerDebit = round($parsed['cashInBank'] + $extraDebit, 2);

        if ($ledgerCredit != $ledgerDebit) {
            // Keep CRJHead (for reference), purge only this OR's child records.
            // CRJLot::where('headuid', $headUid)->delete();
            // CRJLotDetail::where('headuid', $headUid)->delete();
            // CRJSundries::where('headuid', $headUid)->delete();

            return [
                'contractnumber' => $contractNumber,
                'ornumber'       => $orNumber,
                'orsource'       => $normalizedSrc,
                'debit'          => $ledgerDebit,
                'credit'         => $ledgerCredit,
                'difference'     => round($ledgerDebit - $ledgerCredit, 2),
            ];
        }

        return null;
    }

    private function fetchContractLots(string $iarsDb, string $brcode, string $contractNumber): Collection
    {
        $lots = DB::table("{$iarsDb}.dbo.tSlLots")
            ->select('tab1.areaid', 'tab1.areaname', 'tab1.lotid', 'tab1.lotprice', 'tab1.totalprice')
            ->leftJoin(
                DB::raw("(
                    SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice
                    FROM {$iarsDb}.dbo.tPNPA
                    LEFT JOIN (
                        SELECT tLotBuyBody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice
                        FROM {$iarsDb}.dbo.tLotBuyBody
                        LEFT JOIN (
                            SELECT tLots.*, areaname
                            FROM {$iarsDb}.dbo.tLots
                            LEFT JOIN {$iarsDb}.dbo.lbBranchLotArea ON tLots.areaid = lbBranchLotArea.areaid
                        ) AS tbl2 ON tLotBuyBody.lotid = tbl2.lotid
                    ) AS tbl1 ON tPNPA.buyerscode = tbl1.buyerscode
                    WHERE contractnumber = '{$contractNumber}'
                ) AS tab1"),
                'tSlLots.contractnumber',
                '=',
                'tab1.contractnumber'
            )
            ->where('tSlLots.contractnumber', $contractNumber)
            ->where('tSlLots.brcode', $brcode)
            ->distinct()
            ->get();

        if ($lots->isEmpty() || $lots[0]->lotprice == 0) {
            // Fallback (04072025): index corruption on primary query.
            $lots = DB::table("{$iarsDb}.dbo.tSlLots")
                ->select(
                    'tLots.areaid',
                    'lbBranchLotArea.areaname',
                    'tLotBuyBody.lotid',
                    DB::raw('MAX(tPNPA.contractprice) as lotprice'),
                    DB::raw('MAX(tPNPA.contractprice) as totalprice')
                )
                ->join("{$iarsDb}.dbo.tPNPA", 'tSlLots.contractnumber', '=', 'tPNPA.contractnumber')
                ->join("{$iarsDb}.dbo.tLotBuyBody", 'tPNPA.buyerscode', '=', 'tLotBuyBody.buyerscode')
                ->join("{$iarsDb}.dbo.tLots", 'tLotBuyBody.lotid', '=', 'tLots.lotid')
                ->join("{$iarsDb}.dbo.lbBranchLotArea", 'lbBranchLotArea.AreaId', '=', 'tLots.AreaId')
                ->where('tSlLots.contractnumber', $contractNumber)
                ->where('tSlLots.brcode', $brcode)
                ->groupBy('tLots.areaid', 'lbBranchLotArea.areaname', 'tLotBuyBody.lotid')
                ->distinct()
                ->get();
        }

        return $lots;
    }

    // Parses all CR-delimited fields from a tSlBody row into scalar totals and line arrays.
    // Accumulates cashInBank, insurance, epiPrincipal, epiInterest as numeric totals.
    private function parseLedgerEntry(object $entry): array
    {
        $split = fn(string $field): array => explode("\r", $field);

        $cashInBankLines = $split($entry->cashinbank);
        $insuranceLines  = $split($entry->insuranceprem);
        $epiPrinLines    = $split($entry->contrecplan);
        $epiInterLines   = $split($entry->intincplan);

        return [
            'cashInBank'     => array_sum(array_map([$this->helpers, 'parseAmount'], $cashInBankLines)),
            'insurance'      => array_sum(array_map([$this->helpers, 'parseAmount'], $insuranceLines)),
            'epiPrincipal'   => array_sum(array_map([$this->helpers, 'parseAmount'], $epiPrinLines)),
            'epiInterest'    => array_sum(array_map([$this->helpers, 'parseAmount'], $epiInterLines)),
            'mimonthRaw'     => $entry->mimonth,
            'acctcodeRaw'    => $entry->acctcode,
            'monthTypeLines' => $split($entry->mimonth),
            'principalLines' => $split($entry->contreclot),
            'interestLines'  => $split($entry->intinclot),
            'acctcodeLines'  => $split($entry->acctcode),
            'debitLines'     => $split($entry->debit),
            'creditLines'    => $split($entry->credit),
        ];
    }

    // Classifies mimonth payment type strings into fp/dp/installment/cash buckets.
    // When mimonth is empty, sums contreclot/intinclot directly into installment.
    // Returns ['fp'=>[p,i], 'dp'=>[p,i], 'installment'=>[p,i], 'cash'=>[p,i], '_mimonthRaw'=>string].
    private function classifyPaymentTypes(
        array  $monthTypeLines,
        array  $principalLines,
        array  $interestLines,
        string $mimonthRaw
    ): array {
        $totals = ['fp' => [0.0, 0.0], 'dp' => [0.0, 0.0], 'installment' => [0.0, 0.0], 'cash' => [0.0, 0.0], '_mimonthRaw' => $mimonthRaw];

        if (trim($mimonthRaw) === '') {
            // No mimonth — treat the entire contreclot/intinclot as installment.
            foreach ($principalLines as $item) $totals['installment'][0] += $this->helpers->parseFormattedAmount($item);
            foreach ($interestLines  as $item) $totals['installment'][1] += $this->helpers->parseFormattedAmount($item);
            return $totals;
        }

        $monthNames = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];

        foreach ($monthTypeLines as $i => $rawType) {
            $type = strtoupper(trim(str_replace(['[', ']'], '', $rawType)));
            $p    = $this->helpers->parseFormattedAmount($principalLines[$i] ?? 0);
            $intr = $this->helpers->parseFormattedAmount($interestLines[$i] ?? 0);

            if (in_array($type, ['FP', 'FULLPAYMENT'], true)) {
                $totals['fp'][0]            += $p;
                $totals['fp'][1]            += $intr;
            } elseif (in_array($type, ['AT NEED', 'AT-NEED', 'CASH'], true)) {
                $totals['cash'][0]          += $p;
                $totals['cash'][1]          += $intr;
            } elseif (in_array($type, ['DP', 'DOWNPAYMENT'], true)) {
                $totals['dp'][0]            += $p;
                $totals['dp'][1]            += $intr;
            } elseif (in_array(substr($type, 0, 3), $monthNames, true)) {
                $totals['installment'][0]   += $p;
                $totals['installment'][1]   += $intr;
            }
        }

        return $totals;
    }

    // Writes CRJLot + CRJLotDetail rows for all classified payment types.
    // Handles both mimonth and no-mimonth paths (the latter via classifyPaymentTypes).
    private function writeMiMonthOrFallbackLots(
        string     $brcode,
        string     $normalizedSrc,
        string     $orNumber,
        string     $iarsDb,
        string     $contractNumber,
        int        $contractYear,
        Collection $contractLots,
        int        $headUid,
        array      $payAmounts,
        array      &$vatAccumulator,
        array      &$processedContracts
    ): void {
        [$fpP, $fpI]   = $payAmounts['fp'];
        [$dpP, $dpI]   = $payAmounts['dp'];
        [$insP, $insI] = $payAmounts['installment'];
        [$csP, $csI]   = $payAmounts['cash'];

        if ($fpP != 0 || $fpI != 0) {
            $fullPayType = $this->resolveFullPaymentType($iarsDb, $brcode, $contractNumber);
            $vatAccumulator['vatable'] += $fpP + $fpI;
            array_push($processedContracts, ...$this->writeLotAndDetail(
                $brcode,
                $normalizedSrc,
                $orNumber,
                $fullPayType,
                $fpP,
                $fpI,
                0.0,
                $headUid,
                $contractYear,
                $contractNumber,
                $contractLots
            ));
        }

        if ($dpP != 0 || $dpI != 0) {
            $vatAccumulator['vatable'] += $dpP + $dpI;
            array_push($processedContracts, ...$this->writeLotAndDetail(
                $brcode,
                $normalizedSrc,
                $orNumber,
                'dp',
                $dpP,
                $dpI,
                0.0,
                $headUid,
                $contractYear,
                $contractNumber,
                $contractLots
            ));
        }

        if ($csP != 0 || $csI != 0) {
            $vatAccumulator['vatable'] += $csP + $csI;
            array_push($processedContracts, ...$this->writeLotAndDetail(
                $brcode,
                $normalizedSrc,
                $orNumber,
                'cash',
                $csP,
                $csI,
                0.0,
                $headUid,
                $contractYear,
                $contractNumber,
                $contractLots
            ));
        }

        if ($insP != 0 || $insI != 0) {
            $vatComponent = $insI - round($insI / self::VAT_DIVISOR, 2);
            $vatAccumulator['vatable'] += $insP + $insI;

            // singleLotOverride = true only when there was a real mimonth list.
            $singleLotOverride = trim($payAmounts['_mimonthRaw'] ?? '') !== '';
            // zeroPriceFallback = false only when there was no mimonth (raw accumulation path).
            $zeroPriceFallback = $singleLotOverride;

            array_push($processedContracts, ...$this->writeLotAndDetail(
                $brcode,
                $normalizedSrc,
                $orNumber,
                'installment',
                $insP,
                $insI,
                $vatComponent,
                $headUid,
                $contractYear,
                $contractNumber,
                $contractLots,
                $singleLotOverride,
                $zeroPriceFallback
            ));
        }
    }

    private function resolveFullPaymentType(string $iarsDb, string $brcode, string $contractNumber): string
    {
        // Legacy parity: charfp becomes 'cash' the instant saleid==1. The legacy
        // tCashSales/tATNeed lookups were dead code (only reachable when already 'cash'),
        // so the effective rule is simply saleid==1 → 'cash', otherwise 'fp'.
        $contract = DB::table("{$iarsDb}.dbo.tPNPA")
            ->select('saleid', 'tPNPA.OPNumber')
            ->leftJoin("{$iarsDb}.dbo.tOrderPayment", 'tPNPA.OPNumber', '=', 'tOrderPayment.OPNumber')
            ->where('tPNPA.brcode', $brcode)
            ->where('tPNPA.contractnumber', $contractNumber)
            ->first();

        return ($contract && intval($contract->saleid) == 1) ? 'cash' : 'fp';
    }

    // Sundry writers
    // Returns true when FALLBACK_CASH_ACCOUNT (100 900-01) was written here, so the
    // ledger-detail writer can skip its own copy of the same code (source data double-encodes
    // cash in both tSlBody.cashinbank and the tSlBody.acctcode detail for some ORs).
    private function writeCashInBankSundries(
        string $brcode,
        string $normalizedSrc,
        string $orNumber,
        int    $headUid,
        int    $contractYear,
        float  $cashInBank,
        array  $matchedCashAccounts
    ): bool {
        if ($cashInBank == 0) {
            return false;
        }

        if (!empty($matchedCashAccounts)) {
            $wroteFallbackCode = false;
            foreach ($matchedCashAccounts as $account) {
                CRJSundries::create([
                    'brcode'       => $brcode,
                    'orsource'     => $normalizedSrc,
                    'ornumber'     => $orNumber,
                    'acctcode'     => $account['cashcode'],
                    'debit'        => $account['cashamt'],
                    'credit'       => 0,
                    'remarks'      => '',
                    'contractyear' => $contractYear,
                    'headuid'      => $headUid,
                ]);
                if (trim($account['cashcode']) === self::FALLBACK_CASH_ACCOUNT) {
                    $wroteFallbackCode = true;
                }
            }
            return $wroteFallbackCode;
        }

        // No matched cash account found — use fallback code.
        CRJSundries::create([
            'brcode'       => $brcode,
            'orsource'     => $normalizedSrc,
            'ornumber'     => $orNumber,
            'acctcode'     => self::FALLBACK_CASH_ACCOUNT,
            'debit'        => $cashInBank,
            'credit'       => 0,
            'remarks'      => '',
            'contractyear' => $contractYear,
            'headuid'      => $headUid,
        ]);

        return true;
    }

    private function writeEpiPrincipalSundry(
        string $brcode,
        string $normalizedSrc,
        string $orNumber,
        int    $headUid,
        int    $contractYear,
        float  $epiPrincipal,
        string $trivantageType,
        array  &$vatAccumulator
    ): void {
        if ($epiPrincipal == 0) {
            return;
        }

        $acctMap  = ['TRIVANTAGE GOLD' => '100 200-06', 'TRIVANTAGE PLUS' => '100 200-03'];
        $acctCode = $acctMap[$trivantageType] ?? '100 200-02';

        if ($trivantageType !== 'TRIVANTAGE GOLD' && $vatAccumulator['vatrate'] > 0) {
            $vatAccumulator['vatable'] += $epiPrincipal;
        }

        CRJSundries::create([
            'brcode'       => $brcode,
            'orsource'     => $normalizedSrc,
            'ornumber'     => $orNumber,
            'acctcode'     => $acctCode,
            'debit'        => 0,
            'credit'       => $epiPrincipal,
            'remarks'      => $trivantageType,
            'contractyear' => $contractYear,
            'headuid'      => $headUid,
        ]);
    }

    private function writeEpiInterestSundry(
        string $brcode,
        string $normalizedSrc,
        string $orNumber,
        int    $headUid,
        int    $contractYear,
        float  $epiInterest,
        string $trivantageType,
        array  &$vatAccumulator
    ): void {
        if ($epiInterest == 0) {
            return;
        }

        if ($trivantageType === 'TRIVANTAGE GOLD') {
            CRJSundries::create([
                'brcode'       => $brcode,
                'orsource'     => $normalizedSrc,
                'ornumber'     => $orNumber,
                'acctcode'     => '400 200-05',
                'debit'        => 0,
                'credit'       => $epiInterest,
                'remarks'      => $trivantageType,
                'contractyear' => $contractYear,
                'headuid'      => $headUid,
            ]);
            return;
        }

        $vatComponent = 0.0;
        if ($vatAccumulator['vatrate'] > 0) {
            $vatAccumulator['vatable'] += $epiInterest;
            $vatComponent = $epiInterest - round($epiInterest / self::VAT_DIVISOR, 2);
        }
        $vatAccumulator['vatincome'] += $vatComponent;

        CRJSundries::create([
            'brcode'       => $brcode,
            'orsource'     => $normalizedSrc,
            'ornumber'     => $orNumber,
            'acctcode'     => '400 200-03',
            'debit'        => 0,
            'credit'       => $epiInterest,
            'remarks'      => $trivantageType,
            'contractyear' => $contractYear,
            'headuid'      => $headUid,
            'vat'          => $vatComponent,
        ]);
    }

    private function writeInsuranceSundry(
        string $brcode,
        string $normalizedSrc,
        string $orNumber,
        int    $headUid,
        int    $contractYear,
        float  $insurance,
        array  &$vatAccumulator
    ): void {
        if ($insurance == 0) {
            return;
        }

        $vatComponent = 0.0;
        if ($vatAccumulator['vatrate'] > 0) {
            $vatAccumulator['vatable'] += $insurance;
            $vatComponent = $insurance - round($insurance / self::VAT_DIVISOR, 2);
            $vatAccumulator['vatincome'] += $vatComponent;
        }
        $vatAccumulator['vatincome'] += $insurance;

        CRJSundries::create([
            'brcode'       => $brcode,
            'orsource'     => $normalizedSrc,
            'ornumber'     => $orNumber,
            'acctcode'     => '400 400-27',
            'debit'        => 0,
            'credit'       => $insurance,
            'remarks'      => '',
            'contractyear' => $contractYear,
            'headuid'      => $headUid,
            'vat'          => $vatComponent,
        ]);
    }

    // Writes sundries from the acctcode/debit/credit lines in tSlBody.
    // Returns [totalDebit, totalCredit] accumulated across those lines.
    private function writeAdditionalLedgerSundries(
        string     $brcode,
        string     $normalizedSrc,
        string     $orNumber,
        int        $headUid,
        int        $contractYear,
        string     $contractNumber,
        Collection $contractLots,
        array      $parsed,
        array      &$vatAccumulator,
        bool       $fallbackCashWritten = false
    ): array {
        if (trim($parsed['acctcodeRaw']) === '') {
            return [0.0, 0.0];
        }

        $totalDebit  = 0.0;
        $totalCredit = 0.0;

        foreach ($parsed['acctcodeLines'] as $i => $rawCode) {
            $acctCode = trim($rawCode);
            if ($acctCode === '') {
                continue;
            }
            $acctCode = self::ACCTCODE_REMAP[$acctCode] ?? $acctCode;

            // Source double-encodes cash: cashinbank already wrote FALLBACK_CASH_ACCOUNT
            // (writeCashInBankSundries). Skip the ledger-detail copy so it isn't duplicated
            // in the print/JV — and keep it out of the debit/credit balance check too, so
            // the imbalance flag reflects the true entry instead of the duplicate.
            if ($fallbackCashWritten && $acctCode === self::FALLBACK_CASH_ACCOUNT) {
                continue;
            }

            $debitAmt  = $this->helpers->parseFormattedAmount($parsed['debitLines'][$i] ?? 0);
            $creditAmt = $this->helpers->parseFormattedAmount($parsed['creditLines'][$i] ?? 0);
            $totalDebit  += $debitAmt;
            $totalCredit += $creditAmt;

            $vatComponent = 0.0;
            $acctPrefix   = intval(explode(' ', $acctCode)[0]);

            // Income accounts: compute VAT component if applicable. (11292018: skip 400 300-02)
            if (
                $acctPrefix >= 400 && $acctPrefix <= 499
                && $vatAccumulator['vatrate'] > 0
                && $acctCode !== '400 300-02'
            ) {
                $net           = round(($creditAmt - $debitAmt) / self::VAT_DIVISOR, 2);
                $vatComponent  = ($creditAmt - $debitAmt) - $net;
                $vatAccumulator['vatable']   += ($creditAmt - $debitAmt);
                $vatAccumulator['vatincome'] += $vatComponent;
            }

            CRJSundries::create([
                'brcode'       => $brcode,
                'orsource'     => $normalizedSrc,
                'ornumber'     => $orNumber,
                'acctcode'     => $acctCode,
                'debit'        => $debitAmt,
                'credit'       => $creditAmt,
                'remarks'      => '',
                'contractyear' => $contractYear,
                'headuid'      => $headUid,
                'vat'          => $vatComponent,
            ]);

            if ($acctCode === '502 210') {
                $this->writeLotDetailsForCode502210(
                    $brcode,
                    $normalizedSrc,
                    $orNumber,
                    $headUid,
                    $contractNumber,
                    $contractYear,
                    $contractLots
                );
            }
        }

        return [$totalDebit, $totalCredit];
    }

    private function writeLotDetailsForCode502210(
        string     $brcode,
        string     $normalizedSrc,
        string     $orNumber,
        int        $headUid,
        string     $contractNumber,
        int        $contractYear,
        Collection $contractLots
    ): void {
        $alreadyExists = DB::connection('tfinance')
            ->table('fin_tbl_crjlot_detail')
            ->where('brcode', $brcode)
            ->where('orsource', $normalizedSrc)
            ->where('ornumber', $orNumber)
            ->exists();

        if ($alreadyExists) {
            return;
        }

        foreach ($contractLots as $lot) {
            CRJLotDetail::create([
                'brcode'         => $brcode,
                'orsource'       => $normalizedSrc,
                'ornumber'       => $orNumber,
                'lotid'          => $lot->lotid,
                'areaid'         => $lot->areaid,
                'areaname'       => str_replace(['?', 'Ñ'], 'N', $lot->areaname),
                'lotprice'       => round(floatval($lot->lotprice), 2),
                'totalprice'     => round(floatval($lot->totalprice), 2),
                'paytype'        => 'dp',
                'principal'      => 0,
                'interest'       => 0,
                'contractnumber' => $contractNumber,
                'contractyear'   => $contractYear,
                'headuid'        => $headUid,
            ]);
        }
    }

    // Non-contracted OR path
    private function processNonContractedReceipt(
        string $iarsDb,
        string $brcode,
        int    $orId,
        string $orNumber,
        string $refNumber,
        string $normalizedSrc,
        int    $headUid,
        array  $periodRange,
        array  &$vatAccumulator
    ): ?JsonResponse {
        $orDetails = DB::table("{$iarsDb}.dbo.tOrDetail")
            ->select('tOrDetail.glcode', 'tOrDetail.debit', 'tOrDetail.credit', 'tOrMast.vat')
            ->leftJoin("{$iarsDb}.dbo.tOrMast", 'tOrDetail.headuid', '=', 'tOrMast.uniqueid')
            ->where('tOrDetail.headuid', $orId)
            // ->whereBetween('tOrDetail.TrDate', $periodRange) // TODO: ISSUE #1: old vs new OR Entry
            ->get();

        foreach ($orDetails as $detail) {
            $acctCode  = trim($detail->glcode);
            $acctCode  = self::ACCTCODE_REMAP[$acctCode] ?? $acctCode;
            $debitAmt  = round(floatval($detail->debit), 2);
            $creditAmt = round(floatval($detail->credit), 2);

            $effectiveVatRate = round(floatval($detail->vat), 2);
            if ($effectiveVatRate >= 1) $effectiveVatRate = self::VAT_RATE_NORMALIZED;
            $vatDivisor = 1 + $effectiveVatRate;

            $vatComponent = 0.0;
            $acctPrefix   = intval(explode(' ', $acctCode)[0]);

            if ($acctPrefix >= 400 && $acctPrefix <= 499 && $acctCode !== '400 300-02') {
                $net          = round(($creditAmt - $debitAmt) / $vatDivisor, 2);
                $vatComponent = ($creditAmt - $debitAmt) - $net;
                $vatAccumulator['vatable']   += ($creditAmt - $debitAmt);
                $vatAccumulator['vatincome'] += $vatComponent;
            }

            if ($acctCode === '200 600-25' && $creditAmt > 0) {
                $error = $this->processReservationDeposit(
                    $iarsDb,
                    $brcode,
                    $orNumber,
                    $refNumber,
                    $normalizedSrc,
                    $headUid,
                    $periodRange,
                    $creditAmt,
                    $debitAmt
                );
                if ($error instanceof JsonResponse) {
                    return $error;
                }
            }

            CRJSundries::create([
                'brcode'       => $brcode,
                'orsource'     => $normalizedSrc,
                'ornumber'     => $orNumber,
                'acctcode'     => $acctCode,
                'debit'        => $debitAmt,
                'credit'       => $creditAmt,
                'remarks'      => '',
                'contractyear' => self::DEFAULT_CONTRACT_YEAR,
                'headuid'      => $headUid,
                'vat'          => $vatComponent,
            ]);
        }

        return null;
    }

    private function processReservationDeposit(
        string $iarsDb,
        string $brcode,
        string $orNumber,
        string $refNumber,
        string $normalizedSrc,
        int    $headUid,
        array  $periodRange,
        float  $creditAmt,
        float  $debitAmt
    ): ?JsonResponse {
        CRJLot::create([
            'brcode'    => $brcode,
            'orsource'  => $normalizedSrc,
            'ornumber'  => $orNumber,
            'paytype'   => 'reserve',
            'principal' => $creditAmt,
            'interest'  => $debitAmt,
            'headuid'   => $headUid,
        ]);

        $reservationLots = DB::table("{$iarsDb}.dbo.tLotResBody")
            ->select('tab1.lotid', 'tab1.areaid', 'tab1.areaname', 'tLotResBody.lotprice', 'tLotResBody.totalprice')
            ->leftJoin(
                DB::raw("(
                    SELECT tLots.*, lbBranchLotArea.areaname
                    FROM {$iarsDb}.dbo.tLots
                    LEFT JOIN {$iarsDb}.dbo.lbBranchLotArea ON tLots.areaid = lbBranchLotArea.areaid
                ) AS tab1"),
                'tLotResBody.lotid',
                '=',
                'tab1.lotid'
            )
            ->where('tLotResBody.brcode', $brcode)
            ->where('tLotResBody.reservecode', $refNumber)
            ->get();

        if ($reservationLots->isEmpty()) {
            $this->purgeOrRecords(
                CRJHead::where('brcode', $brcode)->whereBetween('ordate', $periodRange)->get()
            );
            return response()->json([
                'message' => "NOTICE: Invalid reference document and number for O.R.#{$orNumber} -> {$refNumber}",
            ], 400);
        }

        $totalLotPrice     = $reservationLots->sum(fn($lot) => round(floatval($lot->totalprice), 2));
        $runningShareTotal = 0.0;

        foreach ($reservationLots as $lot) {
            $lotTotalPrice     = round(floatval($lot->totalprice), 2);
            $share             = $totalLotPrice != 0.0
                ? round($creditAmt * ($lotTotalPrice / $totalLotPrice), 2)
                : round($creditAmt / $reservationLots->count(), 2);
            $runningShareTotal += $share;

            if ($runningShareTotal > $creditAmt) {
                $share -= $runningShareTotal - $creditAmt;
            }

            CRJLotDetail::create([
                'brcode'         => $brcode,
                'orsource'       => $normalizedSrc,
                'ornumber'       => $orNumber,
                'lotid'          => $lot->lotid,
                'areaid'         => $lot->areaid,
                'areaname'       => $lot->areaname,
                'lotprice'       => $lot->lotprice,
                'totalprice'     => $lot->totalprice,
                'paytype'        => 'reserve',
                'principal'      => $share,
                'interest'       => 0,
                'contractnumber' => '',
                'contractyear'   => 0,
                'headuid'        => $headUid,
            ]);
        }

        return null;
    }

    // Post-loop: cancelled contracts + Biñan remaps
    private function syncCancelledContracts(string $iarsDb, string $brcode, string $dateTo): void
    {
        $cancelled = DB::table("{$iarsDb}.dbo.tPNPA")
            ->select('ContractNumber', 'ContractDate', 'ContractYear', 'CancelDate')
            ->where('Cancelled', 1)
            ->whereDate('CancelDate', '<=', $dateTo)
            ->whereNotIn('ContractNumber', function ($query) use ($dateTo) {
                $query->select('ContractNumber')
                    ->from('TFINANCE.dbo.fin_tbl_cancelContract')
                    ->whereDate('CancelDate', '<=', $dateTo);
            })
            ->orderBy('ContractNumber')
            ->get();

        foreach ($cancelled as $contract) {
            $contractNumber = trim($contract->ContractNumber);
            $cancelDate     = date('Y-m-d', strtotime($contract->CancelDate));

            $runningBalance = DB::table("{$iarsDb}.dbo.tSlBody")
                ->select('RunBal', 'RunBalTriv')
                ->where('ContractNumber', $contractNumber)
                ->whereDate('RefDate', '<=', $cancelDate)
                ->orderByDesc('UniqueId')
                ->first();

            $lotBalance  = $runningBalance ? round(floatval($runningBalance->RunBal), 2)     : 0.0;
            $trivBalance = $runningBalance ? round(floatval($runningBalance->RunBalTriv), 2) : 0.0;

            if (($lotBalance + $trivBalance) <= 0) {
                continue;
            }

            $alreadyRecorded = CancelContract::where('contractnumber', $contractNumber)
                ->whereDate('cancelDate', $cancelDate)
                ->exists();

            if (!$alreadyRecorded) {
                CancelContract::create([
                    'brcode'         => $brcode,
                    'cancelDate'     => $cancelDate,
                    'contractnumber' => $contractNumber,
                    'ContractDate'   => date('Y-m-d', strtotime($contract->ContractDate)),
                    'ContractYear'   => intval($contract->ContractYear),
                    'lot_bal'        => $lotBalance,
                    'triv_bal'       => $trivBalance,
                ]);
            }
        }
    }

    private function applyBinanAccountRemaps(string $brcode): void
    {
        // Keyed [$old => $new]; original [$new => $old] had duplicate new-code keys.
        $codeRemaps = [
            '01000'      => '100 100-02-14',
            '100 900-01' => '100 100-02-14',
            '02158'      => '200 600-28',
            '04300'      => '400 300',
            '04301'      => '400 300-01',
            '04301-01'   => '400 300-02',
            '04302'      => '400 300-03',
            '04303'      => '400 300-04',
            '04411'      => '400 400-04',
            '04415'      => '400 400-07',
            '04802-03'   => '400 400-07',
            '04803-01'   => '400 400-09',
            '04803-02'   => '400 400-10',
            '04803-03'   => '400 400-04',
            '04803-05'   => '400 400-11',
            '04804-11'   => '400 400-21',
            '07156'      => '503 380',
            '07164'      => '503 370',
            '503 410'    => '503 370',
            '04422'      => '400 400-13',
            '04800'      => '400 400',
            '04804'      => '400 400-28',
            '04804-13'   => '400 400-23',
            '501210'     => '501 120',
        ];

        $whens    = '';
        $bindings = [];
        foreach ($codeRemaps as $old => $new) {
            $whens     .= 'WHEN ? THEN ? ';
            $bindings[] = $old;
            $bindings[] = $new;
        }

        $placeholders = implode(',', array_fill(0, count($codeRemaps), '?'));
        DB::update(
            "UPDATE fin_tbl_crjsundries SET acctcode = CASE acctcode {$whens}ELSE acctcode END WHERE brcode = ? AND acctcode IN ({$placeholders})",
            array_merge($bindings, [$brcode], array_keys($codeRemaps))
        );
    }

    protected function resolveHeadAreaId(string $db, int $refdoc, string $refnum, string $contnum): string
    {
        if ($refdoc === 1) {
            $row = DB::table($db . '.dbo.tLots')
                ->leftJoin($db . '.dbo.tLotResBody', 'tLots.lotid', '=', 'tLotResBody.lotid')
                ->where('tLotResBody.reservecode', $refnum)
                ->select('tLots.areaid')
                ->first();
            return $row && isset($row->areaid) ? trim($row->areaid) : '';
        }

        if ($refdoc === 3) {
            $row = DB::table($db . '.dbo.tLots')
                ->where('ContractNumber', $contnum)
                ->select('areaid')
                ->first();
            return $row && isset($row->areaid) ? trim($row->areaid) : '';
        }

        if ($refdoc === 4) {
            // Primary: resolve via buyer record (tPNPA → tLotBuyBody → tLots)
            $row = DB::table($db . '.dbo.tPNPA as p')
                ->join($db . '.dbo.tLotBuyBody as b', 'p.buyerscode', '=', 'b.buyerscode')
                ->join($db . '.dbo.tLots as l', 'b.lotid', '=', 'l.lotid')
                ->where('p.contractnumber', $refnum)
                ->select('l.areaid')
                ->first();

            if ($row && !empty(trim($row->areaid))) {
                return trim($row->areaid);
            }

            // Fallback: direct contract-number lookup
            $row = DB::table($db . '.dbo.tLots')
                ->where('ContractNumber', $refnum)
                ->select('areaid')
                ->first();
            return $row && isset($row->areaid) ? trim($row->areaid) : '';
        }

        if ($refdoc === 7 && strlen(trim($refnum)) > 10) {
            $row = DB::table($db . '.dbo.tLots')
                ->where('ContractNumber', $refnum)
                ->select('areaid')
                ->first();
            return $row && isset($row->areaid) ? trim($row->areaid) : '';
        }

        return '';
    }

    // Creates one CRJLot record and one CRJLotDetail record per lot in $rslots.
    // Apportions $prin/$intr across lots by totalprice ratio with remainder correction.
    // For installment paytype, $vat is stored on both CRJLot and CRJLotDetail.
    // For other paytypes, $paytype is stored on both.
    /**
     * @param  bool $singleLotOverride  When true, a single-lot contract assigns $prin/$intr
     *                                  directly to that lot (installment mimonth != "" branch).
     * @param  bool $zeroPriceFallback  When true, lots with zero totalprice fall back to equal
     *                                  division (all blocks except installment mimonth == "").
     * @return string[]  Contract number strings ('CN xxx') for any NaN share calculations.
     */
    protected function writeLotAndDetail(
        string      $brcode,
        string      $orsource,
        string      $ornumber,
        string      $paytype,
        float       $prin,
        float       $intr,
        float       $vat,
        int         $headuid,
        int         $contyear,
        string      $contnum,
        Collection  $rslots,
        bool        $singleLotOverride = false,
        bool        $zeroPriceFallback = true
    ): array {
        $lotData = [
            'brcode'    => $brcode,
            'orsource'  => $orsource,
            'ornumber'  => $ornumber,
            'paytype'   => $paytype,
            'principal' => $prin,
            'interest'  => $intr,
            'headuid'   => $headuid,
        ];
        if ($paytype === 'installment') {
            $lotData['vat'] = $vat;
        }
        CRJLot::create($lotData);

        $lotcount      = 0;
        $contractprice = 0.0;
        foreach ($rslots as $lot) {
            $lotcount++;
            $contractprice += round(floatval($lot->totalprice), 2);
        }

        $breakdown1   = $prin;
        $breakdown2   = $intr;
        $nanContracts = [];

        foreach ($rslots as $lot) {
            $lotid         = $lot->lotid;
            $areaid        = $lot->areaid;
            $areaname      = str_replace(['?', 'Ñ'], 'N', $lot->areaname);
            $lotprice      = round(floatval($lot->lotprice), 2);
            $totallotprice = round(floatval($lot->totalprice), 2);

            // Guard against zero contractprice (PHP 8 throws DivisionByZeroError; PHP 7 returned NAN).
            $rate   = $contractprice != 0.0 ? round($totallotprice / $contractprice, 4) : 0.0;
            $share1 = round($prin * $rate, 2);
            $share2 = round($intr * $rate, 2);

            if ($zeroPriceFallback && ($totallotprice == 0 || $contractprice == 0.0)) {
                $share1 = round($prin / $lotcount, 2);
                $share2 = round($intr / $lotcount, 2);
            }

            $breakdown1 -= $share1;
            $breakdown2 -= $share2;

            if ($breakdown1 <= 100) {
                $share1 += $breakdown1;
                $breakdown1 = 0;
            }
            if ($breakdown2 <= 100) {
                $share2 += $breakdown2;
                $breakdown2 = 0;
            }

            if (is_nan($share1) || is_nan($share2)) $nanContracts[] = 'CN ' . $contnum;
            if (is_nan($share1)) $share1 = 0.0;
            if (is_nan($share2)) $share2 = 0.0;

            if ($singleLotOverride && $lotcount === 1) {
                $share1 = $prin;
                $share2 = $intr;
            }

            $detailData = [
                'brcode'         => $brcode,
                'orsource'       => $orsource,
                'ornumber'       => $ornumber,
                'lotid'          => $lotid,
                'areaid'         => $areaid,
                'areaname'       => $areaname,
                'lotprice'       => $lotprice,
                'totalprice'     => $totallotprice,
                'principal'      => $share1,
                'interest'       => $share2,
                'contractnumber' => $contnum,
                'contractyear'   => $contyear,
                'headuid'        => $headuid,
            ];

            // Always set paytype explicitly so prints (which query paytype='installment')
            // never depend on the fin_tbl_crjlot_detail column default. vat is only carried
            // on installment rows, matching legacy.
            $detailData['paytype'] = $paytype;
            if ($paytype === 'installment') {
                $detailData['vat'] = $vat;
            }

            CRJLotDetail::create($detailData);
        }

        return $nanContracts;
    }

    // Deletes all CRJHead, CRJLot, CRJLotDetail, and CRJSundries rows
    // that belong to the given CRJHead collection (matched by uid / headuid).
    protected function purgeOrRecords(Collection $heads): void
    {
        $uids = $heads->pluck('uid');
        if ($uids->isEmpty()) return;

        CRJHead::whereIn('uid', $uids)->delete();
        CRJLot::whereIn('headuid', $uids)->delete();
        CRJLotDetail::whereIn('headuid', $uids)->delete();
        CRJSundries::whereIn('headuid', $uids)->delete();
    }

    protected function parseAmount(mixed $value): float
    {
        return round(floatval(str_replace(',', '', (string) $value)), 2);
    }

    protected function resolveIarsDb(string $brcode): string
    {
        return $brcode === '018' ? 'IARS' : 'IARS_' . $brcode;
    }

    protected function normalizeOrSource(string $brcode, string $orsource): string
    {
        if ($brcode === '021' && in_array($orsource, ['806', '807', '808', '809', '810', '811', '021-1'])) {
            return '021';
        }
        return $orsource;
    }

    // Creates a tJvDvHead record and inserts deduplicated ttJvDvBody / JVDvAr rows
    // for the given JV number.  Deduplication uses a keyed map — O(n) instead of
    // the previous O(n²) inner-foreach scan.
    private function createJvBlock(
        string $brcode,
        string $jvno,
        string $date1,
        string $date2,
        string $today,
        string $monthof,
        string $sign1,
        string $sign2,
        string $sign3,
        string $encoded
    ): void {
        $entries = CRJjvEntry::where('bookcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->where('jvno', $jvno)
            ->get();

        if ($entries->isEmpty()) return;

        tJvDvHead::create([
            'brcode'      => $brcode,
            'jvnumber'    => $jvno,
            'bookdate'    => $date2,
            'jvdate'      => $today,
            'particulars' => "Realization of gross profit for the month of $monthof",
            'dvnumber'    => '',
            'dmnumber'    => 0,
            'dvamount'    => 0,
            'cancelled'   => 0,
            'posted'      => 0,
            'bank'        => '',
            'acctno'      => '',
            'checkno'     => '',
            'preparedby'  => $sign1,
            'checkedby'   => $sign2,
            'approvedby'  => $sign3,
            'encoded'     => $encoded,
            'edited'      => '',
            'remarks'     => '',
            'dvbrcode'    => '',
            'transtype'   => '',
            'canceldv'    => '',
        ]);

        // Merge entries by account code — O(n) keyed map.
        $merged = [];
        foreach ($entries as $row) {
            $acctcode = trim($row['acctcode']);
            $acctname = trim(str_replace("'", '`', $row['acctname']));
            $debit    = round(floatval($row['debit']), 2);
            $credit   = round(floatval($row['credit']), 2);

            if (isset($merged[$acctcode])) {
                $merged[$acctcode]['debit']  += $debit;
                $merged[$acctcode]['credit'] += $credit;
            } else {
                $merged[$acctcode] = [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit'    => $debit,
                    'credit'   => $credit,
                ];
            }
        }

        foreach ($merged as $row) {
            tJvDvBody::create([
                'brcode'    => $brcode,
                'jvnumber'  => $jvno,
                'acctcode'  => $row['acctcode'],
                'acctname'  => $row['acctname'],
                'debit'     => $row['debit'],
                'credit'    => $row['credit'],
                'remarks'   => $encoded,
            ]);

            JvDvAr::create([
                'brcode'   => $brcode,
                'jvnumber' => $jvno,
                'acctcode' => $row['acctcode'],
                'acctname' => $row['acctname'],
                'debit'    => $row['debit'],
                'credit'   => $row['credit'],
            ]);
        }
    }

    public function getOrDetail(Request $request): JsonResponse
    {
        $brcode   = trim($request->brcode);
        $orsource = trim($request->orsource);
        $ornumber = trim($request->ornumber);

        $head = CRJHead::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->first();

        if (!$head) {
            return response()->json(['message' => 'OR not found.'], 404);
        }

        $lots = CRJLot::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->get();

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->get();

        return response()->json([
            'head'     => $head,
            'lots'     => $lots,
            'sundries' => $sundries,
        ], 200);
    }
}
