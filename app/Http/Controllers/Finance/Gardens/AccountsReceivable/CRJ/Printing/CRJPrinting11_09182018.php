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
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11_09182018 extends Controller
{
    private DBConfigCtrl $db_conn;
    private CashReceiptsJournalHelpers $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
        $this->db_conn = new DBConfigCtrl();
    }


    public function CRJPrinting11_09182018($company_code, $brcode, $start_period, $end_period, $UserId)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $crj_data = array();
        $newcoa = array();
        $jv1_details = array();
        $jv3_details = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($start_period));

        $repyear = date("Y", strtotime($end_period));
        $curyear = date("Y", strtotime($start_period));

        $total_gpr_lot = 0;
        $total_gpr_plan = 0;
        $total_output = 0;
        $total_discount = 0;

        $remarks = trim($UserId) . " [" . date("mdYHi") . "]";

        // GET BRANCH DETAILS
        $branch_details = $this->helpers->getBranch($brcode);

        // GET CHART OF ACCOUNTS
        $newcoa = $this->getAccountCodes($brcode, $start_period, $end_period);

        // CRJ DATA
        $crj_data = array();

        $this->getCRJData($brcode, $start_period, $end_period, $newcoa, $crj_data);

        // OR SOURCES
        $orsource = CRJHead::select('orsource')
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('orsource')
            ->distinct()
            ->get();

        // if (count($orsource) <= 0) return;

        $orsource_data = $or_source_data = array();

        foreach ($orsource as $row) {
            $dis_source = trim($row["orsource"]);
            $dis_srcname = "";

            $orsource_details = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->first();

            if (!empty($orsource_details))
                $dis_srcname = is_null($orsource_details->sourcename) ? "" :
                    strtoupper(trim($orsource_details->sourcename));

            // DETAILS
            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;
            $granddr = 0;
            $grandcr = 0;
            $grand_evat = 0;
            $totalprincipal = 0;
            $totalinterest = 0;

            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            foreach ($crj_data as $row) {
                if (trim($row["orsrc"]) == $dis_source) {
                    foreach ($row['acctcode'] as $acctcode) {
                        $acctcode = trim($acctcode);
                    }
                    $dis_evat = 0;

                    if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                    else $contnumprint = $row["contnum"];

                    foreach ($row["intvat"] as $x1) {
                        $dis_evat += floatval(str_replace(",", "", $x1));
                        $grand_evat += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom - 4/15/25
                        $sumtotalinte -= floatval(str_replace(",", "", $x1));
                        $sumtotalvat += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["sunvat"] as $x1) {
                        $dis_evat += floatval(str_replace(",", "", $x1));
                        $grand_evat += floatval(str_replace(",", "", $x1));
                    }

                    if ($dis_evat == 0) $myevat = 0;
                    else $myevat = round($dis_evat, 2);

                    $data = [
                        'ordate'    => $row['ordate'],
                        'ornum'     => $row['ornum'],
                        'contnum'   => $contnumprint,
                        'payee'     => $row['payee'],
                        'paytype'   => $row['paytype'],
                        'principal' => $row['principal'],
                        'interest'  => $row['interest'],
                        'acctcode'  => $row['acctcode'],
                        'debit'     => $row['debit'],
                        'credit'    => $row['credit'],
                        'evat'      => $myevat,
                    ];

                    array_push($or_source_data, $data);

                    foreach ($row["principal"] as $x1) {
                        $totalprincipal += floatval(str_replace(",", "", $x1));
                        $detailpri += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom 4/15/25
                        $sumtotalprin += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["interest"] as $x1) {
                        $totalinterest += floatval(str_replace(",", "", $x1));
                        $detailint += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom 4/15/25
                        $sumtotalinte += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["debit"] as $x1) {
                        $detaildr += floatval(str_replace(",", "", $x1));
                        $granddr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["credit"] as $x1) {
                        $detailcr += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));
                    }

                    for ($h = 0; $h < count($row['acctcode']); $h++) {
                        $suma_acde = trim($row['acctcode'][$h]);
                        $suma_dr = floatval(str_replace(",", "", $row['debit'][$h]));
                        $suma_cr = floatval(str_replace(",", "", $row['credit'][$h]));
                        $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        //added evat sundries entry to total evat summary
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

            $summary_orsource = [
                'principal'     => (float) $detailpri,
                'interest'      => (float) $detailint,
                'debit'         => (float) $detaildr,
                'credit'        => (float) $detailcr,
                'evat'          => (float) $grand_evat,
            ];

            $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

            $grandcr += $totalprincipal + $totalinterest;

            $accounts_data = $summary_accounts = array();
            if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;

                $acctcode = $nc["acctcode"];
                $acctname = $nc["acctname"];
                $debit = floatval($nc["debit"]);
                $credit = floatval($nc["credit"]);

                if ($debit == 0) $pdr = 0;
                else $pdr = (float) $debit;
                if ($credit == 0) $pcr = 0;
                else $pcr = (float) $credit;

                if ($pdr != 0 || $pcr != 0) {
                    array_push($accounts_data, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ]);
                }
            }

            unset($nc);

            array_multisort(array_column($newcoa, 'acctcode'), SORT_ASC, $newcoa);

            if (count($accounts_data) > 0) {
                $summary_accounts = [
                    'debit'     => (float) $sumtotaldr,
                    'credit'    => (float) $sumtotalcr
                ];

                $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
            }

            // STARTS
            $gpc = array();
            $lot_details = $plan_details = $plus_details = $discount_details = array();

            if ($company_code != "xxx") {

                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = $this->getGrossProfitComputationLot($brcode, $start_period, $end_period, $dis_source, $repyear, $jv1_details, $total_output, $total_gpr_lot);
                $total_output += $lot_details['total_output'];
                $total_gpr_lot += $lot_details['total_gpr_lot'];

                // GROSS PROFIT COMPUTATION - PLAN
                $plan_details = $this->getGrossProfitComputationPlan($brcode, $lot_details['contyear'], $repyear, $dis_source, $start_period, $end_period, $total_vat_plan, $total_gpr_plan, $total_output, $jv1_details);
                $total_vat_plan += $plan_details['total_vat_plan'];
                $total_gpr_plan += $plan_details['total_gpr_plan'];
                $total_output += $plan_details['total_output'];

                // GROSS PROFIT COMPUTATION - PLUS
                $plus_details = $this->getGrossProfitComputationPlus($brcode, $start_period, $end_period, $lot_details['contyear'], $dis_source, $repyear, $total_output, $total_gpr_plan, $total_vat_plan, $jv1_details);
                $total_output += $plus_details['total_output'];
                $total_gpr_plan += $plus_details['total_gpr_plan'];
                $total_vat_plan += $plus_details['total_vat_plan'];

                if ($plan_details || $plus_details) {

                    $plus_grandtotal = [
                        'gcol11' => $plan_details['plan_grandtotal']['gcol11'] + $plus_details['plus_grandtotal']['gcol11'],
                        'gcol21' => $plan_details['plan_grandtotal']['gcol21'] + $plus_details['plus_grandtotal']['gcol21'],
                        'gcol31' => $plan_details['plan_grandtotal']['gcol31'] + $plus_details['plus_grandtotal']['gcol31'],
                        'gcol41' => $plan_details['plan_grandtotal']['gcol41'] + $plus_details['plus_grandtotal']['gcol41'],
                        'gcol51' => $plan_details['plan_grandtotal']['gcol51'] + $plus_details['plus_grandtotal']['gcol51'],
                        'gcol61' => $plan_details['plan_grandtotal']['gcol61'] + $plus_details['plus_grandtotal']['gcol61'],
                        'gcol71' => $plan_details['plan_grandtotal']['gcol71'] + $plus_details['plus_grandtotal']['gcol71'],
                        'gcol81' => $plan_details['plan_grandtotal']['gcol81'] + $plus_details['plus_grandtotal']['gcol81'],
                        'gcol91' => $plan_details['plan_grandtotal']['gcol91'] + $plus_details['plus_grandtotal']['gcol91'],
                        'gcol101' => $plan_details['plan_grandtotal']['gcol101'] + $plus_details['plus_grandtotal']['gcol101'],
                    ];
                }

                // GROSS PROFIT COMPUTATION - DISCOUNTS
                $discount_details = $this->getGrossProfitComputationDiscount($brcode, $start_period, $end_period, $dis_source, $repyear, $total_discount, $total_vat_disc);
                $total_discount += $discount_details['total_discount'];
                $total_vat_disc += $discount_details['total_vat_disc'];

                $gpc = [
                    'lots' => $lot_details['lot_gpr_data'],
                    'plan' => $plan_details['plan_gpr_data'],
                    'plus' => $plus_details['plus_gpr_data']
                ];
            }

            $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
            $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
            $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;
        }

        $jv1_info = $jv3_info = array();
        $jv_info[$jvno . '-1'] = $jv_info[$jvno . '-3'] = array();

        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_output > 0 || $total_discount > 0) {

            $jv1_data = $jv3_data = array();

            // JV #1 REALIZATION OF GPR
            if ($total_gpr_lot > 0) {
                $data = [
                    'acctcode'  => '200 400-01',
                    'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                    'debit'     => floatval($total_gpr_lot),
                    'credit'    => 0,
                ];

                array_push($jv1_data, $data);
            }


            if ($total_gpr_plan > 0) {
                $data = [
                    'acctcode'  => '200 400-02',
                    'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit'     => floatval($total_gpr_plan),
                    'credit'    => 0,
                ];

                array_push($jv1_data, $data);
            }

            if ($total_gpr_lot > 0 || $total_gpr_plan > 0) {
                if ($total_gpr_lot > 0) {
                    $data = [
                        'acctcode'  => '400 100-09',
                        'acctname'  => 'REALIZED GROSS PROFIT - LOT',
                        'debit'     => 0,
                        'credit'    => floatval($total_gpr_lot),
                    ];

                    array_push($jv1_data, $data);
                }

                if ($total_gpr_plan > 0) {
                    $data = [
                        'acctcode'  => '400 100-11',
                        'acctname'  => 'REALIZED GROSS PROFIT - PLAN',
                        'debit'     => 0,
                        'credit'    => floatval($total_gpr_plan),
                    ];

                    array_push($jv1_data, $data);
                }

                $jv1_summary = [
                    'debit'     => floatval($total_gpr_lot + $total_gpr_plan),
                    'credit'    => floatval($total_gpr_lot + $total_gpr_plan),
                ];

                $jv1_info = [
                    'data'      => $jv1_data,
                    'summary'   => $jv1_summary
                ];
            }

            // JV#3 ADJUSTMENT ON REBATES AND DISCOUNTS
            if ($total_output > 0 || $total_discount > 0) {
                $total_ugp_lot = $total_discount + $total_vat_disc + $total_output - $total_vat_plan;
                $total_ugp_plan = $total_vat_plan;

                if ($total_ugp_lot > 0) {
                    $data = [
                        'acctcode'  => '200 400-01',
                        'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                        'debit'     => floatval($total_ugp_lot),
                        'credit'    => 0,
                    ];

                    array_push($jv3_data, $data);
                }

                if ($total_ugp_plan > 0) {
                    $data = [
                        'acctcode'  => '200 400-02',
                        'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit'     => floatval($total_ugp_plan),
                        'credit'    => 0,
                    ];

                    array_push($jv3_data, $data);
                }
            }

            if ($total_discount > 0) {
                $data = [
                    'acctcode'  => '502 210',
                    'acctname'  => 'REBATES AND DISCOUNTS',
                    'debit'     => 0,
                    'credit'    => floatval($total_discount + $total_vat_disc),
                ];

                array_push($jv3_data, $data);
            }

            if ($total_output > 0) {
                $data = [
                    'acctcode'  => '200 500-01',
                    'acctname'  => 'EVAT - OUTPUT TAX',
                    'debit'     => 0,
                    'credit'    => floatval($total_output),
                ];

                array_push($jv3_data, $data);
            }

            if ($total_output > 0 || $total_discount > 0) {
                $jv3_summary = [
                    'debit'     => floatval($total_discount + $total_vat_disc + $total_output),
                    'credit'    => floatval($total_discount + $total_vat_disc + $total_output),
                ];

                $jv3_info = [
                    'data'      => $jv3_data,
                    'summary'   => $jv3_summary
                ];
            }
        }

        $jvno1 = $jvno . "-01";
        $jvno3 = $jvno . "-03";

        // JV#1 REALIZATION OF GPR
        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_output > 0 || $total_discount > 0) {

            // JV #1 = REALIZATION OF GPR
            $gpr_details = (object) [
                'lot'      => $total_gpr_lot,
                'plan'     => $total_gpr_plan,
                'output'   => $total_output,
            ];

            $jv_summary = [
                'total_debit'   => $total_gpr_lot + $total_gpr_plan,
                'total_credit'  => $total_gpr_lot + $total_gpr_plan,
            ];

            // JV #3 = ADJUSTMENT ON REBATES AND DISCOUNTS
            if ($total_discount > 0) {
                $total_discount = floatval($total_discount + $total_vat_disc);
            }

            if ($total_output > 0 || $total_discount > 0) {
                $total_ugp_lot = $total_discount + $total_vat_disc + $total_output - $total_vat_plan;
                $total_ugp_plan = $total_vat_plan;
            }

            $ugp_details = (object) ['lot' => $total_ugp_lot, 'plan' => $total_ugp_plan];
            $summary_details = (object) ['discount' => $total_discount + $total_vat_disc, 'output' => $total_output];

            $jv3_total = [
                'total_debit'   => floatval($total_discount + $total_vat_disc + $total_output),
                'total_credit'  => floatval($total_discount + $total_vat_disc + $total_output)
            ];

            // FOR TESTING - JV DATA LAYOUT AND CREATION
            $this->createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $gpr_details, $ugp_details, $summary_details, $total_vat_disc);
        }

        $jv_info[$jvno . '-1'] = $jv1_info;
        $jv_info[$jvno . '-3'] = $jv3_info;

        //  JV 1 AND JV 2 FOR TESTING - BREAKDOWN LAYOUT DATA
        if (count($jv1_details) > 0 || count($jv3_details) > 0) {
            sort($jv1_details);
            sort($jv3_details);

            // JV 1 DETAILS
            $txonlot = $txonplan = $txonplanplus = 0;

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
                    'xcontyear'     => $xcontyear,
                    'xonlot'        => $xonlot,
                    'xonplan'       => $xonplan,
                    'xonplanplus'   => $xonplanplus,
                ];

                array_push($jv1_data, $data);
            }

            $jv1_summary = [
                'txonlot'       => $txonlot,
                'txonplan'      => $txonplan,
                'txonplanplus'  => $txonplanplus,
            ];

            // JV 3 DETAILS
            $txonlot = $txonplan = 0;

            foreach ($jv3_details as $row) {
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
                    'xonlot'    => $xonlot,
                    'xonplan'   => $xonplan,
                ];

                array_push($jv3_data, $data);
            }

            $jv3_summary = ['txonlot' => $txonlot, 'txonplan' => $txonplan,];
        }

        $header = [
            'title'             => 'CASH RECEIPT JOURNAL - LOTS',
            'branch_details'    => $branch_details['branch_name'],
            'start_period'      => $start_period,
            'end_period'        => $end_period,
            'print_name'        => "CASH RECEIPT JOURNAL - LOTS",
            'period_covered'    => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft'             => '',
        ];

        ksort($jv_info);

        // return $orsource_data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function getCRJData($brcode, $start_period, $end_period, $newcoa, &$crj_data)
    {
        $detailpri = $detailint = $detaildr = $detailcr = 0;
        $grandcr = $granddr = 0;

        $crj_details = CRJHead::select(
            'uid',
            'orsource',
            'ornumber',
            'ordate',
            'contractnumber',
            'payee',
            'amount',
            'orstatus'
        )
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', '=', $brcode)
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        // if (count($crj_details) <= 0) return;

        // LOOP THROUGH CRJ DATA
        foreach ($crj_details as $row) {
            $uid = $row["uid"];
            $orsource = $row["orsource"];
            $ornumber = $row["ornumber"];
            $ordate = substr($row["ordate"], 0, 10);
            $contnumber = $row["contractnumber"];
            //$payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
            $payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
            $amount = floatval($row["amount"]);
            $orstatus = trim($row["orstatus"]);

            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            $crj_head = CRJHead::select('uid')
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('brcode', $brcode)
                ->where('uid', $uid)
                ->first();

            if (!empty($crj_head)) {

                $crj_lot = CRJLot::select('paytype', 'principal', 'interest', 'vat')
                    ->where('paytype', '<>', 'reserve')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crj_lot) > 0) {

                    foreach ($crj_lot as $lot_detail) {
                        array_push($coltype, $lot_detail["paytype"]);

                        if (floatval($lot_detail["principal"]) == 0) $p1 = 0;
                        else $p1 = (float) $lot_detail["principal"];
                        if (floatval($lot_detail["interest"]) == 0) $p2 = 0;
                        else $p2 = (float) $lot_detail["interest"];
                        if (floatval($lot_detail["vat"]) == 0) $p3 = 0;
                        else $p3 = (float) $lot_detail["vat"];

                        $detailpri += floatval($lot_detail["principal"]);
                        $detailint += floatval($lot_detail["interest"]);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $crj_sundries_details = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crj_sundries_details) > 0) {

                    foreach ($crj_sundries_details as $sundries_detail) {
                        $dis_acde = trim($sundries_detail["acctcode"]);
                        $dis_debit = floatval($sundries_detail["debit"]);
                        $dis_credit = floatval($sundries_detail["credit"]);
                        $granddr += $dis_debit;
                        $grandcr += $dis_credit;
                        $detaildr += $dis_debit;
                        $detailcr += $dis_credit;

                        array_push($acctcode, $sundries_detail["acctcode"]);
                        if (floatval($sundries_detail["debit"]) == 0) $p1 = 0;
                        else $p1 = (float) $sundries_detail["debit"];
                        if (floatval($sundries_detail["credit"]) == 0) $p2 = 0;
                        else $p2 = (float) $sundries_detail["credit"];
                        if (floatval($sundries_detail["vat"]) == 0) $p3 = 0;
                        else $p3 = (float) $sundries_detail["vat"];

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

                        // NEVER USE $newdr & $newcr - krbs 4/15/25
                        // for ($i = 0; $i < count($newcoa); $i++) {
                        //     $comp_acde = trim($newcoa[$i]["acctcode"]);
                        //     if ($comp_acde == $dis_acde) {
                        //         $newdr = floatval(str_replace(",", "", $newcoa[$i]["debit"])) + $dis_debit;
                        //         $newcr = floatval(str_replace(",", "", $newcoa[$i]["credit"])) + $dis_credit;
                        //         break;
                        //     }
                        // }
                    }
                }
            }

            $data = [
                'brcode'    => $brcode,
                'orsrc'     => $orsource,
                'ordate'    => $ordate,
                'ornum'     => $ornumber,
                'contnum'   => $contnumber,
                'payee'     => trim($payee),
                'amount'    => (float) $amount,
                'paytype'   => $coltype,
                'principal' => $principal,
                'interest'  => $interest,
                'acctcode'  => $acctcode,
                'debit'     => $debit,
                'credit'    => $credit,
                'uid'       => $uid,
                'orstatus'  => $orstatus,
                'intvat'    => $intvat,
                'sunvat'    => $sunvat
            ];

            array_push($crj_data, $data);
        }
    }

    public function getAccountCodes($brcode, $start_period, $end_period)
    {
        $newcoa = array();

        $accounts_details = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.acctcode', ['100 200-01', '400 200-01', '200 500-01'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        foreach ($accounts_details as $row) {
            $acctname = $row["acctname"];
            $acctcode = $row["acctcode"];

            $acctname = is_null($acctname) ? "" : trim($acctname);
            $acctname = str_replace("'", "`", $acctname);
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

    public function createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $gpr_details, $ugp_details, $summary_details, $total_vat_disc)
    {
        $entries = array();
        $jvno1 = $jvno . "-01";
        $jvno3 = $jvno . "-03";

        CRJjvEntry::where('brcode', $brcode)
            ->where('date1', $start_period)
            ->where('date2', $end_period)
            ->where('bookcode', $brcode)
            ->where('expansion', 0)
            ->delete();

        if ($gpr_details->lot > 0 || $gpr_details->plan > 0) {
            $jvno1 = $jvno . "-01";
        }

        if ($gpr_details->lot > 0) {
            $data = [
                'brcode'    => $brcode,
                'bookcode'  => $brcode,
                'date1'     => $start_period,
                'date2'     => $end_period,
                'jvno'      => $jvno1,
                'acctcode'  => '200 400-01',
                'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                'debit'     => $gpr_details->lot,
                'credit'    => 0,
                'expansion' => 0,
                'remarks'   => $remarks,
            ];

            array_push($entries, $data);
            CRJjvEntry::create($data);
        }

        if ($gpr_details->plan > 0) {
            $data = [
                'brcode'    => $brcode,
                'bookcode'  => $brcode,
                'date1'     => $start_period,
                'date2'     => $end_period,
                'jvno'      => $jvno1,
                'acctcode'  => '200 400-02',
                'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                'debit'     => $gpr_details->plan,
                'credit'    => 0,
                'expansion' => 0,
                'remarks'   => $remarks,
            ];

            array_push($entries, $data);
            CRJjvEntry::create($data);
        }

        if ($gpr_details->lot > 0 || $gpr_details->plan > 0) {
            if ($gpr_details->lot > 0) {
                $data = [
                    'brcode'    => $brcode,
                    'bookcode'  => $brcode,
                    'date1'     => $start_period,
                    'date2'     => $end_period,
                    'jvno'      => $jvno1,
                    'acctcode'  => '400 100-09',
                    'acctname'  => 'REALIZED GROSS PROFIT - LOT',
                    'debit'     => 0,
                    'credit'    => $gpr_details->lot,
                    'expansion' => 0,
                    'remarks'   => $remarks,
                ];

                array_push($entries, $data);
                CRJjvEntry::create($data);
            }

            if ($gpr_details->plan > 0) {

                $data = [
                    'brcode'    => $brcode,
                    'bookcode'  => $brcode,
                    'date1'     => $start_period,
                    'date2'     => $end_period,
                    'jvno'      => $jvno1,
                    'acctcode'  => '400 100-11',
                    'acctname'  => 'REALIZED GROSS PROFIT - PLAN',
                    'debit'     => 0,
                    'credit'    => $gpr_details->plan,
                    'expansion' => 0,
                    'remarks'   => $remarks,
                ];

                array_push($entries, $data);
                CRJjvEntry::create($data);
            }
        }

        // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
        if ($summary_details->output > 0 || $summary_details->discount > 0) {
            if ($ugp_details->lot > 0) {
                $data = [
                    'brcode'    => $brcode,
                    'bookcode'  => $brcode,
                    'date1'     => $start_period,
                    'date2'     => $end_period,
                    'jvno'      => $jvno3,
                    'acctcode'  => '200 400-01',
                    'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                    'debit'     => $ugp_details->lot,
                    'credit'    => 0,
                    'expansion' => 0,
                    'remarks'   => (string) $summary_details->discount,
                ];

                array_push($entries, $data);
                CRJjvEntry::create($data);
            }

            if ($gpr_details->plan > 0) {
                $data = [
                    'brcode'    => $brcode,
                    'bookcode'  => $brcode,
                    'date1'     => $start_period,
                    'date2'     => $end_period,
                    'jvno'      => $jvno3,
                    'acctcode'  => '200 400-02',
                    'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit'     => $gpr_details->plan,
                    'credit'    => 0,
                    'expansion' => 0,
                    'remarks'   => (string) $total_vat_disc,
                ];

                array_push($entries, $data);
                CRJjvEntry::create($data);
            }
        }

        if ($summary_details->discount > 0) {
            $data = [
                'brcode'    => $brcode,
                'bookcode'  => $brcode,
                'date1'     => $start_period,
                'date2'     => $end_period,
                'jvno'      => $jvno3,
                'acctcode'  => '502 210',
                'acctname'  => 'REBATES AND DISCOUNTS',
                'debit'     => 0,
                'credit'    => $summary_details->discount,
                'expansion' => 0,
                'remarks'   => $remarks,
            ];

            array_push($entries, $data);
            CRJjvEntry::create($data);
        }

        if ($summary_details->output > 0) {
            $data = [
                'brcode'    => $brcode,
                'bookcode'  => $brcode,
                'date1'     => $start_period,
                'date2'     => $end_period,
                'jvno'      => $jvno3,
                'acctcode'  => '200 500-01',
                'acctname'  => 'EVAT - OUTPUT TAX',
                'debit'     => 0,
                'credit'    => $summary_details->output,
                'expansion' => 0,
                'remarks'   => $remarks,
            ];

            array_push($entries, $data);
            CRJjvEntry::create($data);
        }
    }

    public function getAreaGrossProfitRatio($brcode, $areaid, $repyear, $contyear)
    {
        $gpr = 0.5;
        $devcost = 3000;

        $area_details = areaGPR::select('gpr', 'devcost')
            ->where('nyear', $contyear)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->first();

        if (!empty($area_details)) {
            $gpr = floatval($area_details->gpr);
            $devcost = floatval($area_details->devcost);
        }

        if ($repyear >= 2017) {
            if ($contyear == $repyear) {
                $myprevyear = $contyear - 1;

                $prev_area_details = areaGPR::select('gpr', 'devcost')
                    ->where('nyear', $myprevyear)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->first();

                if (!empty($prev_area_details)) {
                    $gpr = floatval($prev_area_details->gpr);
                    $devcost = floatval($prev_area_details->devcost);
                }
            }
        }

        return ['gpr' => $gpr, 'devcost' => $devcost];
    }

    public function getPrincipal($brcode, $orsrc, $areaid, $contyear, $start_period, $end_period, $paytype)
    {
        $crj_lot_detail = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                $query->select('uid')
                    ->from('fin_tbl_crjhead')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsrc)
                    ->whereBetween('ordate', [$start_period, $end_period]);
            })
            ->where('contractyear', $contyear)
            ->where('paytype', $paytype)
            ->where('orsource', $orsrc)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->first();

        $principal = is_null($crj_lot_detail->total) ? 0 :
            floatval($crj_lot_detail->total);

        return $principal;
    }

    public function getSundries($brcode, $dis_source, $yr, $start_period, $end_period, $paytype)
    {
        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.orsource', $dis_source)
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.contractyear', $yr)
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        $total_debit = 0;
        $total_credit = 0;

        foreach ($crj_sundries as $data) {
            $total_debit += floatval($data["debit"]);
            $total_credit += floatval($data["credit"]);
        }

        return ['total_debit' => $total_debit, 'total_credit' => $total_credit];
    }

    public function getPlusSundries($brcode, $dis_source, $yr, $start_period, $end_period, $paytype)
    {
        $crj_plus_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
            ->whereNotIn('fin_tbl_crjsundries.remarks', ['trivantage', 'trivantage gold'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '=', '100 200-03')
            ->where('fin_tbl_crjsundries.orsource', '=', $dis_source)
            ->where('fin_tbl_crjlot_detail.paytype', '=', $paytype)
            ->where('fin_tbl_crjsundries.contractyear', '=', $yr)
            ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->distinct()
            ->get();

        $total_debit = 0;
        $total_credit = 0;

        foreach ($crj_plus_sundries as $data) {
            $total_debit += floatval($data["debit"]);
            $total_credit += floatval($data["credit"]);
        }

        return ['total_debit' => $total_debit, 'total_credit' => $total_credit];
    }

    public function getGPRAndDevCostByAreaName($brcode, $yr, $contyear, $repyear, $areaname)
    {
        $gpr = 0.5;
        $devcost = 3000;

        $area_details = areaGPR::select('gpr', 'devcost')
            ->where('areaname', $areaname)
            ->where('brcode', $brcode)
            ->where('nyear', $yr)
            ->first();

        if (!empty($area_details)) {
            $gpr = floatval($area_details->gpr);
            $devcost = floatval($area_details->devcost);
        }

        if ($repyear >= 2017) {
            if ($contyear == $repyear) {
                $myprevyear = $yr - 1;

                $area_details = areaGPR::select('gpr', 'devcost')
                    ->where('areaname', $areaname)
                    ->where('brcode', $brcode)
                    ->where('nyear', $yr)
                    ->first();

                if (!empty($area_details)) {
                    $gpr = floatval($area_details->gpr);
                    $devcost = floatval($area_details->devcost);
                }
            }
        }

        return ['gpr' => $gpr, 'devcost' => $devcost];
    }

    public function getGrossProfitComputationLot($brcode, $start_period, $end_period, $dis_source, $repyear, $jv1_details, $total_output, $total_gpr_lot)
    {
        $lot_data = array();
        $gpr_lot_data = array();

        $contyear = 0;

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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        $prevorsrc = "";
        $prevareaid = "";
        $area = "";
        $header = 0;

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
        foreach ($lot_details as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $dis_source) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
                $area_gpr['gpr'] = 0.5;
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
                            'col11'  => $col11,
                            'col21'  => $col21,
                            'col31'  => $col31,
                            'col41'  => $col41,
                            'col51'  => $col51,
                            'col61'  => $col61,
                            'col71'  => $col71,
                            'col91'  => $col91,
                            'colx1'  => $colx1,
                            'col81'  => $col81,
                            'col101' => $col101,
                        ];

                        $gpr_lot_data[$area]['summary'] = $data;

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $areaid . '-' . $areaname;
                }

                if (!isset($gpr_lot_data[$area]))
                    $gpr_lot_data[$area]['data'] = $gpr_lot_data[$area]['summary'] = array();

                // GPR AND DEVCOST
                $area_gpr = $this->getAreaGrossProfitRatio($brcode, $areaid, $repyear, $contyear);

                // CASH
                $cash_details = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsrc)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cash = is_null($cash_details->total) ? 0 : floatval($cash_details->total);

                $cash_details2 = CRJLotDetail::select('lotid', 'lotprice', 'principal')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsrc)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->get();

                $cashlot = 0;

                // NUMBER OF LOT PAID
                foreach ($cash_details2 as $cash_detail) {
                    $dis_lotid = explode("-", $cash_detail["lotid"]);

                    if (count($dis_lotid) > 3) {
                        $pernolots = 1 + (intval($dis_lotid[3]) - intval($dis_lotid[2]));
                        $perlot50 = floatval($cash_detail["lotprice"]) * 0.775;
                        $perdisc = floatval($cash_detail["principal"]) / $pernolots;
                        $perprin = floatval($cash_detail["principal"]);

                        // EXCESS
                        if ($perdisc < $perlot50) {
                            $perlot1 = floatval($cash_detail["lotprice"]) - 15000;
                            for ($i = 1; $i <= $pernolots; $i++) {
                                $est1 = $perlot1 * $i;
                                $est2 = floatval($cash_detail["lotprice"]) * $i;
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

                $cash_total = CRJLotDetail::select(
                    DB::raw('SUM(addlot) AS addlot'),
                    DB::raw('SUM(dedlot) AS dedlot'),
                    DB::raw('SUM(newpcf) AS newpcf')
                )
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsrc)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cashlot1 = is_null($cash_total->addlot) ? 0 : intval($cash_total->addlot);
                $cashlot2 = is_null($cash_total->dedlot) ? 0 : intval($cash_total->dedlot);
                $cashlot3 = is_null($cash_total->newpcf) ? 0 : intval($cash_total->newpcf);

                //  GATHER PCF AMOUNT FROM SJ
                /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$start_period' AND '$end_period')";
                $rssj = $dbcon->execute($sql);
                $cash_pcf = is_null($rssj->fields["tpcf"])?0:floatval($rssj->fields["tpcf"]),2);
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
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($discount_details) > 0) {
                    foreach ($discount_details as $discount_detail) {
                        $disgrp_orsrc = $discount_detail["orsource"];
                        $disgrp_ornum = $discount_detail["ornumber"];
                        $discyear1 = is_null($discount_detail["debit"]) ? 0 : floatval($discount_detail["debit"]);
                        $discyear2 = is_null($discount_detail["credit"]) ? 0 : floatval($discount_detail["credit"]);

                        $area_details = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (trim($area_details->areaid) == trim($areaid) && intval($area_details->contractyear) == $contyear) {
                            $disc += $discyear1 - $discyear2;
                        }
                    }
                }

                // FINANCIAL POSITION
                $fp = $this->getPrincipal($brcode, $orsrc, $areaid, $contyear, $start_period, $end_period, 'fp');
                // DOWNPAYMENT
                $dp = $this->getPrincipal($brcode, $orsrc, $areaid, $contyear, $start_period, $end_period, 'dp');
                // INSTALLMENT
                $inst = $this->getPrincipal($brcode, $orsrc, $areaid, $contyear, $start_period, $end_period, 'installment');


                $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $area_gpr['gpr'], 2);

                $col1 = $cash == 0 ? 0 : round($cash, 2);
                $col2 = ($cash_pcf + $cash_vat) == 0 ? 0 : round($cash_pcf + $cash_vat, 2);
                $col3 = $cash_dev == 0 ? 0 : round($cash_dev, 2);
                $col4 = $cash_grossprofit == 0 ? 0 : round($cash_grossprofit, 2);
                $col5 = $dp == 0 ? 0 : round($dp, 2);
                $col6 = $fp == 0 ? 0 : round($fp, 2);
                $col7 = $inst == 0 ? 0 : round($inst, 2);
                $col8 = ($inst_pcf + $inst_vat) == 0 ? 0 : round($inst_pcf + $inst_vat, 2);
                $col9a = ($dp + $fp + $inst) == 0 ? 0 : round($dp + $fp + $inst, 2);
                $coldisc = $disc == 0 ? 0 : round($disc, 2);
                $col9 = $area_gpr['gpr'] == 0 ? 0 : round($area_gpr['gpr'], 4);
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
                $total_gpr_lot += $cash_grossprofit + $inst_grossprofit;
                // OUTPUT TAX
                $total_output += $cash_vat + $inst_vat;

                if ($contyear >= 1976) {

                    if (count($jv1_details) == 0) {

                        $data = [
                            'contyear'      => $contyear,
                            'onlot'         => $cash_grossprofit + $inst_grossprofit,
                            'onplan'        => 0,
                            'onplanplus'    => 0
                        ];

                        array_push($jv1_details, $data);
                    } else {
                        $foundjv1 = "no";
                        foreach ($jv1_details as &$chk) {
                            if (trim($chk['contyear']) == $contyear) {
                                $chk['onlot'] += $cash_grossprofit + $inst_grossprofit;
                                $foundjv1 = "yes";
                            }
                        }
                        if ($foundjv1 == "no") {

                            $data = [
                                'contyear'      => $contyear,
                                'onlot'         => $cash_grossprofit + $inst_grossprofit,
                                'onplan'        => 0,
                                'onplanplus'    => 0
                            ];

                            array_push($jv1_details, $data);
                        }
                    }

                    $col5 = $dp == 0 ? 0 : round($dp, 2);
                    $col6 = $fp == 0 ? 0 : round($fp, 2);
                    $col7 = $inst == 0 ? 0 : round($inst, 2);

                    $data = [
                        'contyear'      => $contyear,
                        'col1'          => $col1,
                        'col2'          => $col2,
                        'col3'          => $col3,
                        'col4'          => $col4,
                        'col5'          => $col5,
                        'col6'          => $col6,
                        'col7'          => $col7,
                        'col9a'         => $col9a,
                        'coldisc'       => $coldisc,
                        'col8'          => $col8,
                        'col9'          => $col9,
                        'col10'         => $col10,
                    ];

                    array_push($gpr_lot_data[$area]['data'], $data);
                }

                $header++;

                if ($header < count($lot_details)) {
                    $data = [
                        'col11'         => $col11,
                        'col21'         => $col21,
                        'col31'         => $col31,
                        'col41'         => $col41,
                        'col51'         => $col51,
                        'col61'         => $col61,
                        'col71'         => $col71,
                        'col91'         => $col91,
                        'colx1'         => $colx1,
                        'col81'         => $col81,
                        'col101'        => $col101,
                    ];

                    $gpr_lot_data[$area]['summary'] = $data;
                }
            }
        }

        if (isset($gpr_lot_data[$area]['data'])) {
            $grand_total = [
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
                'gcol61' => $gcol61,
                'gcol71' => $gcol71,
                'gcol91' => $gcol91,
                'gcolx1' => $gcolx1,
                'gcol81' => $gcol81,
            ];

            $gpr_lot_data['summary'] =  $grand_total;
        }


        return [
            'contyear'      => $contyear,
            'lot_gpr_data'  => $gpr_lot_data,
            'jv1_details'   => $jv1_details,
            'total_output'  => $total_output,
            'total_gpr_lot' => $total_gpr_lot
        ];
    }

    public function getGrossProfitComputationPlan($brcode, $contyear, $repyear, $dis_source, $start_period, $end_period, $total_vat_plan, $total_gpr_plan, $total_output, $jv1_details)
    {
        $plan_data = array();
        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;
        $disyr = date("Y");

        for ($yr = 1990; $yr <= $disyr; $yr++) {

            // THIS WILL GET AREANAME [TRIVANTAGE, TRIVANTAGE PLUS]
            $gpr_triv = $this->getGPRAndDevCostByAreaName($brcode, $yr, $contyear, $repyear, 'TRIVANTAGE');

            // CASH
            $cash_sundries = $this->getSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'cash');
            // DOWNPAYMENT
            $downpayment_sundries = $this->getSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'dp');
            // FINANCIAL POSITION
            $fp_sundries = $this->getSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'fp');
            // INSTALLMENT
            $installment_sundries = $this->getSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'installment');

            if (
                $cash_sundries['total_debit'] != 0 || $cash_sundries['total_credit'] != 0 ||
                $downpayment_sundries['total_debit'] != 0 || $downpayment_sundries['total_credit'] != 0 ||
                $fp_sundries['total_debit'] != 0 || $fp_sundries['total_credit'] != 0 ||
                $installment_sundries['total_debit'] != 0 || $installment_sundries['total_credit'] != 0
            ) {

                $cash_vat = ($cash_sundries['total_credit'] - $cash_sundries['total_debit']) - round(($cash_sundries['total_credit'] - $cash_sundries['total_debit']) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($cash_sundries['total_credit'] - $cash_sundries['total_debit']) - ($cash_vat + $cash_cost);
                $total_vat_plan += $cash_vat;

                $col1 = ($cash_sundries['total_credit'] - $cash_sundries['total_debit']) == 0 ? 0 : round($cash_sundries['total_credit'] - $cash_sundries['total_debit'], 2);
                $col2 = $cash_vat == 0 ? 0 : round($cash_vat, 2);
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $col3 = $cash_cost == 0 ? 0 : round($cash_cost, 2);
                else $col3 = 0;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $col4 = $cash_profit == 0 ? 0 : round($cash_profit, 2);
                else $col4 = 0;

                $col5 = ($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']) == 0 ? 0 : round($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit'], 2);
                $col6 = ($fp_sundries['total_credit'] - $fp_sundries['total_debit']) == 0 ? 0 : round($fp_sundries['total_credit'] - $fp_sundries['total_debit'], 2);
                $col7 = ($installment_sundries['total_credit'] - $installment_sundries['total_debit']) == 0 ? 0 : round($installment_sundries['total_credit'] - $installment_sundries['total_debit'], 2);

                $col7a1 = ($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']) + ($fp_sundries['total_credit'] - $fp_sundries['total_debit']) + ($installment_sundries['total_credit'] - $installment_sundries['total_debit']);
                $col7a = $col7a1 == 0 ? 0 : round($col7a1, 2);

                $inst_vat = (($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']) + ($fp_sundries['total_credit'] - $fp_sundries['total_debit']) + ($installment_sundries['total_credit'] - $installment_sundries['total_debit'])) - round((($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']) + ($fp_sundries['total_credit'] - $fp_sundries['total_debit']) + ($installment_sundries['total_credit'] - $installment_sundries['total_debit'])) / 1.12, 2);
                $inst_gpr = $gpr_triv['gpr'];
                $inst_profit = round(((($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']) + ($fp_sundries['total_credit'] - $fp_sundries['total_debit']) + ($installment_sundries['total_credit'] - $installment_sundries['total_debit'])) - $inst_vat) * $inst_gpr, 2);

                // REALIZATION
                if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $inst_profit;
                else  $total_gpr_plan += $inst_profit;
                // OUTPUT TAX
                $total_output += $cash_vat + $inst_vat;

                $col8 = $inst_vat == 0 ? 0 : round($inst_vat, 2);
                $col9 = $inst_gpr == 0 ? 0 : round($inst_gpr, 4);
                $col10 = $inst_profit == 0 ? 0 : round($inst_profit, 2);

                $col11 += ($cash_sundries['total_credit'] - $cash_sundries['total_debit']);
                $col21 += $cash_vat;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $col31 += $cash_cost;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $col41 += $cash_profit;
                $col51 += ($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']);
                $col61 += ($fp_sundries['total_credit'] - $fp_sundries['total_debit']);
                $col71 += ($installment_sundries['total_credit'] - $installment_sundries['total_debit']);
                $col81 += $col7a1;
                $col91 += $inst_vat;
                $col101 += $inst_profit;

                $gcol11 += ($cash_sundries['total_credit'] - $cash_sundries['total_debit']);
                $gcol21 += $cash_vat;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $gcol31 += $cash_cost;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $gcol41 += $cash_profit;
                $gcol51 += ($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']);
                $gcol61 += ($fp_sundries['total_credit'] - $fp_sundries['total_debit']);
                $gcol71 += ($installment_sundries['total_credit'] - $installment_sundries['total_debit']);
                $gcol81 += $col7a1;
                $gcol91 += $inst_vat;
                $gcol101 += $inst_profit;

                $ggcol11 += ($cash_sundries['total_credit'] - $cash_sundries['total_debit']);
                $ggcol21 += $cash_vat;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $ggcol31 += $cash_cost;
                if (($cash_sundries['total_credit'] - $cash_sundries['total_debit']) > 0) $ggcol41 += $cash_profit;
                $ggcol51 += ($downpayment_sundries['total_credit'] - $downpayment_sundries['total_debit']);
                $ggcol61 += ($fp_sundries['total_credit'] - $fp_sundries['total_debit']);
                $ggcol71 += ($installment_sundries['total_credit'] - $installment_sundries['total_debit']);
                $ggcol81 += $col7a1;
                $ggcol91 += $inst_vat;
                $ggcol101 += $inst_profit;
                $total_vat_plan += $inst_vat;

                if ($yr >= 1976) {
                    if (count($jv1_details) == 0) {
                        $data = [
                            'contyear'      => $yr,
                            'onlot'         => 0,
                            'onplan'        => $inst_profit,
                            'onplanplus'    => 0
                        ];

                        array_push($jv1_details, $data);
                    } else {
                        $foundjv1 = "no";
                        foreach ($jv1_details as &$chk) {
                            if (trim($chk["contyear"]) == $yr) {
                                $chk['onplan'] += $inst_profit;
                                $foundjv1 = "yes";
                            }
                        }
                        if ($foundjv1 == "no") {
                            $data = [
                                'contyear'     => $yr,
                                'onlot'        => 0,
                                'onplan'       => $inst_profit,
                                'onplanplus'   => 0
                            ];

                            array_push($jv1_details, $data);
                        }
                    }

                    $data = [
                        'yr'    => $yr,
                        'col1'  => $col1,
                        'col2'  => $col2,
                        'col3'  => $col3,
                        'col4'  => $col4,
                        'col5'  => $col5,
                        'col6'  => $col6,
                        'col7'  => $col7,
                        'col7a' => $col7a,
                        'col8'  => $col8,
                        'col9'  => $col9,
                        'col10' => $col10,
                    ];

                    array_push($plan_data, $data);
                }

                $disyr = date("Y");
            }
        }

        $plan_subtotal = [
            'col11'     => $col11,
            'col21'     => $col21,
            'col31'     => $col31,
            'col41'     => $col41,
            'col51'     => $col51,
            'col61'     => $col61,
            'col71'     => $col71,
            'col81'     => $col81,
            'col91'     => $col91,
            'col101'    => $col101,
        ];

        $plan_grandtotal = [
            'gcol11'    => $gcol11,
            'gcol21'    => $gcol21,
            'gcol31'    => $gcol31,
            'gcol41'    => $gcol41,
            'gcol51'    => $gcol51,
            'gcol61'    => $gcol61,
            'gcol71'    => $gcol71,
            'gcol81'    => $gcol81,
            'gcol91'    => $gcol91,
            'gcol101'   => $gcol101,
        ];

        return [
            'plan_gpr_data'     => $plan_data,
            'plan_subtotal'     => $plan_subtotal,
            'plan_grandtotal'   => $plan_grandtotal,
            'total_vat_plan'    => $total_vat_plan,
            'total_gpr_plan'    => $total_gpr_plan,
            'total_output'      => $total_output,
            'jv1_details'       => $jv1_details
        ];
    }

    public function getGrossProfitComputationPlus($brcode, $start_period, $end_period, $contyear, $dis_source, $repyear, $total_output, $total_gpr_plan, $total_vat_plan, $jv1_details)
    {
        $plus_data = array();

        $disyr = date("Y");

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;
        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {

            // THIS WILL GET GPR PLUS
            $gpr_plus = $this->getGPRAndDevCostByAreaName($brcode, $yr, $contyear, $repyear, 'TRIVANTAGE PLUS');

            // CASH
            $cash_plus_sundries = $this->getPlusSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'cash');
            // DOWNPAYMENT
            $downpayment_plus_sundries = $this->getPlusSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'dp');
            // FINANCIAL POSITION
            $fp_plus_sundries = $this->getPlusSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'fp');
            // INSTALLMENT
            $installment_plus_sundries = $this->getPlusSundries($brcode, $dis_source, $yr, $start_period, $end_period, 'installment');

            if (
                $cash_plus_sundries['total_debit'] != 0 || $cash_plus_sundries['total_credit'] != 0 ||
                $downpayment_plus_sundries['total_debit'] != 0 || $downpayment_plus_sundries['total_credit'] != 0 ||
                $fp_plus_sundries['total_debit'] != 0 || $fp_plus_sundries['total_credit'] != 0 ||
                $installment_plus_sundries['total_debit'] != 0 || $installment_plus_sundries['total_credit'] != 0
            ) {

                $cash_vat = ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) - round(($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) - ($cash_vat + $cash_cost);
                $total_vat_plan += $cash_vat;

                $col1 = ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) == 0 ? 0 : round($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit'], 2);
                $col2 = $cash_vat == 0 ? 0 : round($cash_vat, 2);
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $col3 = $cash_cost == 0 ? 0 : round($cash_cost, 2);
                else $col3 = 0;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $col4 = $cash_profit == 0 ? 0 : round($cash_profit, 2);
                else $col4 = 0;

                $col5 = ($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']) == 0 ? 0 : round($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit'], 2);
                $col6 = ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']) == 0 ? 0 : round($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit'], 2);
                $col7 = ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit']) == 0 ? 0 : round($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit'], 2);

                $col7a1 = ($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']) + ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']) + ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit']);
                $col7a = $col7a1 == 0 ? 0 : round($col7a1, 2);

                $inst_vat = (($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']) + ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']) + ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit'])) - round((($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']) + ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']) + ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit'])) / 1.12, 2);
                $inst_gpr = $gpr_plus['gpr'];
                $inst_profit = round(((($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']) + ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']) + ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit'])) - $inst_vat) * $inst_gpr, 2);

                // REALIZATION
                if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $inst_profit;
                else  $total_gpr_plan += $inst_profit;
                // PUTPUT TAX
                $total_output += $cash_vat + $inst_vat;

                $col8 = $inst_vat == 0 ? 0 : round($inst_vat, 2);
                $col9 = $inst_gpr == 0 ? 0 : round($inst_gpr, 4);
                $col10 = $inst_profit == 0 ? 0 : round($inst_profit, 2);

                $col11 += ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']);
                $col21 += $cash_vat;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $col31 += $cash_cost;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $col41 += $cash_profit;
                $col51 += ($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']);
                $col61 += ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']);
                $col71 += ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit']);
                $col81 += $col7a1;
                $col91 += $inst_vat;
                $col101 += $inst_profit;

                $gcol11 += ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']);
                $gcol21 += $cash_vat;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $gcol31 += $cash_cost;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $gcol41 += $cash_profit;
                $gcol51 += ($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']);
                $gcol61 += ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']);
                $gcol71 += ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit']);
                $gcol81 += $col7a1;
                $gcol91 += $inst_vat;
                $gcol101 += $inst_profit;

                $ggcol11 += ($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']);
                $ggcol21 += $cash_vat;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $ggcol31 += $cash_cost;
                if (($cash_plus_sundries['total_credit'] - $cash_plus_sundries['total_debit']) > 0) $ggcol41 += $cash_profit;
                $ggcol51 += ($downpayment_plus_sundries['total_credit'] - $downpayment_plus_sundries['total_debit']);
                $ggcol61 += ($fp_plus_sundries['total_credit'] - $fp_plus_sundries['total_debit']);
                $ggcol71 += ($installment_plus_sundries['total_credit'] - $installment_plus_sundries['total_debit']);
                $ggcol81 += $col7a1;
                $ggcol91 += $inst_vat;
                $ggcol101 += $inst_profit;
                $total_vat_plan += $inst_vat;

                if ($yr >= 1976) {

                    if (count($jv1_details) == 0) {
                        $data = [
                            'contyear'      => $yr,
                            'onlot'         => 0,
                            'onplan'        => 0,
                            'onplanplus'    => $inst_profit
                        ];

                        array_push($jv1_details, $data);
                    } else {
                        $foundjv1 = "no";

                        foreach ($jv1_details as &$chk) {
                            if (trim($chk['contyear']) == $yr) {
                                $chk['onplanplus'] += $inst_profit;
                                $foundjv1 = "yes";
                            }
                        }

                        if ($foundjv1 == "no") {
                            $data = [
                                'contyear'      => $yr,
                                'onlot'         => 0,
                                'onplan'        => 0,
                                'onplanplus'   => $inst_profit
                            ];

                            array_push($jv1_details, $data);
                        }
                    }

                    $data = [
                        'yr'    => $yr,
                        'col1'  => $col1,
                        'col2'  => $col2,
                        'col3'  => $col3,
                        'col4'  => $col4,
                        'col5'  => $col5,
                        'col6'  => $col6,
                        'col7'  => $col7,
                        'col7a' => $col7a,
                        'col8'  => $col8,
                        'col9'  => $col9,
                        'col10' => $col10,
                    ];

                    array_push($plus_data, $data);
                }
            }
        }

        $plus_subtotal = [
            'col11'     => $col11,
            'col21'     => $col21,
            'col31'     => $col31,
            'col41'     => $col41,
            'col51'     => $col51,
            'col61'     => $col61,
            'col71'     => $col71,
            'col81'     => $col81,
            'col91'     => $col91,
            'col101'    => $col101,
        ];

        $plus_grandtotal = [
            'gcol11'    => $gcol11,
            'gcol21'    => $gcol21,
            'gcol31'    => $gcol31,
            'gcol41'    => $gcol41,
            'gcol51'    => $gcol51,
            'gcol61'    => $gcol61,
            'gcol71'    => $gcol71,
            'gcol81'    => $gcol81,
            'gcol91'    => $gcol91,
            'gcol101'   => $gcol101,
        ];


        return [
            'plus_gpr_data'    => $plus_data,
            'plus_subtotal'    => $plus_subtotal,
            'plus_grandtotal'  => $plus_grandtotal,
            'total_output'     => $total_output,
            'total_gpr_plan'   => $total_gpr_plan,
            'total_vat_plan'   => $total_vat_plan,
            'jv1_details'      => $jv1_details
        ];
    }

    public function getGrossProfitComputationDiscount($brcode, $start_period, $end_period, $dis_source, $repyear, $total_discount, $total_vat_disc)
    {
        $prevorsrc = "";
        $prevareaid = "";
        $header = 0;
        $printba = "no";

        $discount_data = array();

        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $col11 = $col21 = $col31 = $col41 = $col51 = 0;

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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();

        foreach ($discount_details as $row) {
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

                        $discount_subtotal =  [
                            'col11' => $col11,
                            'col21' => $col21,
                            'col31' => $col31,
                            'col41' => $col41,
                            'col51' => $col51,
                        ];

                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $areaid . '-' . $areaname;
                }

                /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                // GPR AND DEVCOST
                $area_gpr = $this->getAreaGrossProfitRatio($brcode, $areaid, $repyear, $contyear);

                $discyear1 = 0;
                $discyear2 = 0;
                $discyear = 0;

                $sundries_details = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsrc)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($sundries_details) > 0) {
                    foreach ($sundries_details as $sundries_detail) {
                        $disgrp_orsrc = $sundries_detail["orsource"];
                        $disgrp_ornum = $sundries_detail["ornumber"];
                        $discyear1 = is_null($sundries_detail["debit"]) ? 0 : floatval($sundries_detail["debit"]);
                        $discyear2 = is_null($sundries_detail["credit"]) ? 0 : floatval($sundries_detail["credit"]);

                        $area_details = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsrc)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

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
                    $disc_gpr = round($disc_netofpcfvat * $area_gpr['gpr'], 2);
                    $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                    $total_vat_disc += $disc_vat;
                    $total_discount += $disc_gpr;

                    $col1 = $discyear == 0 ? 0 : round($discyear, 2);
                    $col2 = ($disc_pcf + $disc_vat) == 0 ? 0 : round($disc_pcf + $disc_vat, 2);
                    $col3 = $disc_netofpcfvat == 0 ? 0 : round($disc_netofpcfvat, 2);
                    $col4 = $area_gpr['gpr'] == 0 ? 0 : round($area_gpr['gpr'], 4);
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

                    $data = [
                        'contyear'  => $contyear,
                        'col1'      => $col1,
                        'col2'      => $col2,
                        'col3'      => $col3,
                        'col4'      => $col4,
                        'col5'      => $col5,
                        'col6'      => $col6,
                    ];

                    array_push($discount_data, $data);
                }
            }
        }

        $sub_total = $grand_total = array();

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

        return [
            'discount_data'    => $discount_data,
            'sub_total'        => $sub_total,
            'grand_total'      => $grand_total,
            'total_discount'   => $total_discount,
            'total_vat_disc'   => $total_vat_disc
        ];
    }
}
