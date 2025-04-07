<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\Data;

use App\Http\Controllers\Controller;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\Fin_tbl_crjhead;
use App\Models\Libraries\Finance\LBCoa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJArrayCtrl extends Controller
{
    public function getData($brcode, $date_periods, $coa_list, $cash_accounts)
    {
        $final_arr = (array) [
            'previous' => [],
            'current' => [],
        ];

        $final_arr['current'] = $this->getCRJDetails($brcode, $date_periods, '', $coa_list, $cash_accounts);
        $final_arr['previous'] = $this->getCRJDetails($brcode, $date_periods, 'prev_', $coa_list, $cash_accounts);

        return $final_arr;
    }

    public function getCRJDetails($brcode, $date_periods, $key, $coa = [], $cash_accounts = [])
    {
        $crj_data = $this->getCRJData($brcode, $date_periods, $key);
        $sundries = $this->getSundries($brcode, $date_periods, $key);

        $final_data = [];

        foreach ($crj_data as $crj) {
            $or_number = $crj?->ornumber;
            $crj_id = intval($crj?->headuid);
            $principal = round(floatval($crj?->principal), 4);
            $interest = round(floatval($crj?->interest), 4);
            $vat = round(floatval($crj?->vat), 4);
            $paytype = is_null($crj?->paytype) ? "" : strtolower(trim($crj?->paytype));

            $int_lot = $interest - $vat;

            $addme = "no";

            $cash_checks = CRJSundries::selectRaw('RTRIM(acctcode) as acctcode')
                ->where('headuid', $crj_id)
                ->get();

            // crj
            foreach ($cash_checks as $chck) {
                $chck_account_code = trim($chck->acctcode);

                foreach ($cash_accounts as $cash) {
                    $cash_account_code = trim($cash->acctcode);
                    if ($chck_account_code == $cash_account_code) {
                        $addme = "yes";
                        break;
                    }
                }
            }

            if ($addme == "yes") {
                if (!is_null($or_number) && !empty($or_number)) {
                    if ($paytype == "cash" || $paytype == "installment" || $paytype == "dp" || $paytype == "fp") {

                        if ($principal != 0) {
                            $final_data[] = (array) [
                                "account_code" => '100 200-01',
                                "account_name" => 'CONTRACTS RECEIVABLE LOT',
                                "debit" => 0,
                                "credit" => $principal,
                                "refno" => $or_number,
                                "trans" => 'receipt'
                            ];
                        }
                    }

                    if ($int_lot != 0) {
                        $final_data[] = (array) [
                            "account_code" => '400 200-01',
                            "account_name" => 'INTEREST INCOME - LOT',
                            "debit" => 0,
                            "credit" => $int_lot,
                            "refno" => $or_number,
                            "paytype" => $paytype,
                            "trans" => 'receipt'
                        ];
                    }

                    if ($vat != 0) {
                        $final_data[] = (array) [
                            "account_code" => '200 500-01',
                            "account_name" => 'EVAT - OUTPUT TAX',
                            "debit" => 0,
                            "credit" => $vat,
                            "refno" => $or_number,
                            "paytype" => $paytype,
                            "trans" => 'receipt'
                        ];
                    }
                }
            }
        }

        // Sundries
        foreach ($sundries as $sund) {
            //
            $or_number = $sund?->ornumber;
            $crj_id = intval($sund?->headuid);
            $principal = round(floatval($sund?->principal), 4);
            $interest = round(floatval($sund?->interest), 4);
            $vat = round(floatval($sund?->vat), 4);
            $paytype = is_null($sund?->paytype) ? "" : strtolower(trim($sund?->paytype));

            $int_lot = $interest - $vat;

            $addme = "no";

            $cash_checks = CRJSundries::selectRaw('RTRIM(acctcode) as acctcode')
                ->where('headuid', $crj_id)
                ->get();

            // crj
            foreach ($cash_checks as $chck) {
                $chck_account_code = trim($chck->acctcode);

                foreach ($cash_accounts as $cash) {
                    $cash_account_code = trim($cash->acctcode);
                    if ($chck_account_code == $cash_account_code) {
                        $addme = "yes";
                        break;
                    }
                }
            }

            if ($addme == "yes") {
                if (!is_null($or_number) && !empty($or_number)) {
                    if ($paytype == "cash" || $paytype == "installment" || $paytype == "dp" || $paytype == "fp") {

                        if ($principal != 0) {
                            $final_data[] = (array) [
                                "account_code" => '100 200-01',
                                "account_name" => 'CONTRACTS RECEIVABLE LOT',
                                "debit" => 0,
                                "credit" => $principal,
                                "refno" => $or_number,
                                "trans" => 'receipt'
                            ];
                        }
                    }

                    if ($int_lot != 0) {
                        $final_data[] = (array) [
                            "account_code" => '400 200-01',
                            "account_name" => 'INTEREST INCOME - LOT',
                            "debit" => 0,
                            "credit" => $int_lot,
                            "refno" => $or_number,
                            "paytype" => $paytype,
                            "trans" => 'receipt'
                        ];
                    }

                    if ($vat != 0) {
                        $final_data[] = (array) [
                            "account_code" => '200 500-01',
                            "account_name" => 'EVAT - OUTPUT TAX',
                            "debit" => 0,
                            "credit" => $vat,
                            "refno" => $or_number,
                            "paytype" => $paytype,
                            "trans" => 'receipt'
                        ];
                    }
                }
            }
        }

        return $final_data;
    }

    public function getCRJData($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $crj = Fin_tbl_crjhead::select('fin_tbl_crjlot.*')
            ->leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjhead.orstatus', 'GOOD')
            ->whereBetween(DB::raw('CAST(fin_tbl_crjhead.ordate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
            ->where('fin_tbl_crjhead.posted', 1)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->get();

        return $crj;
    }

    public function getSundries($brcode, $date_periods, $key)
    {
        $start_date = $key . 'start_period';
        $end_date = $key . 'end_period';

        $crj = Fin_tbl_crjhead::select('table1.*')
            ->leftJoin(DB::raw("(SELECT fin_tbl_crjsundries.*, acctname FROM fin_tbl_crjsundries LEFT JOIN lbCoA ON fin_tbl_crjsundries.acctcode=lbCoA.acctcode) as table1"), 'fin_tbl_crjhead.uid', '=', 'table1.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjhead.orstatus', 'GOOD')
            ->whereBetween(DB::raw('CAST(fin_tbl_crjhead.ordate as date)'), [$date_periods->$start_date, $date_periods->$end_date])
            ->where('fin_tbl_crjhead.posted', 1)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->get();

        return $crj;
    }
}
