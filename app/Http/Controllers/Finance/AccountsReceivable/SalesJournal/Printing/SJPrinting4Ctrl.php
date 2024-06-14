<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


final class SJPrinting4Ctrl extends Controller
{
    // --SJ PRINT 4
    public function print($date_from, $date_to, $brcode)
    {
        set_time_limit(0);

        $date1 = $date_from;
        $date2 = $date_to;
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date1)) . "/1/" . date("Y", strtotime($date1))));
        $endmonth = date("m/t/Y", strtotime($date1));
        $monthof = date("F Y", strtotime($date1));
        $period = $date1 == $date2 ? $date1 : $date1 . " - " . $date2;
        $dis_jvno = date("Y-m", strtotime($date1)) . "-02";

        if ($date1 == $begmonth && $date2 == $endmonth)
            $thisperiod = "For the month of " . $monthof;
        else
            $thisperiod = "Covered Period: " . $period;


        $arrentry = [];
        $arrjvent = [];
        $arrnolots = [];
        $arrtrivplan = [];
        $no_data = $this->getRecord($brcode, $date1, $date2, $type = 'lots');
        if ($no_data) {
            return $no_data;
        }
        $branch = LBBranch::where('brcode', $brcode)->first();

        // Check if a branch was found
        if ($branch) {
            $brloc = strtoupper(trim($branch->BrLoc));
            $address = strtoupper(trim($branch->BrAddress));
        }

        //-- Installment
        //-- Lot
        $withdata = "no";
        $rschk = $this->getRecordCount($brcode, $date1, $date2);

        // Check if a record was found
        if ($rschk) {
            $withdata = "yes";
        }

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = $this->getLotType($brcode, $date1, $date2);
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";
            }

            //-- Dev cost
            $rsdc = areaGPR::where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->where('nyear', $nyear)
                ->select('devcost')
                ->first();


            // Check if a record was found
            if ($rsdc) {
                $devcost = round(floatval($rsdc->devcost), 2);
            }

            $headuid = SalesJournalLot::where('areaid', $areaid)
                ->where('saletype', '<>', 1)
                ->distinct()
                ->pluck('headuid')
                ->toArray();

            $rslot = SalesJournalHead::where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0)
                ->whereIn('uid', $headuid)
                ->orderBy('contno')
                ->get();
            // return response()->json($rslot);
            // Check if any records were found
            if ($rslot->isNotEmpty()) {
                foreach ($rslot as $row1) {
                    $headuid = $row1->uid;
                    $contdate = substr($row1->contdate, 0, 10);
                    $contno = $row1->contno;
                    $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                    $prevcn = is_null($row1->prevcn) ? "" : trim($row1->prevcn);
                    $prevcp = $row1->prevcp == 0 ? "" : $row1->prevcp;
                    $prevlots = $row1->prevlots == 0 ? "" : $row1->prevlots;
                    $rem = "";

                    if ($buyer == "CANCELLED") {
                        continue;
                    }

                    //-- Transtype
                    $apprinc = 0;
                    $fromupg = "no";
                    $rsupg = SalesJournalLot::where('headuid', $headuid)
                        ->where('areaid', $areaid)
                        ->select('transtype', 'appraisal')
                        ->get();

                    // Check if any records were found
                    if ($rsupg->isNotEmpty()) {
                        foreach ($rsupg as $row) {
                            $transtype = strtoupper(trim($row->transtype));
                            $appraisal = round(floatval($row->appraisal), 2);

                            if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                $fromupg = "yes";
                                $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                            }

                            if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                            }
                        }
                        //-- Lots
                        $rsdetail = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->selectRaw('SUM(nolots) AS col1, SUM(amount) AS col2, SUM(docfee) AS col3, SUM(pcf) AS col4, SUM(amount - pcf + docfee) AS col5')
                            ->first();

                        // Check if any records were found
                        if ($rsdetail) {
                            $newlots = intval($rsdetail->col1);
                            $newcp = round(floatval($rsdetail->col2), 2);
                            $newdocfee = round(floatval($rsdetail->col3), 2);
                            $newpcf = round(floatval($rsdetail->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc);
                                $newpcf = round($newcp * 0.1, 2);
                            }

                            // Calculate newsales
                            $newsales = $newcp - $newpcf + $newdocfee;

                            $inst_area_lot += $newlots;
                            $inst_area_contrec += $newcp;
                            $inst_area_docfee += $newdocfee;
                            $inst_area_pcf += $newpcf;
                            $inst_area_sales += $newsales;

                            $inst_total_lot += $newlots;
                            $inst_total_contrec += $newcp;
                            $inst_total_docfee += $newdocfee;
                            $inst_total_pcf += $newpcf;
                            $inst_total_sales += $newsales;

                            $arrjvent[] = [
                                "contrec" => $newcp,
                                "docfee" => $newdocfee,
                                "pcf" => $newpcf,
                                "sales" => $newsales,
                                "type" => "installment",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrentry[] = [
                        "contrec" => $inst_total_contrec,
                        "docfee" => $inst_total_docfee,
                        "pcf" => $inst_total_pcf,
                        "sales" => $inst_total_sales,
                        "type" => "installment",
                        "payfor" => "lot",
                        "triv" => ""
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

        }
        return response()->json($withdata);
    }
    public function getLotType($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->distinct()
                ->get();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }
    public function getRecordCount($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->first();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }
    public function getRecord($brcode, $date1, $date2, $type)
    {

        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->first();

            if (empty($lot)) {
                return response()->json(['message' => "NOTICE: No data found!"], 400);
            }
        }
    }

}
