<?php

namespace App\Services\Finance\AccountsReceivable\CRJ;

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\SJHead;
use App\Models\Finance\tExpand;
use Illuminate\Support\Facades\DB;

class CRJExcelDataBuilder
{
    private CashReceiptsJournalHelpers $helpers;

    public function __construct(private readonly CRJCacheService $cache)
    {
        $this->helpers = new CashReceiptsJournalHelpers();
    }

    // Returns the viewData array for one print type.
    // Tries the Layer 2 cache first; builds fresh on miss (without JV persistence).
    public function getViewData(
        string $brcode,
        string $companyCode,
        string $printType,
        string $date1,
        string $date2
    ): ?array {
        $cached = $this->cache->getViewData($brcode, $companyCode, $printType, $date1, $date2);
        if ($cached !== null) {
            return $cached;
        }

        return match ($printType) {
            'crjprint1'           => $this->buildCtrl1($brcode, $companyCode, $date1, $date2),
            'crjprint2'           => $this->buildCtrl2($brcode, $companyCode, $date1, $date2),
            'crjprint11'          => $this->buildCtrl11($brcode, $companyCode, $date1, $date2),
            'crjprint11_09182018' => $this->buildCtrl11_09182018($brcode, $companyCode, $date1, $date2),
            'crjprint1_expand'    => $this->buildCtrlExpand($brcode, $companyCode, $date1, $date2),
            default               => null,
        };
    }

