<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data\CRBArrayCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data\CRJArrayCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data\DefaultArrCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data\DVArrCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data\JVArrCtrl;
use App\Models\CashflowDetails;
use App\Models\CashflowHead;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MainExtractionCtrl extends Controller
{
    //statement of cashflow
    private DefaultArrCtrl $default_arr;
    private DVArrCtrl $dv;
    private JVArrCtrl $jv;
    private CRBArrayCtrl $crb;
    private CRJArrayCtrl $crj;

    public function __construct()
    {
        $this->dv = new DVArrCtrl();
        $this->jv = new JVArrCtrl();
        $this->crb = new CRBArrayCtrl();
        $this->crj = new CRJArrayCtrl();
        $this->default_arr = new DefaultArrCtrl();
    }

    public function extractStatementOfCashflow(Request $request)
    {
        set_time_limit(0);

        $data = [];

        $branch_details = LBBranch::selectRaw('RTRIM(BusName) as business_name')
            ->where('BrCode', trim($request->brcode))
            ->first();

        if (empty($branch_details)) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }

        //begin preparation of parameters
        $params = (object) [
            'branch_code' => trim($request->brcode),
            'start_period' => date('Y-m-01', strtotime($request->date_from)),
            'end_period' => date('Y-m-t', strtotime($request->date_from)),
            'prev_start_period' => date('Y-01-01', strtotime('-1 month', strtotime($request->date_from))),
            'prev_end_period' => date('Y-m-t', strtotime('-1 month', strtotime($request->date_from))),
        ];

        $is_posted = CashflowHead::select('main_id', 'posted')
            ->where('transaction_month', '=', date('F', strtotime($request->date_from)))
            ->where('transaction_year', '=', date('Y', strtotime($request->date_from)))
            ->first();

        if (!empty($is_posted) && $is_posted->posted == 1) {
            //end data
            return response()->json(['message' => 'This period has already been posted, opening print out now...']);
        }

        if (!empty($is_posted) && $request->re_extract == 0) {
            return response()->json(['message' => 'This period has already been extracted']);
        }

        //
        $cashflow_head = CashflowHead::updateOrCreate(
            ['main_id' => $is_posted?->main_id],
            [
                'brcode' => $params->branch_code,
                'transaction_month' => date('F', strtotime($request->date_from)),
                'transaction_year' => date('Y', strtotime($request->date_from)),
                'last_user' => trim($request?->UserID),
                'last_updated_at' => date('Y-m-d H:i:s'),
            ]
        );

        if ($cashflow_head) {
            $cashflow_details = CashflowDetails::where('head_uid', '=', $cashflow_head?->main_id)
                ->first();

            if (!empty($cashflow_details)) {
                CashflowDetails::where('head_uid', '=', $cashflow_head?->main_id)
                    ->delete();
            }
        }
        // end

        try {
            DB::beginTransaction();

            $chart_of_accounts = $this->default_arr->getChartOfAccounts();
            $coa_list = $this->default_arr->fetchCOAList();
            $cash_accounts = $this->default_arr->fetchCashAccount($params->branch_code);

            $dv_details = $this->dv->getData($params->branch_code, $params, $coa_list, $cash_accounts);

            $ignored_accounts = array_merge($dv_details['current']['ignored_accounts'], $dv_details['previous']['ignored_accounts']);

            $data['dv'] = ['current' => $dv_details['current']['data'], 'previous' => $dv_details['previous']['data']];
            return $data;
            $data['jv'] = $this->jv->getData($params->branch_code, $params, $coa_list, $cash_accounts);
            $data['crb'] = $this->crb->getData($params->branch_code, $params, $coa_list, $cash_accounts, $ignored_accounts);
            $data['crj'] = $this->crj->getData($params->branch_code, $params, $coa_list, $cash_accounts);

            $default_codes = $this->default_arr->defaultArr();

            $dump_arr = [];

            //loop data
            foreach ($data as $key => $type) {

                //loop 2 types (current and prev)
                foreach ($type as $period => $value) {

                    //loop data on type
                    foreach ($value as $account_details) {

                        $account_code = $account_details["account_code"];
                        $account_title = "";
                        $major = explode(' ', $account_details["account_code"])[0];
                        $prefix = explode('-', $account_details["account_code"])[0];
                        $debit = round($account_details["debit"], 4);
                        $credit = round($account_details["credit"], 4);
                        $paytype = isset($account_details["paytype"]) ? $account_details["paytype"] : "";
                        $found = "no";
                        $cf_group = "";
                        $arr_col_key = $key . ($period == "current" ? "" : "_prev");

                        //coa
                        $coa_key = array_search($prefix, array_column($chart_of_accounts, 'account_code'));
                        if ($coa_key != false) {

                            $account_title = $chart_of_accounts[$coa_key]['account_name'];
                        }

                        //end coa

                        //defined codes
                        if ($key !== 'crj') {
                            foreach ($default_codes as &$default_code) {

                                if ($debit != 0) {
                                    $arr_grp = explode(',', $default_code["acctgrp"]);
                                    $pref = explode('-', $default_code["group"])[0];

                                    foreach ($arr_grp as $acde) {
                                        $len_acde = strlen($acde);
                                        $comp_acde = substr($account_code, 0, $len_acde);
                                        if ($acde === $comp_acde && $pref === "d") {
                                            $default_code[$arr_col_key] = round($default_code[$arr_col_key] + $debit, 4);
                                            $found = "yes";
                                            break;
                                        }
                                    }
                                    if ($found === "yes") break;
                                } else if ($credit != 0) {
                                    $arr_grp = explode(',', $default_code["acctgrp"]);
                                    $pref = explode('-', $default_code["group"])[0];

                                    foreach ($arr_grp as $acde) {
                                        $len_acde = strlen($acde);
                                        $comp_acde = substr($account_code, 0, $len_acde);
                                        if ($acde === $comp_acde && $pref === "r") {
                                            $default_code[$arr_col_key] = round($default_code[$arr_col_key] + $credit, 4);
                                            $found = "yes";
                                            break;
                                        }
                                    }
                                    if ($found === "yes") break;
                                }
                            }
                        } else {
                            foreach ($dump_arr as &$final) {
                                $array_acctgrp = explode(',', $final['acctgrp']);
                                $prefix = explode('-', $final['group'])[0];

                                foreach ($array_acctgrp as $acde) {
                                    $len_acde = strlen($acde);
                                    $comp_acde = substr($account_code, 0, $len_acde);
                                    if ($acde === $comp_acde) {
                                        if ($prefix == "100 200") {
                                            $comp_title = '';
                                            if ($paytype == "cash" || $paytype == "at-need" || $paytype == "at need") {
                                                $comp_title = "CASH SALES";
                                            } else if ($paytype == "dp") {
                                                $comp_title = "DOWNPAYMENT OF INSTALLMENT SALES";
                                            } else if ($paytype == "fp") {
                                                $comp_title = "FULL PAYMENT";
                                            } else if ($paytype == "installment") {
                                                $comp_title = "INSTALLMENT COLLECTION";
                                            }

                                            foreach ($dump_arr as &$inner_final) {
                                                $rep_title = $inner_final["title"];
                                                $rep_group = $inner_final["acctgrp"];

                                                if ($rep_group == "100 200" && $rep_title == $comp_title) {
                                                    $inner_final[$arr_col_key] =  round(floatval($inner_final[$arr_col_key])  + $credit + $debit, 4);
                                                    $found = "yes";
                                                    break;
                                                }
                                            }
                                        } else {
                                            if ($debit != 0) {
                                                if ($prefix == "d") {
                                                    $final[$arr_col_key] = round(floatval($final[$arr_col_key]) +  $debit, 4);
                                                    $found = "yes";
                                                    break;
                                                }
                                            } else if ($credit != 0) {
                                                if ($prefix == "r") {
                                                    $final[$arr_col_key] = round(floatval($final[$arr_col_key]) + $credit, 4);
                                                    $found = "yes";
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                }

                                if ($found == "yes") break;
                            }
                        }

                        //end defined codes
                        if ($found == "no") {
                            if ($credit != 0) {
                                $cf_group = "r-nor";
                            }
                            //-- Credit (Receipts)
                            if ($debit != 0) {
                                $cf_group = "d-nod";
                            }
                            //-- Debit (Disbursements)

                            $data_to_insert = (array) [
                                'group' => $cf_group,
                                'acctgrp' => $prefix,
                                'title' => $account_title,
                                'dv' => 0,
                                'dv_prev' => 0,
                                'jv' => 0,
                                'jv_prev' => 0,
                                'crb' => 0,
                                'crb_prev' => 0,
                                'crj' => 0,
                                'crj_prev' => 0
                            ];

                            $data_to_insert[$arr_col_key] = $debit + $credit;

                            $dump_arr[] = $data_to_insert;
                        }
                    }
                    //end data on type
                }
                //end loop types
            }

            $merged_data = array_merge($default_codes, $dump_arr);

            //Group and Sum Duplicate Rows
            $summed_data = [];

            foreach ($merged_data as $value) {
                $key = $value['title'] . '-' . $value['acctgrp'];

                if (!isset($summed_data[$key])) {
                    $summed_data[$key] = $value;
                } else {
                    // Sum up the numeric values
                    $summed_data[$key]['dv'] += floatval($value['dv']);
                    $summed_data[$key]['dv_prev'] += floatval($value['dv_prev']);
                    $summed_data[$key]['jv'] += floatval($value['jv']);
                    $summed_data[$key]['jv_prev'] += floatval($value['jv_prev']);
                    $summed_data[$key]['crb'] += floatval($value['crb']);
                    $summed_data[$key]['crb_prev'] += floatval($value['crb_prev']);
                    $summed_data[$key]['crj'] += floatval($value['crj']);
                    $summed_data[$key]['crj_prev'] += floatval($value['crj_prev']);
                }
            }


            foreach ($summed_data as $value) {
                $array_for_details = (array) [
                    'account_code' => $value['acctgrp'],
                    'account_name' => $value['title'],

                ];

                CashflowDetails::create(['head_uid' => $cashflow_head->main_id] + $value + $array_for_details);
            }

            DB::commit();
            return response()->json(['message' => 'Extraction is finished!'], 200);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['message' => $e], 400);
        }
    }

    public function printCashFlow($brcode, $date)
    {
        set_time_limit(0);

        $branch_details = LBBranch::selectRaw('RTRIM(BusName) as business_name')
            ->where('BrCode', trim($brcode))
            ->first();

        if (empty($branch_details)) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }

        $is_extracted = CashflowHead::select('posted', 'main_id')
            ->where('transaction_month', '=', date('F', strtotime($date)))
            ->where('transaction_year', '=', date('Y', strtotime($date)))
            ->first();

        if (empty($is_extracted)) {
            return response()->json(['message' => 'No extracted data yet, please extract before printing!'], 400);
        }

        //begin preparation of parameters
        $params = (object) [
            'branch_code' => trim($brcode),
            'start_period' => date('Y-m-01', strtotime($date)),
            'end_period' => date('Y-m-t', strtotime($date)),
            'prev_start_period' => date('Y-01-01', strtotime($date)),
            'prev_end_period' => date('Y-m-t', strtotime('-1 month', strtotime($date))),
            'business_name' => trim($branch_details->business_name),
        ];

        $saved_arr = CashflowDetails::where('head_uid', '=', $is_extracted->main_id)
            ->orderBy('account_name')
            ->orderBy('account_code')
            ->get();

        $merged_data =  $saved_arr;

        $summed_data = [];

        if (empty($is_posted)) {
            foreach ($merged_data as $value) {
                $key = $value['account_name'] . '-' . $value['account_code'];

                if (!isset($summed_data[$key])) {
                    $summed_data[$key] = $value;
                } else {
                    // Sum up the numeric values
                    $summed_data[$key]['dv'] += floatval($value['dv']);
                    $summed_data[$key]['dv_prev'] += floatval($value['dv_prev']);
                    $summed_data[$key]['jv'] += floatval($value['jv']);
                    $summed_data[$key]['jv_prev'] += floatval($value['jv_prev']);
                    $summed_data[$key]['crb'] += floatval($value['crb']);
                    $summed_data[$key]['crb_prev'] += floatval($value['crb_prev']);
                    $summed_data[$key]['crj'] += floatval($value['crj']);
                    $summed_data[$key]['crj_prev'] += floatval($value['crj_prev']);
                }
            }
        }

        $final_arr = (array) [
            'RECEIPTS' => (array) ['OPERATING RECEIPTS' => [], 'NON-OPERATING RECEIPTS' => [], 'OTHER RECEIPTS' => [], 'FUND TRANSFER' => []],
            'DISBURSEMENTS' => (array) ['OPERATING DISBURSEMENTS' => [], 'NON-OPERATING DISBURSEMENTS' => [], 'REMITTANCES' => []],
        ];

        //Reassign Summed Data into Final Array
        foreach ($summed_data as $value) {
            $group = $value['group'];

            switch ($group) {
                case 'r-or':
                    $final_arr['RECEIPTS']['OPERATING RECEIPTS'][] = $value;
                    break;
                case 'r-nor':
                    $final_arr['RECEIPTS']['NON-OPERATING RECEIPTS'][] = $value;
                    break;
                case 'r-ftf':
                    $final_arr['RECEIPTS']['FUND TRANSFER'][] = $value;
                    break;
                case 'd-od':
                    $final_arr['DISBURSEMENTS']['OPERATING DISBURSEMENTS'][] = $value;
                    break;
                case 'd-nod':
                    $final_arr['DISBURSEMENTS']['NON-OPERATING DISBURSEMENTS'][] = $value;
                    break;
                case 'd-rem':
                    $final_arr['DISBURSEMENTS']['REMITTANCES'][] = $value;
                    break;
                case 'd-ftt':
                    $final_arr['DISBURSEMENTS']['FUND TRANSFER'][] = $value;
                    break;
            }
        }

        $pdf = Pdf::loadView('Finance.Gardens.PrintingForms.FinancialStatement.Cashflow.finance-state-of-cashflow', ['data' => $final_arr, 'header' => $params])->setPaper('a4', 'landscape');
        return $pdf->stream('STATEMENT_OF_CASHFLOW_' . $params->branch_code . '_' . $params->start_period . '_' . $params->end_period . ".pdf");
    }

    public function postStatementOfCashflow(Request $request)
    {
        set_time_limit(0);
        DB::beginTransaction();
        try {
            $check_if_with_data = CashflowHead::select('posted', 'main_id')
                ->where('transaction_month', '=', date('F', strtotime($request->date_from)))
                ->where('transaction_year', '=', date('Y', strtotime($request->date_from)))
                ->first();

            if (empty($check_if_with_data)) {
                return response()->json(['message' => 'No extracted data, please extract first before posting!'], 400);
            }

            if ($check_if_with_data->posted == 1) {
                return response()->json(['message' => 'Data is already posted, printing statement now...']);
            }

            CashflowHead::where('transaction_month', '=', date('F', strtotime($request->date_from)))
                ->where('transaction_year', '=', date('Y', strtotime($request->date_from)))
                ->update(['posted' => 1]);

            DB::commit();
            return response()->json(['message' => 'Statement of cashflow for this period has been posted!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['message' => $e], 400);
        }
    }
}
