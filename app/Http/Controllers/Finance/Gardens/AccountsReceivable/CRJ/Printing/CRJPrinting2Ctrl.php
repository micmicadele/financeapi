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

class CRJPrinting2Ctrl extends Controller
{
    public function CRJPrinting2($brcode, $start_period, $end_period)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $wc_empid = "";
        $wc_brcode = "";

        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $crjdata =
            $newcoa = array();
        $granddr = 0;
        $grandcr = 0;

        $jvno = date("Y-m", strtotime($start_period));

        $repyear = date("Y", strtotime($end_period));
        $curyear = date("Y");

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
        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (count($coa) <= 0) {
            return response()->json(['message' => 'Account Codes is not found.'], 400);
        }

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = $row['acctname'];

            $acctname = is_null($acctname) ? "" :
                trim(str_replace("Ñ", "N", $acctname));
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
            return response()->json(['message' => 'Area Gross Profit is not found.'], 400);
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
                $orsource = $details["orsource"];
                $ornumber = $details["ornumber"];
                $payee = str_replace("`", "'", ucwords(strtolower($details["payee"])));
                $headuid = $details["uid"];
                $orstatus = $details["orstatus"];

                $or_details = CRJHead::where('brcode', '=', $brcode)
                    ->where('orsource', '=', $orsource)
                    ->where('ornumber', '=', $ornumber)
                    ->where('uid', '=', $headuid)
                    ->where('areaid', '=', $areaid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $ordate = !empty($or_details->ordate) ? date('Y-m-d', strtotime($or_details->ordate)) : "";
                $contnumber = trim($or_details?->contractnumber);
                $amount =  number_format(floatval(!empty($or_details->amount) ? $or_details->amount : 0), 2);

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

            if (!empty($source_name)) {
                $dis_srcname = is_null($source_name->sourcename) ? "" :
                    strtoupper(trim($source_name->sourcename));
            }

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
            $accounts = array();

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
            $totaldr1 = $totalcr1 = $totaldr2 = $totalcr2 = $totaldr3 = $totalcr3 = $totaldr4 = $totalcr4 = 0;
            $contyear = date("Y");

            if ($mybr != "xxx") {
                // GROSS PROFIT COMPUTATION - LOT
                $this->grossProfitComputationLot($brcode, $areaid, $start_period, $end_period, $dis_source, $repyear);
                // GROSS PROFIT COMPUTATION - PLAN
                $this->grossProfitComputationPlan($brcode, $repyear, $contyear, $start_period, $end_period, $areaid, $dis_source);
                // GROSS PROFIT COMPUTATION - PLUS
                $this->groosProfitComputationPlus($brcode, $areaid, $repyear, $contyear, $dis_source, $start_period, $end_period);
            }
        }