    // CRJ 1 – bookcode ≠ brcode areas  (uses Helpers for everything)
    private function buildCtrl1(string $brcode, string $companyCode, string $date1, string $date2): ?array
    {
        $repyear     = (int) date('Y', strtotime($date2));
        $coaTemplate = $this->helpers->buildChartOfAccountsMap($brcode, $date1, $date2);

        $areaGprRecords = $this->getAreaGprBookcodeNotBrcode($brcode);
        if ($areaGprRecords->isEmpty()) {
            return null;
        }

        $bookcode    = $areaGprRecords->first()->bookcode;
        $branch      = $this->helpers->getBranch($brcode);
        $otherBranch = $this->helpers->getBranch($bookcode);

        $totals = ['gprlot' => 0.0, 'gprplan' => 0.0, 'output' => 0.0, 'discount' => 0.0, 'vat_disc' => 0.0, 'vat_plan' => 0.0];
        $orsourceData = [];

        foreach ($areaGprRecords as $areaRecord) {
            $areaid = trim($areaRecord->areaid);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')->orderBy('ornumber')
                ->get();

            $coaMap     = array_map(fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]), $coaTemplate);
            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->helpers->buildCrjEntry($row, $brcode, $coaMap);
            }

            foreach (array_unique(array_column($crjEntries, 'orsrc')) as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->helpers->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->helpers->buildBookEntries($crjEntries, $source, $coaMap);
                $gpc            = [];
                $discountData   = [];

                if ($companyCode !== 'xxx') {
                    $contyear = (int) date('Y');
                    $lotData = $planData = $plusData = [];

                    $this->helpers->grossProfitComputationLot($brcode, $areaid, $date1, $date2, $source, $repyear, $lotData, $totals['gprlot'], $totals['output']);
                    $this->helpers->grossProfitComputationPlan($brcode, $repyear, $contyear, $date1, $date2, $areaid, $source, $planData, $totals['output'], $totals['gprplan'], $totals['vat_plan']);
                    $this->helpers->groosProfitComputationPlus($brcode, $areaid, $repyear, $contyear, $source, $date1, $date2, $plusData, $planData, $totals['vat_plan']);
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
                        fn($q) => $q->where('bookcode', '<>', $brcode),
                        $discountData
                    );

                    $gpc = [
                        'lots' => !empty($lotData['sections']) ? $lotData : null,
                        'plan' => !empty($planData['rows'])    ? $planData : null,
                        'plus' => !empty($plusData['rows'])    ? $plusData : null,
                        'disc' => null,
                    ];
                }

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code' => $source,
                    'source_name' => $sourceName,
                    'orsource'    => $orSourceResult,
                    'accounts'    => $bookEntries,
                    'gpc'         => $gpc,
                    'area_disc'   => !empty($discountData['sections']) ? $discountData : null,
                ];
            }
        }

        $jvInfo = $this->buildCtrl1JvInfo(date('Y-m', strtotime($date1)), $totals);

        return [
            'header' => [
                'jvno'              => date('Y-m', strtotime($date1)),
                'start_period'      => $date1,
                'end_period'        => $date2,
                'branch_details'    => $branch['branch_name'],
                'other_branch_name' => $otherBranch['branch_name'],
                'title'             => 'CASH RECEIPTS JOURNAL',
                'print_name'        => 'CASH RECEIPTS JOURNAL - ORIGINAL',
                'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
                'draft'             => '',
            ],
            'body'      => $orsourceData,
            'jv_info'   => $jvInfo,
            'breakdown' => [],
        ];
    }

    private function buildCtrl1JvInfo(string $jvno, array $totals): array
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

        if ($gprlot  > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT',  $gprlot,  0);
        if ($gprplan > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $gprplan, 0);
        if ($gprlot  > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT',  0, $gprlot);
        if ($gprplan > 0) $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0, $gprplan);
        if ($gprlot > 0 || $gprplan > 0) {
            $total = $gprlot + $gprplan;
            $jvInfo[$jvno1][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        $ugpLot  = $disc + $vatDisc + $output - $vatPlan;
        $ugpPlan = $vatPlan;

        if ($output > 0 || $disc > 0) {
            if ($ugpLot  > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT - LOT',  $ugpLot,  0);
            if ($ugpPlan > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT - PLAN', $ugpPlan, 0);
        }
        if ($disc   > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('502 210',    'REBATES AND DISCOUNTS', 0, $disc + $vatDisc);
        if ($output > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX',     0, $output);
        if ($output > 0 || $disc > 0) {
            $total = $disc + $vatDisc + $output;
            $jvInfo[$jvno2][] = $this->helpers->jvLine('', 'TOTAL', $total, $total);
        }

        ksort($jvInfo);
        return $jvInfo;
    }

    // CRJ 2 – expansion=1 areas  (uses Helpers for everything)
    private function buildCtrl2(string $brcode, string $companyCode, string $date1, string $date2): ?array
    {
        $repyear     = (int) date('Y', strtotime($date2));
        $coaTemplate = $this->helpers->buildChartOfAccountsMap($brcode, $date1, $date2);

        $areaGpr = $this->getAreaGprExpansion($brcode);
        if ($areaGpr->isEmpty()) {
            return null;
        }

        $branch   = $this->helpers->getBranch($brcode);
        $totals   = ['gprlot' => 0.0, 'gprplan' => 0.0, 'output' => 0.0, 'discount' => 0.0, 'vat_disc' => 0.0, 'vat_plan' => 0.0];
        $orsourceData = [];

        foreach ($areaGpr as $areaRecord) {
            $areaid   = trim($areaRecord->areaid);
            $bookcode = trim($areaRecord->bookcode);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $bookcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')->orderBy('ornumber')
                ->get();

            $coaMap     = array_map(fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]), $coaTemplate);
            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->helpers->buildCrjEntry($row, $bookcode, $coaMap);
            }

            foreach (array_unique(array_column($crjEntries, 'orsrc')) as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->helpers->buildOrSourceData($crjEntries, $source);
                $bookEntries    = $this->helpers->buildBookEntries($crjEntries, $source, $coaMap);
                $gpc            = [];
                $discountData   = [];
                $contyear       = (int) date('Y');

                if ($companyCode !== 'xxx') {
                    $lotData = $planData = $plusData = [];

                    $this->helpers->grossProfitComputationLot($bookcode, $areaid, $date1, $date2, $source, $repyear, $lotData, $totals['gprlot'], $totals['output']);
                    $this->helpers->grossProfitComputationPlan($bookcode, $repyear, $contyear, $date1, $date2, $areaid, $source, $planData, $totals['output'], $totals['gprplan'], $totals['vat_plan']);
                    $this->helpers->groosProfitComputationPlus($bookcode, $areaid, $repyear, $contyear, $source, $date1, $date2, $plusData, $planData, $totals['vat_plan']);

                    $gpc = [
                        'lots' => !empty($lotData['sections']) ? $lotData : null,
                        'plan' => !empty($planData['rows'])    ? $planData : null,
                        'plus' => !empty($plusData['rows'])    ? $plusData : null,
                        'disc' => null,
                    ];
                }

                // Discounts run unconditionally — not gated by companyCode (matches legacy crjprint2)
                $this->helpers->getDiscount(
                    $bookcode,
                    $areaid,
                    $date1,
                    $date2,
                    $repyear,
                    $contyear,
                    $totals['vat_disc'],
                    $totals['discount'],
                    $source,
                    fn($q) => $q->where('expansion', 1),
                    $discountData
                );

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code' => $source,
                    'source_name' => $sourceName,
                    'area_disc'   => !empty($discountData['sections']) ? $discountData : null,
                    'orsource'    => $orSourceResult,
                    'accounts'    => $bookEntries,
                    'gpc'         => $gpc,
                ];
            }
        }

        $jvInfo = $this->buildCtrl1JvInfo(date('Y-m', strtotime($date1)), $totals);

        return [
            'header' => [
                'jvno'           => date('Y-m', strtotime($date1)),
                'start_period'   => $date1,
                'end_period'     => $date2,
                'branch_details' => $branch['branch_name'],
                'title'          => 'CASH RECEIPT JOURNAL',
                'print_name'     => 'CASH RECEIPT JOURNAL - EXPANSION 1',
                'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
                'draft'          => '',
            ],
            'body'      => $orsourceData,
            'jv_info'   => $jvInfo,
            'breakdown' => [],
        ];
    }

    // CRJ 11 – crypt branches (uses local buildCrjEntry with ltype)
    private function buildCtrl11(string $brcode, string $companyCode, string $date1, string $date2): ?array
    {
        $lotTypeMap = $this->cache->getLotTypeMap($brcode);
        return $this->buildCtrl11Shared($brcode, $companyCode, $date1, $date2, $lotTypeMap, 'ctrl11');
    }

    private function buildCtrl11_09182018(string $brcode, string $companyCode, string $date1, string $date2): ?array
    {
        $db1        = ($brcode === '018') ? 'IARS' : 'IARS_' . $brcode;
        $lotTypeMap = $this->loadLotTypeMapDirect($db1);
        return $this->buildCtrl11Shared($brcode, $companyCode, $date1, $date2, $lotTypeMap, '09182018', $db1);
    }

    private function buildCtrl11Shared(
        string $brcode,
        string $companyCode,
        string $date1,
        string $date2,
        array  $lotTypeMap,
        string $variant,
        string $db1 = ''
    ): ?array {
        $repyear = (int) date('Y', strtotime($date2));
        $jvno    = date('Y-m', strtotime($date1));

        $excludes = ($variant === 'ctrl11')
            ? ['100 200-01']
            : ['100 200-01', '400 200-01', '200 500-01'];

        $coaTemplate = $this->helpers->buildChartOfAccountsMap($brcode, $date1, $date2, $excludes);

        $crjRows = CRJHead::select('uid', 'payee', 'ordate', 'amount', 'orsource', 'ornumber', 'orstatus', 'contractnumber')
            ->whereNotIn('uid', function ($q) use ($brcode) {
                $q->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->where('brcode', $brcode)
            ->orderBy('orsource')->orderBy('ornumber')
            ->get();

        if ($crjRows->isEmpty()) {
            return null;
        }

        $coaMap = array_map(fn($e) => array_merge($e, ['debit' => 0.0, 'credit' => 0.0]), $coaTemplate);

        $crjEntries = [];
        foreach ($crjRows as $row) {
            $crjEntries[] = ($variant === 'ctrl11')
                ? $this->buildCrjEntryCtrl11($row, $brcode, $lotTypeMap)
                : $this->buildCrjEntry09182018($row, $brcode, $db1, $lotTypeMap);
        }

        $branchDetails = $this->helpers->getBranch($brcode);
        $totals        = $this->initTotals11();
        $jv1arrdetails = [];
        $orsourceData  = [];

        foreach (array_unique(array_column($crjEntries, 'orsrc')) as $source) {
            $source     = trim($source);
            $sourceName = $this->cache->getOrSourceName($source);
            $contyear   = 0;

            $orSourceResult = $this->buildOrSourceDataLocal($crjEntries, $source);
            $bookEntries    = ($variant === 'ctrl11')
                ? $this->buildBookEntriesCtrl11($crjEntries, $source, $coaMap)
                : $this->buildBookEntries09182018($crjEntries, $source, $coaMap);

            $gpc          = [];
            $discountData = [];

            if ($companyCode !== 'xxx') {
                $filterAreaid = ($variant === 'ctrl11') ? '0029' : null;

                $lotData = $this->lotGPC(
                    $brcode,
                    $repyear,
                    $date1,
                    $date2,
                    $source,
                    $lotTypeMap,
                    $jv1arrdetails,
                    $totals['gprlot'],
                    $totals['gprcrypt'],
                    $totals['output'],
                    $totals['evat_crypt'],
                    $contyear,
                    $filterAreaid
                );

                $planData = $this->planGPC(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $jv1arrdetails,
                    $totals['evat_plan'],
                    $totals['gprplan']
                );

                $plusData = $this->plusGPC(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $jv1arrdetails,
                    $totals['gprplan'],
                    $totals['evat_plan']
                );

                $discountData = $this->discountGPC(
                    $brcode,
                    $repyear,
                    $contyear,
                    $date1,
                    $date2,
                    $source,
                    $lotTypeMap,
                    $totals['discount'],
                    $totals['vat_disc_crypt'],
                    $totals['vat_disc'],
                    $totals['disc_crypt']
                );

                $gpc = [
                    'lots' => !empty($lotData['sections']) ? $lotData : null,
                    'plan' => !empty($planData['rows'])    ? $planData : null,
                    'plus' => !empty($plusData['rows'])    ? $plusData : null,
                    'disc' => null,
                ];
            }

            $orsourceData[$source] = [
                'source_code' => $source,
                'source_name' => $sourceName,
                'orsource'    => $orSourceResult,
                'accounts'    => $bookEntries,
                'gpc'         => $gpc,
                'area_disc'   => !empty($discountData['sections']) ? $discountData : null,
            ];
        }

        $jvInfo    = $this->buildJvInfo11($jvno, $totals);
        $breakdown = $this->buildBreakdown($jv1arrdetails);

        return [
            'header' => [
                'draft'          => '',
                'jvno'           => $jvno . '-01',
                'title'          => 'CASH RECEIPT JOURNAL',
                'print_name'     => 'CASH RECEIPTS JOURNAL',
                'branch_details' => $branchDetails['branch_name'],
                'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
                'covered_period' => 'Covered Period ' . date('F Y', strtotime($date1)),
                'start_period'   => date('F d, Y', strtotime($date1)),
                'end_period'     => date('F d, Y', strtotime($date2)),
            ],
            'body'      => $orsourceData,
            'breakdown' => $breakdown,
            'jv_info'   => $jvInfo,
        ];
    }

    // CRJ Expansion – uses Helpers GPC (not local GPC)
    private function buildCtrlExpand(string $brcode, string $companyCode, string $date1, string $date2): ?array
    {
        $repyear = (int) date('Y', strtotime($date2));

        $areaGpr = $this->getAreaGprExpand($brcode);
        if ($areaGpr->isEmpty()) {
            return null;
        }

        $otherBranchCodes = $areaGpr->pluck('brcode')->unique()->values()->toArray();
        $coaTemplate      = $this->buildChartOfAccountsMapExpand($otherBranchCodes, $date1, $date2);
        $branchDetails    = $this->helpers->getBranch($brcode);

        $totals = ['gprlot' => 0.0, 'gprplan' => 0.0, 'output' => 0.0, 'discount' => 0.0, 'vat_disc' => 0.0, 'vat_plan' => 0.0];
        $orsourceData = [];

        foreach ($areaGpr as $areaRecord) {
            $areaid          = trim($areaRecord->areaid);
            $otherBranchCode = trim($areaRecord->brcode);

            $crjRows = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $otherBranchCode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')->orderBy('ornumber')
                ->get();

            $crjEntries = [];
            foreach ($crjRows as $row) {
                $crjEntries[] = $this->buildCrjEntryExpand($row, $otherBranchCode, $areaid);
            }

            foreach (array_unique(array_column($crjEntries, 'orsrc')) as $source) {
                $source     = trim($source);
                $sourceName = $this->cache->getOrSourceName($source);

                $orSourceResult = $this->buildOrSourceDataLocal($crjEntries, $source);
                $bookEntries    = $this->buildBookEntriesExpand($crjEntries, $source, $coaTemplate);
                $gpc            = [];
                $discountData   = [];

                if ($companyCode !== 'xxx') {
                    $contyear = (int) date('Y');
                    $lotData = $planData = $plusData = [];

                    $this->helpers->grossProfitComputationLot($otherBranchCode, $areaid, $date1, $date2, $source, $repyear, $lotData, $totals['gprlot'], $totals['output']);
                    $this->helpers->grossProfitComputationPlan($otherBranchCode, $repyear, $contyear, $date1, $date2, $areaid, $source, $planData, $totals['output'], $totals['gprplan'], $totals['vat_plan']);
                    $this->helpers->groosProfitComputationPlus($otherBranchCode, $areaid, $repyear, $contyear, $source, $date1, $date2, $plusData, $planData, $totals['vat_plan']);

                    if ($companyCode === '001') {
                        $this->helpers->getDiscount(
                            $otherBranchCode,
                            $areaid,
                            $date1,
                            $date2,
                            $repyear,
                            $contyear,
                            $totals['vat_disc'],
                            $totals['discount'],
                            $source,
                            fn($q) => $q->where('bookcode', $brcode),
                            $discountData
                        );
                    }

                    $gpc = [
                        'lots' => !empty($lotData['sections']) ? $lotData : null,
                        'plan' => !empty($planData['rows'])    ? $planData : null,
                        'plus' => !empty($plusData['rows'])    ? $plusData : null,
                        'disc' => null,
                    ];
                }

                $orsourceData[$areaid . '_' . $source] = [
                    'source_code' => $source,
                    'source_name' => $sourceName,
                    'orsource'    => $orSourceResult,
                    'accounts'    => $bookEntries,
                    'gpc'         => $gpc,
                    'area_disc'   => !empty($discountData['sections']) ? $discountData : null,
                ];
            }
        }

        return [
            'header' => [
                'branch_details' => $branchDetails['branch_name'],
                'start_period'   => date('F d, Y', strtotime($date1)),
                'end_period'     => date('F d, Y', strtotime($date2)),
                'print_name'     => 'CASH RECEIPT JOURNAL - EXPANSION',
                'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
                'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($date1)),
                'draft'          => '',
                'title'          => 'CASH RECEIPT JOURNAL - EXPANSION',
            ],
            'body'      => $orsourceData,
            'breakdown' => [],
            'jv_info'   => [],
        ];
    }

    // Local crjEntry builders (ltype/lottype variants)
    private function buildCrjEntryCtrl11(object $row, string $brcode, array $lotTypeMap): array
    {
        $headuid    = $row->uid;
        $orsource   = $row->orsource;
        $ornumber   = $row->ornumber;
        $contnumber = trim($row->contractnumber);
        $payee      = str_replace('`', "'", ucwords(strtolower($row->payee)));
        $ordate     = substr($row->ordate, 0, 10);
        $amount     = round((float) $row->amount, 2);
        $ltype      = $this->resolveLotTypeCtrl11($contnumber, $brcode, $headuid, $lotTypeMap);

        return $this->assembleCrjEntry($brcode, $orsource, $ornumber, $headuid, $ordate, $contnumber, $payee, $amount, trim($row->orstatus), 'ltype', $ltype);
    }

    private function buildCrjEntry09182018(object $row, string $brcode, string $db1, array $lotTypeMap): array
    {
        $headuid    = $row->uid;
        $orsource   = $row->orsource;
        $ornumber   = $row->ornumber;
        $contnumber = trim($row->contractnumber);
        $payee      = str_replace('`', "'", ucwords(strtolower($row->payee)));
        $ordate     = substr($row->ordate, 0, 10);
        $amount     = round((float) $row->amount, 2);
        $ltype      = $this->resolveLotType09182018($contnumber, $brcode, $db1, $headuid, $lotTypeMap);

        return $this->assembleCrjEntry($brcode, $orsource, $ornumber, $headuid, $ordate, $contnumber, $payee, $amount, trim($row->orstatus), 'ltype', $ltype);
    }

    private function buildCrjEntryExpand(object $row, string $brcode, string $areaid): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;

        $crjHead    = CRJHead::select('ordate', 'contractnumber', 'amount')
            ->where('brcode', $brcode)->where('orsource', $orsource)->where('ornumber', $ornumber)->where('uid', $headuid)
            ->orderByDesc('ordate')->first();

        $ordate     = $crjHead ? substr($crjHead->ordate, 0, 10) : '';
        $contnumber = $crjHead ? trim($crjHead->contractnumber) : '';
        $amount     = round((float) ($crjHead->amount ?? 0), 2);
        [$lottype]  = $this->resolveLotTypeExpand($contnumber, $brcode, $areaid);

        return $this->assembleCrjEntry(
            $brcode,
            $orsource,
            $ornumber,
            $headuid,
            $ordate,
            $contnumber,
            str_replace('`', "'", ucwords(strtolower($row->payee))),
            $amount,
            $row->orstatus,
            'lottype',
            $lottype
        );
    }

    private function assembleCrjEntry(
        string $brcode,
        string $orsource,
        string $ornumber,
        int $headuid,
        string $ordate,
        string $contnumber,
        string $payee,
        float $amount,
        string $orstatus,
        string $ltypeKey,
        string $ltypeVal
    ): array {
        $coltype   = $principal = $interest = $intvat = $acctcodes = $debits = $credits = $sunvats = [];

        $lots = CRJLot::where('brcode', $brcode)->where('paytype', '<>', 'reserve')
            ->where('orsource', $orsource)->where('ornumber', $ornumber)->where('headuid', $headuid)->get();

        foreach ($lots as $lot) {
            $coltype[]   = $lot->paytype;
            $principal[] = (float) $lot->principal;
            $interest[]  = (float) $lot->interest;
            $intvat[]    = (float) $lot->vat;
        }

        $sundries = CRJSundries::where('brcode', $brcode)
            ->where('orsource', $orsource)->where('ornumber', $ornumber)->where('headuid', $headuid)->get();

        foreach ($sundries as $sundry) {
            $acctcodes[] = trim($sundry->acctcode);
            $debits[]    = round((float) $sundry->debit,  2);
            $credits[]   = round((float) $sundry->credit, 2);
            $sunvats[]   = round((float) $sundry->vat,    2);
        }

        return [
            'brcode'     => $brcode,
            'orsrc'      => $orsource,
            'ordate'     => $ordate,
            'ornum'      => $ornumber,
            'contnum'    => $contnumber,
            'payee'      => $payee,
            'amount'     => $amount,
            'paytype'    => $coltype,
            'principal'  => $principal,
            'interest'   => $interest,
            'intvat'     => $intvat,
            'acctcode'   => $acctcodes,
            'debit'      => $debits,
            'credit'     => $credits,
            'sunvat'     => $sunvats,
            'orstatus'   => $orstatus,
            $ltypeKey    => $ltypeVal,
        ];
    }

    // Lot-type resolvers
    private function resolveLotTypeCtrl11(string $contnumber, string $brcode, int $headuid, array $lotTypeMap): string
    {
        if ($this->cache->getEpiFlag($brcode, $contnumber)) {
            return 'epi';
        }

        $lotDetail = CRJLotDetail::select('areaid')->where('headuid', $headuid)->first();
        if (!$lotDetail) return '';

        $areaid = strtolower(trim($lotDetail->areaid));
        $ltype  = $lotTypeMap[$areaid] ?? '';

        if ($ltype === '') {
            $epiLot = DB::connection($brcode)->table('dbo.tLots')
                ->where('AreaId', $areaid)->where('LotType', 'epi')->first();
            if ($epiLot) return 'epi';
        }

        return $ltype;
    }

    private function resolveLotType09182018(string $contnumber, string $brcode, string $db1, int $headuid, array $lotTypeMap): string
    {
        $epi = SJHead::where('contno', $contnumber)->where('brcode', $brcode)->where('epi', 1)->first();
        if ($epi) return 'epi';

        $lotDetail = CRJLotDetail::select('areaid')->where('headuid', $headuid)->first();
        if (!$lotDetail) return '';

        $areaid = strtolower(trim($lotDetail->areaid));
        $ltype  = $lotTypeMap[$areaid] ?? '';

        if ($ltype === '') {
            $epiLot = DB::table("{$db1}.dbo.tLots")->where('AreaId', $areaid)->where('LotType', 'epi')->first();
            if ($epiLot) return 'epi';
        }

        return $ltype;
    }

    private function resolveLotTypeExpand(string $contnumber, string $brcode, string $areaid): array
    {
        $isEpi = SJHead::where('brcode', $brcode)->where('contno', $contnumber)->where('epi', 1)->exists();
        if ($isEpi) return ['epi', null];

        // tExpand: SJ-independent EPI crypt classification (parity with resolveContractType /
        // CRJPrintingExpandCtrl) — columbarium contracts not in SJHead resolve to epi here.
        $isExpandEpi = tExpand::where('BrCode', $brcode)->where('BookCode', $brcode)
            ->where('AreaId', strtolower(trim($areaid)))->where('reporttag', 'EPI')->exists();
        if ($isExpandEpi) return ['epi', null];

        $db1     = $brcode !== '018' ? 'IARS_' . $brcode : 'IARS';
        $rsltype = DB::table("{$db1}.dbo.tLots")
            ->select('LotType')->whereIn('LotType', ['entombment', 'crypt'])
            ->where('AreaId', $areaid)->distinct()->first();

        // Normalise to lowercase: tLots stores LotType uppercase ("CRYPT"); downstream
        // buildBookEntriesExpand compares against lowercase crypt-family tokens.
        return [$rsltype ? strtolower(trim($rsltype->LotType)) : 'lot', $rsltype];
    }

    // OR-source row builder (shared local version for Ctrl11/09182018/Expand)
    private function buildOrSourceDataLocal(array $crjEntries, string $source): array
    {
        $rows = [];
        $detailPri = $detailInt = $detailDr = $detailCr = $totalEvat = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) continue;

            $evat = 0.0;
            foreach ($entry['intvat'] as $v) $evat += (float) $v;
            foreach ($entry['sunvat'] as $v) $evat += (float) $v;
            $totalEvat += $evat;

            $contnumPrint = trim($entry['orstatus']) === 'CANCELLED' ? $entry['orstatus'] : $entry['contnum'];

            $paymentLines = [];
            foreach ($entry['paytype'] as $i => $type) {
                $prin = (float) ($entry['principal'][$i] ?? 0);
                $intr = (float) ($entry['interest'][$i]  ?? 0);
                $detailPri += $prin;
                $detailInt += $intr;
                $paymentLines[] = ['type' => strtoupper($type), 'principal' => $this->helpers->formatOrDash($prin), 'interest' => $this->helpers->formatOrDash($intr)];
            }

            $sundryLines = [];
            foreach ($entry['acctcode'] as $i => $code) {
                $dr = (float) ($entry['debit'][$i]  ?? 0);
                $cr = (float) ($entry['credit'][$i] ?? 0);
                $detailDr += $dr;
                $detailCr += $cr;
                $sundryLines[] = ['code' => $code, 'debit' => $this->helpers->formatOrDash($dr), 'credit' => $this->helpers->formatOrDash($cr)];
            }

            $rowCount = max(1, count($paymentLines), count($sundryLines));
            while (count($paymentLines) < $rowCount) $paymentLines[] = null;
            while (count($sundryLines)  < $rowCount) $sundryLines[]  = null;

            $rows[] = [
                'ordate' => $entry['ordate'],
                'ornum' => $entry['ornum'],
                'contractnumber' => $contnumPrint,
                'payee' => $entry['payee'],
                'evat' => $this->helpers->formatOrDash($evat),
                'row_count' => $rowCount,
                'payment_lines' => $paymentLines,
                'sundry_lines' => $sundryLines,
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

    // Book-entries (COA) – three variants
    // Ctrl11: 4-way split (lot / crypt / epi / entombment)
    private function buildBookEntriesCtrl11(array $crjEntries, string $source, array &$coaMap): array
    {
        $sumPrin = $sumCrypt = $sumEpiCrypt = $sumEntomb = 0.0;
        $sumInte = $sumICrypt = $sumIEpiCrypt = $sumIEntomb = $sumVat = $sumDr = $sumCr = 0.0;

        foreach ($coaMap as &$entry) {
            $entry['debit'] = $entry['credit'] = 0.0;
        }
        unset($entry);

        foreach ($crjEntries as $suma) {
            if (trim($suma['orsrc']) !== $source) continue;
            $ltype = trim($suma['ltype']);

            foreach ($suma['principal'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'lot' => $sumPrin += $amt,
                    'crypt' => $sumCrypt += $amt,
                    'epi' => $sumEpiCrypt += $amt,
                    'entombment' => $sumEntomb += $amt,
                    default => 0
                };
                $sumCr += $amt;
            }
            foreach ($suma['interest'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'lot' => $sumInte += $amt,
                    'crypt' => $sumICrypt += $amt,
                    'epi' => $sumIEpiCrypt += $amt,
                    'entombment' => $sumIEntomb += $amt,
                    default => 0
                };
                $sumCr += $amt;
            }
            foreach ($suma['intvat'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'lot' => $sumInte -= $amt,
                    'crypt' => $sumICrypt -= $amt,
                    'epi' => $sumIEpiCrypt -= $amt,
                    'entombment' => $sumIEntomb -= $amt,
                    default => 0
                };
                $sumVat += $amt;
            }
            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = (float) $suma['debit'][$h];
                $cr   = (float) $suma['credit'][$h];
                $vat  = (float) $suma['sunvat'][$h];
                $sumDr += $dr;
                $sumCr += $cr;
                if ($code === '200 500-01') $sumVat += $cr;
                $sumVat += $vat;
                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit'] += $dr;
                    $coaMap[$code]['credit'] += ($cr - $vat);
                }
            }
        }

        // Per accountant: crypt-family (crypt + epi/columbarium + entombment) → 100 200-07 /
        // 400 200-02; only plain lot stays in 100 200-01 / 400 200-01. 100 200-04 retired.
        foreach (
            [
                '100 200-01' => $sumPrin,
                '100 200-07' => $sumCrypt + $sumEpiCrypt + $sumEntomb,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumICrypt + $sumIEpiCrypt + $sumIEntomb,
                '200 500-01' => $sumVat,
            ] as $code => $value
        ) {
            if (isset($coaMap[$code])) $coaMap[$code]['credit'] = $value;
        }

        return $this->renderAccountRows($coaMap, $sumDr, $sumCr);
    }

    // 09182018: 3-way split (crypt / epi / default=lot+entombment)
    private function buildBookEntries09182018(array $crjEntries, string $source, array &$coaMap): array
    {
        $sumPrin = $sumCrypt = $sumEpi = $sumInte = $sumICrypt = $sumIEpi = $sumVat = $sumDr = $sumCr = 0.0;

        foreach ($coaMap as &$entry) {
            $entry['debit'] = $entry['credit'] = 0.0;
        }
        unset($entry);

        foreach ($crjEntries as $suma) {
            if (trim($suma['orsrc']) !== $source) continue;
            $ltype = trim($suma['ltype']);

            foreach ($suma['principal'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt' => $sumCrypt += $amt,
                    'epi' => $sumEpi += $amt,
                    default => $sumPrin += $amt
                };
                $sumCr += $amt;
            }
            foreach ($suma['interest'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt' => $sumICrypt += $amt,
                    'epi' => $sumIEpi += $amt,
                    default => $sumInte += $amt
                };
                $sumCr += $amt;
            }
            foreach ($suma['intvat'] as $v) {
                $amt = (float) $v;
                match ($ltype) {
                    'crypt' => $sumICrypt -= $amt,
                    'epi' => $sumIEpi -= $amt,
                    default => $sumInte -= $amt
                };
                $sumVat += $amt;
            }
            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = (float) $suma['debit'][$h];
                $cr   = (float) $suma['credit'][$h];
                $vat  = (float) $suma['sunvat'][$h];
                $sumDr += $dr;
                $sumCr += $cr;
                if ($code === '200 500-01') $sumVat += $cr;
                $sumVat += $vat;
                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit'] += $dr;
                    $coaMap[$code]['credit'] += ($cr - $vat);
                }
            }
        }

        foreach (
            [
                '100 200-01' => $sumPrin,
                '100 200-04' => $sumCrypt,
                '100 200-07' => $sumEpi,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumICrypt + $sumIEpi,
                '200 500-01' => $sumVat,
            ] as $code => $value
        ) {
            if (isset($coaMap[$code])) $coaMap[$code]['credit'] = $value;
        }

        return $this->renderAccountRows($coaMap, $sumDr, $sumCr);
    }

    // Expand: epi → 100 200-07; others → 100 200-01
    private function buildBookEntriesExpand(array $crjEntries, string $source, array $coaTemplate): array
    {
        $coaMap = $coaTemplate;
        $sumPrin = $sumCrypt = $sumInte = $sumICrypt = $sumVat = $sumDr = $sumCr = 0.0;

        foreach ($crjEntries as $entry) {
            if (trim($entry['orsrc']) !== $source) continue;
            // crypt-family (epi / crypt / entombment) → 100 200-07 / 400 200-02; lot → 100 200-01 / 400 200-01
            $isCrypt = in_array($entry['lottype'], ['epi', 'crypt', 'entombment'], true);

            foreach ($entry['principal'] as $v) {
                $val = (float) $v;
                if ($isCrypt) $sumCrypt += $val;
                else $sumPrin += $val;
                $sumCr += $val;
            }
            foreach ($entry['interest'] as $v) {
                $val = (float) $v;
                if ($isCrypt) $sumICrypt += $val;
                else $sumInte += $val;
                $sumCr += $val;
            }
            foreach ($entry['intvat'] as $v) {
                $val = (float) $v;
                if ($isCrypt) $sumICrypt -= $val;
                else $sumInte -= $val;
                $sumVat += $val;
            }
            foreach ($entry['acctcode'] as $h => $code) {
                $dr  = (float) ($entry['debit'][$h]  ?? 0);
                $cr  = (float) ($entry['credit'][$h] ?? 0);
                $vat = (float) ($entry['sunvat'][$h] ?? 0);
                $sumCr += $cr;
                $sumDr += $dr;
                $sumVat += $vat;
                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit'] += $dr;
                    $coaMap[$code]['credit'] += $cr - $vat;
                }
            }
        }

        foreach (
            [
                '200 500-01' => $sumVat,
                '100 200-01' => $sumPrin,
                '100 200-07' => $sumCrypt,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumICrypt,
            ] as $code => $value
        ) {
            if (isset($coaMap[$code])) $coaMap[$code]['credit'] = $value;
        }

        ksort($coaMap);
        $accountsData = [];
        foreach ($coaMap as $acct) {
            $dr = round((float) $acct['debit'], 2);
            $cr = round((float) $acct['credit'], 2);
            if ($dr === 0.0 && $cr === 0.0) continue;
            $accountsData[] = ['acctcode' => $acct['acctcode'], 'acctname' => $acct['acctname'], 'pdr' => $this->helpers->formatOrDash($dr), 'pcr' => $this->helpers->formatOrDash($cr)];
        }

        if (empty($accountsData)) return [];

        return ['data' => $accountsData, 'summary' => ['debit' => $this->helpers->formatOrDash($sumDr), 'credit' => $this->helpers->formatOrDash($sumCr)]];
    }

    private function renderAccountRows(array $coaMap, float $sumDr, float $sumCr): array
    {
        ksort($coaMap);
        $accountRows = [];
        foreach ($coaMap as $entry) {
            $dr = round((float) $entry['debit'],  2);
            $cr = round((float) $entry['credit'], 2);
            if ($dr == 0 && $cr == 0) continue;
            $accountRows[] = [
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'pdr'      => $dr != 0 ? number_format($dr, 2) : '-',
                'pcr'      => $cr != 0 ? number_format($cr, 2) : '-',
            ];
        }

        if (empty($accountRows)) return [];

        return [
            'data'    => $accountRows,
            'summary' => [
                'debit'  => $sumDr != 0 ? number_format($sumDr, 2) : '-',
                'credit' => $sumCr != 0 ? number_format($sumCr, 2) : '-',
            ],
        ];
    }

    // GPC methods shared between Ctrl11 and 09182018
    private function lotGPC(
        string  $brcode,
        int $repyear,
        string $date1,
        string $date2,
        string $source,
        array   $lotTypeMap,
        array &$jv1arrdetails,
        float   &$totalgprlot,
        float &$totalgprcrypt,
        float &$totaloutput,
        float   &$totalevat_crypt,
        int &$contyear,
        ?string $filterAreaid = null
    ): array {
        $query = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($q) use ($brcode) {
                $q->select('headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct();

        if ($filterAreaid !== null) {
            $query->where('fin_tbl_crjlot_detail.areaid', '<>', $filterAreaid);
        }

        $lotRows        = $query->get();
        $sections       = [];
        $currentSection = null;
        $prevAreaid     = '';
        $header         = 0;

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0.0;

        foreach ($lotRows as $row) {
            if (trim($row->orsource) !== $source) continue;

            $contyear  = (int) $row->contractyear;
            $rowAreaid = strtolower(trim($row->areaid));
            $areaname  = trim($row->areaname);
            $disLtype  = $lotTypeMap[$rowAreaid] ?? 'lot';

            if ($header > 0 && $prevAreaid !== $rowAreaid) {
                $currentSection['subtotal'] = $this->lotSubtotal($col11, $col21, $col31, $col41, $col51, $col61, $col71, $col81, $col91, $col101, $colx1);
                $sections[] = $currentSection;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid     = $rowAreaid;
                $currentSection = ['label' => $areaname, 'rows' => [], 'subtotal' => []];
            }

            [$gpr, $devcost] = $this->helpers->getGprDevcostByAreaId($brcode, $rowAreaid, $contyear, $repyear);

            $cash     = $this->helpers->getCRJLotDetailPrincipal($brcode, $source, $rowAreaid, $contyear, $date1, $date2, 'cash');
            $cashlot  = $this->helpers->computeCashLotCount($brcode, $source, $rowAreaid, $contyear, $date1, $date2);
            [$addlot, $dedlot, $newpcf] = $this->helpers->getCashLotAdjustments($brcode, $source, $rowAreaid, $contyear, $date1, $date2);

            $cashPcf         = $newpcf != 0 ? (float) $newpcf : round($cash * 0.1, 2);
            $cashVat         = $cash - round($cash / 1.12, 2);
            $cashDev         = $devcost * ($cashlot + $addlot - $dedlot);
            $cashNetOfPcfVat = $cash - ($cashPcf + $cashVat);
            $cashGrossProfit = $cashNetOfPcfVat - $cashDev;

            $disc = $this->helpers->computeRebateDiscount($brcode, $source, $rowAreaid, $contyear, $date1, $date2);
            $fp   = $this->helpers->getCRJLotDetailPrincipal($brcode, $source, $rowAreaid, $contyear, $date1, $date2, 'fp');
            $dp   = $this->helpers->getCRJLotDetailPrincipal($brcode, $source, $rowAreaid, $contyear, $date1, $date2, 'dp');
            $inst = $this->helpers->getCRJLotDetailPrincipal($brcode, $source, $rowAreaid, $contyear, $date1, $date2, 'installment');

            $instPcf         = round(($dp + $fp + $inst - $disc) * 0.1, 2);
            $instVat         = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
            $instGrossProfit = round((($dp + $fp + $inst - $disc) - ($instPcf + $instVat)) * $gpr, 2);

            if ($disLtype === 'lot' || $disLtype === 'entombment') {
                $totalgprlot += $cashGrossProfit + $instGrossProfit;
                $totaloutput += $cashVat + $instVat;
            } elseif ($disLtype === 'crypt') {
                $totalgprcrypt   += $cashGrossProfit + $instGrossProfit;
                $totalevat_crypt += $cashVat + $instVat;
            }

            $col1 = round($cash, 2);
            $col2 = round($cashPcf + $cashVat, 2);
            $col3 = round($cashDev, 2);
            $col4 = round($cashGrossProfit, 2);
            $col5 = round($dp, 2);
            $col6 = round($fp, 2);
            $col7 = round($inst, 2);
            $col8 = round($instPcf + $instVat, 2);
            $col9a = round($dp + $fp + $inst, 2);
            $coldisc = round($disc, 4);
            $col9 = round($gpr, 4);
            $col10 = round($instGrossProfit, 2);

            $col11 += $cash;
            $col21 += ($cashPcf + $cashVat);
            $col31 += $cashDev;
            $col41 += $cashGrossProfit;
            $col51 += $dp;
            $col61 += $fp;
            $col71 += $inst;
            $col81 += ($instPcf + $instVat);
            $col101 += $instGrossProfit;
            $col91 += ($dp + $fp + $inst);
            $colx1 += $disc;
            $gcol11 += $cash;
            $gcol21 += ($cashPcf + $cashVat);
            $gcol31 += $cashDev;
            $gcol41 += $cashGrossProfit;
            $gcol51 += $dp;
            $gcol61 += $fp;
            $gcol71 += $inst;
            $gcol81 += ($instPcf + $instVat);
            $gcol101 += $instGrossProfit;
            $gcol91 += ($dp + $fp + $inst);
            $gcolx1 += $disc;

            if ($contyear >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $contyear, $cashGrossProfit + $instGrossProfit, 0.0);
                $currentSection['rows'][] = [
                    'contyear' => $contyear,
                    'col1'     => $col1    != 0 ? number_format($col1,    2) : '-',
                    'col2'     => $col2    != 0 ? number_format($col2,    2) : '-',
                    'col3'     => $col3    != 0 ? number_format($col3,    2) : '-',
                    'col4'     => $col4    != 0 ? number_format($col4,    2) : '-',
                    'col5'     => $col5    != 0 ? number_format($col5,    2) : '-',
                    'col6'     => $col6    != 0 ? number_format($col6,    2) : '-',
                    'col7'     => $col7    != 0 ? number_format($col7,    2) : '-',
                    'col9a'    => $col9a   != 0 ? number_format($col9a,   2) : '-',
                    'coldisc'  => $coldisc != 0 ? number_format($coldisc, 2) : '-',
                    'col8'     => $col8    != 0 ? number_format($col8,    2) : '-',
                    'col9'     => $col9    != 0 ? number_format($col9,    2) : '-',
                    'col10'    => $col10   != 0 ? number_format($col10,   2) : '-',
                ];
            }
            $header++;
        }

        if ($currentSection !== null) {
            $currentSection['subtotal'] = $this->lotSubtotal($col11, $col21, $col31, $col41, $col51, $col61, $col71, $col81, $col91, $col101, $colx1);
            $sections[] = $currentSection;
        }

        return [
            'sections'    => $sections,
            'grand_total' => [
                'gcol11' => $gcol11 > 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : '-',
                'gcol61' => $gcol61 > 0 ? number_format($gcol61, 2) : '-',
                'gcol71' => $gcol71 > 0 ? number_format($gcol71, 2) : '-',
                'gcol91' => $gcol91 > 0 ? number_format($gcol91, 2) : '-',
                'gcolx1' => $gcolx1 > 0 ? number_format($gcolx1, 2) : '-',
                'gcol81' => $gcol81 > 0 ? number_format($gcol81, 2) : '-',
            ],
        ];
    }

    private function lotSubtotal(float $c11, float $c21, float $c31, float $c41, float $c51, float $c61, float $c71, float $c81, float $c91, float $c101, float $cx1): array
    {
        return [
            'col11' => $c11 != 0 ? number_format($c11, 2) : '-',
            'col21' => $c21 != 0 ? number_format($c21, 2) : '-',
            'col31' => $c31 != 0 ? number_format($c31, 2) : '-',
            'col41' => $c41 != 0 ? number_format($c41, 2) : '-',
            'col51' => $c51 != 0 ? number_format($c51, 2) : '-',
            'col61' => $c61 != 0 ? number_format($c61, 2) : '-',
            'col71' => $c71 != 0 ? number_format($c71, 2) : '-',
            'col91' => $c91 != 0 ? number_format($c91, 2) : '-',
            'colx1' => $cx1 != 0 ? number_format($cx1, 2) : '-',
            'col81' => $c81 != 0 ? number_format($c81, 2) : '-',
            'col101' => $c101 != 0 ? number_format($c101, 2) : '-',
        ];
    }

    private function planGPC(
        string $brcode,
        int $repyear,
        int $contyear,
        string $date1,
        string $date2,
        string $source,
        array &$jv1arrdetails,
        float &$totalevat_plan,
        float &$totalgprplan
    ): array {
        $data  = ['rows' => [], 'subtotal' => [], 'grand_total' => []];
        $disyr = (int) date('Y');
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0.0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            [$gpr_triv,] = $this->helpers->getGprDevcostByAreaName($brcode, 'TRIVANTAGE', $yr, $contyear, $repyear);

            [$dr1, $cr1] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'cash');
            [$dr2, $cr2] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'dp');
            [$dr3, $cr3] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'fp');
            [$dr4, $cr4] = $this->getTotalDrCr($brcode, $yr, $source, $date1, $date2, 'installment');

            if ($dr1 == 0 && $cr1 == 0 && $dr2 == 0 && $cr2 == 0 && $dr3 == 0 && $cr3 == 0 && $dr4 == 0 && $cr4 == 0) continue;

            $net1 = $cr1 - $dr1;
            $cashVat = $net1 - round($net1 / 1.12, 2);
            $cashCost = 60.0;
            $cashProfit = $net1 - ($cashVat + $cashCost);
            $col5 = round($cr2 - $dr2, 2);
            $col6 = round($cr3 - $dr3, 2);
            $col7 = round($cr4 - $dr4, 2);
            $col7a1 = ($cr2 - $dr2) + ($cr3 - $dr3) + ($cr4 - $dr4);
            $instVat = $col7a1 - round($col7a1 / 1.12, 2);
            $instProfit = round(($col7a1 - $instVat) * $gpr_triv, 2);

            if ($cashProfit >= 0) $totalgprplan += $cashProfit + $instProfit;
            else $totalgprplan += $instProfit;
            $totalevat_plan += $cashVat + $instVat;

            $col11 += $net1;
            $col21 += $cashVat;
            if ($net1 > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51 += ($cr2 - $dr2);
            $col61 += ($cr3 - $dr3);
            $col71 += ($cr4 - $dr4);
            $col81 += $col7a1;
            $col91 += $instVat;
            $col101 += $instProfit;
            $gcol11 += $net1;
            $gcol21 += $cashVat;
            if ($net1 > 0) {
                $gcol31 += $cashCost;
                $gcol41 += $cashProfit;
            }
            $gcol51 += ($cr2 - $dr2);
            $gcol61 += ($cr3 - $dr3);
            $gcol71 += ($cr4 - $dr4);
            $gcol81 += $col7a1;
            $gcol91 += $instVat;
            $gcol101 += $instProfit;

            if ($yr >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $yr, 0.0, $instProfit);
                $data['rows'][] = [
                    'yr' => $yr,
                    'col1'  => $net1 != 0     ? number_format($net1,   2) : '-',
                    'col2'  => $cashVat != 0  ? number_format($cashVat, 2) : '-',
                    'col3'  => $net1 > 0      ? number_format($cashCost, 2) : '-',
                    'col4'  => $net1 > 0      ? number_format($cashProfit, 2) : '-',
                    'col5'  => $col5 != 0     ? number_format($col5,   2) : '-',
                    'col6'  => $col6 != 0     ? number_format($col6,   2) : '-',
                    'col7'  => $col7 != 0     ? number_format($col7,   2) : '-',
                    'col7a' => $col7a1 != 0   ? number_format(round($col7a1, 2), 2) : '-',
                    'col8'  => $instVat != 0  ? number_format($instVat, 2) : '-',
                    'col9'  => $gpr_triv != 0 ? number_format($gpr_triv, 4) : '-',
                    'col10' => $instProfit != 0 ? number_format($instProfit, 2) : '-',
                ];
            }
        }

        if (!empty($data['rows'])) {
            $data['subtotal'] = $this->planPlusSubtotal($col11, $col21, $col31, $col41, $col51, $col61, $col71, $col81, $col91, $col101);
            $data['grand_total'] = $this->planPlusGrandTotal($gcol11, $gcol21, $gcol31, $gcol41, $gcol51, $gcol61, $gcol71, $gcol81, $gcol91, $gcol101);
        }

        return $data;
    }

    private function plusGPC(
        string $brcode,
        int $repyear,
        int $contyear,
        string $date1,
        string $date2,
        string $source,
        array &$jv1arrdetails,
        float &$totalgprplan,
        float &$totalevat_plan
    ): array {
        $data  = ['rows' => [], 'subtotal' => [], 'grand_total' => []];
        $disyr = (int) date('Y');
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0.0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            [$gpr_plus,] = $this->helpers->getGprDevcostByAreaName($brcode, 'TRIVANTAGE PLUS', $yr, $contyear, $repyear);

            [$dr1, $cr1] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'cash');
            [$dr2, $cr2] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'dp');
            [$dr3, $cr3] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'fp');
            [$dr4, $cr4] = $this->getTrivantagePlusDrCr($brcode, $repyear, $source, $date1, $date2, 'installment');

            if ($dr1 == 0 && $cr1 == 0 && $dr2 == 0 && $cr2 == 0 && $dr3 == 0 && $cr3 == 0 && $dr4 == 0 && $cr4 == 0) continue;

            $net1 = $cr1 - $dr1;
            $cashVat = $net1 - round($net1 / 1.12, 2);
            $cashCost = 60.0;
            $cashProfit = $net1 - ($cashVat + $cashCost);
            $col5 = round($cr2 - $dr2, 2);
            $col6 = round($cr3 - $dr3, 2);
            $col7 = round($cr4 - $dr4, 2);
            $col7a1 = ($cr2 - $dr2) + ($cr3 - $dr3) + ($cr4 - $dr4);
            $instVat = $col7a1 - round($col7a1 / 1.12, 2);
            $instProfit = round(($col7a1 - $instVat) * $gpr_plus, 2);

            if ($cashProfit >= 0) $totalgprplan += $cashProfit + $instProfit;
            else $totalgprplan += $instProfit;
            $totalevat_plan += $cashVat + $instVat;

            $col11 += $net1;
            $col21 += $cashVat;
            if ($net1 > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51 += ($cr2 - $dr2);
            $col61 += ($cr3 - $dr3);
            $col71 += ($cr4 - $dr4);
            $col81 += $col7a1;
            $col91 += $instVat;
            $col101 += $instProfit;
            $gcol11 += $net1;
            $gcol21 += $cashVat;
            if ($net1 > 0) {
                $gcol31 += $cashCost;
                $gcol41 += $cashProfit;
            }
            $gcol51 += ($cr2 - $dr2);
            $gcol61 += ($cr3 - $dr3);
            $gcol71 += ($cr4 - $dr4);
            $gcol81 += $col7a1;
            $gcol91 += $instVat;
            $gcol101 += $instProfit;

            if ($yr >= 1976) {
                $this->upsertJv1ArDetail($jv1arrdetails, $yr, 0.0, $instProfit);
                $data['rows'][] = [
                    'yr' => $yr,
                    'col1'  => $net1 != 0     ? number_format($net1,   2) : '-',
                    'col2'  => $cashVat != 0  ? number_format($cashVat, 2) : '-',
                    'col3'  => $net1 > 0      ? number_format($cashCost, 2) : '-',
                    'col4'  => $net1 > 0      ? number_format($cashProfit, 2) : '-',
                    'col5'  => $col5 != 0     ? number_format($col5,   2) : '-',
                    'col6'  => $col6 != 0     ? number_format($col6,   2) : '-',
                    'col7'  => $col7 != 0     ? number_format($col7,   2) : '-',
                    'col7a' => $col7a1 != 0   ? number_format(round($col7a1, 2), 2) : '-',
                    'col8'  => $instVat != 0  ? number_format($instVat, 2) : '-',
                    'col9'  => $gpr_plus != 0 ? number_format($gpr_plus, 4) : '-',
                    'col10' => $instProfit != 0 ? number_format($instProfit, 2) : '-',
                ];
            }
        }

        if (!empty($data['rows'])) {
            $data['subtotal'] = $this->planPlusSubtotal($col11, $col21, $col31, $col41, $col51, $col61, $col71, $col81, $col91, $col101);
            $data['grand_total'] = $this->planPlusGrandTotal($gcol11, $gcol21, $gcol31, $gcol41, $gcol51, $gcol61, $gcol71, $gcol81, $gcol91, $gcol101);
        }

        return $data;
    }

    private function planPlusSubtotal(float $c11, float $c21, float $c31, float $c41, float $c51, float $c61, float $c71, float $c81, float $c91, float $c101): array
    {
        return [
            'col11' => $c11 != 0  ? number_format($c11, 2) : '-',
            'col21' => $c21 != 0 ? number_format($c21, 2) : '-',
            'col31' => $c31 != 0  ? number_format($c31, 2) : '-',
            'col41' => $c41 != 0 ? number_format($c41, 2) : '-',
            'col51' => $c51 != 0  ? number_format($c51, 2) : '-',
            'col61' => $c61 != 0 ? number_format($c61, 2) : '-',
            'col71' => $c71 != 0  ? number_format($c71, 2) : '-',
            'col81' => $c81 != 0 ? number_format($c81, 2) : '-',
            'col91' => $c91 != 0  ? number_format($c91, 2) : '-',
            'col101' => $c101 != 0 ? number_format($c101, 2) : '-',
        ];
    }

    private function planPlusGrandTotal(float $c11, float $c21, float $c31, float $c41, float $c51, float $c61, float $c71, float $c81, float $c91, float $c101): array
    {
        return [
            'gcol11' => $c11 != 0  ? number_format($c11, 2) : '-',
            'gcol21' => $c21 != 0 ? number_format($c21, 2) : '-',
            'gcol31' => $c31 != 0  ? number_format($c31, 2) : '-',
            'gcol41' => $c41 != 0 ? number_format($c41, 2) : '-',
            'gcol51' => $c51 != 0  ? number_format($c51, 2) : '-',
            'gcol61' => $c61 != 0 ? number_format($c61, 2) : '-',
            'gcol71' => $c71 != 0  ? number_format($c71, 2) : '-',
            'gcol81' => $c81 != 0 ? number_format($c81, 2) : '-',
            'gcol91' => $c91 != 0  ? number_format($c91, 2) : '-',
            'gcol101' => $c101 != 0 ? number_format($c101, 2) : '-',
        ];
    }

    private function discountGPC(
        string $brcode,
        int $repyear,
        int $contyear,
        string $date1,
        string $date2,
        string $source,
        array $lotTypeMap,
        float &$totaldiscount,
        float &$total_vat_disc_crypt,
        float &$total_vat_disc,
        float &$totaldisc_crypt
    ): array {
        $discRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('headuid', function ($q) use ($brcode) {
                $q->select('headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        $sections = [];
        $currentSection = null;
        $prevAreaid = '';
        $hasDiscount = false;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0.0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0.0;

        foreach ($discRows as $row) {
            if (trim($row->orsource) !== $source) continue;

            $rowContyear = (int) $row->contractyear;
            $rowAreaid   = strtolower(trim($row->areaid));
            $areaname    = trim($row->areaname);
            $disLtype    = $lotTypeMap[$rowAreaid] ?? 'lot';

            if ($prevAreaid !== '' && $prevAreaid !== $rowAreaid) {
                if ($currentSection !== null && !empty($currentSection['rows'])) {
                    $currentSection['subtotal'] = $this->discSubtotal($col11, $col21, $col31, $col41, $col51);
                    $sections[] = $currentSection;
                }
                $col11 = $col21 = $col31 = $col41 = $col51 = 0.0;
            }

            if ($prevAreaid !== $rowAreaid) {
                $prevAreaid     = $rowAreaid;
                $currentSection = ['label' => $areaname, 'rows' => [], 'subtotal' => []];
            }

            [$gpr,] = $this->helpers->getGprDevcostByAreaId($brcode, $rowAreaid, $rowContyear, $repyear);
            $discyear = $this->helpers->computeRebateDiscount($brcode, $source, $rowAreaid, $rowContyear, $date1, $date2);

            if ($discyear != 0) {
                $hasDiscount = true;
                $disc_pcf  = round($discyear * 0.1, 2);
                $disc_vat  = $discyear - round($discyear / 1.12, 2);
                $disc_net  = $discyear - ($disc_pcf + $disc_vat);
                $disc_gpr  = round($disc_net * $gpr, 2);
                $disc_netd = $discyear - $disc_gpr - $disc_vat;

                if ($disLtype === 'lot' || $disLtype === 'entombment') {
                    $total_vat_disc += $disc_vat;
                    $totaldiscount += $disc_gpr;
                } elseif ($disLtype === 'crypt') {
                    $total_vat_disc_crypt += $disc_vat;
                    $totaldisc_crypt += $disc_gpr;
                }

                $col11 += $discyear;
                $col21 += ($disc_pcf + $disc_vat);
                $col31 += $disc_net;
                $col41 += $disc_gpr;
                $col51 += $disc_netd;
                $gcol11 += $discyear;
                $gcol21 += ($disc_pcf + $disc_vat);
                $gcol31 += $disc_net;
                $gcol41 += $disc_gpr;
                $gcol51 += $disc_netd;

                $currentSection['rows'][] = [
                    'contyear' => $rowContyear,
                    'col1' => $discyear != 0 ? number_format($discyear, 2) : '-',
                    'col2' => ($disc_pcf + $disc_vat) != 0 ? number_format($disc_pcf + $disc_vat, 2) : '-',
                    'col3' => $disc_net != 0 ? number_format($disc_net, 2) : '-',
                    'col4' => $gpr != 0      ? number_format($gpr, 4) : '-',
                    'col5' => $disc_gpr != 0 ? number_format($disc_gpr, 2) : '-',
                    'col6' => $disc_netd != 0 ? number_format($disc_netd, 2) : '-',
                ];
            }
        }

        if ($currentSection !== null && !empty($currentSection['rows'])) {
            $currentSection['subtotal'] = $this->discSubtotal($col11, $col21, $col31, $col41, $col51);
            $sections[] = $currentSection;
        }

        if (!$hasDiscount) return [];

        return [
            'sections'    => $sections,
            'grand_total' => [
                'gcol11' => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 != 0 ? number_format($gcol51, 2) : '-',
            ],
        ];
    }

    private function discSubtotal(float $c11, float $c21, float $c31, float $c41, float $c51): array
    {
        return [
            'col11' => $c11 != 0 ? number_format($c11, 2) : '-',
            'col21' => $c21 != 0 ? number_format($c21, 2) : '-',
            'col31' => $c31 != 0 ? number_format($c31, 2) : '-',
            'col41' => $c41 != 0 ? number_format($c41, 2) : '-',
            'col51' => $c51 != 0 ? number_format($c51, 2) : '-',
        ];
    }

    private function getTotalDrCr(string $brcode, int $yr, string $source, string $date1, string $date2, string $paytype): array
    {
        $totaldr = $totalcr = 0.0;
        $rows = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($q) use ($brcode) {
                $q->select('headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjsundries.contractyear', $yr)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $source)
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()->get();

        foreach ($rows as $row) {
            $totaldr += (float) $row->debit;
            $totalcr += (float) $row->credit;
        }
        return [$totaldr, $totalcr];
    }

    private function getTrivantagePlusDrCr(string $brcode, int $repyear, string $source, string $date1, string $date2, string $paytype): array
    {
        $totaldr = $totalcr = 0.0;
        $rows = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($q) use ($brcode) {
                $q->select('fin_tbl_crjlot_detail.headuid')->from('fin_tbl_crjlot_detail')
                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($sub) use ($brcode) {
                        $sub->where('fin_tbl_areagpr.bookcode', '<>', $brcode)->orWhere('fin_tbl_areagpr.expansion', 1);
                    })->distinct();
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage gold')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.contractyear', $repyear)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $source)
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->distinct()->get();

        foreach ($rows as $row) {
            $totaldr += round((float) $row->debit, 2);
            $totalcr += round((float) $row->credit, 2);
        }
        return [$totaldr, $totalcr];
    }

    private function upsertJv1ArDetail(array &$jv1arrdetails, int $yr, float $onlot, float $onplan): void
    {
        foreach ($jv1arrdetails as &$entry) {
            if ((int) $entry['contyear'] === $yr) {
                $entry['onlot']  += $onlot;
                $entry['onplan'] += $onplan;
                return;
            }
        }
        $jv1arrdetails[] = ['contyear' => $yr, 'onlot' => $onlot, 'onplan' => $onplan];
    }

    private function buildBreakdown(array $jv1arrdetails): array
    {
        if (empty($jv1arrdetails)) return [];
        sort($jv1arrdetails);
        $txonlot = $txonplan = 0.0;
        $rows = [];
        foreach ($jv1arrdetails as $row) {
            $xonlot = max(0.0, (float) $row['onlot']);
            $xonplan = max(0.0, (float) $row['onplan']);
            $txonlot += $xonlot;
            $txonplan += $xonplan;
            $rows[] = [
                'xcontyear' => $row['contyear'],
                'xonlot'    => $xonlot  != 0 ? number_format($xonlot,  2) : '-',
                'xonplan'   => $xonplan != 0 ? number_format($xonplan, 2) : '-',
            ];
        }
        $rows[] = ['xcontyear' => 'TOTAL', 'xonlot' => $txonlot != 0 ? number_format($txonlot, 2) : '-', 'xonplan' => $txonplan != 0 ? number_format($txonplan, 2) : '-'];
        return $rows;
    }

    private function buildJvInfo11(string $jvno, array $totals): array
    {
        $jvno1 = $jvno . '-01';
        $jvno2 = $jvno . '-03';
        $jvInfo = [$jvno1 => [], $jvno2 => []];

        $gprlot    = $totals['gprlot'];
        $gprcrypt  = $totals['gprcrypt'];
        $gprentomb = $totals['gprentomb'];
        $gprplan   = $totals['gprplan'];
        $output    = $totals['output'];
        $disc      = $totals['discount'];
        $discCrypt = $totals['disc_crypt'];
        $discEntomb = $totals['disc_entomb'];
        $vatDisc   = $totals['vat_disc'];
        $vatDiscCrypt = $totals['vat_disc_crypt'];
        $evatCrypt = $totals['evat_crypt'];
        $evatEntomb = $totals['evat_entomb'];
        $evatPlan  = $totals['evat_plan'];

        if (!($gprlot > 0 || $gprplan > 0 || $gprcrypt > 0 || $gprentomb > 0 || $output > 0 || $disc > 0)) return $jvInfo;

        if ($gprlot > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $gprlot + $gprentomb, 0.0);
        }
        if ($gprcrypt > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $gprcrypt, 0.0);
        }
        if ($gprlot > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-09', 'REALIZED GROSS PROFIT - LOT', 0.0, $gprlot + $gprentomb);
        }
        if ($gprcrypt > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-10', 'REALIZED GROSS PROFIT - CRYPT', 0.0, $gprcrypt);
        }
        if ($gprplan > 0) {
            $jvInfo[$jvno1][] = $this->helpers->jvLine('400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0.0, $gprplan);
        }
        if ($gprlot > 0 || $gprcrypt > 0) {
            $tot = $gprlot + $gprcrypt + $gprentomb + $gprplan;
            $jvInfo[$jvno1][] = $this->helpers->jvLine('', 'TOTAL', $tot, $tot);
        }

        if ($output > 0 || $disc > 0 || $discCrypt > 0 || $evatCrypt > 0) {
            $ugpCrypt  = $discCrypt + $vatDiscCrypt + $evatCrypt;
            $ugpEntomb = $discEntomb + $evatEntomb;
            $ugpLot    = $disc + $vatDisc + $output + $ugpEntomb;
            $ugpPlan   = $evatPlan;
            if ($ugpLot > 0)   $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-01', 'UNREALIZED GROSS PROFIT LOT', $ugpLot, 0.0);
            if ($ugpCrypt > 0) $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-04', 'UNREALIZED GROSS PROFIT CRYPT', $ugpCrypt, 0.0);
            if ($ugpPlan > 0)  $jvInfo[$jvno2][] = $this->helpers->jvLine('200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $ugpPlan, 0.0);
        }

        $disTotalDiscount = $disc + $discCrypt + $discEntomb;
        if ($disTotalDiscount > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('502 210', 'REBATES AND DISCOUNTS', 0.0, $disTotalDiscount + $vatDisc + $vatDiscCrypt);
        }
        $disTotalOutput = $output + $evatCrypt + $evatEntomb + $evatPlan;
        if ($disTotalOutput > 0) {
            $jvInfo[$jvno2][] = $this->helpers->jvLine('200 500-01', 'EVAT - OUTPUT TAX', 0.0, $disTotalOutput);
        }
        if ($output > 0 || $disc > 0 || $discCrypt > 0) {
            $tot = $disTotalDiscount + $vatDisc + $vatDiscCrypt + $disTotalOutput;
            $jvInfo[$jvno2][] = $this->helpers->jvLine('', 'TOTAL', $tot, $tot);
        }

        ksort($jvInfo);
        return $jvInfo;
    }

    // Area GPR query helpers
    private function getAreaGprBookcodeNotBrcode(string $brcode): mixed
    {
        $result = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)->where('areaname', '<>', '')->where('areaid', '<>', '')->where('brcode', $brcode)
            ->orderBy('areaid')->distinct()->get();

        if ($result->isEmpty()) {
            $result = DB::connection('tfin')->table('fin_tbl_areagpr')->select('bookcode', 'areaid', 'areaname')
                ->where('bookcode', '<>', $brcode)->where('areaname', '<>', '')->where('areaid', '<>', '')->where('brcode', $brcode)
                ->orderBy('areaid')->distinct()->get();
        }

        return $result;
    }

    private function getAreaGprExpansion(string $brcode): mixed
    {
        $result = areaGPR::select('areaid', 'areaname', 'bookcode')
            ->where('brcode', $brcode)->where('expansion', 1)->distinct()->get();

        if ($result->isEmpty()) {
            $result = DB::connection('tfin')->table('fin_tbl_areagpr')->select('areaid', 'areaname', 'bookcode')
                ->where('brcode', $brcode)->where('expansion', 1)->distinct()->get();
        }

        return $result;
    }

    private function getAreaGprExpand(string $brcode): mixed
    {
        $result = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)->where('bookcode', $brcode)->get();

        if ($result->isEmpty()) {
            $result = DB::connection('tfin')->table('fin_tbl_areagpr')->select('brcode', 'areaid', 'areaname')
                ->groupBy('brcode', 'areaid', 'areaname')
                ->where('brcode', '<>', $brcode)->where('bookcode', $brcode)->get();
        }

        return $result;
    }

    private function buildChartOfAccountsMapExpand(array $otherBranchCodes, string $date1, string $date2, int $type = 0): array
    {
        $rows = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('TFINANCE.dbo.lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->whereIn('fin_tbl_crjsundries.brcode', $otherBranchCodes)
            ->orderBy('fin_tbl_crjsundries.acctcode')->distinct()->get();

        $map = [];
        foreach ($rows as $row) {
            $code = $row->acctcode;
            $name = is_null($row->acctname) ? '' : trim(str_replace(['/', "'"], ['|', '`'], $row->acctname));
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        $includingCoa = [];
        if ($type == 1) {
            $includingCoa = [
                '100 200-01' => 'CONTRACTS RECEIVABLE LOT',
                '400 200-01' => 'INTEREST INCOME - LOT',
                '200 500-01' => 'EVAT - OUTPUT TAX',
            ];
        } else {
            $includingCoa = [
                '100 200-01' => 'CONTRACTS RECEIVABLE LOT', //
                '400 200-01' => 'INTEREST INCOME - LOT', //
                '200 500-01' => 'EVAT - OUTPUT TAX', //
                '100 200-04' => 'CONTRACTS RECEIVABLE CRYPT',
                '100 200-07' => 'CONTRACTS RECEIVABLE EPI CRYPT',
                '400 200-02' => 'INTEREST INCOME - CRYPT',
            ];
        }

        foreach (
            $includingCoa as $code => $name
        ) {
            $map[$code] = ['acctcode' => $code, 'acctname' => $name, 'debit' => 0.0, 'credit' => 0.0];
        }

        return $map;
    }

    private function loadLotTypeMapDirect(string $db1): array
    {
        $rows = DB::table("{$db1}.dbo.tLots")
            ->selectRaw('RTRIM(AreaId) as AreaId, RTRIM(LotType) as LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])->distinct()->get();

        $map = [];
        foreach ($rows as $row) {
            $map[strtolower(trim($row->AreaId))] = strtolower(trim($row->LotType));
        }

        return $map;
    }

    private function initTotals11(): array
    {
        return [
            'gprlot'         => 0.0,
            'gprcrypt'       => 0.0,
            'gprentomb'      => 0.0,
            'gprplan'        => 0.0,
            'output'         => 0.0,
            'evat_crypt'     => 0.0,
            'evat_entomb'    => 0.0,
            'evat_plan'      => 0.0,
            'discount'       => 0.0,
            'disc_crypt'     => 0.0,
            'disc_entomb'    => 0.0,
            'vat_disc'       => 0.0,
            'vat_disc_crypt' => 0.0,
        ];
    }
}
