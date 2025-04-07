<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\LBCoa;
use Illuminate\Http\Request;

class DefaultArrCtrl extends Controller
{
    public function defaultArr()
    {
        $arr_report = [];

        // Initialize the first four items
        $acct_titles = [
            "CASH SALES",
            "DOWNPAYMENT OF INSTALLMENT SALES",
            "FULL PAYMENT",
            "INSTALLMENT COLLECTION"
        ];

        foreach ($acct_titles as $acct_title) {
            $arr_report[] = [
                "group" => "r-or",
                "acctgrp" => "100 200",
                "title" => $acct_title,
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ];
        }

        // Add the remaining items
        $additional_items = [
            [
                "group" => "r-or",
                "acctgrp" => "400 200",
                "title" => "INTEREST INCOME",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "r-or",
                "acctgrp" => "400 300",
                "title" => "INTERMENT FEES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "r-or",
                "acctgrp" => "200 500-01",
                "title" => "EVAT - OUTPUT TAX",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "r-ftf",
                "acctgrp" => "200 1000",
                "title" => "FUND TRANSFER FROM EGMPC GROUP",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "1000 330,1100 330,600 370,700 370,901 330,902 330,903 330,904 330,905 380,906 330,907 330",
                "title" => "ADVERTISING",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "501 110-01",
                "title" => "BASIC COMM. ON CASH SALES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "1000 340,1100 340,503 210,600 400,700 410,800 370,901 340,902 340,903 340,904 350,905 340,906 340,907 340",
                "title" => "MEETINGS AND CONFERENCES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 300",
                "title" => "MISCELLANEOUS EXPENSES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "1000 280,1100 280,503 180,600 290,700 290,800 280,901 280,902 280,903 280,904 280,905 280,906 280,907 280",
                "title" => "OFFICE SUPPLIES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "1000 320,1100 320,600 330,700 330,901 320,902 320,903 320,904 320,905 320,906 320,907 320",
                "title" => "POSTAL SERVICES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 220",
                "title" => "PROGRAM EXPENSES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 310",
                "title" => "PROJECT EXPENSES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "1000 290,1100 290,600 300,700 300,901 290,902 290,903 290,904 290,905 290,906 290,907 290",
                "title" => "RENTAL EXPENSE",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 230",
                "title" => "REPAIR AND MAINTENANCE EXPENSES",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 410",
                "title" => "SCHOLARSHIP GRANTS",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ],
            [
                "group" => "d-od",
                "acctgrp" => "503 350",
                "title" => "TRAVELING EXPENSE",
                "dv" => 0,
                "dv_prev" => 0,
                "jv" => 0,
                "jv_prev" => 0,
                "crb" => 0,
                "crb_prev" => 0,
                "crj" => 0,
                "crj_prev" => 0
            ]
        ];

        $arr_report = array_merge($arr_report, $additional_items);

        return $arr_report;
    }

    public function getChartOfAccounts()
    {
        $coa = LBCoa::selectRaw('acctcode as account_code, acctname as account_name')
            ->distinct('acctcode')
            ->distinct('acctname')
            ->orderBy('acctcode')
            ->get()
            ->toArray();

        foreach ($coa as &$value) {
            $value['account_code'] = trim(strtoupper($value['account_code']));
            $value['account_name'] = trim(strtoupper($value['account_name']));
            $value['prefix'] = explode('-', $value['account_code'])[0];
        }

        return $coa;
    }

    public function fetchCashAccount($brcode)
    {
        $accounts = LBCoa::select('acctcode', 'acctname')
            ->where('brcode', '=', $brcode)
            ->distinct()
            ->orderBy('acctcode')
            ->get();

        return $accounts;
    }

    public function fetchCOAList()
    {
        $accounts = LBCoa::select('acctcode', 'acctname')
            ->distinct()
            ->orderBy('acctcode')
            ->get();

        return $accounts;
    }
}
