<?php

namespace App\Http\Controllers\Finance\CRM\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\CRM;
use Barryvdh\DomPDF\Facade\Pdf;

class CRMSummaryPrintCtrl extends Controller
{
    public function printCRMSummary($brcode, $date_from, $date_to, $empid)
    {
        set_time_limit(0);
        $header = array();

        $libraries = new LibrariesCtrl();

        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        //-- Prepared by
        $header['employee_details'] = $libraries->getEmployee($empid);

        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);

        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }

        $previousdate1 = date('m/d/Y', strtotime('-1 month', strtotime($from)));
        $previousdate2 = date('m/d/Y', strtotime('-1 month', strtotime($to)));
        $selectedyear = date("Y", strtotime($to));
        $areaarray = [];
        $yeararray = [];
        $combinearray = [];
        $myarray1 = array();
        $myarray2 = array();
        $myarray3 = array();
        $discontyear = $tempContNumber = $tempAreaid = "";
        $foundrecord = $contyearcnt = $sjcnt = 0;

        $pdfile = "CRM_SUMMARY_" . date("MY", strtotime($date_from)) . ".pdf";
        $header['pdf_name'] = $pdfile;
        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        //-- Get Per AreaName
        $areas = CRM::select('AreaName as arname')
            ->where('BookCode', $brcode)->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName')->orderBy('AreaName')
            ->distinct()->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $contYear = intval($area->contYear);
                $Posted = intval($area->Posted);
                $yeararray[] = array("contYear" => $contYear);
            }

            if ($Posted > 0) {
                $draft = '';
                $footerremarks = 'Run Date:';
            }
        }

        $header['draft'] = $draft;
        $header['footer_remarks'] = $footerremarks;

        //-- Get Per Year and Area
        $contyear = CRM::select('Others', 'AreaName')->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others')->orderBy('Others', 'asc')
            ->orderBy('AreaName', 'asc')->get();

        if (count($contyear) > 0) {
            foreach ($contyear as $data) {
                $disarr = intval($data->Others) . '^' . trim(utf8_encode(str_replace("Ñ", "N", ($data->AreaName))));
                $combinearray[] = array("disarr" => $disarr);
            }
        }

        // myarray1 initialize
        $tArea_lot_BegBal = $tArea_lot_CaBegBal = $tArea_lot_ReBegBal = $tArea_lot_TrBegBal = $tArea_lot_UpBegBal = $tArea_lot_DwBegBal = $tArea_lot_SJ = $tArea_lot_CrjCs = $tArea_lot_CrjFp = $tArea_lot_CrjDp = $tArea_lot_CrjInst = $tArea_lot_AdjEntry = $tArea_lot_CaBalAmt = $tArea_lot_EndBal = 0;
        $tArea_plan_BegBal = $tArea_plan_CaBegBal = $tArea_plan_ReBegBal = $tArea_plan_TrBegBal = $tArea_plan_UpBegBal = $tArea_plan_DwBegBal = $tArea_plan_SJ = $tArea_plan_CrjCs = $tArea_plan_CrjFp = $tArea_plan_CrjDp = $tArea_plan_CrjInst = $tArea_plan_AdjEntry = $tArea_plan_CaBalAmt = $tArea_plan_EndBal = 0;
        $tArea_epi_BegBal = $tArea_epi_CaBegBal = $tArea_epi_ReBegBal = $tArea_epi_TrBegBal = $tArea_epi_UpBegBal = $tArea_epi_DwBegBal = $tArea_epi_SJ = $tArea_epi_CrjCs = $tArea_epi_CrjFp = $tArea_epi_CrjDp = $tArea_epi_CrjInst = $tArea_epi_AdjEntry = $tArea_epi_CaBalAmt = $tArea_epi_EndBal = 0;
        $gArea_BegBal = $gArea_CaBegBal = $gArea_ReBegBal = $gArea_TrBegBal = $gArea_UpBegBal = $gArea_DwBegBal = $gArea_SJ = $gArea_CrjCs = $gArea_CrjFp = $gArea_CrjDp = $gArea_CrjInst = $gArea_AdjEntry = $gArea_CaBalAmt = $gArea_EndBal = 0;

        // myarray2 initialize
        $tYear_plan_BegBal = $tYear_plan_CaBegBal = $tYear_plan_ReBegBal = $tYear_plan_TrBegBal = $tYear_plan_UpBegBal = $tYear_plan_DwBegBal = $tYear_plan_SJ = $tYear_plan_CrjCs = $tYear_plan_CrjFp = $tYear_plan_CrjDp = $tYear_plan_CrjInst = $tYear_plan_AdjEntry = $tYear_plan_CaBalAmt = $tYear_plan_EndBal = 0;
        $tYear_lot_BegBal = $tYear_lot_CaBegBal = $tYear_lot_ReBegBal = $tYear_lot_TrBegBal = $tYear_lot_UpBegBal = $tYear_lot_DwBegBal = $xDwBegBal = $tYear_lot_SJ = $tYear_lot_CrjCs = $tYear_lot_CrjFp = $tYear_lot_CrjDp = $tYear_lot_CrjInst = $tYear_lot_AdjEntry = $tYear_lot_CaBalAmt = $tYear_lot_EndBal = 0;
        $tYear_epi_BegBal = $tYear_epi_CaBegBal = $tYear_epi_ReBegBal = $tYear_epi_TrBegBal = $tYear_epi_UpBegBal = $tYear_epi_DwBegBal = $tYear_epi_SJ = $tYear_epi_CrjCs = $tYear_epi_CrjFp = $tYear_epi_CrjDp = $tYear_epi_CrjInst = $tYear_epi_AdjEntry = $tYear_epi_CaBalAmt = $tYear_epi_EndBal = 0;
        $gYear_BegBal = $gYear_CaBegBal = $gYear_ReBegBal = $gYear_TrBegBal = $gYear_UpBegBal = $gYear_DwBegBal = $gYear_SJ = $gYear_CrjCs = $gYear_CrjFp = $gYear_CrjDp = $gYear_CrjInst = $gYear_AdjEntry = $gYear_CaBalAmt = $gYear_EndBal = 0;

        //-- Gather Per AreaName
        foreach ($areaarray as $data1) {
            $AreaName = $data1['AreaName'];
            $addme = 0;

            $total = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($total) {
                $foundrecord++;
                $BegBal = (float) $total->begbal;
                $CaBegBal = (float) $total->cabegbal;
                $ReBegBal = (float) $total->rebegbal;
                $TrBegBal = (float) $total->trbegbal;
                $UpBegBal = (float) $total->upbegbal;
                $DwBegBal = (float) $total->dwbegbal;
                $SJ = (float) $total->sj;
                $CrjCs = (float) $total->crjcs;
                $CrjFp = (float) $total->crjfp;
                $CrjDp = (float) $total->crjdp;
                $CrjInst = (float) $total->crjinst;
                $AdjEntry = (float) $total->adjentry;
                $CaBalAmt = (float) $total->cabalamt;
                $EndBal = (float) $total->endbal;

                // compute total of plan
                $tArea_lot_BegBal += $BegBal;
                $tArea_lot_CaBegBal += $CaBegBal;
                $tArea_lot_ReBegBal += $ReBegBal;
                $tArea_lot_TrBegBal += $TrBegBal;
                $tArea_lot_UpBegBal += $UpBegBal;
                $tArea_lot_DwBegBal += $DwBegBal;
                $tArea_lot_SJ += $SJ;
                $tArea_lot_CrjCs += $CrjCs;
                $tArea_lot_CrjFp += $CrjFp;
                $tArea_lot_CrjDp += $CrjDp;
                $tArea_lot_CrjInst += $CrjInst;
                $tArea_lot_AdjEntry += $AdjEntry;
                $tArea_lot_CaBalAmt += $CaBalAmt;
                $tArea_lot_EndBal += $EndBal;

                // compute grand total of
                $gArea_BegBal += $BegBal;
                $gArea_CaBegBal += $CaBegBal;
                $gArea_ReBegBal += $ReBegBal;
                $gArea_TrBegBal += $TrBegBal;
                $gArea_UpBegBal += $UpBegBal;
                $gArea_DwBegBal += $DwBegBal;
                $gArea_SJ += $SJ;
                $gArea_CrjCs += $CrjCs;
                $gArea_CrjFp += $CrjFp;
                $gArea_CrjDp += $CrjDp;
                $gArea_CrjInst += $CrjInst;
                $gArea_AdjEntry += $AdjEntry;
                $gArea_CaBalAmt += $CaBalAmt;
                $gArea_EndBal += $EndBal;

                $myarray1[$AreaName][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $sum = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($sum) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $sum->trivbegbal;
                $addme += $TrivCaBegBal = (float) $sum->trivcabegbal;
                $addme += $TrivSJ = (float) $sum->trivsj;
                $addme += $TrivCs = (float) $sum->trivcs;
                $addme += $TrivFp = (float) $sum->trivfp;
                $addme += $TrivDp = (float) $sum->trivdp;
                $addme += $TrivInst = (float) $sum->trivinst;
                $addme += $TrivAdj = (float) $sum->trivadj;
                $addme += $TrivCaBalAmt = (float) $sum->trivcabalamt;
                $addme += $TrivEndBal = (float) $sum->trivendbal;

                // compute total of plan
                $tArea_plan_BegBal += $TrivBegBal;
                $tArea_plan_CaBegBal += $TrivCaBegBal;
                $tArea_plan_ReBegBal += 0;
                $tArea_plan_TrBegBal += 0;
                $tArea_plan_UpBegBal += 0;
                $tArea_plan_DwBegBal += 0;
                $tArea_plan_SJ += $TrivSJ;
                $tArea_plan_CrjCs += $TrivCs;
                $tArea_plan_CrjFp += $TrivFp;
                $tArea_plan_CrjDp += $TrivDp;
                $tArea_plan_CrjInst += $TrivInst;
                $tArea_plan_AdjEntry += $TrivAdj;
                $tArea_plan_CaBalAmt += $TrivCaBalAmt;
                $tArea_plan_EndBal += $TrivEndBal;

                if ($addme > 0) {
                    $myarray1[$AreaName][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result = CRM::selectRaw('SUM(EpiBegBal) as epibegbal')
                ->selectRaw('SUM(EpiCaBegBal) as epicabegbal')
                ->selectRaw('SUM(EpiSJ) as episj')
                ->selectRaw('SUM(EpiCs) as epics')
                ->selectRaw('SUM(EpiFp) as epifp')
                ->selectRaw('SUM(EpiDp) as epidp')
                ->selectRaw('SUM(EpiInst) as epiinst')
                ->selectRaw('SUM(EpiAdj) as epiadj')
                ->selectRaw('SUM(EpiCaBalAmt) as epicabalamt')
                ->selectRaw('SUM(EpiEndBal) as epiendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $contYear)
                ->first();

            if ($result) {
                $foundrecord++;
                $addme += $EpiBegBal = (float) $result->epibegbal;
                $addme += $EpiCaBegBal = (float) $result->epicabegbal;
                $addme += $EpiSJ = (float) $result->episj;
                $addme += $EpiCs = (float) $result->epics;
                $addme += $EpiFp = (float) $result->epifp;
                $addme += $EpiDp = (float) $result->epidp;
                $addme += $EpiInst = (float) $result->epiinst;
                $addme += $EpiAdj = (float) $result->epiadj;
                $addme += $EpiCaBalAmt = (float) $result->epicabalamt;
                $addme += $EpiEndBal = (float) $result->epiendbal;

                // compute total epi
                $tYear_epi_BegBal += $EpiBegBal;
                $tYear_epi_CaBegBal += $EpiCaBegBal;
                $tYear_epi_ReBegBal += 0;
                $tYear_epi_TrBegBal += 0;
                $tYear_epi_UpBegBal += 0;
                $tYear_epi_DwBegBal += 0;
                $tYear_epi_SJ += $EpiSJ;
                $tYear_epi_CrjCs += $EpiCs;
                $tYear_epi_CrjFp += $EpiFp;
                $tYear_epi_CrjDp += $EpiDp;
                $tYear_epi_CrjInst += $EpiInst;
                $tYear_epi_AdjEntry += $EpiAdj;
                $tYear_epi_CaBalAmt += $EpiCaBalAmt;
                $tYear_epi_EndBal += $EpiEndBal;

                // grand total of cont year - epi only
                $gYear_BegBal += $EpiBegBal;
                $gYear_CaBegBal += $EpiCaBegBal;
                $gYear_ReBegBal += 0;
                $gYear_TrBegBal += 0;
                $gYear_UpBegBal += 0;
                $gYear_DwBegBal += 0;
                $gYear_SJ += $EpiSJ;
                $gYear_CrjCs += $EpiCs;
                $gYear_CrjFp += $EpiFp;
                $gYear_CrjDp += $EpiDp;
                $gYear_CrjInst += $EpiInst;
                $gYear_AdjEntry += $EpiAdj;
                $gYear_CaBalAmt += $EpiCaBalAmt;
                $gYear_EndBal += $EpiEndBal;

                if ($addme > 0) {
                    $myarray2[$contYear][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }

        // initialize myarray3
        $tCombine_lot_BegBal = $tCombine_lot_CaBegBal = $tCombine_lot_CrjCs = $tCombine_lot_ReBegBal = $tCombine_lot_TrBegBal = $tCombine_lot_UpBegBal = $tCombine_lot_DwBegBal = $tCombine_lot_SJ = $tCombine_lot_CrjInst = $tCombine_lot_AdjEntry = $tCombine_lot_CaBalAmt = $tCombine_lot_EndBal = 0;
        $tCombine_plan_BegBal = $tCombine_plan_CaBegBal = $tCombine_plan_ReBegBal = $tCombine_plan_TrBegBal = $tCombine_plan_UpBegBal = $tCombine_plan_DwBegBal = $tCombine_plan_SJ = $tCombine_plan_CrjCs = $tCombine_plan_CrjFp = $tCombine_plan_CrjDp = $tCombine_plan_CrjInst = $tCombine_plan_AdjEntry = $tCombine_plan_CaBalAmt = $tCombine_plan_EndBal = 0;
        $tCombine_epi_BegBal = $tCombine_epi_CaBegBal = $tCombine_epi_ReBegBal = $tCombine_epi_TrBegBal = $tCombine_epi_UpBegBal = $tCombine_epi_DwBegBal = $tCombine_epi_SJ = $tCombine_epi_CrjCs = $tCombine_epi_CrjFp = $tCombine_epi_CrjDp = $tCombine_epi_CrjInst = $tCombine_epi_AdjEntry = $tCombine_epi_CaBalAmt = $tCombine_epi_EndBal = 0;
        $gCombine_BegBal = $gCombine_CaBegBal = $gCombine_ReBegBal = $gCombine_TrBegBal = $gCombine_UpBegBal = $gCombine_DwBegBal = 0;
        $gCombine_SJ = $gCombine_CrjCs = $gCombine_CrjFp = $gCombine_CrjDp = $gCombine_CrjInst = $gCombine_AdjEntry = $gCombine_CaBalAmt = $gCombine_EndBal = 0;

        //-- Gather Per AreaName And Year
        foreach ($combinearray as $year) {
            $xdisarr = $year['disarr'];

            $arr = explode("^", $xdisarr);
            $disContractYear = $arr[0];
            $disAreaName = $arr[1];
            $addme = 0;

            $result1 = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result1) {
                $foundrecord++;
                $BegBal = (float) $result1->begbal;
                $CaBegBal = (float) $result1->cabegbal;
                $ReBegBal = (float) $result1->rebegbal;
                $TrBegBal = (float) $result1->trbegbal;
                $UpBegBal = (float) $result1->upbegbal;
                $DwBegBal = (float) $result1->dwbegbal;
                $SJ = (float) $result1->sj;
                $CrjCs = (float) $result1->crjcs;
                $CrjFp = (float) $result1->crjfp;
                $CrjDp = (float) $result1->crjdp;
                $CrjInst = (float) $result1->crjinst;
                $AdjEntry = (float) $result1->adjentry;
                $CaBalAmt = (float) $result1->cabalamt;
                $EndBal = (float) $result1->endbal;

                // compute total plan
                $tCombine_plan_BegBal += $BegBal;
                $tCombine_plan_CaBegBal += $CaBegBal;
                $tCombine_plan_ReBegBal += $ReBegBal;
                $tCombine_plan_TrBegBal += $TrBegBal;
                $tCombine_plan_UpBegBal += $UpBegBal;
                $tCombine_plan_DwBegBal += $DwBegBal;
                $tCombine_plan_SJ += $SJ;
                $tCombine_plan_CrjCs += $CrjCs;
                $tCombine_plan_CrjFp += $CrjFp;
                $tCombine_plan_CrjDp += $CrjDp;
                $tCombine_plan_CrjInst += $CrjInst;
                $tCombine_plan_AdjEntry += $AdjEntry;
                $tCombine_plan_CaBalAmt += $CaBalAmt;
                $tCombine_plan_EndBal += $EndBal;

                $myarray3[$xdisarr][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $result2 = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result2) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $result2->trivbegbal;
                $addme += $TrivCaBegBal = (float) $result2->trivcabegbal;
                $addme += $TrivSJ = (float) $result2->trivsj;
                $addme += $TrivCs = (float) $result2->trivcs;
                $addme += $TrivFp = (float) $result2->trivfp;
                $addme += $TrivDp = (float) $result2->trivdp;
                $addme += $TrivInst = (float) $result2->trivinst;
                $addme += $TrivAdj = (float) $result2->trivadj;
                $addme += $TrivCaBalAmt = (float) $result2->trivcabalamt;
                $addme += $TrivEndBal = (float) $result2->trivendbal;

                // compute total lot
                $tCombine_lot_BegBal += $TrivBegBal;
                $tCombine_lot_CaBegBal += $TrivCaBegBal;
                $tCombine_lot_ReBegBal += 0;
                $tCombine_lot_TrBegBal += 0;
                $tCombine_lot_UpBegBal += 0;
                $tCombine_lot_DwBegBal += 0;
                $tCombine_lot_SJ += $TrivSJ;
                $tCombine_lot_CrjInst += $TrivInst;
                $tCombine_lot_AdjEntry += $TrivAdj;
                $tCombine_lot_CaBalAmt += $TrivCaBalAmt;
                $tCombine_lot_EndBal += $TrivEndBal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result3 = CRM::selectRaw('SUM(EpiBegBal) as epibegbal')
                ->selectRaw('SUM(EpiCaBegBal) as epicabegbal')
                ->selectRaw('SUM(EpiSJ) as episj')
                ->selectRaw('SUM(EpiCs) as epics')
                ->selectRaw('SUM(EpiFp) as epifp')
                ->selectRaw('SUM(EpiDp) as epidp')
                ->selectRaw('SUM(EpiInst) as epiinst')
                ->selectRaw('SUM(EpiAdj) as epiadj')
                ->selectRaw('SUM(EpiCaBalAmt) as epicabalamt')
                ->selectRaw('SUM(EpiEndBal) as epiendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result3) {
                $foundrecord++;
                $addme += $EpiBegBal = (float) $result3->epibegbal;
                $addme += $EpiCaBegBal = (float) $result3->epicabegbal;
                $addme += $EpiSJ = (float) $result3->episj;
                $addme += $EpiCs = (float) $result3->epics;
                $addme += $EpiFp = (float) $result3->epifp;
                $addme += $EpiDp = (float) $result3->epidp;
                $addme += $EpiInst = (float) $result3->epiinst;
                $addme += $EpiAdj = (float) $result3->epiadj;
                $addme += $EpiCaBalAmt = (float) $result3->epicabalamt;
                $addme += $EpiEndBal = (float) $result3->epiendbal;

                // compute total epi
                $tCombine_epi_BegBal += $EpiBegBal;
                $tCombine_epi_CaBegBal += 0;
                $tCombine_epi_ReBegBal += 0;
                $tCombine_epi_TrBegBal += 0;
                $tCombine_epi_UpBegBal += 0;
                $tCombine_epi_DwBegBal += 0;
                $tCombine_epi_SJ += $EpiSJ;
                $tCombine_epi_CrjCs += $EpiCs;
                $tCombine_epi_CrjFp += $EpiFp;
                $tCombine_epi_CrjDp += $EpiDp;
                $tCombine_epi_CrjInst += $EpiInst;
                $tCombine_epi_AdjEntry += $EpiAdj;
                $tCombine_epi_CaBalAmt += $EpiCaBalAmt;
                $tCombine_epi_EndBal += $EpiEndBal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }

        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }


        // data to be printed
        // return [
        //     'header' => $header,
        //     'areaarray' => $areaarray, 'yeararray' => $yeararray, 'combinearray' => $combinearray,
        //     'myarray1' => $myarray1, 'myarray2' => $myarray2, 'myarray3' => $myarray3
        // ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.CRM.Branch.CRMPrint3.crm-print-3',
            [
                'header' => $header, 'areaarray' => $areaarray, 'yeararray' => $yeararray,
                'combinearray' => $combinearray, 'myarray1' => $myarray1,
                'myarray2' => $myarray2, 'myarray3' => $myarray3,
            ]
        )->setPaper('folio', 'landscape');

        return $pdf->stream($pdfile);
    }
}
