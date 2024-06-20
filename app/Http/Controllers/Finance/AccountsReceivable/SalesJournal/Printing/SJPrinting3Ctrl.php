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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SJPrinting3Ctrl extends Controller
{


    public function SJPrintings($date_from, $date_to, $branch_code, $UserID)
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
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $this->checkSJHead($details, $branch_code);

        // return response()->json('$no_data');
        if ($no_data) {
            return $no_data;
        }

        //-- Installment
        //-- Lot        
        $this->fetchLotsByType($details, $branch_code, 2, $final_array);

        //-- Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array);

        //-- CASH
        //-- Lot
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

        ///Lot Installment
        $lots_installment = $this->checkLotInstallment($details, $branch_code, 2, 'lots');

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

        $triv = SalesJournalTrivantage::whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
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
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv');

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

            return $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "plan", "triv" => "$trivtypes"];

        }
    }
    //--SJ PRINT 3
    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);

        $brcode = $branch_code;
        $date1 = $date_from;
        $date2 = $date_to;
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date1)) . "/1/" . date("Y", strtotime($date1))));
        $endmonth = date("m/t/Y", strtotime($date1));
        $monthof = date("F Y", strtotime($date1));
        $period = $date1 == $date2 ? $date1 : $date1 . " - " . $date2;
        $dis_jvno = date("Y-m", strtotime($date1)) . "-02";

        if ($brcode == '018') {
            $database = "IARS";
        } else {
            $database = "IARS_" . $brcode;
        }

        //-- crypts and entombments
        $cryptlots = DB::connection($database)
            ->table('tLots')
            ->select('AreaId', 'LotType')
            ->where('LotType', 'crypt')
            ->distinct()
            ->get();


        if ($date1 == $begmonth && $date2 == $endmonth)
            $thisperiod = "For the month of " . $monthof;
        else
            $thisperiod = "Covered Period: " . $period;

        $arrentry = [];
        $arrjvent = [];
        $arrnolots = [];
        $arrtrivplan = [];

        $record = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        if (!$record) {
            return response()->json(['message' => "No data!"], 400);
        }

        $branch = LBBranch::where('brcode', $brcode)->first();

        // Check if a branch was found
        if ($branch) {
            $brloc = strtoupper(trim($branch->BrLoc));
            $address = strtoupper(trim($branch->BrAddress));
        }

        //-- Installment
        //-- Lot
        $withdata = "no";
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 2)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null) {
            $withdata = "yes";
        }
        // return $rschk;

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco->AreaId);

                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
                }

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->select('devcost')
                    ->first();

                // Check if a record was found
                if ($rsdc) {
                    $devcost = round(floatval($rsdc->devcost), 2);
                }

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', '<>', 1);
                    })
                    ->orderBy('contno')
                    ->get();

                return $rslot;

                // Check if any records were found
                if ($rslot->isNotEmpty()) {

                    foreach ($rslot as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $prevcn = is_null($row1->prevcn) ? "" : trim($row1->prevcn);
                        $prevcp = $row1->prevcp == 0 ? "" : $row1->prevcp;
                        $prevlots = $row1->prevlots == 0 ? "" : $row1->prevlots;
                        $rem = "";

                        //-- Transtype
                        $apprinc = 0;
                        $fromupg = "no";
                        $rsupg = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->select('transtype', 'appraisal')
                            ->get();

                        // Check if any records were found
                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                $transtype = strtoupper(trim($row->transtype));
                                $appraisal = round(floatval($row->appraisal), 2);

                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $fromupg = "yes";
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                                }
                            }
                        }

                        //-- Lots
                        $rsdetail = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->selectRaw('SUM(nolots) AS col1, SUM(amount) AS col2, SUM(docfee) AS col3, SUM(pcf) AS col4, SUM(amount - pcf + docfee) AS col5')
                            ->first();

                        // Check if any records were found
                        if ($rsdetail) {
                            $newlots = intval($rsdetail->col1);
                            $newcp = round(floatval($rsdetail->col2), 2);
                            $newdocfee = round(floatval($rsdetail->col3), 2);
                            $newpcf = round(floatval($rsdetail->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc);
                                $newpcf = round($newcp * 0.1, 2);
                            }

                            // Calculate newsales
                            $newsales = $newcp - $newpcf + $newdocfee;

                            $inst_area_lot += $newlots;
                            $inst_area_contrec += $newcp;
                            $inst_area_docfee += $newdocfee;
                            $inst_area_pcf += $newpcf;
                            $inst_area_sales += $newsales;

                            $inst_total_lot += $newlots;
                            $inst_total_contrec += $newcp;
                            $inst_total_docfee += $newdocfee;
                            $inst_total_pcf += $newpcf;
                            $inst_total_sales += $newsales;

                            $arrjvent[] = [
                                "contrec" => $newcp,
                                "docfee" => $newdocfee,
                                "pcf" => $newpcf,
                                "sales" => $newsales,
                                "type" => "installment",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "installment",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 2)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";

                $rstriv = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', $brcode)
                                    ->where('expansion', 1);
                            })
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', '!=', $brcode);
                            });
                    })
                    ->orderBy('contno')
                    ->get();

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";

                        if ($buyer == "CANCELLED") {
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if ($trivtypes == "") {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }

                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }

                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of if


        //-- Cash
        //-- Lot
        $withdata = "no";
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 1)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null && $rschk->isNotEmpty()) {
            $withdata = "yes";
        }

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco["areaid"]);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
                }

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->select('devcost')
                    ->first();

                // Check if a record was found
                if ($rsdc) {
                    $devcost = round(floatval($rsdc->devcost), 2);
                }

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', '<>', 1);
                    })
                    ->orderBy('contno')
                    ->get();

                // Check if any records were found
                if ($rslot->isNotEmpty()) {

                    foreach ($rslot as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $prevcn = is_null($row1->prevcn) ? "" : trim($row1->prevcn);
                        $prevcp = $row1->prevcp == 0 ? "" : $row1->prevcp;
                        $prevlots = $row1->prevlots == 0 ? "" : $row1->prevlots;
                        $rem = "";

                        //-- Transtype
                        $apprinc = 0;
                        $fromupg = "no";
                        $rsupg = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->select('transtype', 'appraisal')
                            ->get();

                        // Check if any records were found
                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                $transtype = strtoupper(trim($row->transtype));
                                $appraisal = round(floatval($row->appraisal), 2);

                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $fromupg = "yes";
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                                }
                            }
                        }

                        //-- Lots
                        $rsdetail = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->selectRaw('SUM(nolots) AS col1, SUM(amount) AS col2, SUM(docfee) AS col3, SUM(pcf) AS col4, SUM(amount - pcf + docfee) AS col5')
                            ->first();

                        // Check if any records were found
                        if ($rsdetail) {
                            $newlots = intval($rsdetail->col1);
                            $newcp = round(floatval($rsdetail->col2), 2);
                            $newdocfee = round(floatval($rsdetail->col3), 2);
                            $newpcf = round(floatval($rsdetail->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc);
                                $newpcf = round($newcp * 0.1, 2);
                            }

                            // Calculate newsales
                            $newsales = $newcp - $newpcf + $newdocfee;

                            $inst_area_lot += $newlots;
                            $inst_area_contrec += $newcp;
                            $inst_area_docfee += $newdocfee;
                            $inst_area_pcf += $newpcf;
                            $inst_area_sales += $newsales;

                            $inst_total_lot += $newlots;
                            $inst_total_contrec += $newcp;
                            $inst_total_docfee += $newdocfee;
                            $inst_total_pcf += $newpcf;
                            $inst_total_sales += $newsales;

                            $arrjvent[] = [
                                "contrec" => $newcp,
                                "docfee" => $newdocfee,
                                "pcf" => $newpcf,
                                "sales" => $newsales,
                                "type" => "cash",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "cash",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 1)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";

                $rstriv = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', $brcode)
                                    ->where('expansion', 1);
                            })
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', '!=', $brcode);
                            });
                    })
                    ->orderBy('contno')
                    ->get();

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";

                        if ($buyer == "CANCELLED") {
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if ($trivtypes == "") {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }

                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }

                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of if

        //-- SJ Entries
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $juanslife = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_sjlot')
                    ->whereNotIn('areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', '!=', $brcode);
                    })
                    ->whereNotIn('areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', $brcode)
                            ->where('expansion', 1);
                    });
            })
            ->selectRaw('SUM(juanslife * 12) AS jl')
            ->value('jl');
    }
}
