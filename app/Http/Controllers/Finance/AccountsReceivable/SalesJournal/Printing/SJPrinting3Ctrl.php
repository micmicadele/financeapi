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

class SJPrinting3Ctrl extends Controller
{




    //--SJ PRINT 3
    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);

        $brcode = $branch_code;
        $date1 = $date_from;
        $date2 = $date_to;
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date1)) . "/1/" . date("Y", strtotime($date1))));
        $endmonth = date("m/t/Y", strtotime($date1));
        $monthof = date("F Y", strtotime($date1));
        $period = $date1 == $date2 ? $date1 : $date1 . " - " . $date2;
        $dis_jvno = date("Y-m", strtotime($date1)) . "-02";

        if ($brcode == '018') {
            $database = "IARS";
        } else {
            $database = "IARS_" . $brcode;
        }

        //-- crypts and entombments
        $cryptlots = DB::connection($database)
            ->table('tLots')
            ->select('AreaId', 'LotType')
            ->where('LotType', 'crypt')
            ->distinct()
            ->get();


        if ($date1 == $begmonth && $date2 == $endmonth)
            $thisperiod = "For the month of " . $monthof;
        else
            $thisperiod = "Covered Period: " . $period;

        $arrentry = [];
        $arrjvent = [];
        $arrnolots = [];
        $arrtrivplan = [];

        $record = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        if (!$record) {
            return response()->json(['message' => "No data!"], 400);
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
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 2)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null && $rschk->isNotEmpty()) {
            $withdata = "yes";
        }
        // return $rschk;

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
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

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco["areaid"]);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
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

                return $rslot;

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
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "installment",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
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

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 2)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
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

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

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

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of if


        //-- Cash
        //-- Lot
        $withdata = "no";
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 1)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null && $rschk->isNotEmpty()) {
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
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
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

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco["areaid"]);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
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
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 1)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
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

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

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
        } //--end of if

        //-- SJ Entries
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $juanslife = SalesJournalHead::where('brcode', $brcode)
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
                            ->where('bookcode', '!=', $brcode);
                    })
                    ->whereNotIn('areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', $brcode)
                            ->where('expansion', 1);
                    });
            })
            ->selectRaw('SUM(juanslife * 12) AS jl')
            ->value('jl');
    }
}
