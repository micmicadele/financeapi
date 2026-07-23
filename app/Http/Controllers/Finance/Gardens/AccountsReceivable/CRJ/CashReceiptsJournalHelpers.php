<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\StringHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\SJHead;
use App\Models\Finance\tExpand;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Support\Facades\DB;

class CashReceiptsJournalHelpers extends Controller
{
    // Constants
    private const PCF_RATE         = 0.1;
    private const VAT_DIVISOR      = 1.12;
    private const GPC_START_YEAR   = 1990;
    private const MIN_DISPLAY_YEAR = 1976;
    private const REBATE_ACCT_CODE = '502 210';
    private const TRIVANTAGE       = 'TRIVANTAGE';
    private const TRIVANTAGE_PLUS  = 'TRIVANTAGE PLUS';

    // Public methods
    public function createJV(
        string $brcode,
        string $bookcode,
        string $date1,
        string $date2,
        string $jvno,
        float  $debit,
        float  $credit,
        string $remarks
    ): void {
        CRJjvEntry::create([
            'brcode'        => $brcode,
            'bookcode'      => $bookcode,
            'start_period'  => $date1,
            'end_period'    => $date2,
            'jvno'          => $jvno,
            'acctcode'      => '200 500-01',
            'acctname'      => 'EVAT - OUTPUT TAX',
            'debit'         => $debit,
            'credit'        => $credit,
            'expansion'     => 0,
            'remarks'       => $remarks,
        ]);
    }

    public function grossProfitComputationLot(
        string $brcode,
        string $areaid,
        string $start_period,
        string $end_period,
        string $dis_source,
        int    $repyear,
        array  &$lot_data,
        float  &$totalgprlot,
        float  &$totaloutput
    ): void {
        $gpc_lot = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->join('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjlot_detail.brcode', $brcode)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $sections       = [];
        $currentSection = null;
        $prevAreaId     = '';
        $header         = 0;

        // Area-level running totals
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
        // Grand running totals
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0.0;

        foreach ($gpc_lot as $row) {
            $orsrc = trim($row['orsource']);
            if ($orsrc !== $dis_source) {
                continue;
            }

            $rowAreaId = trim($row['areaid']);
            $areaname  = trim($row['areaname']);
            $contyear  = (int) $row['contractyear'];

            // Flush completed section on area boundary
            if ($header > 0 && $prevAreaId !== $rowAreaId) {
                $currentSection['subtotal'] = $this->buildLotAreaSummary(
                    $col11,
                    $col21,
                    $col31,
                    $col41,
                    $col51,
                    $col61,
                    $col71,
                    $col81,
                    $col91,
                    $col101,
                    $colx1
                );
                $sections[] = $currentSection;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0.0;
            }

            if ($prevAreaId !== $rowAreaId) {
                $prevAreaId     = $rowAreaId;
                $currentSection = ['label' => $areaname, 'rows' => [], 'subtotal' => []];
            }

            [$gpr, $devcost] = $this->getGprDevcostByAreaId($brcode, $rowAreaId, $contyear, $repyear);

            $cash    = $this->getCRJLotDetailPrincipal($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period, 'cash');
            $cashlot = $this->computeCashLotCount($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period);
            [$addlot, $dedlot, $newpcf] = $this->getCashLotAdjustments($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period);

            $cashPcf    = $newpcf !== 0 ? (float) $newpcf : round($cash * self::PCF_RATE, 2);
            $cashVat    = $cash - round($cash / self::VAT_DIVISOR, 2);
            $cashDev    = $devcost * ($cashlot + $addlot - $dedlot);
            $cashProfit = $cash - ($cashPcf + $cashVat) - $cashDev;

            $disc = $this->computeRebateDiscount($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period);
            $fp   = $this->getCRJLotDetailPrincipal($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period, 'fp');
            $dp   = $this->getCRJLotDetailPrincipal($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period, 'dp');
            $inst = $this->getCRJLotDetailPrincipal($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period, 'installment');

            $instBase   = $dp + $fp + $inst - $disc;
            $instPcf    = round($instBase * self::PCF_RATE, 2);
            $instVat    = $instBase - round($instBase / self::VAT_DIVISOR, 2);
            $instProfit = round(($instBase - ($instPcf + $instVat)) * $gpr, 2);

            $col11  += $cash;
            $col21  += $cashPcf + $cashVat;
            $col31  += $cashDev;
            $col41  += $cashProfit;
            $col51  += $dp;
            $col61  += $fp;
            $col71  += $inst;
            $col81  += $instPcf + $instVat;
            $col91  += $dp + $fp + $inst;
            $col101 += $instProfit;
            $colx1  += $disc;

            $gcol11 += $cash;
            $gcol21 += $cashPcf + $cashVat;
            $gcol31 += $cashDev;
            $gcol41 += $cashProfit;
            $gcol51 += $dp;
            $gcol61 += $fp;
            $gcol71 += $inst;
            $gcol81 += $instPcf + $instVat;
            $gcol91  += $dp + $fp + $inst;
            $gcol101 += $instProfit;
            $gcolx1  += $disc;

            $totalgprlot += $cashProfit + $instProfit;
            $totaloutput += $cashVat + $instVat;

            if ($contyear >= self::MIN_DISPLAY_YEAR) {
                $currentSection['rows'][] = [
                    'contyear' => $contyear,
                    'col1'     => $this->formatOrDash($cash),
                    'col2'     => $this->formatOrDash($cashPcf + $cashVat),
                    'col3'     => $this->formatOrDash($cashDev),
                    'col4'     => $this->formatOrDash($cashProfit),
                    'col5'     => $this->formatOrDash($dp),
                    'col6'     => $this->formatOrDash($fp),
                    'col7'     => $this->formatOrDash($inst),
                    'col9a'    => $this->formatOrDash($dp + $fp + $inst),
                    'coldisc'  => $this->formatOrDash($disc),
                    'col8'     => $this->formatOrDash($instPcf + $instVat),
                    'col9'     => $gpr != 0 ? number_format($gpr, 4) : '-',
                    'col10'    => $this->formatOrDash($instProfit),
                ];
            }

            $header++;
        }

        // Flush the last (or only) section — replaces the buggy $header < count($gpc_lot) condition
        if ($currentSection !== null) {
            $currentSection['subtotal'] = $this->buildLotAreaSummary(
                $col11,
                $col21,
                $col31,
                $col41,
                $col51,
                $col61,
                $col71,
                $col81,
                $col91,
                $col101,
                $colx1
            );
            $sections[] = $currentSection;
        }

        if (!empty($sections)) {
            $lot_data = [
                'sections'    => $sections,
                'grand_total' => [
                    'gcol11' => $this->formatOrDash($gcol11),
                    'gcol21' => $this->formatOrDash($gcol21),
                    'gcol31' => $this->formatOrDash($gcol31),
                    'gcol41' => $this->formatOrDash($gcol41),
                    'gcol51' => $this->formatOrDash($gcol51),
                    'gcol61' => $this->formatOrDash($gcol61),
                    'gcol71' => $this->formatOrDash($gcol71),
                    'gcol91'  => $this->formatOrDash($gcol91),
                    'gcol101' => $this->formatOrDash($gcol101),
                    'gcolx1'  => $this->formatOrDash($gcolx1),
                    'gcol81'  => $this->formatOrDash($gcol81),
                ],
            ];
        }
    }