        $header = [
            'draft' => '',
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => 'CASH RECEIPT JOURNAL',
            'branch_details' => $branch_details['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
        ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lots.crj-lot',
            ['header' => $header, 'body' => [], 'jv_info' => []]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function grossProfitComputationLot($brcode, $areaid, $start_period, $end_period, $dis_source, $repyear)
    {
        $totalgprlot = 0;
        $totaloutput = 0;

        $gpc_lot = CRJLotDetail::select(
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

        $lot = array();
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

                        array_push($lot, $data);
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area_details = $orsrc . '-' . $areaname;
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
                $lot_details = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
                    ->first();

                $cash = is_null($lot_details->total) ? 0 : round(floatval($lot_details->total), 2);

                $rscount = CRJLotDetail::where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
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

                $lot_sum = CRJLotDetail::selectRaw('SUM(addlot) as total1, SUM(dedlot) as total2, SUM(newpcf) as total3')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
                    ->first();

                $cashlot1 = is_null($lot_sum->total1) ? 0 : intval($lot_sum->total1);
                $cashlot2 = is_null($lot_sum->total2) ? 0 : intval($lot_sum->total2);
                $cashlot3 = is_null($lot_sum->total3) ? 0 : intval($lot_sum->total3);

                $cash_pcf = round($cash * 0.1, 2);
                if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                $cash_vat = $cash - round($cash / 1.12, 2);
                $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                $cash_grossprofit = $cash_netofpcfvat - $cash_dev;


                // DISCOUNT
                $discyear1 = 0;
                $discyear2 = 0;
                $disc = 0;

                $sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->where('brcode', $brcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
                    ->get();

                if (count($sundries) > 0) {
                    foreach ($sundries as $rownya) {
                        $disgrp_orsrc = $rownya["orsource"];
                        $disgrp_ornum = $rownya["ornumber"];
                        $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                        $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                        $orsoruce_detail = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (trim($orsoruce_detail->areaid) == trim($areaid) && intval($orsoruce_detail->contractyear) == $contyear) {
                            $disc += $discyear1 - $discyear2;
                        }
                    }
                }

                // FINANCIAL POSITION
                $financial_position = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'fp')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
                    ->first();
                $fp = is_null($financial_position->fieltotalds) ? 0 : round(floatval($financial_position->total), 2);

                // DOWNPAYMENT
                $downpayment = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'dp')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
                    ->first();
                $dp = is_null($downpayment->total) ? 0 : round(floatval($downpayment->total), 2);

                // INSTALLMENT
                $installment = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'installment')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period, $areaid) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period])
                            ->where('areaid', $areaid);
                    })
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

                    array_push($lot, $data);
                }
                $header++;
            }
        }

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

        array_push($lot, $data);
    }

    public function grossProfitComputationPlan($brcode, $repyear, $contyear, $start_period, $end_period, $areaid, $dis_source)
    {
        $lot = array();
        $total_vat_plan = 0;
        $totaloutput = $totalgprplan = 0;
        $disyr = date("Y");

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_triv = 0.5;
            $devcost_triv = 3000;

            $gpr_details = areaGPR::select('gpr', 'devcost')
                ->where('brcode', $brcode)
                ->where('areaname', 'TRIVANTAGE')
                ->where('nyear', $yr)
                ->get();

            if (!empty($gpr_details)) {
                $gpr_triv = empty($gpr_details->gpr) ? 0 : round(floatval($gpr_details->gpr), 4);
                $devcost_triv = empty($gpr_details->devcost) ? 0 : round(floatval($gpr_details->devcost), 2);
            }

            if ($repyear >= 2017) {
                if ($contyear == $repyear) {
                    $myprevyear = $yr - 1;

                    $gpr_details2 = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE')
                        ->where('nyear', $myprevyear)
                        ->get();

                    if (!empty($gpr_details2)) {
                        $gpr_triv = round(floatval($gpr_details2->gpr), 4);
                        $devcost_triv = round(floatval($gpr_details2->devcost), 2);
                    }
                }
            }

            $details = [
                'yr' => $yr,
                'areaid' => $areaid,
                'brcode' => $brcode,
                'dis_source' => $dis_source,
                'start_period' => $start_period,
                'end_period' => $end_period,
            ];

            // CASH
            $cash = $this->getSundries('cash', null, $details);
            $totaldr1 = $cash['totaldr'];
            $totalcr1 = $cash['totalcr'];

            // DOWNPAYMENT
            $downpayment = $this->getSundries('dp', null, $details);
            $totaldr2 = $downpayment['totaldr'];
            $totalcr2 = $downpayment['totalcr'];

            // FINANCIAL POSITION
            $financial_position = $this->getSundries('fp', null, $details);
            $totaldr3 = $financial_position['totaldr'];
            $totalcr3 = $financial_position['totalcr'];

            // MI
            $installment = $this->getSundries('installment', null, $details);
            $totaldr4 = $installment['totaldr'];
            $totalcr4 = $installment['totalcr'];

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

                // REALIZATION
                if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                else  $totalgprplan += $inst_profit;
                // OUTPUT TAX
                $totaloutput += $cash_vat + $inst_vat;

                if ($yr >= 1976) {
                    $data = [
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

                    array_push($lot, $data);
                }
            }

            $data = [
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

            array_push($lot, $data);
        }
    }

    public function groosProfitComputationPlus($brcode, $areaid, $repyear, $contyear, $dis_source, $start_period, $end_period)
    {

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $total_vat_plan = $totaloutput = $totalgprplan = 0;
        $disyr = date("Y");
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_plus = 0.5;
            $devcost_plus = 3000;

            $gpr_details = areaGPR::select('gpr', 'devcost')
                ->where('brcode', $brcode)
                ->where('areaname', 'TRIVANTAGE PLUS')
                ->where('nyear', $yr)
                ->first();

            if ($gpr_details) {
                $gpr_plus = round(floatval($gpr_details->gpr), 4);
                $devcost_plus = round(floatval($gpr_details->devcost), 2);
            }

            if ($repyear >= 2017) {
                if ($contyear == $repyear) {
                    $myprevyear = $yr - 1;

                    $gpr_details2 = areaGPR::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        ->where('nyear', $myprevyear)
                        ->first();

                    if ($gpr_details2) {
                        $gpr_plus = round(floatval($gpr_details2->gpr), 4);
                        $devcost_plus = round(floatval($gpr_details2->devcost), 2);
                    }
                }
            }

            $details = [
                'yr' => $yr,
                'areaid' => $areaid,
                'brcode' => $brcode,
                'dis_source' => $dis_source,
                'start_period' => $start_period,
                'end_period' => $end_period
            ];

            // CASH
            $cash = $this->getSundries('cash', 1, $details);
            $totaldr1 = $cash['totaldr'];
            $totalcr1 = $cash['totalcr'];

            // DOWNPAYMENT
            $downpayment = $this->getSundries('dp', 1, $details);
            $totaldr2 = $downpayment['totaldr'];
            $totalcr2 = $downpayment['totalcr'];

            // FINANCIAL POSITION
            $financial_position = $this->getSundries('fp', 1, $details);
            $totaldr3 = $financial_position['totaldr'];
            $totalcr3 = $financial_position['totalcr'];

            // INSTALLMENT
            $installment = $this->getSundries('installment', 1, $details);
            $totaldr4 = $installment['totaldr'];
            $totalcr4 = $installment['totalcr'];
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


    public function getSundries($paytype, $type, $details)
    {
        $totaldr = $totalcr = 0;

        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjlot_detail.areaid', $details['areaid'])
            ->where('fin_tbl_crjsundries.orsource', $details['dis_source'])
            ->where('fin_tbl_crjsundries.contractyear', $details['yr'])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02');

        if ($type) {
            $crj_sundries->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                ->whereNotNull('fin_tbl_crjsundries.remarks')
                ->where('fin_tbl_crjsundries.remarks', '<>', '');
        } else {
            $crj_sundries->where('fin_tbl_crjsundries.remarks',  'trivantage');
        }

        $crj_sundries->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->whereBetween('fin_tbl_crjhead.ordate', [$details['start_period'], $details['end_period']])
            ->where('fin_tbl_crjsundries.brcode', $details['brcode'])
            ->distinct()
            ->get();

        foreach ($crj_sundries as $data) {
            $totaldr += round(floatval($data["debit"]), 2);
            $totalcr += round(floatval($data["credit"]), 2);
        }

        return ['totaldr' => $totaldr, 'totalcr' => $totalcr];
    }
}
