<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Hamcrest\Core\HasToString;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJprinting1Ctrl extends Controller
{
    public function crjprint1_pdf($company_code, $brcode, $date_from, $date_to)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        // return $brcode;
        $libraries = new LibrariesCtrl();
        $date_helper = new DateHelperCtrl();
        $helper = new UtilitiesCtrl();

        $advances = array();

        $branch_details = $libraries->getBranchDetails(trim($brcode));

        // $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $month, 'yr' => $year]);
        $details = $helper->fetchDateDetails($date_from, $date_to);

        $header = [
            'title' => 'CASH RECEIPT JOURNAL',
            'branch_details' => $branch_details->BrLoc,
            'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            'branch_code' => trim($brcode),
            'branch_location' => $branch_details->BusName,
            'branch_address' => $branch_details->BrAddress,
            'cutoff' => $date_to,
            'date_from' => $date_from,
            'date_to' => $date_to,
        ];

        $data = $this->crjprint1_data($company_code, $brcode, $date_from, $date_to);

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-exp',
            ['header' => $header, 'data' => $data]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('crj_' . $date_to . ".pdf");
    }

    public function crjprint1_data($company_code, $brcode, $date_from, $date_to)
    {
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        $details = $helper->fetchDateDetails($date_from, $date_to);

        $header = (array)
        [
            'title' => 'CASH RECEIPT JOURNAL',
            'branch_details' => $libraries->getBranchDetails($brcode),
            'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
        ];

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' .  $details->month;
        }

        $mybr = $company_code;
        $otherbrname = "";
        $date1 = $date_from;
        $date2 = $date_to;
        $crjdata = [];
        $newcoa = [];
        $myarray = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;

        $jvno = date("Y-m", strtotime($date1));
        $contyear = '';

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $total_vat_plan = 0;

        //-- CRJ Data

        //SELECT DISTINCT TOP (100) PERCENT fin_tbl_crjhead_1.uid FROM fin_tbl_crjhead AS fin_tbl_crjhead_1 LEFT OUTER JOIN fin_tbl_areagpr ON fin_tbl_crjhead_1.areaid = fin_tbl_areagpr.areaid WHERE (fin_tbl_areagpr.bookcode<>'$brcode') AND (fin_tbl_crjhead_1.brcode='$brcode') OR (fin_tbl_crjhead_1.brcode='$brcode') AND (fin_tbl_areagpr.expansion = 1) ORDER BY fin_tbl_crjhead_1.uid)
        // $uids = DB::connection('tfinance')
        //     ->table('fin_tbl_crjhead')
        //     ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
        //     ->where(function ($query) use ($brcode) {
        //         $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
        //             ->where('fin_tbl_crjhead.brcode', '=', $brcode);
        //     })
        //     ->orWhere(function ($query) use ($brcode) {
        //         $query->where('fin_tbl_crjhead.brcode', '=', $brcode)
        //             ->where('fin_tbl_areagpr.expansion', '=', 1);
        //     })
        //     ->distinct()
        //     ->select('fin_tbl_crjhead.uid')
        //     ->orderBy('fin_tbl_crjhead.uid')
        //     ->get();

        // $uids =  $uids->pluck('uid')->toArray();

        // $chunkedArrays = array_chunk($uids, 2000);

        // $results = collect();

        // foreach ($chunkedArrays as $chunk) {
        //     $partialResults = CRJHead::where('brcode', $brcode)
        //         ->whereIn('uid', $chunk)
        //         ->where('ordate', [$date1, $date2])
        //         ->orderBy('orsource')
        //         ->orderBy('ornumber')
        //         ->get();

        //     $results = $results->merge($partialResults);
        // }

        // return response()->json($results);

        // $rs = CRJHead::where('brcode', $brcode)
        //     ->whereIn('uid', $uids)
        //     ->where('ordate', [$date1, $date2])
        //     ->orderBy('orsource')
        //     ->orderBy('ornumber')
        //     ->get();

        // return $rs;

        // return response()->json($rs);
        // if ($rs->isEmpty()) {
        //     return response()->json(['message' => 'No record found!'], 400);
        // }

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

        // return $rscoa;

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

        // return $newcoa;

        //-- Start here
        // $sql = "SELECT DISTINCT bookcode, areaid, areaname FROM fin_tbl_areagpr WHERE brcode='$brcode' AND bookcode<>'$brcode' AND areaid<>'' AND areaname<>''
        // ORDER BY areaid";
        // $rsiba = $dbcon->execute($sql);
        $rsiba = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('brcode', $brcode)
            // ! kapag uncomment wala siyang nakukuha
            // ->where('bookcode', '<>', $brcode)
            ->where('areaid', '<>', '')
            ->where('areaname', '<>', '')
            ->where('expansion', '1')
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if (count($rsiba) <= 0) {
            return response('No record found!', 404);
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
                ->whereBetween('ordate', [$date1, $date2])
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
                $payee = str_replace("`", "'", ucwords(strtolower(trim($row["payee"]))));
                $headuid = $row["uid"];

                $orstatus = $row["orstatus"];

                // $sql = "SELECT TOP (1) * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber' AND uid=$headuid ORDER BY ordate DESC";
                // $rsordetail = $dbcon->execute($sql);
                $rsordetail = CRJHead::select('ordate', 'contractnumber', 'amount')
                    ->where('brcode', $brcode)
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
                $rsepi = SJHead::select('uid')
                    ->where('brcode', $brcode)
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
                $rs1 = CRJHead::select('uid')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'DESC')
                    ->first();

                if ($rs1 != null) {
                    // $sql = "SELECT * FROM fin_tbl_crjlot WHERE brcode='$brcode' AND orsource='$orsource' AND ornumber='$ornumber'
                    //  AND headuid=$headuid AND paytype<>'reserve'";
                    // $rs2 = $dbcon->execute($sql);
                    $rs2 = CRJLot::select('paytype', 'principal', 'interest', 'vat')
                        ->where('paytype', '<>', 'reserve')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('brcode', $brcode)
                        ->get();

                    if (count($rs2) > 0) {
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
                    $rs3 = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('brcode', $brcode)
                        ->get();

                    if (count($rs3) > 0) {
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

                $crjdata[] = array(
                    "brcode"    => $brcode,
                    "orsrc"     => $orsource,
                    "ordate"    => $ordate,
                    "ornum"     => $ornumber,
                    "contnum"   => $contnumber,
                    "payee"     => $payee,
                    "amount"    => $amount,
                    "paytype"   => $coltype,
                    "principal" => $principal,
                    "interest"  => $interest,
                    "acctcode"  => $acctcode,
                    "debit"     => $debit,
                    "credit"    => $credit,
                    "uid"       => $headuid,
                    "orstatus"  => $orstatus,
                    "intvat"    => $intvat,
                    "sunvat"    => $sunvat,
                    "cntype"    => $cntype
                );
            }

            // return $crjdata;

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            // return $orsrcs;

            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                // $sql = "SELECT sourcename FROM fin_tbl_orsource WHERE sourcecode='$dis_source'";
                // $srcname = $dbcon->execute($sql);
                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();
                if ($srcname) $dis_srcname = is_null(($srcname["sourcename"])) ? "" : strtoupper(trim($srcname["sourcename"]));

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

                // $myarray = [];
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


                // TODO continue
                if ($mybr != "xxx") {
                    $this->fetchGrossComputationLot($details, $brcode, $areaid, $area_cntr, $dis_source, $myarray, $totalgprlot, $totaloutput);
                    // $this->fetchTrivantage($details, $brcode, $areaid, $area_cntr, $dis_source, $myarray, 'TRIVANTAGE', $totalgprplan, $totaloutput, $total_vat_plan, $contyear);
                    // TODO fix then trivantage plus
                    // $this->fetchTrivantage($details, $brcode, $areaid, $area_cntr, $dis_source, $myarray, 'TRIVANTAGE PLUS', $totalgprplan, $totaloutput, $total_vat_plan, $contyear);
                }
                // return $myarray;

                // }
                // if ($mybr=="001") {  //--Remove 02192020
                //-- GPR DISCOUNTS

                // $this->fetchGPRDiscounts($details, $brcode, $area_cntr, $areaid, $dis_source, $myarray);
                // return $myarray;
            }
            // return $myarray;
        }

        // return $myarray;


        $rem = 'no value neeed review';
        // ! Delete record in database
        // -- JV #1 = Realization of GPR
        CRJjvEntry::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->where('expansion', 0)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->delete();

        $jvno1 = $jvno . "-01";
        $head = ['jv_no' => $jvno1];
        $body = [];
        $body[] = ['acctcode' => '200 400-01', 'acctname' => 'UNREALIZED GROSS PROFIT LOT', 'debit' => $totalgprlot, 'credit' => 0];
        $body[] = ['acctcode' => '200 400-02', 'acctname' => 'UNREALIZED GROSS PROFIT PLAN', 'debit' => $totalgprplan, 'credit' => 0];
        $body[] = ['acctcode' => '400 100-09', 'acctname' => 'REALIZED GROSS PROFIT - LOT', 'debit' => 0, 'credit' => $totalgprlot];
        $body[] = ['acctcode' => '400 100-11', 'acctname' => 'REALIZED GROSS PROFIT - PLAN', 'debit' => 0, 'credit' => $totalgprplan];
        $myarray['JV']['01']['HEAD'] = $head;
        $myarray['JV']['01']['BODY'] = $body;

        $data = [
            'brcode' => $brcode,
            'bookcode' => $bookcode,
            'date1' => $date1,
            'date2' => $date2,
            'jvno' => $jvno1,
            'acctcode' => '',
            'acctname' => '',
            'debit' => 0,
            'credit' => 0,
            'expansion' => 0,
            'remarks' => $rem,
        ];

        // ! Create data in database
        if ($totalgprlot > 0) {
            $data['acctcode'] = '200 400-01';
            $data['acctname'] = 'UNREALIZED GROSS PROFIT LOT';
            $data['debit'] = $totalgprlot;
            CRJjvEntry::create($data);
        }
        if ($totalgprplan > 0) {
            $data['acctcode'] = '200 400-02';
            $data['acctname'] = 'UNREALIZED GROSS PROFIT PLAN';
            $data['debit'] = $totalgprplan;
            CRJjvEntry::create($data);
        }
        if ($totalgprlot > 0 || $totalgprplan > 0) {
            if ($totalgprlot > 0) {
                $data['acctcode'] = '400 100-09';
                $data['acctname'] = 'REALIZED GROSS PROFIT - LOT';
                $data['credit'] = $totalgprlot;
                CRJjvEntry::create($data);
            }
            if ($totalgprplan > 0) {
                $data['acctcode'] = '400 100-11';
                $data['acctname'] = 'REALIZED GROSS PROFIT - PLAN';
                $data['credit'] = $totalgprplan;
                CRJjvEntry::create($data);
            }
        }

        //-- JV #3 = Adjustment on rebates and discounts
        $jvno1 = $jvno . "-03";
        $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
        $total_ugp_plan = $total_vat_plan;
        $head = ['jv_no' => $jvno1];
        $body = [];
        $body[] = ['acctcode' => '200 400-01', 'acctname' => 'UNREALIZED GROSS PROFIT LOT', 'debit' => $total_ugp_lot, 'credit' => 0];
        $body[] = ['acctcode' => '200 400-02', 'acctname' => 'UNREALIZED GROSS PROFIT PLAN', 'debit' =>  $total_ugp_plan, 'credit' => 0];
        $body[] = ['acctcode' => '502 210', 'acctname' => 'REBATES AND DISCOUNTS', 'debit' => 0, 'credit' => $totaldiscount + $total_vat_disc];
        $body[] = ['acctcode' => '200 500-01', 'acctname' => 'EVAT - OUTPUT TAX', 'debit' => 0, 'credit' => $totaloutput];
        $myarray['JV']['03']['HEAD'] = $head;
        $myarray['JV']['03']['BODY'] = $body;

        // ! Create data in database
        $data['jv_no'] = $jvno1;
        if ($totaloutput > 0 || $totaldiscount > 0) {
            if ($total_ugp_lot > 0) {
                $data['acctcode'] = '200 400-01';
                $data['acctname'] = 'UNREALIZED GROSS PROFIT LOT';
                $data['debit'] = $total_ugp_lot;
                $data['remarks'] = $total_vat_disc;
                CRJjvEntry::create($data);
            }
            if ($total_ugp_plan > 0) {
                $data['acctcode'] = '200 400-02';
                $data['acctname'] = 'UNREALIZED GROSS PROFIT PLAN';
                $data['debit'] = $total_ugp_plan;
                $data['remarks'] = $total_vat_disc;
                CRJjvEntry::create($data);
            }
        }
        if ($totaldiscount > 0) {
            $data['acctcode'] = '502 210';
            $data['acctname'] = 'REBATES AND DISCOUNTS';
            $data['credit'] = $totaldiscount + $total_vat_disc;
            $data['remarks'] = $rem;
            CRJjvEntry::create($data);
        }
        if ($totaloutput > 0) {
            $data['acctcode'] = '200 500-01';
            $data['acctname'] = 'EVAT - OUTPUT TAX';
            $data['credit'] = $totaloutput;
            $data['remarks'] = $rem;
            CRJjvEntry::create($data);
        }

        // $myarray['JV'][1] =
        return $myarray;
    }

    private function fetchGPRDiscounts($details, $brcode, $area_cntr, $areaid, $dis_source, &$myarray)
    {
        $date1 = $details->date1;
        $date2 = $details->date2;

        $areas = areaGPR::select('areaid')
            ->where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->get();

        // $sql = "SELECT DISTINCT fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaid, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear
        // FROM fin_tbl_crjlot_detail LEFT OUTER JOIN fin_tbl_crjhead ON fin_tbl_crjlot_detail.headuid = fin_tbl_crjhead.uid
        // WHERE (fin_tbl_crjhead.brcode = '$brcode') AND (fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2')
        // AND fin_tbl_crjlot_detail.areaid='$areaid'
        // AND (fin_tbl_crjlot_detail.areaid IN AAREAS)
        // ORDER BY fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear";

        $rs = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->distinct()
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->whereIn('fin_tbl_crjlot_detail.areaid', $areas)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        $col1 = 0;
        $col2 = 0;
        $col3 = 0;
        $col4 = 0;
        $col5 = 0;

        $repyear = date("Y", strtotime($date2));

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

                /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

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

                if ($rsgpr !== null) {
                    $gpr = round(floatval($rsgpr["gpr"]), 4);
                    $devcost = round(floatval($rsgpr["devcost"]), 2);
                }

                $uids = $this->fetchUIDS($details, $brcode, $orsrc);
                $discyear = $this->totalDiscount($brcode, $orsrc, $uids, $areaid, $contyear);

                if ($discyear != 0) {
                    $disc_pcf = round($discyear * 0.1, 2);
                    $disc_vat = $discyear - round($discyear / 1.12, 2);
                    $disc_netofpcfvat = $discyear - ($disc_pcf + $disc_vat);
                    $disc_gpr = round($disc_netofpcfvat * $gpr, 2);
                    $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                    // $total_vat_disc += $disc_vat;
                    // $totaldiscount += $disc_gpr;

                    $col1 = $discyear;
                    $col2 = ($disc_pcf + $disc_vat);
                    $col3 = $disc_netofpcfvat;
                    $col4 = $gpr;
                    $col5 = $disc_gpr;
                    $col6 = $disc_netdisc;

                    $data = [
                        'contyear' => $contyear,
                        'col1' => $col1,
                        'col2' => $col2,
                        'col3' => $col3,
                        'col4' => $col4,
                        'col5' => $col5,
                        'col6' => $col6,
                    ];

                    $myarray['EXPANSION'][$area_cntr]['DISCOUNT']['BODY'][] = $data;
                }
            }
        }
    }

    private function fetchGrossComputationLot($details, $brcode, $areaid, $area_cntr, $dis_source, &$myarray, &$totalgprlot, &$totaloutput)
    {
        $date1 = $details->date1;
        $date2 = $details->date2;
        //-- Gross profit computation - LOT
        // $rs = DB::connection('tfinance')
        //     ->table('fin_tbl_crjlot_detail')
        //     ->distinct()
        //     ->select(
        //         'fin_tbl_crjlot_detail.orsource',
        //         'fin_tbl_crjlot_detail.areaid',
        //         'fin_tbl_crjlot_detail.areaname',
        //         'fin_tbl_crjlot_detail.contractyear'
        //     )
        //     ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
        //     ->where('fin_tbl_crjlot_detail.brcode', $brcode)
        //     ->where('fin_tbl_crjlot_detail.areaid', $areaid)
        //     ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
        //     ->orderBy('fin_tbl_crjlot_detail.orsource')
        //     ->orderBy('fin_tbl_crjlot_detail.areaname')
        //     ->orderBy('fin_tbl_crjlot_detail.contractyear')
        //     ->get();
        // return $details;
        $rs = CRJLotDetail::select(
            DB::raw('max(fin_tbl_crjlot_detail.orsource) as orsource'),
            DB::raw('max(fin_tbl_crjlot_detail.areaid) as areaid'),
            DB::raw('max(fin_tbl_crjlot_detail.areaname) as areaname'),
            DB::raw('max(fin_tbl_crjlot_detail.contractyear) as contractyear'),
            DB::raw('max(fin_tbl_crjhead.ordate) as ordate'),
            // 'fin_tbl_crjlot_detail.areaid',
            // 'fin_tbl_crjlot_detail.areaname',
            // 'fin_tbl_crjlot_detail.contractyear',
            // 'fin_tbl_crjhead.ordate'
        )
            ->distinct()
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjlot_detail.brcode', $brcode)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->where('fin_tbl_crjlot_detail.orsource', $dis_source)
            ->where('fin_tbl_crjlot_detail.contractyear', '!=', 0)
            ->whereBetween('ordate', [$date1, $date2])
            ->groupBy('fin_tbl_crjlot_detail.areaname')
            // ->orderBy('fin_tbl_crjlot_detail.orsource')
            // ->orderBy('fin_tbl_crjlot_detail.areaname')
            // ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        // return $rs;

        // never used? - krbs
        // $rs1 = CRJLotDetail::where('fin_tbl_crjlot_detail.areaid', $areaid)
        //     ->where('brcode', $brcode)
        //     ->get();

        // return $rs1;
        // return $rs->count();

        $prevorsrc = "";
        $prevareaid = "";
        $header = 0;
        $col1 = 0;
        $col2 = 0;
        $col3 = 0;
        $col4 = 0;
        $col5 = 0;
        $col6 = 0;
        $col7 = 0;
        $col8 = 0;
        $col9 = 0;
        $col10 = 0;

        $repyear = date("Y", strtotime($date2));

        $temp_cntr = 0;
        $gareagpr = areaGPR::select('gpr', 'devcost', 'brcode', 'areaid', 'nyear')
            // ->where('brcode', $brcode)
            // ->where('areaid', $areaid)
            // ->where('nyear', $comp_year)
            // ->where('orsource', $dis_source)
            ->get();

        // return $gareagpr;
        foreach ($rs as $row) {
            $temp_cntr += 1;
            $orsrc = trim($row->orsource);

            // return $orsrc;
            // return $dis_source;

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

                // if ($prevareaid != $areaid) {
                //     $prevareaid = $areaid;
                //     if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                //     $myarray['EXPANSION'][$area_cntr]['GPC_LOT']['BODY']['AREA'] = [
                //         'orsrc'=>$orsrc,
                //         'areaname'=>$areaname,
                //     ];
                // }

                //-- GPR and DevCost
                $rsgpr = null;
                $comp_year = $contyear;
                // return $comp_year;

                if ($repyear >= 2017 && $contyear == $repyear) {
                    // $comp_year -= 1;
                }

                // return $comp_year;
                // $rsgpr = areaGPR::select('gpr', 'devcost')
                //     ->where('brcode', $brcode)
                //     ->where('areaid', $areaid)
                //     ->where('nyear', $comp_year)
                //     ->first();
                // return 'ok';
                $rsgpr = $gareagpr
                    ->where('brcode', $brcode)
                    ->where('areaid', trim($areaid))
                    ->where('nyear', $comp_year)
                    ->first();

                // return $rsgpr;

                if ($rsgpr !== null) {
                    $gpr = round(floatval($rsgpr["gpr"]), 4);
                    $devcost = round(floatval($rsgpr["devcost"]), 2);
                }

                //-- Cash
                // $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid'
                // AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc'
                // AND ordate BETWEEN '$date1' AND '$date2')";
                // $rstotal = $dbcon->execute($sql);

                // $uids = $this->fetchUIDS($details, $brcode, $orsrc);

                // return $uids;
                // $chunkedArrays = array_chunk($uids, 2000);

                $rscount = collect();

                $temp = CRJLotDetail::select('lotid', 'lotprice', 'principal', 'headuid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->join('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->where('fin_tbl_crjlot_detail.orsource', $orsrc)
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                    ->where('fin_tbl_crjlot_detail.contractyear', $contyear)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    // ->whereIn('headuid', $chunk)
                    ->get();


                // return $temp;

                // if ($temp->count() > 0) {
                //     return $temp_cntr;
                //     return $temp->count();
                // } else {
                //     // continue;
                // }

                // foreach ($chunkedArrays as $chunk) {
                //     $partialResults = $temp->whereIn('headuid', $chunk);

                //     $rscount = $rscount->merge($partialResults);
                // }
                $rscount = $temp;

                // return $rstotal['total'];
                // $rstotal = $rscount->sum('principal');


                if (count($rscount) > 0)
                    $cash = $rscount->sum('principal');

                // return $cash;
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

                // return $uids;
                // $chunkedArrays = array_chunk($uids, 2000);

                // $temp = collect();

                // foreach ($chunkedArrays as $chunk) {
                //     $partialResults = CRJLotDetail::select('addlot', 'dedlot', 'newpcf')
                //         ->where('brcode', $brcode)
                //         ->where('orsource', $orsrc)
                //         ->where('areaid', $areaid)
                //         ->where('paytype', 'cash')
                //         ->where('contractyear', $contyear)
                //         ->whereIn('headuid', $chunk)
                //         ->get();

                //     $temp = $temp->merge($partialResults);
                // }

                // $temp DB::connection('tfinance')
                //     ->table('fin_tbl_crjhead')
                //     ->select('uid')
                //     ->where('brcode', $brcode)
                //     ->where('orsource', $orsrc)
                //     ->whereBetween('ordate', [$details->date1,  $details->date2])
                //     ->get();

                $temp = CRJLotDetail::select('addlot', 'dedlot', 'newpcf')
                    ->join('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where('fin_tbl_crjlot_detail.orsource', $orsrc)
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                    ->where('fin_tbl_crjlot_detail.contractyear', $contyear)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1,  $date2])
                    // ->whereIn('headuid', $chunk)
                    ->get();

                // return $temp;

                if (count($temp) > 0) {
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
                $disc = $this->totalDiscount($details, $brcode, $orsrc, $areaid, $contyear);

                // $temp = DB::connection('tfinance')
                //     ->table('fin_tbl_crjhead')
                //     ->select('uid')
                //     ->where('brcode', $brcode)
                //     ->where('orsource', $orsrc)
                //     ->whereBetween('ordate', [$details->date1,  $details->date2])
                //     ->get();

                // get fp, dp and installment
                $crj_lot_details = CRJLotDetail::where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->join('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->where('fin_tbl_crjlot_detail.orsource', $orsrc)
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    // ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                    ->where('fin_tbl_crjlot_detail.contractyear', $contyear)
                    // ->where('headuid', $uids)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$details->date1,  $details->date2])
                    ->get();

                //-- FP
                $fp = round(floatval($crj_lot_details->where('paytype', 'fp')->sum('principal')), 2);
                //-- DP
                $dp = round(floatval($crj_lot_details->where('paytype', 'dp')->sum('principal')), 2);
                //-- Installment
                $inst = round(floatval($crj_lot_details->where('paytype', 'installment')->sum('principal')), 2);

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

                // return $fp;
                //-- Realization
                $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                //-- Output Tax
                $totaloutput += $cash_vat + $inst_vat;
                // return $totalgprlot;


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
        // return $myarray;

    }

    private function fetchTrivantage($details, $brcode, $areaid, $area_cntr, $dis_source, &$myarray, $areaname, &$totalgprplan, &$totaloutput, &$total_vat_plan, $contyear)
    {
        $date1 = $details->date1;
        $date2 = $details->date2;
        $disyr = date("Y");

        $col1 = 0;
        $col2 = 0;
        $col3 = 0;
        $col4 = 0;
        $col5 = 0;
        $col6 = 0;
        $col7 = 0;
        $col8 = 0;
        $col9 = 0;
        $col10 = 0;

        $repyear = date("Y", strtotime($date2));

        //-- GPR and DevCost
        $rsgpr = null;
        $comp_year = $contyear;

        if ($repyear >= 2017 && $contyear == $repyear) {
            $comp_year -= 1;
        }

        $temp = areaGPR::select('gpr', 'devcost')
            ->where('brcode', $brcode)
            ->where('areaname', $areaname)
            // ->where('nyear', $comp_year)
            ->get();

        // return $temp;
        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_triv = 0.5;
            $devcost_triv = 3000;
            $rsgpr = $temp->where('nyear', $comp_year);

            if (count($rsgpr) > 0) {
                $gpr_triv = round(floatval($rsgpr["gpr"]), 4);
                $devcost_triv = round(floatval($rsgpr["devcost"]), 2);
            }

            // $rsgpr = areaGPR::select('gpr', 'devcost')
            //     ->where('brcode', $brcode)
            //     ->where('areaname', $areaname)
            //     ->where('nyear', $comp_year)
            //     ->first();

            // if ($rsgpr !== null) {
            //     $gpr = round(floatval($rsgpr["gpr"]), 4);
            //     $devcost = round(floatval($rsgpr["devcost"]), 2);
            // }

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
                    $myarray['EXPANSION'][$area_cntr][$areaname]['BODY'][] = $data;
                }
            }
        }
    }

    private function totalDiscount($details, $brcode, $orsrc, $areaid, $contyear)
    {
        $disc = 0;
        $discyear1 = 0;
        $discyear2 = 0;
        $date1 = $details->date1;
        $date2 = $details->date2;

        //chunk array
        // $chunkedArrays = array_chunk($uids, 2000);

        $rsornya = collect();

        // $temp = DB::connection('tfinance')
        //     ->table('fin_tbl_crjhead')
        //     ->select('uid')
        //     ->where('brcode', $brcode)
        //     ->where('orsource', $orsrc)
        //     ->whereBetween('ordate', [$date1, $date2])
        //     ->get();

        // foreach ($chunkedArrays as $chunk) {
        //     $partialResults = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
        //         ->join('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
        //         ->where('fin_tbl_crjsundries.brcode', $brcode)
        //         ->where('fin_tbl_crjsundries.acctcode', '502 210')
        //         ->where('fin_tbl_crjsundries.orsource', $orsrc)
        //         ->whereIn('fin_tbl_crjsundries.headuid', $chunk)
        //         ->whereBetween('fin_tbl_crjhead.ordate', [$details->date1,  $details->date2])
        //         ->get();

        //     $rsornya = $rsornya->merge($partialResults);
        // }

        $rsornya = CRJSundries::select(
            'fin_tbl_crjsundries.orsource',
            'fin_tbl_crjsundries.ornumber',
            'fin_tbl_crjsundries.debit',
            'fin_tbl_crjsundries.credit'
        )
            ->join('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->where('fin_tbl_crjsundries.acctcode', '502 210')
            ->where('fin_tbl_crjsundries.orsource', $orsrc)
            // ->whereIn('fin_tbl_crjsundries.headuid', $chunk)
            ->whereBetween('fin_tbl_crjhead.ordate', [$details->date1,  $details->date2])
            ->get();

        if (count($rsornya) > 0) {
            foreach ($rsornya as $rownya) {
                $disgrp_orsrc = $rownya["orsource"];
                $disgrp_ornum = $rownya["ornumber"];
                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                    ->where('orsource', $disgrp_orsrc)
                    ->where('ornumber', $disgrp_ornum)
                    ->first();

                if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                    $disc += $discyear1 - $discyear2;
                }
            }
        }

        return $disc;
    }


    private function fetchUIDS($details, $brcode, $orsrc)
    {
        $temp = DB::connection('tfinance')
            ->table('fin_tbl_crjhead')
            ->select('uid')
            ->where('brcode', $brcode)
            ->where('orsource', $orsrc)
            ->whereBetween('ordate', [$details->date1,  $details->date2])
            ->get();

        return $temp->pluck('uid')->toArray();
    }
}
