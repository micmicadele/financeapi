<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Finance\SalesJournalHead;
use Illuminate\Http\Request;

class UtilitiesCtrl extends Controller
{
    public function fetchDateDetails($date_from, $date_to)
    {
        $details = (object) [
            'date1' => date("m/d/Y", strtotime($date_from)),
            'date2' => date("m/d/Y", strtotime($date_to)),
            'beg_month' => date("m/d/Y", strtotime(date("m", strtotime($date_from)) . "/1/" . date("Y", strtotime($date_from)))),
            'end_month' => date("m/t/Y", strtotime($date_from)),
            'month' => date("F Y", strtotime($date_from)),
            'year' => date('Y', strtotime($date_from)),
        ];

        return $details;
    }

    public function checkSJHead(object $details, $branch_code)
    {
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->first();

        if (empty($sjhead)) {

            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }

}
