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
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class CRJPrinting11Ctrl extends Controller
{
    private DBConfigCtrl $db_conn;
    private CashReceiptsJournalHelpers $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
        $this->db_conn = new DBConfigCtrl();
    }

    public function CRJPrinting11($company_code, $brcode, $start_period, $end_period, $UserId)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $total_vat_plan = 0;
        $granddr = $grandcr = 0;
        $crjdata = $newcoa = $jv1arrdetails = array();
        $total_vat_disc = $total_vat_disc1 = $total_vat_disc2 = 0;

        $db1 = "IARS";
        if ($brcode == "001") {
            return response()->json(['message' => 'Error: Head Office?'], 400);
        }

        if ($brcode != "018")
            $db1 = "IARS_" . $brcode;
        if (empty($company_code)) $company_code = 'xxx';

        // CRYPTS AND ENTOMBMENTS 09192018
        $rsltype = DB::table($db1 . '.dbo.tLots')
            ->selectRaw('RTRIM(AreaId) as AreaId, RTRIM(LotType) as LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->distinct()
            ->get();

        $jvno = date("Y-m", strtotime($start_period));
        $repyear = date("Y", strtotime($end_period));

        $totaloutput = 0;
        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaldiscount = 0;
        $totalgprcrypt = 0;
        $totalevat_crypt = 0;
        $totaldisc_crypt = 0;
        $totalgprentomb = 0; // 09192018
        $totaldisc_entomb = 0; // 09192018
        $totalevat_entomb = 0; // 09192018
        $totalevat_plan = 0; // 09192018

        $rem = (string) trim($UserId) . " [" . date("mdYHi") . "]";

        // CRJ DATA
        $rs = CRJHead::select(
            'uid',
            'payee',
            'ordate',
            'amount',
            'orsource',
            'ornumber',
            'orstatus',
            'contractnumber',
        )
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->get();

        if (count($rs) <= 0) {
            return response()->json(['message' => 'Cash Receipt Journal is not found.'], 404);
        }

        // ACCOUNT CODES
        $rscoa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '!=', '100 200-01')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (!$rscoa) {
            return response()->json(['message' => 'Error: No account codes found.'], 400);
        }

        foreach ($rscoa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = $row['acctname'];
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

        $detailpri = 0;
        $detailint = 0;
        $detaildr = 0;
        $detailcr = 0;

        // LOOP THROUGH CRJ DATA
        foreach ($rs as $row) {
            $uid = $row['uid'];
            $orsource = $row['orsource'];
            $ornumber = $row['ornumber'];
            $amount = floatval($row['amount']);
            $orstatus = trim($row['orstatus']);
            $contnumber = trim($row['contractnumber']);
            $payee = ucwords(strtolower($row['payee']));
            $ordate = substr($row['ordate'], 0, 10);

            // RESET
            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            // CHECK IF CONTRACT IS EPI
            $epi = SJHead::select('epi')
                ->where('contno', $contnumber)
                ->where('brcode', $brcode)
                ->where('epi', 1)
                ->first();

            $lot_type = (!empty($epi)) ? "epi" : "";

            // CHECK IF LOT OR ANYTHING ELSE 09192018
            if ($lot_type != "epi") {

                $rs_lot_type = CRJLotDetail::select('AreaId')
                    ->where('headuid', $uid)
                    ->first();

                if (!empty($rs_lot_type)) {
                    $my_areaid = trim($rs_lot_type->AreaId);

                    foreach ($rsltype as $val) {
                        $comp_areaid = trim($val->AreaId);
                        $comp_type = strtolower(trim($val->LotType));

                        if ($comp_areaid == $my_areaid) {
                            $lot_type = $comp_type;
                            break;
                        }
                    }
                }

                // 2025-09-29 CHECKING EPI TAG FROM TLOTS
                $check_epi_tag = DB::table($db1 . '.dbo.tLots')
                    ->where('AreaId', $my_areaid)
                    ->where('LotType', 'epi')
                    ->first();

                $lot_type = ($lot_type == "" && !empty($check_epi_tag)) ? "epi" : $lot_type;
            }

            $rs1 = CRJHead::select('uid')
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('brcode', $brcode)
                ->where('uid', $uid)
                ->first();

            if (!empty($rs1)) {
                // LOTS
                $rs2 = CRJLot::select('paytype', 'principal', 'interest', 'vat')
                    ->where('paytype', '<>', 'reserve')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($rs2) > 0) {

                    foreach ($rs2 as $row2) {
                        array_push($coltype, $row2['paytype']);
                        if (floatval($row2['principal']) == 0) $p1 = "-";
                        else $p1 = number_format($row2['principal'], 2);
                        if (floatval($row2['interest']) == 0) $p2 = "-";
                        else $p2 = number_format($row2['interest'], 2);
                        if (floatval($row2['vat']) == 0) $p3 = "-";
                        else $p3 = number_format($row2['vat'], 2);

                        $detailpri += floatval($row2['principal']);
                        $detailint += floatval($row2['interest']);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                // SUNDRIES
                $rs3 = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($rs3) > 0) {
                    foreach ($rs3 as $row3) {
                        $dis_acde = trim($row3['acctcode']);
                        $dis_debit = floatval($row3['debit']);
                        $dis_credit = floatval($row3['credit']);
                        $granddr += $dis_debit;
                        $grandcr += $dis_credit;
                        $detaildr += $dis_debit;
                        $detailcr += $dis_credit;

                        array_push($acctcode, $row3['acctcode']);

                        if (floatval($row3['debit']) == 0) $p1 = "-";
                        else $p1 = number_format($row3['debit'], 2);
                        if (floatval($row3['credit']) == 0) $p2 = "-";
                        else $p2 = number_format($row3['credit'], 2);
                        if (floatval($row3['vat']) == 0) $p3 = "-";
                        else $p3 = number_format($row3['vat'], 2);

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

                        for ($i = 0; $i < count($newcoa); $i++) {
                            $comp_acde = trim($newcoa[$i]['acctcode']);
                            if ($comp_acde == $dis_acde) {
                                $newdr = floatval(str_replace(",", "", $newcoa[$i]['debit'])) + $dis_debit;
                                $newcr = floatval(str_replace(",", "", $newcoa[$i]['credit'])) + $dis_credit;
                                break;
                            }
                        }
                    }
                }
            }

            // 09192018
            array_push($crjdata,  [
                'brcode' => $brcode,
                'orsrc' => $orsource,
                'ordate' => $ordate,
                'ornum' => $ornumber,
                'contnum' => $contnumber,
                'payee' => trim($payee),
                'amount' => (float) $amount,
                'paytype' => $coltype,
                'principal' => $principal,
                'interest' => $interest,
                'acctcode' => $acctcode,
                'debit' => $debit,
                'credit' => $credit,
                'uid' => $uid,
                'orstatus' => $orstatus,
                'intvat' => $intvat,
                'sunvat' => $sunvat,
                'ltype' => $lot_type
            ]);
        }

        // BRANCH
        $rsbr = $this->helpers->getBranch($brcode);

        $or_source_data = array();
        $orsource_data = array();

        // OR SOURCES
        $orsrcs = CRJHead::where('brcode', $brcode)
            ->whereBetween('ordate', [$start_period, $end_period])
            ->orderBy('orsource')
            ->distinct()
            ->pluck('orsource');

        foreach ($orsrcs as $orsource) {
            $dis_source = trim($orsource);
            $dis_srcname = "";

            $srcname = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->first();

            if (!empty($srcname)) {
                $dis_srcname = is_null($srcname->sourcename) ? ""
                    : strtoupper(trim($srcname->sourcename));
            }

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

            // ORIGINAL LOTS STARTS
            foreach ($crjdata as $row) {
                if (trim($row['orsrc']) == $dis_source) {

                    $dis_acde = $row['acctcode'];
                    $dis_evat = 0;

                    if (trim($row['orstatus']) == "CANCELLED") $contnumprint = $row['orstatus'];
                    else $contnumprint = $row['contnum'];

                    $dis_ltype = trim($row["ltype"]); // 09192018

                    foreach ($row['intvat'] as $x1) {
                        $dis_evat += floatval($x1);
                        $grandevat += floatval($x1);
                    }
                    foreach ($row['sunvat'] as $x1) {
                        $dis_evat += floatval($x1);
                        $grandevat += floatval($x1);
                    }

                    if ($dis_evat == 0) $myevat = 0;
                    else $myevat = $dis_evat;

                    array_push($or_source_data, [
                        'ordate' => $row['ordate'],
                        'ornum' => $row['ornum'],
                        'contnum' => $contnumprint,
                        'payee' => $row['payee'],
                        'paytype' => $row['paytype'],
                        'principal' => $row['principal'],
                        'intvat' => $row['interest'],
                        'acctcode' => $row['acctcode'],
                        'debit' => $row['debit'],
                        'credit' => $row['credit'],
                        'evat' => $myevat != 0 ? number_format($myevat, 2) : "-",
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

            // BOOK ENTRIES --------------------------------------------------------
            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotal_crypt = 0;
            $sumtotal_epi_crypt = 0;
            $sumtotal_entomb = 0;
            $sumtotal_icrypt = 0;
            $sumtotal_epi_icrypt = 0;
            $sumtotal_ientomb = 0;
            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($crjdata as $suma) {

                if (trim($suma["orsrc"]) == $dis_source) {
                    $dis_ltype = trim($suma["ltype"]); // 09192018

                    foreach ($suma['principal'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalprin += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalprin += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($suma['interest'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($suma['intvat'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte -= floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte -= floatval(str_replace(",", "", $x1));
                        $sumtotalvat += floatval(str_replace(",", "", $x1));
                    }
                    for ($h = 0; $h < count($suma['acctcode']); $h++) {
                        $suma_acde = trim($suma['acctcode'][$h]);
                        $suma_dr =  floatval(str_replace(",", "", $suma['debit'][$h]));
                        $suma_cr =  floatval(str_replace(",", "", $suma['credit'][$h]));
                        $suma_vat = floatval(str_replace(",", "", $suma['sunvat'][$h]));
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        // added evat sundries entry to total evat summary
                        if ($suma_acde == '200 500-01') {
                            $sumtotalvat += $suma_cr;
                        }

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);

                            if ($comp_acde == $suma_acde) {
                                $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
                                $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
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
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin + $sumtotal_entomb;
                if ($comp_acde == "100 200-04") $nc["credit"] = $sumtotal_crypt; // 09192018
                if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotal_epi_crypt;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte + $sumtotal_ientomb;
                if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotal_icrypt + $sumtotal_epi_icrypt;
            }

            $acde = array();
            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }

            array_multisort($acde, SORT_ASC, $newcoa);

            // INITIALIZE
            $accounts = $accounts_data = $summary_accounts = array();
            if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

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
                        'pdr' => $pdr != 0 ? number_format($pdr, 2) : '-',
                        'pcr' => $pcr != 0 ? number_format($pcr, 2) : '-',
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

            // STARTS
            $gpc = array();
            $lot_details = $plan_details = $plus_details = $discount_details = array();

            if ($company_code != "xxx") {
                $computation_data = [
                    'jvno' => $jvno,
                    'brcode' => $brcode,
                    'repyear' => $repyear,
                    'rsltype' => $rsltype,
                    'dis_source' => $dis_source,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                ];

                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = $this->lotGrossProfitComputation($computation_data,  $contyear, $totalgprcrypt, $totaloutput, $totalgprlot, $totalevat_crypt, $jv1arrdetails);
                $computation_data['contyear'] = $contyear;

                // GROSS PROFIT COMPUTATION - PLAN
                $plan_details = $this->planGrossProfitComputation($computation_data, $totalevat_plan, $totalgprplan, $jv1arrdetails);

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $plus_details = $this->plusGrossProfitComputation($computation_data, $totalgprplan, $totalevat_plan, $jv1arrdetails);

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $discount_details = $this->discountGrossProfitComputation($computation_data, $totaldiscount, $total_vat_disc1, $total_vat_disc, $totaldisc_crypt);

                $gpc = [
                    'lots' => $lot_details ?? [],
                    'plan' => $plan_details ?? [],
                    'plus' => $plus_details ?? [],
                    'disc' => $discount_details ?? [],
                ];
            }

            $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
            $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
            $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;
        }


        try {
            DB::beginTransaction();

            // JV DATA LAYOUT AND CREATION
            if (
                $totalgprlot > 0 || $totalgprplan > 0 ||
                $totalgprcrypt > 0 || $totalgprentomb > 0 ||
                $totaloutput > 0 || $totaldiscount > 0
            ) {

                $jvno1 = $jvno . "-01";
                $jvno2 = $jvno . "-03";

                $jv_info[$jvno1] = $jv_info[$jvno2] = array();

                //-- JV #1 = Realization of GPR
                CRJjvEntry::where('brcode', $brcode)
                    ->where('date1', $start_period)
                    ->where('date2', $end_period)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 0)
                    ->delete();

                $jvno1 = $jvno . "-01";

                if ($totalgprlot > 0) {
                    $debit = $totalgprlot + $totalgprentomb;

                    array_push($jv_info[$jvno1], [
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $debit != 0 ? number_format($debit, 2) : '-',
                        'credit' => "-",
                    ]);

                    CRJjvEntry::create([
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno1,
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' =>  $debit,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $rem
                    ]);
                }

                if ($totalgprcrypt > 0) {
                    array_push($jv_info[$jvno1], [
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $totalgprcrypt != 0 ? number_format($totalgprcrypt, 2) : '-',
                        'credit' => "-",
                    ]);

                    CRJjvEntry::create([
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno1,
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $totalgprcrypt,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $rem
                    ]);
                }

                if ($totalgprlot > 0 || $totalgprplan > 0 || $totalgprcrypt > 0) {
                    if ($totalgprlot > 0) {
                        $credit = $totalgprlot + $totalgprentomb;
                        array_push($jv_info[$jvno1], [
                            'acctcode' => '400 100-09',
                            'acctname' => 'REALIZED GROSS PROFIT - LOT',
                            'debit' => "-",
                            'credit' => $credit != 0 ? number_format($credit, 2) : '-',
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-09',
                            'acctname' => 'REALIZED GROSS PROFIT - LOT',
                            'debit' => 0,
                            'credit' => $credit,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }

                    if ($totalgprcrypt > 0) {
                        array_push($jv_info[$jvno1], [
                            'acctcode' => '400 100-10',
                            'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                            'debit' => "-",
                            'credit' => $totalgprcrypt != 0 ? number_format($totalgprcrypt, 2) : '-',
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-10',
                            'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                            'debit' => 0,
                            'credit' => $totalgprcrypt,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }

                    if ($totalgprplan > 0) {
                        array_push($jv_info[$jvno1], [
                            'acctcode' => '400 100-11',
                            'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                            'debit' => "-",
                            'credit' => $totalgprplan != 0 ? number_format($totalgprplan, 2) : '-',
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-11',
                            'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                            'debit' => 0,
                            'credit' => $totalgprplan,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }

                    $tdebit = $totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan;
                    $tcredit = $totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan;

                    array_push($jv_info[$jvno1], [
                        'acctcode' => '',
                        'acctname' => 'TOTAL',
                        'debit' => $tdebit != 0 ? number_format($tdebit, 2) : '-',
                        'credit' => $tcredit != 0 ? number_format($tcredit, 2) : '-',
                    ]);
                }

                // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
                if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0 || $totalevat_crypt > 0) {
                    $total_ugp_crypt = $totaldisc_crypt + $total_vat_disc1 + $totalevat_crypt;
                    $total_ugp_entomb = $totaldisc_entomb + $total_vat_disc2 + $totalevat_entomb;
                    $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput + $total_ugp_entomb;
                    $total_ugp_plan = $totalevat_plan;

                    if ($total_ugp_lot > 0) {
                        array_push($jv_info[$jvno2], [
                            'acctcode' => '200 400-01',
                            'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                            'debit' => $total_ugp_lot != 0 ? number_format($total_ugp_lot, 2) : '-',
                            'credit' => "-",
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-01',
                            'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                            'debit' => $total_ugp_lot,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }

                    if ($total_ugp_crypt > 0) {
                        array_push($jv_info[$jvno2], [
                            'acctcode' => '200 400-04',
                            'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                            'debit' => $total_ugp_crypt != 0 ? number_format($total_ugp_crypt, 2) : '-',
                            'credit' => "-",
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-04',
                            'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                            'debit' => $total_ugp_crypt,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }

                    if ($total_ugp_plan > 0) {
                        array_push($jv_info[$jvno2], [
                            'acctcode' => '200 400-02',
                            'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                            'debit' => $total_ugp_plan != 0 ? number_format($total_ugp_plan, 2) : '-',
                            'credit' => "-",
                        ]);

                        CRJjvEntry::create([
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'start_period' => $start_period,
                            'end_period' => $end_period,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-02',
                            'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                            'debit' => $total_ugp_plan,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem
                        ]);
                    }
                }

                $dis_totaldiscount = $totaldiscount + $totaldisc_crypt + $totaldisc_entomb;

                if ($dis_totaldiscount > 0) {
                    $credit = $dis_totaldiscount + $total_vat_disc + $total_vat_disc1;

                    array_push($jv_info[$jvno2], [
                        'acctcode' => '502 210',
                        'acctname' => 'REBATES AND DISCOUNTS',
                        'debit' => "-",
                        'credit' => $credit != 0 ? number_format($credit, 2) : '-',
                    ]);

                    CRJjvEntry::create([
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno2,
                        'acctcode' => '502 210',
                        'acctname' => 'REBATES AND DISCOUNTS',
                        'debit' => 0,
                        'credit' => $credit,
                        'expansion' => 0,
                        'remarks' => $rem
                    ]);
                }

                $dis_totaloutput = $totaloutput + $totalevat_crypt + $totalevat_entomb + $totalevat_plan;

                if ($dis_totaloutput > 0) {
                    array_push($jv_info[$jvno2], [
                        'acctcode' => '200 500-01',
                        'acctname' => 'EVAT - OUTPUT TAX',
                        'debit' => "-",
                        'credit' => $dis_totaloutput != 0 ? number_format($dis_totaloutput, 2) : '-',
                    ]);

                    CRJjvEntry::create([
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno2,
                        'acctcode' => '200 500-01',
                        'acctname' => 'EVAT - OUTPUT TAX',
                        'debit' => 0,
                        'credit' => $dis_totaloutput,
                        'expansion' => 0,
                        'remarks' => $rem
                    ]);
                }

                if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0) {
                    $tdebit = $dis_totaldiscount + $total_vat_disc + $total_vat_disc1 + $dis_totaloutput;
                    $tcredit = $dis_totaldiscount + $total_vat_disc + $total_vat_disc1 + $dis_totaloutput;

                    array_push($jv_info[$jvno2], [
                        'acctcode' => '',
                        'acctname' => 'TOTAL',
                        'debit' => $tdebit != 0 ? number_format($tdebit, 2) : '-',
                        'credit' => $tcredit != 0 ? number_format($tcredit, 2) : '-',
                    ]);
                }
            }

            ksort($jv_info);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error processing JV #1: ' . $e->getMessage()], 500);
        }

        // BREAKDOWN STARTS
        $breakdown = array();

        if (count($jv1arrdetails) > 0) {
            sort($jv1arrdetails);
            $txonlot = $txonplan = 0;

            foreach ($jv1arrdetails as $row) {
                $xcontyear = $row["contyear"];
                $xonlot = +$row["onlot"];
                $xonplan = +$row["onplan"];
                $txonlot += +$xonlot;
                $txonplan += +$xonplan;

                if ($xonlot <= 0) $xonlot = 0;
                if ($xonplan <= 0) $xonplan = 0;

                array_push($breakdown, [
                    'xcontyear' => $xcontyear,
                    'xonlot' => $xonlot != 0 ? number_format($xonlot, 2) : '-',
                    'xonplan' => $xonplan != 0 ? number_format($xonplan, 2) : '-',
                ]);
            }

            // TOTAL
            array_push($breakdown, [
                'xcontyear' => 'TOTAL',
                'xonlot' => $txonlot != 0 ? number_format($txonlot, 2) : '-',
                'xonplan' => $txonplan != 0 ? number_format($txonplan, 2) : '-',
            ]);
        }

        $header = [
            'draft' => '',
            'jvno' => $jvno1,
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => "CASH RECEIPT JOURNAL - LOTS",
            'branch_details' => $rsbr['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period' => 'Covered Period ' . date('F Y', strtotime($start_period)),
        ];

        // return ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info, 'breakdown' => $breakdown];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'breakdown' => $breakdown, 'jv_info' => $jv_info]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function getTotalPayType($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, $paytype)
    {
        // CASH, FP, DOWNPAYMENT, INSTALLMENT
        $rstotal = CRJLotDetail::selectRaw('SUM(principal) as total')
            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                $query->select('uid')
                    ->from('fin_tbl_crjhead')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->whereBetween('ordate', [$start_period, $end_period]);
            })
            ->where('contractyear', $contyear)
            ->where('orsource', $orsource)
            ->where('paytype', $paytype)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->first();

        return $rstotal->total ?? 0;
    }

    // GROSS PROFIT COMPUTATION - LOT
    public function lotGrossProfitComputation($data,  &$contyear, &$totalgprcrypt, &$totaloutput, &$totalgprlot, &$totalevat_crypt, &$jv1arrdetails)
    {
        $brcode = $data['brcode'];
        $repyear = $data['repyear'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];
        $rsltype = $data['rsltype'];

        $gpr_lot_data = array();
        $header = 0;

        $prevorsrc = "";
        $prevareaid = "";
        $area = "";
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $cashlot = 0;

        $rs = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjlot_detail.areaid', '<>', '0029')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        foreach ($rs as $row) {
            $orsource = trim($row['orsource']);

            if ($orsource == $dis_source) {
                $contyear = $row['contractyear'];
                $areaid = trim($row['areaid']);
                $areaname = trim($row['areaname']);

                $gpr = 0.5;
                $devcost = 3000;
                $dis_ltype = "lot";
                $disc = $cashlot = $cash = $fp = $dp = $inst = 0;

                //-- 09192018
                foreach ($rsltype as $reco) {
                    $comp_areaid = trim($reco->AreaId);
                    $comp_type = strtolower(trim($reco->LotType));
                    if ($comp_areaid == $areaid) {
                        $dis_ltype = $comp_type;
                        break;
                    }
                }

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        $gpr_lot_data[$area]['subtotal'] =  [
                            'col11' => $col11 != 0 ? number_format($col11, 2) : "-",
                            'col21' => $col21 != 0 ? number_format($col21, 2) : "-",
                            'col31' => $col31 != 0 ? number_format($col31, 2) : "-",
                            'col41' => $col41 != 0 ? number_format($col41, 2) : "-",
                            'col51' => $col51 != 0 ? number_format($col51, 2) : "-",
                            'col61' => $col61 != 0 ? number_format($col61, 2) : "-",
                            'col71' => $col71 != 0 ? number_format($col71, 2) : "-",
                            'col91' => $col91 != 0 ? number_format($col91, 2) : "-",
                            'colx1' => $colx1 != 0 ? number_format($colx1, 2) : "-",
                            'col81' => $col81 != 0 ? number_format($col81, 2) : "-",
                            'col101' => $col101 != 0 ? number_format($col101, 2) : "-",
                        ];

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                        $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsource) $prevorsrc = $orsource;
                    $area = $areaid . ' - ' . $areaname;
                }

                $gprdevcost = [
                    'brcode' => $brcode,
                    'areaid' => $areaid,
                    'contyear' => $contyear,
                    'repyear' => $repyear
                ];

                // GPR AND DEVCOST
                $this->getGPRAndDevCostByAreaId($gprdevcost, $gpr, $devcost);

                if (!isset($gpr_lot_data[$area]))
                    $gpr_lot_data[$area]['data'] = $gpr_lot_data[$area]['subtotal'] = array();

                // CASH
                $cash = $this->getTotalPayType($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'principal');

                $rscount = CRJLotDetail::select('lotid', 'lotprice', 'principal')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->get();

                foreach ($rscount as $rslote) {
                    $dis_lotid = explode(0, $rslote['lotid']);

                    if (count($dis_lotid) > 3) {
                        $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                        $perlot50 = round(floatval($rslote['lotprice']) * 0.775, 2);
                        $perdisc = round(floatval($rslote['principal']) / $pernolots, 2);
                        $perprin = round(floatval($rslote['principal']), 2);

                        // BUTAL
                        if ($perdisc < $perlot50) {
                            $perlot1 = floatval($rslote['lotprice']) - 15000;

                            for ($i = 1; $i <= $pernolots; $i++) {
                                $est1 = $perlot1 * $i;
                                $est2 = round(floatval($rslote['lotprice']), 2) * $i;
                                if ($perprin >= $est1 && $perprin <= $est2) {
                                    $cashlot += $i;
                                    break;
                                }
                            }
                        } else  $cashlot += $pernolots;
                    } else $cashlot++;
                }

                $rscount = CRJLotDetail::selectRaw('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cashlot1 = is_null($rscount->total1) ? 0 : intval($rscount->total1);
                $cashlot2 = is_null($rscount->total2) ? 0 : intval($rscount->total2);
                $cashlot3 = is_null($rscount->total3) ? 0 : intval($rscount->total3);

                // GATHER PCF AMOUT FROM SJ
                /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$start_period' AND '$end_period')";
                $rssj = $dbcon->execute($sql);
                $cash_pcf = is_null($rssj->fields['tpcf'])?0:floatval($rssj->fields['tpcf']),2);
                $rssj = null;
                 **/

                $cash_pcf = round($cash * 0.1, 2);
                /**uncomment, 03-23-2022**/
                if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                /**uncomment, 03-23-2022**/
                $cash_vat = $cash - $cash / 1.12;
                $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                // DISCOUNT
                $discyear1 = 0;
                $discyear2 = 0;
                $disc = 0;

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($rsornya) > 0) {
                    foreach ($rsornya as $rownya) {
                        $disgrp_orsrc = $rownya['orsource'];
                        $disgrp_ornum = $rownya['ornumber'];
                        $discyear1 = is_null($rownya['debit']) ? 0 : round(floatval($rownya['debit']), 2);
                        $discyear2 = is_null($rownya['credit']) ? 0 : round(floatval($rownya['credit']), 2);

                        $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (
                            trim($rstotalnya->areaid) == trim($areaid) &&
                            intval($rstotalnya->contractyear) == $contyear
                        ) {
                            $disc += $discyear1 - $discyear2;
                        }
                    }
                }

                // FINANCIAL POSITION
                $fp = $this->getTotalPayType($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'fp');
                // DOWNPAYMENT
                $dp = $this->getTotalPayType($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'dp');
                // INSTALLMENT
                $inst = $this->getTotalPayType($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'installment');


                $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                $col1 = $cash == 0 ? 0 : round($cash, 2);
                $col2 = ($cash_pcf + $cash_vat) <= 0 ? 0 : round($cash_pcf + $cash_vat, 2);
                $col3 = $cash_dev == 0 ? 0 : round($cash_dev, 2);
                $col4 = $cash_grossprofit == 0 ? 0 : round($cash_grossprofit, 2);
                $col5 = $dp == 0 ? 0 : round($dp, 2);
                $col6 = $fp == 0 ? 0 : round($fp, 2);
                $col7 = $inst == 0 ? 0 : round($inst, 2);
                $col8 = ($inst_pcf + $inst_vat) == 0 ? 0 : round($inst_pcf + $inst_vat, 2);
                $col9a = ($dp + $fp + $inst) == 0 ? 0 : round($dp + $fp + $inst, 2);
                $coldisc = $disc == 0 ? 0 : round($disc, 2);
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
                if ($dis_ltype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit; // 09192018
                if ($dis_ltype == "crypt") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                if ($dis_ltype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                //-- Output Tax
                if ($dis_ltype == "lot") $totaloutput += $cash_vat + $inst_vat; // 09192018
                if ($dis_ltype == "crypt") $totalevat_crypt += $cash_vat + $inst_vat; // 09192018
                if ($dis_ltype == "entombment") $totaloutput += $cash_vat + $inst_vat; // 09192018


                if ($contyear >= 1976) {
                    if (count($jv1arrdetails) == 0) {
                        array_push($jv1arrdetails, [
                            'contyear' => $contyear,
                            'onlot' => $cash_grossprofit + $inst_grossprofit,
                            'onplan' => 0
                        ]);
                    } else {
                        $jv_exist = "no";

                        foreach ($jv1arrdetails as &$chk) {
                            if (trim($chk['contyear']) == $contyear) {
                                $chk['onlot'] += ($cash_grossprofit + $inst_grossprofit);
                                $jv_exist = "yes";
                            }
                        }

                        if ($jv_exist == "no") {
                            array_push($jv1arrdetails,  [
                                'contyear' => $contyear,
                                'onlot' => $cash_grossprofit + $inst_grossprofit,
                                'onplan' => 0
                            ]);
                        }
                    }

                    array_push($gpr_lot_data[$area]['data'], [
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
                        'col10' => $col10 != 0 ? number_format($col10, 2) : '-',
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
            $grand_total = [
                'gcol21' => $gcol21 > 0 ? number_format($gcol21, 2) : "-",
                'gcol31' => $gcol31 > 0 ? number_format($gcol31, 2) : "-",
                'gcol41' => $gcol41 > 0 ? number_format($gcol41, 2) : "-",
                'gcol51' => $gcol51 > 0 ? number_format($gcol51, 2) : "-",
                'gcol61' => $gcol61 > 0 ? number_format($gcol61, 2) : "-",
                'gcol71' => $gcol71 > 0 ? number_format($gcol71, 2) : "-",
                'gcol91' => $gcol91 > 0 ? number_format($gcol91, 2) : "-",
                'gcolx1' => $gcolx1 > 0 ? number_format($gcolx1, 2) : "-",
                'gcol81' => $gcol81 > 0 ? number_format($gcol81, 2) : "-",
            ];

            $gpr_lot_data['grand_total'] =  $grand_total;
        }

        return $gpr_lot_data;
    }

    // GROSS PROFIT COMPUTATION - PLAN (TRIVANTAGE)
    public function planGrossProfitComputation($data, &$totalevat_plan, &$totalgprplan, &$jv1arrdetails)
    {
        // INITIALIZE
        $brcode = $data['brcode'];
        $repyear = $data['repyear'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];
        $contyear = $data['contyear'];

        $plan_gpr_data = array();
        $disyr = date("Y");

        $totalevat_plan = 0;
        $totalgprplan = 0;

        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = 0;
        $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        $gprdevcost = [
            'brcode' => $brcode,
            'repyear' => $repyear,
            'contyear' => $contyear
        ];

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gprdevcost['yr'] = $yr;
            $gpr_triv = 0.5;
            $devcost_triv = 3000;

            // GET GPR DEVCOST OF TRIVANTAGE
            $this->getGPRAndDevCostByAreaName($gprdevcost, 'TRIVANTAGE', $gpr_triv, $devcost_triv);

            $totaldr1 = $totalcr1 = 0;
            $totaldr2 = $totalcr2 = 0;
            $totaldr3 = $totalcr3 = 0;
            $totaldr4 = $totalcr4 = 0;

            $data = [
                'yr' => $yr,
                'brcode' => $brcode,
                'dis_source' => $dis_source,
                'start_period' => $start_period,
                'end_period' => $end_period
            ];

            if (!isset($plan_gpr_data))
                $plan_gpr_data['data'] = $plan_gpr_data['subtotal'] = array();

            // CASH
            $this->getTotalDrCr($data, 'cash', $totaldr1, $totalcr1);
            // DOWNPAYMENT
            $this->getTotalDrCr($data, 'dp', $totaldr2, $totalcr2);
            // FINANCIAL POSITION
            $this->getTotalDrCr($data, 'fp', $totaldr3, $totalcr3);
            // INSTALLMENT
            $this->getTotalDrCr($data, 'installment', $totaldr4, $totalcr4);

            if (
                $totaldr1 != 0 || $totalcr1 != 0 ||
                $totaldr2 != 0 || $totalcr2 != 0 ||
                $totaldr3 != 0 || $totalcr3 != 0 ||
                $totaldr4 != 0 || $totalcr4 != 0
            ) {
                $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                // $total_vat_plan += $cash_vat;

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

                //-- Realization
                if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                else  $totalgprplan += $inst_profit;
                //-- Output Tax
                // $totaloutput += $cash_vat + $inst_vat;
                $totalevat_plan += $cash_vat + $inst_vat; //09192018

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
                        array_push($jv1arrdetails, [
                            'onlot' => 0,
                            'contyear' => $yr,
                            'onplan' => $inst_profit
                        ]);
                    } else {
                        $jv_exist = "no";
                        foreach ($jv1arrdetails as &$chk) {
                            if (trim($chk['contyear']) == $yr) {
                                $chk['onplan'] += $inst_profit;
                                $jv_exist = "yes";
                            }
                        }

                        if ($jv_exist == "no") {
                            array_push($jv1arrdetails, [
                                'onlot' => 0,
                                'contyear' => $yr,
                                'onplan' => $inst_profit
                            ]);
                        }
                    }

                    array_push($plan_gpr_data['data'], [
                        'yr' => $yr,
                        'col1' => $col1 != 0 ? number_format($col1, 2) : '-',
                        'col2' => $col2 != 0 ? number_format($col2, 2) : '-',
                        'col3' => $col3 != 0 ? number_format($col3, 2) : '-',
                        'col4' => $col4 != 0 ? number_format($col4, 2) : '-',
                        'col5' => $col5 != 0 ? number_format($col5, 2) : '-',
                        'col6' => $col6 != 0 ? number_format($col6, 2) : '-',
                        'col7' => $col7 != 0 ? number_format($col7, 2) : '-',
                        'col7a' => $col7a != 0 ? number_format($col7a, 2) : '-',
                        'col8' => $col8 != 0 ? number_format($col8, 2) : '-',
                        'col9' => $col9 != 0 ? number_format($col9, 2) : '-',
                        'col10' => $col10 != 0 ? number_format($col10, 2) : '-',
                    ]);
                }
            }
        }

        if (isset($plan_gpr_data['data'])) {
            array_push($plan_gpr_data['subtotal'], [
                'col11' => $col11 != 0 ? number_format($col11, 2) : '-',
                'col21' => $col21 != 0 ? number_format($col21, 2) : '-',
                'col31' => $col31 != 0 ? number_format($col31, 2) : '-',
                'col41' => $col41 != 0 ? number_format($col41, 2) : '-',
                'col51' => $col51 != 0 ? number_format($col51, 2) : '-',
                'col61' => $col61 != 0 ? number_format($col61, 2) : '-',
                'col71' => $col71 != 0 ? number_format($col71, 2) : '-',
                'col81' => $col81 != 0 ? number_format($col81, 2) : '-',
                'col91' => $col91 != 0 ? number_format($col91, 2) : '-',
                'col101' => $col101 != 0 ? number_format($col101, 2) : '-',
            ]);

            array_push($plan_gpr_data['grandtotal'], [
                'gcol11' => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 != 0 ? number_format($gcol51, 2) : '-',
                'gcol61' => $gcol61 != 0 ? number_format($gcol61, 2) : '-',
                'gcol71' => $gcol71 != 0 ? number_format($gcol71, 2) : '-',
                'gcol81' => $gcol81 != 0 ? number_format($gcol81, 2) : '-',
                'gcol91' => $gcol91 != 0 ? number_format($gcol91, 2) : '-',
                'gcol101' => $gcol101 != 0 ? number_format($gcol101, 2) : '-',
            ]);
        }

        return $plan_gpr_data;
    }

    // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
    public function plusGrossProfitComputation($data, &$totalgprplan, &$totalevat_plan, &$jv1arrdetails)
    {
        // INITIALIZE
        $brcode = $data['brcode'];
        $repyear = $data['repyear'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];
        $contyear = $data['contyear'];
        $contyear = $data['contyear'];

        $disyr = date("Y");
        $plus_gpr_data = array();

        $totalgprplan = 0;
        $totalevat_plan = 0;

        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = 0;
        $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
        $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        $gprdevcost = [
            'brcode' => $brcode,
            'repyear' => $repyear,
            'contyear' => $contyear
        ];

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gprdevcost['yr'] = $yr;
            $gpr_plus = 0.5;
            $devcost_plus = 3000;

            $this->getGPRAndDevCostByAreaName($gprdevcost, 'TRIVANTAGE PLUS', $gpr_plus, $devcost_plus);

            $data = [
                'brcode' => $brcode,
                'dis_source' => $dis_source,
                'repyear' => $repyear,
                'start_period' => $start_period,
                'end_period' => $end_period
            ];

            $totaldr1 = $totalcr1 = 0;
            $totaldr2 = $totalcr2 = 0;
            $totaldr3 = $totalcr3 = 0;
            $totaldr4 = $totalcr4 = 0;

            // CASH
            $this->getTrivantagePlusDrCr($data, 'cash', $totaldr1, $totalcr1);
            // DOWNPAYMENT
            $this->getTrivantagePlusDrCr($data, 'dp', $totaldr2, $totalcr2);
            // FINANCIAL POSITION
            $this->getTrivantagePlusDrCr($data, 'fp', $totaldr3, $totalcr3);
            // INSTALLMENT
            $this->getTrivantagePlusDrCr($data, 'installment', $totaldr4, $totalcr4);

            if (
                $totaldr1 != 0 || $totalcr1 != 0 ||
                $totaldr2 != 0 || $totalcr2 != 0 ||
                $totaldr3 != 0 || $totalcr3 != 0 ||
                $totaldr4 != 0 || $totalcr4 != 0
            ) {
                $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                // $total_vat_plan += $cash_vat;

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

                //-- Realization
                if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                else  $totalgprplan += $inst_profit;
                //-- Output Tax
                // $totaloutput += $cash_vat + $inst_vat;
                $totalevat_plan += $cash_vat + $inst_vat;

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
                        array_push($jv1arrdetails,  [
                            'onlot' => 0,
                            'contyear' => $yr,
                            'onplan' => $inst_profit
                        ]);
                    } else {
                        $jv_exist = "no";
                        foreach ($jv1arrdetails as &$chk) {
                            if (trim($chk['contyear']) == $yr) {
                                $chk['onplan'] += $inst_profit;
                                $jv_exist = "yes";
                            }
                        }

                        if ($jv_exist == "no") {
                            array_push($jv1arrdetails,  [
                                'contyear' => $yr,
                                'onlot' => 0,
                                'onplan' => $inst_profit
                            ]);
                        }
                    }

                    array_push($plus_gpr_data['data'], [
                        'yr' => $yr,
                        'col1' => $col1 != 0 ? number_format($col1, 2) : '-',
                        'col2' => $col2 != 0 ? number_format($col2, 2) : '-',
                        'col3' => $col3 != 0 ? number_format($col3, 2) : '-',
                        'col4' => $col4 != 0 ? number_format($col4, 2) : '-',
                        'col5' => $col5 != 0 ? number_format($col5, 2) : '-',
                        'col6' => $col6 != 0 ? number_format($col6, 2) : '-',
                        'col7' => $col7 != 0 ? number_format($col7, 2) : '-',
                        'col7a' => $col7a != 0 ? number_format($col7a, 2) : '-',
                        'col8' => $col8 != 0 ? number_format($col8, 2) : '-',
                        'col9' => $col9 != 0 ? number_format($col9, 2) : '-',
                        'col10' => $col10 != 0 ? number_format($col10, 2) : '-',
                    ]);
                }
            }
        }

        if (isset($plus_gpr_data['grand_total'])) {
            array_push($plus_gpr_data['subtotal'], [
                'col1' => $col11 != 0 ? number_format($col11, 2) : '-',
                'col2' => $col21 != 0 ? number_format($col21, 2) : '-',
                'col3' => $col31 != 0 ? number_format($col31, 2) : '-',
                'col4' => $col41 != 0 ? number_format($col41, 2) : '-',
                'col5' => $col51 != 0 ? number_format($col51, 2) : '-',
                'col6' => $col61 != 0 ? number_format($col61, 2) : '-',
                'col7' => $col71 != 0 ? number_format($col71, 2) : '-',
                'col8' => $col81 != 0 ? number_format($col81, 2) : '-',
                'col9' => $col91 != 0 ? number_format($col91, 2) : '-',
                'col10' => $col101 != 0 ? number_format($col101, 2) : '-',
            ]);

            array_push($plus_gpr_data['grand_total'], [
                'gcol11' => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
                'gcol21' => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
                'gcol31' => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
                'gcol41' => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
                'gcol51' => $gcol51 != 0 ? number_format($gcol51, 2) : '-',
                'gcol61' => $gcol61 != 0 ? number_format($gcol61, 2) : '-',
                'gcol71' => $gcol71 != 0 ? number_format($gcol71, 2) : '-',
                'gcol81' => $gcol81 != 0 ? number_format($gcol81, 2) : '-',
                'gcol91' => $gcol91 != 0 ? number_format($gcol91, 2) : '-',
                'gcol101' => $gcol101 != 0 ? number_format($gcol101, 2) : '-',
            ]);
        }

        return $plus_gpr_data;
    }

    // DISCOUNT
    public function discountGrossProfitComputation($data, &$totaldiscount, &$total_vat_disc1, &$total_vat_disc, &$totaldisc_crypt)
    {
        // INITIALIZE
        $brcode = $data['brcode'];
        $repyear = $data['repyear'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];
        $contyear = $data['contyear'];
        $rsltype = $data['rsltype'];

        // DISCOUNTS
        $rs = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('headuid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        $prevorsrc = "";
        $prevareaid = "";
        $printba = "no";
        $header = 0;
        $area = "";
        $discount_gpr_data = array();

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = 0;

        foreach ($rs as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $dis_source) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
                $dis_ltype = "lot";

                // 09192018
                foreach ($rsltype as $lot) {
                    $comp_areaid = trim($lot->AreaId);
                    $comp_type = strtolower(trim($lot->LotType));
                    if ($comp_areaid == $areaid) {
                        $dis_ltype = $comp_type;
                        break;
                    }
                }

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        if (count($discount_gpr_data[$area]['data']) > 0) {
                            $discount_gpr_data[$area]['subtotal'] = [
                                'col11' => $col11,
                                'col21' => $col21,
                                'col31' => $col31,
                                'col41' => $col41,
                                'col51' => $col51,
                            ];
                        }

                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $areaid . ' - ' . $areaname;
                }

                /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                $gprdevcost = [
                    'brcode' => $brcode,
                    'areaid' => $areaid,
                    'contyear' => $contyear,
                    'repyear' => $repyear
                ];

                // GPR AND DEVCOST
                $this->getGPRAndDevCostByAreaId($gprdevcost, $gpr, $devcost);

                if (!isset($discount_gpr_data[$area]))
                    $discount_gpr_data[$area]['data'] = $discount_gpr_data[$area]['subtotal'] = array();

                $discyear1 = 0;
                $discyear2 = 0;
                $discyear = 0;

                $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', '=', $brcode)
                            ->where('orsource', '=', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '=', '502 210')
                    ->where('orsource', '=', $orsrc)
                    ->where('brcode', '=', $brcode)
                    ->get();

                if (count($rsornya) > 0) {
                    foreach ($rsornya as $row) {
                        $disgrp_orsrc = $row["orsource"];
                        $disgrp_ornum = $row["ornumber"];
                        $discyear1 = is_null($row["debit"]) ? 0 : floatval($row["debit"]);
                        $discyear2 = is_null($row["credit"]) ? 0 : floatval($row["credit"]);

                        $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', '=', $disgrp_orsrc)
                            ->where('ornumber', '=', $disgrp_ornum)
                            ->first();

                        if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->rstotalnyayear) == $contyear) {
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

                    if ($dis_ltype == "lot") $total_vat_disc += $disc_vat;
                    if ($dis_ltype == "crypt") $total_vat_disc1 += $disc_vat;
                    if ($dis_ltype == "entombment") $total_vat_disc += $disc_vat;

                    if ($dis_ltype == "lot") $totaldiscount += $disc_gpr;
                    if ($dis_ltype == "crypt") $totaldisc_crypt += $disc_gpr;
                    if ($dis_ltype == "entombment") $totaldiscount += $disc_gpr;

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

                    if ($col1 != 0 || $col2 != 0 || $col3 != 0 || $col4 != 0 || $col5 != 0 || $col6 != 0) {
                        array_push($discount_gpr_data[$area]['data'], [
                            'contyear' => $contyear,
                            'col1' => $col1 != 0 ? number_format($col1, 2) : '-',
                            'col2' => $col2 != 0 ? number_format($col2, 2) : '-',
                            'col3' => $col3 != 0 ? number_format($col3, 2) : '-',
                            'col4' => $col4 != 0 ? number_format($col4, 2) : '-',
                            'col5' => $col5 != 0 ? number_format($col5, 2) : '-',
                            'col6' => $col6 != 0 ? number_format($col6, 2) : '-',
                        ]);
                    }
                }

                $header++;

                if ($header < count($rs)) {
                    if (count($discount_gpr_data[$area]['data']) > 0) {
                        $discount_gpr_data[$area]['subtotal'] = [
                            'col11' => $col11 != 0 ? number_format($col11, 2) : '-',
                            'col21' => $col21 != 0 ? number_format($col21, 2) : '-',
                            'col31' => $col31 != 0 ? number_format($col31, 2) : '-',
                            'col41' => $col41 != 0 ? number_format($col41, 2) : '-',
                            'col51' => $col51 != 0 ? number_format($col51, 2) : '-',
                        ];
                    }
                }
            }
        }

        if ($printba != "no") {
            if (isset($discount_gpr_data[$area]['data'])) {
                $c['grandtotal'] = [
                    'gcol11' => $gcol11 != 0 ? number_format($gcol11, 2) : '-',
                    'gcol21' => $gcol21 != 0 ? number_format($gcol21, 2) : '-',
                    'gcol31' => $gcol31 != 0 ? number_format($gcol31, 2) : '-',
                    'gcol41' => $gcol41 != 0 ? number_format($gcol41, 2) : '-',
                    'gcol51' => $gcol51 != 0 ? number_format($gcol51, 2) : '-',
                ];
            }
        }

        $filtered = array_filter($discount_gpr_data, function ($item) {
            return !empty($item['data']);
        });

        return $filtered;
    }

    public function getTotalDrCr($data, $paytype, &$total1, &$total2)
    {
        $brcode = $data['brcode'];
        $yr = $data['yr'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];

        // CASH, INSTALLMENT, FP, DOWNPAYMENT
        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjsundries.contractyear', $yr)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $dis_source)
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        foreach ($crj_sundries as $my1) {
            $total1 += floatval($my1['debit']);
            $total2 += floatval($my1['credit']);
        }
    }

    public function getTrivantagePlusDrCr($data, $paytype, &$totaldr, &$totalcr)
    {
        $brcode = $data['brcode'];
        $year = $data['repyear'];
        $start_period = $data['start_period'];
        $end_period = $data['end_period'];
        $dis_source = $data['dis_source'];
        $totaldr = $totalcr = 0;

        // CASH, INSTALLMENT, FP, DOWNPAYMENT
        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjlot_detail.headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage gold')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.contractyear', $year)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $dis_source)
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->distinct()
            ->get();

        foreach ($rstotal as $my1) {
            $totaldr += round(floatval($my1["debit"]), 2);
            $totalcr += round(floatval($my1["credit"]), 2);
        }
    }

    public function getGPRAndDevCostByAreaId($data, &$gpr, &$devcost)
    {
        // INITIAL VALUES
        $brcode = $data['brcode'];
        $areaid = $data['areaid'];
        $contyear = $data['contyear'];
        $repyear = $data['repyear'];

        $gpr = 0.5;
        $devcost = 3000;

        $rsgpr = areaGPR::select('gpr', 'devcost')
            ->where('nyear', $contyear)
            ->where('brcode', $brcode)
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

    public function getGPRAndDevCostByAreaName($data, $areaname, &$gpr_triv, &$devcost_triv)
    {
        $yr = $data['yr'];
        $brcode = $data['brcode'];
        $repyear = $data['repyear'];
        $contyear = $data['contyear'];

        $gpr_triv = 0.5;
        $devcost_triv = 3000;

        $rsgpr = areaGPR::select('gpr', 'devcost')
            ->where('areaname', $areaname)
            ->where('brcode', $brcode)
            ->where('nyear', $yr)
            ->first();

        if (!empty($rsgpr)) {
            $gpr_triv = floatval($rsgpr->gpr);
            $devcost_triv = floatval($rsgpr->devcost);
        }

        if ($repyear >= 2017) {
            // TODO: ($contyear) CONTRACT YEAR NINO???
            if ($contyear == $repyear) {
                $myprevyear = $yr - 1;

                $rsgpr = areaGPR::select('gpr', 'devcost')
                    ->where('areaname', $areaname)
                    ->where('nyear', $myprevyear)
                    ->where('brcode', $brcode)
                    ->first();

                if (!empty($rsgpr)) {
                    $gpr_triv = floatval($rsgpr->gpr);
                    $devcost_triv = floatval($rsgpr->devcost);
                }
            }
        }
    }
}