    public function grossProfitComputationPlan(
        string $brcode,
        int    $repyear,
        int    $contyear,
        string $start_period,
        string $end_period,
        string $areaid,
        string $dis_source,
        array  &$plan_data,
        float  &$totaloutput,
        float  &$totalgprplan,
        float  &$total_vat_plan
    ): void {
        $rows        = [];
        $currentYear = (int) date('Y');

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;

        for ($yr = self::GPC_START_YEAR; $yr <= $currentYear; $yr++) {
            [$gprTriv] = $this->getGprDevcostByAreaName($brcode, self::TRIVANTAGE, $yr, $contyear, $repyear);

            $queryDetails = $this->buildSundriesDetails($brcode, $areaid, $dis_source, $yr, $start_period, $end_period);

            $cashData  = $this->getSundries('cash', null, $queryDetails);
            $dpData    = $this->getSundries('dp', null, $queryDetails);
            $fpData    = $this->getSundries('fp', null, $queryDetails);
            $instData  = $this->getSundries('installment', null, $queryDetails);

            $hasActivity = $cashData['totaldr'] || $cashData['totalcr']
                || $dpData['totaldr'] || $dpData['totalcr']
                || $fpData['totaldr'] || $fpData['totalcr']
                || $instData['totaldr'] || $instData['totalcr'];

            if (!$hasActivity) {
                continue;
            }

            $cashNet          = $cashData['totalcr'] - $cashData['totaldr'];
            $dpNet            = $dpData['totalcr'] - $dpData['totaldr'];
            $fpNet            = $fpData['totalcr'] - $fpData['totaldr'];
            $instNet          = $instData['totalcr'] - $instData['totaldr'];
            $installmentTotal = $dpNet + $fpNet + $instNet;

            $cashVat    = $cashNet - round($cashNet / self::VAT_DIVISOR, 2);
            $cashCost   = 60.0;
            $cashProfit = $cashNet - ($cashVat + $cashCost);
            $total_vat_plan += $cashVat;

            $instVat    = $installmentTotal - round($installmentTotal / self::VAT_DIVISOR, 2);
            $instProfit = round(($installmentTotal - $instVat) * $gprTriv, 2);

            $col11 += $cashNet;
            $col21 += $cashVat;
            if ($cashNet > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51  += $dpNet;
            $col61  += $fpNet;
            $col71  += $instNet;
            $col81  += $installmentTotal;
            $col91  += $instVat;
            $col101 += $instProfit;

            $total_vat_plan += $instVat;
            $totalgprplan   += ($cashProfit >= 0 ? $cashProfit : 0) + $instProfit;
            $totaloutput    += $cashVat + $instVat;

            if ($yr >= self::MIN_DISPLAY_YEAR) {
                $rows[] = [
                    'yr'    => $yr,
                    'col1'  => $this->formatOrDash($cashNet),
                    'col2'  => $this->formatOrDash($cashVat),
                    'col3'  => $cashNet > 0 ? $this->formatOrDash($cashCost) : '-',
                    'col4'  => $cashNet > 0 ? $this->formatOrDash($cashProfit) : '-',
                    'col5'  => $this->formatOrDash($dpNet),
                    'col6'  => $this->formatOrDash($fpNet),
                    'col7'  => $this->formatOrDash($instNet),
                    'col7a' => $this->formatOrDash($installmentTotal),
                    'col8'  => $this->formatOrDash($instVat),
                    'col9'  => $gprTriv != 0 ? number_format($gprTriv, 4) : '-',
                    'col10' => $this->formatOrDash($instProfit),
                ];
            }
        }

        if (empty($rows)) {
            return;
        }

        $subtotal = [
            'col11'  => $this->formatOrDash($col11),
            'col21'  => $this->formatOrDash($col21),
            'col31'  => $this->formatOrDash($col31),
            'col41'  => $this->formatOrDash($col41),
            'col51'  => $this->formatOrDash($col51),
            'col61'  => $this->formatOrDash($col61),
            'col71'  => $this->formatOrDash($col71),
            'col81'  => $this->formatOrDash($col81),
            'col91'  => $this->formatOrDash($col91),
            'col101' => $this->formatOrDash($col101),
        ];

        $plan_data = [
            'rows'        => $rows,
            'subtotal'    => $subtotal,
            'grand_total' => [
                'gcol11'  => $subtotal['col11'],
                'gcol21'  => $subtotal['col21'],
                'gcol31'  => $subtotal['col31'],
                'gcol41'  => $subtotal['col41'],
                'gcol51'  => $subtotal['col51'],
                'gcol61'  => $subtotal['col61'],
                'gcol71'  => $subtotal['col71'],
                'gcol81'  => $subtotal['col81'],
                'gcol91'  => $subtotal['col91'],
                'gcol101' => $subtotal['col101'],
            ],
        ];
    }

    public function groosProfitComputationPlus(
        string $brcode,
        string $areaid,
        int    $repyear,
        int    $contyear,
        string $dis_source,
        string $start_period,
        string $end_period,
        array  &$plus_data,
        array  $plan_data,
        float  &$vatPlan
    ): void {
        $rows        = [];
        $currentYear = (int) date('Y');

        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0.0;

        for ($yr = self::GPC_START_YEAR; $yr <= $currentYear; $yr++) {
            [$gprPlus] = $this->getGprDevcostByAreaName($brcode, self::TRIVANTAGE_PLUS, $yr, $contyear, $repyear);

            $queryDetails = $this->buildSundriesDetails($brcode, $areaid, $dis_source, $yr, $start_period, $end_period);

            $cashData  = $this->getSundries('cash', 1, $queryDetails);
            $dpData    = $this->getSundries('dp', 1, $queryDetails);
            $fpData    = $this->getSundries('fp', 1, $queryDetails);
            $instData  = $this->getSundries('installment', 1, $queryDetails);

            $hasActivity = $cashData['totaldr'] || $cashData['totalcr']
                || $dpData['totaldr'] || $dpData['totalcr']
                || $fpData['totaldr'] || $fpData['totalcr']
                || $instData['totaldr'] || $instData['totalcr'];

            if (!$hasActivity) {
                continue;
            }

            $cashNet          = $cashData['totalcr'] - $cashData['totaldr'];
            $dpNet            = $dpData['totalcr'] - $dpData['totaldr'];
            $fpNet            = $fpData['totalcr'] - $fpData['totaldr'];
            $instNet          = $instData['totalcr'] - $instData['totaldr'];
            $installmentTotal = $dpNet + $fpNet + $instNet;

            $cashVat    = $cashNet - round($cashNet / self::VAT_DIVISOR, 2);
            $cashCost   = 60.0;
            $cashProfit = $cashNet - ($cashVat + $cashCost);

            $instVat    = $installmentTotal - round($installmentTotal / self::VAT_DIVISOR, 2);
            $instProfit = round(($installmentTotal - $instVat) * $gprPlus, 2);

            $vatPlan += $cashVat + $instVat;

            $col11 += $cashNet;
            $col21 += $cashVat;
            if ($cashNet > 0) {
                $col31 += $cashCost;
                $col41 += $cashProfit;
            }
            $col51  += $dpNet;
            $col61  += $fpNet;
            $col71  += $instNet;
            $col81  += $installmentTotal;
            $col91  += $instVat;
            $col101 += $instProfit;

            if ($yr >= self::MIN_DISPLAY_YEAR) {
                $rows[] = [
                    'yr'    => $yr,
                    'col1'  => $this->formatOrDash($cashNet),
                    'col2'  => $this->formatOrDash($cashVat),
                    'col3'  => $cashNet > 0 ? $this->formatOrDash($cashCost) : '-',
                    'col4'  => $cashNet > 0 ? $this->formatOrDash($cashProfit) : '-',
                    'col5'  => $this->formatOrDash($dpNet),
                    'col6'  => $this->formatOrDash($fpNet),
                    'col7'  => $this->formatOrDash($instNet),
                    'col7a' => $this->formatOrDash($installmentTotal),
                    'col8'  => $this->formatOrDash($instVat),
                    'col9'  => $gprPlus != 0 ? number_format($gprPlus, 4) : '-',
                    'col10' => $this->formatOrDash($instProfit),
                ];
            }
        }

        if (empty($rows)) {
            return;
        }

        $subtotal = [
            'col11'  => $this->formatOrDash($col11),
            'col21'  => $this->formatOrDash($col21),
            'col31'  => $this->formatOrDash($col31),
            'col41'  => $this->formatOrDash($col41),
            'col51'  => $this->formatOrDash($col51),
            'col61'  => $this->formatOrDash($col61),
            'col71'  => $this->formatOrDash($col71),
            'col81'  => $this->formatOrDash($col81),
            'col91'  => $this->formatOrDash($col91),
            'col101' => $this->formatOrDash($col101),
        ];

        $plus_data = [
            'rows'        => $rows,
            'subtotal'    => $subtotal,
            'grand_total' => [
                'gcol11'  => $subtotal['col11'],
                'gcol21'  => $subtotal['col21'],
                'gcol31'  => $subtotal['col31'],
                'gcol41'  => $subtotal['col41'],
                'gcol51'  => $subtotal['col51'],
                'gcol61'  => $subtotal['col61'],
                'gcol71'  => $subtotal['col71'],
                'gcol81'  => $subtotal['col81'],
                'gcol91'  => $subtotal['col91'],
                'gcol101' => $subtotal['col101'],
            ],
        ];
    }

    public function getDiscount(
        string  $brcode,
        string  $areaid,
        string  $start_period,
        string  $end_period,
        int     $repyear,
        int     $contyear,
        float   &$total_vat_disc,
        float   &$totaldiscount,
        ?string $dis_source,
        \Closure $areagprCondition,
        array   &$discount_data
    ): void {
        // The areagpr scope differs per report (Original: bookcode<>brcode; print2: expansion=1;
        // Expansion: bookcode=<owner branch>). Each caller supplies its own condition so this
        // shared helper matches the legacy discount SQL for that specific report.
        $dbRows = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($brcode, $areagprCondition) {
                $query->select('areaid')
                    ->from('TFINANCE.dbo.fin_tbl_areagpr as fin_tbl_areagpr')
                    ->where('brcode', $brcode);
                $areagprCondition($query);
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjhead.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        // Section map keyed by expansion areaid — handles multiple orsources correctly
        $sectionMap = [];
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0.0;
        $hasDiscount = false;

        foreach ($dbRows as $row) {
            $orsrc = trim($row['orsource']);
            if ($dis_source !== null && $orsrc !== $dis_source) {
                continue;
            }

            $rowAreaId   = trim($row['areaid']);
            $areaname    = trim($row['areaname']);
            $contyear    = (int) $row['contractyear'];

            if (!isset($sectionMap[$rowAreaId])) {
                $sectionMap[$rowAreaId] = [
                    'label'  => $rowAreaId . ' - ' . $areaname,
                    'rows'   => [],
                    '_col11' => 0.0,
                    '_col21' => 0.0,
                    '_col31' => 0.0,
                    '_col41' => 0.0,
                    '_col51' => 0.0,
                ];
            }

            [$gpr] = $this->getGprDevcostByAreaId($brcode, $rowAreaId, $contyear, $repyear);

            $discountAmount = $this->computeRebateDiscount($brcode, $orsrc, $rowAreaId, $contyear, $start_period, $end_period);

            if ($discountAmount == 0) {
                continue;
            }

            $hasDiscount = true;

            $discPcf     = round($discountAmount * self::PCF_RATE, 2);
            $discVat     = $discountAmount - round($discountAmount / self::VAT_DIVISOR, 2);
            $discNet     = $discountAmount - ($discPcf + $discVat);
            $discGpr     = round($discNet * $gpr, 2);
            $discNetDisc = $discountAmount - $discGpr - $discVat;

            $total_vat_disc += $discVat;
            $totaldiscount  += $discGpr;

            $sectionMap[$rowAreaId]['_col11'] += $discountAmount;
            $sectionMap[$rowAreaId]['_col21'] += $discPcf + $discVat;
            $sectionMap[$rowAreaId]['_col31'] += $discNet;
            $sectionMap[$rowAreaId]['_col41'] += $discGpr;
            $sectionMap[$rowAreaId]['_col51'] += $discNetDisc;

            $gcol11 += $discountAmount;
            $gcol21 += ($discPcf + $discVat);
            $gcol31 += $discNet;
            $gcol41 += $discGpr;
            $gcol51 += $discNetDisc;

            $sectionMap[$rowAreaId]['rows'][] = [
                'contyear' => $contyear,
                'col1'     => $this->formatOrDash($discountAmount),
                'col2'     => $this->formatOrDash($discPcf + $discVat),
                'col3'     => $this->formatOrDash($discNet),
                'col4'     => $gpr != 0 ? number_format($gpr, 4) : '-',
                'col5'     => $this->formatOrDash($discGpr),
                'col6'     => $this->formatOrDash($discNetDisc),
            ];
        }

        if (!$hasDiscount) {
            return;
        }

        $sections = [];
        foreach ($sectionMap as $sec) {
            if (!empty($sec['rows'])) {
                $sections[] = [
                    'label'    => $sec['label'],
                    'rows'     => $sec['rows'],
                    'subtotal' => [
                        'col11' => $this->formatOrDash($sec['_col11']),
                        'col21' => $this->formatOrDash($sec['_col21']),
                        'col31' => $this->formatOrDash($sec['_col31']),
                        'col41' => $this->formatOrDash($sec['_col41']),
                        'col51' => $this->formatOrDash($sec['_col51']),
                    ],
                ];
            }
        }

        $discount_data = [
            'sections'    => $sections,
            'grand_total' => [
                'gcol11' => $this->formatOrDash($gcol11),
                'gcol21' => $this->formatOrDash($gcol21),
                'gcol31' => $this->formatOrDash($gcol31),
                'gcol41' => $this->formatOrDash($gcol41),
                'gcol51' => $this->formatOrDash($gcol51),
            ],
        ];
    }

    public function getBranch(string $brcode): array
    {
        $branch = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();

        return [
            'branch_name'    => $branch ? trim($branch->brloc) : '',
            'branch_address' => $branch ? trim($branch->braddress) : '',
        ];
    }

    public function getSundries(string $paytype, mixed $type, array $details): array
    {
        $query = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjsundries.orsource', $details['dis_source'])
            ->where('fin_tbl_crjlot_detail.areaid', $details['areaid'])
            ->where('fin_tbl_crjsundries.contractyear', $details['yr'])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02');

        if ($type) {
            $query->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                ->whereNotNull('fin_tbl_crjsundries.remarks')
                ->where('fin_tbl_crjsundries.remarks', '<>', '');
        } else {
            $query->where('fin_tbl_crjsundries.remarks', 'trivantage');
        }

        $results = $query->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->whereBetween('fin_tbl_crjhead.ordate', [$details['start_period'], $details['end_period']])
            ->where('fin_tbl_crjsundries.brcode', $details['brcode'])
            ->distinct()
            ->get();

        $totaldr = $totalcr = 0.0;
        foreach ($results as $row) {
            $totaldr += round((float) $row['debit'], 2);
            $totalcr += round((float) $row['credit'], 2);
        }

        return ['totaldr' => $totaldr, 'totalcr' => $totalcr];
    }

    public function getCRJLotDetailPrincipal(
        string $brcode,
        string $orsrc,
        string $areaid,
        int    $contyear,
        string $start_period,
        string $end_period,
        string $paytype
    ): float {
        $total = CRJLotDetail::selectRaw('SUM(principal) as total')
            ->whereIn('headuid', $this->buildCrjHeadSubquery($brcode, $orsrc, $start_period, $end_period))
            ->where('contractyear', $contyear)
            ->where('paytype', $paytype)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->value('total');

        return empty($total) ? 0.0 : round((float) $total, 2);
    }

    public function getCRJLotDetailInterest(
        string $brcode,
        string $orsrc,
        string $areaid,
        int    $contyear,
        string $start_period,
        string $end_period,
        string $paytype
    ): float {
        $total = CRJLotDetail::selectRaw('SUM(interest) as total')
            ->whereIn('headuid', $this->buildCrjHeadSubquery($brcode, $orsrc, $start_period, $end_period))
            ->where('contractyear', $contyear)
            ->where('paytype', $paytype)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->value('total');

        return empty($total) ? 0.0 : round((float) $total, 2);
    }

    // GPR / devcost lookups

    // Look up GPR and development cost for a given area by areaid.
    // When repyear >= 2017 and contyear == repyear, the previous year's rates are used.
    /**
     * @return array{0: float, 1: float}  [gpr, devcost]
     */
    public function getGprDevcostByAreaId(string $brcode, string $areaid, int $contyear, int $repyear): array
    {
        // Legacy parity: defaults are 0.5 / 3000 when no areagpr row exists.
        $gpr     = 0.5;
        $devcost = 3000.0;

        $row = areaGPR::select('gpr', 'devcost')
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->where('nyear', $contyear)
            ->first();

        if ($row) {
            $gpr     = round((float) $row->gpr, 4);
            $devcost = round((float) $row->devcost, 2);
        }

        // For 2017+ reporting, the current contract year is overridden by the
        // prior year's rate — but only when that prior-year row actually exists.
        if ($repyear >= 2017 && $contyear === $repyear) {
            $prev = areaGPR::select('gpr', 'devcost')
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->where('nyear', $contyear - 1)
                ->first();

            if ($prev) {
                $gpr     = round((float) $prev->gpr, 4);
                $devcost = round((float) $prev->devcost, 2);
            }
        }

        return [$gpr, $devcost];
    }

    /**
     * Look up GPR and development cost for a given area by areaname and year.
     * When repyear >= 2017 and contyear == repyear, yr-1 is used as the lookup year.
     *
     * @return array{0: float, 1: float}  [gpr, devcost]
     */
    public function getGprDevcostByAreaName(string $brcode, string $areaname, int $yr, int $contyear, int $repyear): array
    {
        // Legacy parity: defaults are 0.5 / 3000 when no areagpr row exists.
        $gpr     = 0.5;
        $devcost = 3000.0;

        $row = areaGPR::select('gpr', 'devcost')
            ->where('brcode', $brcode)
            ->whereRaw('UPPER(areaname) = ?', [strtoupper($areaname)])
            ->where('nyear', $yr)
            ->first();

        if ($row) {
            $gpr     = round((float) $row->gpr, 4);
            $devcost = round((float) $row->devcost, 2);
        }

        // For 2017+ reporting, override with the prior year's rate when contyear
        // equals repyear — but only when that prior-year row actually exists.
        if ($repyear >= 2017 && $contyear === $repyear) {
            $prev = areaGPR::select('gpr', 'devcost')
                ->where('brcode', $brcode)
                ->whereRaw('UPPER(areaname) = ?', [strtoupper($areaname)])
                ->where('nyear', $yr - 1)
                ->first();

            if ($prev) {
                $gpr     = round((float) $prev->gpr, 4);
                $devcost = round((float) $prev->devcost, 2);
            }
        }

        return [$gpr, $devcost];
    }

    // Format a numeric value with number_format or return '-' when zero.
    public function formatOrDash(float $value, int $decimals = 2): string
    {
        return $value != 0 ? number_format($value, $decimals) : '-';
    }

    // Parse a formatted amount string ("1,234.56" or "-") back to float.
    public function parseFormattedAmount(string $value): float
    {
        if ($value === '-') {
            return 0.0;
        }
        return round((float) str_replace(',', '', $value), 2);
    }

    // Builds the OR-source detail rows and running-total summary for one source pass.
    // Output uses payment_lines + sundry_lines (zipped, pre-formatted) instead of
    // parallel raw-float arrays. row_count carries the rowspan value for the template.
    // Used by CRJPrinting1, CRJPrinting2, CRJPrinting11.
    public function buildOrSourceData(array $crjEntries, string $source): array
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
                    'principal' => $this->formatOrDash($prin),
                    'interest'  => $this->formatOrDash($intr),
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
                    'debit'  => $this->formatOrDash($dr),
                    'credit' => $this->formatOrDash($cr),
                ];
            }

