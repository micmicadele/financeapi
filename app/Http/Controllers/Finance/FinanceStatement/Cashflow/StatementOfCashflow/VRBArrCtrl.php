<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\CRJHead;
use Illuminate\Http\Request;

class VRBArrCtrl extends Controller
{
    //
    public function getReceipts($brcode, $date_periods)
    {
        $data = CRJHead::select('acctcode')
            ->innerJoin('fin_tbl_crjsundries', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjsundries.headuid')
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date_periods->start_date, $date_periods->end_date])
            ->where('fin_tbl_crjsundries.acctcode', 'like', '%' . '%')
            ->where('fin_tbl_crjsundries.ornumber', '=', 'fin_tbl_crjhead.ornumber')
            ->where('fin_tbl_crjsundries.credit', '>', 0)
            ->get();
    }
}
