<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;
use PHPUnit\Framework\MockObject\Stub\ReturnStub;


final class SJUnpostCtrl
{
    public function Unpost($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);

        $no_data = $this->checkSJLot($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }
    }
    public function checkSJLot($details, $branch_code)
    {
        $no_data = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->first();

        if (empty($no_data)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }

    }
}