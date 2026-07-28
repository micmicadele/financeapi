<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Services\Finance\AccountsReceivable\CRJ\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CRJPrinting2Ctrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Entry point – POST (params moved from URL to request body)
    public function CRJPrinting2(Request $request): Response
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date',
            'end_period'   => 'required|date',
            'force'        => 'nullable|boolean',
        ]);

        $companyCode = trim($validated['company_code']);
        $brcode      = trim($validated['brcode']);
        $date1       = $validated['start_period'];
        $date2       = $validated['end_period'];
        $jvno        = date('Y-m', strtotime($date1));
        $repyear     = (int) date('Y', strtotime($date2));
        $period      = date('Y-m', strtotime($date1));
        // force=true (RECALCULATE) bypasses the cache read so the report is recomputed from the
        // freshly-extracted tables and the cache entry is overwritten below.
        $force       = $request->boolean('force');

        $totals = [
            'gprlot'   => 0.0,
            'gprplan'  => 0.0,
            'output'   => 0.0,
            'discount' => 0.0,
            'vat_disc' => 0.0,
            'vat_plan' => 0.0,
        ];

        if (!$this->hasNonExpansionRecords($brcode, $date1, $date2)) {
            return response()->json(['message' => 'Cash Receipts Journal is not found.'], 404);
        }

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $force ? null : $this->cache->getPdfPath($brcode, $companyCode, 'crjprint2', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $force ? null : $this->cache->getViewData($brcode, $companyCode, 'crjprint2', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print2',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $date2 . '.pdf');
        }

        $coaTemplate = $this->helpers->buildChartOfAccountsMap($brcode, $date1, $date2);

        if (empty($coaTemplate)) {
            return response()->json(['message' => 'Account Codes is not found.'], 404);
        }

        $expansionAreas = $this->checkAreaGprLocalThenHO($brcode);

        if ($expansionAreas->isEmpty()) {
            return response()->json(['message' => 'Area Gross Profit is not found.'], 404);
        }

        $bookcode      = $expansionAreas->first()->bookcode;
        $branchDetails = $this->helpers->getBranch($brcode);
        $orsourceData  = [];
        $jv1Info       = [];
        $jv3Info       = [];

        // Mirror legacy crjprint2.php: process each expansion area independently,
        // with the OR-source printing loop nested inside the area loop.
        foreach ($expansionAreas as $areaRecord) {
            $areaid   = trim($areaRecord->areaid);
            $contyear = (int) date('Y');

            $crjRows = CRJHead::select('uid', 'orsource', 'ornumber', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ordate')
                ->orderBy('ornumber')
                ->get();

            // Fresh COA balance map per area (keyed by acctcode for O(1) accumulation)
            $coaMap = array_map(
                fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]),
                $coaTemplate
            );

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->helpers->buildCrjEntry($row, $brcode, $coaMap);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->helpers->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->helpers->buildBookEntries($crjEntries, $source, $coaMap);

                $gpc          = [];
                $discountData = [];

                if ($companyCode !== 'xxx') {
                    $lotData  = [];
                    $planData = [];
                    $plusData = [];

                    $this->helpers->grossProfitComputationLot(
                        $brcode,
                        $areaid,
                        $date1,
                        $date2,
                        $source,
                        $repyear,
                        $lotData,
                        $totals['gprlot'],
                        $totals['output']
                    );
                    foreach ($lotData['sections'] ?? [] as &$sec) {
                        $sec['label'] = $source . ' - ' . $sec['label'];
                    }
                    unset($sec);
                    $this->helpers->grossProfitComputationPlan(
                        $brcode,
                        $repyear,
                        $contyear,
                        $date1,
                        $date2,
                        $areaid,
                        $source,
                        $planData,
                        $totals['output'],
                        $totals['gprplan'],
                        $totals['vat_plan']
                    );
                    $this->helpers->groosProfitComputationPlus(
                        $brcode,
                        $areaid,
                        $repyear,
                        $contyear,
                        $source,
                        $date1,
                        $date2,
                        $plusData,
                        $planData,
                        $totals['vat_plan']
                    );

                    // Combined PLAN+PLUS grand total — matches legacy crjprint2 lines 1230-1248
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

                // Discounts run unconditionally — not gated by companyCode (matches legacy crjprint2)
                $this->helpers->getDiscount(
                    $brcode,
                    $areaid,
                    $date1,
                    $date2,
                    $repyear,
                    $contyear,
                    $totals['vat_disc'],
                    $totals['discount'],
                    $source,
                    // Expansion-flag areas at this branch (legacy crjprint2.php)
                    fn($q) => $q->where('expansion', 1),
                    $discountData
                );

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code'      => $source,
                    'source_name'      => $sourceName,
                    'orsource'         => $orSourceResult,
                    'accounts'         => $bookEntries,
                    'gpc'              => $gpc,
                    'area_disc'        => !empty($discountData['sections']) ? $discountData : null,
                    'area_label'       => 'AREA: ' . trim($areaRecord->areaname) . ' [EXPANSION]',
                    'show_source_code' => false,
                ];
            }
        }

        // Persist JV entries once with final accumulated totals (matches legacy end-of-script behavior)
        $this->persistJvEntries($brcode, $bookcode, $date1, $date2, $jvno, $totals, $jv1Info, $jv3Info);

        $jvInfo = [
            $jvno . '-01' => $jv1Info,
            $jvno . '-03' => $jv3Info,
        ];

        $header = [
            'draft'          => '',
            'title'          => 'CASH RECEIPTS JOURNAL',
            'print_name'     => 'CASH RECEIPTS JOURNAL',
            'branch_details' => $branchDetails['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'start_period'   => date('Y-m-d', strtotime($date1)),
            'end_period'     => date('Y-m-d', strtotime($date2)),
        ];

        $viewData = ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo, 'breakdown' => []];
        // return response()->json($viewData);
        $pdfBytes = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print2',
            $viewData
        )->setPaper('folio', 'landscape')->output();

        $this->cache->storeViewData($brcode, $companyCode, 'crjprint2', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint2', $date1, $date2, $pdfBytes);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="CRJ-LOTS_' . $date2 . '.pdf"',
        ]);
    }

    // Record existence guard (mirrors legacy crjprint2.php first SQL)
    private function hasNonExpansionRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereNotIn('uid', function ($query) use ($brcode) {
            $query->select('fin_tbl_crjhead_1.uid')
                ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                ->where(function ($q) use ($brcode) {
                    $q->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->where('fin_tbl_crjhead_1.brcode', $brcode);
                    })->orWhere(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_crjhead_1.brcode', $brcode)
                            ->where('fin_tbl_areagpr.expansion', 1);
                    });
                })
                ->distinct();
        })
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->exists();
    }

    // JV persistence – called once after all loops (matches legacy end-of-script)
    private function persistJvEntries(
        string $brcode,
        string $bookcode,
        string $date1,
        string $date2,
        string $jvno,
        array  $totals,
        array  &$jv1Info,
        array  &$jv3Info
    ): void {
        CRJjvEntry::where('brcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->where('expansion', 1)
            ->delete();

        $rem   = '';
        $jvno1 = $jvno . '-01';
        $jvno3 = $jvno . '-03';
        $jv1   = [];
        $jv3   = [];

        $gprlot  = $totals['gprlot'];
        $gprplan = $totals['gprplan'];
        $output  = $totals['output'];
        $disc    = $totals['discount'];
        $vatDisc = $totals['vat_disc'];
        $vatPlan = $totals['vat_plan'];

        // JV #1 – Realization of GPR
        if ($gprlot > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $gprlot, 0.0, 1, $rem));
            $jv1[] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $gprlot, 0.0);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0, 1, $rem));
            $jv1[] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0.0);
        }
        if ($gprlot > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $gprlot, 1, $rem));
            $jv1[] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $gprlot);
        }
        if ($gprplan > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno1, '400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan, 1, $rem));
            $jv1[] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan);
        }
        if ($gprlot > 0 || $gprplan > 0) {
            $total = $gprlot + $gprplan;
            $jv1[] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
            $jv1Info = $jv1;
        }

        // JV #3 – Adjustment on rebates and discounts
        $ugpLot  = $disc + $vatDisc + $output - $vatPlan;
        $ugpPlan = $vatPlan;

        if ($output > 0 || $disc > 0) {
            if ($ugpLot > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0, 1, $vatDisc));
                $jv3[] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0);
            }
            if ($ugpPlan > 0) {
                CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0, 1, $vatDisc));
                $jv3[] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0);
            }
        }
        if ($disc > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '502 210', 'REBATES AND DISCOUNTS', 0.0, $disc + $vatDisc, 1, $rem));
            $jv3[] = $this->helpers->jvLine('502 210', 'REBATES AND DISCOUNTS', 0.0, $disc + $vatDisc);
        }
        if ($output > 0) {
            CRJjvEntry::create($this->jvEntryData($brcode, $bookcode, $date1, $date2, $jvno3, '200 500-01', 'EVAT - OUTPUT TAX', 0.0, $output, 1, $rem));
            $jv3[] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX', 0.0, $output);
        }
        if ($output > 0 || $disc > 0) {
            $total = $disc + $vatDisc + $output;
            $jv3[] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
            $jv3Info = $jv3;
        }
    }

    private function jvEntryData(
        string $brcode,
        string $bookcode,
        string $date1,
        string $date2,
        string $jvno,
        string $acctcode,
        string $acctname,
        float  $debit,
        float  $credit,
        int    $expansion,
        mixed  $remarks
    ): array {
        return [
            'brcode'    => $brcode,
            'bookcode'  => $bookcode,
            'date1'     => $date1,
            'date2'     => $date2,
            'jvno'      => $jvno,
            'acctcode'  => $acctcode,
            'acctname'  => $acctname,
            'debit'     => $debit,
            'credit'    => $credit,
            'expansion' => $expansion,
            'remarks'   => $remarks,
        ];
    }

    private function checkAreaGprLocalThenHO(string $brcode): mixed
    {
        $areaGpr = areaGPR::select('areaid', 'areaname', 'bookcode')
            ->where('brcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->get();

        if ($areaGpr->isEmpty()) {
            $areaGpr = DB::connection('tfin')
                ->table('fin_tbl_areagpr')
                ->select('areaid', 'areaname', 'bookcode')
                ->where('brcode', $brcode)
                ->where('expansion', 1)
                ->distinct()
                ->get();
        }

        return $areaGpr;
    }
}
