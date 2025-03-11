<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrintingExpandCtrl extends Controller
{
    public function CRJPrintingExpand($brcode, $date1, $date2)
    {
        $myid = trim($_SESSION["wc_empid"]);
        $mybr = trim($_SESSION['wc_brcode']);
        $brcode = trim($_GET["brcode"]);
        $brname = "";
        $braddr = "";
        $otherbrname = "";
        $date1 = $_GET["date1"];
        $date2 = $_GET["date2"];
        $crjdata = [];
        $newcoa = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));

        $repyear = date("Y", strtotime($date2));

        $curyear = date("Y");

        $totalgprlot = 0;
        $totalgprcrypt = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;
        $totalgprcrypt = 0;
        $totalgprentomb = 0;
        $totaldisc_crypt = 0;
        $totaldisc_entomb = 0;
        $totalevat_crypt = 0;
        $totalevat_entomb = 0;
        $totalevat_plan = 0;

        // Start here
        $area_gpr = areaGPR::where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->select('brcode', 'areaid', 'areaname')
            ->get();

        if (count($area_gpr) <= 0) {
            return;
        }

        $ctrbr = 0;
        $otherbrcode = "";

        foreach ($area_gpr as $gpr) {
            if ($ctrbr == 0) $otherbrcode = "'" . trim($gpr["brcode"]) . "'";
            else $otherbrcode .= ", '" . trim($gpr["brcode"]) . "'";
            $ctrbr++;
        }

        // crjdata

        $crj_data = CRJHead::whereIn('brcode', $otherbrcode)
            ->whereNotIn('uid', function ($query) use ($otherbrcode, $brcode) {
                $query->select('headuid')
                    ->distinct()
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->whereIn('fin_tbl_crjlot_detail.brcode', $otherbrcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        //  Account codes
        $coa = CRJSundries::distinct()
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereIn('fin_tbl_crjsundries.brcode', $otherbrcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('acctcode')
            ->select('fin_tbl_crjsundries.acctcode')
            ->get();

        foreach ($coa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = "";

            $sql = LBCoa::selecT('acctname')
                ->where('acctcode', $acctcode)
                ->first();
            $acctname = is_null($sql->acctname) ? "" :
                trim(str_replace("Ñ", "N", $sql->acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            array_push($newcoa, [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "debit" => 0,
                "credit" => 0
            ]);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // Branch

        $branch = LBBranch::where('brcode', $brcode)
            ->select('brloc', 'braddress')
            ->first();
        $brname = str_replace("Ñ", "N", $branch->brloc);
        $braddr = str_replace("Ñ", "N", $branch->braddress);

        foreach ($area_gpr as $rec) {
            $otherbrcode = trim($rec["brcode"]);
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = array();

            // Other branch
            $lbbranch = LBBranch::where('brcode', $otherbrcode)
                ->select('brloc', 'braddress')
                ->first();

            $otherbrname = str_replace("Ñ", "N", strtoupper($lbbranch->brloc));
            $otherbraddr = str_replace("Ñ", "N", strtoupper($lbbranch->braddress));
            $othrbrname = str_replace("Ñ", "N", $lbbranch->brloc);

            $or_source = CRJHead::whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $otherbrcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            // Loop through CRJ Data
            foreach ($or_source as $row) {
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                //$payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $or_detail = CRJHead::where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $ordate = substr($or_detail->ordate, 0, 10);
                $contnumber = trim($or_detail->contractnumber);
                $amount = number_format(round(floatval($or_detail->amount), 2), 2);

                // Check if contract is epi
                $contract_epi = SJHead::select('epi')
                    ->where('brcode', $otherbrcode)
                    ->where('contno', $contnumber)
                    ->where('epi', 1)
                    ->first();

                $lottype = (count($contract_epi) > 0) ? "epi" : "lot";

                if ($lottype != "epi") {
                    $db1 = "IARS";

                    if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                    $ltype = DB::table($db1 . '.dbo.tLots')
                        ->whereIn('LotType', ['entombment', 'crypt'])
                        ->where('AreaId', $areaid)
                        ->select('AreaId', 'LotType')
                        ->distinct()
                        ->get();

                    $lottype = (count($ltype) > 0) ? trim($ltype->LotType) : $lottype;
                }

                $coltype = "";
                $principal = "";
                $interest = "";
                $intvat = "";
                $acctcode = "";
                $debit = "";
                $credit = "";
                $sunvat = "";

                $crj = CRJHead::where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                if ($crj) {

                    $crj_lot = CRJLot::where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('paytype', '<>', 'reserve')
                        ->get();

                    if (count($crj_lot) > 0) {
                        foreach ($crj_lot as $row2) {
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


                    //
                    $crj_sundries = CRJSundries::where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if ($crj_sundries) {
                        foreach ($crj_sundries as $row3) {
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

                $uid = null;

                array_push($crjdata, [
                    "brcode" => $otherbrcode,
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
                    "uid" => $uid, // TODO: WHAT?? WHERE??
                    "orstatus" => $orstatus,
                    "intvat" => $intvat,
                    "sunvat" => $sunvat,
                    "lottype" => $lottype
                ]);
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                $srcname = ORSource::where('sourcecode', $dis_source)
                    ->first();

                if (count($srcname) > 0) $dis_srcname = is_null($srcname->sourcename) ? "" :
                    strtoupper(trim($srcname->sourcename));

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

                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {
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

                        $data = [
                            'ordate' => $row['ordate'],
                            'ornum' => $row['ornum'],
                            'contnumprint' => $contnumprint,
                            'payee' => $row['payee'],
                            'paytype' => $row['paytype'],
                            'principal' => $row['principal'],
                            'interest' => $row['interest'],
                            'acctcode' => $row['acctcode'],
                            'debit' => $row['debit'],
                            'credit' => $row['credit'],
                            'myevat' => $myevat,
                        ];

                        array_push($a, $data);

                        $disprin = explode("<br>", $row["principal"]);
                        $disinte = explode("<br>", $row["interest"]);
                        $disdr1 = explode("<br>", $row["debit"]);
                        $discr1 = explode("<br>", $row["credit"]);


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

                // GRAND TOTAL HERE
                $grandcr += $totalprincipal + $totalinterest;


                // OTHER HERE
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

                        $lottype = $suma["lottype"];


                        foreach ($disprin as $x1) {
                            if ($lottype == "epi")  $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disintvat as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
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
                        $data = [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'pdr' => $pdr,
                            'pcr' => $pcr,
                        ];

                        array_push($b, $data);
                    }
                }

                if ($mybr != "xxx") {
                    $details = (object) [];
                    //-- Gross profit computation - LOT
                    $this->gpcLot($details);
                    //-- Gross profit computation - PLAN
                    $this->gpcPlan($details);
                }
            }
        }
    }

    public function gpcPlan($details) {}

    public function gpcLot($details)
    {
        $otherbrcode = $details->otherbrcode;
        $areaid = $details->areaid;
        $date1 = $details->date1;
        $date2 = $details->date2;
        $dis_source = $details->dis_source;
        $brcode = $details->brcode;
        $totalgprlot = $details->totalgprlot;
        $totaloutput = $details->totaloutput;
        $totalevat_crypt = $details->totalevat_crypt;
        $totalgprcrypt = $details->totalgprcrypt;
        $lottype = $details->lottype;
        $repyear = $details->repyear;

        $gpc_lot = CRJLotDetail::distinct()
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjlot_detail.brcode', $otherbrcode)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
            ->get();

        $prevorsrc = "";
        $prevareaid = "";

        $header = $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;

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

                        array_push($subtotal, $data);

                        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $source_area = $orsrc - $areaname;
                }

                // GPR AND DEVCOST
                $gpr_devcost = areaGPR::where('brcode', $otherbrcode)
                    ->where('bookcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $contyear)
                    ->select('gpr', 'devcost')
                    ->first();

                if (!empty($gpr_devcost) > 0) {
                    $gpr = round(floatval($gpr_devcost->gpr), 4);
                    $devcost = round(floatval($gpr_devcost->devcost), 2);
                }

                if ($repyear >= 2017) {
                    if ($contyear == $repyear) {
                        $myprevyear = $contyear - 1;
                        $area_gpr = areaGPR::where('brcode', $otherbrcode)
                            ->where('bookcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $myprevyear)
                            ->select('gpr', 'devcost')
                            ->get();

                        if (!empty($area_gpr)) {
                            $gpr = round(floatval($area_gpr->gpr), 4);
                            $devcost = round(floatval($area_gpr->devcost), 2);
                        }
                    }
                }

                // Cash
                $cash = CRJLotDetail::selectRaw('principal')
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->first();
                $cash = is_null($cash->total) ? 0 : round(floatval($cash->total), 2);

                $sql = CRJLotDetail::where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->get();

                $cashlot = 0;

                foreach ($sql as $lote) {
                    $dis_lotid = explode("-", $lote["lotid"]);

                    if (count($dis_lotid) > 3) {
                        $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                        $perlot50 = round(floatval($lote["lotprice"]) * 0.775, 2);
                        $perdisc = round(floatval($lote["principal"]) / $pernolots, 2);
                        $perprin = round(floatval($lote["principal"]), 2);

                        // butal
                        if ($perdisc < $perlot50) {
                            $perlot1 = round(floatval($lote["lotprice"]), 2) - 15000;
                            for ($i = 1; $i <= $pernolots; $i++) {
                                $est1 = $perlot1 * $i;
                                $est2 = round(floatval($lote["lotprice"]), 2) * $i;
                                if ($perprin >= $est1 && $perprin <= $est2) {
                                    $cashlot += $i;
                                    break;
                                }
                            }
                        } else $cashlot += $pernolots;
                    } else $cashlot++;
                }

                $sum_crj = CRJLotDetail::where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->selectRaw('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                    ->first();

                $cashlot1 = is_null($sum_crj->total1) ? 0 : intval($sum_crj->total1);
                $cashlot2 = is_null($sum_crj->total2) ? 0 : intval($sum_crj->total2);
                $cashlot3 = is_null($sum_crj->total3) ? 0 : intval($sum_crj->total3);
                $cash_pcf = round($cash * 0.1, 2);

                if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                $cash_vat = $cash - round($cash / 1.12, 2);
                $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                // Discount
                $discyear1 = 0;
                $discyear2 = 0;
                $disc = 0;

                $or_detail = CRJSundries::where('brcode', $otherbrcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->select('orsource', 'ornumber', 'debit', 'credit')
                    ->get();

                if (count($or_detail) > 0) {
                    foreach ($or_detail as $rownya) {
                        $disgrp_orsrc = $rownya["orsource"];
                        $disgrp_ornum = $rownya["ornumber"];
                        $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                        $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                        $total = CRJLotDetail::where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->select('areaid', 'contractyear')
                            ->first();

                        if (trim($total->areaid) == trim($areaid) && intval($total->contractyear) == $contyear) {
                            $disc += $discyear1 - $discyear2;
                        }
                    }
                }


                // FINANCIAL POSITION
                $financial_position = CRJLotDetail::where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'fp')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->selectRaw('SUM(principal) as total')
                    ->first();

                $fp = is_null($financial_position->total) ? 0 :
                    round(floatval($financial_position->total), 2);

                // DOWNPAYMENT
                $dowmpayment = CRJLotDetail::where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'dp')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->selectRaw('SUM(principal) as total')
                    ->first();

                $dp = is_null($dowmpayment->total) ? 0 :
                    round(floatval($dowmpayment->total), 2);

                // INSTALLMENT
                $installment = CRJLotDetail::where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'installment')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->selectRaw('SUM(principal) as total')
                    ->first();

                $inst = is_null($installment->total) ? 0 : round(floatval($installment->total), 2);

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
                if ($lottype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                if ($lottype == "crypt" || $lottype == "epi") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                if ($lottype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                //-- Output Tax
                if ($lottype == "lot") $totaloutput += $cash_vat + $inst_vat;
                if ($lottype == "crypt" || $lottype == "epi") $totalevat_crypt += $cash_vat + $inst_vat;
                if ($lottype == "entombment") $totaloutput += $cash_vat + $inst_vat;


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

                    array_push($c, $data);
                }
                $header++;
            }
        }

        // subtotal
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

        array_push($x, $data);

        $data = [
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

        array_push($z, $data);
    }
}
