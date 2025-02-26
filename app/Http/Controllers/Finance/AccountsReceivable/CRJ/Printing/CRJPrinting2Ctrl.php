<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class CRJPrinting2Ctrl extends Controller
{
    public function printCRJPrint2($wc_empid, $wc_brcode, $brcode, $start_period, $end_period)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $brname = "";
        $braddr = "";
        $otherbrname = "";
        $crjdata =
            $newcoa = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($start_period));

        $repyear = date("Y", strtotime($end_period));
        $curyear = date("Y");

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $crj_details = CRJHead::select(
            'uid',
            'brcode',
            'orsource',
            'ornumber',
            'ordate',
            'contractnumber',
            'payee',
            'amount',
            'posted',
            'cash',
            'card',
            'chk',
            'orstatus',
            'remarks',
            'netvat',
            'vat',
            'vatincome',
            'vatrate',
            'origsource',
            'areaid'
        )
            ->where('brcode', $brcode)
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                    ->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                    ->orWhere(function ($query) use ($brcode) {
                        $query->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                            ->where('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (count($crj_details) <= 0) {
            return response()->json(['message' => 'Cash Receipt Journal is not found.'], 400);
        }

        // ACCOUNT CODES
        $coa = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = "";

            $lbcoa = LBCoa::select('acctname')->where('acctcode', $acctcode)->first();

            $acctname = is_null($lbcoa->acctname) ? "" :
                trim(str_replace("Ñ", "N", $lbcoa->acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // START HERE
        $gpr = areaGPR::select('areaid', 'areaname', 'bookcode')
            ->where('brcode', '=', $brcode)
            ->where('expansion', '=', 1)
            ->distinct()
            ->get();

        if (count($gpr) <= 0) {
        }

        $bookcode = $gpr[0]->bookcode;

        // GET BRANCH
        $branch_details = $this->getBranch($brcode);
        $other_branch_details = $this->getBranch($bookcode);

        foreach ($gpr as $data) {
            $areaid = trim($data["areaid"]);
            $areaname = trim($data["areaname"]);

            $crj_details = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', '=', $brcode)
                ->where('areaid', '=', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            foreach ($crj_details as $details) {
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $or_details = CRJHead::where('brcode', '=', $brcode)
                    ->where('orsource', '=', $orsource)
                    ->where('ornumber', '=', $ornumber)
                    ->where('uid', '=', $headuid)
                    ->where('areaid', '=', $areaid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $ordate = substr($or_details->ordate, 0, 10);
                $contnumber = trim($or_details->contractnumber);
                $amount = number_format(round(floatval($or_details->amount), 2), 2);

                // Check if contract is epi
                $epi = SJHead::select('epi')
                    ->where('brcode', '=', $brcode)
                    ->where('contno', '=', $contnumber)
                    ->where('epi', '=', 1)
                    ->first();

                $cntype = (!empty($epi) > 0) ? "epi" : "";

                $coltype = "";
                $principal = "";
                $interest = "";
                $intvat = "";
                $acctcode = "";
                $debit = "";
                $credit = "";
                $sunvat = "";

                $or_details = CRJHead::where('brcode', '=', $brcode)
                    ->where('orsource', '=', $orsource)
                    ->where('ornumber', '=', $ornumber)
                    ->where('uid', '=', $headuid)
                    ->where('areaid', '=', $areaid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                if ($or_details) {

                    $crj_lot_details = CRJLot::where('brcode', '=', $brcode)
                        ->where('orsource', '=', $orsource)
                        ->where('ornumber', '=', $ornumber)
                        ->where('headuid', '=', $headuid)
                        ->where('paytype', '<>', 'reserve')
                        ->get();

                    if ($crj_lot_details) {

                        foreach ($crj_lot_details as $row2) {
                            $coltype .= $row2["paytype"] . "<br>";
                            if (floatval($row2["principal"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row2["principal"]), 2);
                            if (floatval($row2["interest"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row2["interest"]), 2);
                            if (floatval($row2["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row2["vat"]), 2);

                            $detailpri += round(floatval($row2["principal"]), 2);
                            $detailint += round(floatval($row2["interest"]), 2);

                            $principal .= $p1 . "<br>";
                            $interest .= $p2 . "<br>";
                            $intvat .= $p3 . "<br>";
                        }
                    }

                    $sundries = CRJSundries::where('brcode', '=', $brcode)
                        ->where('orsource', '=', $orsource)
                        ->where('ornumber', '=', $ornumber)
                        ->where('headuid', '=', $headuid)
                        ->get();

                    if ($sundries) {
                        foreach ($sundries as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            $acctcode .= $row3["acctcode"] . "<br>";
                            if (floatval($row3["debit"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row3["debit"]), 2);
                            if (floatval($row3["credit"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row3["credit"]), 2);
                            if (floatval($row3["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row3["vat"]), 2);

                            $debit .= $p1 . "<br>";
                            $credit .= $p2 . "<br>";
                            $sunvat .= $p3 . "<br>";

                            for ($i = 0; $i < count($newcoa); $i++) {
                                $comp_acde = trim($newcoa[$i]["acctcode"]);
                                if ($comp_acde == $dis_acde) {
                                    $newdr = round(floatval(str_replace(",", "", $newcoa[$i]["debit"])), 2) + $dis_debit;
                                    $newcr = round(floatval(str_replace(",", "", $newcoa[$i]["credit"])), 2) + $dis_credit;
                                    break;
                                }
                            }
                        }
                    }
                }
            }
            $data = [
                "brcode" => $brcode,
                "orsrc" => $orsource,
                "ordate" => $ordate,
                "ornum" => $ornumber,
                "contnum" => $contnumber,
                "payee" => $payee,
                "amount" => $amount,
                "paytype" => $coltype,
                "principal" => $principal,
                "interest" => $interest,
                "acctcode" => $acctcode,
                "debit" => $debit,
                "credit" => $credit,
                "uid" => $headuid,
                "orstatus" => $orstatus,
                "intvat" => $intvat,
                "sunvat" => $sunvat,
                "cntype" => $cntype
            ];

            array_push($crjdata, $data);
        }

        $orsrcs = array_unique(array_map(function ($i) {
            return $i["orsrc"];
        }, $crjdata));

        foreach ($orsrcs as $rsrow) {
            $dis_source = trim($rsrow);
            $dis_srcname = "";

            $source_name = ORSource::select('sourcename')
                ->where('sourcecode', '=', $dis_source)
                ->first();

            if (count($source_name) > 0)
                $dis_srcname = is_null($source_name->sourcename["sourcename"]) ? "" :
                    strtoupper(trim($source_name->sourcename));

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;
            $granddr = 0;
            $grandcr = 0;
            $grandevat = 0;
            $rowcounter = 0;
            $totalprincipal = 0;
            $totalinterest = 0;

            // START PRINTING
            foreach ($crjdata as $data) {
                $rowcounter++;
                $dis_acde = trim($row["acctcode"]);
                $dis_evat = 0;

                if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                else $contnumprint = $row["contnum"];

                $arr_intvat = explode("<br>", $row["intvat"]);
                $arr_sunvat = explode("<br>", $row["sunvat"]);

                foreach ($arr_intvat as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($arr_sunvat as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                }

                if ($dis_evat == 0) $myevat = "-";
                else $myevat = number_format($dis_evat, 2);
            }
            $grandcr += $totalprincipal + $totalinterest;

            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotalprin = 0;
            $sumtotalcrypt = 0;
            $sumtotalinte = 0;
            $sumtotalintecrypt = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($crjdata as $suma) {
                if (trim($suma["orsrc"]) == $dis_source) {
                    $disprin = explode("<br>", $suma["principal"]);
                    $disinte = explode("<br>", $suma["interest"]);
                    $disac1 = explode("<br>", $suma["acctcode"]);
                    $disdr1 = explode("<br>", $suma["debit"]);
                    $discr1 = explode("<br>", $suma["credit"]);

                    $disintvat = explode("<br>", $suma["intvat"]);
                    $dissunvat = explode("<br>", $suma["sunvat"]);

                    $cntype = $suma["cntype"];

                    foreach ($disprin as $x1) {
                        if ($cntype == "epi") {
                            $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                        } else {
                            $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disinte as $x1) {
                        if ($cntype == "epi") {
                            $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                        } else {
                            $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disintvat as $x1) {
                        if ($cntype == "epi") {
                            $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                        } else {
                            $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    for ($h = 0; $h < count($disac1); $h++) {
                        $suma_acde = trim($disac1[$h]);
                        $suma_dr =  round(floatval(str_replace(",", "", $disdr1[$h])), 2);
                        $suma_cr =  round(floatval(str_replace(",", "", $discr1[$h])), 2);
                        $suma_vat = round(floatval(str_replace(",", "", $dissunvat[$h])), 2);
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);
                            if ($comp_acde == $suma_acde) {
                                $newdr = round(floatval(str_replace(",", "", $nc["debit"])), 2) + $suma_dr;
                                $newcr = round(floatval(str_replace(",", "", $nc["credit"])), 2) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }
            }

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotalcrypt;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
                if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotalintecrypt;
            }

            $acde = array();

            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }

            array_multisort($acde, SORT_ASC, $newcoa);

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = round(floatval($row["debit"]), 2);
                $credit = round(floatval($row["credit"]), 2);

                if ($debit == 0) $pdr = "";
                else $pdr = number_format($debit, 2);
                if ($credit == 0) $pcr = "";
                else $pcr = number_format($credit, 2);

                if ($pdr != "" || $pcr != "") {
                    array_push($accounts, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr
                    ]);
                }
            }

            // SUMMARY HHERE


            if ($mybr != "xxx") {
                //-- Gross profit computation - LOT
                $gpc_lot = CRJHead::select(
                    'fin_tbl_crjlot_detail.orsource',
                    'fin_tbl_crjlot_detail.areaid',
                    'fin_tbl_crjlot_detail.areaname',
                    'fin_tbl_crjlot_detail.contractyear'
                )
                    ->join('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                    ->where('fin_tbl_crjlot_detail.areaid', '=', $areaid)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->distinct()
                    ->get();

                $prevorsrc = "";
                $prevareaid = "";
                $header = 0;
                $gcol11 = 0;
                $gcol21 = 0;
                $gcol31 = 0;
                $gcol41 = 0;
                $gcol51 = 0;
                $gcol61 = 0;
                $gcol71 = 0;
                $gcol81 = 0;
                $gcol91 = 0;
                $gcol101 = 0;
                $gcolx1 = 0;

                $col11 = 0;
                $col21 = 0;
                $col31 = 0;
                $col41 = 0;
                $col51 = 0;
                $col61 = 0;
                $col71 = 0;
                $col81 = 0;
                $col91 = 0;
                $col101 = 0;
                $colx1 = 0;

                foreach ($gpc_lot as $row) {
                    $orsrc = trim($row["orsource"]);
                    if ($orsrc == $dis_source) {
                        $areaid = trim($row["areaid"]);
                        $areaname = trim($row["areaname"]);
                        $contyear = $row["contractyear"];
                        $gpr = 0.5;
                        $devcost = 3000;
                        $disc = 0;
                        $cashlot = 0;
                        $cash = 0;
                        $fp = 0;
                        $dp = 0;
                        $inst = 0;

                        if ($header > 0) {
                            if ($prevareaid != $areaid) {
                                $data = [
                                    'col11' => $col11,
                                    'col21' => $col21,
                                    'col31' => $col31,
                                    'col41' => $col41,
                                    'col51' => $col51,
                                    'col61' => $col61,
                                    'col71' => $col71,
                                    'col91' => $col91,
                                    'colx1' => $colx1,
                                    'col81' => $col81,
                                    'col101' => $col101,
                                ];

                                array_push($lot, $data);
                            }
                        }

                        if ($prevareaid != $areaid) {
                            $prevareaid = $areaid;
                            if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                            $area_details = $orsrc - $areaname;
                        }

                        // GPR and DevCost
                        $area_gpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', '=', $brcode)
                            ->where('areaid', '=', $areaid)
                            ->where('nyear', '=', $contyear)
                            ->first();

                        if (!empty($area_gpr)) {
                            $gpr = round(floatval($area_gpr->gpr), 4);
                            $devcost = round(floatval($area_gpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;

                                $gpr1 = areaGPR::where('brcode', '=', $brcode)
                                    ->where('areaid', '=', $areaid)
                                    ->where('nyear', '=', $myprevyear)
                                    ->get();

                                if (!empty($gpr1)) {
                                    $gpr = round(floatval($gpr1->gpr), 4);
                                    $devcost = round(floatval($gpr1->devcost), 2);
                                }
                            }
                        }

                        // Cash
                    }
                }
            }
        }
    }

    public function getBranch($brcode)
    {
        $branch_detail = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();

        $branch_name = trim($branch_detail->brloc);
        $branch_address = trim($branch_detail->braddress);

        return ['branch_name' => $branch_name, 'branch_address' => $branch_address];
    }
}
