<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11_09182018 extends Controller
{
    public function CRJPrinting11_09182018($wc_empid, $wc_brcode, $brcode, $date1, $date2)
    {

        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $brname = "";
        $braddr = "";
        $crjdata = array();
        $newcoa = array();
        $jv1_details = array();
        $jv3_details = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));

        $repyear = date("Y", strtotime($date2));
        $curyear = date("Y", strtotime($date1));

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $rem = trim($_SESSION["wc_empid"]) . " [" . date("mdYHi") . "]";

        // BRANCH
        $branch_details = $this->getBranch($brcode);

        // ACCOUNT CODES
        $newcoa = $this->getAccountCodes($brcode, $date1, $date2);

        // CRJ DATA
        $crj_data = $this->getCRJData($brcode, $date1, $date2, $newcoa);

        // OR SOURCES
        $orsource = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->distinct()
            ->first();

        foreach ($orsource as $row) {
            $dis_source = trim($row["orsource"]);
            $dis_srcname = "";

            $orsource_details = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->get();

            if (count($orsource_details) > 0)
                $dis_srcname = is_null($orsource_details->sourcename) ? "" :
                    strtoupper(trim($orsource_details->sourcename));

            // DETAILS
            $detail_principal = 0;
            $detail_interest = 0;
            $detail_debit = 0;
            $detail_credit = 0;
            $grand_debit = 0;
            $grand_credit = 0;
            $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;

            foreach ($crj_data as $row) {
                if (trim($row["orsrc"]) == $dis_source) {
                    $dis_acde = trim($row["acctcode"]);
                    $dis_evat = 0;

                    if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                    else $contnumprint = $row["contnum"];

                    $arr_intvat = explode("<br>", $row["intvat"]);
                    $arr_sunvat = explode("<br>", $row["sunvat"]);
                    foreach ($arr_intvat as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($arr_sunvat as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    }

                    if ($dis_evat == 0) $myevat = "-";
                    else $myevat = number_format($dis_evat, 2);

                    $data = [
                        'ordate' => $row['ordate'],
                        'ornum' => $row['ornum'],
                        'contnum' => $$contnumprint,
                        'payee' => $row['payee'],
                        'paytype' => $row['paytype'],
                        'principal' => $row['principal'],
                        'interest' => $row['interest'],
                        'acctcode' => $row['acctcode'],
                        'debit' => $row['debit'],
                        'credit' => $row['credit'],
                        'evat' => $myevat,
                    ];

                    array_push($orsource_data, $data);

                    foreach ($row["principal"] as $x1) {
                        $total_principal += round(floatval(str_replace(",", "", $x1)), 2);
                        $detail_principal += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($row["interest"] as $x1) {
                        $total_interest += round(floatval(str_replace(",", "", $x1)), 2);
                        $detail_interest += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($row["debit"] as $x1) {
                        $detail_debit += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_debit += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($row["credit"] as $x1) {
                        $detail_credit += round(floatval(str_replace(",", "", $x1)), 2);
                        $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                }
            }

            $orsource_summary = [
                'detail_principal' => floatval($detail_principal, 2),
                'detail_interest' => floatval($detail_interest, 2),
                'detail_debit' => floatval($detail_debit, 2),
                'detail_credit' => floatval($detail_credit, 2),
                'grand_evat' => floatval($grand_evat, 2),
            ];

            $grandcr += $total_principal + $total_interest;

            //
            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($crjdata as $row) {
                foreach ($row['principal'] as $x1) {
                    $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                    $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['interesst'] as $x1) {
                    $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                    $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['intvat'] as $x1) {
                    $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                    $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                }
                for ($h = 0; $h < count($row['acctcode']); $h++) {
                    $suma_acde = trim($row['acctcode'][$h]);
                    $suma_dr = round(floatval(str_replace(",", "", $row['debit'][$h])), 2);
                    $suma_cr = round(floatval(str_replace(",", "", $row['credit'][$h])), 2);
                    $suma_vat = round(floatval(str_replace(",", "", $row['sunvat'][$h])), 2);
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

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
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

                if ($debit == 0) $pdr = 0;
                else $pdr = number_format($debit, 2);
                if ($credit == 0) $pcr = 0;
                else $pcr = number_format($credit, 2);

                if ($pdr != 0 || $pcr != 0) {
                    $data = [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ];

                    array_push($account_data, $data);
                }
            }

            $account_summary = [
                'sumtotaldr' => number_format($sumtotaldr, 2),
                'sumtotalcr' => number_format($sumtotalcr, 2)
            ];

            if ($mybr != "xxx") {
                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = CRJLotDetail::select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_crjlot_detail')
                            ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                            ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                            ->where(function ($query) use ($brcode) {
                                $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                    ->orWhere('fin_tbl_areagpr.expansion', 1);
                            });
                    })
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->distinct()
                    ->get();

                $prevorsrc = "";
                $prevareaid = "";
                $header = 0;

                $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;

                foreach ($lot_details as $lot_detail) {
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

                            array_push($lot_detail, $data);

                            $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                        }
                    }

                    if ($prevareaid != $areaid) {
                        $prevareaid = $areaid;
                        if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                        $area = $areaid - $areaname;
                    }

                    // GPR AND DEVCOST
                    $this->getAreaGrossProfitRatio($brcode, $areaid, $repyear, $contyear);

                    // CASH
                    $cash_details = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
                        ->where('brcode', $brcode)
                        ->where('orsource', $orsrc)
                        ->where('areaid', $areaid)
                        ->where('paytype', 'cash')
                        ->where('contractyear', $contyear)
                        ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                            $query->select('uid')
                                ->from('fin_tbl_crjhead')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->whereBetween('ordate', [$date1, $date2]);
                        })
                        ->get();

                    $cash = is_null($cash_details->total) ? 0 :
                        round(floatval($cash_details->total), 2);

                    $cash_details2 = CRJLotDetail::where('brcode', $brcode)
                        ->where('orsource', $orsrc)
                        ->where('areaid', $areaid)
                        ->where('paytype', 'cash')
                        ->where('contractyear', $contyear)
                        ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                            $query->select('uid')
                                ->from('fin_tbl_crjhead')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->whereBetween('ordate', [$date1, $date2]);
                        })
                        ->get();

                    $cashlot = 0;

                    // NUMBER OF LOT PAID
                    foreach ($cash_details2 as $cash_detail) {
                        $dis_lotid = explode("-", $cash_detail["lotid"]);

                        if (count($dis_lotid) > 3) {
                            $pernolots = 1 + (intval($dis_lotid[3]) - intval($dis_lotid[2]));
                            $perlot50 = round(floatval($cash_detail["lotprice"]) * 0.775, 2);
                            $perdisc = round(floatval($cash_detail["principal"]) / $pernolots, 2);
                            $perprin = round(floatval($cash_detail["principal"]), 2);

                            // EXCESS
                            if ($perdisc < $perlot50) {
                                $perlot1 = round(floatval($cash_detail["lotprice"]), 2) - 15000;
                                for ($i = 1; $i <= $pernolots; $i++) {
                                    $est1 = $perlot1 * $i;
                                    $est2 = round(floatval($cash_detail["lotprice"]), 2) * $i;
                                    if ($perprin >= $est1 && $perprin <= $est2) {
                                        $cashlot += $i;
                                        break;
                                    }
                                }
                            } else {
                                $cashlot += $pernolots;
                            }
                        } else {
                            $cashlot++;
                        }

                        $cash_total = CRJLotDetail::select('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'cash')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $cashlot1 = is_null($cash_total->total1) ? 0 : intval($cash_total->total1);
                        $cashlot2 = is_null($cash_total->total2) ? 0 : intval($cash_total->total2);
                        $cashlot3 = is_null($cash_total->total3) ? 0 : intval($cash_total->total3);

                        //  GATHER PCF AMOUNT FROM SJ
                        /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                        $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$date1' AND '$date2')";
                        $rssj = $dbcon->execute($sql);
                        $cash_pcf = is_null($rssj->fields["tpcf"])?0:round(floatval($rssj->fields["tpcf"]),2);
                        $rssj = null;
                         **/

                        /**UNCOMMENT, 03-23-2022**/
                        $cash_pcf = round($cash * 0.1, 2);

                        /**UNCOMMENT, 03-23-2022**/
                        if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                        $cash_vat = $cash - round($cash / 1.12, 2);
                        $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                        $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                        $cash_grossprofit = $cash_netofpcfvat - $cash_dev;


                        // DISCOUNT
                        $discyear1 = 0;
                        $discyear2 = 0;
                        $disc = 0;

                        $discount_details = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                            ->where('brcode', $brcode)
                            ->where('acctcode', '502 210')
                            ->where('orsource', $orsrc)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->get();

                        if (count($discount_details) > 0) {
                            foreach ($discount_details as $discount_detail) {
                                $disgrp_orsrc = $discount_detail["orsource"];
                                $disgrp_ornum = $discount_detail["ornumber"];
                                $discyear1 = is_null($discount_detail["debit"]) ? 0 : round(floatval($discount_detail["debit"]), 2);
                                $discyear2 = is_null($discount_detail["credit"]) ? 0 : round(floatval($discount_detail["credit"]), 2);

                                $area_details = areaGPR::select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->first();

                                if (trim($area_details->areaid) == trim($areaid) && intval($area_details->contractyear) == $contyear) {
                                    $disc += $discyear1 - $discyear2;
                                }
                            }
                        }

                        // FP
                        $fp = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'fp')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $fp = is_null($fp->total) ? 0 : round(floatval($fp->total), 2);

                        // DP
                        $downpayment_details = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'dp')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $dp = is_null($downpayment_details->total) ? 0 : round(floatval($downpayment_details->total), 2);

                        // INSTALLMENT
                        $installment_details = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'installment')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $inst = is_null($installment_details->total) ? 0 : round(floatval($installment_details->total), 2);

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
                        $coldisc = $disc == 0 ? "-" : number_format($disc, 2);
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

                        // REALIZATION
                        $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                        // OUTPUT TAX
                        $totaloutput += $cash_vat + $inst_vat;

                        if ($contyear >= 1976) {

                            if (count($jv1_details) == 0) {
                                $jv1_details[] = array(
                                    "contyear" => $contyear,
                                    "onlot" => $cash_grossprofit + $inst_grossprofit,
                                    "onplan" => 0,
                                    "onplanplus" => 0
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1_details as &$chk) {
                                    if (trim($chk["contyear"]) == $contyear) {
                                        $jv1gpr = $chk["onlot"] + ($cash_grossprofit + $inst_grossprofit);
                                        $chk["onlot"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1_details[] = array(
                                        "contyear" => $contyear,
                                        "onlot" => $cash_grossprofit + $inst_grossprofit,
                                        "onplan" => 0,
                                        "onplanplus" => 0
                                    );
                                }
                            }

                            $col5 = $dp == 0 ? "-" : number_format($dp, 2);
                            $col6 = $fp == 0 ? "-" : number_format($fp, 2);
                            $col7 = $inst == 0 ? "-" : number_format($inst, 2);

                            if (count($jv3_details) == 0) {
                                $jv3_details[] = array(
                                    "contyear" => $contyear,
                                    "area" => $areaid,
                                    "gpr" => $gpr,
                                    "onlot" => ($cash + $dp + $fp + $inst),
                                    "onplan" => 0,
                                    "onplanplus" => 0,
                                    "onlotdisc" => $disc,
                                    "onplandisc" => 0
                                );
                            } else {
                                $foundjv3 = "no";
                                foreach ($jv3_details as &$chk) {
                                    if (trim($chk["contyear"]) == $contyear) { //if (trim($chk["contyear"])==$contyear && trim($chk["area"])==$areaid) {
                                        $jv3onlot = $chk["onlot"] + ($cash + $dp + $fp + $inst);
                                        $jv3disc = $chk["onlotdisc"] + $disc;
                                        $jv3gpr = ($chk["gpr"] + $gpr) / 2;
                                        $chk["onlot"] = $jv3onlot;
                                        $chk["onlotdisc"] = $jv3disc;
                                        $chk["gpr"] = $jv3gpr;
                                        $foundjv3 = "yes";
                                    }
                                }
                                if ($foundjv3 == "no") {
                                    $jv3_details[] = array(
                                        "contyear" => $contyear,
                                        "area" => $areaid,
                                        "gpr" => $gpr,
                                        "onlot" => ($cash + $dp + $fp + $inst),
                                        "onplan" => 0,
                                        "onlotdisc" => $disc,
                                        "onplandisc" => 0
                                    );
                                }
                            }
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

                            array_push($jv1_details, $data);
                        }

                        $header++;
                    }
                }

                $subtotal_data = [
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

                $grandtotal_data = [
                    'gcol11' => $gcol11,
                    'gcol21' => $gcol21,
                    'gcol31' => $gcol31,
                    'gcol41' => $gcol41,
                    'gcol51' => $gcol51,
                    'gcol61' => $gcol61,
                    'gcol71' => $gcol71,
                    'gcol91' => $gcol91,
                    'gcolx1' => $gcolx1,
                    'gcol81' => $gcol81,
                    'gcol101' => $gcol101,
                ];

                // GROSS PROFIT COMPUTATION - PLAN
                $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
                $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;
                $disyr = date("Y");

                for ($yr = 1990; $yr <= $disyr; $yr++) {
                    $gpr_triv = 0.5;
                    $devcost_triv = 3000;

                    $area_details = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE')
                        ->where('nyear', $yr)
                        ->first();

                    if (!empty($area_details)) {
                        $gpr_triv = round(floatval($area_details->gpr), 4);
                        $devcost_triv = round(floatval($area_details->devcost), 2);
                    }

                    if ($repyear >= 2017) {
                        if ($contyear == $repyear) {
                            $myprevyear = $yr - 1;

                            $area_details = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $brcode)
                                ->where('areaname', 'TRIVANTAGE')
                                ->where('nyear', $yr)
                                ->first();

                            if (!empty($area_details)) {
                                $gpr_triv = round(floatval($area_details->gpr), 4);
                                $devcost_triv = round(floatval($area_details->devcost), 2);
                            }
                        }
                    }

                    // CASH
                    $cash_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                        ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                        ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr1 = 0;
                    $totalcr1 = 0;
                    foreach ($cash_details as $my1) {
                        $totaldr1 += round(floatval($my1["debit"]), 2);
                        $totalcr1 += round(floatval($my1["credit"]), 2);
                    }

                    // DOWNPAYMENT
                    $downpayment_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                        ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                        ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr2 = 0;
                    $totalcr2 = 0;
                    foreach ($downpayment_details as $my1) {
                        $totaldr2 += round(floatval($my1["debit"]), 2);
                        $totalcr2 += round(floatval($my1["credit"]), 2);
                    }

                    // FP
                    $fp_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotExists(function ($query) use ($brcode) {
                            $query->select(DB::raw('1'))
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.headuid', '=', DB::raw('fin_tbl_crjsundries.headuid'))
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                        ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                        ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr3 = 0;
                    $totalcr3 = 0;
                    foreach ($fp_details as $my1) {
                        $totaldr3 += round(floatval($my1["debit"]), 2);
                        $totalcr3 += round(floatval($my1["credit"]), 2);
                    }

                    // MI
                    $installment_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotExists(function ($query) use ($brcode) {
                            $query->select(DB::raw('1'))
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.headuid', '=', DB::raw('fin_tbl_crjsundries.headuid'))
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                        ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                        ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr4 = 0;
                    $totalcr4 = 0;
                    foreach ($installment_details as $my1) {
                        $totaldr4 += round(floatval($my1["debit"]), 2);
                        $totalcr4 += round(floatval($my1["credit"]), 2);
                    }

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

                        // REALIZATION
                        if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                        else  $totalgprplan += $inst_profit;
                        // OUTPUT TAX
                        $totaloutput += $cash_vat + $inst_vat;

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

                        $ggcol11 += ($totalcr1 - $totaldr1);
                        $ggcol21 += $cash_vat;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                        $ggcol51 += ($totalcr2 - $totaldr2);
                        $ggcol61 += ($totalcr3 - $totaldr3);
                        $ggcol71 += ($totalcr4 - $totaldr4);
                        $ggcol81 += $col7a1;
                        $ggcol91 += $inst_vat;
                        $ggcol101 += $inst_profit;
                        $total_vat_plan += $inst_vat;

                        if ($yr >= 1976) {
                            if (count($jv1_details) == 0) {
                                $jv1_details[] = array(
                                    "contyear" => $yr,
                                    "onlot" => 0,
                                    "onplan" => $inst_profit,
                                    "onplanplus" => 0
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1_details as &$chk) {
                                    if (trim($chk["contyear"]) == $yr) {
                                        $jv1gpr = $chk["onplan"] + $inst_profit;
                                        $chk["onplan"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1_details[] = array(
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => $inst_profit,
                                        "onplanplus" => 0
                                    );
                                }
                            }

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

                            array_push($plan_data, $data);
                        }

                        $disyr = date("Y");
                    }
                }

                $plan_subtotal = [
                    'col11' => $col11,
                    'col21' => $col21,
                    'col31' => $col31,
                    'col41' => $col41,
                    'col51' => $col51,
                    'col61' => $col61,
                    'col71' => $col71,
                    'col81' => $col81,
                    'col91' => $col91,
                    'col101' => $col101,
                ];

                $plan_grandtotal = [
                    'gcol11' => $gcol11,
                    'gcol21' => $gcol21,
                    'gcol31' => $gcol31,
                    'gcol41' => $gcol41,
                    'gcol51' => $gcol51,
                    'gcol61' => $gcol61,
                    'gcol71' => $gcol71,
                    'gcol81' => $gcol81,
                    'gcol91' => $gcol91,
                    'gcol101' => $gcol101,
                ];

                // PLUS
                $disyr = date("Y");
                $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

                for ($yr = 1990; $yr <= $disyr; $yr++) {
                    $gpr_plus = 0.5;
                    $devcost_plus = 3000;

                    $area_details = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        ->where('nyear', $yr)
                        ->first();

                    if (count($area_details) > 0) {
                        $gpr_plus = round(floatval($area_details->gpr), 4);
                        $devcost_plus = round(floatval($area_details->devcost), 2);
                    }

                    if ($repyear >= 2017) {
                        if ($contyear == $repyear) {
                            $myprevyear = $yr - 1;
                            $area_details = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $brcode)
                                ->where('areaname', 'TRIVANTAGE PLUS')
                                ->where('nyear', $yr)
                                ->first();

                            if (count($area_details) > 0) {
                                $gpr_plus = round(floatval($area_details->gpr), 4);
                                $devcost_plus = round(floatval($area_details->devcost), 2);
                            }
                            $rsgpr = null;
                        }
                    }

                    // CASH
                    $cash_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', '=', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', '=', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '=', '100 200-03')
                        ->whereNotIn('fin_tbl_crjsundries.remarks', ['trivantage', 'trivantage gold'])
                        ->whereNotNull('fin_tbl_crjsundries.remarks')
                        ->where('fin_tbl_crjsundries.remarks', '<>', '')
                        ->where('fin_tbl_crjlot_detail.paytype', '=', 'cash')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr1 = 0;
                    $totalcr1 = 0;
                    foreach ($cash_details as $my1) {
                        $totaldr1 += round(floatval($my1["debit"]), 2);
                        $totalcr1 += round(floatval($my1["credit"]), 2);
                    }

                    // DOWNPAYMENT
                    $downpayment_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', '=', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', '=', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '=', '100 200-03')
                        ->whereNotIn('fin_tbl_crjsundries.remarks', ['trivantage', 'trivantage gold'])
                        ->whereNotNull('fin_tbl_crjsundries.remarks')
                        ->where('fin_tbl_crjsundries.remarks', '<>', '')
                        ->where('fin_tbl_crjlot_detail.paytype', '=', 'dp') // For Query 1: 'dp' for down payment
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr2 = 0;
                    $totalcr2 = 0;
                    foreach ($downpayment_details as $my1) {
                        $totaldr2 += round(floatval($my1["debit"]), 2);
                        $totalcr2 += round(floatval($my1["credit"]), 2);
                    }

                    // FP
                    $fp_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', '=', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', '=', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '=', '100 200-03')
                        ->whereNotIn('fin_tbl_crjsundries.remarks', ['trivantage', 'trivantage gold'])
                        ->whereNotNull('fin_tbl_crjsundries.remarks')
                        ->where('fin_tbl_crjsundries.remarks', '<>', '')
                        ->where('fin_tbl_crjlot_detail.paytype', '=', 'fp') // For Query 1: 'dp' for down payment
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr3 = 0;
                    $totalcr3 = 0;
                    foreach ($fp_details as $my1) {
                        $totaldr3 += round(floatval($my1["debit"]), 2);
                        $totalcr3 += round(floatval($my1["credit"]), 2);
                    }

                    // INSTALLMENT
                    $installment_details = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                        ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                ->where(function ($query) use ($brcode) {
                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                        ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                                });
                        })
                        ->where('fin_tbl_crjsundries.orsource', '=', $dis_source)
                        ->where('fin_tbl_crjsundries.contractyear', '=', $yr)
                        ->where('fin_tbl_crjsundries.acctcode', '=', '100 200-03')
                        ->whereNotIn('fin_tbl_crjsundries.remarks', ['trivantage', 'trivantage gold'])
                        ->whereNotNull('fin_tbl_crjsundries.remarks')
                        ->where('fin_tbl_crjsundries.remarks', '<>', '')
                        ->where('fin_tbl_crjlot_detail.paytype', '=', 'dp') // For Query 1: 'dp' for down payment
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
                        ->distinct()
                        ->get();

                    $totaldr4 = 0;
                    $totalcr4 = 0;
                    foreach ($installment_details as $my1) {
                        $totaldr4 += round(floatval($my1["debit"]), 2);
                        $totalcr4 += round(floatval($my1["credit"]), 2);
                    }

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

                        // REALIZATION
                        if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                        else  $totalgprplan += $inst_profit;
                        // PUTPUT TAX
                        $totaloutput += $cash_vat + $inst_vat;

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

                        $ggcol11 += ($totalcr1 - $totaldr1);
                        $ggcol21 += $cash_vat;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                        $ggcol51 += ($totalcr2 - $totaldr2);
                        $ggcol61 += ($totalcr3 - $totaldr3);
                        $ggcol71 += ($totalcr4 - $totaldr4);
                        $ggcol81 += $col7a1;
                        $ggcol91 += $inst_vat;
                        $ggcol101 += $inst_profit;
                        $total_vat_plan += $inst_vat;

                        if ($yr >= 1976) {

                            if (count($jv1_details) == 0) {
                                $jv1_details[] = array(
                                    "contyear" => $yr,
                                    "onlot" => 0,
                                    "onplan" => 0,
                                    "onplanplus" => $inst_profit
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1_details as &$chk) {
                                    if (trim($chk["contyear"]) == $yr) {
                                        $jv1gpr = $chk["onplanplus"] + $inst_profit;
                                        $chk["onplanplus"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1_details[] = array(
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => 0,
                                        "onplanplus" => $inst_profit
                                    );
                                }
                            }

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

                            array_push($plus_data, $data);
                        }
                    }
                }

                $plus_subtotal = [
                    'col11' => $col11,
                    'col21' => $col21,
                    'col31' => $col31,
                    'col41' => $col41,
                    'col51' => $col51,
                    'col61' => $col61,
                    'col71' => $col71,
                    'col81' => $col81,
                    'col91' => $col91,
                    'col101' => $col101,
                ];

                if ($plan_data != "" || $plus_data != "") {
                    $plus_grandtotal = [
                        'ggcol11' => $ggcol11,
                        'ggcol21' => $ggcol21,
                        'ggcol31' => $ggcol31,
                        'ggcol41' => $ggcol41,
                        'ggcol51' => $ggcol51,
                        'ggcol61' => $ggcol61,
                        'ggcol71' => $ggcol71,
                        'ggcol81' => $ggcol81,
                        'ggcol91' => $ggcol91,
                        'ggcol101' => $ggcol101,
                    ];
                }

                // DISCOUNTS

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

                $discount_details = CRJLotDetail::select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_crjlot_detail')
                            ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                            ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                            ->where(function ($subQuery) use ($brcode) {
                                $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                    ->orWhere('fin_tbl_areagpr.expansion', 1);
                            });
                    })
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->distinct()
                    ->get();

                foreach ($discount_details as $discount_detail) {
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

                        // GPR AND DEVCOST
                        $area_details = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $contyear)
                            ->first();

                        if (!empty($area_details)) {
                            $gpr = round(floatval($area_details->gpr), 4);
                            $devcost = round(floatval($area_details->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;

                                $area_details = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $brcode)
                                    ->where('areaid', $areaid)
                                    ->where('nyear', $myprevyear)
                                    ->first();

                                if (!empty($area_details)) {
                                    $gpr = round(floatval($area_details->gpr), 4);
                                    $devcost = round(floatval($area_details->devcost), 2);
                                }
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;

                        $sundries_details = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                            ->where('brcode', $brcode)
                            ->where('acctcode', '502 210')
                            ->where('orsource', $orsrc)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->get();

                        if (count($sundries_details) > 0) {
                            foreach ($sundries_details as $sundries_detail) {
                                $disgrp_orsrc = $sundries_detail["orsource"];
                                $disgrp_ornum = $sundries_detail["ornumber"];
                                $discyear1 = is_null($sundries_detail["debit"]) ? 0 : round(floatval($sundries_detail["debit"]), 2);
                                $discyear2 = is_null($sundries_detail["credit"]) ? 0 : round(floatval($sundries_detail["credit"]), 2);

                                $area_details = areaGPR::select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->frist();

                                if (trim($area_details->areaid) == trim($areaid) && intval($area_details->contractyear) == $contyear) {
                                    $discyear += $discyear1 - $discyear2;
                                }
                            }
                        }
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

                            $data = [
                                'contyear' => $contyear,
                                'col1' => $col1,
                                'col2' => $col2,
                                'col3' => $col3,
                                'col4' => $col4,
                                'col5' => $col5,
                                'col6' => $col6,
                            ];

                            $header++;
                        }
                    }
                }

                if ($printba != "no") {

                    $sub_total = [
                        'col11' => $col11,
                        'col21' => $col21,
                        'col31' => $col31,
                        'col41' => $col41,
                        'col51' => $col51,
                    ];

                    $grand_total = [
                        'gcol11' => $gcol11,
                        'gcol21' => $gcol21,
                        'gcol31' => $gcol31,
                        'gcol41' => $gcol41,
                        'gcol51' => $gcol51,
                    ];
                }
            }
        }

        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $use_header = $header1;
        }

        // JV #1 = REALIZATION OF GPR
        $jvno1 = "";

        CRJjvEntry::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 0)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->delete();

        if ($totalgprlot > 0 || $totalgprplan > 0) {
            $jvno1 = $jvno . "-01";
        }

        $this->realizationGPR();

        // JV #3 = ADJUSTMENT ON REBATES AND DISCOUNTS
        $this->adjustmentForRebatesAndDiscounts();

        // JV 1 AND JV 2 SUMMARY
        if (count($jv1_details) > 0 || count($jv3_details) > 0) {
            sort($jv1_details);
            sort($jv3_details);

            foreach ($jv1_details as $row) {
                $xcontyear = $row["contyear"];
                $xonlot = $row["onlot"];
                $xonplan = $row["onplan"];
                $xonplanplus = $row["onplanplus"];
                $txonlot += $xonlot;
                $txonplan += $xonplan;
                $txonplanplus += $xonplanplus;

                if ($xonlot <= 0) $xonlot = '-';
                if ($xonplan <= 0) $xonplan = '-';
                if ($xonplanplus <= 0) $xonplanplus = '-';

                $data = [
                    'xcontyear' => $xcontyear,
                    'xonlot' => $xonlot,
                    'xonplan' => $xonplan,
                    'xonplanplus' => $xonplanplus,
                ];

                array_push($jv1_data, $data);
            }

            $jv1_summary = [
                'txonlot' => $txonlot,
                'txonplan' => $txonplan,
                'txonplanplus' => $txonplanplus,
            ];

            $txonlot = $txonplan = 0;

            foreach ($jv3_summary as $row) {
                $xcontyear = $row["contyear"];
                //$xarea = $row["area"];
                $xgpr = $row["gpr"];
                $xlot = $row["onlot"];
                $xevatplan1 = $row["onplan"];
                $xonlotdisc = $row["onlotdisc"];
                $xevatplan2 = $row["onplandisc"];

                $evat1 = ($xlot - $xonlotdisc) * 12 / 112;
                $evat2 = $xonlotdisc * 12 / 112;
                $add_evat1evat2 = $evat1 + $evat2;
                $discount_net_of_pcf_and_vat = ($xonlotdisc * 0.9) - $evat2;
                $xonlot = $add_evat1evat2 + ($discount_net_of_pcf_and_vat * $xgpr);

                $xonplan = 0; //$xevatplan1 + ($xevatplan2 * 12 / 112);

                $txonlot += $xonlot;
                $txonplan += $xonplan;

                if ($xonlot <= 0) $xonlot = '-';
                if ($xonplan <= 0) $xonplan = '-';

                $data = [
                    'xcontyear' => $xcontyear,
                    'xonlot' => $xonlot,
                    'xonplan' => $xonplan,
                ];

                array_push($jv3_data, $data);
            }

            $jv3_summary = [
                'txonlot' => $txonlot,
                'txonplan' => $txonplan,
            ];
        }

        return "print";
    }

    public function getCRJData($brcode, $date1, $date2, $newcoa)
    {
        $detailpri = 0;
        $detailint = 0;
        $detaildr = 0;
        $detailcr = 0;

        $crj_data = array();

        $crj_details = CRJHead::select([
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
        ])
            ->where('brcode', '=', $brcode)
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                    })
                    ->orderBy('fin_tbl_crjhead_1.uid');
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (count($crj_details) <= 0) return;

        // LOOP THROUGH CRJ DATA
        foreach ($crj_details as $row) {
            $uid = $row["uid"];
            $orsource = $row["orsource"];
            $ornumber = $row["ornumber"];
            $ordate = substr($row["ordate"], 0, 10);
            $contnumber = $row["contractnumber"];
            //$payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
            $payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
            $amount = number_format(round(floatval($row["amount"]), 2), 2);
            $orstatus = trim($row["orstatus"]);

            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            $crj_head = CRJHead::where('brcode', $brcode)
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('uid', $uid)
                ->get();

            if (count($crj_head) > 0) {

                $crj_lot_details = CRJLotDetail::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->where('paytype', '<>', 'reserve')
                    ->first();

                if (count($crj_lot_details) > 0) {

                    foreach ($crj_lot_details as $lot_detail) {
                        $coltype .= $lot_detail["paytype"] . "<br>";
                        if (floatval($lot_detail["principal"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($lot_detail["principal"]), 2);
                        if (floatval($lot_detail["interest"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($lot_detail["interest"]), 2);
                        if (floatval($lot_detail["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($lot_detail["vat"]), 2);

                        $detailpri += round(floatval($lot_detail["principal"]), 2);
                        $detailint += round(floatval($lot_detail["interest"]), 2);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $crj_sundries_details = CRJSundries::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->first();

                if (count($crj_sundries_details) > 0) {

                    foreach ($crj_sundries_details as $sundries_detail) {
                        $dis_acde = trim($sundries_detail["acctcode"]);
                        $dis_debit = round(floatval($sundries_detail["debit"]), 2);
                        $dis_credit = round(floatval($sundries_detail["credit"]), 2);
                        $granddr += $dis_debit;
                        $grandcr += $dis_credit;
                        $detaildr += $dis_debit;
                        $detailcr += $dis_credit;

                        $acctcode .= $sundries_detail["acctcode"] . "<br>";
                        if (floatval($sundries_detail["debit"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($sundries_detail["debit"]), 2);
                        if (floatval($sundries_detail["credit"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($sundries_detail["credit"]), 2);
                        if (floatval($sundries_detail["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($sundries_detail["vat"]), 2);

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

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

            $data = [
                'brcode' => $brcode,
                'orsrc' => $orsource,
                'ordate' => $ordate,
                'ornum' => $ornumber,
                'contnum' => $contnumber,
                'payee' => $payee,
                'amount' => $amount,
                'paytype' => $coltype,
                'principal' => $principal,
                'interest' => $interest,
                'acctcode' => $acctcode,
                'debit' => $debit,
                'credit' => $credit,
                'uid' => $uid,
                'orstatus' => $orstatus,
                'intvat' => $intvat,
                'sunvat' => $sunvat
            ];

            array_push($crj_data, $data);
        }

        return $crj_data;
    }

    public function getAccountCodes($brcode, $date1, $date2)
    {
        $newcoa = array();

        $accounts_details = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->whereNotIn('acctcode', ['100 200-01', '400 200-01', '200 500-01'])
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($accounts_details as $row) {
            $acctcode = $row["acctcode"];
            $acctname = "";

            $coa_details = LBCoa::select('acctname')
                ->where('acctcode', '=', $acctcode)
                ->first();

            $acctname = is_null($coa_details->acctname) ? "" : trim($coa_details->acctname);
            $acctname = str_replace("/", "|", $acctname);

            array_push($newcoa, [
                'acctcode' => $acctcode,
                'acctname' => $acctname,
                'debit' => 0,
                'credit' => 0
            ]);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        return $newcoa;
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

    public function getTrivantage() {}

    public function realizationGPR($brcode, $date1, $date2)
    {
        if ($totalgprlot > 0) {
            $totalgprlot =  (float) $totalgprlot;

            $data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '200 400-01',
                'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                'debit' => $totalgprlot,
                'credit' => 0,
                'expansion' => 0,
                'remarks' => $rem,
            ];

            CRJjvEntry::create($data);
        }

        if ($totalgprplan > 0) {
            $totalgprplan = (float) $totalgprplan;

            $data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '200 400-02',
                'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                'debit' => $totalgprplan,
                'credit' => 0,
                'expansion' => 0,
                'remarks' => $rem,
            ];

            CRJjvEntry::create($data);
        }

        if ($totalgprlot > 0 || $totalgprplan > 0) {
            if ($totalgprlot > 0) {
                $totalgprlot = (float) $totalgprlot;

                $data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '400 100-09',
                    'acctname' => 'REALIZED GROSS PROFIT - LOT',
                    'debit' => 0,
                    'credit' => $totalgprlot,
                    'expansion' => 0,
                    'remarks' => $rem,
                ];

                CRJjvEntry::create($data);
            }

            if ($totalgprplan > 0) {
                $$totalgprplan = (float) $totalgprplan;

                $data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '400 100-11',
                    'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                    'debit' => 0,
                    'credit' => $totalgprplan,
                    'expansion' => 0,
                    'remarks' => $rem,
                ];

                CRJjvEntry::create($data);
            }

            $jv_summary = [
                'total_debit' => $totalgprlot + $totalgprplan,
                'total_credit' => $totalgprlot + $totalgprplan,
            ];
        }

        return 1;
    }

    public function adjustmentForRebatesAndDiscounts($brcode, $date1, $date2)
    {
        if ($totaloutput > 0 || $totaldiscount > 0) {
            $jvno1 = $jvno . "-03";

            $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
            $total_ugp_plan = $total_vat_plan;

            if ($total_ugp_lot > 0) {
                $total_ugp_lot = (float) $total_ugp_lot;

                $data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $total_ugp_lot,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $total_vat_disc,
                ];

                CRJjvEntry::create($data);
            }

            if ($total_ugp_plan > 0) {
                $total_ugp_plan = (float) $total_ugp_plan;
                $data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => $total_ugp_plan,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $total_vat_disc,
                ];

                CRJjvEntry::create($data);
            }
        }

        if ($totaldiscount > 0) {
            $totaldiscount = floatval($totaldiscount + $total_vat_disc);

            $data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '502 210',
                'acctname' => 'REBATES AND DISCOUNTS',
                'debit' => 0,
                'credit' => $totaldiscount,
                'expansion' => 0,
                'remarks' => $rem,
            ];

            CRJjvEntry::create($data);
        }

        if ($totaloutput > 0) {
            $totaloutput = (float) $totaloutput;

            $data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '200 500-01',
                'acctname' => 'EVAT - OUTPUT TAX',
                'debit' => 0,
                'credit' => $totaloutput,
                'expansion' => 0,
                'remarks' => $rem,
            ];

            CRJjvEntry::create($data);
        }

        if ($totaloutput > 0 || $totaldiscount > 0) {
            $jv3_total = [
                'total_debit' => floatval($totaldiscount + $total_vat_disc + $totaloutput),
                'total_credit' => floatval($totaldiscount + $total_vat_disc + $totaloutput)
            ];
        }

        return 1;
    }

    public function getAreaGrossProfitRatio($brcode, $areaid, $repyear, $contyear)
    {
        $area_details = areaGPR::select('gpr', 'devcost')
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->where('nyear', $contyear)
            ->first();

        if (!empty($area_detail)) {
            $gpr = round(floatval($area_detail->gpr), 4);
            $devcost = round(floatval($area_detail->devcost), 2);
        }

        if ($repyear >= 2017) {
            if ($contyear == $repyear) {
                $myprevyear = $contyear - 1;

                $area_details = areaGPR::select('gpr', 'devcost')
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $myprevyear)
                    ->get();;

                if (!empty($area_details)) {
                    $gpr = round(floatval($area_details->gpr), 4);
                    $devcost = round(floatval($area_details->devcost), 2);
                }
            }
        }

        return ['gpr' => $gpr, 'devcost' => $devcost];
    }
}