            // Ensure at least 1 row (handles CANCELLED ORs with no lots or sundries)
            $rowCount = max(1, count($paymentLines), count($sundryLines));

            // Pad to rowCount so the template can iterate a single index range
            while (count($paymentLines) < $rowCount) $paymentLines[] = null;
            while (count($sundryLines)  < $rowCount) $sundryLines[]  = null;

            $rows[] = [
                'ordate'         => $entry['ordate'],
                'ornum'          => $entry['ornum'],
                'contractnumber' => $contnumPrint,
                'payee'          => $entry['payee'],
                'evat'           => $this->formatOrDash($evat),
                'row_count'      => $rowCount,
                'payment_lines'  => $paymentLines,
                'sundry_lines'   => $sundryLines,
            ];
        }

        return [
            'data'    => $rows,
            'summary' => [
                'principal' => $this->formatOrDash($detailPri),
                'interest'  => $this->formatOrDash($detailInt),
                'debit'     => $this->formatOrDash($detailDr),
                'credit'    => $this->formatOrDash($detailCr),
                'evat'      => $this->formatOrDash($totalEvat),
            ],
        ];
    }

    // Builds the book-entry (COA) block for one source pass.
    // 2-way principal split: lot (cntype='') → 100 200-01/400 200-01 vs crypt-family
    // (cntype='epi', covering epi/crypt/entombment) → 100 200-07/400 200-02. resolveContractType
    // collapses every crypt-family type to 'epi' so this stays a 2-way split.
    // Resets coaMap balances before accumulating — caller must pass a fresh copy per source.
    // Used by CRJPrinting1 and CRJPrinting2 (CRJPrinting11 has a 4-way split and stays local).
    public function buildBookEntries(array $crjEntries, string $source, array &$coaMap): array
    {
        $sumPrin      = 0.0;
        $sumCrypt     = 0.0;
        $sumInte      = 0.0;
        $sumInteCrypt = 0.0;
        $sumVat       = 0.0;
        $sumDr        = 0.0;
        $sumCr        = 0.0;

        foreach ($coaMap as &$entry) {
            $entry['debit']  = 0.0;
            $entry['credit'] = 0.0;
        }
        unset($entry);

        foreach ($crjEntries as $suma) {
            if (trim($suma['orsrc']) !== $source) {
                continue;
            }

            $cntype = $suma['cntype'];

            foreach ($suma['principal'] as $v) {
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumCrypt += $amt) : ($sumPrin += $amt);
                $sumCr += $amt;
            }
            foreach ($suma['interest'] as $v) {
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumInteCrypt += $amt) : ($sumInte += $amt);
                $sumCr += $amt;
            }
            foreach ($suma['intvat'] as $v) {
                $amt = (float) $v;
                $cntype === 'epi' ? ($sumInteCrypt -= $amt) : ($sumInte -= $amt);
                $sumVat += $amt;
            }

            foreach (array_keys($suma['acctcode']) as $h) {
                $code = trim($suma['acctcode'][$h]);
                $dr   = (float) $suma['debit'][$h];
                $cr   = (float) $suma['credit'][$h];
                $vat  = (float) $suma['sunvat'][$h];

                $sumDr  += $dr;
                $sumCr  += $cr;
                $sumVat += $vat;

                if (isset($coaMap[$code])) {
                    $coaMap[$code]['debit']  += $dr;
                    $coaMap[$code]['credit'] += ($cr - $vat);
                }
            }
        }

        foreach (
            [
                '100 200-01' => $sumPrin,
                '100 200-07' => $sumCrypt,
                '400 200-01' => $sumInte,
                '400 200-02' => $sumInteCrypt,
                '200 500-01' => $sumVat,
            ] as $code => $value
        ) {
            if (isset($coaMap[$code])) {
                $coaMap[$code]['credit'] = $value;
            }
        }

        ksort($coaMap);

        $accountRows = [];
        foreach ($coaMap as $entry) {
            $dr = round((float) $entry['debit'],  2);
            $cr = round((float) $entry['credit'], 2);

            if ($dr == 0 && $cr == 0) {
                continue;
            }

            $accountRows[] = [
                'acctcode' => $entry['acctcode'],
                'acctname' => $entry['acctname'],
                'pdr'      => $this->formatOrDash($dr),
                'pcr'      => $this->formatOrDash($cr),
            ];
        }

        if (empty($accountRows)) {
            return [];
        }

        return [
            'data'    => $accountRows,
            'summary' => [
                'debit'  => $this->formatOrDash($sumDr),
                'credit' => $this->formatOrDash($sumCr),
            ],
        ];
    }

    public function jvLine(string $acctcode, string $acctname, float $debit, float $credit): array
    {
        return [
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'debit'    => $this->formatOrDash($debit),
            'credit'   => $this->formatOrDash($credit),
        ];
    }

    // Resolves whether a contract number maps to an EPI lot/crypt.
    // Guard on brcode !== '018' prevents hitting a non-existent IARS_018 cross-DB connection.
    public function resolveContractType(string $contnumber, string $brcode, int $headuid): string
    {
        $epi = SJHead::select('epi')
            ->where('contno', $contnumber)
            ->where('brcode', $brcode)
            ->where('epi', 1)
            ->first();

        if ($epi) {
            return 'epi';
        }

        // 2. Get areaid from CRJLotDetail
        $lotDetail = CRJLotDetail::select('areaid')
            ->where('headuid', $headuid)
            ->first();

        if (!$lotDetail) {
            return '';
        }

        $areaid = strtolower(trim($lotDetail->areaid));

        // 3. tExpand check: SJ-independent EPI crypt classification
        $expandMap = tExpand::where('BrCode', $brcode)
            ->where('BookCode', $brcode)
            ->where('AreaId', $areaid)
            ->where('reporttag', 'EPI')
            ->first();

        if ($expandMap) {
            return 'epi';
        }

        if ($brcode !== '018') {
            $db1 = 'IARS_' . $brcode;
            $lot = DB::table("{$db1}.dbo.tLots")
                ->where('ContractNumber', $contnumber)
                ->where('BrCode', $brcode)
                ->where('epiTag', 1)
                ->select('epiTag')
                ->first();

            if ($lot) {
                return 'epi';
            }

            // crypt / entombment lots (non-EPI-flagged) are also crypt-family: their receivable
            // posts to 100 200-07 (EPI CRYPT) and interest to 400 200-02, not the LOT codes.
            // Returned as 'epi' because buildBookEntries collapses all crypt-family to those codes.
            $cryptLot = DB::table("{$db1}.dbo.tLots")
                ->where('AreaId', $areaid)
                ->whereRaw("LOWER(RTRIM(LotType)) IN ('crypt', 'entombment')")
                ->select('LotType')
                ->first();

            if ($cryptLot) {
                return 'epi';
            }
        }

        return '';
    }

    // Builds the acctcode→entry map used by buildBookEntries and buildCrjEntry.
    // JOIN version: single query against lbCoA for names + Ñ/slash/apostrophe normalisation.
    // $excludeCodes: acctcodes to omit from the DB fetch — the fixed-accounts block below
    //   always inserts canonical names for those codes, so they are never missing from the map.
    //   Ctrl11 excludes ['100 200-01']; 09182018 excludes ['100 200-01','400 200-01','200 500-01'].
    // ExpandCtrl stays local (takes array $otherBranchCodes, not string $brcode).
    public function buildChartOfAccountsMap(
        string $brcode,
        string $date1,
        string $date2,
        array  $excludeCodes = [],
        int    $type = 0
    ): array {
        $query = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('TFINANCE.dbo.lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct();

        if (!empty($excludeCodes)) {
            $query->whereNotIn('fin_tbl_crjsundries.acctcode', $excludeCodes);
        }

        $map = [];
        foreach ($query->get() as $row) {
            $code = $row->acctcode;
            // StringHelperCtrl::toHtml() is the htmlconv() port (already includes '/' -> '|'),
            // matching naga-james: htmlconv(trim($acctname)) then str_replace('/','|') — see
            // CashReceiptsJournalCtrl::501 for the same pattern applied to payee names.
            $name = is_null($row->acctname)
                ? ''
                : StringHelperCtrl::toHtml(trim($row->acctname));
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

    // Builds one crjEntry array for Ctrl1/Ctrl2 printing loops.
    // $row must carry uid, orsource, ornumber, orstatus, payee (the columns both callers select).
    // Accumulates debit/credit into $coaMap in-place (O(1) keyed update).
    // Used by CRJprinting1Ctrl and CRJPrinting2Ctrl; Ctrl11 and Expand have incompatible signatures and stay local.
    public function buildCrjEntry(object $row, string $brcode, array &$coaMap): array
    {
        $headuid  = $row->uid;
        $orsource = $row->orsource;
        $ornumber = $row->ornumber;
        $orstatus = $row->orstatus;
        $payee    = StringHelperCtrl::toProperCase(str_replace('`', "'", $row->payee));

        $crjHead = CRJHead::where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('ornumber', $ornumber)
            ->where('uid', $headuid)
            ->orderByDesc('ordate')
            ->first();

        $contnumber = trim($crjHead->contractnumber ?? '');
        $ordate     = substr($crjHead->ordate ?? '', 0, 10);
        $amount     = round((float) ($crjHead->amount ?? 0), 2);
        $cntype     = $this->resolveContractType($contnumber, $brcode, $headuid);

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

    // Private helpers

    // Returns a Closure for whereIn(headuid) subqueries against fin_tbl_crjhead.
    // Legacy parity: the head subquery filters only brcode/orsource/ordate — NOT areaid.
    // The areaid constraint is applied on the fin_tbl_crjlot_detail outer query instead.
    private function buildCrjHeadSubquery(
        string $brcode,
        string $orsrc,
        string $start_period,
        string $end_period
    ): \Closure {
        return function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
            $query->select('uid')
                ->from('fin_tbl_crjhead')
                ->where('brcode', $brcode)
                ->where('orsource', $orsrc)
                ->whereBetween('ordate', [$start_period, $end_period]);
        };
    }

    // Build the details array consumed by getSundries.
    private function buildSundriesDetails(
        string $brcode,
        string $areaid,
        string $dis_source,
        int    $yr,
        string $start_period,
        string $end_period
    ): array {
        return [
            'yr'           => $yr,
            'areaid'       => $areaid,
            'brcode'       => $brcode,
            'dis_source'   => $dis_source,
            'start_period' => $start_period,
            'end_period'   => $end_period,
        ];
    }

    // Count the effective number of cash lots for a given area/period/contyear.
    public function computeCashLotCount(
        string $brcode,
        string $orsrc,
        string $areaid,
        int    $contyear,
        string $start_period,
        string $end_period
    ): int {
        $rows = CRJLotDetail::select('lotid', 'lotprice', 'principal')
            ->whereIn('headuid', $this->buildCrjHeadSubquery($brcode, $orsrc, $start_period, $end_period))
            ->where('contractyear', $contyear)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->where('paytype', 'cash')
            ->get();

        $cashlot = 0;
        foreach ($rows as $row) {
            $parts = explode(0, $row['lotid']);
            if (count($parts) > 3) {
                $lotCount  = (int) $parts[3] - (int) $parts[2] + 1;
                $lot50Pct  = round((float) $row['lotprice'] * 0.775, 2);
                $perShare  = round((float) $row['principal'] / $lotCount, 2);
                $principal = round((float) $row['principal'], 2);
                if ($perShare < $lot50Pct) {
                    $priceBase = round((float) $row['lotprice'], 2) - 15000;
                    for ($i = 1; $i <= $lotCount; $i++) {
                        if ($principal >= $priceBase * $i && $principal <= round((float) $row['lotprice'], 2) * $i) {
                            $cashlot += $i;
                            break;
                        }
                    }
                } else {
                    $cashlot += $lotCount;
                }
            } else {
                $cashlot++;
            }
        }

        return $cashlot;
    }

    /**
     * Fetch addlot / dedlot / newpcf adjustments for cash lots.
     * Returns [addlot, dedlot, newpcf].
     */
    public function getCashLotAdjustments(
        string $brcode,
        string $orsrc,
        string $areaid,
        int    $contyear,
        string $start_period,
        string $end_period
    ): array {
        $row = CRJLotDetail::selectRaw('SUM(addlot) as total1, SUM(dedlot) as total2, SUM(newpcf) as total3')
            ->whereIn('headuid', $this->buildCrjHeadSubquery($brcode, $orsrc, $start_period, $end_period))
            ->where('contractyear', $contyear)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->where('paytype', 'cash')
            ->first();

        return [
            is_null($row->total1) ? 0 : (int) $row->total1,
            is_null($row->total2) ? 0 : (int) $row->total2,
            is_null($row->total3) ? 0 : (int) $row->total3,
        ];
    }

    // Sum rebate (acct 502 210) discount amount for a given area/contyear.
    public function computeRebateDiscount(
        string $brcode,
        string $orsrc,
        string $areaid,
        int    $contyear,
        string $start_period,
        string $end_period
    ): float {
        // Single query: JOIN crjlot_detail to apply the contractyear filter at the DB level,
        // replacing the previous pattern that fired one CRJLotDetail query per sundry row.
        $result = CRJSundries::selectRaw('SUM(debit) - SUM(credit) as disc')
            ->whereIn('headuid', function ($q) use ($brcode, $orsrc, $start_period, $end_period, $areaid, $contyear) {
                $q->select('fin_tbl_crjhead.uid')
                    ->from('fin_tbl_crjhead')
                    ->join('fin_tbl_crjlot_detail', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->where('fin_tbl_crjhead.orsource', $orsrc)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
                    ->where('fin_tbl_crjhead.areaid', $areaid)
                    ->where('fin_tbl_crjlot_detail.contractyear', $contyear)
                    ->distinct();
            })
            ->where('acctcode', self::REBATE_ACCT_CODE)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->value('disc');

        return $result ? round((float) $result, 2) : 0.0;
    }

    // Build the lot area subtotal array — all values pre-formatted for display.
    private function buildLotAreaSummary(
        float $col11,
        float $col21,
        float $col31,
        float $col41,
        float $col51,
        float $col61,
        float $col71,
        float $col81,
        float $col91,
        float $col101,
        float $colx1
    ): array {
        return [
            'col11'  => $this->formatOrDash($col11),
            'col21'  => $this->formatOrDash($col21),
            'col31'  => $this->formatOrDash($col31),
            'col41'  => $this->formatOrDash($col41),
            'col51'  => $this->formatOrDash($col51),
            'col61'  => $this->formatOrDash($col61),
            'col71'  => $this->formatOrDash($col71),
            'col91'  => $this->formatOrDash($col91),
            'colx1'  => $this->formatOrDash($colx1),
            'col81'  => $this->formatOrDash($col81),
            'col101' => $this->formatOrDash($col101),
        ];
    }

    // Return 0 when value is zero, otherwise round to the given precision.
    private function roundOrZero(float $value, int $decimals = 2): float
    {
        return $value != 0 ? round($value, $decimals) : 0.0;
    }

    public function parseAmount(mixed $value): float
    {
        return round(floatval(str_replace(',', '', (string) trim($value))), 2);
    }
}
