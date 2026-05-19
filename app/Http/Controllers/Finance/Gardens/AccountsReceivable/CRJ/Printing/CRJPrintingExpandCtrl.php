<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class CRJPrintingExpandCtrl extends Controller
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Public API

    // public function CRJPrintingExpand(Request $request)
    public function CRJPrintingExpand($company_code, $brcode, $start_period, $end_period, $user_id)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $request = new Request([
            'company_code' => $company_code,
            'brcode'       => $brcode,
            'start_period' => $start_period,
            'end_period'   => $end_period,
            'user_id'      => $user_id,
        ]);

        $validated = $request->validate([
            'company_code' => 'required|string',
            'brcode'       => 'required|string',
            'start_period' => 'required|date_format:Y-m-d',
            'end_period'   => 'required|date_format:Y-m-d|after_or_equal:start_period',
            'user_id'      => 'required|string',
        ]);

        $brcode         = trim($validated['brcode']);
        $company_code   = trim($validated['company_code']);
        $start_period   = $validated['start_period'];
        $end_period     = $validated['end_period'];
        $user_id        = trim($validated['user_id']);
        $repyear        = (int) date('Y', strtotime($end_period));

        if ($brcode !== '002' && $brcode !== '004' && $brcode !== '011') {
            return response()->json(['message' => 'Branch code not eligible for CRJ expansion.'], 400);
        }

        $expansionAreas = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->limit(1) // TODO:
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
        $cachedPdfPath = $this->cache->getPdfPath($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedPdfPath !== null) {
            return response()->file($cachedPdfPath, ['Content-Type' => 'application/pdf']);
        }

        // Layer 2 — serve pre-computed view data (skips all DB queries, re-renders PDF)
        $cachedView = $this->cache->getViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period);
        if ($cachedView !== null) {
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.crj-expand',
                $cachedView
            )->setPaper('folio', 'landscape');
            return $pdf->stream('CRJ-LOTS_' . $end_period . '.pdf');
        }

        $coaTemplate   = $this->buildChartOfAccountsMap($otherBranchCodes, $start_period, $end_period);
        $branchDetails = $this->helpers->getBranch($brcode);

        $totals = [
            'gprlot'    => 0.0,
            'gprplan'   => 0.0,
            'output'    => 0.0,
            'discount'  => 0.0,
            'vat_disc'  => 0.0,
            'vat_plan'  => 0.0,
        ];

        $orsourceData  = [];
        $discountData  = [];


        foreach ($expansionAreas as $areaRecord) {
            $otherBranchCode = trim($areaRecord->brcode);
            $areaid          = trim($areaRecord->areaid);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $otherBranchCode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->limit(1) // TODO: remove limit after testing
                ->get();

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntry($row, $otherBranchCode, $areaid);
            }

            $uniqueSources = array_unique(array_column($crjEntries, 'orsrc'));

            foreach ($uniqueSources as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->buildBookEntries($crjEntries, $source, $coaTemplate);

                $gpc = [];

                if ($company_code !== 'xxx') {
                    $contyear = (int) date('Y');
                    $lotData  = [];
                    $planData = ['data' => [], 'summary' => []];
                    $plusData = ['data' => [], 'summary' => []];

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
                        $planData
                    );

                    if ($company_code === '001') {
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
                            $discountData
                        );
                    }

                    $gpc = [
                        'lots' => $lotData,
                        'plan' => $planData,
                        'plus' => $plusData,
                    ];
                }

                $key                 = $source . '^' . $sourceName;
                $orsourceData[$key] = [
                    'orsource' => $orSourceResult,
                    'accounts' => $bookEntries,
                    'gpc'      => $gpc,
                ];
            }
        }

        $header = [
            'branch_details'    => $branchDetails['branch_name'],
            'branch_address' => $branchDetails['branch_address'],
            'start_period'   => date('F d, Y', strtotime($start_period)),
            'end_period'     => date('F d, Y', strtotime($end_period)),
            'print_name'     => 'CASH RECEIPT JOURNAL - EXPANSION',
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft'          => '',
            'title'          => 'CASH RECEIPT JOURNAL - EXPANSION',
            'period_covered' => $start_period,
        ];

        // return   ['header' => $header, 'body' => $orsourceData, 'discount' => $discountData, 'jv_info' => []];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.crj-expand',
            ['header' => $header, 'body' => $orsourceData, 'discount' => $discountData, 'jv_info' => []]
        )->setPaper('folio', 'landscape');

        // Store rendered view data (Layer 2) + PDF bytes (Layer 3) for fast re-use
        $viewData = ['header' => $header, 'body' => $orsourceData, 'discount' => $discountData, 'jv_info' => []];
        $this->cache->storeViewData($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $viewData);
        $this->cache->storePdf($brcode, $company_code, 'crjprint1_expand', $start_period, $end_period, $pdf->output());

        return $pdf->stream('CRJ-LOTS_' . $end_period . '.pdf');
    }

    // =========================================================================
    // Public GPC methods â€“ kept for backward compatibility, delegate to helpers
    // =========================================================================

    public function lotGrossProfitComputation(
        array $data,
        int &$contyear,
        float &$totalgprcrypt,
        float &$totaloutput,
        float &$totalgprlot,
        float &$totalevat_crypt,
        array &$jv1arrdetails
    ): array {
        $lotData = [];

        $this->helpers->grossProfitComputationLot(
            $data['otherbrcode'],
            $data['areaid'],
            $data['start_period'],
            $data['end_period'],
            $data['dis_source'],
            (int) $data['repyear'],
            $lotData,
            $totalgprlot,
            $totaloutput
        );

        return $lotData;
    }

    public function planAndPlusGrossProfitComputation(
        array $data,
        float &$total_vat_plan,
        float &$totalgprplan,
        float &$totaloutput
    ): array {
        $planData = ['data' => [], 'summary' => []];
        $plusData = ['data' => [], 'summary' => []];

        $this->helpers->grossProfitComputationPlan(
            $data['otherbrcode'],
            (int) $data['repyear'],
            (int) $data['contyear'],
            $data['start_period'],
            $data['end_period'],
            $data['areaid'],
            $data['dis_source'],
            $planData,
            $totaloutput,
            $totalgprplan,
            $total_vat_plan
        );

        $this->helpers->groosProfitComputationPlus(
            $data['otherbrcode'],
            $data['areaid'],
            (int) $data['repyear'],
            (int) $data['contyear'],
            $data['dis_source'],
            $data['start_period'],
            $data['end_period'],
            $plusData,
            $planData
        );

        return ['plan_data' => $planData, 'plus_data' => $plusData];
    }

    public function plusGrossProfitComputation(
        object $details,
        float &$totaloutput,
        float &$total_vat_plan,
        float &$totalgprplan,
        int &$contyear
    ): array {
        $plusData = ['data' => [], 'summary' => []];
        $planData = ['data' => [], 'summary' => []];

        $this->helpers->groosProfitComputationPlus(
            $details->otherbrcode,
            $details->areaid,
            (int) $details->repyear,
            $contyear,
            $details->dis_source,
            $details->date1,
            $details->date2,
            $plusData,
            $planData
        );

        return $plusData;
    }

    public function discountGrossProfitComputation(
        array $data,
        float &$totaldiscount,
        float &$total_vat_disc,
        float &$totaldisc_crypt,
        float &$total_vat_disc1
    ): array {
        $discountData = [];

        $this->helpers->getDiscount(
            $data['otherbrcode'],
            $data['areaid'],
            $data['start_period'],
            $data['end_period'],
            (int) $data['repyear'],
            (int) $data['contyear'],
            $total_vat_disc,
            $totaldiscount,
            $data['dis_source'],
            $discountData
        );

        return $discountData;
    }

    public function getTotalDrCr(object $data, string $paytype, float &$total1, float &$total2): void
    {
        $sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$data->date1, $data->date2])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.orsource', $data->dis_source)
            ->where('fin_tbl_crjsundries.brcode', $data->otherbrcode)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjlot_detail.areaid', $data->areaid)
            ->where('fin_tbl_crjsundries.contractyear', $data->yr)
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->distinct()
            ->get();

        foreach ($sundries as $row) {
            $total1 += round((float) $row->debit,  2);
            $total2 += round((float) $row->credit, 2);
        }
    }

    public function getBranch(string $brcode): object
    {
        return (object) $this->helpers->getBranch($brcode);
    }

    public function getGPRAndDevCostByAreaId(array $data, float &$gpr, float &$devcost): void
    {
        [$gpr, $devcost] = $this->helpers->getGprDevcostByAreaId(
            $data['otherbrcode'],
            $data['areaid'],
            (int) $data['contyear'],
            (int) $data['repyear']
        );
    }

    // Private helpers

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
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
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
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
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

    /**
     * Build a single CRJ entry row. Does not mutate the COA map;
     * accumulation is deferred to buildBookEntries per OR source.
     */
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
            $principal[] = (float) $lot->principal == 0 ? 0 : $lot->principal;
            $interest[]  = (float) $lot->interest  == 0 ? 0 : $lot->interest;
            $intvat[]    = (float) $lot->vat        == 0 ? 0 : $lot->vat;
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('headuid', $headuid)
            ->limit(10) // TODO: remove limit after testing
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
            'payee'     => str_replace('`', "'", ucwords(strtolower($row->payee))),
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

        $db1     = $brcode !== '018' ? 'IARS_' . $brcode : 'IARS';
        $rsltype = DB::table("{$db1}.dbo.tLots")
            ->select('LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->where('AreaId', $areaid)
            ->distinct()
            ->first();

        return [$rsltype ? trim($rsltype->LotType) : 'lot', $rsltype];
    }

    private function buildOrSourceData(array $crjEntries, string $source): array
    {
        $rows           = [];
        $totalprincipal = 0.0;
        $totalinterest  = 0.0;
        $detaildr       = 0.0;
        $detailcr       = 0.0;
        $grandevat      = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) {
                continue;
            }

            $evat = 0.0;
            foreach ($entry['intvat'] as $v) {
                $parsed     = round((float) str_replace(',', '', $v), 2);
                $evat      += $parsed;
                $grandevat += $parsed;
            }
            foreach ($entry['sunvat'] as $v) {
                $parsed     = round((float) str_replace(',', '', $v), 2);
                $evat      += $parsed;
                $grandevat += $parsed;
            }

            $rows[] = [
                'ordate'       => $entry['ordate'],
                'ornum'        => $entry['ornum'],
                'contnumprint' => trim($entry['orstatus']) === 'CANCELLED'
                    ? $entry['orstatus']
                    : $entry['contnum'],
                'payee'        => $entry['payee'],
                'paytype'      => $entry['paytype'],
                'principal'    => $entry['principal'],
                'interest'     => $entry['interest'],
                'acctcode'     => $entry['acctcode'],
                'debit'        => $entry['debit'],
                'credit'       => $entry['credit'],
                'myevat'       => $evat > 0 ? round($evat, 2) : 0,
            ];

            foreach ($entry['principal'] as $v) {
                $totalprincipal += round((float) str_replace(',', '', $v), 2);
            }
            foreach ($entry['interest'] as $v) {
                $totalinterest += round((float) str_replace(',', '', $v), 2);
            }
            foreach ($entry['debit'] as $v) {
                $detaildr += round((float) str_replace(',', '', $v), 2);
            }
            foreach ($entry['credit'] as $v) {
                $detailcr += round((float) str_replace(',', '', $v), 2);
            }
        }

        return [
            'summary' => [
                'principal' => $totalprincipal > 0 ? round($totalprincipal, 2) : 0,
                'interest'  => $totalinterest  > 0 ? round($totalinterest,  2) : 0,
                'debit'     => $detaildr       > 0 ? round($detaildr,       2) : 0,
                'credit'    => $detailcr       > 0 ? round($detailcr,       2) : 0,
                'evat'      => $grandevat      > 0 ? round($grandevat,      2) : 0,
            ],
            'data' => $rows,
        ];
    }

    /**
     * Build the book-entry (COA) section for a single OR source.
     * Uses a keyed map for O(1) accumulation, replacing the original O(nÂ²) scan.
     * The coaTemplate is copied fresh per source so state never leaks between sources.
     */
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

            $lottype = $entry['lottype'];

            foreach ($entry['principal'] as $v) {
                $val = round((float) str_replace(',', '', $v), 2);
                if ($lottype === 'epi') {
                    $sumtotalcrypt += $val;
                } else {
                    $sumtotalprin += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['interest'] as $v) {
                $val = round((float) str_replace(',', '', $v), 2);
                if ($lottype === 'epi') {
                    $sumtotalintecrypt += $val;
                } else {
                    $sumtotalinte += $val;
                }
                $sumtotalcr += $val;
            }
            foreach ($entry['intvat'] as $v) {
                $val = round((float) str_replace(',', '', $v), 2);
                if ($lottype === 'epi') {
                    $sumtotalintecrypt -= $val;
                } else {
                    $sumtotalinte -= $val;
                }
                $sumtotalvat += $val;
            }

            foreach ($entry['acctcode'] as $h => $code) {
                $dr  = round((float) str_replace(',', '', $entry['debit'][$h]  ?? 0), 2);
                $cr  = round((float) str_replace(',', '', $entry['credit'][$h] ?? 0), 2);
                $vat = round((float) str_replace(',', '', $entry['sunvat'][$h] ?? 0), 2);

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
                'pdr'      => $dr > 0 ? round($dr, 2) : 0,
                'pcr'      => $cr > 0 ? round($cr, 2) : 0,
            ];
        }

        if (empty($accountsData)) {
            return [];
        }

        return [
            'data'    => $accountsData,
            'summary' => [
                'debit'  => $sumtotaldr > 0 ? round($sumtotaldr, 2) : 0,
                'credit' => $sumtotalcr > 0 ? round($sumtotalcr, 2) : 0,
            ],
        ];
    }
}
