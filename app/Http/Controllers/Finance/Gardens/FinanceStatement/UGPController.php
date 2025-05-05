<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\CRM;
use App\Models\Finance\Fin_Contrec;
use App\Models\Finance\Fin_Tbl_Areagpr;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class UGPController extends Controller
{
    public function getUGP($brcode, $month, $year)
    {
        set_time_limit(0);
        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $year, 'mnth' => $month]);
        $nextcutoffdate = Carbon::parse($date->start_period)->addMonth(1)->toDateString();
        $nextyear = Carbon::parse($date->end_period)->addYear(1)->toDateString();
        $lastyear = Carbon::parse($date->start_period)->subYear(1)->format('Y');
        $comparative = Carbon::create($lastyear, 12, 1)->format('Y-m-d');

        $tag = '';
        $draft = '(DRAFT ONLY)';
        $disbody = "";
        $disarray = [];
        $lotarray = [];
        $planarray = [];
        $addrow = [];
        $planplusarray = array();
        $plangoldarray = array();

        $subTotals = [];
        $epiarray = [];
        $extractme = 'No';

        $BrCode = $brcode;
        $getbusName = LBBranch::select(DB::raw('RTRIM(BusName) AS BusName'))
            ->where('brcode', '=', $BrCode)
            ->first();
        $BusName = $getbusName->BusName;

        $getTCHK = CRM::select(DB::raw('SUM(EndBal+TrivEndBal+EpiEndBal) as TCHK'))
            ->where('BookCode', '=', $BrCode)
            ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
            ->where('Posted', '=', 1)
            ->first();

        $TCHK = !$getTCHK || is_null($getTCHK->TCHK) ? 0.00 : floatval($getTCHK->TCHK);

        $getPosted = CRM::select('Posted')
            ->where('BookCode', '=', $BrCode)
            ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
            ->first();

        $Posted = !$getPosted || is_null($getPosted->Posted) ? 0 : $getPosted->Posted;

        try {
            if ($Posted == 0) {
                Fin_Contrec::where('brcode', '=', $brcode)
                    ->where('cutoffdate', '=', $date->start_period)
                    ->delete();
                $extractme = 'Yes';
            }

            $getUid = Fin_Contrec::select('uid')
                ->where('brcode', '=', $BrCode)
                ->where(DB::raw('CAST(cutoffdate as DATE)'), '=', $date->start_period)
                ->first();
            $UID = !$getUid || is_null($getUid->uid) ? 0 : $getUid->uid;

            if ($UID == 0) {
                $extractme = 'Yes';
            }

            $getAreas = CRM::select(DB::raw('RTRIM(AreaId) as AreaId'), DB::raw('RTRIM(AreaName) as AreaName'), DB::raw('RTRIM(Others) as Others'))
                ->where('BookCode', '=', $BrCode)
                ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
                ->groupby('AreaId')
                ->groupby('AreaName')
                ->groupby('Others')
                ->orderby('AreaId')
                ->orderby('AreaName')
                ->orderby('Others')
                ->get();

            if (count($getAreas) > 0) {
                foreach ($getAreas as $Data) {
                    $getBrCode = Fin_Tbl_Areagpr::select(DB::raw('RTRIM(brcode) as brcode'))
                        ->where('BookCode', '=', $BrCode)
                        ->where('areaid', '=', $Data->AreaId)
                        ->where('nyear', '=', $Data->Others)
                        ->first();

                    if ($getBrCode) {
                        $getContNumb = CRM::select(DB::raw('RTRIM(ContNumber) as ContNumber'))
                            ->where('BookCode', '=', $BrCode)
                            ->where('AreaId', '=', $Data->AreaId)
                            ->where('Others', '=', $Data->Others)
                            ->first();
                    }
                }
            }

            if ($extractme == 'Yes') {
                $extractData = Fin_Tbl_Areagpr::select('areaid as AI', 'areaname as AN', 'nyear as Yr')
                    ->where('bookcode', '=', $BrCode)
                    ->whereIn('AreaId', [DB::raw("SELECT AreaId from tcrm where BookCode ='" . $BrCode . "' and CAST(DateFrom as Date) >='" . $comparative . "' and CAST(DateTo as DATE) <='" . $date->end_period . "'")])
                    ->groupby('NYear')
                    ->groupby('AreaId')
                    ->groupby('AreaName')
                    ->orderby('AreaName')
                    ->orderby('NYear')
                    ->get();

                if (count($extractData) > 0) {
                    foreach ($extractData as $exData) {
                        $mtotal = $mtotal1 = $mtotal2 = $mi = $mimonth = $total_plan = $total_plan_plus = $total_plan_gold = $total_epi = $total_bal = $ctrbal = 0;
                        $getTCM = CRM::select(DB::raw('RTRIM(BrCode) as BrCode'), DB::raw('RTRIM(ContNumber) as ContNumber'), DB::raw('RTRIM(Others) as Others'))
                            ->where('BookCode', '=', $BrCode)
                            ->where(DB::raw('CAST(DateFrom as DATE)'), '>=', $date->start_period)
                            ->where(DB::raw('CAST(DateTo as DATE)'), '<=', $date->end_period)
                            ->where('AreaId', '=', $exData->AI)
                            ->where('Others', '=', $exData->Yr)
                            ->orderby('ContNumber')
                            ->get();

                        if (count($getTCM) > 0) {

                            foreach ($getTCM as $cmData) {

                                $ContNumber = trim($cmData->ContNumber);
                                $disbrcode = trim($cmData->BrCode);
                                if ($disbrcode == '') {
                                    $disbrcode = $BrCode;
                                }
                                if ($disbrcode == '018') {
                                    $db = "IARS";
                                } else {
                                    $db = "IARS_" . $disbrcode;
                                }
                                $getMi = DB::table("$db.dbo.tSlHead")
                                    ->select('Mi')
                                    ->where('ContractNumber', $ContNumber)
                                    ->first();

                                $mi = !$getMi || is_null($getMi->Mi) ? 0 : $getMi->Mi;
                                $getctrBal = DB::table("$db.dbo.tArMaster")
                                    ->select(DB::raw('COUNT(Balance) as ctrBal'))
                                    ->leftJoin("$db.dbo.tPNPA", "$db.dbo.tArMaster.ContractNumber", "=", "$db.dbo.tPNPA.ContractNumber")
                                    ->where("$db.dbo.tPNPA.ContractNumber", '=', $ContNumber)
                                    ->where(DB::raw('CAST(DueDate as DATE)'), '>=', $date->end_period)
                                    ->where(DB::raw('CAST(DueDate as DATE)'), '<=', $nextyear)
                                    ->first();

                                $mimonth = !$getctrBal || is_null($getctrBal->ctrBal) ? 0 : $getctrBal->ctrBal;
                                $mtotal += $mimonth == 0 ? 0 : $mimonth * $mi;

                                if ($mimonth == 0) {
                                    $getPrevBal = DB::table("$db.dbo.tArMaster")
                                        ->select(DB::raw('SUM(Balance) as prevBal'))
                                        ->leftJoin("$db.dbo.tPNPA", "$db.dbo.tArMaster.ContractNumber", '=', "$db.dbo.tPNPA.ContractNumber")
                                        ->where('Balance', '>', 0)
                                        ->where(DB::raw('CAST(DueDate as DATE)'), '<', $date->end_period)
                                        ->first();
                                    $mtotal += !$getPrevBal || is_null($getPrevBal->prevBal) ? 0 : $getPrevBal->prevBal;
                                }
                                $getTrivTotal = CRM::select('TrivEndBal as triv_total')
                                    ->where('BookCode', '=', $BrCode)
                                    ->where('DateFrom', '=', $date->start_period)
                                    ->where('ContNumber', '=', $ContNumber)
                                    ->whereIn('ContNumber', [DB::raw("SELECT DISTINCT(ContractNumber) from $db.dbo.tTrivPlan where TrivType ='TRIVANTAGE'")])
                                    ->orderby('UniqueId')
                                    ->first();

                                $total_plan += !$getTrivTotal || is_null($getTrivTotal->triv_total) ? 0 : $getTrivTotal->triv_total;

                                $getTrivPlus = CRM::select('TrivEndBal as triv_plus_total')
                                    ->where('BookCode', '=', $BrCode)
                                    ->where('DateFrom', '=', $date->start_period)
                                    ->where('ContNumber', '=', $ContNumber)
                                    ->whereIn('ContNumber', [DB::raw("SELECT DISTINCT(ContractNumber) from $db.dbo.tTrivPlan where TrivType ='TRIVANTAGE PLUS'")])
                                    ->orderby('UniqueId')
                                    ->first();

                                $total_plan_plus += !$getTrivPlus || is_null($getTrivPlus->triv_plus_total) ? 0 : $getTrivPlus->triv_plus_total;

                                $getTrivPlusGold = CRM::select('TrivEndBal as triv_plan_gold')
                                    ->where('BookCode', '=', $BrCode)
                                    ->where('DateFrom', '=', $date->start_period)
                                    ->where('ContNumber', '=', $ContNumber)
                                    ->whereIn('ContNumber', [DB::raw("SELECT DISTINCT(ContractNumber) from $db.dbo.tTrivPlan where TrivType ='TRIVANTAGE GOLD'")])
                                    ->orderby('UniqueId')
                                    ->first();
                                $total_plan_gold += !$getTrivPlusGold || is_null($getTrivPlusGold->triv_plan_gold) ? 0 : $getTrivPlusGold->triv_plan_gold;

                                $getTotalEpi = CRM::select('EpiEndBal as total_epi')
                                    ->where('BookCode', '=', $BrCode)
                                    ->where('DateFrom', '=', $date->start_period)
                                    ->where('ContNumber', '=', $ContNumber)
                                    ->orderby('UniqueId')
                                    ->first();
                                $total_epi += !$getTotalEpi || is_null($getTotalEpi->total_epi) ? 0 : $getTotalEpi->total_epi;
                            }
                        }
                        $getTotalLot = CRM::select(DB::raw('SUM(EndBal) as total_lot'), 'Others')
                            ->where('BookCode', '=', $BrCode)
                            ->where('EndBal', '>', 0)
                            ->where(DB::raw('CAST(DateFrom as DATE)'), '>=', $date->start_period)
                            ->where(DB::raw('CAST(DateTo as DATE)'), '<=', $date->end_period)
                            ->where('Others', '=', $exData->Yr)
                            ->groupby('Others')
                            ->first();

                        $mtotal2 += !$getTotalLot || is_null($getTotalLot->total_lot) ? 0 : $getTotalLot->total_lot;

                        if ($mtotal2 > 0) {
                            if ($mtotal2 < $mtotal || $mtotal == 0) {
                                $mtotal = $mtotal2;
                            }
                            $mtotal1 = $mtotal2 - $mtotal;
                        }
                        if ($mtotal !== 0 || $mtotal1 !== 0 || $mtotal2 !== 0 || $total_epi = 0) {
                            $disarray[] = array("areaid" => $exData->AI, "areaname" => $exData->AN, "contyr" => $exData->Yr, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2, "total3" => $total_plan, "total4" => $total_plan_plus, "total5" => $total_plan_gold, "total6" => $total_epi);
                        }
                    }
                }
                if (count($disarray) > 0) {
                    foreach ($disarray as $row) {
                        $checkData = Fin_Contrec::select('areaid')
                            ->where('brcode', '=', $BrCode)
                            ->where('cutoffdate', '=', $date->start_period)
                            ->where('areaid', '=', $row['areaid'])
                            ->where('contyr', '=', $row['contyr'])
                            ->first();
                        if (!$checkData) {
                            Fin_Contrec::create([
                                "brcode" => $BrCode,
                                "areaid" => $row['areaid'],
                                "areaname" => $row['areaname'],
                                "contyr" => $row['contyr'],
                                "v_current" => $row['total'],
                                "non_current" => $row['total1'],
                                "cn_lot" => $row['total2'],
                                "cn_plan" => $row['total3'],
                                "cn_plan_plus" => $row['total4'],
                                "cn_gold" => $row['total5'],
                                "cn_epi" => $row['total6'],
                                "cutoffdate" => $date->start_period,
                            ]);
                        }
                    }
                }
            }

            $getData = Fin_Contrec::select('areaid', 'areaname', 'contyr', DB::raw('sum(cn_lot) as tlot'), DB::raw('sum(cn_lot*0.10) as pcflot'), DB::raw('sum(cn_plan) as tplan'), DB::raw('sum(cn_plan*0.10) as pcfplan'), DB::raw('sum(cn_plan_plus) as tplan_plus'), DB::raw('sum(cn_plan_plus*0.10) as pcfplan_plus'), DB::raw('sum(cn_gold) as tplan_gold'), DB::raw('sum(cn_gold*0.10) as pcfplan_gold'), DB::raw('sum(cn_epi) as tepi'), DB::raw('sum(cn_epi*0.10) as pcfepi'), DB::raw('sum(ugp_lot) as ugplot'), DB::raw('sum(ugp_plan) as ugplan'), DB::raw('sum(ugp_plan_plus) as ugpplanplus'), DB::raw('sum(ugp_epi) as ugpepi'), DB::raw('sum(ugp_current) as ugpc'), DB::raw('sum(ugp_non_current) as ugpnc'), DB::raw('(gpr*100) as avggpr'), 'gpr')
                ->where('brcode', '=', $BrCode)
                ->where(DB::raw('CAST(cutoffdate as DATE)'), '=', $date->start_period)
                ->groupby('areaid')
                ->groupby('areaname')
                ->groupby('contyr')
                ->groupby('gpr')
                ->orderby('contyr')
                ->get();


            if (count($getData) == 0) {
                return response()->json(["Message" => "Current Record Empty!"], 400);
            }

            if (count($getData) > 0) {
                foreach ($getData as $Data) {
                    $xareaid = trim($Data->areaid);
                    $xareaname = trim($Data->areaname);
                    $xcontyr = trim($Data->contyr);
                    $xtlot = floatval($Data->tlot);
                    $xpcflot = floatval($Data->pcflot);
                    $xnetofpcflot = floatval($xtlot - $xpcflot);
                    $xtplan = floatval($Data->tplan);
                    $xtplan_plus = floatval($Data->tplan_plus);
                    $xtplan_gold = floatval($Data->tplan_gold);
                    $xtepi = floatval($Data->tepi);
                    $xpcfepi = floatval($Data->pcfepi);
                    $xlotugp = round(floatval($Data->ugplot), 2);
                    $xplanugp = round(floatval($Data->ugplan), 2);
                    $xplan_plus_ugp = round(floatval($Data->ugpplanplus), 2);
                    $xepi_ugp = round(floatval($Data->ugpepi), 2);
                    $xepi_gpr = round(floatval($Data->gpr), 2);
                    $xugpcurrent = round(floatval($Data->ugpc), 2);
                    $xugpnoncurrent = round(floatval($Data->ugpnc), 2);

                    $xpcfplan = 0;
                    $xpcfplan_plus = 0;
                    $xpcfplan_gold = 0;
                    $xepi_ugp = round(floatval($Data->ugpepi), 2);
                    $xnetofpcfplan = floatval($Data->tplan - $xpcfplan);
                    $xnetofpcfplan_plus = floatval($Data->tplan_plus - $xpcfplan_plus);
                    $xnetofpcfplan_gold = floatval($Data->tplan_gold - $xpcfplan_gold);
                    $xnetofepi = floatval($Data->tepi - $Data->pcfepi);
                    $xlotgpr = $xplangpr = $xplan_plus_gpr = $xplan_gold_gpr = floatval($Data->avggpr);

                    if ($xtlot != 0) {
                        if ($extractme == 'Yes') {
                            $getAvg = Fin_Tbl_Areagpr::select(DB::raw('(gpr*100) as avggpr'))
                                ->where('bookcode', '=', $BrCode)
                                ->where('areaid', '=', $xareaid)
                                ->where('nyear', '=', $xcontyr)
                                ->orderby('nyear')
                                ->first();
                            $xlotgpr = (!$getAvg) ? '-' : floatval($getAvg->avggpr);
                            $xlotugp = round(floatval($Data->pcflot * $xlotgpr) / 100, 2);
                        }
                        $lotarray[] = ["contyr" => $xcontyr, "areaname" => $xareaname, "tlot" => $xtlot, "pcflot" => $xpcflot, "netofpcflot" => $xnetofpcflot, "gpr" => $xlotgpr, "ugp" => $xlotugp];
                    }

                    if ($xtplan != 0) {
                        $getAvg = Fin_Tbl_Areagpr::select(DB::raw('(gpr*100) as avggpr'))
                            ->where('bookcode', '=', $BrCode)
                            ->where('areaname', '=', 'TRIVANTAGE')
                            ->where('nyear', '=', $xcontyr)
                            ->orderby('nyear')
                            ->first();

                        $xplangpr = (!$getAvg) ? '-' : floatval($getAvg->avggpr);
                        $xplanugp = round(floatval($xnetofpcfplan * $xplangpr) / 100, 2);
                        $planarray[] = array("contyr" => $xcontyr, "areaname" => $xareaname, "tplan" => $xtplan, "pcfplan" => $xpcfplan, "netofpcfplan" => $xnetofpcfplan, "xgpr" => $xplangpr, "ugp" => $xplanugp);
                    }
                    if ($xtplan_plus != 0) {
                        $getAvg = Fin_Tbl_Areagpr::select(DB::raw('(gpr*100) as avggpr'))
                            ->where('bookcode', '=', $BrCode)
                            ->where('areaname', '=', 'TRIVANTAGE PLUS')
                            ->where('nyear', '=', $xcontyr)
                            ->orderby('nyear')
                            ->first();

                        $xplan_plus_gpr = (!$getAvg) ? '-' : floatval($getAvg->avggpr);
                        $xplan_plus_ugp = round(floatval($xnetofpcfplan_plus * $xplan_plus_gpr) / 100, 2);
                        $planplusarray[] = array("contyr" => $xcontyr, "areaname" => $xareaname, "tplan_plus" => $xtplan_plus, "pcfplan_plus" => $xpcfplan_plus, "netofpcfplan_plus" => $xnetofpcfplan_plus, "gpr" => $xplan_plus_gpr, "ugp" => $xplan_plus_ugp);
                    }

                    if ($Data->tplan_gold != 0) {
                        $getAvg = Fin_Tbl_Areagpr::select(DB::raw('(gpr*100) as avggpr'))
                            ->where('bookcode', '=', $BrCode)
                            ->where('areaname', 'like', '%GOLD%')
                            ->where('nyear', '=', $xcontyr)
                            ->orderby('nyear')
                            ->first();
                        $xplan_gold_gpr = (!$getAvg) ? '-' : floatval($getAvg->avggpr);
                        $plan_gold_ugp = round(floatval($xnetofpcfplan_gold * $xplan_gold_gpr) / 100, 2);
                        if ($BrCode == '012') {
                            $xplan_gold_gpr = '-';
                            $plan_gold_ugp = '-';
                        }
                        $plangoldarray[] = array("contyr" => $xcontyr, "areaname" => $xareaname, "tplan_gold" => $xtplan_gold, "pcfplan_gold" => $xpcfplan_gold, "netofpcfplan_gold" => $xnetofpcfplan_gold, "gpr" => $xplan_gold_gpr, "ugp" => $plan_gold_ugp);
                    }

                    if ($Data->tepi != 0) {
                        if ($extractme == 'Yes') {
                            $xepi_gpr = 0;
                            $xepi_ugp = 0;
                        }
                        $epiarray[] = array("contyr" => $xcontyr, "areaname" => $xareaname, "tepi" => $xtepi, "pcfepi" => $xpcfepi, "netofpcfepi" => $xnetofepi, "gpr" => $xepi_gpr, "ugp" => $xepi_ugp);
                    }

                    Fin_Contrec::where('brcode', '=', $BrCode)
                        ->where('areaid', '=', $xareaid)
                        ->where('contyr', '=', $xcontyr)
                        ->where(DB::raw('CAST(cutoffdate as DATE)'), '=', $date->start_period)
                        ->update([
                            "ugp_lot" => $xlotugp,
                            "ugp_plan" => $xplanugp,
                            "ugp_plan_plus" => $xplan_plus_ugp,
                            "ugp_epi" => $xepi_ugp,
                        ]);
                }
            }

            $getUGPTotal = Fin_Contrec::select(DB::raw('SUM(ugp_current+ugp_non_current) as total'))
                ->where('brcode', '=', $BrCode)
                ->where('cutoffdate', '=', $date->start_period)
                ->first();

            $chkTotal = !$getUGPTotal || is_null($getUGPTotal->total) ? 0 : $getUGPTotal->total;

            if ($chkTotal == 0) {
                $getDataChk = Fin_Contrec::select('uid as id', 'areaid', 'contyr', DB::raw('SUM(v_current) as c'), DB::raw('SUM(non_current) as nc'), DB::raw('SUM(v_current+non_current) as total_bal'), DB::raw('SUM((cn_lot+cn_plan+cn_plan_plus+cn_epi)-cn_gold) as tcrm'), DB::raw('SUM(ugp_current) as ugpc'), DB::raw('SUM(ugp_non_current) as ugpnc'))
                    ->where('brcode', '=', $BrCode)
                    ->where('cutoffdate', '=', $date->start_period)
                    ->groupby('uid')
                    ->groupby('contyr')
                    ->groupby('areaid')
                    ->groupby('areaname')
                    ->orderby('areaname')
                    ->orderby('contyr')
                    ->get();

                if (count($getDataChk) > 0) {
                    foreach ($getDataChk as $chkData) {
                        $getGPR = Fin_Tbl_Areagpr::select('gpr')
                            ->where('areaid', '=', $chkData->areaid)
                            ->where('nyear', '=', $Data->contyr)
                            ->first();
                        $gpr = floatval($getGPR->gpr);

                        $getTUGP = Fin_Contrec::select(DB::raw('(ugp_lot+ugp_plan+ugp_plan_plus+ugp_epi) as tugp'))
                            ->where('brcode', '=', $BrCode)
                            ->where('areaid', '=', $chkData->ai)
                            ->where('contyr', '=', $Data->yr)
                            ->where('cutoffdate', '=', $date->start_period)
                            ->first();
                        $tugp = (!$getTUGP) ? 0 : floatval($getTUGP->tugp);
                        if ($tugp <= 0) {
                            $ugp_current = $ugp_non_current = 0;
                        } else {
                            //CURRENT
                            $ugp_current = floatval($chkData->c * 0.90 * $gpr);

                            //NON-CURRENT
                            $ugp_non_current = floatval($tugp - $ugp_current);
                        }

                        Fin_Contrec::where('brcode', '=', $BrCode)
                            ->where('uid', '=', $chkData->id)
                            ->where(DB::raw('CAST(cutoffdate as DATE)'), '=', $date->start_period)
                            ->update([
                                "ugp_current" => $ugp_current,
                                "ugp_non_current" => $ugp_non_current,
                                "gpr" => $gpr,
                            ]);
                    }
                }
            }

            $gTotal = 0;
            $gtugp = 0;
            if (count($lotarray) > 0) {
                $ttlot = 0;
                $tpcflot = 0;
                $tnetofpcflot = 0;
                $tugp_lot = 0;
                foreach ($lotarray as $lotData) {
                    $contyr = trim($lotData['contyr']);
                    $areaname = trim($lotData['areaname']);
                    $tlot = floatval($lotData['tlot']);
                    $pcflot = floatval($lotData['pcflot']);
                    $netofpcflot = floatval($lotData['netofpcflot']);
                    $gpr = $lotData['gpr'];
                    $ugp = $lotData['ugp'];
                    if ($gpr > 0 && $ugp == 0) {
                        if ($lotData['gpr'] > 1) {
                            $ugp = (($lotData['netofpcflot'] * $gpr) / 100);
                        } else {
                            $ugp = (($lotData['netofpcflot'] * $gpr));
                        }
                    }
                    $ttlot += $tlot;
                    $tpcflot += $pcflot;
                    $tnetofpcflot += $netofpcflot;
                    $tugp_lot += $ugp;

                    $gTotal += $tlot;
                    $gtugp += $ugp;
                    if ($tlot == 0) {
                        $tlot = '-';
                    } else {
                        $tlot = number_format($tlot, 2);
                    }
                    if ($pcflot == 0) {
                        $pcflot = '-';
                    } else {
                        $pcflot = number_format($pcflot, 2);
                    }
                    if ($netofpcflot == 0) {
                        $netofpcflot = '-';
                    } else {
                        $netofpcflot = number_format($netofpcflot, 2);
                    }
                    if ($gpr == 0) {
                        $gpr = '-';
                    } else {
                        $gpr = number_format($gpr, 2);
                    }
                    if ($ugp == 0) {
                        $ugp = '-';
                    } else {
                        $ugp = number_format($ugp, 2);
                    }

                    if ($tlot != 0) {
                        /////
                        // Show an table here that likes this
                        $addrow["LOT"][] = ["AREA" => $areaname, "YEAR" => $contyr, "CRM" => $tlot, "PCF" => $pcflot, "NETOFPCF" => $netofpcflot, "GPR" => $gpr . "%", "UGP" => $ugp];
                        // <tr>
                        // td = areaname
                        // td = contyr
                        // td = tlot
                        // td = netofpcflot
                        // td = gpr
                        // td = ugp
                        // </tr>
                        /////
                    }
                }
                if ($ttlot == 0) {
                    $ttlot = '-';
                } else {
                    $ttlot = number_format($ttlot, 2);
                }
                if ($tpcflot == 0) {
                    $tpcflot = '-';
                } else {
                    $tpcflot = number_format($tpcflot, 2);
                }
                if ($tnetofpcflot == 0) {
                    $tnetofpcflot = '-';
                } else {
                    $tnetofpcflot = number_format($tnetofpcflot, 2);
                }
                if ($tugp_lot == 0) {
                    $tugp_lot = '-';
                } else {
                    $tugp_lot = number_format($tugp_lot, 2);
                }

                $subTotals["LOT"] = array("CRM" => $ttlot, "PCF" => $tpcflot, "NETOFPCF" => $tnetofpcflot, "UGP" => $tugp_lot);
            }

            if (count($planarray) > 0) {
                $ttplan = 0;
                $tpcfplan = 0;
                $tnetofpcfplan = 0;
                $tugp_plan = 0;
                foreach ($planarray as $pPlan) {
                    $contyr = trim($pPlan['contyr']);
                    $areaname = trim($pPlan['areaname']);
                    $tplan = floatval($pPlan['tplan']);
                    $pcfplan = floatval($pPlan['pcfplan']);
                    $netofpcfplan = floatval($pPlan['netofpcfplan']);
                    $gpr = floatval($pPlan['xgpr']);
                    $ugp = round(floatval($pPlan['ugp']), 2);
                    if ($gpr > 0 && $ugp == 0) {
                        if ($lotData['gpr'] > 1) {
                            $ugp = (($netofpcfplan * $gpr) / 100);
                        } else {
                            $ugp = (($netofpcfplan * $gpr));
                        }
                    }
                    $ttplan += $tplan;
                    $tpcfplan += $pcfplan;
                    $tnetofpcfplan += $netofpcfplan;
                    $tugp_plan += $ugp;

                    $gTotal += $tplan;
                    $gtugp += $ugp;
                    if ($tplan == 0) {
                        $tplan = '-';
                    } else {
                        $tplan = number_format($tplan, 2);
                    }
                    if ($pcfplan == 0) {
                        $pcfplan = '-';
                    } else {
                        $pcfplan = number_format($pcfplan, 2);
                    }
                    if ($netofpcfplan == 0) {
                        $netofpcfplan = '-';
                    } else {
                        $netofpcfplan = number_format($netofpcfplan, 2);
                    }
                    if ($gpr == 0) {
                        $gpr = '-';
                    } else {
                        $gpr = number_format($gpr, 2);
                    }
                    if ($ugp == 0) {
                        $ugp = '-';
                    } else {
                        $ugp = number_format($ugp, 2);
                    }
                    if ($tplan != 0) {
                        $addrow["TRIVANTAGE"][] = array("AREA" => $areaname, "YEAR" => $contyr, "CRM" => $tplan, "PCF" => $pcfplan, "NETOFPCF" => $netofpcfplan, "GPR" => $gpr . "%", "UGP" => $ugp);
                    }
                }

                if ($ttplan == 0) {
                    $ttplan = '-';
                } else {
                    $ttplan = number_format($ttplan, 2);
                }
                if ($tpcfplan == 0) {
                    $tpcfplan = '-';
                } else {
                    $tpcfplan = number_format($tpcfplan, 2);
                }
                if ($tnetofpcfplan == 0) {
                    $tnetofpcfplan = '-';
                } else {
                    $tnetofpcfplan = number_format($tnetofpcfplan, 2);
                }
                if ($tugp_plan == 0) {
                    $tugp_plan = '-';
                } else {
                    $tugp_plan = number_format($tugp_plan, 2);
                }

                $subTotals["TRIVANTAGE"] = array("CRM" => $ttplan, "PCF" => $tpcfplan, "NETOFPCF" => $tnetofpcfplan, "UGP" => $tugp_plan);
            }

            if (count($planplusarray) > 0) {
                $ttplan_plus = 0;
                $tpcfplan_plus = 0;
                $tnetofpcfplan_plus = 0;
                $tugp_plus = 0;

                foreach ($planplusarray as $planPlus) {
                    $contyr = trim($planPlus['contyr']);
                    $areaname = trim($planPlus['areaname']);
                    $tplan_plus = floatval($planPlus['tplan_plus']);
                    $pcfplan_plus = floatval($planPlus['pcfplan_plus']);
                    $netofpcfplan_plus = floatval($planPlus['netofpcfplan_plus']);
                    $gpr = floatval($planPlus['gpr']);
                    $ugp = round(floatval($planPlus['ugp']), 2);
                    if ($gpr > 0 && $ugp == 0) {
                        if ($gpr > 1) {
                            $ugp = (($netofpcfplan_plus * $gpr) / 100);
                        } else {
                            $ugp = (($netofpcfplan_plus * $gpr));
                        }
                    }
                    $ttplan_plus += $tplan_plus;
                    $tpcfplan_plus += $pcfplan_plus;
                    $tnetofpcfplan_plus += $netofpcfplan_plus;
                    $tugp_plus += $ugp;

                    $gTotal += $tplan_plus;
                    $gtugp += $ugp;

                    if ($tplan_plus == 0) {
                        $tplan_plus = '-';
                    } else {
                        $tplan_plus = number_format($tplan_plus, 2);
                    }
                    if ($pcfplan_plus == 0) {
                        $pcfplan_plus = '-';
                    } else {
                        $pcfplan_plus = number_format($pcfplan_plus, 2);
                    }
                    if ($netofpcfplan_plus == 0) {
                        $netofpcfplan_plus = '-';
                    } else {
                        $netofpcfplan_plus = number_format($netofpcfplan_plus, 2);
                    }
                    if ($gpr == 0) {
                        $gpr = '-';
                    } else {
                        $gpr = number_format($gpr, 2);
                    }
                    if ($ugp == 0) {
                        $ugp = '-';
                    } else {
                        $ugp = number_format($ugp, 2);
                    }

                    if ($tlot != 0) {
                        $addrow["TRIVANTAGE PLUS"][] = array("AREA" => $areaname, "YEAR" => $contyr, "CRM" => $tplan_plus, "PCF" => $pcfplan_plus, "NETOFPCF" => $netofpcfplan_plus, "GPR" => $gpr . "%", "UGP" => $ugp);
                    }
                }
                if ($ttplan_plus == 0) {
                    $ttplan_plus = '-';
                } else {
                    $ttplan_plus = number_format($ttplan_plus, 2);
                }
                if ($tpcfplan_plus == 0) {
                    $tpcfplan_plus = '-';
                } else {
                    $tpcfplan_plus = number_format($tpcfplan_plus, 2);
                }
                if ($tnetofpcfplan_plus == 0) {
                    $tnetofpcfplan_plus = '-';
                } else {
                    $tnetofpcfplan_plus = number_format($tnetofpcfplan_plus, 2);
                }
                if ($tugp_plus == 0) {
                    $tugp_plus = '-';
                } else {
                    $tugp_plus = number_format($tugp_plus, 2);
                }

                $subTotals["TRIVANTAGE PLUS"] = array("CRM" => $ttplan_plus, "PCF" => $tpcfplan_plus, "NETOFPCF" => $tnetofpcfplan_plus, "UGP" => $tugp_plus);
            }

            if (count($plangoldarray) > 0) {
                $ttplan_gold = 0;
                $tpcfplan_gold = 0;
                $tnetofpcfplan_gold = 0;
                $tugp_gold = 0;
                foreach ($plangoldarray as $goldPlan) {
                    $contyr = trim($goldPlan["contyr"]);
                    $areaname = trim($goldPlan["areaname"]);
                    $tplan_gold = floatval($goldPlan["tplan_gold"]);
                    $pcfplan_gold = floatval($goldPlan["pcfplan_gold"]);
                    $netofpcfplan_gold = floatval($goldPlan["netofpcfplan_gold"]);
                    $ugp = round(floatval($goldPlan["ugp"], 2));

                    if ($gpr > 0 && $ugp == 0) {
                        if ($gpr > 1) {
                            $ugp = (($netofpcfplan_gold * $gpr) / 100);
                        } else {
                            $ugp = (($netofpcfplan_gold * $gpr));
                        }
                    }
                    $ttplan_gold = $tplan_gold;
                    $tpcfplan_gold = $pcfplan_gold;
                    $tnetofpcfplan_gold = $netofpcfplan_gold;
                    $tugp_gold = $ugp;

                    $gTotal += $tplan_gold;
                    $gtugp += $ugp;

                    if ($tplan_gold == 0) {
                        $tplan_gold = '-';
                    } else {
                        $tplan_gold = number_format($tplan_gold, 2);
                    }
                    if ($pcfplan_gold == 0) {
                        $pcfplan_gold = '-';
                    } else {
                        $pcfplan_gold = number_format($pcfplan_gold, 2);
                    }
                    if ($netofpcfplan_gold == 0) {
                        $netofpcfplan_gold = '-';
                    } else {
                        $netofpcfplan_gold = number_format($netofpcfplan_gold, 2);
                    }
                    if ($gpr == 0) {
                        $gpr = '-';
                    } else {
                        $gpr = number_format($gpr, 2);
                    }
                    if ($ugp == 0) {
                        $ugp = '-';
                    } else {
                        $ugp = number_format($ugp, 2);
                    }

                    if ($tplan_gold != 0) {
                        $addrow["TRIVANTAGE GOLD"] = array("AREA" => $areaname, "YEAR" => $contyr, "CRM" => $tplan_gold, "PCF" => $pcfplan_gold, "NETOFPCF" => $netofpcfplan_gold, "GPR" => $gpr, "UGP" => $ugp);
                    }
                }
                if ($ttplan_gold == 0) {
                    $ttplan_gold = '-';
                } else {
                    $ttplan_gold = number_format($ttplan_gold, 2);
                }
                if ($tpcfplan_gold == 0) {
                    $tpcfplan_gold = '-';
                } else {
                    $tpcfplan_gold = number_format($tpcfplan_gold, 2);
                }
                if ($tnetofpcfplan_gold == 0) {
                    $tnetofpcfplan_gold = '-';
                } else {
                    $tnetofpcfplan_gold = number_format($tnetofpcfplan_gold, 2);
                }
                if ($tugp_gold == 0) {
                    $tugp_gold = '-';
                } else {
                    $tugp_gold = number_format($tugp_gold, 2);
                }

                $subTotals["TRIVANTAGE GOLD"] = array("CRM" => $ttplan_gold, "PCF" => $tpcfplan_gold, "NETOFPCF" => $tnetofpcfplan_gold, "UGP" => $tugp_gold);
            }

            if (count($epiarray) > 0) {
                $ttepi = 0;
                $tpcfepi = 0;
                $tnetofpcfepi = 0;
                $tugp_epi = 0;
                foreach ($epiarray as $Epi) {
                    $contyr = trim($Epi["contyr"]);
                    $areaname = trim($Epi["areaname"]);
                    $tepi = floatval($Epi["tepi"]);
                    $pcfepi = floatval($Epi["pcfepi"]);
                    $netofpcfepi = floatval($Epi["netofpcfepi"]);
                    $gpr = floatval($Epi["gpr"]);
                    $ugp = round(floatval($Epi["ugp"]), 2);
                    if ($gpr > 0 && $ugp == 0) {
                        if ($gpr > 1) {
                            $ugp = (($netofpcfepi * $gpr) / 100);
                        } else {
                            $ugp = (($netofpcfepi * $gpr));
                        }
                    }
                    $ttepi += $tepi;
                    $tpcfepi += $pcfepi;
                    $tnetofpcfepi += $netofpcfepi;
                    $tugp_epi += $ugp;

                    $gTotal += $tepi;
                    $gtugp += $ugp;
                    if ($tepi == 0) {
                        $tepi = '-';
                    } else {
                        $tepi = number_format($tepi, 2);
                    }
                    if ($pcfepi == 0) {
                        $pcfepi = '-';
                    } else {
                        $pcfepi = number_format($pcfepi, 2);
                    }
                    if ($netofpcfepi == 0) {
                        $netofpcfepi = '-';
                    } else {
                        $netofpcfepi = number_format($netofpcfepi, 2);
                    }
                    if ($gpr == 0) {
                        $gpr = '-';
                    } else {
                        $gpr = number_format($gpr, 2);
                    }
                    if ($ugp == 0) {
                        $ugp = '-';
                    } else {
                        $ugp = number_format($ugp, 2);
                    }

                    if ($tepi != 0) {
                        $addrow["EPI"][] = array("AREA" => $areaname, "YEAR" => $contyr, "CRM" => $tepi, "PCF" => $pcfepi, "NETOFPCF" => $netofpcfepi, "GPR" => $gpr, "UGP" => $ugp);
                    }
                }
                if ($ttepi == 0) {
                    $ttepi = '-';
                } else {
                    $ttepi = number_format($ttepi, 2);
                }
                if ($tpcfepi == 0) {
                    $tpcfepi = '-';
                } else {
                    $tpcfepi = number_format($tpcfepi, 2);
                }
                if ($tnetofpcfepi == 0) {
                    $tnetofpcfepi = '-';
                } else {
                    $tnetofpcfepi = number_format($tnetofpcfepi, 2);
                }
                if ($tugp_epi == 0) {
                    $tugp_epi = '-';
                } else {
                    $tugp_epi = number_format($tugp_epi, 2);
                }

                $subTotals["EPI"] = array("CRM" => $ttepi, "PCF" => $tpcfepi, "NETOFPCF" => $tnetofpcfepi, "UGP" => $tugp_epi);
            }

            if ($gTotal > 0) {
                if (round($TCHK) != round($gTotal)) {
                    $tag = "*";
                }
                $subTotals["GrandTotal"] = array("gTotal" => number_format($gTotal, 2), "gtugp" => number_format($gtugp, 2));
            }

            //return $subTotals;
            $head = (object) [
                // 'draft' => $draft,
                'branch_details' => $BusName,
                'title' => 'UNREALIZED GROSS PROFIT ANALYSIS',
                'period_covered' => Carbon::parse($date->start_period)->format("m/d/Y") . ' - ' . Carbon::parse($date->end_period)->format("m/d/Y"),
            ];
            $footer['draft'] = 'Run Date: ';
            $footer['print_name'] = "UNREALIZED GROSS PROFIT ANALYSIS";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($date->start_period)->format("m/d/Y") . ' - ' . Carbon::parse($date->end_period)->format("m/d/Y");
            $pdfile = "UGP_ANALYSIS_" . date("MY", strtotime($date->start_period)) . ".pdf";
            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.FinancialStatement.UGP.ugp-analysis',
                ['header' => $head, "Rows" => $addrow, "Totals" => $subTotals, 'footer' => $footer]
            )->setPaper('Folio', 'landscape');

            return $pdf->stream($pdfile);
        } catch (QueryException $e) {

            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 400);
        }
    }
}
