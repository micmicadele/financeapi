<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\Finance\FINOrSource;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class SJPrinting1Ctrl extends Controller
{
    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $final_array = array();
        $branch_name = [];
        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array) 
            [
                'title' => 'SALES JOURNAL - DIFFERENT BOOK CODE',
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $helper->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //installment lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $branch_name);

        //Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array);

        //cash lots
        $this->fetchLotsByType($details, $branch_code, 1, $final_array);

        //cash triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array);

        //complete list lots
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, 'complete');
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, 'complete');

        //complete list triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, 'complete');
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, 'complete');

        return $final_array;
        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }


        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal1',
            ['header' => $header, 'brcode' => $final_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_1_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }


    public function checkDataPerType($details, $branch_code, $sale_type, $type)
    {

        $sj_head = SalesJournalHead::select('uid')
            ->where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->get()
            ->toArray();
        $areaGpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->get()
            ->pluck('areaid')
            ->toArray();

        $lots = SalesJournalLot::select('headuid')
            ->whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
            ->whereIn('areaid', $areaGpr)
            ->first();

        $triv = SalesJournalTrivantage::select('headuid')
            ->whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $sj_head;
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

        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);
        $results = collect();

        foreach ($chunks as $chunk) {
            $lot_data = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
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

    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$branch_name, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots');

        if (!empty($lots_installment)) {
            $sj_head = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->pluck('uid')
                ->toArray();

            $areaGpr = areaGPR::where('brcode', $branch_code)
                ->where('bookcode', '<>', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();


            $lot_areas = SalesJournalLot::select(
                'areaid',
                'areaname',
            )
                ->whereIn('headuid', $sj_head)
                ->whereIn('areaid', $areaGpr)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            foreach ($lot_areas as $area) {
                $area_id = trim($area->areaid);
                $area_name = trim($area->areaname);
                $branch_name = '';
                $inst_lots = $this->getLots($details, $branch_code, $area_id, $sale_type);

                $bookcode = areaGPR::
                    where('brcode', '=', $branch_code)
                    ->where('areaid', $area_id)
                    ->select('bookcode')
                    ->first();
                $branch_name = FINOrSource::
                    select('sourcename')
                    ->whereIn('sourcecode', $bookcode)
                    ->first();

                foreach ($inst_lots as $data) {
                    $unique_id = trim($data->uid);
                    $brname = $branch_name->sourcename;
                    $contract_date = substr($data->contdate, 0, 10);
                    $contract_number = $data->contno;
                    $buyer = trim($data->buyer);
                    $previous_contract_number = $data->prevcn;
                    $previous_lots = $data->prevlots == 0 ? '' : $data->prevlots;
                    $previous_contract_price = $data->prevcp == 0 ? '' : $data->prevcp;
                    $remarks = '';

                    $base_array = (object) [
                        'branch_code' => $brname,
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
                        $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        continue;
                    }

                    //Transaction Type If Upgraded or Transferred etc
                    $lot_transaction_type = $this->getTransactionType($area_id, $unique_id);

                    $appraisal = 0;

                    if (!empty($lot_transaction_type)) {
                        $transaction_type = strtoupper(trim($lot_transaction_type->transtype));

                        //check if upgraded or transferred

                        if ($transaction_type == "UPGRADE" || $transaction_type == "UPGRADED") {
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
                            $contract_price -= $previous_contract_price + $appraisal;
                            $perpetual_care_fee = round($contract_price * 0.1, 2);
                        }

                        $new_sales = ($contract_price - $perpetual_care_fee) + $document_fee;

                        $base_array->no_of_lots = $no_of_lots;
                        $base_array->lot_price = $contract_price;
                        $base_array->doc_fee = $document_fee;
                        $base_array->pcf = $perpetual_care_fee;
                        $base_array->sales = $new_sales;

                        $final_array['LOT'][$array_key][$area_name][] = $base_array;
                    }
                }
            }
        }
    }

    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv');

        if (!empty($triv_installment)) {
            $triv_data = SalesJournalHead::select(
                'uid as id',
                'buyer',
                'contdate as contract_date',
                'contno as contract_number',

            )
                ->where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->orderBy('contno')
                ->get();

            foreach ($triv_data as $triv) {
                $head_uid = $triv->id;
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

                    $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;
                }
            }
        }
    }
}
