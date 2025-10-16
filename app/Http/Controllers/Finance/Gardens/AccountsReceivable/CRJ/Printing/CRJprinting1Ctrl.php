<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalHelpers;
use App\Http\Controllers\Helpers\DBConfigCtrl;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting1Ctrl extends Controller
{
    private DBConfigCtrl $db_conn;
    private CashReceiptsJournalHelpers $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
        $this->db_conn = new DBConfigCtrl();
    }


    public function CRJPrinting1($company_code, $brcode, $start_period, $end_period)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $mybr = trim($company_code);
        $brcode = trim($brcode);
        $otherbrname = "";
        $date1 = $start_period;
        $date2 = $end_period;
        $crjdata = [];
        $newcoa = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));
        $repyear = date("Y", strtotime($date2));

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $rs = CRJHead::select('*')
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where(function ($q) use ($brcode) {
                        $q->where(function ($subQ) use ($brcode) {
                            $subQ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                ->where('fin_tbl_crjhead_1.brcode', $brcode);
                        })
                            ->orWhere(function ($subQ) use ($brcode) {
                                $subQ->where('fin_tbl_crjhead_1.brcode', $brcode)
                                    ->where('fin_tbl_areagpr.expansion', 1);
                            });
                    })
                    ->distinct();
            })
            ->where('brcode', $brcode)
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
            $rsan = LBCoa::where('acctcode', $acctcode)
                ->first();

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


        if (count($rsiba) <= 0) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode = $rsiba[0]->bookcode;

        //-- Branch
        $branch = $this->helpers->getBranch($brcode);

        //-- Other branch
        // TODO: may caps and small caps sa printing, check legacy
        $otherbrname = $this->helpers->getBranch($bookcode);

        $orsource_data = array();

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
                $headuid = $row["uid"];
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $orstatus = $row["orstatus"];
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));

                $crjHead = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->first();

                $contnumber = trim($crjHead->contractnumber);
                $ordate = substr($crjHead->ordate, 0, 10);
                $amount = round(floatval($crjHead->amount), 2);

                //-- Check if contract is epi
                $rsepi = SJHead::select('epi')
                    ->where('contno', $contnumber)
                    ->where('brcode', $brcode)
                    ->where('epi', 1)
                    ->first();

                $cntype = !empty($rsepi) ? "epi" : "";

                if ($cntype != "epi") {
                    // Pa check DENMARK
                    // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                    if ($brcode != "018") $db1 = "IARS_" . $brcode;

                    $rsepi = DB::table("$db1.dbo.tLots")
                        ->where('ContractNumber', trim($contnumber))
                        ->where('BrCode', $brcode)
                        ->where('epiTag', 1)
                        ->select('epiTag')
                        ->first();

                    $cntype = !empty($rsepi) ? "epi" : "";
                }

                $coltype = $principal = $interest = $intvat = [];
                $acctcode = $debit = $credit = $sunvat = [];

                $rs1 = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->first();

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
                            if (floatval($row2['principal']) == 0) $p1 = "-";
                            else $p1 = number_format(floatval($row2['principal']), 2);
                            if (floatval($row2['interest']) == 0) $p2 = "-";
                            else $p2 = number_format(floatval($row2['interest']), 2);
                            if (floatval($row2['vat']) == 0) $p3 = "-";
                            else $p3 = number_format(floatval($row2['vat']), 2);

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

                            if (floatval($row3['debit']) == 0) $p1 = "-";
                            else $p1 = number_format(floatval($row3['debit']), 2);
                            if (floatval($row3['credit']) == 0) $p2 = "-";
                            else $p2 = number_format(floatval($row3['credit']), 2);
                            if (floatval($row3['vat']) == 0) $p3 = "-";
                            else $p3 = number_format(floatval($row3['vat']), 2);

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

            $or_source_data = array();

            foreach ($orsrcs as $rsrow) {
                $dis_srcname = "";
                $dis_source = trim($rsrow);

                $srcname = ORSource::where('sourcecode', $dis_source)
                    ->value('sourcename');
                $dis_srcname = is_null($srcname) ? "" : strtoupper(trim($srcname));

                //-- Details
                $detailpri = $detailint = $detaildr = $detailcr = 0;
                $granddr = $grandcr = 0;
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

                        array_push($or_source_data, [
                            'ordate' => $row["ordate"],
                            'ornum' => $row["ornum"],
                            'contnum' => $contnumprint,
                            'payee' => $row["payee"],
                            'paytype' => $row["paytype"],
                            'principal' => $row["principal"],
                            'intvat' => $row["interest"],
                            'acctcode' => $row["acctcode"],
                            'debit' => $row["debit"],
                            'credit' => $row["credit"],
                            'evat' => $myevat != 0 ? number_format($myevat, 2) : '-',
                        ]);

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

                $summary_orsource = [
                    'principal' => $detailpri != 0 ? number_format($detailpri, 2) : "-",
                    'interest' => $detailint != 0 ? number_format($detailint, 2) : "-",
                    'debit' => $detaildr != 0 ? number_format($detaildr, 2) : "-",
                    'credit' => $detailcr != 0 ? number_format($detailcr, 2) : "-",
                    'evat' => $grandevat != 0 ? number_format($grandevat, 2) : "-"
                ];

                $orsourcee = [
                    'data' => $or_source_data,
                    'summary' => $summary_orsource,
                ];

                $grandcr += $totalprincipal + $totalinterest;

                foreach ($newcoa as &$discoa) {
                    $discoa["debit"] = 0;
                    $discoa["credit"] = 0;
                }

                $sumtotalprin = $sumtotalcrypt = $sumtotalinte = 0;
                $sumtotalintecrypt = $sumtotalvat = $sumtotaldr = $sumtotalcr = 0;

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
                $accounts = $accounts_data = $summary_accounts = array();
                if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

                foreach ($newcoa as $row) {
                    $acctcode = $row["acctcode"];
                    $acctname = $row["acctname"];
                    $debit = round(floatval($row["debit"]), 2);
                    $credit = round(floatval($row["credit"]), 2);

                    if ($debit == 0) $pdr = 0;
                    else $pdr = round($debit, 2);
                    if ($credit == 0) $pcr = 0;
                    else $pcr = round($credit, 2);

                    if ($pdr != "" || $pcr != "") {
                        array_push($accounts_data, [
                            "acctcode" => $acctcode,
                            "acctname" => $acctname,
                            "pdr" => $pdr != 0 ? number_format($pdr, 2) : '-',
                            "pcr" => $pcr != 0 ? number_format($pcr, 2) : '-'
                        ]);
                    }
                }

                if (count($accounts_data) > 0) {
                    $summary_accounts = [
                        'debit' => $sumtotaldr != 0 ? number_format($sumtotaldr, 2) : '-',
                        'credit' => $sumtotalcr != 0 ? number_format($sumtotalcr, 2) : '-'
                    ];

                    $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
                }

                // GROSS PROFIT COMPUTATION
                $gpc = array();

                if ($mybr != "xxx") {
                    $computation_data = [
                        'jvno' => $jvno,
                        'brcode' => $brcode,
                        'repyear' => $repyear,
                        'dis_source' => $dis_source,
                        'date1' => $date1,
                        'date2' => $date2,
                        'areaid' => $areaid,
                    ];

                    // GROSS PROFIT COMPUTATION
                    $lots = $this->lotGrossProfitComputation($computation_data,  $contyear, $totalgprcrypt, $totaloutput, $totalgprlot, $totalevat_crypt);
                    // PLAN & PLUS GROSS PROFIT COMPUTATION
                    $plan_plus = $this->planAndPlusGrossProfitComputation($computation_data, $contyear, $total_vat_plan, $totaloutput, $totalgprplan);
                }
                // DISCOUNT COMPUTATION
                $discount = $this->discountComputation($computation_data, $contyear, $total_vat_disc, $totaldiscount);


                $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
                $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
                $orsource_data[$dis_source . '^' . $dis_srcname]['lots'] = $lots;
                //
                $orsource_data[$dis_source . '^' . $dis_srcname]['plan_plus'] = $plan_plus;
                $orsource_data[$dis_source . '^' . $dis_srcname]['discount'] = $discount;
            }
        }


        try {
            DB::beginTransaction();

            $rem = '';

            //-- JV #1 = Realization of GPR
            CRJjvEntry::where('brcode', $brcode)
                ->where('bookcode', '<>', $brcode)
                ->where('expansion', 0)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->delete();

            $jvno1 = "$jvno-01";
            $jvno2 = "$jvno-03";
            $jv_info = [];
            $jv_info[$jvno1] = [];
            $jv_info[$jvno2] = [];

            if ($totalgprlot > 0) {

                array_push($jv_info[$jvno1], [
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $totalgprlot != 0 ? number_format($totalgprlot, 2) : '-',
                    'credit' => "-",
                ]);

                // PS- LEGACY NOT EXECUTED
                // CRJjvEntry::create([
                //     'brcode' => $brcode,
                //     'bookcode' => $bookcode,
                //     'date1' => $date1,
                //     'date2' => $date2,
                //     'jvno' => $jvno1,
                //     'acctcode' => '200 400-01',
                //     'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                //     'debit' => $totalgprlot,
                //     'credit' => 0,
                //     'expansion' => 0,
                //     'remarks' => $rem
                // ]);
            }

            if ($totalgprplan > 0) {
                array_push($jv_info[$jvno1], [
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => $totalgprplan != 0 ? number_format($totalgprplan, 2) : '-',
                    'credit' => "-",
                ]);

                // PS- LEGACY NOT EXECUTED
                // CRJjvEntry::create([
                //     'brcode' => $brcode,
                //     'bookcode' => $bookcode,
                //     'date1' => $date1,
                //     'date2' => $date2,
                //     'jvno' => $jvno1,
                //     'acctcode' => '200 400-02',
                //     'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                //     'debit' => $totalgprplan,
                //     'credit' => 0,
                //     'expansion' => 0,
                //     'remarks' => $rem
                // ]);
            }

            if ($totalgprlot > 0 || $totalgprplan > 0) {
                if ($totalgprlot > 0) {
                    array_push($jv_info[$jvno1], [
                        'acctcode' => '400 100-09',
                        'acctname' => 'REALIZED GROSS PROFIT - LOT',
                        'debit' => "-",
                        'credit' => $totalgprlot != 0 ? number_format($totalgprlot, 2) : '-',
                    ]);

                    // PS- LEGACY NOT EXECUTED
                    // CRJjvEntry::create([
                    //     'brcode' => $brcode,
                    //     'bookcode' => $bookcode,
                    //     'date1' => $date1,
                    //     'date2' => $date2,
                    //     'jvno' => $jvno1,
                    //     'acctcode' => '400 100-09',
                    //     'acctname' => 'REALIZED GROSS PROFIT - LOT',
                    //     'debit' => 0,
                    //     'credit' => $totalgprlot,
                    //     'expansion' => 0,
                    //     'remarks' => $rem
                    // ]);

                }

                if ($totalgprplan > 0) {
                    array_push($jv_info[$jvno1], [
                        'acctcode' => '400 100-11',
                        'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                        'debit' => "-",
                        'credit' => $totalgprplan != 0 ? number_format($totalgprplan, 2) : '-',
                    ]);

                    // PS- LEGACY NOT EXECUTED
                    // CRJjvEntry::create([
                    //     'brcode' => $brcode,
                    //     'bookcode' => $bookcode,
                    //     'date1' => $date1,
                    //     'date2' => $date2,
                    //     'jvno' => $jvno1,
                    //     'acctcode' => '400 100-11',
                    //     'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                    //     'debit' => 0,
                    //     'credit' => $totalgprplan,
                    //     'expansion' => 0,
                    //     'remarks' => $rem
                    // ]);
                }
            }

            if ($totalgprlot > 0 || $totalgprplan > 0) {
                $debit = $totalgprlot + $totalgprplan;
                $credit = $totalgprlot + $totalgprplan;

                array_push($jv_info[$jvno1], [
                    'acctcode' => '',
                    'acctname' => 'TOTAL',
                    'debit' => $debit != 0 ? number_format($debit, 2) : '-',
                    'credit' => $credit != 0 ? number_format($credit, 2) : '-',
                ]);
            }

            //-- JV #3 = Adjustment on rebates and discounts
            if ($totaloutput > 0 || $totaldiscount > 0) {

                $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
                $total_ugp_plan = $total_vat_plan;

                if ($total_ugp_lot > 0) {
                    array_push($jv_info[$jvno2], [
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT - LOT',
                        'debit' => $total_ugp_lot != 0 ? number_format($total_ugp_lot, 2) : '-',
                        'credit' => "-",
                    ]);

                    // PS- LEGACY NOT EXECUTED
                    // CRJjvEntry::create([
                    //     'brcode' => $brcode,
                    //     'bookcode' => $bookcode,
                    //     'date1' => $date1,
                    //     'date2' => $date2,
                    //     'jvno' => $jvno2,
                    //     'acctcode' => '200 400-01',
                    //     'acctname' => 'UNREALIZED GROSS PROFIT - LOT',
                    //     'debit' => $total_ugp_lot,
                    //     'credit' => 0,
                    //     'expansion' => 0,
                    //     'remarks' => $total_vat_disc
                    // ]);
                }

                if ($total_ugp_plan > 0) {
                    array_push($jv_info[$jvno2], [
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT - PLAN',
                        'debit' => $total_ugp_plan != 0 ? number_format($total_ugp_plan, 2) : '-',
                        'credit' => "-",
                    ]);

                    // PS- LEGACY NOT EXECUTED
                    // CRJjvEntry::create([
                    //     'brcode' => $brcode,
                    //     'bookcode' => $bookcode,
                    //     'date1' => $date1,
                    //     'date2' => $date2,
                    //     'jvno' => $jvno2,
                    //     'acctcode' => '200 400-02',
                    //     'acctname' => 'UNREALIZED GROSS PROFIT - PLAN',
                    //     'debit' => $total_ugp_plan,
                    //     'credit' => 0,
                    //     'expansion' => 0,
                    //     'remarks' => $total_vat_disc
                    // ]);
                }
            }

            if ($totaldiscount > 0) {
                $credit = $totaldiscount + $total_vat_disc;

                array_push($jv_info[$jvno2], [
                    'acctcode' => '502 210',
                    'acctname' => 'REBATES AND DISCOUNTS',
                    'debit' => "-",
                    'credit' => $credit != 0 ? number_format($credit, 2) : '-',
                ]);

                // PS- LEGACY NOT EXECUTED
                // CRJjvEntry::create([
                //     'brcode' => $brcode,
                //     'bookcode' => $bookcode,
                //     'date1' => $date1,
                //     'date2' => $date2,
                //     'jvno' => $jvno2,
                //     'acctcode' => '502 210',
                //     'acctname' => 'REBATES AND DISCOUNTS',
                //     'debit' => 0,
                //     'credit' => $credit,
                //     'expansion' => 0,
                //     'remarks' => $rem
                // ]);
            }

            if ($totaloutput > 0) {
                array_push($jv_info[$jvno2], [
                    'acctcode' => '200 500-01',
                    'acctname' => 'EVAT - OUTPUT TAX',
                    'debit' => "-",
                    'credit' => $totaloutput != 0 ? number_format($totaloutput, 2) : '-',
                ]);

                // PS- LEGACY NOT EXECUTED
                // CRJjvEntry::create([
                //     'brcode' => $brcode,
                //     'bookcode' => $bookcode,
                //     'date1' => $date1,
                //     'date2' => $date2,
                //     'jvno' => $jvno2,
                //     'acctcode' => '200 500-01',
                //     'acctname' => 'EVAT - OUTPUT TAX',
                //     'debit' => 0,
                //     'credit' => $totaloutput,
                //     'expansion' => 0,
                //     'remarks' => $rem
                // ]);
            }

            if ($totaloutput > 0 || $totaldiscount > 0) {
                $debit = $totaldiscount + $total_vat_disc + $totaloutput;
                $credit = $totaldiscount + $total_vat_disc + $totaloutput;

                array_push($jv_info[$jvno2], [
                    'acctcode' => '',
                    'acctname' => 'TOTAL',
                    'debit' => $debit != 0 ? number_format($debit, 2) : '-',
                    'credit' => $credit != 0 ? number_format($credit, 2) : '-',
                ]);
            }

            ksort($jv_info);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error in computation: ' . $e->getMessage()], 500);
        }

        $header = [
            'jvno' => $jvno,
            'start_period' => $date1,
            'end_period' => $date2,
            'branch_details' => $branch,
            'other_branch_name' => $otherbrname,
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => "CASH RECEIPT JOURNAL - ORIGINAL",
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft' => '',
        ];

        // return $orsource_data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info, 'breakdown' => []]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('crj_' . $date1 . ".pdf");
    }

    public function lotGrossProfitComputation($details, &$totalgprcrypt, &$totalevat_crypt, &$totaloutput, &$totalgprlot, &$contyear)
    {
        $date1 = $details['date1'];
        $date2 = $details['date2'];
        $brcode = $details['brcode'];
        $areaid = $details['areaid'];
        $repyear = $details['repyear'];
        $dis_source = $details['dis_source'];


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
        $area = "";

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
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
                        $lot_data[$area]['subtotal'] = [
                            "col11" => $col11 != 0 ? number_format($col11, 2) : '-',
                            "col21" => $col21 != 0 ? number_format($col21, 2) : '-',
                            "col31" => $col31 != 0 ? number_format($col31, 2) : '-',
                            "col41" => $col41 != 0 ? number_format($col41, 2) : '-',
                            "col51" => $col51 != 0 ? number_format($col51, 2) : '-',
                            "col61" => $col61 != 0 ? number_format($col61, 2) : '-',
                            "col71" => $col71 != 0 ? number_format($col71, 2) : '-',
                            "col81" => $col81 != 0 ? number_format($col81, 2) : '-',
                            "col91" => $col91 != 0 ? number_format($col91, 2) : '-',
                            "col101" => $col101 != 0 ? number_format($col101, 2) : '-',
                            "colx1" => $colx1 != 0 ? number_format($colx1, 2) : '-'
                        ];

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                        $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $orsrc . ' - ' .  $areaname;
                }

                if (!isset($lot_data[$area]))
                    $lot_data[$area]['data'] = $lot_data[$area]['subtotal'] = array();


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

                // CASH
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->first();

                $cash = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);

                $rscount = CRJLotDetail::select('*')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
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
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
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

                // Discount
                $discyear1 = $discyear2 = $disc = 0;

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
                    ->get();

                if (count($rsornya) > 0) {
                    foreach ($rsornya as $rownya) {
                        $disgrp_orsrc = $rownya->orsource;
                        $disgrp_ornum = $rownya->ornumber;
                        $discyear1 = is_null($rownya->debit) ? 0 : round(floatval($rownya->debit), 2);
                        $discyear2 = is_null($rownya->credit) ? 0 : round(floatval($rownya->credit), 2);

                        $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                            $disc += $discyear1 - $discyear2;
                        }
                    }
                }

                // FP
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'fp')
                    ->where('contractyear', $contyear)
                    ->first();
                $fp = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);

                // DP
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'dp')
                    ->where('contractyear', $contyear)
                    ->first();
                $dp = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);

                // Installment
                $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'installment')
                    ->where('contractyear', $contyear)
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

                //-- Realization
                $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                //-- Output Tax
                $totaloutput += $cash_vat + $inst_vat;

                if ($contyear >= 1976) {
                    array_push($lot_data[$area]['data'], [
                        'contyear' => $contyear,
                        'col1' => $col1 != 0 ? number_format($col1, 2) : '-',
                        'col2' => $col2 != 0 ? number_format($col2, 2) : '-',
                        'col3' => $col3 != 0 ? number_format($col3, 2) : '-',
                        'col4' => $col4 != 0 ? number_format($col4, 2) : '-',
                        'col5' => $col5 != 0 ? number_format($col5, 2) : '-',
                        'col6' => $col6 != 0 ? number_format($col6, 2) : '-',
                        'col7' => $col7 != 0 ? number_format($col7, 2) : '-',
                        'col9a' => $col9a != 0 ? number_format($col9a, 2) : '-',
                        'coldisc' => $coldisc != 0 ? number_format($coldisc, 2) : '-',
                        'col8' => $col8 != 0 ? number_format($col8, 2) : '-',
                        'col9' => $col9 != 0 ? number_format($col9, 2) : '-',
                        'col10' => $col10 != 0 ? number_format($col10, 2) : '-'
                    ]);
                }

                $header++;
            }
        }

        $lot_data[$area]['subtotal'] = [
            "col11" => $col11 != 0 ? number_format($col11, 2) : '-',
            "col21" => $col21 != 0 ? number_format($col21, 2) : '-',
            "col31" => $col31 != 0 ? number_format($col31, 2) : '-',
            "col41" => $col41 != 0 ? number_format($col41, 2) : '-',
            "col51" => $col51 != 0 ? number_format($col51, 2) : '-',
            "col61" => $col61 != 0 ? number_format($col61, 2) : '-',
            "col71" => $col71 != 0 ? number_format($col71, 2) : '-',
            "col81" => $col81 != 0 ? number_format($col81, 2) : '-',
            "col91" => $col91 != 0 ? number_format($col91, 2) : '-',
            "col101" => $col101 != 0 ? number_format($col101, 2) : '-',
            "colx1" => $colx1 != 0 ? number_format($colx1, 2) : '-'
        ];

        $lot_data['grand_total'] = [
            "gcol11" => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
            "gcol21" => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
            "gcol31" => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
            "gcol41" => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
            "gcol51" => $gcol51 != 0 ? number_format($gcol51, 2) : '-',
            "gcol61" => $gcol61 != 0 ? number_format($gcol61, 2) : '-',
            "gcol71" => $gcol71 != 0 ? number_format($gcol71, 2) : '-',
            "gcol81" => $gcol81 != 0 ? number_format($gcol81, 2) : '-',
            "gcol91" => $gcol91 != 0 ? number_format($gcol91, 2) : '-',
            "gcol101" => $gcol101 != 0 ? number_format($gcol101, 2) : '-',
            "gcolx1" => $gcolx1 != 0 ? number_format($gcolx1, 2) : '-'
        ];

        return $lot_data;
    }

    public function planAndPlusGrossProfitComputation($data, &$contyear, &$total_vat_plan, &$totaloutput, &$totalgprplan)
    {
        $brcode = $data['brcode'];
        $areaid = $data['areaid'];
        $date1 = $data['date1'];
        $date2 = $data['date2'];
        $repyear = $data['repyear'];
        $dis_source = $data['dis_source'];

        //-- Gross profit computation - PLAN
        $plan_data = [];
        $plan_data['data'] = [];
        $plan_data['summary'] = [];
        $plus_data = [];
        $plus_data['data'] = [];
        $plus_data['summary'] = [];
        $plan_plus_data = [];

        $disyr = date("Y");
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;

        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        // Ensure 'data' key exists for plan_data and plus_data
        if (!isset($plan_data['data']) || !is_array($plan_data['data'])) {
            $plan_data['data'] = [];
        }
        if (!isset($plus_data['data']) || !is_array($plus_data['data'])) {
            $plus_data['data'] = [];
        }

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

            // CASH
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

            // DP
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

            // FP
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

            // MI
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
                $inst_gpr = $gpr_triv;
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

                //-- Realization
                if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                else  $totalgprplan += $inst_profit;
                //-- Output Tax
                $totaloutput += $cash_vat + $inst_vat;

                if ($yr >= 1976) {
                    $plan_data['data'] = [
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

        if (count($plan_data['data']) > 0) {
            $plan_data['subtotal'] = [
                "col11" => $col11,
                "col21" => $col21,
                "col31" => $col31,
                "col41" => $col41,
                "col51" => $col51,
                "col61" => $col61,
                "col71" => $col71,
                "col81" => $col81,
                "col91" => $col91,
                "col101" => $col101
            ];
        }


        /*
        PLUS COMPUTATION
        */
        $plus_data = [];
        $disyr = date("Y");
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;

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

            // Cash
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

            // DP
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

            // FP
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

                //-- Realization
                if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                else  $totalgprplan += $inst_profit;
                //-- Output Tax
                $totaloutput += $cash_vat + $inst_vat;

                if ($yr >= 1976) {
                    $plus_data['data'] = [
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

        if (count($plus_data) > 0) {
            $plus_data['subtotal'] = [
                "col11" => $col11,
                "col21" => $col21,
                "col31" => $col31,
                "col41" => $col41,
                "col51" => $col51,
                "col61" => $col61,
                "col71" => $col71,
                "col81" => $col81,
                "col91" => $col91,
                "col101" => $col101
            ];
        }

        if (
            isset($plan_data['data']) && is_array($plan_data['data']) && count($plan_data['data']) > 0 ||
            isset($plus_data['data']) && is_array($plus_data['data']) && count($plus_data['data']) > 0
        ) {
            $plan_plus_data['grandtotal'] = [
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

        if (!isset($plan_data['data']) || count($plan_data['data']) == 0 || !isset($plus_data['data']) || count($plus_data['data']) == 0) {
            return [];
        }

        $plan_plus_data[] = [
            'plan' => $plan_data,
            'plus' => $plus_data
        ];

        return $plan_plus_data;
    }

    public function discountComputation($data, &$contyear, &$total_vat_disc, &$totaldiscount)
    {
        $brcode = $data['brcode'];
        $areaid = $data['areaid'];
        $date1 = $data['date1'];
        $date2 = $data['date2'];
        $repyear = $data['repyear'];
        $dis_source = $data['dis_source'];

        $discount_data = array();
        $discount_data['grand_total'] = array();

        // DISCOUNTS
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
                    ->where('bookcode', '<>', $brcode);
            })
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $area = "";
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

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        array_push($discount_data[$area]['subtotal'], [
                            "col11" => $col11 != 0 ? number_format($col11, 2) : '-',
                            "col21" => $col21 != 0 ? number_format($col21, 2) : '-',
                            "col31" => $col31 != 0 ? number_format($col31, 2) : '-',
                            "col41" => $col41 != 0 ? number_format($col41, 2) : '-',
                            "col51" => $col51 != 0 ? number_format($col51, 2) : '-'
                        ]);

                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area =  $areaid . " - " . $areaname;
                }

                if (!isset($discount_data[$area]))
                    $discount_data[$area]['data'] = $discount_data[$area]['subtotal'] = array();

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

                $discyear1 = $discyear2 = $discyear = 0;

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->where('brcode', $brcode)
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

                    array_push($discount_data[$area]['data'], [
                        'contyear' => $contyear,
                        'col1' => $col1 != 0 ? number_format($col1, 2) : '-',
                        'col2' => $col2 != 0 ? number_format($col2, 2) : '-',
                        'col3' => $col3 != 0 ? number_format($col3, 2) : '-',
                        'col4' => $col4 != 0 ? number_format($col4, 2) : '-',
                        'col5' => $col5 != 0 ? number_format($col5, 2) : '-',
                        'col6' => $col6 != 0 ? number_format($col6, 2) : '-'
                    ]);

                    $header++;
                }
            }
        }

        if ($printba != "no") {
            $discount_data[$area]['subtotal'] = [
                "col11" => $col11 != 0 ? number_format($col11, 2) : '-',
                "col21" => $col21 != 0 ? number_format($col21, 2) : '-',
                "col31" => $col31 != 0 ? number_format($col31, 2) : '-',
                "col41" => $col41 != 0 ? number_format($col41, 2) : '-',
                "col51" => $col51 != 0 ? number_format($col51, 2) : '-'
            ];

            $discount_data['grand_total'] = [
                "gcol11" => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
                "gcol21" => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
                "gcol31" => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
                "gcol41" => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
                "gcol51" => $gcol51 != 0 ? number_format($gcol51, 2) : '-'
            ];
        }

        return $discount_data;
    }
}
