<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Http\Controllers\Helpers\StringHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\SJHead;
use App\Models\Finance\tExpand;
use App\Services\Finance\AccountsReceivable\CRJ\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CRJPrintingExpandCtrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    public function CRJPrintingExpand(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');
        $user = Auth::user();

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date_format:Y-m-d',
            'end_period'   => 'required|date_format:Y-m-d|after_or_equal:start_period',
            'force'        => 'nullable|boolean',
        ]);

        $user_brcode    = $user->BrCode ?? "";
        $brcode         = trim($validated['brcode']);
        $company_code   = trim($validated['company_code']);
        $start_period   = $validated['start_period'];
        $end_period     = $validated['end_period'];
        $repyear        = (int) date('Y', strtotime($end_period));
        // force=true (RECALCULATE) bypasses the cache read so the report is recomputed from the
        // freshly-extracted tables and the cache entry is overwritten below.
        $force          = $request->boolean('force');

        if ($brcode !== '002' && $brcode !== '004' && $brcode !== '011') {
            return response()->json(['message' => 'Branch code not eligible for CRJ expansion.'], 400);
        }

        $expansionAreas = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->get();

        if ($expansionAreas->isEmpty()) {
            return response()->json(['message' => 'No data found.'], 404);
        }

        $otherBranchCodes = $expansionAreas
            ->pluck('brcode')
            ->map(fn($v) => trim($v))
            ->unique()
            ->values()
            ->toArray();


        if (!$this->hasExpansionRecords($brcode, $otherBranchCodes, $start_period, $end_period)) {
            return response()->json(['message' => 'No data found.'], 404);
        }

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $force ? null : $this->cache->getPdfPath($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $force ? null : $this->cache->getViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.PrintingForms.CRJ.crj-print-expand',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $end_period . '.pdf');
        }

        $coaTemplate   = $this->buildChartOfAccountsMap($otherBranchCodes, $start_period, $end_period);
        $branchDetails = $this->helpers->getBranch($brcode);

        $totals = [
            'gprlot'          => 0.0,
            'gprcrypt'        => 0.0,
            'gprplan'         => 0.0,
            'output'          => 0.0,
            'evat_crypt'      => 0.0,
            'discount'        => 0.0,
            'vat_disc'        => 0.0,
            'totaldisc_crypt' => 0.0,
            'total_vat_disc1' => 0.0,
            'vat_plan'        => 0.0,
        ];

        $orsourceData = [];

        foreach ($expansionAreas as $areaRecord) {
            $otherBranchCode = trim($areaRecord->brcode);
            $areaid          = trim($areaRecord->areaid);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $otherBranchCode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ordate')
                ->orderBy('ornumber')
                ->get();

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $otherBranchCode, $areaid);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));
            $contyear      = (int) date('Y');

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaTemplate);

                $gpc          = [];
                $discountData = [];

                // Determine area lot type once per area (area-level: crypt/entombment/lot)
                [$areaLotType] = $this->resolveLotType('', $otherBranchCode, $areaid);
                $isCryptArea   = in_array($areaLotType, ['crypt', 'epi', 'entombment']);

                if ($company_code !== 'xxx') {
                    $lotData  = [];
                    $planData = [];
                    $plusData = [];

                    // Snapshot before to compute per-area deltas for crypt JV routing
                    $lotBefore  = $totals['gprlot'];
                    $outBefore  = $totals['output'];

                    $this->helpers->grossProfitComputationLot(
                        $otherBranchCode,
                        $areaid,
                        $start_period,
                        $end_period,
                        $source,
                        $repyear,
                        $lotData,
                        $totals['gprlot'],
                        $totals['output']
                    );

                    // Prefix each LOT section label with OR source code — matches legacy expand format
                    foreach ($lotData['sections'] ?? [] as &$sec) {
                        $sec['label'] = $source . ' - ' . $sec['label'];
                    }
                    unset($sec);

                    // Route crypt/entombment GPC into separate JV crypt buckets
                    if ($isCryptArea) {
                        $lotDelta = $totals['gprlot'] - $lotBefore;
                        $outDelta = $totals['output'] - $outBefore;
                        $totals['gprlot']     -= $lotDelta;
                        $totals['gprcrypt']   += $lotDelta;
                        $totals['output']     -= $outDelta;
                        $totals['evat_crypt'] += $outDelta;
                    }

                    $this->helpers->grossProfitComputationPlan(
                        $otherBranchCode,
                        $repyear,
                        $contyear,
                        $start_period,
                        $end_period,
                        $areaid,
                        $source,
                        $planData,
                        $totals['output'],
                        $totals['gprplan'],
                        $totals['vat_plan']
                    );

                    $this->helpers->groosProfitComputationPlus(
                        $otherBranchCode,
                        $areaid,
                        $repyear,
                        $contyear,
                        $source,
                        $start_period,
                        $end_period,
                        $plusData,
                        $planData,
                        $totals['vat_plan']
                    );

                    // Discounts only for head-office users — matches legacy crjprint1_expand.php line 1173: if ($mybr=="001")
                    if ($user_brcode === '001') {
                        $discBefore    = $totals['discount'];
                        $vatDiscBefore = $totals['vat_disc'];

                        $this->helpers->getDiscount(
                            $otherBranchCode,
                            $areaid,
                            $start_period,
                            $end_period,
                            $repyear,
                            $contyear,
                            $totals['vat_disc'],
                            $totals['discount'],
                            $source,
                            // Expansion: areas at the other branch booked to this branch (legacy crjprint1_expand.php)
                            fn($q) => $q->where('bookcode', $brcode),
                            $discountData
                        );

                        if ($isCryptArea) {
                            $discDelta    = $totals['discount']  - $discBefore;
                            $vatDiscDelta = $totals['vat_disc']  - $vatDiscBefore;
                            $totals['discount']        -= $discDelta;
                            $totals['totaldisc_crypt'] += $discDelta;
                            $totals['vat_disc']        -= $vatDiscDelta;
                            $totals['total_vat_disc1'] += $vatDiscDelta;
                        }
                    }

                    // Combined PLAN+PLUS grand total — matches legacy expand combined TOTAL row (lines 1152-1168)
                    $planPlusCombined = null;
                    if (!empty($planData['rows']) || !empty($plusData['rows'])) {
                        $planGt = $planData['grand_total'] ?? [];
                        $plusGt = $plusData['grand_total'] ?? [];
                        $combined = [];
                        foreach (['gcol11', 'gcol21', 'gcol31', 'gcol41', 'gcol51', 'gcol61', 'gcol71', 'gcol81', 'gcol91', 'gcol101'] as $k) {
                            $v1  = (float) str_replace(',', '', $planGt[$k] ?? '0');
                            $v2  = (float) str_replace(',', '', $plusGt[$k] ?? '0');
                            $sum = $v1 + $v2;
                            $combined[$k] = $sum !== 0.0 ? number_format($sum, 2) : '-';
                        }
                        $planPlusCombined = $combined;
                    }

                    $gpc = [
                        'lots'               => !empty($lotData['sections']) ? $lotData  : null,
                        'plan'               => !empty($planData['rows'])    ? $planData : null,
                        'plus'               => !empty($plusData['rows'])    ? $plusData : null,
                        'disc'               => null,
                        'plan_plus_combined' => $planPlusCombined,
                    ];
                }

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code'      => $source,
                    'source_name'      => $sourceName,
                    'orsource'         => $orSourceResult,
                    'accounts'         => $bookEntries,
                    'gpc'              => $gpc,
                    'area_disc'        => !empty($discountData['sections']) ? $discountData : null,
                    'area_label'       => 'AREA: ' . trim($areaRecord->areaname) . ' [BOOK: ' . $branchDetails['branch_name'] . ']',
                    'show_source_code' => false,
                ];
            }
        }

        $jvno   = date('Y-m', strtotime($start_period));
        $jvInfo = $this->buildJvEntries($jvno, $totals);
        ksort($jvInfo);

        $header = [
            'branch_details'    => $branchDetails['branch_name'],
            'branch_address' => $branchDetails['branch_address'],
            'start_period'   => date('F d, Y', strtotime($start_period)),
            'end_period'     => date('F d, Y', strtotime($end_period)),
            'print_name'     => 'CASH RECEIPTS JOURNAL - EXPANSION',
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft'          => '',
            'title'          => 'CASH RECEIPTS JOURNAL - EXPANSION',
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'jvno'           => $jvno,
        ];

        $viewData = ['header' => $header, 'body' => $orsourceData, 'breakdown' => [], 'jv_info' => $jvInfo];

        // return response()->json($viewData);

        $pdfBytes = Pdf::loadView(
            'Finance.PrintingForms.CRJ.crj-print-expand',
            $viewData
        )->setPaper('folio', 'landscape')->output();

        $this->cache->storeViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $viewData);
        $this->cache->storePdf($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $pdfBytes);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="CRJ-LOTS_' . $end_period . '.pdf"',
        ]);
    }

    // Private helpers

    private function buildJvEntries(string $jvno, array $totals): array
    {
        $jvno1    = $jvno . '-01';
        $jvno2    = $jvno . '-03';
        $jvInfo   = [$jvno1 => [], $jvno2 => []];
        $gprlot   = $totals['gprlot'];
        $gprcrypt = $totals['gprcrypt'];
        $gprplan  = $totals['gprplan'];
        $output   = $totals['output'];
        $evatCrypt = $totals['evat_crypt'];
        $disc     = $totals['discount'];
        $vatDisc  = $totals['vat_disc'];
        $discCrypt   = $totals['totaldisc_crypt'];
        $vatDiscCrypt = $totals['total_vat_disc1'];
        $vatPlan  = $totals['vat_plan'];

        // JV #1 — Realization of GPR (lot, crypt, plan)
        if ($gprlot > 0 || $gprcrypt > 0 || $gprplan > 0) {
            if ($gprlot   > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT',   $gprlot,   0);
            if ($gprcrypt > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT',  $gprcrypt, 0);
            if ($gprplan  > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN',   $gprplan,  0);
            if ($gprlot   > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT',    0, $gprlot);
            if ($gprcrypt > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-10', 'REALIZED GROSS PROFIT - CRYPT',  0, $gprcrypt);
            if ($gprplan  > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN',   0, $gprplan);
            $total = $gprlot + $gprcrypt + $gprplan;
            $jvInfo[$jvno1][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        // JV #3 — Adjustment on rebates, discounts and EVAT
        $ugpLot   = $disc + $vatDisc + $output - $vatPlan;
        $ugpCrypt = $discCrypt + $vatDiscCrypt + $evatCrypt - $vatPlan;
        $ugpPlan  = $vatPlan;

        if ($output > 0 || $evatCrypt > 0 || $disc > 0 || $discCrypt > 0) {
            if ($ugpLot   > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT',   $ugpLot,   0);
            if ($ugpCrypt > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT',  $ugpCrypt, 0);
            if ($ugpPlan  > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN',   $ugpPlan,  0);
        }
        if ($disc > 0 || $vatDiscCrypt > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('502 210',    'REBATES AND DISCOUNTS', 0, $disc + $vatDisc + $vatDiscCrypt);
        }
        if ($output > 0 || $evatCrypt > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX',     0, $output + $evatCrypt);
        }
        if ($output > 0 || $evatCrypt > 0 || $disc > 0) {
            $total = $disc + $vatDisc + $output + $evatCrypt;
            $jvInfo[$jvno2][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        return $jvInfo;
    }

    private function hasExpansionRecords(
        string $brcode,
        array $otherBranchCodes,
        string $date1,
        string $date2
    ): bool {
        return CRJHead::select('uid')
            ->whereNotIn('uid', function ($query) use ($otherBranchCodes, $brcode) {
                $query->select('headuid')
                    ->distinct()
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->whereIn('fin_tbl_crjlot_detail.brcode', $otherBranchCodes)
                    ->where(function ($q) use ($brcode) {
                        $q->where('fin_tbl_areagpr.bookcode', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->whereIn('brcode', $otherBranchCodes)
            ->exists();
    }

    private function buildChartOfAccountsMap(array $otherBranchCodes, string $date1, string $date2): array
    {
        $rows = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('TFINANCE.dbo.lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->whereIn('fin_tbl_crjsundries.brcode', $otherBranchCodes)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $code = $row->acctcode;
            $name = is_null($row->acctname)
                ? ''
                : trim(str_replace(['Ã‘', '/', "'"], ['N', '|', '`'], $row->acctname));
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        foreach (
            [
                '100 200-01' => 'CONTRACTS RECEIVABLE LOT',
                '100 200-04' => 'CONTRACTS RECEIVABLE CRYPT',
                '100 200-07' => 'CONTRACTS RECEIVABLE EPI CRYPT',
                '400 200-01' => 'INTEREST INCOME - LOT',
                '400 200-02' => 'INTEREST INCOME - CRYPT',
                '200 500-01' => 'EVAT - OUTPUT TAX',
            ] as $code => $name
        ) {
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        return $map;
    }

    // Build a single CRJ entry row. Does not mutate the COA map;
    // accumulation is deferred to buildBookEntries per OR source.
    private function buildCrjEntry(object $row, string $brcode, string $areaid): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;

        $crjHead = CRJHead::select('ordate', 'contractnumber', 'amount')
            ->where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('uid', $headuid)
            ->orderByDesc('ordate')
            ->first();

        $ordate     = $crjHead ? substr($crjHead->ordate, 0, 10) : '';
        $contnumber = $crjHead ? trim($crjHead->contractnumber) : '';
        $amount     = round((float) ($crjHead->amount ?? 0), 2);

        [$lottype] = $this->resolveLotType($contnumber, $brcode, $areaid);

        $coltype   = [];
        $principal = [];
        $interest  = [];
        $intvat    = [];
        $acctcodes = [];
        $debits    = [];
        $credits   = [];
        $sunvats   = [];

        $lots = CRJLot::where('brcode', $brcode)
            ->where('paytype', '<>', 'reserve')
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($lots as $lot) {
            $coltype[]   = $lot->paytype;
            $principal[] = round((float) $lot->principal, 2);
            $interest[]  = round((float) $lot->interest,  2);
            $intvat[]    = round((float) $lot->vat,       2);
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($sundries as $sundry) {
            $dr  = round((float) $sundry->debit,  2);
            $cr  = round((float) $sundry->credit, 2);
            $vat = round((float) $sundry->vat,    2);

            $acctcodes[] = trim($sundry->acctcode);
            $debits[]    = $dr  > 0 ? $dr : 0;
            $credits[]   = $cr  > 0 ? $cr : 0;
            $sunvats[]   = $vat > 0 ? $vat : 0;
        }

        return [
            'brcode'    => $brcode,
            'orsrc'     => $orsource,
            'ordate'    => $ordate,
            'ornum'     => $ornumber,
            'contnum'   => $contnumber,
            'payee'     => StringHelperCtrl::toProperCase(str_replace('`', "'", $row->payee)),
            'amount'    => round($amount, 2),
            'paytype'   => $coltype,
            'principal' => $principal,
            'interest'  => $interest,
            'acctcode'  => $acctcodes,
            'debit'     => $debits,
            'credit'    => $credits,
            'orstatus'  => $row->orstatus,
            'intvat'    => $intvat,
            'sunvat'    => $sunvats,
            'lottype'   => $lottype,
        ];
    }

    private function resolveLotType(string $contnumber, string $brcode, string $areaid): array
    {
        $isEpi = SJHead::where('brcode', $brcode)
            ->where('contno', $contnumber)
            ->where('epi', 1)
            ->exists();

        if ($isEpi) {
            return ['epi', null];
        }

        // tExpand: SJ-independent EPI crypt classification (parity with resolveContractType).
        // Columbarium/EPI-crypt contracts not flagged in SJHead are detected here so their
        // receivable posts to 100 200-07 (EPI CRYPT) instead of falling through to 100 200-01 (LOT).
        $isExpandEpi = tExpand::where('BrCode', $brcode)
            ->where('BookCode', $brcode)
            ->where('AreaId', strtolower(trim($areaid)))
            ->where('reporttag', 'EPI')
            ->exists();

        if ($isExpandEpi) {
            return ['epi', null];
        }

        $db1     = $brcode !== '018' ? 'IARS_' . $brcode : 'IARS';
        $rsltype = DB::table("{$db1}.dbo.tLots")
            ->select('LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->where('AreaId', $areaid)
            ->distinct()
            ->first();

        // Normalise to lowercase: tLots stores LotType uppercase ("CRYPT"), but every
        // downstream check ($isCryptArea, buildBookEntries) compares against lowercase tokens.
        return [$rsltype ? strtolower(trim($rsltype->LotType)) : 'lot', $rsltype];
    }

    private function buildOrSourceData(array $crjEntries, string $source): array
    {
        $rows      = [];
        $detailPri = 0.0;
        $detailInt = 0.0;
        $detailDr  = 0.0;
        $detailCr  = 0.0;
        $totalEvat = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) {
                continue;
            }

            // EVAT: lot VAT amounts + sundry VAT amounts
            $evat = 0.0;
            foreach ($entry['intvat'] as $v) {
                $evat += (float) $v;
            }
            foreach ($entry['sunvat'] as $v) {
                $evat += (float) $v;
            }
            $totalEvat += $evat;

            $contnumPrint = trim($entry['orstatus']) === 'CANCELLED'
                ? $entry['orstatus']
                : $entry['contnum'];

            // Zip paytype / principal / interest into one row per payment line
            $paymentLines = [];
            foreach ($entry['paytype'] as $i => $type) {
                $prin = (float) ($entry['principal'][$i] ?? 0);
                $intr = (float) ($entry['interest'][$i]  ?? 0);
                $detailPri += $prin;
                $detailInt += $intr;
                $paymentLines[] = [
                    'type'      => strtoupper($type),
                    'principal' => $this->helpers->formatOrDash($prin),
                    'interest'  => $this->helpers->formatOrDash($intr),
                ];
            }

            // Zip acctcode / debit / credit into one row per sundry line
            $sundryLines = [];
            foreach ($entry['acctcode'] as $i => $code) {
                $dr = (float) ($entry['debit'][$i]  ?? 0);
                $cr = (float) ($entry['credit'][$i] ?? 0);
                $detailDr += $dr;
                $detailCr += $cr;
                $sundryLines[] = [
                    'code'   => $code,
                    'debit'  => $this->helpers->formatOrDash($dr),
                    'credit' => $this->helpers->formatOrDash($cr),
                ];
            }

            $rowCount = max(1, count($paymentLines), count($sundryLines));

            while (count($paymentLines) < $rowCount) $paymentLines[] = null;
            while (count($sundryLines)  < $rowCount) $sundryLines[]  = null;

            $rows[] = [
                'ordate'         => $entry['ordate'],
                'ornum'          => $entry['ornum'],
                'contractnumber' => $contnumPrint,
                'payee'          => $entry['payee'],
                'evat'           => $this->helpers->formatOrDash($evat),
                'row_count'      => $rowCount,
                'payment_lines'  => $paymentLines,
                'sundry_lines'   => $sundryLines,
            ];
        }

        return [
            'data'    => $rows,
            'summary' => [
                'principal' => $this->helpers->formatOrDash($detailPri),
                'interest'  => $this->helpers->formatOrDash($detailInt),
                'debit'     => $this->helpers->formatOrDash($detailDr),
                'credit'    => $this->helpers->formatOrDash($detailCr),
                'evat'      => $this->helpers->formatOrDash($totalEvat),
            ],
        ];
    }

    // Build the book-entry (COA) section for a single OR source.
    // Uses a keyed map for O(1) accumulation, replacing the original O(nÂ²) scan.
    // The coaTemplate is copied fresh per source so state never leaks between sources.
    private function buildBookEntries(array $crjEntries, string $source, array $coaTemplate): array
    {
        $coaMap = $coaTemplate;

        $sumtotalprin      = 0.0;
        $sumtotalcrypt     = 0.0;
        $sumtotalinte      = 0.0;
        $sumtotalintecrypt = 0.0;
        $sumtotalvat       = 0.0;
        $sumtotaldr        = 0.0;
        $sumtotalcr        = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) {
                continue;
            }

            // crypt-family (epi / crypt / entombment) → EPI CRYPT receivable (100 200-07) &
            // interest income CRYPT (400 200-02); plain lot → 100 200-01 / 400 200-01.
            $isCrypt = in_array($entry['lottype'], ['epi', 'crypt', 'entombment'], true);

            foreach ($entry['principal'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($isCrypt) {
                    $sumtotalcrypt += $val;
                } else {
                    $sumtotalprin += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['interest'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($isCrypt) {
                    $sumtotalintecrypt += $val;
                } else {
                    $sumtotalinte += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['intvat'] as $v) {
                $val = $this->helpers->parseFormattedAmount($v);
                if ($isCrypt) {
                    $sumtotalintecrypt -= $val;
                } else {
                    $sumtotalinte -= $val;
                }
                $sumtotalvat += $val;
            }

            foreach ($entry['acctcode'] as $h => $code) {
                $dr  = $this->helpers->parseFormattedAmount($entry['debit'][$h]  ?? 0);
                $cr  = $this->helpers->parseFormattedAmount($entry['credit'][$h] ?? 0);
                $vat = $this->helpers->parseFormattedAmount($entry['sunvat'][$h] ?? 0);

                $sumtotalcr  += $cr;
                $sumtotaldr  += $dr;
                $sumtotalvat += $vat;

                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit']  += $dr;
                    $coaMap[$code]['credit'] += $cr - $vat;
                }
            }
        }

        $fixedCredits = [
            '200 500-01' => $sumtotalvat,
            '100 200-01' => $sumtotalprin,
            '100 200-07' => $sumtotalcrypt,
            '400 200-01' => $sumtotalinte,
            '400 200-02' => $sumtotalintecrypt,
        ];
        foreach ($fixedCredits as $code => $value) {
            if (isset($coaMap[$code])) {
                $coaMap[$code]['credit'] = $value;
            }
        }

        ksort($coaMap);

        $accountsData = [];
        foreach ($coaMap as $acct) {
            $dr = round((float) $acct['debit'],  2);
            $cr = round((float) $acct['credit'], 2);
            if ($dr === 0.0 && $cr === 0.0) {
                continue;
            }
            $accountsData[] = [
                'acctcode' => $acct['acctcode'],
                'acctname' => $acct['acctname'],
                'pdr'      => $this->helpers->formatOrDash($dr),
                'pcr'      => $this->helpers->formatOrDash($cr),
            ];
        }

        if (empty($accountsData)) {
            return [];
        }

        return [
            'data'    => $accountsData,
            'summary' => [
                'debit'  => $this->helpers->formatOrDash($sumtotaldr),
                'credit' => $this->helpers->formatOrDash($sumtotalcr),
            ],
        ];
    }
}
