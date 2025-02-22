<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\Tdvbodydetail;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRBArrayCtrl extends Controller
{
    public function getData($brcode, $date_periods)
    {
        $final_arr = (array) [
            'previous' => [],
            'current' => [],
        ];

        $final_arr['current'][] = $this->getCRBDetails($brcode, $date_periods, '');
        $final_arr['previous'][] = $this->getCRBDetails($brcode, $date_periods, 'prev_');

        return $final_arr;
    }

    public function getCRBDetails($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $crb_data = $this->getCRBData($brcode, $date_periods, $key);
        $final_data = [];

        foreach ($crb_data as $dv) {
            $dv_number = $dv?->dvnumber;
            $check_number = $dv?->checknumber;
            $check_amount = $dv?->checkamount;
            $vouchers_payable = 0;

            //skip if null
            if (is_null($dv_number)) {
                continue;
            }

            $skipme = "no";

            // foreach ($arr_ignored as $rec) {
            //     $ignored_dv_number = trim($rec->dvnumber);
            //     if ($ignored_dv_number == $dv_number) {
            // $skipme = "yes";}
            // }

            if ($skipme == "yes") continue;

            // Detail
            $CRB_DATA = DVBodyDetail::where('brcode', $brcode)
                ->where('dvnumber', $dv_number)
                ->get();

            if (count($CRB_DATA) == 0) {
                $CRB_DATA = DVBody::where('brcode', $brcode)
                    ->where('dvnumber', $dv_number)
                    ->get();
            }

            foreach ($CRB_DATA as $CRB_DETAILS) {
                $account_code = trim($CRB_DETAILS->acctcode);
                $account_name = trim(utf8_encode($CRB_DETAILS->acctname));
                $debit = round(floatval($CRB_DETAILS->debit), 2);
                $credit = round(floatval($CRB_DETAILS->credit), 2);

                if (trim($account_code) == "200 100") {
                    $vouchers_payable = round(floatval($credit), 2) - round(floatval($debit), 2);
                }
            }

            if ($vouchers_payable > 0) {
                $rate = round($check_amount / $vouchers_payable, 10);
                if ($rate > 1) $rate = 1;

                foreach ($CRB_DATA as $CRB_DETAILS) {
                    $account_code = trim($CRB_DETAILS->acctcode);
                    $account_name = trim(utf8_encode($CRB_DETAILS->acctname));
                    $debit = round(floatval($CRB_DETAILS->debit), 2);
                    $credit = round(floatval($CRB_DETAILS->credit), 2);

                    if (trim($account_code) != "200 100") {
                        $final_data[] = (array) [
                            "account_code" => $account_code,
                            "account_name" => $account_name,
                            "debit" => $debit,
                            "credit" => $credit,
                            "refno" => $dv_number,
                            "trans" => "disburse"
                        ];
                    }
                }
            }
        }

        return $final_data;
    }

    public function getCRBData($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $crb = DVCheckData::select('dvnumber', 'checknumber', 'checkamount')
            ->where('brcode', $brcode)
            ->whereBetween(DB::raw('CAST(checkdate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
            ->orderBy('checkdate')
            ->orderBy('checknumber')
            ->get();

        return $crb;
    }
}
