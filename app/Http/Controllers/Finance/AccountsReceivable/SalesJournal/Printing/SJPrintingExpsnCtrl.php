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



final class SJPrintingExpsnCtrl extends Controller
{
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
                'title' => 'SALES JOURNAL',
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        // $no_data = $helper->checkSJLot($details, $branch_code);
        // if ($no_data) {
        //     return $no_data;
        // }


        //-- Lots
        //-- Installment

        //$this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry);

        //Trivantage
        //-- Installment
        return $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrentry, $arrtrivplan);
        return $final_array;
        //-- CASH
        //-- Lot
        //$this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrjvent);

        //-- COMPLETE
        //-- Lot
        // $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete', );

    }
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, &$arrentry, &$arrtrivplan, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        if ($array_key != 'COMPLETE') {

            ///INSTALLMENT & CASH
            $triv_installment = $this->checkTrivInstallment($details, $branch_code, $sale_type, $array_key);
        } else {
            ///Complete
            $triv_installment = $this->checkTrivInstallment($details, $branch_code, $sale_type, $array_key);
        }

        if (!empty($triv_installment)) {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = "";

            $triv_data = $this->getLotsTriv($details, $branch_code, $sale_type);
            foreach ($triv_data as $triv) {
                $head_uid = $triv->uid;
                $contract_date = $triv->contdate;
                $contract_number = $triv->contno;
                $buyer = $triv->buyer;
                $remarks = '';

                $base_array = (object) [
                    'contract_date' => $contract_date,
                    'contract_number' => $contract_number,
                    'buyer' => $buyer,
                    'no_of_lots' => '',
                    'lot_price' => '',
                    'doc_fee' => '',
                    'pcf' => '',
                    'sales' => '',
                    'remarks' => $remarks,
                ];
                if ($buyer == 'CANCELLED') {
                    continue;
                }

                //-- Plan  
                if ($array_key != 'COMPLETE') {
                    $plan_price = 0;

                    $triv_plan_details = SalesJournalTrivantage::
                        where('headuid', $head_uid)
                        ->where('saletype', $sale_type)
                        ->get();

                    foreach ($triv_plan_details as $row11) {
                        if (empty($trivtypes)) {
                            $trivtypes = trim(strtoupper($row11->trivtype));
                            $arrtrivplan[] = ["trivtype" => $row11["trivtype"], "planprice" => $row11["planprice"], "vat" => $row11["vat"], "sales" => $row11["sales"], "saletype" => $row11["saletype"]];
                        }
                    }
                }
                if ($array_key != 'COMPLETE') {
                    //-- Plan
                    $rs_details = SalesJournalTrivantage::select(
                        DB::raw('SUM(planprice) as plan_price'),
                        DB::raw('SUM(sales) as sales')
                    )
                        // ->where('headuid', $head_uid)
                        ->where('saletype', $sale_type)
                        ->first();
                } else {
                    //-- Plan
                    $rs_details = SalesJournalTrivantage::select(
                        DB::raw('SUM(planprice) as plan_price'),
                        DB::raw('SUM(sales) as sales')
                    )
                        ->where('headuid', $head_uid)
                        ->first();
                }
                $plan_price = is_null($rs_details->plan_price) ? 0 : round(floatval($rs_details->plan_price), 2);
                if (($plan_price) > 0) {
                    $plan_price = round(floatval($rs_details->plan_price), 2);
                    $sales = round(floatval($rs_details->sales), 2);

                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;

                    $inst_total_contrec += $plan_price;
                    $inst_total_sales += $sales;

                    $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
                }
            }
            if ($array_key != 'COMPLETE') {
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => strtolower($array_key),
                    "payfor" => "plan",
                    "triv" => $trivtypes,
                ];
            }
        }
    }
    public function getLotsTriv($details, $branch_code, $sale_type)
    {
        $areaGpr = areaGPR::where('brcode', '<>', $branch_code)
            // ->where('bookcode', $branch_code)
            ->pluck('areaid')
            ->toArray();

        $sj_lot = SalesJournalLot::where('areaid', $areaGpr)
            ->pluck('headuid')
            ->toArray();


        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);

        $results = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $lot_data = SalesJournalHead::where('brcode', '<>', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                //TODO:remove ->whereIn('uid', $chunk)
                ->limit(3)
                ->orderBy('contno')
                ->get();

            $results = $results->merge($lot_data);
        }
        return $results;
    }
    public function checkTrivInstallment($details, $branch_code, $sale_type, $array_key)
    {

        $sj_head_uids = SalesJournalHead::where('brcode', '<>', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();


        $areaGpr = areaGPR::where('brcode', '<>', $branch_code)
            ->where('bookcode', $branch_code)
            ->pluck('areaid')
            ->toArray();

        $results = collect();
        $chunkSize = 2000;



        if (!empty($sj_head_uids)) {
            $sj_head_chunks = array_chunk($sj_head_uids, $chunkSize);

            foreach ($sj_head_chunks as $chunk) {

                $sj_lot_headuids = SalesJournalLot::whereIn('headuid', $chunk)
                    // ->whereIn('areaid', $areaGpr)
                    ->pluck('headuid')
                    ->toArray();

                if (!empty($sj_lot_headuids)) {
                    $sj_lot_chunks = array_chunk($sj_lot_headuids, $chunkSize);

                    foreach ($sj_lot_chunks as $sj_lot_chunk) {
                        if ($array_key !== 'COMPLETE') {
                            $sj_triv = SalesJournalTrivantage::whereIn('headuid', $sj_lot_chunk)
                                ->where('saletype', $sale_type)
                                ->take(1)
                                ->first();
                        } else {
                            $sj_triv = SalesJournalTrivantage::whereIn('headuid', $sj_lot_chunk)
                                ->take(1)
                                ->first();
                        }
                        if (!empty($sj_triv)) {
                            $results = $results->merge($sj_triv);

                        }
                    }
                }
            }
        } else {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
        return $results;
    }

    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lot_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots', $array_key);

        if (!empty($lot_installment)) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per Area
            $rs_area = $this->checkLotArea($branch_code, $details);
            foreach ($rs_area as $area) {
                $area_id = trim($area->areaid);
                $area_name = trim($area->areaname);
                $nyear = date("Y", strtotime($details->date1));

                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_misc = 0;
                $inst_area_sales = 0;

                if ($array_key != 'COMPLETE') {
                    $devcost = 0;
                    //-- Dev Cost
                    $rsdc = areaGPR::select('devcost')
                        // ->where('brcode', '<>', $branch_code)
                        // ->where('bookcode', $branch_code)
                        ->where('areaid', $area_id)
                        ->where('nyear', $nyear)
                        ->first();
                    if ($rsdc != null) {
                        foreach ($rsdc as $row) {
                            $devcost == round(floatval($row), 2);
                        }
                    }
                }


                $inst_lots = $this->getLots($details, $branch_code, $area_id, $sale_type, $array_key);

                foreach ($inst_lots as $data) {
                    $unique_id = $data->uid;
                    $contract_date = substr($data->contdate, 0, 10);
                    $contract_number = $data->contno;
                    $buyer = trim($data->buyer);
                    $previous_contract_number = $data->prevcn;
                    $previous_lots = $data->prevlots == 0 ? '' : $data->prevlots;
                    $previous_contract_price = $data->prevcp == 0 ? '' : $data->prevcp;
                    $remarks = '';

                    $base_array = (object) [
                        'contract_date' => $contract_date,
                        'contract_number' => $contract_number,
                        'buyer' => $buyer,
                        'no_of_lots' => '',
                        'lot_price' => '',
                        'doc_fee' => '',
                        'pcf' => '',
                        'sales' => '',
                        'remarks' => '',
                    ];
                    if ($buyer == 'CANCELLED') {
                        $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        continue;
                    }

                    //-- Transtype
                    $appraisal = 0;
                    $fromupg = "no";

                    $lot_transaction_type = $this->getTransactionType($area_id, $unique_id);
                    if (!empty($lot_transaction_type)) {
                        $transaction_type = strtoupper(trim($lot_transaction_type->transtype));

                        //check if upgraded or transferred

                        if ($transaction_type == "UPGRADE" || $transaction_type == "UPGRADED") {
                            $fromupg = "yes";
                            //set appraisal
                            $appraisal += round(floatval($lot_transaction_type->appraisal), 2);
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        }

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            continue;
                        }
                    }
                    //--Lots 

                    $lot_details = $this->getLotDetails($area_id, $unique_id, $sale_type, $array_key);
                    if (!empty($lot_details)) {
                        $no_of_lots = intval($lot_details->no_of_lots);
                        $contract_price = round(floatval($lot_details->total_amount));
                        $document_fee = round(floatval($lot_details->document_fee));
                        $perpetual_care_fee = round(floatval($lot_details->perpetual_care_fee));
                        $base_array->remarks;
                        if ($base_array->remarks != '' && $array_key != 'COMPLETE') {
                            $no_of_lots -= $previous_lots;
                            $contract_price -= $previous_contract_price;
                            $perpetual_care_fee = $appraisal;
                            $perpetual_care_fee = round($contract_price * 0.1, 2);
                        }
                        if ($base_array->remarks != '' && $array_key == 'COMPLETE') {
                            $no_of_lots -= $previous_lots;
                            $contract_price -= $previous_contract_price + $appraisal;
                            $perpetual_care_fee = round($contract_price * 0.1, 2);
                        }
                        $new_sales = ($contract_price - $perpetual_care_fee) + $document_fee;

                        $base_array->no_of_lots = $no_of_lots;
                        $base_array->lot_price = $contract_price;
                        $base_array->doc_fee = $document_fee;
                        $base_array->pcf = $perpetual_care_fee;
                        $base_array->sales = $new_sales;


                        $inst_total_lot += $no_of_lots;
                        $inst_total_contrec += $contract_price;
                        $inst_total_docfee += $document_fee;
                        $inst_total_pcf += $perpetual_care_fee;
                        $inst_total_sales += $new_sales;
                    }
                }
                if ($base_array->remarks != '' && $array_key != 'COMPLETE') {
                    $arrnolots[] = [
                        "areaid" => $area_id,
                        "nolots" => $inst_area_lot,
                        "type" => strtolower($array_key),
                        "devcost" => $devcost,
                    ];
                }
            }
            if ($base_array->remarks != '' && $array_key != 'COMPLETE') {
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => strtolower($array_key),
                    "payfor" => "lot",
                    "triv" => ""
                ];
            }
        }

    }
    public function getLotDetails($area_id, $head_uid, $sale_type, $array_key)
    {
        if ($array_key != 'COMPLETE') {
            $lot_data = SalesJournalLot::select(
                DB::raw('SUM(nolots) as no_of_lots'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(docfee) as document_fee'),
                DB::raw('SUM(pcf) as perpetual_care_fee'),
                DB::raw('SUM((amount - pcf) + docfee) as net_amount'),
            )
                //TODO:remove ->where('headuid', $head_uid)
                // ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
                // ->where('saletype', $sale_type)
                ->first();
        } else {
            $lot_data = SalesJournalLot::select(
                DB::raw('SUM(nolots) as no_of_lots'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(docfee) as document_fee'),
                DB::raw('SUM(pcf) as perpetual_care_fee'),
                DB::raw('SUM((amount - pcf) + docfee) as net_amount'),
            )
                //TODO:remove ->where('headuid', $head_uid)
                // ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
                ->first();
        }
        return $lot_data;
    }
    public function getTransactionType($area_id, $head_uid)
    {
        $lot_details = SalesJournalLot::select('transtype', 'appraisal')
            //TODO:REmove 
            // ->where('headuid', $head_uid)
            // ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->first();

        return $lot_details;
    }
    public function getLots($details, $branch_code, $area_id, $sale_type, $array_key)
    {
        if ($array_key != 'COMPLETE') {
            $sj_lot = SalesJournalLot::where('areaid', $area_id)
                ->where('saletype', 2)
                ->pluck('headuid')
                ->toArray();

            $chunkSize = 2000;
            $chunks = array_chunk($sj_lot, $chunkSize);
            $results = collect();

            foreach ($chunks as $chunk) {
                $lot_data = SalesJournalHead::where('brcode', '<>', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->where('epi', 0)
                    //TODO:REmove lateer ->whereIn('uid', $chunk)
                    ->orderBy('contno')
                    ->get();

                $results = $results->merge($lot_data);
            }
        } else {
            $sj_lot = SalesJournalLot::where('areaid', $area_id)
                ->pluck('headuid')
                ->toArray();

            $chunkSize = 2000;
            $chunks = array_chunk($sj_lot, $chunkSize);
            $results = collect();

            foreach ($chunks as $chunk) {
                $lot_data = SalesJournalHead::where('brcode', '<>', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->where('epi', 0)
                    //TODO:REmove lateer ->whereIn('uid', $chunk)
                    ->orderBy('contno')
                    ->get();

                $results = $results->merge($lot_data);
            }
        }
        return $results;

    }
    public function checkLotArea($branch_code, $details)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $areagpr = areaGPR::where('brcode', '<>', $branch_code)
            //TODO: REmove later
            // ->where('bookcode', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
            //TODO: REmove later
            // ->whereIn('areaid', $areagpr)
            ->distinct()
            ->select('areaid', 'areaname')
            ->orderBy('areaname')
            ->get();

        return $sj_lot;
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type, $array_key)
    {
        $sj_head = [];

        if ($array_key != 'COMPLETE') {
            ///INSTALLMENT & CASH
            $sjhead = SalesJournalHead::where('brcode', '<>', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->pluck('uid')
                ->toArray();

            $areagpr = areaGPR::where('brcode', '<>', $branch_code)
                ->where('bookcode', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();

            $chunkSize = 2000;
            $chunks = array_chunk($sjhead, $chunkSize);

            $results = collect();

            foreach ($chunks as $chunk) {
                $sj_head = SalesJournalLot::whereIn('headuid', $chunk)
                    ->whereIn('areaid', $areagpr)
                    ->where('saletype', $sale_type)
                    ->get();

                $results = $results->merge($sj_head);
            }

            return $results;

        } else {
            ///Complete
            $sjhead = SalesJournalHead::where('brcode', '<>', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                //TODO:remove
                ->limit(100)
                ->where('epi', 0)
                ->pluck('uid')

                ->toArray();


            $areagpr = areaGPR::where('brcode', '<>', $branch_code)
                //TODO:remove ->where('bookcode', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();

            $chunkSize = 2000;
            $chunks = array_chunk($sjhead, $chunkSize);

            $results = collect();

            foreach ($chunks as $chunk) {
                $sj_head = SalesJournalLot::whereIn('headuid', $chunk)
                    ->whereIn('areaid', $areagpr)
                    ->get();
                $results = $results->merge($sj_head);
            }

            return $results;
        }
        return $sj_head;
    }
}
