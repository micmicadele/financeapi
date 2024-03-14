<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\tAtNeed;
use App\Models\Finance\tCashSales;
use App\Models\Finance\tExpand;
use App\Models\Finance\tJuansLife;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tLotBuybody;
use App\Models\Finance\tLotPrice;
use App\Models\Finance\tLots;
use App\Models\Finance\tOP_Modified;
use App\Models\Finance\tOrderpayment;
use App\Models\Finance\tPNPA;
use App\Models\Finance\tSlBody;
use App\Models\Finance\tSlHead;
use App\Models\Finance\tSlLots;
use App\Models\Finance\tTrivplan;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesJournalCtrl extends Controller
{

    //--gathering of data
    public function getAllData(Request $request)
    {
        $brcode = $request->brcode;
        $date1 =  $request->date_from;
        $date2 = $request->date_to;
        $date21 = date("m/d/Y", strtotime($date1)) . " 23:59";
        $currentMonth = date("n", strtotime($date1));
        $currentYear = date("Y", strtotime($date1));
        $prevdate1 = date("Y-m-d", strtotime(date("Y", strtotime($date1)) . "-" . date("m", strtotime($date1)) . "-1"));
        $prevdate2 = date("Y-m-d", strtotime('-1 day', strtotime($prevdate1)));
        $prevdate1 = date('Y-m-d', strtotime('-1 month', strtotime($prevdate1)));

        // dd($request);
        // return;
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('posted', 1)
            ->first();
   
        if (!$sjhead) {

            $sjheadDate = SalesJournalHead::where('brcode', $brcode)
                    ->orderBy('contdate', 'desc')
                    ->first();

            if (!$sjheadDate) {
                // Handle case when no record exists for the branch
            } else {
                return response()->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }

    }
}
