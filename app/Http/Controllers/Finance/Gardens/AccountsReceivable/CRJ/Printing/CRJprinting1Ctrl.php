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

class CRJPrinting1Ctrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Entry point — POST
    public function CRJPrinting1(Request $request): Response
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
        // force=true (RECALCULATE) bypasses the cache read so the report is recomputed from the
        // freshly-extracted tables and the cache entry is overwritten below.
        $force       = $request->boolean('force');

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $force ? null : $this->cache->getPdfPath($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $force ? null : $this->cache->getViewData($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print1',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('crj_' . $date1 . '.pdf');
        }

        $totals = [
            'gprlot'   => 0.0,
            'gprplan'  => 0.0,
            'output'   => 0.0,
            'discount' => 0.0,
            'vat_disc' => 0.0,
            'vat_plan' => 0.0,
        ];

        if (!$this->hasCrjHeadRecords($brcode, $date1, $date2)) {
            return response()->json(['message' => 'No records found'], 400);
        }

        // Build COA keyed by acctcode for O(1) look-up
        $coaTemplate = $this->helpers->buildChartOfAccountsMap($brcode, $date1, $date2);

        $areaGprRecords = $this->checkAreaGprLocalThenHO($brcode);

        if ($areaGprRecords->isEmpty()) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode    = $areaGprRecords->first()->bookcode;
        $branch      = $this->helpers->getBranch($brcode);
        $otherBranch = $this->helpers->getBranch($bookcode);

        $orsourceData = [];

        foreach ($areaGprRecords as $areaRecord) {
            $areaid   = trim($areaRecord->areaid);
            $contyear = (int) date('Y');

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ordate')
                ->orderBy('ornumber')
                ->get();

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
                        // Original lots: areagpr areas booked to another branch (legacy crjprint1.php)
                        fn($q) => $q->where('bookcode', '<>', $brcode),
                        $discountData
                    );

                    $gpc = [
                        'lots' => !empty($lotData['sections']) ? $lotData  : null,
                        'plan' => !empty($planData['rows'])    ? $planData : null,
                        'plus' => !empty($plusData['rows'])    ? $plusData : null,
                        'disc' => null,
                    ];
                }

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code'      => $source,
                    'source_name'      => $sourceName,
                    'orsource'         => $orSourceResult,
                    'accounts'         => $bookEntries,
                    'gpc'              => $gpc,
                    'area_disc'        => !empty($discountData['sections']) ? $discountData : null,
                    'area_label'       => 'AREA: ' . trim($areaRecord->areaname) . ' [BOOK: ' . $otherBranch['branch_name'] . ']',
                    'show_source_code' => false,
                ];
            }
        }

        try {
            DB::beginTransaction();

            CRJjvEntry::where('brcode', $brcode)
                ->where('bookcode', '<>', $brcode)
                ->where('expansion', 0)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->delete();

            $jvInfo = $this->buildJvEntries($jvno, $totals);
            ksort($jvInfo);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error in computation: ' . $e->getMessage()], 500);
        }

        $header = [
            'jvno'              => $jvno,
            'start_period'      => $date1,
            'end_period'        => $date2,
            'branch_details'    => $otherBranch['branch_name'],
            'other_branch_name' => $otherBranch['branch_name'],
            'title'             => 'CASH RECEIPTS JOURNAL',
            'print_name'        => 'CASH RECEIPTS JOURNAL - ORIGINAL',
            'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'draft'             => '',
        ];

        $viewData = ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo, 'breakdown' => []];
        // return response()->json($viewData);

        $pdfBytes = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-print1',
            $viewData
        )->setPaper('folio', 'landscape')->output();

        $this->cache->storeViewData($brcode, $companyCode, 'crjprint1', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint1', $date1, $date2, $pdfBytes);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="crj_' . $date1 . '.pdf"',
        ]);
    }

    // Private helpers
    private function hasCrjHeadRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereIn('uid', function ($query) use ($brcode) {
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

    private function buildJvEntries(string $jvno, array $totals): array
    {
        $jvno1   = $jvno . '-01';
        $jvno2   = $jvno . '-03';
        $jvInfo  = [$jvno1 => [], $jvno2 => []];
        $gprlot  = $totals['gprlot'];
        $gprplan = $totals['gprplan'];
        $output  = $totals['output'];
        $disc    = $totals['discount'];
        $vatDisc = $totals['vat_disc'];
        $vatPlan = $totals['vat_plan'];

        // JV #1 — Realization of GPR
        if ($gprlot  > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT',  $gprlot,  0);
        }
        if ($gprplan > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0);
        }
        if ($gprlot  > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT',  0, $gprlot);
        }
        if ($gprplan > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0, $gprplan);
        }
        if ($gprlot > 0 || $gprplan > 0) {
            $total = $gprlot + $gprplan;
            $jvInfo[$jvno1][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        // JV #3 — Adjustment on rebates and discounts
        $ugpLot  = $disc + $vatDisc + $output - $vatPlan;
        $ugpPlan = $vatPlan;

        if ($output > 0 || $disc > 0) {
            if ($ugpLot  > 0) {
                $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT - LOT',  $ugpLot,  0);
            }
            if ($ugpPlan > 0) {
                $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT - PLAN', $ugpPlan, 0);
            }
        }
        if ($disc   > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('502 210',    'REBATES AND DISCOUNTS', 0, $disc + $vatDisc);
        }
        if ($output > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX',     0, $output);
        }
        if ($output > 0 || $disc > 0) {
            $total = $disc + $vatDisc + $output;
            $jvInfo[$jvno2][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        return $jvInfo;
    }

    private function checkAreaGprLocalThenHO(string $brcode): mixed
    {
        $areaGprRecords = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)
            ->where('areaname', '<>', '')
            ->where('areaid', '<>', '')
            ->where('brcode', $brcode)
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if ($areaGprRecords->isEmpty()) {
            $areaGprRecords = DB::connection('tfin')
                ->table('fin_tbl_areagpr')->select('bookcode', 'areaid', 'areaname')
                ->where('bookcode', '<>', $brcode)
                ->where('areaname', '<>', '')
                ->where('areaid', '<>', '')
                ->where('brcode', $brcode)
                ->orderBy('areaid')
                ->distinct()
                ->get();
        }

        return $areaGprRecords;
    }
}
