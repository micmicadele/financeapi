<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBodyDetail;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;

class CRBArrayCtrl extends Controller
{
    //

    public function getNonOperatingReceipts($brcode, $date_periods)
    {

        $check_data = DVCheckData::select('dvnumber')
            ->where('brcode', '=', $brcode)
            ->whereBetween('checkdate', [$date_periods->start_period, $date_periods->end_period])
            ->whereNotIn('acctcode', ['100 500-01', '100 500-04'])
            ->get();

        $data = DVBodyDetail::select('acctcode')
            ->where('brcode', '=', $brcode)
            ->where('acctcode', 'like', '%' . '%')
            ->whereIn('dvnumber', $check_data)
            ->get();
    }
}
