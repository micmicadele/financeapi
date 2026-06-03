<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Services\Finance\CRJCacheService;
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
        ]);

        $companyCode = trim($validated['company_code']);
        $brcode      = trim($validated['brcode']);
        $date1       = $validated['start_period'];
        $date2       = $validated['end_period'];
        $jvno        = date('Y-m', strtotime($date1));
        $repyear     = (int) date('Y', strtotime($date2));

        // Layer 3 — serve cached PDF directly (no DB calls)
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $this->cache->getViewData($brcode, $companyCode, 'crjprint1', $date1, $date2);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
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
        $coaTemplate = $this->buildChartOfAccountsMap($brcode, $date1, $date2);

        $areaGprRecords = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)
            ->where('areaname', '<>', '')
            ->where('areaid', '<>', '')
            ->where('brcode', $brcode)
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if ($areaGprRecords->isEmpty()) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode    = $areaGprRecords->first()->bookcode;
        $branch      = $this->helpers->getBranch($brcode);
        $otherBranch = $this->helpers->getBranch($bookcode);

        $orsourceData = [];

        foreach ($areaGprRecords as $areaRecord) {
            $areaid = trim($areaRecord->areaid);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $coaMap = array_map(
                fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]),
                $coaTemplate
            );

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $brcode, $coaMap);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->helpers->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->helpers->buildBookEntries($crjEntries, $source, $coaMap);

                $gpc = [];

                if ($companyCode !== 'xxx') {
                    $contyear     = (int) date('Y');
                    $lotData      = [];
                    $planData     = ['data' => [], 'summary' => []];
                    $plusData     = ['data' => [], 'summary' => []];
                    $discountData = [];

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
                        $planData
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
                        $discountData
                    );

                    $gpc = ['lots' => $lotData];
                    if (!empty($planData['data'])) {
                        $gpc[] = ['plan' => $planData];
                    }
                    if (!empty($plusData['data'])) {
                        $gpc[] = ['plus' => $plusData];
                    }
                }

                $key = $source . '^' . $sourceName;
                $orsourceData[$key] = [
                    'orsource' => $orSourceResult,
                    'accounts' => $bookEntries,
                    'gpc'      => $gpc,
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
            'branch_details'    => $branch,
            'other_branch_name' => $otherBranch,
            'title'             => 'CASH RECEIPT JOURNAL',
            'print_name'        => 'CASH RECEIPT JOURNAL - ORIGINAL',
            'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
            'draft'             => '',
        ];

        $viewData = ['header' => $header, 'body' => $orsourceData, 'jv_info' => $jvInfo, 'breakdown' => []];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            $viewData
        )->setPaper('folio', 'landscape');

        $this->cache->storeViewData($brcode, $companyCode, 'crjprint1', $date1, $date2, $viewData);
        $this->cache->storePdf($brcode, $companyCode, 'crjprint1', $date1, $date2, $pdf->output());

        return $pdf->stream('crj_' . $date1 . '.pdf');
    }

    // Private helpers
    private function hasCrjHeadRecords(string $brcode, string $date1, string $date2): bool
    {
        return CRJHead::whereIn('uid', function ($query) use ($brcode) {
            $query->select('fin_tbl_crjhead_1.uid')
                ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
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

    private function buildChartOfAccountsMap(string $brcode, string $date1, string $date2): array
    {
        $acctcodes = CRJSundries::leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->orderBy('acctcode')
            ->distinct()
            ->pluck('acctcode');

        $map = [];
        foreach ($acctcodes as $code) {
            $name    = $this->cache->getLbCoaName($code);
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

    private function buildCrjEntry(object $row, string $brcode, array &$coaMap): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;
        $orstatus = $row->orstatus;
        $payee    = str_replace('`', "'", ucwords(strtolower($row->payee)));

        $crjHead = CRJHead::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('uid', $headuid)
            ->orderByDesc('ordate')
            ->first();

        $contnumber = trim($crjHead->contractnumber);
        $ordate     = substr($crjHead->ordate, 0, 10);
        $amount     = round((float) $crjHead->amount, 2);
        $cntype     = $this->helpers->resolveContractType($contnumber, $brcode);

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
            $principal[] = (float) $lot->principal;
            $interest[]  = (float) $lot->interest;
            $intvat[]    = (float) $lot->vat;
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->get();

        foreach ($sundries as $sundry) {
            $code = trim($sundry->acctcode);
            $dr   = round((float) $sundry->debit,  2);
            $cr   = round((float) $sundry->credit, 2);
            $vat  = round((float) $sundry->vat,    2);

            $acctcodes[] = $code;
            $debits[]    = $dr;
            $credits[]   = $cr;
            $sunvats[]   = $vat;

            if (isset($coaMap[$code])) {
                $coaMap[$code]['debit']  += $dr;
                $coaMap[$code]['credit'] += $cr;
            }
        }

        return [
            'brcode'    => $brcode,
            'orsrc'     => $orsource,
            'ordate'    => $ordate,
            'ornum'     => $ornumber,
            'contnum'   => $contnumber,
            'payee'     => $payee,
            'amount'    => $amount,
            'paytype'   => $coltype,
            'principal' => $principal,
            'interest'  => $interest,
            'acctcode'  => $acctcodes,
            'debit'     => $debits,
            'credit'    => $credits,
            'orstatus'  => $orstatus,
            'intvat'    => $intvat,
            'sunvat'    => $sunvats,
            'cntype'    => $cntype,
        ];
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
}
