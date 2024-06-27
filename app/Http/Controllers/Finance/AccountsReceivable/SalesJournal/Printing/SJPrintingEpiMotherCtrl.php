<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;


final class SJPrintingEpiMotherCtrl extends Controller
{
    // --SJ PRINT 4
    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $final_array = array();
        $arrsj = array();
        $arr_jv = array();
        $arrnolots = array();
        $arrentry = array();
        $arrtrivplan = array();

        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array) 
            [
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $helper->checkSJHeadEpi($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //-- Lots
        //-- Installment
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry);









        // //Trivantage
        // //-- Installment
        // $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrtrivplan);


        // //-- Lots
        // //-- CASH
        // $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry);

        // //-- Triv
        // //-- CASH
        // $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrtrivplan);


        // //complete list lots
        // $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete', );
        // $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete');

        // //complete list triv
        // $this->fetchCompleteTrivantage($details, $branch_code, 1, $final_array, 'complete', $arrtrivplan);
        // $this->fetchCompleteTrivantage($details, $branch_code, 2, $final_array, 'complete', $arrtrivplan);



        // $this->JVEntry($branch_code, 2, $arr_jv, $arrnolots, $arrentry, $arrtrivplan);
        // $this->SJEntry($details, $branch_code, 2, $arrsj);

        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal',
            ['header' => $header, 'body' => $final_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_4_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }
    public function fetchLotsByType($details, $branch_code, $sale_type)
    {
        $array_key = $list = '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $lot_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots', $array_key);
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type, $array_key)
    {
        return 'sample';
    }
}
