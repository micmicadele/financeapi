<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJprinting1Ctrl extends Controller
{

    public function crjprint1($brcode, $date_from, $date_to)
    {
        // return response()->json(['message' => 'aewfe']);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        $details = $helper->fetchDateDetails($date_from, $date_to);

        $header = (array)
        [
            'branch_details' => $libraries->getBranchDetails($brcode),
            'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
        ];

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' .  $details->month;
        }
        // $no_data = $helper->checkSJHead($details, $brcode);

        // if ($no_data) {
        //     return $no_data;
        // }

        $mybr = $brcode;
        $otherbrname = "";
        $date1 = $date_from;
        $date2 = $date_to;
        $crjdata = [];
        $newcoa = [];
        $myarray = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $final_array = array();


        $jvno = date("Y-m", strtotime($date1));
        $repyear = date("Y", strtotime($date2));

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        //-- CRJ Data
        $sql = "SELECT * FROM  fin_tbl_crjhead WHERE (brcode = '$brcode') AND (uid IN (SELECT DISTINCT TOP (100) PERCENT fin_tbl_crjhead_1.uid FROM fin_tbl_crjhead AS fin_tbl_crjhead_1 LEFT OUTER JOIN fin_tbl_areagpr ON fin_tbl_crjhead_1.areaid = fin_tbl_areagpr.areaid WHERE (fin_tbl_areagpr.bookcode<>'$brcode') AND (fin_tbl_crjhead_1.brcode='$brcode') OR (fin_tbl_crjhead_1.brcode='$brcode') AND (fin_tbl_areagpr.expansion = 1) ORDER BY fin_tbl_crjhead_1.uid)) AND (ordate BETWEEN '$date1' AND '$date2') ORDER BY orsource, ornumber";
        $rs = collect(DB::raw($sql));
        if ($rs->isEmpty()) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        //-- Account codes
        // $sql = "SELECT DISTINCT acctcode FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid)
        // WHERE fin_tbl_crjsundries.brcode='$brcode' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' ORDER BY acctcode";
        // $rscoa = $dbcon->execute($sql);
        $rscoa = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        foreach ($rscoa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = "";
            // $sql = "SELECT acctname FROM lbcoa WHERE acctcode='$acctcode'";
            // $rsan = $dbcon->execute($sql);
            $rsan = LBCoa::select('acctname')
                ->where('acctcode', $acctcode)
                ->first();

            $acctname = is_null($rsan["acctname"]) ? "" : trim(str_replace("Ñ", "N", $rsan["acctname"]));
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

        //-- Start here
        // $sql = "SELECT DISTINCT bookcode, areaid, areaname FROM fin_tbl_areagpr WHERE brcode='$brcode' AND bookcode<>'$brcode' AND areaid<>'' AND areaname<>''
        // ORDER BY areaid";
        // $rsiba = $dbcon->execute($sql);
        $rsiba = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->where('areaid', '<>', '')
            ->where('areaname', '<>', '')
            ->orderBy('areaid')
            ->distinct()
            ->get();
        if ($rsiba->count() <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        $bookcode = $rsiba[0]["bookcode"];

        $rsbr = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $bookcode)
            ->first();
        $otherbrname = str_replace("Ñ", "N", strtoupper($rsbr["brloc"]));
        $otherbraddr = str_replace("Ñ", "N", strtoupper($rsbr["braddress"]));
        $othrbrname = str_replace("Ñ", "N", $rsbr["brloc"]);

        $content = "";


        foreach ($rsiba as $rec) {
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = [];

            // $sql = "SELECT orsource, ornumber, uid, orstatus, payee FROM fin_tbl_crjhead WHERE ordate BETWEEN '$date1' AND '$date2' AND brcode='$brcode' AND areaid='$areaid'
            // ORDER BY orsource, ornumber";
            // $rs = $dbcon->execute($sql);
            $rs = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->where('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;
            //-- Loop through CRJ Data
            foreach ($rs as $row) {
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $payee = str_replace("`", "'", ucwords((strtolower(trim($row["payee"])))));
                $headuid = $row["uid"];

                $orstatus = $row["orstatus"];

                // $sql = "SELECT TOP (1) * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber' AND uid=$headuid ORDER BY ordate DESC";
                // $rsordetail = $dbcon->execute($sql);
                $rsordetail = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'DESC')
                    ->first();

                $ordate = substr($rsordetail["ordate"], 0, 10);
                $contnumber = trim($rsordetail["contractnumber"]);
                $amount = number_format(round(floatval($rsordetail["amount"]), 2), 2);

                //-- Check if contract is epi
                // $sql = "SELECT TOP (1) epi FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contno='$contnumber' AND epi=1";
                // $rsepi = $dbcon->execute($sql);
                $rsepi = SJHead::where('brcode', $brcode)
                    ->where('contno', $contnumber)
                    ->where('epi', 1)
                    ->first();
                $cntype = ($rsepi != null) ? "epi" : "";

                $coltype = [];
                $principal = [];
                $interest = [];
                $intvat = [];
                $acctcode = [];
                $debit = [];
                $credit = [];
                $sunvat = [];

                // $sql = "SELECT TOP (1) * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber' AND uid=$headuid
                // ORDER BY ordate DESC";
                // $rs1 = $dbcon->execute($sql);
                $rs1 = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'DESC')
                    ->first();

                if ($rs1 != null) {
                    // $sql = "SELECT * FROM fin_tbl_crjlot WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber'
                    //  AND headuid=$headuid AND paytype<>'reserve'";
                    // $rs2 = $dbcon->execute($sql);
                    $rs2 = CRJLot::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('paytype', '<>', 'reserve')
                        ->get();

                    if ($rs2->count() > 0) {
                        foreach ($rs2 as $row2) {
                            $coltype[] = $row2["paytype"];
                            if (floatval($row2["principal"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row2["principal"]), 2);
                            if (floatval($row2["interest"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row2["interest"]), 2);
                            if (floatval($row2["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row2["vat"]), 2);

                            $detailpri += round(floatval($row2["principal"]), 2);
                            $detailint += round(floatval($row2["interest"]), 2);

                            $principal[] = $p1;
                            $interest[] = $p2;
                            $intvat[] = $p3;
                        }
                    }

                    // $sql = "SELECT * FROM fin_tbl_crjsundries WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber' AND headuid=$headuid";
                    // $rs3 = $dbcon->execute($sql);
                    $rs3 = CRJSundries::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();


                    if ($rs3->count() > 0) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            $acctcode[] = $row3["acctcode"];
                            if (floatval($row3["debit"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row3["debit"]), 2);
                            if (floatval($row3["credit"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row3["credit"]), 2);
                            if (floatval($row3["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row3["vat"]), 2);

                            $debit[] = $p1;
                            $credit[] = $p2;
                            $sunvat[] = $p3;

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
                $crjdata[] = array("brcode" => $brcode, "orsrc" => $orsource, "ordate" => $ordate, "ornum" => $ornumber, "contnum" => $contnumber, "payee" => $payee, "amount" => $amount, "paytype" => $coltype, "principal" => $principal, "interest" => $interest, "acctcode" => $acctcode, "debit" => $debit, "credit" => $credit, "uid" => $headuid, "orstatus" => $orstatus, "intvat" => $intvat, "sunvat" => $sunvat, "cntype" => $cntype);
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            // return $orsrcs
            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                // $sql = "SELECT sourcename FROM fin_tbl_orsource WHERE sourcecode='$dis_source'";
                // $srcname = $dbcon->execute($sql);
                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();
                if ($srcname->count() > 0) $dis_srcname = is_null(($srcname["sourcename"])) ? "" : strtoupper(trim($srcname["sourcename"]));

                //-- Details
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

                $myarray = [];
                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {
                        $rowcounter++;
                        $dis_acde = $row["acctcode"];
                        $dis_evat = 0;

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        $arr_intvat = $row["intvat"];
                        $arr_sunvat = $row["sunvat"];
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

                        $data = (object) [
                            'ordate' => $row["ordate"],
                            'ornum' => $row["ornum"],
                            'contnumprint' => $contnumprint,
                            'payee' => $row["payee"],
                            'paytype' => $row["paytype"],
                            'principal' => $row["principal"],
                            'interest' => $row["interest"],
                            'acctcode' => $row["acctcode"],
                            'debit' => $row["debit"],
                            'credit' => $row["credit"],
                            'myevat' => $myevat,
                        ];
                        $myarray['EXPANSION'][$areaid]['BODY'][] = $data;

                        $disprin = $row["principal"];
                        $disinte = $row["interest"];
                        $disdr1 = $row["debit"];
                        $discr1 = $row["credit"];

                        foreach ($disprin as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disdr1 as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($discr1 as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }


                $data = (object) [
                    'principal' =>  number_format($detailpri, 2),
                    'interest' => number_format($detailint, 2),
                    'debit' => number_format($detaildr, 2),
                    'credit' => number_format($detailcr, 2),
                    'evat' => number_format($grandevat, 2),
                ];

                $myarray['EXPANSION'][$areaid]['TOTAL'] = $data;


                // $this->fetchBookEntries($details, $brcode, $final_array);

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

                // return $crjdata;
                foreach ($crjdata as $suma) {
                    if (trim($suma["orsrc"]) == $dis_source) {
                        $disprin = $suma["principal"];
                        $disinte = $suma["interest"];
                        $disac1 = $suma["acctcode"];
                        $disdr1 = $suma["debit"];
                        $discr1 = $suma["credit"];

                        $disintvat = $suma["intvat"];
                        $dissunvat = $suma["sunvat"];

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

                        $data = (object) [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $pdr,
                            'credit' => $pcr,
                        ];

                        $myarray['EXPANSION'][$areaid]['BOOK_ENTRIES']['BODY'][] = $data;
                    }
                }


                $data = (object) [
                    'debit' => number_format($sumtotaldr, 2),
                    'credit' => number_format($sumtotalcr, 2),
                ];
                $myarray['EXPANSION'][$areaid]['BOOK_ENTRIES']['TOTAL'] = $data;

                // return response()->json($myarray);

                $myarray['EXPANSION'][$areaid]['GPC_LOT'] = [];

                if ($mybr != "xxx") {
                    //-- Gross profit computation - LOT

                    $rs = DB::connection('sqlsrv')
                        ->table('fin_tbl_crjlot_detail')
                        ->distinct()
                        ->select(
                            'fin_tbl_crjlot_detail.orsource',
                            'fin_tbl_crjlot_detail.areaid',
                            'fin_tbl_crjlot_detail.areaname',
                            'fin_tbl_crjlot_detail.contractyear'
                        )
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                        ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->orderBy('fin_tbl_crjlot_detail.orsource')
                        ->orderBy('fin_tbl_crjlot_detail.areaname')
                        ->orderBy('fin_tbl_crjlot_detail.contractyear')
                        ->get();

                    return $rs;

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
                    foreach ($rs as $row) {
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
                                    $content .= "<tr><td colspan=13><hr /></td></tr>";
                                    $content .= "<tr><td width=40><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>";
                                    $content .= "<td width=40 align='right'><b>" . number_format($colx1, 2) . "</b></td>";
                                    $content .= "<td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>";
                                    $content .= "<td width=40>&nbsp;</td><td align='right' width=62><b>" . number_format($col101, 2) . "</b></td></tr>";
                                    $content .= "<tr><td colspan=13><br /></td></tr>";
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
                                }
                            }

                            if ($prevareaid != $areaid) {
                                $prevareaid = $areaid;
                                if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                                $content .= "<tr><td colspan=13><br />$orsrc - $areaname</td></tr>";
                            }

                            //-- GPR and DevCost
                            $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$contyear";
                            $rsgpr = $dbcon->execute($sql);
                            if ($rsgpr->RecordCount() > 0) {
                                $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                            }
                            $rsgpr = null;
                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;
                                    $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$myprevyear";
                                    $rsgpr = $dbcon->execute($sql);
                                    if ($rsgpr->RecordCount() > 0) {
                                        $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                        $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                    }
                                    $rsgpr = null;
                                }
                            }

                            //-- Cash
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rstotal = $dbcon->execute($sql);
                            $cash = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            $rstotal = null;
                            $sql = "SELECT * FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rscount = $dbcon->execute($sql);
                            $cashlot = 0;
                            foreach ($rscount as $rslote) {
                                $dis_lotid = explode("-", $rslote["lotid"]);
                                if (count($dis_lotid) > 3) {
                                    $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                                    $perlot50 = round(floatval($rslote["lotprice"]) * 0.775, 2);
                                    $perdisc = round(floatval($rslote["principal"]) / $pernolots, 2);
                                    $perprin = round(floatval($rslote["principal"]), 2);
                                    if ($perdisc < $perlot50) { //-- butal
                                        $perlot1 = round(floatval($rslote["lotprice"]), 2) - 15000;
                                        for ($i = 1; $i <= $pernolots; $i++) {
                                            $est1 = $perlot1 * $i;
                                            $est2 = round(floatval($rslote["lotprice"]), 2) * $i;
                                            if ($perprin >= $est1 && $perprin <= $est2) {
                                                $cashlot += $i;
                                                break;
                                            }
                                        }
                                    } else $cashlot += $pernolots;
                                } else $cashlot++;
                            }
                            $rscount = null;

                            $sql = "SELECT SUM(addlot) As total1, SUM(dedlot) As total2, SUM(newpcf) As total3 FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rscount = $dbcon->execute($sql);
                            $cashlot1 = is_null($rscount->fields["total1"]) ? 0 : intval($rscount->fields["total1"]);
                            $cashlot2 = is_null($rscount->fields["total2"]) ? 0 : intval($rscount->fields["total2"]);
                            $cashlot3 = is_null($rscount->fields["total3"]) ? 0 : intval($rscount->fields["total3"]);
                            $rscount = null;

                            $cash_pcf = round($cash * 0.1, 2);
                            if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                            $cash_vat = $cash - round($cash / 1.12, 2);
                            $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                            $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                            $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                            //-- Discount
                            $discyear1 = 0;
                            $discyear2 = 0;
                            $disc = 0;
                            $sql = "SELECT orsource, ornumber, debit, credit FROM fin_tbl_crjsundries WHERE brcode='$brcode' AND acctcode='502 210' AND orsource='$orsrc' AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rsornya = $dbcon->execute($sql);
                            if ($rsornya->RecordCount() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya["orsource"];
                                    $disgrp_ornum = $rownya["ornumber"];
                                    $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                    $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                    $sql = "SELECT areaid, contractyear FROM fin_tbl_crjlot_detail WHERE orsource='$disgrp_orsrc' AND ornumber='$disgrp_ornum'";
                                    $rstotalnya = $dbcon->execute($sql);
                                    if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                    $rstotalnya = null;
                                }
                            }
                            $rsornya = null;
                            //-- FP
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='fp' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rstotal = $dbcon->execute($sql);
                            $fp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            $rstotal = null;
                            //-- DP
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='dp' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rstotal = $dbcon->execute($sql);
                            $dp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            $rstotal = null;
                            //-- Installment
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='installment' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rstotal = $dbcon->execute($sql);
                            $inst = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            $rstotal = null;

                            $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                            $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                            $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                            $col1 = $cash == 0 ? "-" : number_format($cash, 2);
                            $col2 = ($cash_pcf + $cash_vat) == 0 ? "-" : number_format($cash_pcf + $cash_vat, 2);
                            $col3 = $cash_dev == 0 ? "-" : number_format($cash_dev, 2);
                            $col4 = $cash_grossprofit == 0 ? "-" : number_format($cash_grossprofit, 2);
                            $col5 = $dp == 0 ? "-" : number_format($dp, 2);
                            $col6 = $fp == 0 ? "-" : number_format($fp, 2);
                            $col7 = $inst == 0 ? "-" : number_format($inst, 2);
                            $col8 = ($inst_pcf + $inst_vat) == 0 ? "-" : number_format($inst_pcf + $inst_vat, 2);
                            $col9a = ($dp + $fp + $inst) == 0 ? "-" : number_format($dp + $fp + $inst, 2);
                            $coldisc = $disc == 0 ? "-" : number_format($disc, 4);
                            $col9 = $gpr == 0 ? "-" : number_format($gpr, 4);
                            $col10 = $inst_grossprofit == 0 ? "-" : number_format($inst_grossprofit, 2);

                            $col11 += $cash;
                            $col21 += ($cash_pcf + $cash_vat);
                            $col31 += $cash_dev;
                            $col41 += $cash_grossprofit;
                            $col51 += $dp;
                            $col61 += $fp;
                            $col71 += $inst;
                            $col81 += ($inst_pcf + $inst_vat);
                            $col101 += $inst_grossprofit;
                            $col91 += $dp + $fp + $inst;
                            $colx1 += $disc;

                            $gcol11 += $cash;
                            $gcol21 += ($cash_pcf + $cash_vat);
                            $gcol31 += $cash_dev;
                            $gcol41 += $cash_grossprofit;
                            $gcol51 += $dp;
                            $gcol61 += $fp;
                            $gcol71 += $inst;
                            $gcol81 += ($inst_pcf + $inst_vat);
                            $gcol101 += $inst_grossprofit;
                            $gcol91 += $dp + $fp + $inst;
                            $gcolx1 += $disc;

                            //-- Realization
                            $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($contyear >= 1976) {
                                $content .= "<tr>
                        <td width=40 align='center'>$contyear</td>
                        <td width=62 align='right'>$col1</td>
                        <td width=62 align='right'>$col2</td>
                        <td width=62 align='right'>$col3</td>
                        <td width=62 align='right'>$col4</td>
                        <td width=62 align='right'>$col5</td>
                        <td width=62 align='right'>$col6</td>
                        <td width=62 align='right'>$col7</td>
                        <td width=62 align='right'>$col9a</td>
                        <td width=40 align='right'>$coldisc</td>
                        <td width=62 align='right'>$col8</td>
                        <td width=40 align='right'>$col9</td>
                        <td width=62 align='right'>$col10</td>
                        </tr>";
                            }
                            $header++;
                        }
                    }
                    $content .= "<tr><td colspan=13><hr /></td></tr>";
                    $content .= "<tr><td width=40><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>";
                    $content .= "<td width=40 align='right'><b>" . number_format($colx1, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>";
                    $content .= "<td width=40>&nbsp;</td><td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td></tr>";
                    $content .= "<tr><td colspan=13><br /></td></tr>";
                    $content .= "<tr><td colspan=13><hr /></td></tr>";
                    $content .= "<tr><td width=40><b>TOTAL</b></td><td width=62 align='right'><b>" . number_format($gcol11, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol21, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol31, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol41, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol51, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol61, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol71, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol91, 2) . "</b></td>";
                    $content .= "<td width=40 align='right'><b>" . number_format($gcolx1, 2) . "</b></td>";
                    $content .= "<td width=62 align='right'><b>" . number_format($gcol81, 2) . "</b></td>";
                    $content .= "<td width=40>&nbsp;</td><td width=62 align='right'><b>" . number_format($gcol101, 2) . "</b></td></tr>";
                    $content .= "<tr><td colspan=13>" . str_repeat("=", 150) . "</td></tr>";
                    $content .= "<tr><td colspan=13><br /></td></tr>";
                    $content .= "</table></page>";

                    //-- Gross profit computation - PLAN
                    $header1 = "<page_header>
            <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
            <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
            <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
            <img src='../../images/eglogo.png' width=250 height=70 /></div>
            <br />
            <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$othrbrname</b></div>
            <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$otherbraddr</div>

            <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
            </page_header>
            <page_footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
                <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
            </table>
            </page_footer>";

                    $plan_table = "<page backtop='30mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
                    $planheader1 = "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
            <td colspan=12><font style='font-size:15px;'><b>AREA: $areaname
            &nbsp;&nbsp;&nbsp;[BOOK: $otherbrname]</b></font></td>
            </tr>
            <tr>
            <td colspan=8><font style='font-size:15px;'><b>GROSS PROFIT COMPUTATION - TRIVANTAGE</b></font></td>
            <td colspan=4 align='right'><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname</b></font></td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:12px; font-weight:800; text-align:center;'>
            <td width=40>YEAR</td>
            <td width=62>CASH</td>
            <td width=62>VAT</td>
            <td width=62>COST</td>
            <td width=62>GROSS PROFIT</td>
            <td width=62>DP</td>
            <td width=62>FP</td>
            <td width=62>MI</td>
            <td width=62>TOTAL</td>
            <td width=62>VAT</td>
            <td width=40>GPR</td>
            <td width=62>GROSS PROFIT</td>
            </tr>";

                    $planbody1 = "";
                    $planfooter1 = "";
                    $disyr = date("Y");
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
                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_triv = 0.5;
                        $devcost_triv = 3000;
                        $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE' AND nyear=$yr";
                        $rsgpr = $dbcon->execute($sql);
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE' AND nyear=$myprevyear";
                                $rsgpr = $dbcon->execute($sql);
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='cash' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- DP
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='dp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- FP
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='fp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- MI
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='installment' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            $total_vat_plan += $cash_vat;

                            $col1 = ($totalcr1 - $totaldr1) == 0 ? "-" : number_format($totalcr1 - $totaldr1, 2);
                            $col2 = $cash_vat == 0 ? "-" : number_format($cash_vat, 2);
                            if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? "-" : number_format($cash_cost, 2);
                            else $col3 = "-";
                            if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? "-" : number_format($cash_profit, 2);
                            else $col4 = "-";

                            $col5 = ($totalcr2 - $totaldr2) == 0 ? "-" : number_format($totalcr2 - $totaldr2, 2);
                            $col6 = ($totalcr3 - $totaldr3) == 0 ? "-" : number_format($totalcr3 - $totaldr3, 2);
                            $col7 = ($totalcr4 - $totaldr4) == 0 ? "-" : number_format($totalcr4 - $totaldr4, 2);

                            $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                            $col7a = $col7a1 == 0 ? "-" : number_format($col7a1, 2);

                            $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                            $inst_gpr = $gpr_triv;
                            $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                            $col8 = $inst_vat == 0 ? "-" : number_format($inst_vat, 2);
                            $col9 = $inst_gpr == 0 ? "-" : number_format($inst_gpr, 4);
                            $col10 = $inst_profit == 0 ? "-" : number_format($inst_profit, 2);

                            $col11 += ($totalcr1 - $totaldr1);
                            $col21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $col31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $col41 += $cash_profit;
                            $col51 += ($totalcr2 - $totaldr2);
                            $col61 += ($totalcr3 - $totaldr3);
                            $col71 += ($totalcr4 - $totaldr4);
                            $col81 += $col7a1;
                            $col91 += $inst_vat;
                            $col101 += $inst_profit;

                            $gcol11 += ($totalcr1 - $totaldr1);
                            $gcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $gcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $gcol41 += $cash_profit;
                            $gcol51 += ($totalcr2 - $totaldr2);
                            $gcol61 += ($totalcr3 - $totaldr3);
                            $gcol71 += ($totalcr4 - $totaldr4);
                            $gcol81 += $col7a1;
                            $gcol91 += $inst_vat;
                            $gcol101 += $inst_profit;
                            $total_vat_plan += $inst_vat;

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($yr >= 1976) {
                                $planbody1 .= "<tr>
                        <td width=40 align='center'>$yr</td>
                        <td width=62 align='right'>$col1</td>
                        <td width=62 align='right'>$col2</td>
                        <td width=62 align='right'>$col3</td>
                        <td width=62 align='right'>$col4</td>
                        <td width=62 align='right'>$col5</td>
                        <td width=62 align='right'>$col6</td>
                        <td width=62 align='right'>$col7</td>
                        <td width=62 align='right'>$col7a</td>
                        <td width=62 align='right'>$col8</td>
                        <td width=40 align='right'>$col9</td>
                        <td width=62 align='right'>$col10</td>
                        </tr>";
                            }
                        }
                    }
                    $planfooter1 .= "<tr><td colspan=12><hr /></td></tr>
            <tr>
            <td width=40 align='center'><b>TOTAL</b></td>
            <td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>
            <td width=40 align='right'>&nbsp;</td>
            <td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td>
            </tr></table><br /><br />";

                    if ($planbody1 != "") $content .= $plan_table . $planheader1 . $planbody1 . $planfooter1;

                    //-- Plus
                    $planheader2 = "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr>
            <td colspan=12><font style='font-size:15px;'><b>AREA: $areaname
            &nbsp;&nbsp;&nbsp;[BOOK: $otherbrname]</b></font></td>
            </tr>
            <tr>
            <td colspan=8><font style='font-size:15px;'><b>GROSS PROFIT COMPUTATION - TRIVANTAGE PLUS</b></font></td>
            <td colspan=4><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname</b></font></td>
            </tr>
            <tr style='background-color:#00f; color:#fff; font-size:12px; font-weight:800; text-align:center;'>
            <td width=40>YEAR</td>
            <td width=62>CASH</td>
            <td width=62>VAT</td>
            <td width=62>COST</td>
            <td width=62>GROSS PROFIT</td>
            <td width=62>DP</td>
            <td width=62>FP</td>
            <td width=62>MI</td>
            <td width=62>TOTAL</td>
            <td width=62>VAT</td>
            <td width=40>GPR</td>
            <td width=62>GROSS PROFIT</td>
            </tr>";

                    $planbody2 = "";
                    $planfooter2 = "";
                    $disyr = date("Y");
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
                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_plus = 0.5;
                        $devcost_plus = 3000;
                        $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE PLUS' AND nyear=$yr";
                        $rsgpr = $dbcon->execute($sql);
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE PLUS' AND nyear=$myprevyear";
                                $rsgpr = $dbcon->execute($sql);
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='cash' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- DP
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='dp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- FP
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='fp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- MI
                        $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjlot_detail.areaid='$areaid' AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='installment' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                        $rstotal = $dbcon->execute($sql);
                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {

                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            $total_vat_plan += $cash_vat;

                            $col1 = ($totalcr1 - $totaldr1) == 0 ? "-" : number_format($totalcr1 - $totaldr1, 2);
                            $col2 = $cash_vat == 0 ? "-" : number_format($cash_vat, 2);
                            if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? "-" : number_format($cash_cost, 2);
                            else $col3 = "-";
                            if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? "-" : number_format($cash_profit, 2);
                            else $col4 = "-";

                            $col5 = ($totalcr2 - $totaldr2) == 0 ? "-" : number_format($totalcr2 - $totaldr2, 2);
                            $col6 = ($totalcr3 - $totaldr3) == 0 ? "-" : number_format($totalcr3 - $totaldr3, 2);
                            $col7 = ($totalcr4 - $totaldr4) == 0 ? "-" : number_format($totalcr4 - $totaldr4, 2);

                            $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                            $col7a = $col7a1 == 0 ? "-" : number_format($col7a1, 2);

                            $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                            $inst_gpr = $gpr_plus;
                            $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                            $col8 = $inst_vat == 0 ? "-" : number_format($inst_vat, 2);
                            $col9 = $inst_gpr == 0 ? "-" : number_format($inst_gpr, 4);
                            $col10 = $inst_profit == 0 ? "-" : number_format($inst_profit, 2);

                            $col11 += ($totalcr1 - $totaldr1);
                            $col21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $col31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $col41 += $cash_profit;
                            $col51 += ($totalcr2 - $totaldr2);
                            $col61 += ($totalcr3 - $totaldr3);
                            $col71 += ($totalcr4 - $totaldr4);
                            $col81 += $col7a1;
                            $col91 += $inst_vat;
                            $col101 += $inst_profit;

                            $gcol11 += ($totalcr1 - $totaldr1);
                            $gcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $gcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $gcol41 += $cash_profit;
                            $gcol51 += ($totalcr2 - $totaldr2);
                            $gcol61 += ($totalcr3 - $totaldr3);
                            $gcol71 += ($totalcr4 - $totaldr4);
                            $gcol81 += $col7a1;
                            $gcol91 += $inst_vat;
                            $gcol101 += $inst_profit;
                            $total_vat_plan += $inst_vat;

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($yr >= 1976) {
                                $planbody2 .= "<tr><td width=40>$yr</td>
                        <td width=62 align='right'>$col1</td>
                        <td width=62 align='right'>$col2</td>
                        <td width=62 align='right'>$col3</td>
                        <td width=62 align='right'>$col4</td>
                        <td width=62 align='right'>$col5</td>
                        <td width=62 align='right'>$col6</td>
                        <td width=62 align='right'>$col7</td>
                        <td width=62 align='right'>$col7a</td>
                        <td width=62 align='right'>$col8</td>
                        <td width=40 align='right'>$col9</td>
                        <td width=62 align='right'>$col10</td>
                        </tr>";
                            }
                        }
                    }
                    $planfooter2 .= "<tr><td colspan=12><hr /></td></tr>
            <tr>
            <td width=40 align='center'><b>TOTAL</b></td>
            <td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>
            <td width=40 align='right'>&nbsp;</td>
            <td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td>
            </tr></table>";

                    if ($planbody2 != "") {
                        if ($planbody1 == "") $content .= $plan_table . $planheader2 . $planbody2 . $planfooter2;
                        else $content .= $planheader2 . $planbody2 . $planfooter2;
                    }

                    if ($planbody1 != "" || $planbody2 != "") {
                        $planfooter2 .= "<table><tr><td colspan=12><br /><hr /></td></tr>
                <tr>
                <td width=40 align='center'><b>TOTAL</b></td>
                <td width=62 align='right'><b>" . number_format($gcol11, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol21, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol31, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol41, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol51, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol61, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol71, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol81, 2) . "</b></td>
                <td width=62 align='right'><b>" . number_format($gcol91, 2) . "</b></td>
                <td width=40 align='right'>&nbsp;</td>
                <td width=62 align='right'><b>" . number_format($gcol101, 2) . "</b></td>
                </tr>
                <tr><td colspan=12>" . str_repeat("=", 117) . "</td></tr></table>";
                        $content .= "</page>";
                    }
                }
                // }
                // if ($mybr=="001") {  //--Remove 02192020
                //-- DISCOUNTS
                $mydiscprint = "";
                $header1 = "<page_header>
        <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
        <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src='../../images/eglogo.png' width=250 height=70 /></div>
        <br />
        <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$othrbrname</b></div>
        <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$otherbraddr</div>

        <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
        <div style='position:absolute; top:28mm;'>
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
        <tr>
        <td colspan=7><font style='font-size:10px;'><b>ORIGINAL LOTS</b></font></td>
        </tr>
        <tr>
        <td colspan=4><font style='font-size:15px;'><b>GPR - DISCOUNTS</b></font></td>
        <td colspan=3 align='right'><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font></td>
        </tr>
        <tr style='background-color:#00f; color:#fff; font-size:11px; font-weight:800; text-align:center;'>
        <td width=50>YEAR</td>
        <td width=100>GROSS DISCOUNT</td>
        <td width=100>PCF / VAT</td>
        <td width=100>NET OF PCF/VAT</td>
        <td width=50>GPR</td>
        <td width=100>UNREALIZED GP</td>
        <td width=100>NET DISCOUNT</td>
        </tr>
        </table>
        </div>
        </page_header>
        <page_footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
            <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
        </table>
        </page_footer>";

                $mydiscprint .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
                $mydiscprint .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>";

                $sql = "SELECT DISTINCT fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaid, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear FROM fin_tbl_crjlot_detail LEFT OUTER JOIN fin_tbl_crjhead ON fin_tbl_crjlot_detail.headuid = fin_tbl_crjhead.uid WHERE (fin_tbl_crjhead.brcode = '$brcode') AND (fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2') AND fin_tbl_crjlot_detail.areaid='$areaid' AND (fin_tbl_crjlot_detail.areaid IN (SELECT areaid FROM fin_tbl_areagpr WHERE brcode='$brcode' AND bookcode<>'$brcode')) ORDER BY fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear";
                $rs = $dbcon->execute($sql);

                $prevorsrc = "";
                $prevareaid = "";
                $header = 0;
                $printba = "no";
                $gcol11 = 0;
                $gcol21 = 0;
                $gcol31 = 0;
                $gcol41 = 0;
                $gcol51 = 0;
                $col11 = 0;
                $col21 = 0;
                $col31 = 0;
                $col41 = 0;
                $col51 = 0;
                foreach ($rs as $row) {
                    $orsrc = trim($row["orsource"]);
                    if ($orsrc == $dis_source) {
                        $areaid = trim($row["areaid"]);
                        $areaname = trim($row["areaname"]);
                        $contyear = $row["contractyear"];
                        $gpr = 0.5;
                        $devcost = 3000;
                        $cashlot = 0;
                        $cash = 0;
                        $fp = 0;
                        $dp = 0;
                        $inst = 0;

                        if ($header > 0) {
                            if ($prevareaid != $areaid) {
                                $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                                $mydiscprint .= "<tr><td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                                $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                                $mydiscprint .= "</tr>";
                                $mydiscprint .= "<tr><td colspan=7><br /></td></tr>";
                                $col11 = 0;
                                $col21 = 0;
                                $col31 = 0;
                                $col41 = 0;
                                $col51 = 0;
                            }
                        }

                        if ($prevareaid != $areaid) {
                            $prevareaid = $areaid;
                            if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                            $mydiscprint .= "<tr><td colspan=7><br />$areaid - $areaname</td></tr>";
                        }

                        /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                        //-- GPR and DevCost
                        $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$contyear";
                        $rsgpr = $dbcon->execute($sql);
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$myprevyear";
                                $rsgpr = $dbcon->execute($sql);
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;
                        $sql = "SELECT orsource, ornumber, debit, credit FROM fin_tbl_crjsundries WHERE brcode='$brcode' AND acctcode='502 210' AND orsource='$orsrc' AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rsornya = $dbcon->execute($sql);
                        if ($rsornya->RecordCount() > 0) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $sql = "SELECT areaid, contractyear FROM fin_tbl_crjlot_detail WHERE orsource='$disgrp_orsrc' AND ornumber='$disgrp_ornum'";
                                $rstotalnya = $dbcon->execute($sql);
                                if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                    $discyear += $discyear1 - $discyear2;
                                }
                                $rstotalnya = null;
                            }
                        }
                        $rsornya = null;
                        if ($discyear != 0) {
                            $printba = "yes";
                            $disc_pcf = round($discyear * 0.1, 2);
                            $disc_vat = $discyear - round($discyear / 1.12, 2);
                            $disc_netofpcfvat = $discyear - ($disc_pcf + $disc_vat);
                            $disc_gpr = round($disc_netofpcfvat * $gpr, 2);
                            $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                            $total_vat_disc += $disc_vat;
                            $totaldiscount += $disc_gpr;

                            $col1 = $discyear == 0 ? "-" : number_format($discyear, 2);
                            $col2 = ($disc_pcf + $disc_vat) == 0 ? "-" : number_format($disc_pcf + $disc_vat, 2);
                            $col3 = $disc_netofpcfvat == 0 ? "-" : number_format($disc_netofpcfvat, 2);
                            $col4 = $gpr == 0 ? "-" : number_format($gpr, 4);
                            $col5 = $disc_gpr == 0 ? "-" : number_format($disc_gpr, 2);
                            $col6 = $disc_netdisc == 0 ? "-" : number_format($disc_netdisc, 2);

                            $col11 += $discyear;
                            $col21 += ($disc_pcf + $disc_vat);
                            $col31 += $disc_netofpcfvat;
                            $col41 += $disc_gpr;
                            $col51 += $disc_netdisc;

                            $gcol11 += $discyear;
                            $gcol21 += ($disc_pcf + $disc_vat);
                            $gcol31 += $disc_netofpcfvat;
                            $gcol41 += $disc_gpr;
                            $gcol51 += $disc_netdisc;

                            $mydiscprint .= "<tr>
                    <td width=50 align='center'>$contyear</td>
                    <td width=100 align='right'>$col1</td>
                    <td width=100 align='right'>$col2</td>
                    <td width=100 align='right'>$col3</td>
                    <td width=50 align='right'>$col4</td>
                    <td width=100 align='right'>$col5</td>
                    <td width=100 align='right'>$col6</td>
                    </tr>";

                            $header++;
                        }
                    }
                }
                if ($printba != "no") {
                    $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                    $mydiscprint .= "<tr><td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=100 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                    $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                    $mydiscprint .= "</tr>";
                    $mydiscprint .= "<tr><td colspan=7><br /></td></tr>";
                    //-- Grand Total
                    $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                    $mydiscprint .= "<tr><td width=50><b>TOTAL</b></td><td width=100 align='right'><b>" . number_format($gcol11, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol21, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol31, 2) . "</b></td>";
                    $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol41, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol51, 2) . "</b></td>";
                    $mydiscprint .= "</tr>";
                    $mydiscprint .= "<tr><td colspan=7>" . str_repeat("=", 98) . "</td></tr>";
                    $mydiscprint .= "</table></page>";
                    $content .= $mydiscprint;
                }
            }
        }
        if ($content == "") {
            echo "<script>
    window.close();
    </script>";
            exit();
        }

        $header1 = "<page_header>
<div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
<div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
<div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
<img src='../../images/eglogo.png' width=250 height=70 /></div>
<br />
<div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$othrbrname</b></div>
<div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$otherbraddr</div>

<div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
</page_header>
<page_footer>
<table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
    <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
    <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
</table>
</page_footer>";

        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $content .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
        }
        //-- JV #1 = Realization of GPR
        $jvno1 = "";
        $sql = "DELETE FROM fin_tbl_crj_jventry WHERE brcode='$brcode' AND bookcode<>'$brcode' AND expansion=0 AND date1='$date1' AND date2='$date2'";
        $dbcon->execute($sql);
        if ($totalgprlot > 0 || $totalgprplan > 0) {
            $jvno1 = $jvno . "-01";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno1</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>ACCOUNT CODE</td>
    <td width=350>ACCOUNT NAME</td>
    <td width=120>DEBIT</td>
    <td width=120>CREDIT</td>
    </tr>";
        }
        if ($totalgprlot > 0) {
            $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($totalgprlot, 2) . "</td><td>&nbsp;</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $totalgprlot, 0, 0, '$rem')";
            //$dbcon->execute($sql);
        }
        if ($totalgprplan > 0) {
            $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($totalgprplan, 2) . "</td><td>&nbsp;</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $totalgprplan, 0, 0, '$rem')";
            //$dbcon->execute($sql);
        }
        if ($totalgprlot > 0 || $totalgprplan > 0) {
            if ($totalgprlot > 0) {
                $content .= "<tr><td>400 100-09</td><td>REALIZED GROSS PROFIT - LOT</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprlot, 2) . "</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '400 100-09', 'REALIZED GROSS PROFIT - LOT', 0, $totalgprlot, 0, '$rem')";
                //$dbcon->execute($sql);
            }
            if ($totalgprplan > 0) {
                $content .= "<tr><td>400 100-11</td><td>REALIZED GROSS PROFIT - PLAN</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprplan, 2) . "</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0, $totalgprplan, 0, '$rem')";
                //$dbcon->execute($sql);
            }
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprplan, 2) . "</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprplan, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        //-- JV #3 = Adjustment on rebates and discounts
        if ($totaloutput > 0 || $totaldiscount > 0) {
            $jvno1 = $jvno . "-03";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno1</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>ACCOUNT CODE</td>
    <td width=350>ACCOUNT NAME</td>
    <td width=120>DEBIT</td>
    <td width=120>CREDIT</td>
    </tr>";

            $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
            $total_ugp_plan = $total_vat_plan;

            if ($total_ugp_lot > 0) {
                $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($total_ugp_lot, 2) . "</td><td>&nbsp;</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $total_ugp_lot, 0, 0, '$total_vat_disc')";
                //$dbcon->execute($sql);
            }
            if ($total_ugp_plan > 0) {
                $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($total_ugp_plan, 2) . "</td><td>&nbsp;</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $total_ugp_plan, 0, 0, '$total_vat_disc')";
                //$dbcon->execute($sql);
            }
        }
        if ($totaldiscount > 0) {
            $content .= "<tr><td>502 210</td><td>REBATES AND DISCOUNTS</td><td>&nbsp;</td><td align='right'>" . number_format($totaldiscount + $total_vat_disc, 2) . "</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '502 210', 'REBATES AND DISCOUNTS', 0, $totaldiscount+$total_vat_disc, 0, '$rem')";
            //$dbcon->execute($sql);
        }
        if ($totaloutput > 0) {
            $content .= "<tr><td>200 500-01</td><td>EVAT - OUTPUT TAX</td><td>&nbsp;</td><td align='right'>" . number_format($totaloutput, 2) . "</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$bookcode', '$date1', '$date2', '$jvno1', '200 500-01', 'EVAT - OUTPUT TAX', 0, $totaloutput, 0, '$rem')";
            //$dbcon->execute($sql);
        }
        if ($totaloutput > 0 || $totaldiscount > 0) {
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput, 2) . "</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $content .= "</page>";
        }

        //-- html2pdf
        $dis_pdf = "CRJ_DIFF_BOOK_" . $brcode . ".pdf";

        ob_get_clean();
        ob_start();
        require_once("../../html2pdf.class.php");
        try {
            $html2pdf = new HTML2PDF('L', 'Letter', 'en');
            $html2pdf->setTestTdInOnePage(false);
            $html2pdf->writeHTML($content, isset($_GET['vuehtml']));
            $html2pdf->Output($dis_pdf);
        } catch (HTML2PDF_exception $e) {
            echo $e;
            exit;
        }
        $fin = null;
    }
}
