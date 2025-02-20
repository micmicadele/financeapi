<?php

namespace App\Http\Controllers\Finance\FinanceStatement\Cashflow\StatementOfCashflow;

use App\Http\Controllers\Controller;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use Illuminate\Http\Request;

class JVArrCtrl extends Controller
{
    //
    public function getReceiptsNonOR($brcode, $jv_like)
    {
        $data = tJvDvBody::selectRaw('RTRIM(acctcode) as acctcode')
            ->where('brcode', '=', $brcode)
            ->where('jvnumber', 'like', '%' . $jv_like . '%')
            ->whereNotIn('acctcode', ['100 500-01', '100 500-04'])
            ->get();
    }

    public function getDisbursedOD($brcode, $date_periods, $default_od)
    {
        $head = tJvDvHead::select('jvnumber')
            ->where('brcode', '=', $brcode)
            ->where('bookdate', [$date_periods->start_date, $date_periods->end_date])
            ->get();

        $data = tJvDvBody::selectRaw('RTRIM(acctcode) as acctcode')
            ->where('acctcode', 'like', '%' . $default_od . '%')
            ->whereIn('jvnumber', $head)
            ->get();
    }
}
