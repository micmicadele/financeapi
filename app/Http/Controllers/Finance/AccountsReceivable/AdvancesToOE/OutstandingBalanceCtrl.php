<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OutstandingBalanceCtrl extends Controller
{
    //
    public function draftPrint(Request $request)
    {
        $date_helper = new DateHelperCtrl();

        $advances = array();

        $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $head = (object) [
            'branch_location' => 'ETERNAL GARDENS - DAGUPAN',
            'branch_address' => 'A.B. FERNANDEZ AVE., WEST, DAGUPAN CITY',
            'acctcode' => '100 300',
            'acctname' => 'ADVANCES TO OFFICERS AND EMPLOYEES',
            'cutoff' => $date_periods->end_period,
        ];
        $body = [];

        // HERE
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.outstanding-balance',
            ['header' => $head, 'body' => $body]
        )->setPaper('a4', 'portrait');
        
        return $pdf->stream('outstanding-balance_' . $date_periods->end_period . ".pdf");
    }
}
