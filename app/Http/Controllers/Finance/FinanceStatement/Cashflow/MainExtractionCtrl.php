<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\Cashflow\DefaultsCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\CRBArrayCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\CRJArrayCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\DefaultArrCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\DVArrCtrl;
use App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow\JVArrCtrl;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;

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

    public function statementOfCashflow()
    {
        set_time_limit(0);

        $data = [];

        $branch_details = LBBranch::selectRaw('RTRIM(BusName) as business_name')
            ->where('BrCode', '011')
            ->first();

        $params = (object) [
            'branch_code' => '011',
            'start_period' => '2024-01-01',
            'end_period' => '2024-01-31',
            'prev_start_period' => '2023-12-01',
            'prev_end_period' => '2023-12-31',
            'business_name' => empty($branch_details) ? '' : $branch_details->business_name,
        ];

        $chart_of_accounts = $this->default_arr->getChartOfAccounts();
        $data['jv'] = $this->jv->getData($params->branch_code, $params);
        // $data['dv'] = $this->dv->getData($params->branch_code, $params);
        // $data['crb'] = $this->crb->getData($params->branch_code, $params);
        // $data['crj'] = $this->crj->getData($params->branch_code, $params);

        $default_codes = $this->default_arr->defaultArr();

        $final_arr = [];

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
                    $debit = round($account_details["debit"], 2);
                    $credit = round($account_details["credit"], 2);
                    $found = "no";
                    $cf_group = "";
                    $arr_col_key = $key . ($period == "current" ? "" : "_prev");

                    //coa
                    $coa_key = array_search([$prefix], array_column($chart_of_accounts, 'account_code'));
                    if ($coa_key !== false) {
                        $account_title = $chart_of_accounts[$coa_key]['account_name'];
                    }
                    //end coa

                    //defined codes
                    foreach ($default_codes as &$default_code) {

                        if ($debit != 0) {

                            $arr_grp = explode(',', $default_code["acctgrp"]);
                            $pref = explode('-', $default_code["group"])[0];

                            foreach ($arr_grp as $acde) {
                                $len_acde = strlen($acde);
                                $comp_acde = substr($account_code, 0, $len_acde);
                                if ($acde === $comp_acde && $pref === "d") {
                                    $default_code[$arr_col_key] = round($default_code[$arr_col_key] + $debit, 2);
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
                                    $default_code[$arr_col_key] = round($default_code[$arr_col_key] + $credit, 2);
                                    $found = "yes";
                                    break;
                                }
                            }
                            if ($found === "yes") break;
                        }
                    }
                    //end defined codes

                    if ($found == "no") {
                        if ($credit != 0) {
                            $cf_group = "r-nor";
                        } //-- Credit (Receipts)
                        if ($debit != 0) {
                            $cf_group = "d-nod";
                        } //-- Debit (Disbursements)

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

                        $final_arr[] = $data_to_insert;
                    }
                }
                //end data on type
            }
            //end loop types
        }
        //end data

        $data_to_print = array_merge($final_arr, $default_codes);
        return $data_to_print;
        $pdf = Pdf::loadView('Finance.PrintingForms.FinancialStatement.Cashflow.finance-state-of-cashflow', ['data' => $data_to_print, 'header' => $params])->setPaper('legal', 'portrait');
        return $pdf->stream('STATEMENT_OF_CASHFLOW_' . $params->branch_code . '_' . $params->start_period . '_' . $params->end_period . ".pdf");
    }

    public function cashFlow()
    {
        set_time_limit(0);

        $data = [];

        $params = (object) [
            'branch_code' => '011',
            'start_period' => '2024-01-01',
            'end_period' => '2024-01-31',
            'prev_start_period' => '2023-12-01',
            'prev_end_period' => '2023-12-31',
        ];



        return $data;
    }
}
