<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class SJPrintingCtrl extends Controller
{
    public function SJPrint($date_from, $date_to, $brcode, $userid, $format)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        $branch_code = $brcode;
        $UserID = $userid;

        //declare arraysf
        $final_array = array();

        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array)
            [
                'title' => 'SALES JOURNAL ',
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];
        // return $header;
        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $helper->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //installment lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array);

        //Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array);

        //cash lots
        $this->fetchLotsByType($details, $branch_code, 1, $final_array);

        //cash triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array);

        //complete list lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, 'complete');
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, 'complete');

        if (count($final_array) != 0) {
            $final_array['LOT']['COMPLETE'] =
                $this->mergeByContractNumber($final_array);

            foreach ($final_array['LOT']['COMPLETE'] as &$branch) {
                foreach ($branch as &$courtLots) {
                    usort($courtLots, function ($a, $b) {
                        $dateCompare = strtotime($a->contract_date) <=> strtotime($b->contract_date);

                        if ($dateCompare !== 0) {
                            return $dateCompare;
                        }

                        return strcmp($a->contract_number, $b->contract_number);
                    });
                }
            }
        }

        //complete list triv
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, 'complete');
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, 'complete');

        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        ///Excel
        if ($format === 'excel') {
            return $final_array;
        }
        // return $final_array;
        // Print
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.SalesJournal.sales-journal',
            ['header' => $header, 'body' => $final_array,]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_1_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }

    public function checkDataPerType($details, $branch_code, $sale_type, $type)
    {

        $sj_head = SalesJournalHead::select('uid')
            ->where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->get()
            ->toArray();

        $lots = SalesJournalLot::select('headuid')
            ->whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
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
        return SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->whereExists(function ($query) use ($area_id, $sale_type) {
                $query->select(DB::raw(1))
                    ->from('fin_tbl_sjlot as lot')
                    ->whereColumn('lot.headuid', 'fin_tbl_sjhead.uid')
                    ->where(DB::raw('CAST(lot.areaid AS INT)'), $area_id)
                    ->where('lot.saletype', $sale_type);
            })
            ->orderBy('contno')
            ->get();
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
            DB::raw('SUM((amount - pcf) + docfee) as net_amount'),
        )
            ->where('headuid', $head_uid)
            ->where(DB::raw('cast(areaid as int)'), '=', $area_id)
            ->where('saletype', $sale_type)
            ->first();

        return $lot_data;
    }

    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots');

        if (count($lots_installment) > 0) {
            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
                ->whereIn('headuid', $lots_installment)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            foreach ($lot_areas as $area) {
                $area_id = trim($area->id);
                $area_name = trim($area->name);
                $branch = LBBranch::select('BrLoc')
                    ->where('BrCode', '=', $branch_code)
                    ->first();
                $br_name = trim($branch->BrLoc);

                $inst_lots = $this->getLots($details, $branch_code, $area_id, $sale_type);
                $lot_row_count = count($inst_lots);


                foreach ($inst_lots as $data) {
                    $unique_id = $data->uid;
                    $contract_date = substr($data->contdate, 0, 10);
                    $contract_number = $data->contno;
                    $buyer = trim($data->buyer);
                    $previous_contract_number = $data->prevcn;
                    $previous_lots = $data->prevlots == 0 ? 0 : (float) $data->prevlots;
                    $previous_contract_price = $data->prevcp == 0
                        ? 0
                        : (float) $data->prevcp;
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
                        $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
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
                            // $base_array->contract_date = '';
                            // $base_array->contract_number = $previous_contract_number;
                            $base_array->no_of_lots = $previous_lots;
                            $base_array->lot_price = $appraisal;
                            $base_array->remarks = strtoupper($transaction_type)
                                . "\nPrev CN: {$previous_contract_number}"
                                . "\nPrev CP: " . $previous_contract_price
                                . "\nPrev Lots: {$previous_lots}"
                                . "\nApp. Inc.: " . $appraisal;
                        }

                        if (in_array($transaction_type, ["TRANSFER", "DOWNGRADE", "REINSTATE", "REINSTATEMENT", "RESTRUCTURE"])) {
                            $base_array->remarks = $transaction_type;
                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            continue;
                        }
                    }

                    //Lots
                    $lot_details = $this->getLotDetails($area_id, $unique_id, $sale_type);
                    if ($lot_details) {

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
                        $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                    }
                }
                ///Sort Final array by Contract Number
                if (isset($final_array['LOT'][$array_key][$br_name][$area_name])) {
                    usort($final_array['LOT'][$array_key][$br_name][$area_name], function ($a, $b) {
                        return strcmp($a->contract_number, $b->contract_number);
                    });
                }
            }
        }
    }

    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv');

        if (!empty($triv_installment) > 0) {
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

                $branch = LBBranch::select('BrLoc')
                    ->where('BrCode', '=', $branch_code)
                    ->first();
                $br_name = trim($branch->BrLoc);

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

                    $final_array['TRIVANTAGE'][$array_key][$br_name]['DETAILS'][] = $base_array;
                }
            }
        }
    }
    public function mergeByContractNumber(array $final_array)
    {
        $merged = [];

        $sourcesToMerge = ['INSTALLMENT', 'CASH'];

        foreach ($sourcesToMerge as $source) {

            foreach ($final_array['LOT'][$source] ?? [] as $branch => $areas) {

                foreach ($areas as $area => $rows) {

                    foreach ($rows as $row) {

                        $key = trim($row->contract_number);

                        if (!isset($merged[$branch][$area][$key])) {

                            $merged[$branch][$area][$key] = clone $row;

                        } else {

                            $existing = $merged[$branch][$area][$key];

                            $existing->no_of_lots += (float) ($row->no_of_lots ?? 0);
                            $existing->lot_price += (float) ($row->lot_price ?? 0);
                            $existing->doc_fee += (float) ($row->doc_fee ?? 0);
                            $existing->pcf += (float) ($row->pcf ?? 0);
                            $existing->sales += (float) ($row->sales ?? 0);

                            $merged[$branch][$area][$key] = $existing;
                        }
                    }
                }
            }
        }

        return $merged;
    }
}
