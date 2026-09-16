<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\ORSource;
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


class SJPrintingEpiChildCtrl extends Controller
{

    public function SJPrint($date_from, $date_to, $brcode, $userid, $format)
    {

        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        $branch_code = $brcode;
        $UserID = $userid;
        //declare arrays
        $final_array = array();
        $arrsj = array();
        $arr_jv = array();
        $arrnolots = array();
        $arrentry = array();
        $arrtrivplan = array();
        $account_array = array();
        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array)
            [
                'title' => 'SALES JOURNAL - EPI',
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }
        // $no_data = $helper->checkSJHeadEpi($details, $branch_code);

        // if ($no_data) {
        //     return $no_data;
        // }

        //-- Lots
        //-- Installment
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry);

        //-- Trivantage
        //-- Installment
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrentry, $arrtrivplan);

        //-- Lots
        //-- Cash
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry);

        //-- Triv
        //-- CASH
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrentry, $arrtrivplan);

        //-- Complete list lots
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete');
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete');
        //-- Complete list triv
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrentry, $arrtrivplan, 'complete', );
        // return $arrentry;
        //-- SJ Entry
        $this->SJEntry($details, $branch_code, 2, $arrsj, $arrentry, $trivtypes, $sjentry, $account_array);
        //-- JV Entry
        $this->JVEntry($details, $branch_code, 2, $arr_jv, $arrnolots, $arrjvent, $arrtrivplan, $arrentry, $account_array);
        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }
        if ($format === 'excel') {
            return $final_array;
        }
        // return $final_array;
        // Print
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.SalesJournal.sales-journal-epi',
            ['header' => $header, 'body' => $final_array, 'account' => $account_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_EPI_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }
    public function JVEntry($details, $branch_code, $sale_type, $arr_jv, &$arrnolots, &$arrjvent, &$arrtrivplan, &$arrentry, &$account_array)
    {

        $arr_jv[] = ["acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE  EPI CRYPT", "debit" => 0, "credit" => 0];
        $arr_jv[] = ["acctcode" => "200 1400", "acctname" => "RESERVE FOR PERPETUAL CARE FUND", "debit" => 0, "credit" => 0];
        $arr_jv[] = ["acctcode" => "400 400-03", "acctname" => "MISCELLANEOUS INCOME - DOCUMENTATION FEE", "debit" => 0, "credit" => 0];
        $arr_jv[] = ["acctcode" => "400 400-33", "acctname" => "MISCELLANEOUS INCOME - CRYPT SALE", "debit" => 0, "credit" => 0];
        $arr_jv[] = ["acctcode" => "200 600-35", "acctname" => "DUE TO ETERNAL PLANS, INC. - CRYPT", "debit" => 0, "credit" => 0];

        $totaldevcost = 0;
        $totalsales1 = 0;
        $totalsales2 = 0;

        foreach ($arrentry as $row) {
            if (trim($row["payfor"]) == "crypt") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        // if (trim($myrow["acctcode"]) == "400 100-02") {
                        //     $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                        //     $totalsales1 += round(floatval($row["sales"]), 2);
                        // }
                        if (trim($myrow["acctcode"]) == "200 600-35") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-06") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }

            foreach ($arr_jv as &$myrow) {
                if (trim($myrow["acctcode"]) == "200 600-35") {
                    $myrow["credit"] = $totalsales1;
                }
            }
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

                $account_array['CLOSING ENTRY'][] = $sjentry;
            }

        }
        // if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
        //     $rs = SalesJournalJv::where('brcode', $branch_code)
        //         ->where('bookcode', $branch_code)
        //         ->where('epi', 1)
        //         ->where('date1', $details->date1)
        //         ->where('date2', $details->date2)
        //         ->first();

        //     $rs->delete();
        //     DB::commit();
        // }
    }
    public function SJEntry($details, $branch_code, $sale_type, $arrsj, $arrentry, &$trivtypes, &$sjentry, &$account_array)
    {
        $sjentry = "";
        $arrsj = [
            ["acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE  EPI CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 1400", "acctname" => "RESERVE FOR PERPETUAL CARE FUND", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 400-03", "acctname" => "MISCELLANEOUS INCOME - DOCUMENTATION FEE", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 400-33", "acctname" => "MISCELLANEOUS INCOME - CRYPT SALE", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 600-35", "acctname" => "DUE TO ETERNAL PLANS, INC. - CRYPT", "debit" => 0, "credit" => 0]
        ];

        foreach ($arrentry as $row) {
            if (trim($row["payfor"]) == "crypt") {
                foreach ($arrsj as &$myrow) {
                    if (trim($myrow["acctcode"]) == "100 200-07") {
                        $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "400 400-03") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["docfee"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "400 400-33") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["misc"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "200 600-35") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "200 600-35") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "plan") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-03") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
        }

        $totaldebit = 0;
        $totalcredit = 0;
        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $rs = SalesJournalEntry::where('brcode', $branch_code)
                ->where('bookcode', $branch_code)
                ->where('epi', 1)
                ->where('date1', $details->beg_month)
                ->where('date2', $details->end_month)
                ->where('posted', 1)
                ->first();
            // if (empty($rs)) {
            //     $rs = SalesJournalEntry::where('brcode', $branch_code)
            //         ->where('bookcode', $branch_code)
            //         ->where('epi', 1)
            //         ->where('date1', $details->beg_month)
            //         ->where('date2', $details->end_month)
            //         ->where('posted', 0)
            //         ->first();
            //     if ($rs) {
            //         $rs->delete();
            //     }
            // }
        }
        foreach ($arrsj as $row) {
            $acctcode = $row["acctcode"];
            $acctname = str_replace("Ñ", "N", utf8_encode($row["acctname"]));
            $debit = round(floatval($row["debit"]), 2);
            $credit = round(floatval($row["credit"]), 2);

            $totaldebit += $debit;
            $totalcredit += $credit;



            $cdebit = $debit == 0 ? 0 : round(floatval($debit));
            $ccredit = $credit == 0 ? 0 : round(floatval($credit));

            if ($debit != 0 || $credit != 0) {
                $base_array = (object) [
                    'account_code' => $acctcode,
                    'account_name' => $acctname,
                    'cdebit' => floatval($cdebit),
                    'ccredit' => floatval($ccredit),
                ];

                $account_array['SALES JOURNAL ENTRY'][] = $base_array;
            }

            if ($debit == 0) {
                $cdebit = "";
            } else {
                $cdebit = number_format($debit, 2);
            }

            if ($credit == 0) {
                $ccredit = "";
            } else {
                $ccredit = number_format($credit, 2);
            }
            if ($debit != 0 || $credit != 0) {
                if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
                    SalesJournalEntry::insert(
                        [
                            'brcode' => $branch_code,
                            'bookcode' => $branch_code,
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $debit,
                            'credit' => $credit,
                            'date1' => $details->beg_month,
                            'date2' => $details->end_month,
                            'epi' => 1,
                            'posted' => 0,
                        ]
                    );
                    DB::commit();
                }
            }
        }
    }
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, &$arrentry, &$arrtrivplan, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        if ($array_key != 'COMPLETE') {
            ///INSTALLMENT & CASH
            $triv_installment = $this->checkTrivData($details, $branch_code, $sale_type, $array_key, 'triv');
        } else {
            ///Complete
            $triv_installment = $this->checkTrivData($details, $branch_code, $sale_type, $array_key, 'triv');
        }

        $triv_installment;
        if (!empty($triv_installment)) {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = "";

            $triv_data = $this->getLotsTriv($details, $branch_code, $sale_type);

            foreach ($triv_data as $triv) {
                $head_uid = $triv->uid;
                $buyer = $triv->buyer;
                $contract_date = $triv->contdate;
                $contract_number = $triv->contno;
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
                    $triv_plan_details = SalesJournalTrivantage::select(
                        DB::raw('SUM(planprice) as plan_price'),
                        DB::raw('SUM(sales) as sales')
                    )
                        ->where('headuid', $head_uid)
                        ->where('saletype', $sale_type)
                        ->get();

                    foreach ($triv_plan_details as $row11) {
                        if (empty($trivtypes)) {
                            $trivtypes = trim(strtoupper($row11->trivtype));
                            $arrtrivplan[] = ["trivtype" => $row11["trivtype"], "planprice" => $row11["planprice"], "vat" => $row11["vat"], "sales" => $row11["sales"], "saletype" => $row11["saletype"]];
                        }
                    }
                }

                $rs_details = [];
                if ($array_key != 'COMPLETE') {
                    //-- Plan
                    $rs_details = SalesJournalTrivantage::select(
                        DB::raw('SUM(planprice) as plan_price'),
                        DB::raw('SUM(sales) as sales')
                    )
                        ->where('headuid', $head_uid)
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

        $sj_lot = SalesJournalLot::pluck('headuid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);

        $results = collect();

        //Chunk data more than 2000
        foreach ($chunks as $chunk) {
            $lot_data = SalesJournalHead::where('brcode', '<>', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 1)
                ->whereIn('uid', $chunk)
                ->orderBy('contno')
                ->get();

            $results = $results->merge($lot_data);
        }
        return $results;
    }
    public function checkTrivData($details, $branch_code, $sale_type, $array_key, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 1)
            ->pluck('uid')
            ->toArray();

        if (!empty($sj_head)) {
            $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->pluck('headuid')
                ->toArray();

            if (!empty($sj_lot)) {
                $chunkSize = 2000;
                $chunks = array_chunk($sj_lot, $chunkSize);
                $results = collect();

                if ($array_key !== 'COMPLETE') {
                    foreach ($chunks as $chunk) {
                        $sj_triv = SalesJournalTrivantage::whereIn('headuid', $chunk)
                            ->where('saletype', $sale_type)
                            ->first();
                        if ($sj_triv) {
                            $results = $results->merge($sj_triv);
                        }
                    }
                } else {
                    foreach ($chunks as $chunk) {
                        $sj_triv = SalesJournalTrivantage::whereIn('headuid', $chunk)
                            ->get();
                        if ($sj_triv) {
                            $results = $results->merge($sj_triv);
                        }
                    }
                }
                if ($results->isEmpty()) {
                    return response()->json(['message' => "NOTICE: No data found!"], 400);
                }

                return $results;
            }
        }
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
            $inst_total_misc = 0;
            $inst_total_sales = 0;

            //-- Per Area
            $rs_area = $this->checkLotArea($branch_code, $details);
            foreach ($rs_area as $area) {
                $area_id = trim($area->areaid);
                $area_name = trim($area->areaname);
                $inst_area_lot = 0;
                if ($array_key != 'COMPLETE') {
                    $devcost = 0;
                }
                $areaGpr = areaGPR::where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->select('bookcode', 'areaid')
                    ->first();

                $rsbrname = null;
                $brname = '';
                $bookcode = '';
                $rsbrname = '';

                if ($areaGpr) {
                    $rsbrname = ORSource::where('sourcecode', $areaGpr->bookcode)
                        ->select('sourcename', 'sourcecode')
                        ->first();
                    if ($rsbrname) {
                        $brname = trim($rsbrname->sourcename);
                        $bookcode = trim($rsbrname->sourcecode);
                    }
                }

                $rslot = $this->checkRsLot($branch_code, $details, $area_id, $sale_type, $array_key);

                if (!empty($rslot)) {
                    foreach ($rslot as $data) {
                        $unique_id = $data->uid;
                        $contract_date = substr($data->contdate, 0, 10);
                        $contract_number = $data->contno;
                        $buyer = trim($data->buyer);
                        $previous_contract_number = $data->prevcn;
                        $previous_lots = $data->prevlots == 0 ? '' : $data->prevlots;
                        $previous_contract_price = $data->prevcp == 0 ? '' : $data->prevcp;
                        $remarks = '';
                        $branch = LBBranch::select('BrLoc')
                            ->where('BrCode', '=', $branch_code)
                            ->first();
                        $br_name = trim($branch->BrLoc);

                        $base_array = (object) [
                            'contract_date' => $contract_date,
                            'contract_number' => $contract_number,
                            'buyer' => $buyer,
                            'category' => '',
                            'no_of_lots' => '',
                            'lot_price' => '',
                            'doc_fee' => '',
                            'pcf' => '',
                            'sales' => '',
                            'remarks' => '',
                        ];

                        if ($buyer == 'CANCELLED') {
                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            continue;
                        }

                        //-- Transtype
                        $apprinc = 0;
                        $lot_transaction_type = $this->getTransactionType($area_id, $unique_id);

                        if (!empty($rsupg)) {
                            $transaction_type = strtoupper(trim($lot_transaction_type->transtype));
                            if ($transaction_type == "UPGRADE" || $transaction_type == "UPGRADED") {
                                //set appraisal
                                $apprinc += round(floatval($lot_transaction_type->appraisal), 2);
                                //change remarks
                                $base_array->contract_date = '';
                                // $base_array->contract_number = $previous_contract_number;
                                $base_array->no_of_lots = $previous_lots;
                                $base_array->lot_price = $apprinc;
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            }
                            if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT") {
                                //change remarks
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            }
                        }

                        //-- Lots
                        $rsdetails = $this->getLotDetails($area_id, $unique_id, $sale_type, $array_key);
                        $no_of_lots = intval($rsdetails->no_of_lots);
                        $contract_price = round(floatval($rsdetails->total_amount));
                        $document_fee = round(floatval($rsdetails->document_fee));
                        $perpetual_care_fee = round(floatval($rsdetails->perpetual_care_fee));

                        $rsCategory = SalesJournalLot::select('category')
                            ->where('headuid', $unique_id)
                            ->where('areaid', $area_id)
                            ->where('saletype', $sale_type)
                            ->distinct()
                            ->get();

                        foreach ($rsCategory as $rowinst) {
                            $newcategory = trim($rowinst['category']);

                            $rsdetails = $this->getLotDetails($area_id, $unique_id, $sale_type, $array_key, );

                            $no_of_lots = intval($rsdetails->no_of_lots);
                            $contract_price = round(floatval($rsdetails->total_amount));
                            $document_fee = round(floatval($rsdetails->document_fee));
                            $perpetual_care_fee = round(floatval($rsdetails->perpetual_care_fee));
                            $newmiscincome = $contract_price * 0.05;

                            $new_sales = ($contract_price - $perpetual_care_fee) - $newmiscincome;

                            $base_array->no_of_lots = $no_of_lots;
                            $base_array->lot_price = $contract_price;
                            $base_array->category = $newcategory;
                            $base_array->doc_fee = $document_fee;
                            $base_array->pcf = $perpetual_care_fee;
                            $base_array->sales = $new_sales;
                            $base_array->inst_area_misc = $newmiscincome;

                            $inst_total_lot += $no_of_lots;
                            $inst_total_contrec += $contract_price;
                            $inst_total_docfee += $document_fee;
                            $inst_total_pcf += $perpetual_care_fee;
                            $inst_total_misc += $newmiscincome;
                            $inst_total_sales += $new_sales;

                            $rsdetails = null;
                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                        }
                        if ($array_key != "COMPLETE") {
                            $arrnolots[] = ["areaid" => $area_id, "nolots" => $inst_area_lot, "type" => strtolower($array_key), "devcost" => $devcost];
                        }
                    }
                    if (isset($final_array['LOT'][$array_key][$br_name][$area_name])) {
                        usort($final_array['LOT'][$array_key][$br_name][$area_name], function ($a, $b) {
                            return strcmp($a->contract_number, $b->contract_number);
                        });
                    }
                }
            }
            if ($array_key != "COMPLETE") {
                $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => $inst_total_docfee, "pcf" => $inst_total_pcf, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "crypt", "triv" => "", "misc" => $inst_total_misc];
            }
        }
    }
    public function getLotDetails($area_id, $head_uid, $sale_type, $array_key, )
    {
        $lot_data = [];
        if ($array_key != 'COMPLETE') {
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
        } else {
            return $lot_data = SalesJournalLot::select(
                DB::raw('SUM(nolots) as no_of_lots'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(docfee) as document_fee'),
                DB::raw('SUM(pcf) as perpetual_care_fee'),
                DB::raw('SUM((amount - pcf) + docfee) as net_amount'),
            )
                ->where('headuid', $head_uid)
                ->where(DB::raw('cast(areaid as numeric)'), '=', $area_id)
                ->first();
        }
        return $lot_data;
    }
    public function getTransactionType($area_id, $head_uid)
    {
        $lot_details = SalesJournalLot::select('transtype', 'appraisal')
            ->where('headuid', $head_uid)
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->orderBy('areaname')
            ->first();

        return $lot_details;
    }

    public function checkRsLot($branch_code, $details, $area_id, $sale_type, $array_key)
    {
        if ($array_key != 'COMPLETE') {
            $rsLot = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 1)
                ->whereExists(function ($query) use ($area_id, $sale_type) {
                    $query->select(DB::raw(1))
                        ->from('fin_tbl_sjlot as lot')
                        ->whereColumn('lot.headuid', 'fin_tbl_sjhead.uid')
                        ->where('lot.areaid', $area_id)
                        ->where('lot.saletype', $sale_type);
                })
                ->orderBy('contno')
                ->get();

            return $rsLot;
        } else {
            $rsLot = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 1)
                ->whereExists(function ($query) use ($area_id) {
                    $query->select(DB::raw(1))
                        ->from('fin_tbl_sjlot as lot')
                        ->whereColumn('lot.headuid', 'fin_tbl_sjhead.uid')
                        ->where('lot.areaid', $area_id);
                })
                ->orderBy('contno')
                ->get();

            return $rsLot;
        }
    }
    public function checkLotArea($branch_code, $details)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 1)
            ->pluck('uid')
            ->toArray();

        $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
            ->select('areaid', 'areaname')
            ->orderBy('areaname')
            ->distinct()
            ->get();

        return $sj_lot;
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type, $array_key)
    {
        $sj_lot = [];
        if ($array_key != 'COMPLETE') {
            ///INSTALLMENT & CASH
            $sj_head = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 1)
                ->pluck('uid')
                ->toArray();

            $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', $sale_type)
                ->orderBy('areaname')
                ->first();
        } else {
            ///Complete
            $sj_head = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 1)
                ->orderBy('contno')
                ->pluck('uid')
                ->toArray();

            $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->orderBy('areaname')
                ->first();
        }
        return $sj_lot;
    }
}
