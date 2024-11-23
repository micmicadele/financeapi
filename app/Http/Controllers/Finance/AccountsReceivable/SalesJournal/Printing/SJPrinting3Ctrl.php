<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SJPrinting3Ctrl extends Controller
{

    //--SJ PRINT 3
    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {

        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $final_array = array();

        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        $dis_jvno = $details->jv_number = date("Y-m", strtotime($date_to)) . "-02";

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

        // $no_data = $this->checkSJHead($details, $branch_code);

        // // return response()->json('$no_data');
        // if ($no_data) {
        //     return $no_data;
        // }

        //-- Installment
        //-- Lot
        $this->fetchLotsByType($details, $branch_code, 2, $final_array);

        //-- Installment
        //-- Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array);

        //-- CASH
        //-- Lot
        $this->fetchLotsByType($details, $branch_code, 1, $final_array);

        //cash triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array);

        //complete list lots
        $this->fetchLotComplete($details, $branch_code, 1, $final_array, 'complete');
        $this->fetchLotComplete($details, $branch_code, 2, $final_array, 'complete');

        //complete list triv
        $this->fetchCompleteTrivantage($details, $branch_code, 1, $final_array, 'complete');
        $this->fetchCompleteTrivantage($details, $branch_code, 2, $final_array, 'complete');


        //-- SJ Entries
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $juanslife = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', function ($query) use ($branch_code) {
                $query->select('headuid')
                    ->from('fin_tbl_sjlot')
                    ->whereNotIn('areaid', function ($query) use ($branch_code) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $branch_code)
                            ->where('bookcode', '!=', $branch_code);
                    })
                    ->whereNotIn('areaid', function ($query) use ($branch_code) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $branch_code)
                            ->where('bookcode', $branch_code)
                            ->where('expansion', 1);
                    });
            })
            ->selectRaw('SUM(juanslife * 12) AS jl')
            ->value('jl');

        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }
        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal',
            ['header' => $header, 'body' => $final_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_3_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");

    }
    public function checkSJHead(object $details, $branch_code)
    {

        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();


        if (!empty($sj_head)) {
            $sjhead = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('areaid', $area_gpr)
                ->first();

            if (empty($sjhead)) {
                return response()->json(['message' => "NOTICE: No data found!"], 400);
            }
        }

    }

    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $lots_installment = [];

        if ($array_key != 'COMPLETE') {
            ///Lot Installment
            $lots_installment = $this->checkLotInstallment($details, $branch_code, 2, 'lots');
        } else {

            /// Lot Complete
            $lots_installment = $this->checkLotComplete($details, $branch_code, 'lots');
        }

        $nyear = date("Y", strtotime($details->date1));

        if (!empty($lots_installment)) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            $headuid = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->pluck('uid')
                ->toArray();
            //-- Per Area

            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
                ->whereIn('headuid', $headuid)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            foreach ($lot_areas as $area) {
                $area_id = trim($area->id);
                $area_name = trim($area->name);
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;

                // -- Dev Cost
                $rsdc = areaGPR::where('brcode', $branch_code)
                    ->select('devcost')
                    ->where('areaid', $area_id)
                    ->where('nyear', $nyear)
                    ->get();

                if ($rsdc != null) {
                    foreach ($rsdc as $row) {
                        return $devcost = round(floatval($row), 2);
                    }
                }

                $inst_lots = $this->getLots($details, $branch_code, $area_id, $sale_type);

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


                    $appraisal = 0;
                    $fromupg = "no";

                    //Transaction Type If Upgraded or Transferred etc
                    $lot_transaction_type = $this->getTransactionType($area_id, $unique_id);



                    if (!empty($lot_transaction_type)) {
                        $transaction_type = strtoupper(trim($lot_transaction_type->transtype));

                        //check if upgraded or transferred

                        if ($transaction_type == "UPGRADE" || $transaction_type == "UPGRADED") {
                            $fromupg = "yes";
                            //set appraisal
                            $appraisal += round(floatval($lot_transaction_type->appraisal), 2);
                            //change remarks
                            $base_array->contract_date = '';
                            $base_array->contract_number = $previous_contract_number;
                            $base_array->no_of_lots = $previous_lots;
                            $base_array->lot_price = $appraisal;
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        }

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT" || $transaction_type == "RESTRUCTURE") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            continue;
                        }
                    }

                    //Lots
                    $lot_details = $this->getLotDetails($area_id, $unique_id, $sale_type);
                    if (!empty($lot_details)) {

                        $no_of_lots = intval($lot_details->no_of_lots);
                        $contract_price = round(floatval($lot_details->total_amount));
                        $document_fee = round(floatval($lot_details->document_fee));
                        $perpetual_care_fee = round(floatval($lot_details->perpetual_care_fee));

                        if ($base_array->remarks != '') {
                            $no_of_lots -= $previous_lots;
                            $contract_price -= $previous_contract_price;
                            $contract_price -= $appraisal;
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



                        $final_array['LOT'][$array_key][$area_name][] = $base_array;

                        $arrnolots[] = ["areaid" => $area_id, "nolots" => $no_of_lots, "type" => strtolower($array_key), "devcost" => $devcost];
                    }
                }
            }
            return $arrentry[] = ['contrec' => $inst_total_contrec, "docfee" => $inst_total_docfee, "pcf" => $inst_total_pcf, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "lot", "triv" => ""];
        }
    }
    public function fetchLotComplete($details, $branch_code, $sale_type, &$final_array, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $lots_installment = [];


        /// Lot Complete
        $lots_installment = $this->checkLotComplete($details, $branch_code, 'lots');


        $nyear = date("Y", strtotime($details->date1));

        if ($lots_installment != null) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            $headuid = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->pluck('uid')
                ->toArray();

            //-- Per Area
            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
                ->whereIn('headuid', $headuid)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            foreach ($lot_areas as $area) {
                $area_id = trim($area->id);
                $area_name = trim($area->name);
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;


                $sjLot = SalesJournalLot::where('areaid', $area_id)->pluck('headuid')
                    ->toArray();

                // -- Dev Cost
                $rslot = SalesJournalHead::where('brcode', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->where('epi', 0)
                    ->where('uid', $sjLot)
                    ->get();

                if ($rslot != null) {
                    foreach ($rslot as $row) {
                        return $devcost = round(floatval($row), 2);
                    }
                }

                $inst_lots = $this->getCompleteLots($details, $branch_code, $area_id, $sale_type);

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


                    $appraisal = 0;
                    $fromupg = "no";

                    //Transaction Type If Upgraded or Transferred etc
                    $lot_transaction_type = $this->getTransactionType($area_id, $unique_id);



                    if (!empty($lot_transaction_type)) {
                        $transaction_type = strtoupper(trim($lot_transaction_type->transtype));

                        //check if upgraded or transferred

                        if ($transaction_type == "UPGRADE" || $transaction_type == "UPGRADED") {
                            $fromupg = "yes";
                            //set appraisal
                            $appraisal += round(floatval($lot_transaction_type->appraisal), 2);
                            //change remarks
                            $base_array->contract_date = '';
                            $base_array->contract_number = $previous_contract_number;
                            $base_array->no_of_lots = $previous_lots;
                            $base_array->lot_price = $appraisal;
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        }

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT" || $transaction_type == "RESTRUCTURE") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            continue;
                        }
                    }

                    //Lots
                    $lot_details = $this->getCompleteLotDetails($area_id, $unique_id, $sale_type);
                    if (!empty($lot_details)) {

                        $no_of_lots = intval($lot_details->no_of_lots);
                        $contract_price = round(floatval($lot_details->total_amount));
                        $document_fee = round(floatval($lot_details->document_fee));
                        $perpetual_care_fee = round(floatval($lot_details->perpetual_care_fee));

                        if ($base_array->remarks != '') {
                            $no_of_lots -= $previous_lots;
                            $contract_price -= $previous_contract_price;
                            $contract_price -= $appraisal;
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

                        $final_array['LOT'][$array_key][$area_name][] = $base_array;

                    }
                }
            }
        }
    }
    public function checkLotInstallment($details, $branch_code, $sale_type, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $aregpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->first();

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
            ->where('areaid', $aregpr)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $lots;
        } else {
            return [];
        }
    }
    public function checkLotComplete($details, $branch_code, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $aregpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->first();

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->where('areaid', $aregpr)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $lots;
        } else {
            return [];
        }
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $aregpr = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();
        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $aregpr)
            ->where('saletype', $sale_type)
            ->pluck('headuid')
            ->toArray();

        $triv = SalesJournalTrivantage::whereIn('headuid', $lots)
            ->where('saletype', $sale_type)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $triv;
        } else {
            return [];
        }
    }
    public function fetchTrivantageComplete($details, $branch_code, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $aregpr = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();
        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $aregpr)
            ->pluck('headuid')
            ->toArray();

        $triv = SalesJournalTrivantage::whereIn('headuid', $sj_head)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $triv;
        } else {
            return [];
        }
    }
    public function getLots($details, $branch_code, $area_id, $sale_type)
    {
        $sj_lot = SalesJournalLot::select('headuid')
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->where('saletype', '=', $sale_type)
            ->get()
            ->toArray();


        $lot_data = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->orderBy('contno')
            ->get();

        return $lot_data;
    }
    public function getCompleteLots($details, $branch_code, $area_id, $sale_type)
    {
        $sj_lot = SalesJournalLot::
            where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->pluck('headuid')
            ->toArray();


        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);

        $results = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $lot_data = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->orderBy('contno')
                ->get();

            $results = $results->merge($lot_data);
        }



        return $results;
    }
    public function getTransactionType($area_id, $head_uid)
    {
        $lot_details = SalesJournalLot::select('transtype', 'appraisal')
            ->where('headuid', $head_uid)
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->first();

        return $lot_details;
    }
    public function getLotsTriv($details, $branch_code, $sale_type)
    {
        $aregpr = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $sj_lot = SalesJournalLot::whereIn('areaid', $aregpr)
            ->pluck('headuid')
            ->toArray();


        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);

        $results = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $lot_data = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->orderBy('contno')
                ->get();

            $results = $results->merge($lot_data);
        }
        return $results;
    }
    public function getLotDetails($area_id, $head_uid, $sale_type)
    {

        $lot_data = SalesJournalLot::select(
            DB::raw('SUM(nolots) as no_of_lots'),
            DB::raw('SUM(amount) as total_amount'),
            DB::raw('SUM(docfee) as document_fee'),
            DB::raw('SUM(pcf) as perpetual_care_fee'),
            DB::raw('SUM((amount - pcf) - docfee) as net_amount'),
        )
            ->where('headuid', $head_uid)
            ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
            ->where('saletype', $sale_type)
            ->first();

        return $lot_data;
    }
    public function getCompleteLotDetails($area_id, $head_uid, $sale_type)
    {

        $lot_data = SalesJournalLot::select(
            DB::raw('SUM(nolots) as no_of_lots'),
            DB::raw('SUM(amount) as total_amount'),
            DB::raw('SUM(docfee) as document_fee'),
            DB::raw('SUM(pcf) as perpetual_care_fee'),
            DB::raw('SUM((amount - pcf) - docfee) as net_amount'),
        )
            ->where('headuid', $head_uid)
            ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
            ->first();

        return $lot_data;
    }
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $triv_installment = [];

        if ($array_key != 'COMPLETE') {

            ///INSTALLMENT & CASH
            $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv');
        } else {

            ///Complete
            $triv_installment = $this->fetchTrivantageComplete($details, $branch_code, 'triv');
        }


        if (!empty($triv_installment)) {

            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = "";


            $triv_data = $this->getLotsTriv($details, $branch_code, $sale_type);
            // $triv_data = SalesJournalHead::select(
            //     'uid as id',
            //     'buyer',
            //     'contdate as contract_date',
            //     'contno as contract_number',

            // )
            //     ->where('brcode', $branch_code)
            //     ->whereBetween('contdate', [$details->date1, $details->date2])
            //     ->where('epi', 0)
            //     ->where('uid', $sjLot)
            //     ->orderBy('contno')
            //     ->get();

            foreach ($triv_data as $triv) {
                $head_uid = $triv->uid;
                $buyer = $triv->buyer;
                $contract_date = $triv->contract_date;
                $contract_number = $triv->contract_number;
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

                $triv_plan_details = SalesJournalTrivantage::select(
                    DB::raw('SUM(planprice) as plan_price'),
                    DB::raw('SUM(sales) as sales')
                )
                    ->where('headuid', $head_uid)
                    ->where('saletype', $sale_type)
                    ->first();

                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);

                if (($plan_price) > 0) {
                    $plan_price = round(floatval($triv_plan_details->plan_price), 2);
                    $sales = round(floatval($triv_plan_details->sales), 2);

                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;

                    $inst_total_contrec += $plan_price;
                    $inst_total_sales += $sales;

                    $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
                }
            }

            $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
            $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "plan", "triv" => "$trivtypes"];

        }
    }
    public function fetchCompleteTrivantage($details, $branch_code, $sale_type, &$final_array, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $triv_installment = [];

        ///Complete
        $triv_installment = $this->fetchTrivantageComplete($details, $branch_code, 'triv');

        if (!empty($triv_installment)) {

            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = "";


            $triv_data = $this->getLotsTriv($details, $branch_code, $sale_type);
            // $triv_data = SalesJournalHead::select(
            //     'uid as id',
            //     'buyer',
            //     'contdate as contract_date',
            //     'contno as contract_number',

            // )
            //     ->where('brcode', $branch_code)
            //     ->whereBetween('contdate', [$details->date1, $details->date2])
            //     ->where('epi', 0)
            //     ->where('uid', $sjLot)
            //     ->orderBy('contno')
            //     ->get();

            foreach ($triv_data as $triv) {
                $head_uid = $triv->uid;
                $buyer = $triv->buyer;
                $contract_date = $triv->contract_date;
                $contract_number = $triv->contract_number;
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

                $triv_plan_details = SalesJournalTrivantage::select(
                    DB::raw('SUM(planprice) as plan_price'),
                    DB::raw('SUM(sales) as sales')
                )
                    ->where('headuid', $head_uid)
                    ->first();

                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);

                if (($plan_price) > 0) {
                    $plan_price = round(floatval($triv_plan_details->plan_price), 2);
                    $sales = round(floatval($triv_plan_details->sales), 2);

                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;

                    $inst_total_contrec += $plan_price;
                    $inst_total_sales += $sales;

                    $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
                }
            }

            $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
            $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "plan", "triv" => "$trivtypes"];

        }
    }
}
