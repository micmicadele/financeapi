<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJprinting1Ctrl extends Controller
{
    public function crjprint1_print($brcode, $date_from, $date_to)
    {
        $libraries = new LibrariesCtrl();
        $date_helper = new DateHelperCtrl();

        $advances = array();

        $branch_details = $libraries->getBranchDetails(trim($brcode));

        // $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $month, 'yr' => $year]);

        $header = (object) [
            'branch_code' => trim($brcode),
            'branch_location' => $branch_details->BrLoc,
            'branch_address' => $branch_details->BrAddress,
            'cutoff' => $date_to,
            'date_from' => $date_from,
            'date_to' => $date_to,
        ];

        $data = $this->crjprint1($brcode, $date_from, $date_to);

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.CRJ.crj-exp',
            ['header' => $header, 'data' => $data]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('workingpaper_' . $date_to . ".pdf");
    }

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

        $total_vat_plan = 0;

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

        $area_cntr = 0;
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

                            $detailpri += round(floatval($row2["principal"]), 2);
                            $detailint += round(floatval($row2["interest"]), 2);

                            $principal[] = $row2["principal"];
                            $interest[] = $row2["interest"];
                            $intvat[] = $row2["vat"];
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
                            $debit[] = $row3["debit"];
                            $credit[] = $row3["credit"];
                            $sunvat[] = $row3["vat"];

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
                            $dis_evat += round($x1, 2);
                            $grandevat += round($x1, 2);
                        }
                        foreach ($arr_sunvat as $x1) {
                            $dis_evat += round($x1, 2);
                            $grandevat += round($x1, 2);
                        }

                        $myevat = $dis_evat;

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
                        $myarray['EXPANSION'][$area_cntr]['HEAD'] = [
                            'area_code' => $areaid,
                            'area_name' => $areaname,
                            'source_name' => $srcname['sourcename'],
                        ];
                        $myarray['EXPANSION'][$area_cntr]['BODY'][] = $data;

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

                $myarray['EXPANSION'][$area_cntr]['TOTAL'] = $data;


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

                    // if ($debit == 0) $pdr = "";
                    // else $pdr = number_format($debit, 2);
                    // if ($credit == 0) $pcr = "";
                    // else $pcr = number_format($credit, 2);

                    if ($debit != 0 || $credit != 0) {

                        $data = (object) [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $debit,
                            'credit' => $credit,
                        ];

                        $myarray['EXPANSION'][$area_cntr]['BOOK_ENTRIES']['BODY'][] = $data;
                    }
                }


                $data = (object) [
                    'debit' => number_format($sumtotaldr, 2),
                    'credit' => number_format($sumtotalcr, 2),
                ];
                $myarray['EXPANSION'][$area_cntr]['BOOK_ENTRIES']['TOTAL'] = $data;

                // return response()->json($myarray);

                $myarray['EXPANSION'][$area_cntr]['GPC_LOT'] = [];

                // return $myarray;

                // TODO continue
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

                    // return $rs;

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
                        $orsrc = trim($row->orsource);
                        if ($orsrc == $dis_source) {
                            $areaid = trim($row->areaid);
                            $areaname = trim($row->areaname);
                            $contyear = $row->contractyear;
                            $gpr = 0.5;
                            $devcost = 3000;
                            $disc = 0;
                            $cashlot = 0;
                            $cash = 0;
                            $fp = 0;
                            $dp = 0;
                            $inst = 0;


                            //-- GPR and DevCost
                            $rsgpr = null;
                            $comp_year = $contyear;

                            if ($repyear >= 2017 && $contyear == $repyear) {
                                $comp_year -= 1;
                            }

                            $rsgpr = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('nyear', $comp_year)
                                ->first();

                            // return $rsgpr;

                            if ($rsgpr->count() > 0) {
                                $gpr = round(floatval($rsgpr["gpr"]), 4);
                                $devcost = round(floatval($rsgpr["devcost"]), 2);
                            }

                            //-- Cash
                            // $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid'
                            // AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc'
                            // AND ordate BETWEEN '$date1' AND '$date2')";
                            // $rstotal = $dbcon->execute($sql);

                            $temp = DB::connection('sqlsrv')
                                ->table('fin_tbl_crjhead')
                                ->select('uid')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->whereBetween('ordate', [$date1,  $date2])
                                ->get();

                            $uids = $temp->pluck('uid')->toArray();
                            // return $uids;

                            $rscount = CRJLotDetail::where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', $uids)
                                ->get();

                            // return $rstotal['total'];
                            // $rstotal = $rscount->sum('principal');


                            if ($rscount->count() > 0)
                                $cash = $rscount->sum('principal');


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

                            $temp = CRJLotDetail::select('addlot', 'dedlot', 'newpcf')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', $uids)
                                ->get();

                            if ($temp->count() > 0) {
                                $cashlot1 = $temp->sum('addlot');
                                $cashlot2 = $temp->sum('dedlot');
                                $cashlot3 = $temp->sum('newpcf');
                            } else {
                                $cashlot1 = 0;
                                $cashlot2 = 0;
                                $cashlot3 = 0;
                            }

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
                            $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                                ->where('brcode', $brcode)
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->whereIn('headuid', $uids)
                                ->get();

                            if ($rsornya->count() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya["orsource"];
                                    $disgrp_ornum = $rownya["ornumber"];
                                    $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                    $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                    $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                                        ->where('orsource', $disgrp_orsrc)
                                        ->where('ornumber', $disgrp_ornum)
                                        ->first();

                                    // return $rstotalnya;
                                    if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                }
                            }
                            //-- FP

                            $temp = CRJLotDetail::where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                // ->where('paytype', 'fp')
                                ->where('contractyear', $contyear)
                                ->where('headuid', $uids)
                                ->get();


                            $fp = round(floatval($temp->where('paytype', 'fp')->sum('principal')), 2);
                            //-- DP
                            $dp = round(floatval($temp->where('paytype', 'dp')->sum('principal')), 2);
                            //-- Installment
                            $inst = round(floatval($temp->where('paytype', 'installment')->sum('principal')), 2);

                            $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                            $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                            $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                            $col1 = $cash;
                            $col2 = ($cash_pcf + $cash_vat);
                            $col3 = $cash_dev;
                            $col4 = $cash_grossprofit;
                            $col5 = $dp;
                            $col6 = $fp;
                            $col7 = $inst;
                            $col8 = ($inst_pcf + $inst_vat);
                            $col9a = ($dp + $fp + $inst);
                            $coldisc = $disc;
                            $col9 = $gpr;
                            $col10 = $inst_grossprofit;

                            //-- Realization
                            $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($contyear >= 1976) {

                                $data = [
                                    'contyear' => $contyear,
                                    'col1' => $col1,
                                    'col2' => $col2,
                                    'col3' => $col3,
                                    'col4' => $col4,
                                    'col5' => $col5,
                                    'col6' => $col6,
                                    'col7' => $col7,
                                    'col9a' => $col9a,
                                    'coldisc' => $coldisc,
                                    'col8' => $col8,
                                    'col9' => $col9,
                                    'col10' => $col10,
                                ];

                                //add data
                                $myarray['EXPANSION'][$area_cntr]['GPC_LOT']['BODY'][] = $data;
                            }
                            $header++;
                        }
                    }

                    //-- Gross profit computation - PLAN TRIVANTAGE

                    // return 'plan trivantage';
                    $planbody1 = "";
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

                    $temp = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE')
                        // ->where('nyear', $yr)
                        ->get();

                    // return $temp;
                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_triv = 0.5;
                        $devcost_triv = 3000;
                        $rsgpr  = $temp->where('nyear', $yr);
                        if ($rsgpr->count() > 0) {
                            $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $rsgpr = $temp->where('nyear', $myprevyear);
                                if ($rsgpr->count() > 0) {
                                    $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }

                        $temp = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            // ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->where('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->get();

                        //-- Cash
                        $totaldr1 = $temp->where('fin_tbl_crjlot_detail.paytype', 'cash')->sum('debit');
                        $totalcr1 = $temp->where('fin_tbl_crjlot_detail.paytype', 'cash')->sum('credit');
                        //-- DP
                        $totaldr2 = $temp->where('fin_tbl_crjlot_detail.paytype', 'dp')->sum('debit');
                        $totalcr2 = $temp->where('fin_tbl_crjlot_detail.paytype', 'dp')->sum('credit');
                        //-- FP
                        $totaldr3 = $temp->where('fin_tbl_crjlot_detail.paytype', 'fp')->sum('debit');
                        $totalcr3 = $temp->where('fin_tbl_crjlot_detail.paytype', 'fp')->sum('credit');
                        //-- MI
                        $totaldr4 = $temp->where('fin_tbl_crjlot_detail.paytype', 'installment')->sum('debit');
                        $totalcr4 = $temp->where('fin_tbl_crjlot_detail.paytype', 'installment')->sum('credit');


                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            $total_vat_plan += $cash_vat;

                            $col1 = $totalcr1 - $totaldr1;
                            $col2 = $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) {
                                $col3 = $cash_cost;
                                $col4 = $cash_profit;
                            }

                            $col5 = ($totalcr2 - $totaldr2);
                            $col6 = ($totalcr3 - $totaldr3);
                            $col7 = ($totalcr4 - $totaldr4);

                            $col7a = $col5 + $col6 + $col7;

                            $inst_vat = $col7a - round($col7a / 1.12, 2);
                            $inst_gpr = $gpr_triv;
                            $inst_profit = round(($col7a - $inst_vat) * $inst_gpr, 2);

                            $col8 = $inst_vat;
                            $col9 = $inst_gpr;
                            $col10 = $inst_profit;

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($yr >= 1976) {
                                $data = [
                                    'yr' => $yr,
                                    'col1' => $col1,
                                    'col2' => $col2,
                                    'col3' => $col3,
                                    'col4' => $col4,
                                    'col5' => $col5,
                                    'col6' => $col6,
                                    'col7' => $col7,
                                    'col7a' => $col7a,
                                    'col8' => $col8,
                                    'col9' => $col9,
                                    'col10' => $col10,
                                ];

                                //add to myarray
                                $myarray['EXPANSION'][$area_cntr]['TRIVANTAGE']['BODY'][] = $data;
                            }
                        }
                    }

                    // return $myarray;
                    // return 'trivantage plus';
                    //-- Plus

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

                    $temp = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        // ->where('nyear', $yr)
                        ->get();

                    if ($temp->count() > 0)
                        for ($yr = 1990; $yr <= $disyr; $yr++) {
                            $gpr_plus = 0.5;
                            $devcost_plus = 3000;
                            $rsgpr = $temp->where('nyear', $yr);
                            if ($rsgpr->count() > 0) {
                                $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                                $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                            }
                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $rsgpr = $temp->where('nyear', $yr - 1);
                                    if ($rsgpr->count() > 0) {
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
                    // return 'hello';
                }
                // }
                // if ($mybr=="001") {  //--Remove 02192020
                //-- GPR DISCOUNTS

                $areas = areaGPR::select('areaid')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode)
                    ->get();

                $rs = CRJLotDetail::select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', ' fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', ' =', 'fin_tbl_crjhead.uid')
                    ->distinct()
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    ->whereIn('fin_tbl_crjlot_detail.areaid', $areas)
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->get();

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

                return $rs;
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
