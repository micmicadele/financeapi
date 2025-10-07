<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Http\Controllers\Helpers\DBConfigCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class CRJPrintingExpandCtrl extends Controller
{
    private DBConfigCtrl $db_conn;
    private CashReceiptsJournalHelpers $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
        $this->db_conn = new DBConfigCtrl();
    }


    public function CRJPrintingExpand($company_code, $brcode, $start_period, $end_period)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $crjdata = array();
        $newcoa = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($start_period));
        $repyear = date("Y", strtotime($end_period));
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

        // START HERE
        $rsiba = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->get();

        if (count($rsiba) <= 0) {
            return response()->json(['message' => 'No data found.'], 404);
        }

        $ctrbr = 0;
        $otherbrcode = array();

        foreach ($rsiba as $gpr) {
            if ($ctrbr == 0) array_push($otherbrcode, trim($gpr["brcode"]));
            else array_push($otherbrcode, trim($gpr["brcode"]));
            $ctrbr++;
        }

        // CRJ DATA
        $rs = CRJHead::select('uid')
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
            ->whereBetween('ordate', [$start_period, $end_period])
            ->whereIn('brcode', $otherbrcode)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->first();

        // MEANS NOT EXTRACTED YET..
        if (empty($rs)) {
            return "NO DATA FOUND!";
        }

        // ACCOUNT CODES
        $rscoa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->whereIn('fin_tbl_crjsundries.brcode', $otherbrcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        foreach ($rscoa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = $row["acctname"];

            $acctname = is_null($acctname) ? "" :
                trim(str_replace("Ñ", "N", $acctname));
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

        // BRANCH DETAILS
        $branch_details = $this->getBranch($brcode);

        foreach ($rsiba as $rec) {
            $otherbrcode = trim($rec["brcode"]);
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = array();

            // Other branch
            $other_branch_details = $this->getBranch($otherbrcode);

            $rs = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $otherbrcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            // LOOP THROUGH CRJ DATA
            foreach ($rs as $row) {
                $headuid = $row["uid"];
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $orstatus = $row["orstatus"];
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));

                $rsordetail = CRJHead::select('ordate', 'contractnumber', 'amount')
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $ordate = substr($rsordetail->ordate, 0, 10);
                $contnumber = trim($rsordetail->contractnumber);
                $amount = number_format(round(floatval($rsordetail->amount), 2), 2);

                // CHECK IF CONTRACT IS EPI
                $rsepi = SJHead::select('epi')
                    ->where('brcode', $otherbrcode)
                    ->where('contno', $contnumber)
                    ->where('epi', 1)
                    ->first();

                $lottype = (!empty($rsepi)) ? "epi" : "lot";

                if ($lottype != "epi") {
                    $db1 = "IARS";

                    if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                    $rsltype = DB::table("$db1.dbo.tLots")->select('LotType')
                        ->whereIn('LotType', ['entombment', 'crypt'])
                        ->where('AreaId', $areaid)
                        ->distinct()
                        ->first();

                    $lottype = (!empty($rsltype)) ? trim($rsltype->LotType) : $lottype;
                }

                $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

                $rs1 = CRJHead::select('uid')
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                if (!empty($rs1)) {

                    $rs2 = CRJLot::select('principal', 'interest', 'vat', 'paytype')
                        ->where('paytype', '<>', 'reserve')
                        ->where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (count($rs2) > 0) {
                        foreach ($rs2 as $lot_detail) {
                            array_push($coltype, $lot_detail["paytype"]);

                            if (floatval($lot_detail["principal"]) == 0) $p1 = "-";
                            else $p1 =  number_format($lot_detail["principal"], 2);
                            if (floatval($lot_detail["interest"]) == 0) $p2 = "-";
                            else $p2 =  number_format($lot_detail["interest"], 2);
                            if (floatval($lot_detail["vat"]) == 0) $p3 = "-";
                            else $p3 =  number_format($lot_detail["vat"], 2);

                            $detailpri += $lot_detail["principal"];
                            $detailint += $lot_detail["interest"];

                            array_push($principal, $p1);
                            array_push($interest, $p2);
                            array_push($intvat, $p3);
                        }
                    }

                    $rs3 = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                        ->where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if ($rs3) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = floatval($row3["debit"]);
                            $dis_credit = floatval($row3["credit"]);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            array_push($acctcode, $row3["acctcode"]);

                            if (floatval($row3["debit"]) == 0) $p1 = "-";
                            else $p1 = number_format($row3["debit"], 2);
                            if (floatval($row3["credit"]) == 0) $p2 = "-";
                            else $p2 = number_format($row3["credit"], 2);
                            if (floatval($row3["vat"]) == 0) $p3 = "-";
                            else $p3 = number_format($row3["vat"], 2);

                            array_push($debit, $p1);
                            array_push($credit, $p2);
                            array_push($sunvat, $p3);

                            for ($i = 0; $i < count($newcoa); $i++) {
                                $comp_acde = trim($newcoa[$i]["acctcode"]);
                                if ($comp_acde == $dis_acde) {
                                    $newdr = floatval(str_replace(",", "", $newcoa[$i]["debit"])) + $dis_debit;
                                    $newcr = floatval(str_replace(",", "", $newcoa[$i]["credit"])) + $dis_credit;
                                    break;
                                }
                            }
                        }
                    }
                }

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
                    // "uid" => $uid,
                    "orstatus" => $orstatus,
                    "intvat" => $intvat,
                    "sunvat" => $sunvat,
                    "lottype" => $lottype
                ]);
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            $or_source_data = array();

            // CUT HERE
            foreach ($orsrcs as $rsrow) {
                $dis_srcname = "";
                $dis_source = trim($rsrow);

                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();

                if (!empty($srcname)) $dis_srcname = is_null($srcname->sourcename) ? "" :
                    strtoupper(trim($srcname->sourcename));

                // DETAILS
                $detailpri = 0;
                $detailint = 0;
                $detaildr = 0;
                $detailcr = 0;
                $granddr = 0;
                $grandcr = 0;
                $grandevat = 0;
                $totalprincipal = 0;
                $totalinterest = 0;

                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {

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

                        if ($dis_evat == 0) $myevat = "-";
                        else $myevat = round($dis_evat, 2);

                        array_push($or_source_data, [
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
                            'myevat' => $myevat > 0 ? number_format($myevat, 2) : "-",
                        ]);

                        foreach ($row["principal"] as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["interest"] as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["debit"] as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["credit"] as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }

                $summary_orsource = [
                    'principal' => $totalprincipal > 0 ? number_format($totalprincipal, 2) : "-",
                    'interest' => $detailint > 0 ? number_format($detailint, 2) : "-",
                    'debit' => $detaildr > 0 ? number_format($detaildr, 2) : "-",
                    'credit' => $detailcr > 0 ? number_format($detailcr, 2) : "-",
                    'evat' => $grandevat > 0 ? number_format($grandevat, 2) : "-",
                ];

                $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

                // GRAND TOTAL HERE
                $grandcr += $totalprincipal + $totalinterest;

                // NEW PAGE
                // BOOK ENTRIES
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

                $accounts_data = $summary_accounts = array();

                if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

                foreach ($crjdata as $suma) {
                    if (trim($suma["orsrc"]) == $dis_source) {
                        $lottype = $suma["lottype"];

                        foreach ($suma["principal"] as $x1) {
                            if ($lottype == "epi")  $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["interest"] as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["intvat"] as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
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

                    if ($debit == 0) $pdr = 0;
                    else $pdr = $debit;
                    if ($credit == 0) $pcr = 0;
                    else $pcr = $credit;

                    if ($pdr != 0 || $pcr != 0) {
                        array_push($accounts_data, [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'pdr' => $pdr > 0 ? number_format($pdr, 2) : "-",
                            'pcr' => $pcr > 0 ? number_format($pcr, 2) : "-",
                        ]);
                    }
                }

                if (count($accounts_data) > 0) {
                    $summary_accounts = [
                        'debit' => $sumtotaldr > 0 ? number_format($sumtotaldr, 2) : "-",
                        'credit' => $sumtotalcr > 0 ? number_format($sumtotalcr, 2) : "-"
                    ];

                    $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
                }

                // STARTS
                $gpc = array();
                $lot_details = $plan_details = $plus_details = $discount_details = array();

                if ($company_code != "xxx") {
                    $computation_data = [
                        'jvno' => $jvno,
                        'brcode' => $brcode,
                        'otherbrcode' => $otherbrcode,
                        'repyear' => $repyear,
                        'rsltype' => $rsltype,
                        'dis_source' => $dis_source,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'lottype' => $lottype,
                        'areaid' => $areaid,
                    ];

                    // GROSS PROFIT COMPUTATION - LOT
                    $lot_details =  $this->lotGrossProfitComputation(
                        $computation_data,
                        $contyear,
                        $totalgprcrypt,
                        $totaloutput,
                        $totalgprlot,
                        $totalevat_crypt,
                        $jv1arrdetails
                    );
                    $computation_data['contyear'] = $contyear;

                    // GROSS PROFIT COMPUTATION - PLAN AND PLUS
                    $plan_and_plus = $this->planAndPlusGrossProfitComputation(
                        $computation_data,
                        $total_vat_plan,
                        $totalgprplan,
                        $totaloutput,
                    );

                    $gpc = [
                        'lots' => $lot_details ?? [],
                        'plan' => $plan_and_plus['plan_data'] ?? [],
                        'plus' => $plan_and_plus['plus_data'] ?? [],
                    ];
                }

                $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
                $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
                $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;
            }

            $discount_data = [];

            if ($company_code == "001") {
                // GROSS PROFIT COMPUTATION - DISCOUNT
                $discount_data = $this->discountGrossProfitComputation($computation_data, $totaldiscount, $total_vat_disc, $totaldisc_crypt, $total_vat_disc1);
            }
        }

        $header = [
            'branch_name' => $branch_details->branch_name,
            'branch_address' => $branch_details->branch_address,
            'start_period' => $start_period,
            'end_period' => $end_period,
            'print_name' => "CASH RECEIPT JOURNAL - EXPANSION",
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft' => '',
            'title' => 'CASH RECEIPT JOURNAL - EXPANSION',
        ];

        // return ['header' => $header, 'body' => $orsource_data, 'discount' => $discount_data];
        // return $data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.crj-expand',
            ['header' => $header, 'body' => $orsource_data, 'discount' => $discount_data]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function lotGrossProfitComputation($data,  &$contyear, &$totalgprcrypt, &$totaloutput, &$totalgprlot, &$totalevat_crypt, &$jv1arrdetails)
    {
        $gpr_lot_data = array();

        $brcode = $data['brcode'];
        $otherbrcode = $data['otherbrcode'];
        $dis_source = $data['dis_source'];
        $lottype = $data['lottype'];
        $areaid = $data['areaid'];
        $date1 = $data['start_period'];
        $date2 = $data['end_period'];
        $repyear = $data['repyear'];
        $rsltype = $data['rsltype'];

        $rs = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.brcode', $otherbrcode)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->distinct()
            ->get();


        $prevorsrc = "";
        $prevareaid = "";
        $area = "";

        $header = $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;

        foreach ($rs as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $dis_source) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
                $gpr = 0.5;
                $devcost = 3000;
                $disc = $cashlot = $cash = $fp = $dp = $inst = 0;

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        $gpr_lot_data[$area]['subtotal'] = [
                            'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                            'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                            'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                            'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                            'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                            'col61' => $col61 > 0 ? number_format($col61, 2) : "-",
                            'col71' => $col71 > 0 ? number_format($col71, 2) : "-",
                            'col91' => $col91 > 0 ? number_format($col91, 2) : "-",
                            'colx1' => $colx1 > 0 ? number_format($colx1, 2) : "-",
                            'col81' => $col81 > 0 ? number_format($col81, 2) : "-",
                            'col101' => $col101 > 0 ? number_format($col101, 2) : "-",
                        ];

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                        $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $orsrc . ' ' .  $areaname;
                }

                if (!isset($gpr_lot_data[$area]))
                    $gpr_lot_data[$area]['data'] = $gpr_lot_data[$area]['subtotal'] = array();

                // GPR AND DEVCOST
                $gpr_devcost = areaGPR::select('gpr', 'devcost')
                    ->where('brcode', $otherbrcode)
                    ->where('bookcode', $brcode)
                    ->where('nyear', $contyear)
                    ->where('areaid', $areaid)
                    ->first();

                if (!empty($gpr_devcost) > 0) {
                    $gpr = round(floatval($gpr_devcost->gpr), 4);
                    $devcost = round(floatval($gpr_devcost->devcost), 2);
                }

                if ($repyear >= 2017) {
                    if ($contyear == $repyear) {
                        $myprevyear = $contyear - 1;
                        $area_gpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $otherbrcode)
                            ->where('nyear', $myprevyear)
                            ->where('bookcode', $brcode)
                            ->where('areaid', $areaid)
                            ->first();

                        if (!empty($area_gpr)) {
                            $gpr = round(floatval($area_gpr->gpr), 4);
                            $devcost = round(floatval($area_gpr->devcost), 2);
                        }
                    }
                }

                // CASH
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cash = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);

                $rscount = CRJLotDetail::select('lotid', 'lotprice', 'principal')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->get();

                $cashlot = 0;

                foreach ($rscount as $lote) {
                    $dis_lotid = explode("-", $lote["lotid"]);

                    if (count($dis_lotid) > 3) {
                        $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                        $perlot50 = round(floatval($lote["lotprice"]) * 0.775, 2);
                        $perdisc = round(floatval($lote["principal"]) / $pernolots, 2);
                        $perprin = round(floatval($lote["principal"]), 2);

                        // BUTAL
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

                $rscount = CRJLotDetail::selectRaw('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cashlot1 = is_null($rscount->total1) ? 0 : intval($rscount->total1);
                $cashlot2 = is_null($rscount->total2) ? 0 : intval($rscount->total2);
                $cashlot3 = is_null($rscount->total3) ? 0 : intval($rscount->total3);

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

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $otherbrcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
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

                // FINANCIAL POSITION
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'fp')
                    ->first();

                $fp = is_null($rstotal->total) ? 0 :
                    round(floatval($rstotal->total), 2);

                // DOWNPAYMENT
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'dp')
                    ->first();

                $dp = is_null($rstotal->total) ? 0 :
                    round(floatval($rstotal->total), 2);

                // INSTALLMENT
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->where('areaid', $areaid)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('paytype', 'installment')
                    ->where('contractyear', $contyear)
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->first();

                $inst = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);

                $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                $col1 = $cash == 0 ? 0 : round($cash, 2);
                $col2 = ($cash_pcf + $cash_vat) == 0 ? 0 : round($cash_pcf + $cash_vat, 2);
                $col3 = $cash_dev == 0 ? 0 : round($cash_dev, 2);
                $col4 = $cash_grossprofit == 0 ? 0 : round($cash_grossprofit, 2);
                $col5 = $dp == 0 ? 0 : round($dp, 2);
                $col6 = $fp == 0 ? 0 : round($fp, 2);
                $col7 = $inst == 0 ? 0 : round($inst, 2);
                $col8 = ($inst_pcf + $inst_vat) == 0 ? 0 : round($inst_pcf + $inst_vat, 2);
                $col9a = ($dp + $fp + $inst) == 0 ? 0 : round($dp + $fp + $inst, 2);
                $coldisc = $disc == 0 ? 0 : round($disc, 4);
                $col9 = $gpr == 0 ? 0 : round($gpr, 4);
                $col10 = $inst_grossprofit == 0 ? 0 : round($inst_grossprofit, 2);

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
                if ($lottype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                if ($lottype == "crypt" || $lottype == "epi") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                if ($lottype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                // OUTPUT TAX
                if ($lottype == "lot") $totaloutput += $cash_vat + $inst_vat;
                if ($lottype == "crypt" || $lottype == "epi") $totalevat_crypt += $cash_vat + $inst_vat;
                if ($lottype == "entombment") $totaloutput += $cash_vat + $inst_vat;


                if ($contyear >= 1976) {
                    array_push($gpr_lot_data[$area]['data'], [
                        'contyear' => $contyear,
                        'col1' => $col1 > 0 ? number_format($col1, 2) : "-",
                        'col2' => $col2 > 0 ? number_format($col2, 2) : "-",
                        'col3' => $col3 > 0 ? number_format($col3, 2) : "-",
                        'col4' => $col4 > 0 ? number_format($col4, 2) : "-",
                        'col5' => $col5 > 0 ? number_format($col5, 2) : "-",
                        'col6' => $col6 > 0 ? number_format($col6, 2) : "-",
                        'col7' => $col7 > 0 ? number_format($col7, 2) : "-",
                        'col9a' => $col9a > 0 ? number_format($col9a, 2) : "-",
                        'coldisc' => $coldisc > 0 ? number_format($coldisc, 2) : "-",
                        'col8' => $col8 > 0 ? number_format($col8, 2) : "-",
                        'col9' => $col9 > 0 ? number_format($col9, 2) : "-",
                        'col10' => $col10 > 0 ? number_format($col10, 2) : "-",
                    ]);
                }

                $header++;

                if ($header < count($rs)) {
                    $data = [
                        'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                        'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                        'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                        'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                        'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                        'col61' => $col61 > 0 ? number_format($col61, 2) : "-",
                        'col71' => $col71 > 0 ? number_format($col71, 2) : "-",
                        'col91' => $col91 > 0 ? number_format($col91, 2) : "-",
                        'colx1' => $colx1 > 0 ? number_format($colx1, 2) : "-",
                        'col81' => $col81 > 0 ? number_format($col81, 2) : "-",
                        'col101' => $col101 > 0 ? number_format($col101, 2) : "-",
                    ];

                    $gpr_lot_data[$area]['subtotal'] = $data;
                }
            }
        }

        if (isset($gpr_lot_data[$area]['data'])) {
            // GRAND TOTAL
            $gpr_lot_data['grandtotal'] = [
                'gcol11' => $gcol11 > 0 ? number_format($gcol11, 2) : "-",
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : "-",
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : "-",
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : "-",
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : "-",
                'gcol61' => $gcol61 > 0 ? number_format($gcol61, 2) : "-",
                'gcol71' => $gcol71 > 0 ? number_format($gcol71, 2) : "-",
                'gcol91' => $gcol91 > 0 ? number_format($gcol91, 2) : "-",
                'gcolx1' => $gcolx1 > 0 ? number_format($gcolx1, 2) : "-",
                'gcol81' => $gcol81 > 0 ? number_format($gcol81, 2) : "-",
                'gcol101' => $gcol101 > 0 ? number_format($gcol101, 2) : "-",
            ];
        }

        return $gpr_lot_data;
    }

    public function planAndPlusGrossProfitComputation($data, &$total_vat_plan, &$totalgprplan, &$totaloutput)
    {
        $plan_data = array();
        $plan_sub = array();
        $repyear = $data['repyear'];
        $otherbrcode = $data['otherbrcode'];
        $contyear = $data['contyear'];

        $disyr = date("Y");
        $dis_source = $data['dis_source'];
        $areaid = $data['areaid'];
        $date1 = $data['start_period'];
        $brcode = $data['brcode'];
        $date2 = $data['end_period'];

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_triv = 0.5;
            $devcost_triv = 3000;

            $rsgpr = areaGPR::select('gpr', 'devcost')
                ->where('areaname', 'TRIVANTAGE')
                ->where('brcode', $otherbrcode)
                ->where('nyear', $yr)
                ->first();

            if (!empty($rsgpr)) {
                $gpr_triv = round(floatval($rsgpr->gpr), 4);
                $devcost_triv = round(floatval($rsgpr->devcost), 2);
            }

            if ($repyear >= 2017) {
                if ($contyear == $repyear) {
                    $myprevyear = $yr - 1;

                    $area_gpr = areaGPR::select('gpr', 'devcost')
                        ->where('areaname', 'TRIVANTAGE')
                        ->where('brcode', $otherbrcode)
                        ->where('nyear', $myprevyear)
                        ->first();

                    if ($area_gpr) {
                        $gpr_triv = round(floatval($area_gpr->gpr), 4);
                        $devcost_triv = round(floatval($area_gpr->devcost), 2);
                    }
                }

                $totaldr1 = $totalcr1 = 0;
                $totaldr2 = $totalcr2 = 0;
                $totaldr3 = $totalcr3 = 0;
                $totaldr4 = $totalcr4 = 0;

                $data = (object) [
                    'yr' => $yr,
                    'date1' => $date1,
                    'date2' => $date2,
                    'dis_source' => $dis_source,
                    'areaid' => $areaid,
                    'otherbrcode' => $otherbrcode
                ];

                // CASH
                $this->getTotalDrCr($data, 'cash', $totaldr1, $totalcr1);
                // DOWNPAYMENT
                $this->getTotalDrCr($data, 'dp', $totaldr1, $totalcr1);
                // FINANCIAL POSITION
                $this->getTotalDrCr($data, 'fp', $totaldr1, $totalcr1);
                // INSTALLEMENT
                $this->getTotalDrCr($data, 'installment', $totaldr1, $totalcr1);


                if (
                    $totaldr1 != 0 || $totalcr1 != 0 ||
                    $totaldr2 != 0 || $totalcr2 != 0 ||
                    $totaldr3 != 0 || $totalcr3 != 0 ||
                    $totaldr4 != 0 || $totalcr4 != 0
                ) {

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
                        array_push($plan_data['data'], [
                            'yr' => $yr,
                            'col1' => $col1 > 0 ? number_format($col1, 2) : "-",
                            'col2' => $col2 > 0 ? number_format($col2, 2) : "-",
                            'col3' => $col3 > 0 ? number_format($col3, 2) : "-",
                            'col4' => $col4 > 0 ? number_format($col4, 2) : "-",
                            'col5' => $col5 > 0 ? number_format($col5, 2) : "-",
                            'col6' => $col6 > 0 ? number_format($col6, 2) : "-",
                            'col7' => $col7 > 0 ? number_format($col7, 2) : "-",
                            'col7a' => $col7a > 0 ? number_format($col7a, 2) : "-",
                            'col8' => $col8 > 0 ? number_format($col8, 2) : "-",
                            'col9' => $col9 > 0 ? number_format($col9, 4) : "-",
                            'col10' => $col10 > 0 ? number_format($col10, 2) : "-",
                        ]);
                    }
                }
            }
        }

        if (isset($plan_data['data'])) {
            // SUBTOTAL
            array_push($plan_data['subtotal'], [
                'yr' => "",
                'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                'col61' => $col61 > 0 ? number_format($col61, 2) : "-",
                'col71' => $col71 > 0 ? number_format($col71, 2) : "-",
                'col81' => $col81 > 0 ? number_format($col81, 2) : "-",
                'col91' => $col91 > 0 ? number_format($col91, 4) : "-",
                'col101' => $col101 > 0 ? number_format($col101, 2) : "-",
            ]);
        }

        // PLUS COMPUTATION
        $disyr = date("Y");
        $plus_data = array();

        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_plus = 0.5;
            $devcost_plus = 3000;

            $area_gpr = areaGPR::select('gpr', 'devcost')
                ->where('areaname', 'TRIVANTAGE PLUS')
                ->where('brcode', $otherbrcode)
                ->where('bookcode', $brcode)
                ->where('nyear', $yr)
                ->first();

            if ($area_gpr) {
                $gpr_plus = round(floatval($area_gpr->gpr), 4);
                $devcost_plus = round(floatval($area_gpr->devcost), 2);
            }

            if ($repyear >= 2017) {
                if ($contyear == $repyear) {
                    $myprevyear = $yr - 1;
                    $area_gpr = areaGPR::select('gpr', 'devcost')
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        ->where('brcode', $otherbrcode)
                        ->where('nyear', $myprevyear)
                        ->where('bookcode', $brcode)
                        ->first();

                    if ($area_gpr) {
                        $gpr_plus = round(floatval($area_gpr->gpr), 4);
                        $devcost_plus = round(floatval($area_gpr->devcost), 2);
                    }
                }
            }

            $data = (object) [
                'yr' => $yr,
                'date1' => $date1,
                'date2' => $date2,
                'dis_source' => $dis_source,
                'areaid' => $areaid,
                'otherbrcode' => $otherbrcode
            ];

            // CASH
            $this->getTotalDrCr($data, 'cash', $totaldr1, $totalcr1);
            // DOWNPAYMENT
            $this->getTotalDrCr($data, 'dp', $totaldr2, $totalcr2);
            // FINANCIAL POSITION
            $this->getTotalDrCr($data, 'fp', $totaldr3, $totalcr3);
            // INSTALLMENT
            $this->getTotalDrCr($data, 'installment', $totaldr4, $totalcr4);

            $totaldr1 = $totalcr1 = 0;
            $totaldr2 = $totalcr2 = 0;
            $totaldr3 = $totalcr3 = 0;
            $totaldr4 = $totalcr4 = 0;

            if (
                $totaldr1 != 0 || $totalcr1 != 0 ||
                $totaldr2 != 0 || $totalcr2 != 0 ||
                $totaldr3 != 0 || $totalcr3 != 0 ||
                $totaldr4 != 0 || $totalcr4 != 0
            ) {

                $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                $total_vat_plan += $cash_vat;

                $col1 = ($totalcr1 - $totaldr1) == 0 ? 0 : round($totalcr1 - $totaldr1, 2);
                $col2 = $cash_vat == 0 ? 0 : round($cash_vat, 2);
                if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? 0 : round($cash_cost, 2);
                else $col3 = 0;
                if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? 0 : round($cash_profit, 2);
                else $col4 = 0;

                $col5 = ($totalcr2 - $totaldr2) == 0 ? 0 : round($totalcr2 - $totaldr2, 2);
                $col6 = ($totalcr3 - $totaldr3) == 0 ? 0 : round($totalcr3 - $totaldr3, 2);
                $col7 = ($totalcr4 - $totaldr4) == 0 ? 0 : round($totalcr4 - $totaldr4, 2);

                $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                $col7a = $col7a1 == 0 ? 0 : round($col7a1, 2);

                $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                $inst_gpr = $gpr_plus;
                $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                $col8 = $inst_vat == 0 ? 0 : round($inst_vat, 2);
                $col9 = $inst_gpr == 0 ? 0 : round($inst_gpr, 4);
                $col10 = $inst_profit == 0 ? 0 : round($inst_profit, 2);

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
                    array_push($plus_data['data'], [
                        'yr' => $yr,
                        'col1' => $col1 > 0 ? number_format($col1, 2) : "-",
                        'col2' => $col2 > 0 ? number_format($col2, 2) : "-",
                        'col3' => $col3 > 0 ? number_format($col3, 2) : "-",
                        'col4' => $col4 > 0 ? number_format($col4, 2) : "-",
                        'col5' => $col5 > 0 ? number_format($col5, 2) : "-",
                        'col6' => $col6 > 0 ? number_format($col6, 2) : "-",
                        'col7' => $col7 > 0 ? number_format($col7, 2) : "-",
                        'col7a' => $col7a > 0 ? number_format($col7a, 2) : "-",
                        'col8' => $col8 > 0 ? number_format($col8, 2) : "-",
                        'col9' => $col9 > 0 ? number_format($col9, 2) : "-",
                        'col10' => $col10 > 0 ? number_format($col10, 2) : "-",
                    ]);
                }
            }
        }

        if (isset($plus_data['data'])) {
            array_push($plus_data['subtotal'], [
                'yr' => "",
                'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                'col61' => $col61 > 0 ? number_format($col61, 2) : "-",
                'col71' => $col71 > 0 ? number_format($col71, 2) : "-",
                'col81' => $col81 > 0 ? number_format($col81, 2) : "-",
                'col91' => $col91 > 0 ? number_format($col91, 2) : "-",
                'col101' => $col101 > 0 ? number_format($col101, 2) : "-",
            ]);

            array_push($plus_data['grand_total'], [
                'gcol11' => $gcol11 > 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : '-',
                'gcol61' => $gcol61 > 0 ? number_format($gcol61, 2) : '-',
                'gcol71' => $gcol71 > 0 ? number_format($gcol71, 2) : '-',
                'gcol81' => $gcol81 > 0 ? number_format($gcol81, 2) : '-',
                'gcol91' => $gcol91 > 0 ? number_format($gcol91, 2) : '-',
                'gcol101' => $gcol101 > 0 ? number_format($gcol101, 2) : '-',
            ]);
        }

        return  ['plan_data' => $plan_data, 'plus_data' => $plus_data];
    }

    public function plusGrossProfitComputation($details, &$totaloutput, &$total_vat_plan, &$totalgprplan, &$contyear)
    {
        $plus_data = array();

        $otherbrcode = $details->otherbrcode;
        $brcode = $details->brcode;
        $repyear = $details->repyear;
        $disyr = date("Y");

        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_plus = 0.5;
            $devcost_plus = 3000;

            $area_gpr = areaGPR::select('gpr', 'devcost')
                ->where('areaname', 'TRIVANTAGE PLUS')
                ->where('brcode', $otherbrcode)
                ->where('bookcode', $brcode)
                ->where('nyear', $yr)
                ->first();

            if ($area_gpr) {
                $gpr_plus = round(floatval($area_gpr->gpr), 4);
                $devcost_plus = round(floatval($area_gpr->devcost), 2);
            }

            if ($repyear >= 2017) {
                if ($contyear == $repyear) {
                    $myprevyear = $yr - 1;
                    $area_gpr = areaGPR::select('gpr', 'devcost')
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        ->where('brcode', $otherbrcode)
                        ->where('nyear', $myprevyear)
                        ->where('bookcode', $brcode)
                        ->first();

                    if ($area_gpr) {
                        $gpr_plus = round(floatval($area_gpr->gpr), 4);
                        $devcost_plus = round(floatval($area_gpr->devcost), 2);
                    }
                }
            }

            $data = (object) [
                'yr' => $yr,
                'date1' => $details->date1,
                'date2' => $details->date2,
                'dis_source' => $details->dis_source,
                'areaid' => $details->areaid,
                'otherbrcode' => $details->otherbrcode
            ];

            // CASH
            $this->getTotalDrCr($data, 'cash', $totaldr1, $totalcr1);
            // DOWNPAYMENT
            $this->getTotalDrCr($data, 'dp', $totaldr2, $totalcr2);
            // FINANCIAL POSITION
            $this->getTotalDrCr($data, 'fp', $totaldr3, $totalcr3);
            // INSTALLMENT
            $this->getTotalDrCr($data, 'installment', $totaldr4, $totalcr4);

            $totaldr1 = $totalcr1 = 0;
            $totaldr2 = $totalcr2 = 0;
            $totaldr3 = $totalcr3 = 0;
            $totaldr4 = $totalcr4 = 0;

            if (
                $totaldr1 != 0 || $totalcr1 != 0 ||
                $totaldr2 != 0 || $totalcr2 != 0 ||
                $totaldr3 != 0 || $totalcr3 != 0 ||
                $totaldr4 != 0 || $totalcr4 != 0
            ) {

                $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                $total_vat_plan += $cash_vat;

                $col1 = ($totalcr1 - $totaldr1) == 0 ? 0 : round($totalcr1 - $totaldr1, 2);
                $col2 = $cash_vat == 0 ? 0 : round($cash_vat, 2);
                if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? 0 : round($cash_cost, 2);
                else $col3 = 0;
                if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? 0 : round($cash_profit, 2);
                else $col4 = 0;

                $col5 = ($totalcr2 - $totaldr2) == 0 ? 0 : round($totalcr2 - $totaldr2, 2);
                $col6 = ($totalcr3 - $totaldr3) == 0 ? 0 : round($totalcr3 - $totaldr3, 2);
                $col7 = ($totalcr4 - $totaldr4) == 0 ? 0 : round($totalcr4 - $totaldr4, 2);

                $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                $col7a = $col7a1 == 0 ? 0 : round($col7a1, 2);

                $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                $inst_gpr = $gpr_plus;
                $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                $col8 = $inst_vat == 0 ? 0 : round($inst_vat, 2);
                $col9 = $inst_gpr == 0 ? 0 : round($inst_gpr, 4);
                $col10 = $inst_profit == 0 ? 0 : round($inst_profit, 2);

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
                    array_push($plus_data['data'], [
                        'yr' => $yr,
                        'col1' => $col1 > 0 ? number_format($col1, 2) : "-",
                        'col2' => $col2 > 0 ? number_format($col2, 2) : "-",
                        'col3' => $col3 > 0 ? number_format($col3, 2) : "-",
                        'col4' => $col4 > 0 ? number_format($col4, 2) : "-",
                        'col5' => $col5 > 0 ? number_format($col5, 2) : "-",
                        'col6' => $col6 > 0 ? number_format($col6, 2) : "-",
                        'col7' => $col7 > 0 ? number_format($col7, 2) : "-",
                        'col7a' => $col7a > 0 ? number_format($col7a, 2) : "-",
                        'col8' => $col8 > 0 ? number_format($col8, 2) : "-",
                        'col9' => $col9 > 0 ? number_format($col9, 2) : "-",
                        'col10' => $col10 > 0 ? number_format($col10, 2) : "-",
                    ]);
                }
            }
        }

        if (isset($plus_data['data'])) {
            array_push($plus_data['subtotal'], [
                'yr' => "",
                'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                'col61' => $col61 > 0 ? number_format($col61, 2) : "-",
                'col71' => $col71 > 0 ? number_format($col71, 2) : "-",
                'col81' => $col81 > 0 ? number_format($col81, 2) : "-",
                'col91' => $col91 > 0 ? number_format($col91, 2) : "-",
                'col101' => $col101 > 0 ? number_format($col101, 2) : "-",
            ]);

            array_push($plus_data['grand_total'], [
                'gcol11' => $gcol11 > 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : '-',
                'gcol61' => $gcol61 > 0 ? number_format($gcol61, 2) : '-',
                'gcol71' => $gcol71 > 0 ? number_format($gcol71, 2) : '-',
                'gcol81' => $gcol81 > 0 ? number_format($gcol81, 2) : '-',
                'gcol91' => $gcol91 > 0 ? number_format($gcol91, 2) : '-',
                'gcol101' => $gcol101 > 0 ? number_format($gcol101, 2) : '-',
            ]);
        }

        return $plus_data;
    }

    public function discountGrossProfitComputation($data, &$totaldiscount, &$total_vat_disc, &$totaldisc_crypt, &$total_vat_disc1)
    {
        $discount_data = array();

        $brcode = $data['brcode'];
        $otherbrcode = $data['otherbrcode'];
        $repyear = $data['repyear'];
        $contyear = $data['contyear'];
        $date1 = $data['start_period'];
        $date2 = $data['end_period'];
        $areaid = $data['areaid'];
        $dis_source = $data['dis_source'];
        $lottype = $data['lottype'];

        $rs = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($otherbrcode, $brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $otherbrcode)
                    ->where('bookcode', $brcode);
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.brcode', $otherbrcode)
            ->where('fin_tbl_crjhead.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $prevorsrc = "";
        $prevareaid = "";
        $header = 0;
        $printba = "no";
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;

        foreach ($rs as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $dis_source) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
                $gpr = 0.5;
                $devcost = 3000;
                $cashlot = $cash = $fp = $dp = $inst = 0;

                $db1 = "IARS";
                if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                $rsltype = DB::table("$db1.dbo.tLots")
                    ->select('AreaId', 'LotType')
                    ->whereIn('LotType', ['entombment', 'crypt'])
                    ->where('AreaId', $areaid)
                    ->distinct()
                    ->first();

                $lottype = !empty($rsltype) ? trim($rsltype->LotType) : "lot";

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        // SUBTOTAL
                        array_push($discount_data['subtotal'], [
                            'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                            'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                            'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                            'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                            'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
                        ]);

                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $areaid . " - " . $areaname;
                }

                /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                // GPR AND DEVCOST
                $rsgpr = areaGPR::select('gpr', 'devcost')
                    ->where('brcode', $otherbrcode)
                    ->where('bookcode', $brcode)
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

                        $rsgpr =  areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $otherbrcode)
                            ->where('nyear', $myprevyear)
                            ->where('bookcode', $brcode)
                            ->where('areaid', $areaid)
                            ->first();

                        if ($rsgpr) {
                            $gpr = round(floatval($rsgpr->gpr), 4);
                            $devcost = round(floatval($rsgpr->devcost), 2);
                        }
                    }
                }

                $discyear1 = $discyear2 = $discyear = 0;

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $otherbrcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $otherbrcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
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

                        if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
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

                    if ($lottype == "lot") {
                        $total_vat_disc += $disc_vat;
                        $totaldiscount += $disc_gpr;
                    }
                    if ($lottype == "crypt" || $lottype == "epi") {
                        $total_vat_disc1 += $disc_vat;
                        $totaldisc_crypt += $disc_gpr;
                    }
                    if ($lottype == "entombment") {
                        $total_vat_disc += $disc_vat;
                        $totaldiscount += $disc_gpr;
                    }

                    $col1 = $discyear == 0 ? 0 : round($discyear, 2);
                    $col2 = ($disc_pcf + $disc_vat) == 0 ? 0 : round($disc_pcf + $disc_vat, 2);
                    $col3 = $disc_netofpcfvat == 0 ? 0 : round($disc_netofpcfvat, 2);
                    $col4 = $gpr == 0 ? 0 : round($gpr, 4);
                    $col5 = $disc_gpr == 0 ? 0 : round($disc_gpr, 2);
                    $col6 = $disc_netdisc == 0 ? 0 : round($disc_netdisc, 2);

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

                    array_push($discount_data['data'], [
                        'contyear' => $contyear,
                        'col1' => $col1 > 0 ? number_format($col1, 2) : "-",
                        'col2' => $col2 > 0 ? number_format($col2, 2) : "-",
                        'col3' => $col3 > 0 ? number_format($col3, 2) : "-",
                        'col4' => $col4 > 0 ? number_format($col4, 4) : "-",
                        'col5' => $col5 > 0 ? number_format($col5, 2) : "-",
                        'col6' => $col6 > 0 ? number_format($col6, 2) : "-",
                    ]);
                }
            }
        }

        if ($printba != "no") {
            // SUBTOTAL
            array_push($discount_data['subtotal'], [
                'col11' => $col11 > 0 ? number_format($col11, 2) : "-",
                'col21' => $col21 > 0 ? number_format($col21, 2) : "-",
                'col31' => $col31 > 0 ? number_format($col31, 2) : "-",
                'col41' => $col41 > 0 ? number_format($col41, 2) : "-",
                'col51' => $col51 > 0 ? number_format($col51, 2) : "-",
            ]);

            // GRANDTOTAL
            array_push($discount_data['grandtotal'], [
                'gcol11' => $gcol11 > 0 ? number_format($gcol11, 2) : "-",
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : "-",
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : "-",
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : "-",
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : "-",
            ]);
        }

        return $discount_data;
    }

    public function getTotalDrCr($data, $paytype, &$total1, &$total2)
    {
        $otherbrcode = $data->otherbrcode;
        $areaid = $data->areaid;
        $date1 = $data->date1;
        $date2 = $data->date2;
        $dis_source = $data->dis_source;
        $yr = $data->yr;

        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.orsource', $dis_source)
            ->where('fin_tbl_crjsundries.brcode', $otherbrcode)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->where('fin_tbl_crjsundries.contractyear', $yr)
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->distinct()
            ->get();

        foreach ($crj_sundries as $data) {
            $total1 += round(floatval($data["debit"]), 2);
            $total2 += round(floatval($data["credit"]), 2);
        }
    }

    public function getBranch($brcode)
    {
        $branch_detail = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();

        $branch_name = trim($branch_detail->brloc);
        $branch_address = trim($branch_detail->braddress);

        return (object) ['branch_name' => $branch_name, 'branch_address' => $branch_address];
    }

    public function getGPRAndDevCostByAreaId($data, &$gpr, &$devcost)
    {
        // INITIAL VALUES
        $brcode = $data['brcode'];
        $otherbrcode = $data['otherbrcode'];
        $areaid = $data['areaid'];
        $contyear = $data['contyear'];
        $repyear = $data['repyear'];

        $gpr = 0.5;
        $devcost = 3000;

        $rsgpr = areaGPR::select('gpr', 'devcost')
            ->where('brcode', $otherbrcode)
            ->where('bookcode', $brcode)
            ->where('nyear', $contyear)
            ->where('areaid', $areaid)
            ->first();

        if (!empty($rsgpr)) {
            $gpr = round(floatval($rsgpr->gpr), 4);
            $devcost = round(floatval($rsgpr->devcost), 4);
        }

        if ($repyear >= 2017) {
            if ($contyear == $repyear) {
                $myprevyear = $contyear - 1;

                $rsgpr = areaGPR::select('gpr', 'devcost')
                    ->where('nyear', $myprevyear)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->first();

                if (!empty($rsgpr)) {
                    $gpr = round(floatval($rsgpr->gpr), 4);
                    $devcost = round(floatval($rsgpr->devcost), 4);
                }
            }
        }
    }
}
