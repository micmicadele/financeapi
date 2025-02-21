<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Treasury\DVCheckData;
use Illuminate\Support\Facades\DB;

class DVArrCtrl extends Controller
{
    //
    public function getData($brcode, $date_periods)
    {
        $final_arr = (array) [
            'previous' => [],
            'current' => [],
        ];

        $final_arr['current'][] = $this->getDVDetails($brcode, $date_periods, '');
        $final_arr['previous'][] = $this->getDVDetails($brcode, $date_periods, 'prev_');

        return $final_arr;
    }

    public function getDVDetails($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $dv_data = $this->getDVData($brcode, $date_periods, $key);
        $cash_coa = $this->fetchCashAccount($brcode);
        $final_data = [];

        foreach ($dv_data as $dv) {
            $dv_number = $dv?->dvnumber;
            $pdc_amount = 0;

            //skip if null
            if (is_null($dv_number)) {
                continue;
            }

            // check if cancelled
            $check_if_cancelled = DVHead::select('cancelled', 'canceldate')
                ->where('brcode', $brcode)
                ->where('dvnumber', $dv_number)
                ->first();

            if (empty($check_if_cancelled)) {
                continue;
            }

            if (intval($check_if_cancelled->cancelled) == 1 && (is_null($check_if_cancelled->canceldate) || ($check_if_cancelled->canceldate >= $date_periods->$start_date && $check_if_cancelled->canceldate <= $date_periods->$end_date))) {
                continue;
            }

            // Check if PDC
            $pdc = DVCheckData::selectRaw(
                'SUM(checkamount) as check_amount'
            )
                ->where('dvnumber', $dv_number)
                ->where('brcode', $brcode)
                ->whereBetween(DB::raw('CAST(checkdate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
                ->first();

            $pdc_amount += !empty($pdc) ? round($pdc->check_amount, 4) : 0.0;

            // check if dv has cash accounts
            $dv_detail_cash_accts = DVBodyDetail::select('dvnumber')
                ->where('brcode', $brcode)
                ->where('dvnumber', $dv_number)
                ->where(function ($query) {
                    $query->where(DB::raw("LEFT(acctcode,8)"), '100 100-')
                        ->orWhere('acctcode', '100 100');
                })
                ->first();

            $dv_body_cash_accts = DVBody::select('dvnumber')
                ->where('brcode', $brcode)
                ->where('dvnumber', $dv_number)
                ->where(function ($query) {
                    $query->where(DB::raw("LEFT(acctcode,8)"), '100 100-')
                        ->orWhere('acctcode', '100 100');
                })
                ->first();

            if (empty($dv_detail_cash_accts) && empty($dv_body_cash_accts)) {
                continue;
            }

            // Detail
            $DV_DATA = DVBodyDetail::where('brcode', $brcode)
                ->where('dvnumber', $dv_number)
                ->get();

            if (count($DV_DATA) == 0) {
                $DV_DATA = DVBody::where('brcode', $brcode)
                    ->where('dvnumber', $dv_number)
                    ->get();
            }

            // check accounts
            $account_count = 0;
            $ignored_accts = [];
            foreach ($DV_DATA as $DV_DETAILS) {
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
                    if ($account_code == "200 100") $ignored_accts[] = array("dv_number" => $dv_number);
                }
            }

            // validate
            if ($account_count != 2) {
                $transtype = "receipt";


                foreach ($DV_DATA as $DV_DETAILS) {
                    $account_code = trim($DV_DETAILS->acctcode);
                    $account_name = trim(utf8_encode($DV_DETAILS->acctname));
                    $debit = round(floatval($DV_DETAILS->debit), 2);
                    $credit = round(floatval($DV_DETAILS->credit), 2);

                    if ($pdc_amount > 0) {
                        $credit = $pdc_amount;
                    }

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
                            "refno" => $dv_number,
                            "trans" => $transtype
                        ];
                    }
                }
            }
        }

        return $final_data;
    }

    public function getDVData($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $dv = DVHead::select('dvnumber')
            ->where('brcode', $brcode)
            ->whereBetween(DB::raw('CAST(dvdate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
            ->distinct('dvnumber')
            ->orderBy('dvnumber')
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
