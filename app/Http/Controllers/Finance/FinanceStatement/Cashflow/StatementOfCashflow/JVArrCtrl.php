<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JVArrCtrl extends Controller
{
    //
    public function getData($brcode, $date_periods)
    {
        $final_arr = (array) [
            'previous' => [],
            'current' => [],
        ];

        $final_arr['current'][] = $this->getJVDetails($brcode, $date_periods, '');
        $final_arr['previous'][] = $this->getJVDetails($brcode, $date_periods, 'prev_');

        return $final_arr;
    }

    public function getJVDetails($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $jv_data = $this->getJVData($brcode, $date_periods, $key);
        $cash_coa = $this->fetchCashAccount($brcode);
        $final_data = [];

        foreach ($jv_data as $jv) {
            $jv_number = $jv?->jvnumber;

            //skip if null
            if (is_null($jv_number)) {
                continue;
            }

            // check if dv has cash accounts
            $jv_detail_cash_accts = tJvDvBodyDetail::where('brcode', $brcode)
                ->where('jvnumber', $jv_number)
                ->where(function ($query) {
                    $query->where(DB::raw("LEFT(acctcode,8)"), '100 100-')
                        ->orWhere('acctcode', '100 100');
                })
                ->first();

            $jv_body_cash_accts = tJvDvBody::select('jvnumber')
                ->where('brcode', $brcode)
                ->where('jvnumber', $jv_number)
                ->where(function ($query) {
                    $query->where(DB::raw("LEFT(acctcode,8)"), '100 100-')
                        ->orWhere('acctcode', '100 100');
                })
                ->first();

            if (empty($jv_detail_cash_accts) && empty($jv_body_cash_accts)) {
                continue;
            }

            // Detail
            $JV_DATA = tJvDvBodyDetail::where('brcode', $brcode)
                ->where('jvnumber', $jv_number)
                ->get();

            if (count($JV_DATA) == 0) {
                $JV_DATA = tJvDvBody::where('brcode', $brcode)
                    ->where('jvnumber', $jv_number)
                    ->get();
            }

            // check accounts
            $account_count = 0;
            foreach ($JV_DATA as $DV_DETAILS) {
                $account_code = trim($DV_DETAILS->acctcode);

                $coa_list = LBCoa::select('acctcode')
                    ->where('brcode', $brcode)
                    ->where('acctcode', $account_code)
                    ->first();

                if (!empty($coa_list)) {
                    $account_count++;
                }

                if ($account_code == "100 100-02-54" || $account_code == "200 100") {
                    $account_count++;
                }
            }

            // validate
            if ($account_count != 2) {
                $transtype = "receipt";

                foreach ($JV_DATA as $JV_DETAILS) {
                    $account_code = trim($JV_DETAILS->acctcode);
                    $account_name = trim(utf8_encode($JV_DETAILS->acctname));
                    $debit = round(floatval($JV_DETAILS->debit), 2);
                    $credit = round(floatval($JV_DETAILS->credit), 2);

                    $addme = "yes";

                    foreach ($cash_coa as $cash) {
                        $cash_account_code = trim($cash["acctcode"]);
                        if ($account_code == $cash_account_code) {
                            if ($credit > 0) {
                                $transtype = "disburse";
                                break;
                            }
                        }

                        if ($account_code == $cash_account_code) {
                            $addme = "no";
                            break;
                        }
                    }

                    if ($addme == "yes") {
                        $final_data[] = (array) [
                            "account_code" => $account_code,
                            "account_name" => $account_name,
                            "debit" => $debit,
                            "credit" => $credit,
                            "refno" => $jv_number,
                            "trans" => $transtype
                        ];
                    }
                }
            }
        }

        return $final_data;
    }

    public function getJVData($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $dv = tJvDvHead::select('jvnumber')
            ->where('brcode', $brcode)
            ->where('cancelled', 0)
            ->whereBetween(DB::raw('CAST(bookdate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
            ->distinct('jvnumber')
            ->orderBy('jvnumber')
            ->get();

        return $dv;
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
