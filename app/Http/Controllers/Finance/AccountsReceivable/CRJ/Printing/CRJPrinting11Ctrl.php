<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\Fin_Tbl_Areagpr;
use App\Models\Finance\fin_tbl_crjlot_detail;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Finance\tLots;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11Ctrl extends Controller
{
    public function CRJPrinting11($wc_empid, $wc_brcode, $brcode, $date1, $date2)
    {
        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $brname = "";
        $braddr = "";
        $crjdata = [];
        $newcoa = [];
        $jv1arrdetails = [];
        $jv3arrdetails = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $db = "tFinance";
        $db1 = "IARS";

        if ($brcode == "001") return;
        if ($brcode != "018") $db1 = "IARS_" . $brcode;

        // crypts and entombments 09192018
        $ltype = tLots::select('AreaId', 'LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->distinct()
            ->get();

        $jvno = date("Y-m", strtotime($date1));
        $repyear = date("Y", strtotime($date2));
        $sql = CRJHead::selectRaw("gettoday() as today")->first();
        $curyear = date("Y", strtotime($sql->today));

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;
        $totalgprcrypt = 0;
        $totalgprentomb = 0; //-- 09192018
        $totaldisc_crypt = 0;
        $totaldisc_entomb = 0; //-- 09192018
        $totalevat_crypt = 0;
        $totalevat_entomb = 0; //-- 09192018
        $totalevat_plan = 0; //-- 09192018

        $rem = trim($_SESSION["wc_empid"]) . " [" . date("mdYHi") . "]";

        $crj_data = CRJHead::where('brcode', $brcode)
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct()
                    ->orderBy('fin_tbl_crjhead_1.uid');
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (count($crj_data) <= 0) return;

        // Account codes
        $coa = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')  // LEFT JOIN by default
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('acctcode', '!=', '100 200-01')
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($coa as $row) {
            $acctcode = $row["acctcode"];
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
        // $newcoa[] = array("acctcode"=>"100 200-05", "acctname"=>"CONTRACTS RECEIVABLE ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        // $newcoa[] = array("acctcode"=>"400 200-04", "acctname"=>"INTEREST INCOME - ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        $detailpri = 0;
        $detailint = 0;
        $detaildr = 0;
        $detailcr = 0;

        // Loop through CRJ Data

        foreach ($crj_data as $row) {
            $uid = $row["uid"];
            $orsource = $row["orsource"];
            $ornumber = $row["ornumber"];
            $ordate = substr($row["ordate"], 0, 10);
            $contnumber = trim($row["contractnumber"]);
            $payee = ucwords(strtolower($row["payee"]));
            $amount = number_format(round(floatval($row["amount"]), 2), 2);
            $orstatus = trim($row["orstatus"]);

            $coltype = array();
            $principal = array();
            $interest = array();
            $intvat = array();
            $acctcode = array();
            $debit = array();
            $credit = array();
            $sunvat = array();

            $data[] = [
                'coltype' => array(),
                'principal' => array(),
                'interest' => array(),
                'intvat' => array(),
                'acctcode' => array(),
                'debit' => array(),
                'credit' => array(),
                'sunvat' => array(),
            ];

            // Check if contract is epi
            $epi = SJHead::where('brcode', $brcode)
                ->where('contno', $contnumber)
                ->where('epi', 1)
                ->first();

            $lot_type = (count($epi) > 0) ? "epi" : "";

            // Check if lot or anything else 09192018
            if ($lot_type != "epi") {

                $lot_type = CRJLotDetail::select('areaid')
                    ->where('headuid', $uid)
                    ->first();

                if (count($lot_type) > 0) {
                    $my_areaid = trim($lot_type->areaid);

                    foreach ($ltype as $reco) {
                        $comp_areaid = trim($reco["areaid"]);
                        $comp_type = strtolower(trim($reco["lottype"]));

                        if ($comp_areaid == $my_areaid) {
                            $lot_type = $comp_type;
                            break;
                        }
                    }
                }
            }

            $rs1 = CRJHead::where('brcode', $brcode)
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('uid', $uid)
                ->get();

            if (count($rs1) > 0) {

                $rs2 = CRJLot::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->where('paytype', '<>', 'reserve')
                    ->first();

                if (count($rs2) > 0) {
                    foreach ($rs2 as $row2) {
                        array_push($coltype, $row2["paytype"]);
                        if (floatval($row2["principal"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row2["principal"]), 2);
                        if (floatval($row2["interest"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row2["interest"]), 2);
                        if (floatval($row2["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row2["vat"]), 2);

                        $detailpri += round(floatval($row2["principal"]), 2);
                        $detailint += round(floatval($row2["interest"]), 2);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $rs3 = CRJSundries::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->first();

                if (count($rs3) > 0) {
                    foreach ($rs3 as $row3) {
                        $dis_acde = trim($row3["acctcode"]);
                        $dis_debit = round(floatval($row3["debit"]), 2);
                        $dis_credit = round(floatval($row3["credit"]), 2);
                        $granddr += $dis_debit;
                        $grandcr += $dis_credit;
                        $detaildr += $dis_debit;
                        $detailcr += $dis_credit;

                        array_push($acctcode, $row3["acctcode"]);

                        if (floatval($row3["debit"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row3["debit"]), 2);
                        if (floatval($row3["credit"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row3["credit"]), 2);
                        if (floatval($row3["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row3["vat"]), 2);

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

            $crjdata[] = array("brcode" => $brcode, "orsrc" => $orsource, "ordate" => $ordate, "ornum" => $ornumber, "contnum" => $contnumber, "payee" => $payee, "amount" => $amount, "paytype" => $coltype, "principal" => $principal, "interest" => $interest, "acctcode" => $acctcode, "debit" => $debit, "credit" => $credit, "uid" => $uid, "orstatus" => $orstatus, "intvat" => $intvat, "sunvat" => $sunvat, "ltype" => $lot_type); //09192018
        }

        // Branch
        $br = LBBranch::select('brloc', 'braddress')->where('brcode', $brcode)->first();

        $brname = str_replace("Ñ", "N", $br->brloc);
        $braddr = str_replace("Ñ", "N", $br->braddress);

        // OR SOURCES
        $orsrcs = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->distinct()
            ->first();

        foreach ($orsrcs as $rsrow) {
            $dis_source = trim($rsrow["orsource"]);
            $dis_srcname = "";

            $srcname = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->first();

            if (count($srcname) > 0) $dis_srcname = is_null($srcname->fields["sourcename"]) ? ""
                : strtoupper(trim($srcname->fields["sourcename"]));

            // Details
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

            $grandcr += $totalprincipal + $totalinterest;

            if ($mybr != "xxx") {

                $crj_lot_detail = fin_tbl_crjlot_detail::select(
                    'fin_tbl_crjlot_detail.orsource',
                    'fin_tbl_crjlot_detail.areaid',
                    'fin_tbl_crjlot_detail.areaname',
                    'fin_tbl_crjlot_detail.contractyear'
                )
                    ->distinct()
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($query) use ($brcode) {
                        $query->select('fin_tbl_crjlot_detail.headuid')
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
                    ->where('fin_tbl_crjlot_detail.areaid', '<>', '0029')
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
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

                foreach ($crj_lot_detail as $row) {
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
                        $dis_ltype = "lot";

                        //-- 09192018
                        foreach ($ltype as $reco) {
                            $comp_areaid = trim($reco["areaid"]);
                            $comp_type = strtolower(trim($reco["lottype"]));
                            if ($comp_areaid == $areaid) {
                                $dis_ltype = $comp_type;
                                break;
                            }
                        }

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

                                array_push($crj_lot_data, $data);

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

                            $area = $areaid . '-' . $areaname;
                        }

                        // GPR and DevCost
                        $finance_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $contyear)
                            ->first();

                        if (count($finance_gpr) > 0) {
                            $gpr = round(floatval($finance_gpr->gpr), 4);
                            $devcost = round(floatval($finance_gpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;

                                $finance_gpr2 = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                                    ->where('brcode', $brcode)
                                    ->where('areaid', $areaid)
                                    ->where('nyear', $myprevyear)
                                    ->get();

                                if (count($finance_gpr2) < 0) {
                                    $gpr = round(floatval($finance_gpr2->gpr), 4);
                                    $devcost = round(floatval($finance_gpr2->devcost), 2);
                                }
                            }
                        }

                        // Cash
                        $crj_lot_total = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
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

                        $cash = is_null($crj_lot_total->total) ? 0 :
                            round(floatval($crj_lot_total->total), 2);

                        $crj_lot = CRJLotDetail::where('brcode', $brcode)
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

                        foreach ($crj_lot as $rslote) {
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
                                } else {
                                    $cashlot += $pernolots;
                                }
                            } else {
                                $cashlot++;
                            }
                        }

                        $crj_lot_cash = CRJLotDetail::select(
                            DB::raw('SUM(addlot) AS total1'),
                            DB::raw('SUM(dedlot) AS total2'),
                            DB::raw('SUM(newpcf) AS total3')
                        )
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

                        $cashlot1 = is_null($crj_lot_cash->total1) ? 0 : intval($crj_lot_cash->total1);
                        $cashlot2 = is_null($crj_lot_cash->total2) ? 0 : intval($crj_lot_cash->total2);
                        $cashlot3 = is_null($crj_lot_cash->total3) ? 0 : intval($crj_lot_cash->total3);

                        // Gather PCF amount from SJ
                        /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                        $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$date1' AND '$date2')";
                        $rssj = $dbcon->execute($sql);
                        $cash_pcf = is_null($rssj->fields["tpcf"])?0:round(floatval($rssj->fields["tpcf"]),2);
                        $rssj = null;
                         **/

                        $cash_pcf = round($cash * 0.1, 2);
                        /**uncomment, 03-23-2022**/
                        if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                        /**uncomment, 03-23-2022**/
                        $cash_vat = $cash - round($cash / 1.12, 2);
                        $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                        $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                        $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                        // Discount
                        $discyear1 = 0;
                        $discyear2 = 0;
                        $disc = 0;

                        $crj_sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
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

                        if (count($crj_sundries) > 0) {

                            foreach ($crj_sundries as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $contract = CRJLotDetail::select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->first();

                                if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear[""]) == $contyear) {
                                    $disc += $discyear1 - $discyear2;
                                }
                            }
                        }

                        //-- FP
                        $fp_total = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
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

                        $fp = is_null($fp_total->total) ? 0 :
                            round(floatval($fp_total->total), 2);

                        //-- DP
                        $dp_total = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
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

                        $dp = is_null($dp_total->total) ? 0 :
                            round(floatval($dp_total->total), 2);

                        //-- Installment
                        $installment_total = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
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

                        $inst = is_null($installment_total->total) ? 0 :
                            round(floatval($installment_total->total), 2);

                        $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                        $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                        $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                        $col1 = $cash == 0 ? "-" : number_format($cash, 2);
                        $col2 = ($cash_pcf + $cash_vat) <= 0 ? "-" : number_format($cash_pcf + $cash_vat, 2);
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

                        if ($dis_ltype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit; // 09192018
                        if ($dis_ltype == "crypt") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                        if ($dis_ltype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                        //-- Output Tax
                        if ($dis_ltype == "lot") $totaloutput += $cash_vat + $inst_vat; // 09192018
                        if ($dis_ltype == "crypt") $totalevat_crypt += $cash_vat + $inst_vat; // 09192018
                        if ($dis_ltype == "entombment") $totaloutput += $cash_vat + $inst_vat; // 09192018

                        if ($contyear >= 1976) {

                            if (count($jv1arrdetails) == 0) {
                                $jv1arrdetails[] = array(
                                    "contyear" => $contyear,
                                    "onlot" => $cash_grossprofit + $inst_grossprofit,
                                    "onplan" => 0
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1arrdetails as &$chk) {
                                    if (trim($chk["contyear"]) == $contyear) {
                                        $jv1gpr = $chk["onlot"] + ($cash_grossprofit + $inst_grossprofit);
                                        $chk["onlot"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1arrdetails[] = array(
                                        "contyear" => $contyear,
                                        "onlot" => $cash_grossprofit + $inst_grossprofit,
                                        "onplan" => 0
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

                            array_push($gpc_data, $data);
                        }

                        $header++;
                    }
                }
            }


            // Gross profit computation - PLAN
            $planbody1 = array();
            $planfooter1 = "";
            $disyr = date("Y");

            $ggcol11 = 0;
            $ggcol21 = 0;
            $ggcol31 = 0;
            $ggcol41 = 0;
            $ggcol51 = 0;
            $ggcol61 = 0;
            $ggcol71 = 0;
            $ggcol81 = 0;
            $ggcol91 = 0;
            $ggcol101 = 0;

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

                $fin_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                    ->where('brcode', $brcode)
                    ->where('areaname', 'TRIVANTAGE')
                    ->where('nyear', $yr)
                    ->get();

                if (count($fin_gpr) > 0) {
                    $gpr_triv = round(floatval($fin_gpr->gpr), 4);
                    $devcost_triv = round(floatval($fin_gpr->devcost), 2);
                }

                if ($repyear >= 2017) {
                    if ($contyear == $repyear) {
                        $myprevyear = $yr - 1;

                        $gpr2 = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE')
                            ->where('nyear', $myprevyear)
                            ->get();;

                        if (count($gpr2) > 0) {
                            $gpr_triv = round(floatval($gpr2->gpr), 4);
                            $devcost_triv = round(floatval($gpr2->devcost), 2);
                        }

                        // Cash
                        $crj_sundries_cash = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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

                        foreach ($crj_sundries_cash as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }

                        //-- DP
                        $dp_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($dp_total as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }

                        //-- FP
                        $fp_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($fp_total as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }

                        //-- MI
                        $mi_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($mi_total as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            // $total_vat_plan += $cash_vat;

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

                            // Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;

                            //-- Output Tax
                            // $totaloutput += $cash_vat + $inst_vat;
                            $totalevat_plan += $cash_vat + $inst_vat; //09192018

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
                            // $total_vat_plan += $inst_vat;

                            if ($yr >= 1976) {
                                if (count($jv1arrdetails) == 0) {
                                    $jv1arrdetails[] = array(
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => $inst_profit
                                    );
                                } else {
                                    $foundjv1 = "no";
                                    foreach ($jv1arrdetails as &$chk) {
                                        if (trim($chk["contyear"]) == $yr) {
                                            $jv1gpr = $chk["onplan"] + $inst_profit;
                                            $chk["onplan"] = $jv1gpr;
                                            $foundjv1 = "yes";
                                        }
                                    }
                                    if ($foundjv1 == "no") {
                                        $jv1arrdetails[] = array(
                                            "contyear" => $yr,
                                            "onlot" => 0,
                                            "onplan" => $inst_profit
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

                                array_push($planbody1, $data);
                            }

                            $plan_sub_total = [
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

                            array_push($planbody2, $plan_sub_total);

                            $plan_grand_total = [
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

                            array_push($planbody2, $plan_grand_total);
                        }
                    }
                }
            }

            // Plus
        }
    }
}
