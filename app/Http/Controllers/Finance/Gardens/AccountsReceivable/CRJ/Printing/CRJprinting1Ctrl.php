<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJprinting1Ctrl extends Controller
{
    public function crjprint1_pdf($company_code, $brcode, $date_from, $date_to)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $mybr = trim($company_code);
        $brcode = trim($brcode);
        $brname = "";
        $braddr = "";
        $otherbrname = "";
        $date1 = $date_from;
        $date2 = $date_to;
        $crjdata = [];
        $newcoa = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));
        $repyear = date("Y", strtotime($date2));
        $curyear = date("Y");

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $rs = CRJHead::where('brcode', $brcode)
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead.uid')
                    ->from('fin_tbl_crjhead')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->where('fin_tbl_crjhead.brcode', '=', $brcode);
                    })
                    ->orWhere(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_crjhead.brcode', '=', $brcode)
                            ->where('fin_tbl_areagpr.expansion', '=', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (!$rs) {
            return response()->json(['message' => 'No records found'], 400);
        }

        // Account Codes
        $rscoa = CRJSundries::leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->orderBy('acctcode')
            ->distinct()
            ->pluck('acctcode');

        foreach ($rscoa as $acctcode) {
            $acctname = "";
            $rsan = LBCoa::where('acctcode', $acctcode)->first();

            $acctname = is_null($rsan->acctname) ? "" : trim(str_replace("Ñ", "N", $rsan->acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0];
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // start here
        $rsiba = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)
            ->where('areaname', '<>', '')
            ->where('areaid', '<>', '')
            ->where('brcode', $brcode)
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if ($rsiba->isEmpty()) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode = $rsiba[0]->bookcode;

        //-- Branch
        $branch = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();
        $brname = str_replace("Ñ", "N", $branch->brloc);
        $braddr = str_replace("Ñ", "N", $branch->braddress);

        //-- Other branch
        $otherBranch = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $bookcode)
            ->first();
        $otherbrname = str_replace("Ñ", "N", strtoupper($otherBranch->brloc));
        $otherbraddr = str_replace("Ñ", "N", strtoupper($otherBranch->braddress));
        $othrbrname = str_replace("Ñ", "N", $otherBranch->brloc);

        $db = "IARS_" . $brcode;

        foreach ($rsiba as $rec) {
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = [];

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
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $crjHead = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->first();

                $ordate = substr($crjHead->ordate, 0, 10);
                $contnumber = trim($crjHead->contractnumber);
                $amount = number_format(round(floatval($crjHead->amount), 2), 2);

                //-- Check if contract is epi
                $rsepi = SJHead::select('epi')
                    ->where('contno', $contnumber)
                    ->where('brcode', $brcode)
                    ->where('epi', 1)
                    ->first();

                if ($rsepi) {
                    // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                    $rsepi = DB::table("$db.dbo.tLots")
                        ->where('ContractNumber', trim($contnumber))
                        ->where('BrCode', $brcode)
                        ->where('epiTag', 1)
                        ->select('epiTag')
                        ->first();
                }
                $cntype = !empty($rsepi) ? "epi" : "";

                $coltype = [];
                $principal = [];
                $interest = [];
                $intvat = [];
                $acctcode = [];
                $debit = [];
                $credit = [];
                $sunvat = [];

                $rs1 = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->get();

                if (!empty($rs1)) {
                    $rs2 = CRJLot::where('brcode', $brcode)
                        ->where('paytype', '<>', 'reserve')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (!empty($rs2)) {
                        foreach ($rs2 as $row2) {
                            array_push($coltype, $row2['paytype']);
                            if (floatval($row2['principal']) == 0) $p1 = "";
                            else $p1 = floatval($row2['principal']);
                            if (floatval($row2['interest']) == 0) $p2 = "";
                            else $p2 = floatval($row2['interest']);
                            if (floatval($row2['vat']) == 0) $p3 = "";
                            else $p3 = floatval($row2['vat']);

                            $detailpri += floatval($row2['principal']);
                            $detailint += floatval($row2['interest']);

                            array_push($principal, $p1);
                            array_push($interest, $p2);
                            array_push($intvat, $p3);
                        }
                    }

                    $rs3 = CRJSundries::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (!empty($rs3)) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            array_push($acctcode, $row3['acctcode']);

                            if (floatval($row3['debit']) == 0) $p1 = "";
                            else $p1 = floatval($row3['debit']);
                            if (floatval($row3['credit']) == 0) $p2 = "";
                            else $p2 = floatval($row3['credit']);
                            if (floatval($row3['vat']) == 0) $p3 = "";
                            else $p3 = floatval($row3['vat']);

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

                $crjdata[] = [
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
                    // "uid" => $uid, TODO: SAN GALING TO?
                    "orstatus" => $orstatus,
                    "intvat" => $intvat,
                    "sunvat" => $sunvat,
                    "cntype" => $cntype
                ];
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();
                if ($srcname) $dis_srcname = is_null($srcname->sourcename) ? "" : strtoupper(trim($srcname->sourcename));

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
                        $dis_evat = 0;
                        $dis_acde = $row["acctcode"];

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        foreach ($row["intvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["sunvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        if ($dis_evat == 0) $myevat = 0;
                        else $myevat = round($dis_evat, 2);

                        $data[] = [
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
                            'myevat' => $myevat
                        ];

                        foreach ($row['principal'] as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['interest'] as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['debit'] as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['credit'] as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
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

                        $cntype = $suma["cntype"];

                        foreach ($suma["principal"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["interest"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["intvat"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        for ($h = 0; $h < count($suma["acctcode"]); $h++) {
                            $suma_acde = trim($suma["acctcode"][$h]);
                            $suma_dr =  round(floatval(str_replace(",", "", $suma["debit"][$h])), 2);
                            $suma_cr =  round(floatval(str_replace(",", "", $suma["credit"][$h])), 2);
                            $suma_vat = round(floatval(str_replace(",", "", $suma["sunvat"][$h])), 2);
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
                        $acct[] = ["acctcode" => $acctcode, "acctname" => $acctname, "pdr" => $pdr, "pcr" => $pcr];
                    }
                }

                if ($mybr != "xxx") {
                    //-- Gross profit computation - LOT
                    $rs = CRJLotDetail::select(
                        'fin_tbl_crjlot_detail.orsource',
                        'fin_tbl_crjlot_detail.areaid',
                        'fin_tbl_crjlot_detail.areaname',
                        'fin_tbl_crjlot_detail.contractyear'
                    )
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                        ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                        ->orderBy('fin_tbl_crjlot_detail.contractyear')
                        ->orderBy('fin_tbl_crjlot_detail.orsource')
                        ->orderBy('fin_tbl_crjlot_detail.areaname')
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

                    $plan_body1 = [];
                    $subtotal = [];
                    $total = [];
                    $data = [];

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
                                    $subtotal[] = [
                                        "col11" => $col11,
                                        "col21" => $col21,
                                        "col31" => $col31,
                                        "col41" => $col41,
                                        "col51" => $col51,
                                        "col61" => $col61,
                                        "col71" => $col71,
                                        "col81" => $col81,
                                        "col91" => $col91,
                                        "col101" => $col101,
                                        "colx1" => $colx1
                                    ];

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
                                $data[] = ['area' => $orsrc . " - " . $areaname];
                            }

                            //-- GPR and DevCost
                            $rsgpr = areaGPR::where('brcode', $brcode)
                                ->where('nyear', $contyear)
                                ->where('areaid', $areaid)
                                ->first();

                            if ($rsgpr) {
                                $gpr = round(floatval($rsgpr->gpr), 4);
                                $devcost = round(floatval($rsgpr->devcost), 2);
                            }

                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;

                                    $rsgpr = areaGPR::where('brcode', $brcode)
                                        ->where('nyear', $myprevyear)
                                        ->where('areaid', $areaid)
                                        ->first();

                                    if ($rsgpr) {
                                        $gpr = round(floatval($rsgpr->gpr), 4);
                                        $devcost = round(floatval($rsgpr->devcost), 2);
                                    }
                                }
                            }

                            //-- Cash
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";

                            // Laravel equivalent:
                            $rstotal = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->sum('principal');

                            $cash = is_null($rstotal) ? 0 : round(floatval($rstotal), 2);


                            $rscount = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->get();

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

                            $rstotal = CRJLotDetail::selectRaw('SUM(addlot) as total1, SUM(dedlot) as total2, SUM(newpcf) as total3')
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('brcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->first();

                            $cashlot1 = is_null($rstotal->total1) ? 0 : intval($rstotal->total1);
                            $cashlot2 = is_null($rstotal->total2) ? 0 : intval($rstotal->total2);
                            $cashlot3 = is_null($rstotal->total3) ? 0 : intval($rstotal->total3);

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
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->where('brcode', $brcode)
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

                                    if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                }
                            }

                            //-- FP
                            $fp = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'fp')
                                ->where('contractyear', $contyear)
                                ->sum('principal');

                            $fp = is_null($fp) ? 0 : round(floatval($fp), 2);

                            //-- DP
                            $dp = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'dp')
                                ->sum('principal');
                            $dp = is_null($dp) ? 0 : round(floatval($dp), 2);

                            //-- Installment
                            $inst = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('paytype', 'installment')
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->sum('principal');
                            $inst = is_null($inst) ? 0 : round(floatval($inst), 2);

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
                                $plan_body1[] = [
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
                                    'col10' => $col10
                                ];
                            }
                            $header++;
                        }
                    }

                    $subtotal[] = [
                        "col11" => $col11,
                        "col21" => $col21,
                        "col31" => $col31,
                        "col41" => $col41,
                        "col51" => $col51,
                        "col61" => $col61,
                        "col71" => $col71,
                        "col81" => $col81,
                        "col91" => $col91,
                        "col101" => $col101,
                        "colx1" => $colx1
                    ];

                    $total[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101,
                        "gcolx1" => $gcolx1
                    ];


                    //-- Gross profit computation - PLAN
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

                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE')
                            ->where('nyear', $yr)
                            ->first();

                        if ($rsgpr) {
                            $gpr_triv = round(floatval($rsgpr->gpr), 4);
                            $devcost_triv = round(floatval($rsgpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;

                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE')
                                    ->where('nyear', $myprevyear)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr_triv = round(floatval($rsgpr->gpr), 4);
                                    $devcost_triv = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        //-- Cash
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }

                        //-- DP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }

                        //-- FP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }

                        //-- MI
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;

                        foreach ($rstotal as $my1) {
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
                                $plan_body1[] = [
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
                                    'col10' => $col10
                                ];
                            }
                        }
                    }

                    $plan_total1[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101
                    ];

                    //-- Plus
                    $disyr = date("Y");
                    $plan_body2 = [];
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
                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE PLUS')
                            ->where('nyear', $yr)
                            ->first();
                        if ($rsgpr) {
                            $gpr_plus = round(floatval($rsgpr->gpr), 4);
                            $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;

                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE PLUS')
                                    ->where('nyear', $myprevyear)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr_plus = round(floatval($rsgpr->gpr), 4);
                                    $devcost_plus = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        //-- Cash
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }

                        //-- DP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }

                        //-- FP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }

                        //-- MI
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;

                        foreach ($rstotal as $my1) {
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
                                $plan_body2[] = [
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
                                    'col10' => $col10
                                ];
                            }
                        }
                    }

                    $plan_body_total2[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101
                    ];


                    if (count($plan_body1) > 0 || $plan_body2 != "") {
                        $plan_body_total2[] = [
                            "gcol11" => $gcol11,
                            "gcol21" => $gcol21,
                            "gcol31" => $gcol31,
                            "gcol41" => $gcol41,
                            "gcol51" => $gcol51,
                            "gcol61" => $gcol61,
                            "gcol71" => $gcol71,
                            "gcol81" => $gcol81,
                            "gcol91" => $gcol91,
                            "gcol101" => $gcol101
                        ];
                    }
                }

                //-- DISCOUNTS
                $rs = CRJLotDetail::select(
                    'fin_tbl_crjlot_detail.orsource',
                    'fin_tbl_crjlot_detail.areaid',
                    'fin_tbl_crjlot_detail.areaname',
                    'fin_tbl_crjlot_detail.contractyear'
                )
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->whereRaw("bookcode <> ?", [$brcode]);
                    })
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->distinct()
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
                                $dicount_subtotal[] = [
                                    "col11" => $col11,
                                    "col21" => $col21,
                                    "col31" => $col31,
                                    "col41" => $col41,
                                    "col51" => $col51
                                ];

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
                            $data[] = ['area' => $areaid . " - " . $areaname];
                        }

                        /*
                        502 210 - rebates
                        503 370 - interment
                        503 380 - senior
                        600 480 - employee
                        */

                        //-- GPR and DevCost
                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('nyear', $contyear)
                            ->where('areaid', $areaid)
                            ->first();

                        if ($rsgpr) {
                            $gpr = round(floatval($rsgpr->gpr), 4);
                            $devcost = round(floatval($rsgpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('nyear', $myprevyear)
                                    ->where('areaid', $areaid)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr = round(floatval($rsgpr->gpr), 4);
                                    $devcost = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;

                        $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->where('acctcode', '502 210')
                            ->where('orsource', $orsrc)
                            ->where('brcode', $brcode)
                            ->get();

                        if ($rsornya) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->first();

                                if ($rstotalnya && trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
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

                            $dicount[] = [
                                'contyear' => $contyear,
                                'col1' => $col1,
                                'col2' => $col2,
                                'col3' => $col3,
                                'col4' => $col4,
                                'col5' => $col5,
                                'col6' => $col6
                            ];


                            $header++;
                        }
                    }
                }

                if ($printba != "no") {
                    $dicount_subtotal[] = [
                        "col11" => $col11,
                        "col21" => $col21,
                        "col31" => $col31,
                        "col41" => $col41,
                        "col51" => $col51
                    ];

                    $dicount_gtotal[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51
                    ];
                }
            }
        }

        // return [
        //     'data' => $data,
        //     'plan' => $plan_body1,
        //     'plan_total' => $plan_total1,
        //     'plan2' => $plan_body2,
        //     'plan2_total' => $plan_body_total2,
        //     'dicount' => $dicount,
        //     'dicount_subtotal' => $dicount_subtotal,
        //     'dicount_gtotal' => $dicount_gtotal,
        //     'total_vat_plan' => $total_vat_plan,
        //     'total_vat_disc' => $total_vat_disc,
        //     'totaloutput' => $totaloutput,
        //     'totaldiscount' => $totaldiscount,
        //     'totalgprplan' => $totalgprplan
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-lot',
            ['header' => $header, 'data' => $data]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('crj_' . $date_to . ".pdf");
    }
}
