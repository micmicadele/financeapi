<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;


final class SJPrintingMotherCtrl extends Controller
{
    // --SJ PRINT 4
    public function SJPrint($date_from, $date_to, $brcode)
    {
        set_time_limit(0);

        $date1 = date("m/d/Y", strtotime($date_from));
        $date2 = date("m/d/Y", strtotime($date_to));
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date_from)) . "/1/" . date("Y", strtotime($date_from))));
        $endmonth = date("m/t/Y", strtotime($date_to));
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

                            // $arrjvent[] = [
                            //     "contrec" => $newcp,
                            //     "docfee" => $newdocfee,
                            //     "pcf" => $newpcf,
                            //     "sales" => $newsales,
                            //     "type" => "installment",
                            //     "payfor" => $payfor1,
                            //     "triv" => ""
                            // ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "installment",
                        "devcost" => $devcost
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "nolots" => $inst_area_lot,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = $this->getTrivantageType($brcode, $date1, $date2);

            if ($rschk) {
                $withdata = 'yes';
            }

            if ($withdata == 'yes') {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";
                $rstriv = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', $brcode)
                                    ->where('expansion', 1);
                            })
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', '!=', $brcode);
                            });
                    })
                    ->orderBy('contno')
                    ->get();

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";

                        if ($buyer == "CANCELLED") {
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if (empty($trivtypes)) {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }

                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;
                        $rsdetail = null;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of lot installemnt

        //-- Cash
        //-- Lot
        $withdata = "no";

        //Get Lot Record
        $rschk = $this->getLotRecord($brcode, $date1, $date2);
        // Check if a record was found
        if ($rschk !== null) {
            $withdata = "yes";
        }

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            $rsarea = $this->getLotType($brcode, $date1, $date2);

            foreach ($rsarea as $row) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->select('devcost')
                    ->first();
                if ($rsdc) {
                    $devcost = round(floatval($rsdc->devcost), 2);
                }

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', '<>', 1);
                    })
                    ->orderBy('contno')
                    ->get();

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
                        }
                        $rsupg = null;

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
                                "type" => "cash",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "cash",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //-- end

            //-- Trivantage
            $withdata = "no";

            $rschk = $this->getTopSalesJournalTriv($brcode, $date1, $date2);
            if ($rschk) {
                $withdata = "yes";

            }

            if ($withdata == "yes") {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";
                $rstriv = $this->getSalesJournalHeadTriv($brcode, $date1, $date2);

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";
                        if ($buyer == "CANCELLED") {
                            continue;
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 1)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if ($trivtypes == "") {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }
                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        //-- Plan
                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 1)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;
                        $rsdetail = null;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        }//--end cash lot


        //-- COMPLETE LIST
        //-- Lot
        $rschk = $this->getRecordCount($brcode, $date1, $date2);

        // Check if a record was found
        if ($rschk) {
            $withdata = "yes";
        }

        if ($withdata == 'yes') {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = $this->getDistinctAreas($brcode, $date1, $date2);
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;

                $headuids = SalesJournalLot::where('areaid', $areaid)
                    ->pluck('headuid');

                // Main query: Get the records from `fin_tbl_sjhead` that match the criteria
                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', $headuids)
                    ->orderBy('contno')
                    ->get();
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

                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $transtype = strtoupper(trim($row->transtype));
                                    $appraisal = round(floatval($row->appraisal), 2);
                                    $fromupg = "yes";
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                                }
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
                                "type" => "complete",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                }
            }
        } //--end of lot complete

        //-- COMPLETE LIST
        //-- Trivantage
        $withdata = "no";
        $rschk = $this->getCompleteTrivantage($brcode, $date1, $date2);
        if ($rschk != null) {
            $withdata = "yes";
        }
        if ($withdata == "yes") {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;

            $rstriv = $this->getCompleteRsTriv($brcode, $date1, $date2);
            if ($rstriv->isNotEmpty()) {
                foreach ($rstriv as $row1) {
                    $headuid = $row1->uid;
                    $contdate = substr($row1->contdate, 0, 10);
                    $contno = $row1->contno;
                    $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                    $rem = "";

                    if ($buyer == "CANCELLED") {
                    }
                    //--Plan
                    $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                        ->where('headuid', $headuid)
                        ->get();

                    $planamt = $rsdetail->col1 ?? 0;
                    $salesamt = $rsdetail->col2 ?? 0;

                    if ($planamt > 0) {
                        $inst_total_contrec += $planamt;
                        $inst_total_sales += $salesamt;
                    }
                }
            }
        }//--end of Trivantage

        //-- SJ Entries
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;
        $halfcount = 0;
        //-- Juan's life
        $rs = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_sjlot')
                    ->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                        $innerQuery->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', '<>', $brcode);
                    })
                    ->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                        $innerQuery->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', $brcode)
                            ->where('expansion', 1);
                    });
            })
            ->get(['juanslife', 'term']);

        foreach ($rs as $jls) {
            $jl = is_null($jls->juanslife) ? 0 : round(floatval($jls->juanslife), 2);
            $term = is_null($jls->term) ? 0 : intval($jls->term);

            if ($jl > 0) {
                $juancount += 1;
                if ($term < 12) { // Update for terms less than 12
                    $halfcount += .5;
                    $juanslife += ($jl * $term);
                } else {
                    $juanslife += ($jl * 12);
                }
            }
        }
        $rs = null;
        $juancount = is_null($juancount) ? 0 : intval($juancount);
        $juanincome = round(90 * $juancount, 2);
        $juanremit = $juanslife - $juanincome;
        $arrsj = [
            ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-02", "acctname" => "CONTRACTS RECEIVABLE PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-03", "acctname" => "CONTRACTS RECEIVABLE PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-05", "acctname" => "CONTRACTS RECEIVABLE ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-06", "acctname" => "CONTRACTS RECEIVABLE GOLD", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 500-10", "acctname" => "PREPAID INSURANCE - JUAN`S LIFE", "debit" => $juanslife, "credit" => 0],
            ["acctcode" => "200 1400", "acctname" => "RESERVE FOR PERPETUAL CARE FUND", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 600-32", "acctname" => "DUE TO ETERNAL PLANS INC JUAN`S LIFE", "debit" => 0, "credit" => $juanremit],
            ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-04", "acctname" => "INSTALLMENT SALES - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 400-30", "acctname" => "MISCELLANEOUS INCOME - JUAN`S LIFE", "debit" => 0, "credit" => $juanincome]
        ];
        foreach ($arrentry as $row) {
            $trivtypes = trim($row['triv']);
            if (trim($row['payfor'] == 'lot')) {
                foreach ($arrsj as &$myrow) {
                    if (trim($myrow["acctcode"]) == "100 200-01") {
                        $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-01") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "plan") {
                foreach ($arrsj as &$myrow) {
                    if ($trivtypes == "TRIVANTAGE GOLD") {
                        if (trim($myrow["acctcode"]) == "100 200-06") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                        }
                    } else {
                        if (trim($myrow["acctcode"]) == "100 200-02") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                        }
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-03") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
        }
        //-- End SJ Entries

        //-- JV Entries
        $arr_jv = [
            ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-04", "acctname" => "INSTALLMENT SALES - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 600-03", "acctname" => "DEVELOPMENT COST - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 600-04", "acctname" => "DEVELOPMENT COST - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-02", "acctname" => "UNREALIZED GROSS PROFIT PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-03", "acctname" => "UNREALIZED GROSS PROFIT PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-04", "acctname" => "UNREALIZED GROSS PROFIT CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-05", "acctname" => "UNREALIZED GROSS PROFIT ENTOMBMENT", "debit" => 0, "credit" => 0]
        ];

        $totaldevcost = 0;
        foreach ($arrnolots as $row) {
            $totaldevcost += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
        }
        $arr_jv[] = ["acctcode" => "100 600-02", "acctname" => "DEVELOPMENT COST - LOTS", "debit" => 0, "credit" => $totaldevcost];
        $totalsales1 = 0;
        $totalsales2 = 0;

        foreach ($arrentry as $row) {
            if (trim($row["payfor"]) == "lot") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-01") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "plan") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-03") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
        }
        $unrealized_gp = $totalsales1 - $totaldevcost;
        $arr_jv[] = ["acctcode" => "200 400-01", "acctname" => "UNREALIZED GROSS PROFIT LOT", "debit" => 0, "credit" => $unrealized_gp];
        $dis_trivgold = 0;
        foreach ($arrtrivplan as $row) {
            if ($trim(strtoupper($row['trivtype'])) == "TRIVANTAGE GOLD") {
                $dis_trivgold += round(floatval($row['sales']), 2);
            }
            if ($dis_trivgold > 0) {
                $arr_jv[] = ["acctcode" => "200 600-31", "acctname" => "DUE TO ETERNAL PLANS INC - TRIVANTAGE GOLD", "debit" => 0, "credit" => $dis_trivgold];
            }
        }
        $dis_trivplan = $totalsales2 - $dis_trivgold;

        if ($dis_trivplan > 0) {

            $duetoepi = 0;
            $ugp_plan = $dis_trivplan;
            $rstrivgpr = areaGPR::where('brcode', $brcode)
                ->where('areaname', 'TRIVANTAGE')
                ->orderBy('nyear')
                ->first('gpr');

            if ($rstrivgpr->gpr > 0) {
                $ugp_plan = round($dis_trivplan * $rstrivgpr->gpr, 2);
            }
            $rstrivgpr = null;
            $arr_jv[] = ["acctcode" => "200 400-02", "acctname" => "UNREALIZED GROSS PROFIT PLAN", "debit" => 0, "credit" => $ugp_plan];
            if ($ugp_plan < $dis_trivplan) {
                $duetoepi = $dis_trivplan - $ugp_plan;
                $arr_jv[] = ["acctcode" => "200 300", "acctname" => "DUE TO ETERNAL PLANS INC. - TRIVANTAGE", "debit" => 0, "credit" => $duetoepi];
            }
        }
        $pedeinsert = "yes";
        if ($date1 == $begmonth && $date2 == $endmonth) {
            $rschecklang = SalesJournalJv::where('brcode', $brcode)
                ->where('brcode', $brcode)
                ->where('expansion', 0)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->where('posted', 1)
                ->first();
            $delete = SalesJournalJv::where('brcode', $brcode)
                ->where('brcode', $brcode)
                ->where('expansion', 0)
                ->where('date1', $date1)
                ->where('date2', $date2);

            ///Detele
            // $delete->delete();
        }

        //CLOSING ENTRY

        $totaldebit = 0;
        $totalcredit = 0;
        $credit;
        foreach ($arr_jv as $row) {
            $acctcode = $row['acctcode'];
            $acctname = str_replace("Ñ", "N", utf8_encode($row['acctname']));
            $debit = round(floatval($row['debit']), 2);
            $credit = round(floatval($row['credit']), 2);
            $totaldebit += $debit;
            $totalcredit += $credit;

            $cdebit = $debit == 0 ? '' : number_format($debit, 2);
            $ccredit = $credit == 0 ? '' : number_format($credit, 2);


            if ($debit != 0 || $credit != 0) {
                if ($pedeinsert == 'yes') {
                    if ($date1 == $begmonth && $date2 == $endmonth) {

                        // TODO: insert fucntion 
                        // SalesJournalJv::insert([
                        //     'jvnumber' => $dis_jvno,
                        //     'brcode' => $brcode,
                        //     'bookcode' => $brcode,
                        //     'acctcode' => $acctcode,
                        //     'acctname' => $acctname,
                        //     'debit' => $debit,
                        //     'credit' => $credit,
                        //     'date1' => $date1,
                        //     'date2' => $date2,
                        //     'posted' => 1
                        // ]);
                        DB::commit();
                    }

                }
            }
        }
        // return response()->json($ccredit);

    }
    public function getCompleteRsTriv($brcode, $date1, $date2)
    {

        $area_gp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $area_gp1 = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $headuids = SalesJournalLot::whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->distinct()
            ->pluck('headuid')
            ->toArray();


        $chunkSize = 2000;
        $chunks = array_chunk($headuids, $chunkSize);

        $results = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $sj_head = SalesJournalHead::where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->orderBy('contno')
                ->get();

            $results = $results->merge($sj_head);
        }
        return $results;
    }

    public function getCompleteTrivantage($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $area_gp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $area_gp1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->pluck('headuid')
            ->toArray();

        $sj_triv = SalesJournalTrivantage::whereIn('headuid', $lots)
            ->first();

        return $sj_triv;
    }
    public function getSalesJournalHeadTriv($brcode, $date1, $date2)
    {

        $area_gp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        $area_gp1 = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $headuids = SalesJournalLot::whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->distinct()
            ->pluck('headuid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($headuids, $chunkSize);
        $sj_heads = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $chunkResults = SalesJournalHead::where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->orderBy('contno')
                ->get();

            $sj_heads = $sj_heads->merge($chunkResults);
        }
        return $sj_heads;
    }
    public function getTopSalesJournalTriv($brcode, $date1, $date2)
    {

        $area_gp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid');


        $area_gp1 = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid');

        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid');

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->pluck('headuid')
            ->toArray();

        $sj_triv = SalesJournalTrivantage::whereIn('headuid', $lots)
            ->where('saletype', 1)
            ->first();

        return $sj_triv;
    }

    public function getTrivantageType($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $area_gp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $area_gp1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->pluck('headuid')
            ->toArray();

        $sj_triv = SalesJournalTrivantage::whereIn('headuid', $lots)
            ->where('saletype', 2)
            ->first();
        if (empty($sj_triv)) {
            return response()->json(['message' => 'No Data!']);
        }
        return $sj_triv;
    }
    public function getDistinctAreas($brcode, $date1, $date2)
    {
        $sjHead = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid');

        $areaGp = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid');

        $areaGp1 = AreaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid');

        $areas = SalesJournalLot::whereIn('headuid', $sjHead)
            ->whereNotIn('areaid', $areaGp)
            ->whereNotIn('areaid', $areaGp1)
            ->distinct()
            ->orderBy('areaname')
            ->get(['areaid', 'areaname']);

        return $areas;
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
                ->orderBy('areaname')
                ->get();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }
    public function getLotRecord($brcode, $date1, $date2)
    {
        $sj_head_uids = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->select('uid');

        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->select('areaid');

        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->select('areaid');


        $lot = SalesJournalLot::whereIn('headuid', $sj_head_uids)
            ->where('saletype', 1)
            ->whereNotIn('areaid', $area_gpr_1)
            ->whereNotIn('areaid', $area_gpr_2)
            ->first();

        if (!$lot) {
            return response()->json(['message' => 'No Data!']);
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
