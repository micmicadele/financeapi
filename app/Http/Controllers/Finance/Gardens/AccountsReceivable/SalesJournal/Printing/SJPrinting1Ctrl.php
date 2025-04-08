<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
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
    public function SJPrint($date_from, $date_to, )
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();
        $user = Auth::user();

        $UserID = $user->UserId;
        $branch_code = trim($user->BrCode);

        //declare arrays
        $final_array = [];
        $sjentry_array = [];
        $arrsj = [];
        $arr_jv = [];
        $arrnolots = [];
        $arrentry = [];
        $arrtrivplan = [];
        $trivtypes = [];
        $sjentry = [];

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

        $no_data = $this->checkSJLot($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //installment lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry);

        //Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrtrivplan, $arrentry, );

        //cash lots
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry);

        //cash triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrtrivplan, $arrentry, );

        //complete list lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete');
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete');

        //complete list triv
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrentry, $arrentry, 'complete');

        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrentry, $arrentry, 'complete');

        //-- SJ Entry
        $this->SJEntry($details, $branch_code, 2, $arrsj, $arrentry, $trivtypes, $sjentry, $final_array);


        //-- JV Entry
        $this->JVEntry($details, $branch_code, 2, $arr_jv, $arrnolots, $arrjvent, $arrtrivplan, $arrentry, $final_array);
        //    return $arrentry;
        // return $final_array;
        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        // return ['header' => $header, 'body' => $final_array];

        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal1',
            ['header' => $header, 'body' => $final_array]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('SALES-JOURNAL_1_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }

    public function checkSJLot($details, $branch_code)
    {
        $sjhead = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $areaid = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (empty($areaid)) {

            $areaid = DB::connection('TFINANCE')
                ->table('fin_tbl_areagpr')
                ->where('brcode', $branch_code)
                ->where('bookcode', '<>', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();

            if (empty($areaid)) {
                return response()->json(['message' => "NOTICE: areaGPR has no data!"], 400);
            }
        }

        $lot = SalesJournalLot::whereIn('headuid', $sjhead)
            ->whereIn('areaid', $areaid)
            ->first();

        if (empty($lot)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type)
    {

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $areaid = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', "<>", $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (empty($areaid)) {
            $areaid = DB::connection('TFINANCE')
                ->table('fin_tbl_areagpr')
                ->where('brcode', $branch_code)
                ->where('bookcode', "<>", $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();
        }

        $lots = SalesJournalLot::select('headuid')
            ->whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
            ->whereIn('areaid', $areaid)
            ->first();

        if ($lots && $type == 'triv') {
            $triv = SalesJournalTrivantage::whereIn('headuid', $lots)
                ->where('saletype', $sale_type)
                ->first();
            return $triv;
        }


        // $sj_head = SalesJournalHead::select('uid')
        //     ->where('brcode', $branch_code)
        //     ->whereBetween('contdate', [$details->date1, $details->date2])
        //     ->get()
        //     ->toArray();

        // $lots = SalesJournalLot::select('headuid')
        //     ->whereIn('headuid', $sj_head)
        //     ->where('saletype', $sale_type)
        //     ->first();

        // $triv = SalesJournalTrivantage::select('headuid')
        //     ->whereIn('headuid', $sj_head)
        //     ->where('saletype', $sale_type)
        //     ->first();

        if ((!empty($lots) && $type == 'lots')) {
            return $lots;
            // } elseif (!empty($triv) && $type == 'triv') {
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
            DB::raw('SUM((amount - pcf) + docfee) as net_amount'),
        )
            ->where('headuid', $head_uid)
            ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
            ->where('saletype', $sale_type)
            ->first();

        return $lot_data;
    }

    public function headUID($details, $branch_code)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->distinct()
            ->pluck('uid')
            ->toArray();

        if (!empty($sj_head)) {
            return $sj_head;
        } else {
            return [];
        }
    }
    public function areaGPR($details, $branch_code)
    {
        $areaid = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', "<>", $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        if (empty($areaid)) {
            $areaid = DB::connection('TFINANCE')
                ->table('fin_tbl_areagpr')
                ->where('brcode', $branch_code)
                ->where('bookcode', "<>", $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();
        }
        if (!empty($areaid)) {
            return $areaid;
        } else {
            return [];
        }
    }
    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots');

        if (!empty($lots_installment)) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;
            //-- Per area
            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
                ->whereIn('headuid', $this->headUID($details, $branch_code))
                ->whereIn('areaid', $this->areaGPR($details, $branch_code))
                ->distinct()
                ->orderBy('areaname')
                ->get();

            foreach ($lot_areas as $area) {
                // $area_id = trim($area->id);
                $area_id = str_pad($area->id, strlen($area->id) + 2, '0', STR_PAD_LEFT);
                $area_name = trim($area->name);
                $br_name = '';
                $devcost = 3000;

                //-- Dev cost
                $devcost = areaGPR::select('devcost')
                    ->where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->select('devcost')
                    ->where('nyear', $details->year)
                    ->first();
                if (empty($devcost)) {
                    $devcost = DB::connection('TFINANCE')
                        ->table('fin_tbl_areagpr')
                        ->where('brcode', $branch_code)
                        ->where('areaid', $area_id)
                        ->where('nyear', $details->year)
                        ->select('devcost')
                        ->first();
                }


                if (!empty($devcost)) {
                    $devcost = round(floatval($devcost->devcost), 2);

                }

                $branch = Source::select(DB::raw('SourceName AS branch_name'))->where('BrCode', $branch_code)
                    ->first();
                $br_name = trim($branch->branch_name);

                $sjlot = SalesJournalLot::where('areaid', $area_id)
                    ->where('saletype', $sale_type)
                    ->pluck('headuid')
                    ->toArray();

                $rs_lot = SalesJournalHead::where('brcode', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->where('epi', 0)
                    ->whereIn('uid', $sjlot)
                    ->orderBy('contno')
                    ->get();

                if (!empty($rs_lot)) {
                    foreach ($rs_lot as $data) {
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
                                $base_array->contract_date = '';
                                $base_array->contract_number = $previous_contract_number;
                                $base_array->no_of_lots = $previous_lots;
                                $base_array->lot_price = $appraisal;
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            }

                            if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT" || $transaction_type == "RESTRUCTURE") {
                                //change remarks
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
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

                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                        }
                    }
                    $saletype = $sale_type == 2 ? 'installment' : 'cash';
                    if ($list != 'complete') {

                        $arrnolots[] = array("areaid" => $area_id, "nolots" => $inst_total_lot, "type" => $saletype, "devcost" => $devcost);
                    }

                }
            }
            if ($list != 'complete') {
                $saletype = $sale_type == 2 ? 'installment' : 'cash';
                $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => $inst_total_docfee, "pcf" => $inst_total_pcf, "sales" => $inst_total_sales, "type" => $saletype, "payfor" => 'lot', "triv" => ""];
            }
        }
    }

    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $arrtrivplan, $arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv');

        if (!empty($triv_installment)) {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = '';

            $areaid = $this->areaGPR($details, $branch_code);
            $headuid = [];

            if (!empty($areaid)) {
                $headuid = SalesJournalLot::whereIn('areaid', $areaid)
                    ->pluck('headuid')
                    ->toArray();
            }

            $triv_data = SalesJournalHead::select(
                'uid as id',
                'buyer',
                'contdate as contract_date',
                'contno as contract_number',

            )
                ->where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->whereIn('uid', $headuid)
                ->orderBy('contno')
                ->get();

            foreach ($triv_data as $triv) {
                $head_uid = $triv->id;
                $buyer = $triv->buyer;
                $contract_date = $triv->contract_date;
                $contract_number = $triv->contract_number;
                $remarks = '';

                $branch = Source::select(DB::raw('SourceName AS branch_name'))->where('BrCode', $branch_code)
                    ->first();
                $br_name = trim($branch->branch_name);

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
                $triv_plan_details = SalesJournalTrivantage::select(
                    DB::raw('SUM(planprice) as plan_price'),
                    DB::raw('SUM(sales) as sales')
                )
                    ->where('headuid', $head_uid)
                    ->where('saletype', $sale_type)
                    ->first();

                foreach ($triv_plan_details as $row) {
                    if ($trivtypes == "") {
                        $trivtypes = trim(strtoupper($row['$trivtype']));
                        $arrtrivplan[] = ["trivtype" => $row["trivtype"], "planprice" => $row["planprice"], "vat" => $row["vat"], "sales" => $row["sales"], "saletype" => $row["saletype"]];
                    }
                }
                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);

                if ($plan_price > 0) {
                    $plan_price = round(floatval($triv_plan_details->plan_price), 2);
                    $sales = round(floatval($triv_plan_details->sales), 2);

                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;

                    $final_array['ACCOUNT']['TRIVANTAGE'][$array_key][$br_name]['DETAILS'][] = $base_array;

                    $inst_total_contrec += $plan_price;
                    $inst_total_sales += $sales;
                }
            }
            $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => "installment", "payfor" => "plan", "triv" => "$trivtypes"];
        }
    }
    public function SJEntry($details, $branch_code, $sale_type, $arrsj, $arrentry, &$trivtypes, &$sjentry, &$final_array)
    {
        $juanslife = $this->juansLife($branch_code, $details);
        $juanscount = $this->juansCounts($branch_code, $details);

        $juanincome = round(90 * $juanscount, 2);
        $juanremit = $juanslife - $juanincome;

        $arrsj = [
            ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-02", "acctname" => "CONTRACTS RECEIVABLE PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-03", "acctname" => "CONTRACTS RECEIVABLE PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-05", "acctname" => "CONTRACTS RECEIVABLE ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-06", "acctname" => "CONTRACTS RECEIVABLE GOLD", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 500-10", "acctname" => "PREPAID INSURANCE - JUAN`S LIFE", "debit" => $juanslife, "credit" => 0],
            ["acctcode" => "200 1400", "acctname" => "RESERVE FOR PERPETUAL CARE FUND", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 600-32", "acctname" => "DUE TO ETERNAL PLANS INC JUAN`S LIFE", "debit" => 0, "credit" => $juanremit],
            ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-04", "acctname" => "INSTALLMENT SALES - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 400-30", "acctname" => "MISCELLANEOUS INCOME - JUAN`S LIFE", "debit" => 0, "credit" => $juanincome],
        ];

        foreach ($arrentry as $row) {
            if (trim($row["payfor"]) == "lot") {
                foreach ($arrsj as &$myrow) {
                    if (trim($myrow["acctcode"]) == "100 200-01") {
                        $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-01") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "plan") {
                foreach ($arrsj as &$myrow) {
                    if ($trivtypes == "TRIVANTAGE GOLD") {
                        if (trim($myrow["acctcode"]) == "100 200-06") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                            ;
                        }
                    } else {
                        if (trim($myrow["acctcode"]) == "100 200-02") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                            ;
                        }
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-03") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
        }

        // Remove
        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            // $rsCheck = SalesJournalEntry::where('brcode', $branch_code)
            //     ->where('bookcode', $branch_code)
            //     ->where('posted', 1)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->first();
            // if (!empty($rsCheck)) {
            //     SalesJournalEntry::where('brcode', $branch_code)
            //         ->where('bookcode', $branch_code)
            //         ->where('date1', $details->date1)
            //         ->where('date2', $details->date2)
            //         ->delete();
            //     DB::commit();
            // }
        }

        $totaldebit = 0;
        $totalcredit = 0;

        foreach ($arrsj as $row) {
            $acctcode = $row["acctcode"];
            $acctname = str_replace("Ñ", "N", utf8_encode($row["acctname"]));
            $debit = round(floatval($row["debit"]), 2);
            $credit = round(floatval($row["credit"]), 2);

            $totaldebit += $debit;
            $totalcredit += $credit;

            $sjentry = (object) [
                'account_code' => '',
                'account_name' => '',
                'cdebit' => 0,
                'ccredit' => 0,
            ];

            $cdebit = $debit == 0 ? 0 : round(floatval($debit));
            $ccredit = $credit == 0 ? 0 : round(floatval($credit));

            if ($debit != 0 || $credit != 0) {
                // if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
                //     SalesJournalEntry::insert(
                //         [
                //             'brcode' => $branch_code,
                //             'bookcode' => $branch_code,
                //             'acctcode' => $acctcode,
                //             'acctname' => $acctname,
                //             'debit' => $debit,
                //             'credit' => $credit,
                //             'date1' => $details->beg_month,
                //             'date2' => $details->end_month,
                //             'posted' => 1,
                //         ]
                //     );
                //     DB::commit();
                // }
                $sjentry->account_code = $acctcode;
                $sjentry->account_name = $acctname;
                $sjentry->cdebit = $cdebit;
                $sjentry->ccredit = $ccredit;

                $final_array['ACCOUNT']['ENTRY']['']['SALES JOURNAL ENTRY'][] = $sjentry;
            }
        }
    }
    public function JVEntry($details, $branch_code, $sale_type, &$arr_jv, &$arrnolots, &$arrjvent, &$arrtrivplan, &$arrentry, &$final_array)
    {
        //-- JV Entries
        $arr_jv = [
            ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-04", "acctname" => "INSTALLMENT SALES - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 600-03", "acctname" => "DEVELOPMENT COST - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 600-04", "acctname" => "DEVELOPMENT COST - ENTOMBMENT", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-02", "acctname" => "UNREALIZED GROSS PROFIT PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-03", "acctname" => "UNREALIZED GROSS PROFIT PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-04", "acctname" => "UNREALIZED GROSS PROFIT CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-05", "acctname" => "UNREALIZED GROSS PROFIT ENTOMBMENT", "debit" => 0, "credit" => 0]
        ];

        $totaldevcost = 0;

        foreach ($arrnolots as $row) {
            $totaldevcost += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
        }

        $arr_jv[] = ["acctcode" => "100 600-02", "acctname" => "DEVELOPMENT COST - LOTS", "debit" => 0, "credit" => $totaldevcost];

        $totalsales1 = 0;
        $totalsales2 = 0;

        foreach ($arrentry as $row) {
            if (trim($row["payfor"]) == "lot") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-01") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "plan") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-03") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
            }
        }
        $unrealized_gp = $totalsales1 - $totaldevcost;
        $arr_jv[] = ["acctcode" => "200 400-01", "acctname" => "UNREALIZED GROSS PROFIT LOT", "debit" => 0, "credit" => $unrealized_gp];

        $dis_trivgold = 0;
        foreach ($arrtrivplan as $row) {
            if (trim(strtoupper($row["trivtype"])) == "TRIVANTAGE GOLD")
                $dis_trivgold += round(floatval($row["sales"]), 2);
        }
        if ($dis_trivgold > 0) {
            $arr_jv[] = array("acctcode" => "200 600-31", "acctname" => "DUE TO ETERNAL PLANS INC - TRIVANTAGE GOLD", "debit" => 0, "credit" => $dis_trivgold);
        }
        $dis_trivplan = $totalsales2 - $dis_trivgold;

        if ($dis_trivplan > 0) {
            $duetoepi = 0;
            $ugp_plan = $dis_trivplan;
            $rstrivgpr = areaGPR::where('brcode', '<>', $branch_code)
                ->where('areaname', 'TRIVANTAGE')
                ->orderByDesc('nyear')
                ->first('gpr');

            if (empty($rstrivgpr)) {
                $rstrivgpr = areaGPR::where('brcode', '<>', $branch_code)
                    ->where('areaname', 'TRIVANTAGE')
                    ->orderByDesc('nyear')
                    ->first('gpr');
            }
            if ($rstrivgpr->gpr > 0) {
                $ugp_plan = round($dis_trivplan * $rstrivgpr->gpr, 2);
            }
            $rstrivgpr = null;
            $arr_jv[] = ["acctcode" => "200 400-02", "acctname" => "UNREALIZED GROSS PROFIT PLAN", "debit" => 0, "credit" => $ugp_plan];
            if ($ugp_plan < $dis_trivplan) {
                $duetoepi = $dis_trivplan - $ugp_plan;
                $arr_jv[] = ["acctcode" => "200 300", "acctname" => "DUE TO ETERNAL PLANS INC. - TRIVANTAGE", "debit" => 0, "credit" => $duetoepi];
            }
        }

        //Remove
        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            // $rschecklang = SalesJournalJv::where('brcode', $branch_code)
            //     ->where('bookcode', '<>', $branch_code)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->where('posted', 1)
            //     ->first();

            // if (!empty($rschecklang)) {
            //     SalesJournalJv::where('brcode', $branch_code)
            //         ->where('bookcode', '<>', $branch_code)
            //         ->where('date1', $details->date1)
            //         ->where('date2', $details->date2)
            //         ->where('posted', 1)
            //         ->delete();
            // }

        }

        $totaldebit = 0;
        $totalcredit = 0;
        //-- Closing Entry

        foreach ($arr_jv as $row) {
            $acctcode = $row["acctcode"];
            $acctname = str_replace("Ñ", "N", utf8_encode($row["acctname"]));
            $debit = round(floatval($row["debit"]), 2);
            $credit = round(floatval($row["credit"]), 2);

            $totaldebit += $debit;
            $totalcredit += $credit;

            $sjentry = (object) [
                'account_code' => '',
                'account_name' => '',
                'cdebit' => 0,
                'ccredit' => 0,
            ];

            $cdebit = $debit == 0 ? 0 : round(floatval($debit));
            $ccredit = $credit == 0 ? 0 : round(floatval($credit));


            if ($debit != 0 || $credit != 0) {
                $sjentry->account_code = $acctcode;
                $sjentry->account_name = $acctname;
                $sjentry->cdebit = $cdebit;
                $sjentry->ccredit = $ccredit;

                $final_array['ACCOUNT']['']['']['CLOSING ENTRY'][] = $sjentry;
            }
        }
    }
    public function juansCounts($branch_code, $details)
    {

        $areaGpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        if (empty($areaGpr)) {
            $areaGpr = DB::connection('TFINANCE')
                ->table('fin_tbl_areagpr')
                ->where('brcode', $branch_code)
                ->where('bookcode', '<>', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();
        }

        $sj_lot = SalesJournalLot::whereIn('areaid', $areaGpr)
            ->pluck('headuid')
            ->toArray();
        $jlCount = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->where('juanslife', '>', 0)
            ->whereIn('uid', $sj_lot)
            ->count();
        return $jlCount;
    }
    public function juansLife($branch_code, $details)
    {
        $areaGpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (empty($areaGpr)) {
            $areaGpr = DB::connection('TFINANCE')
                ->table('fin_tbl_areagpr')
                ->where('brcode', $branch_code)
                ->where('bookcode', '<>', $branch_code)
                ->distinct()
                ->pluck('areaid')
                ->toArray();
        }
        $sj_lot = SalesJournalLot::whereIn('areaid', $areaGpr)
            ->pluck('headuid')
            ->toArray();

        $jl = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->sum(DB::raw('juanslife * 12'));
        return $jl;
    }
}
