<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use Illuminate\Http\Request;

class SJPrinting1Ctrl extends Controller
{
    public function checkPerArea($details, $branch_code) {

        $sj_head = SalesJournalHead::select('uid')
        ->where('brcode', $branch_code)
        ->whereBetween('contdate', [$details->date1, $details->date2])
        ->get()
        ->toArray();

        $lots = SalesJournalLot::select('headuid')
        ->whereIn('headuid', $sj_head)
        ->where('saletype', 2)
        ->first();

        if(!empty($lots))
        {
            return $sj_head;
        }
    }

    public function getLots($details, $branch_code, $area_id, $sale_type)
    {   
        $sj_lot = SalesJournalLot::select('headuid')
        ->where('areaid', $area_id)
        ->where('saletype', $sale_type)
        ->get()
        ->toArray();

        $lot_data = SalesJournalHead::where('brcode', $branch_code)
        ->whereBetween('contdate', [$details->date1, $details->date2])
        ->whereIn('uid', $sj_lot)
        ->orderBy('contno')
        ->get();

        return $lot_data;
    }

    public function getLotDetails($area_id, $head_uid)
    {
        $lot_details = SalesJournalLot::select('transtype', 'appraisal')
        ->where('headuid', $head_uid)
        ->where('areaid', $area_id)
        ->first();

        return $lot_details;
    }

    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $installment_lots = array();
        $cash_lots = array();
        $installment_trivantage = array();
        $trivantage = array();

        //details
        $branch_details = $libraries->getBranchDetails($branch_code);
        $details = $helper->fetchDateDetails($date_from, $date_to);
        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";
        $period_covered = 'Covered Period: ' . ($details->date1 == $details->date2 ? $details->date1 : $details->date1 . " - " . $details->date2);

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $period_covered = 'For the month of ' .  $details->month;
        }

        $no_data = $helper->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //installment lots        
        $lots_installment = $this->checkPerArea($details, $branch_code);

        if(count($lots_installment) > 0)
        {
            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
            ->whereIn('headuid', $lots_installment)
            ->distinct()
            ->orderBy('areaname')
            ->get();

            foreach($lot_areas as $area)
            {
                $area_id = trim($area->id);
                $area_name = trim($area->name);

                $inst_lots = $this->getLots($details, $branch_code, $area_id, 2);

                foreach($inst_lots as $data)
                {
                    $unique_id = $data->uid;
                    $contract_date = substr($data->contdate,0,10);
                    $contract_number = $data->contno;
                    $buyer = trim($data->buyer);
                    $previous_contract_number = $data->prevcn;
                    $previous_lots = $data->prevlots == 0 ? '' : $data->prevlots;
                    $previous_contract_price = $data->prevcp == 0 ? '' : $data->prevcp;
                    $remarks = '';

                    if($buyer == 'CANCELLED') {
                        $installment_lots[$area_name][] = [
                            'contract_date' => $contract_date,
                            'contract_number' => $contract_number,
                            'buyer' => $buyer,
                            'no_of_lots' => '-',
                            'lot_price' => '-',
                            'doc_fee' => '-',
                            'pcf' => '-',
                            'sales' => '-',
                            'remarks' => '-',
                        ];
                    }
                 
                    //Trans Type
                    $lot_details = $this->getLotDetails($area_id, $unique_id);

                    if(!empty($lot_details)) {
                        $transaction_type = strtoupper(trim($lot_details->transtype));
                        $appraisal = round(floatval($lot_details->appraisal),2);
                        
                    }
                }
            }

            return $installment_lots;
        }
      
    }
}
