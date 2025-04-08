<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\SalesJournalEntry;

use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SJPrinting2Ctrl extends Controller
{
    //
    public function SJPrint($date_from, $date_to, $brcode, $userid)
    {
        set_time_limit(0);

        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        $UserID = $userid;
        $branch_code = $brcode;
        //declare arrays
        $final_array = [];
        $arr_jv = [];
        $arrsj = [];
        $arrentry = [];
        $arrnolots = [];
        $arrtrivplan = [];
        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        $details->jv_number = date("Y-m", strtotime($date_to)) . "-02";

        //report header
        $header = (array)
        [
            'title' => 'SALES JOURNAL - EXPANSION',
            'branch_details' => $libraries->getBranchDetails($branch_code),
            'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
        ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $this->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //installment lots

        $this->fetchLotsByType($details->date1, $details->date2, $details->year, $branch_code, 2, $final_array, $arrnolots, $arrentry, );

        // installment triv
        $this->fetchTrivantageByType($details->date1, $details->date2, $details->year, $branch_code, 2, $final_array);

        //cash lots
        $this->fetchLotsByType($details->date1, $details->date2, $details->year, $branch_code, 1, $final_array, $arrnolots, $arrentry, );

        //cash triv
        $this->fetchTrivantageByType($details->date1, $details->date2, $details->year, $branch_code, 1, $final_array, );

        //complete list lots
        $this->fetchLotsByType($details->date1, $details->date2, $details->year, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete');
        $this->fetchLotsByType($details->date1, $details->date2, $details->year, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete');

        //complete list triv
        $this->fetchTrivantageByType($details->date1, $details->date2, $details->year, $branch_code, 2, $final_array, 'complete');
        $this->fetchTrivantageByType($details->date1, $details->date2, $details->year, $branch_code, 1, $final_array, 'complete');

        // return $arrentry;

        //-- SJ Entries
        $this->SJEntry($details, $branch_code, 2, $arrsj, $arrentry, $trivtypes, $sjentry, $final_array);

        //-- JV Entry
        $this->JVEntry($details, $branch_code, 2, $arr_jv, $arrnolots, $arrjvent, $arrtrivplan, $arrentry, $final_array);

        //return $final_array;
        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal2',
            ['headers' => $header, 'body' => $final_array]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('SALES-JOURNAL_1_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }
    public function JVEntry($details, $branch_code, $sale_type, $arr_jv, &$arrnolots, &$arrjvent, &$arrtrivplan, &$arrentry, &$final_array)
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
            $totaldevcost += round(floatval($row["no_of_lots"]), 0) * round(floatval($row['devcost']), 2);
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
                $rstrivgpr = areaGPR::where('brcode', $branch_code)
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
            //     ->where('bookcode', $branch_code)
            //     ->where('expansion', 1)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->where('posted', 1)
            //     ->first();

            // if (!empty($rschecklang)) {
            //     SalesJournalJv::where('brcode', $branch_code)
            //         ->where('bookcode', $branch_code)
            //         ->where('expansion', 1)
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

                $final_array['ACCOUNT']['ENTRY']['']['CLOSING ENTRY'][] = $sjentry;
            }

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
            //     ->where('expansion', 1)
            //     ->where('posted', 1)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->first();
            // if (!empty($rsCheck)) {
            //     SalesJournalEntry::where('brcode', $branch_code)
            //         ->where('bookcode', $branch_code)
            //         ->where('expansion', 1)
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
                $sjentry->account_code = $acctcode;
                $sjentry->account_name = $acctname;
                $sjentry->cdebit = $cdebit;
                $sjentry->ccredit = $ccredit;

                $final_array['ACCOUNT']['ENTRY']['']['SALES JOURNAL ENTRY'][] = $sjentry;
            }
        }
    }

    public function checkSJHead(object $details, $branch_code)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();


        $sjlot = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $area_gpr)
            ->first();

        if (empty($sjlot)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }

        $sjlot = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $area_gpr)
            ->first();

        if (empty($sjlot)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }

    public function checkDataLots(
        $date1,
        $date2,
        $branch_code,
        $expansion,
        $epi,
        $type,
        $array_key,
        $sale_type
    ) {

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', $epi)
            ->pluck('uid')
            ->toArray();

        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', $expansion)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        $lots = $array_key != 'COMPLETE' ?
            SalesJournalLot::whereIn('headuid', $sj_head)
            ->where('saletype', $sale_type)
            ->whereIn('areaid', $area_gpr)
            ->first()
            :
            SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $area_gpr)
            ->first();

        if (!empty($lots) && $type == 'lots') {
            return $lots;
        } else {
            return [];
        }
    }

    public function getLots($date1, $date2, $branch_code, $area_id, $sale_type, $epi, $array_key)
    {


        $sj_lot = SalesJournalLot::where('areaid', $area_id)
            ->where('saletype', $sale_type)
            ->pluck('headuid')
            ->toArray();



        $lot_data = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', $epi)
            ->whereIn('uid', $sj_lot)
            ->orderBy('contno')
            ->get();
        // $sj_lot = $array_key != 'COMPLETE' ?
        //     SalesJournalLot::
        //         where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
        //         ->where('saletype', '=', $sale_type)
        //         ->pluck('headuid')
        //         ->distinc()
        //         ->toArray()
        //     :
        //     SalesJournalLot::select('headuid')
        //         ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
        //         ->pluck('headuid')
        //         ->toArray();

        // $lot_data = SalesJournalHead::where('brcode', $branch_code)
        //     ->whereBetween('contdate', [$date1, $date2])
        //     ->where('epi', $epi)
        //     ->whereIn('uid', $sj_lot)
        //     ->orderBy('contno')
        //     ->first();

        // return $lot_data;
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

    public function getLotDetails($area_id, $head_uid, $sale_type, )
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
<<<<<<< HEAD
=======
            ->first()
            :
            SalesJournalLot::select(
                DB::raw('SUM(nolots) as no_of_lots'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(docfee) as document_fee'),
                DB::raw('SUM(pcf) as perpetual_care_fee'),
                DB::raw('SUM((amount - pcf) - docfee) as net_amount'),
            )
            ->where('headuid', $head_uid)
            ->where(DB::raw('cast(areaid as int)'), '=', $area_id)
>>>>>>> 96121886bb862e30a135abbb412384d58380492d
            ->first();

        return $lot_data;
    }

    public function headUID(
        $date1,
        $date2
        ,
        $branch_code
    ) {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$date1, $date2])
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
    public function areaGPR($branch_code)
    {
        $areaid = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', '=', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        if (!empty($areaid)) {
            return $areaid;
        } else {
            return [];
        }
    }

    public function fetchLotsByType($date1, $date2, $year, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($date1, $date2, $branch_code, $sale_type, 'lots', );

        if (!empty($lots_installment)) {

            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;
            $no_of_lots = 0;
            $contract_price = 0;
            $document_fee = 0;
            $perpetual_care_fee = 0;
            $new_sales = 0;

            /// Per area
            $lot_areas = SalesJournalLot::select(
                'areaid as id',
                'areaname as name',
            )
                ->whereIn('headuid', $this->headUID($date1, $date2, $branch_code))
                ->whereIn('areaid', $this->areaGPR($branch_code))
                ->distinct()
                ->orderBy('areaname')
                ->get();


            foreach ($lot_areas as $area) {

                $area_id = str_pad($area->id, strlen($area->id) + 2, '0', STR_PAD_LEFT);
                $area_name = trim($area->name);
                $dev_cost = 3000;
                $branch = LBBranch::select('BrLoc')
                    ->where('BrCode', '=', $branch_code)
                    ->first();
                $br_name = trim($branch->BrLoc);


                /// Dev Cost
                $dev_cost = areaGPR::select('devcost')
                    ->where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->where('nyear', $year)
                    ->first();

                if (!empty($dev_cost)) {
                    $dev_cost = round(floatval($dev_cost->devcost), 2);
                }

                $inst_lots = $this->getLots($date1, $date2, $branch_code, $area_id, $sale_type, 0, $array_key);

                if (!empty($inst_lots)) {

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
                                $base_array->contract_date = $transaction_type;
                                $base_array->buyer = 'PREV CN: ' . $previous_contract_number;
                                $base_array->contract_number = 'PREV CP: ' . $previous_contract_price;
                                $base_array->no_of_lots = 'PREV LOTS: ' . $previous_lots;
                                $base_array->lot_price = 'APP. INC.: ' . $appraisal;

                                $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            }

                            if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT" || $transaction_type == "RESTRUCTURE") {
                                //change remarks
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                                continue;
                            }
                        }

                        //Lots
                        $lot_details = $this->getLotDetails($area_id, $unique_id, $sale_type, );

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
                        $arrnolots[] = [
                            'area_id' => $area_id,
                            'no_of_lots' => $inst_total_lot,
                            'type' => $saletype,
                            'devcost' => $dev_cost,

                        ];
                    }



                    // if (!empty($arr_jv)) {
                    //         $final_array['arrentry'] = $arr_jv;
                    //     }
                }

            }
<<<<<<< HEAD
            if ($list != 'complete') {
                $saletype = $sale_type == 2 ? 'installment' : 'cash';
                $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => $inst_total_docfee, "pcf" => $inst_total_pcf, "sales" => $inst_total_sales, "type" => $saletype, "payfor" => 'lot', "triv" => ""];
=======
            if ($array_key == 'COMPLETE') {
                foreach ($lot_areas as $area) {
                    $area_id = trim($area->id);
                    $area_name = trim($area->name);
                    $total_lots = 0;

                    $inst_lots = $this->getLots($date1, $date2, $branch_code, $area_id, $sale_type, 0, $array_key);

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
                                $base_array->contract_date = $transaction_type;
                                $base_array->buyer = 'PREV CN: ' . $previous_contract_number;
                                $base_array->contract_number = 'PREV CP: ' . $previous_contract_price;
                                $base_array->no_of_lots = 'PREV LOTS: ' . $previous_lots;
                                $base_array->lot_price = 'APP. INC.: ' . $appraisal;

                                $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            }
                            if ($array_key != 'COMPLETE') {
                                if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT" || $transaction_type == "RESTRUCTURE") {
                                    //change remarks
                                    $base_array->remarks = $transaction_type;

                                    $final_array['LOT'][$array_key][$area_name][] = $base_array;
                                    continue;
                                }
                            } else {
                                if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "REINSTATEMENT") {
                                    //change remarks
                                    $base_array->remarks = $transaction_type;

                                    $final_array['LOT'][$array_key][$area_name][] = $base_array;
                                    continue;
                                }
                            }
                        }

                        //Lots
                        $lot_details = $this->getLotDetails($area_id, $unique_id, $sale_type, $array_key);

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

                            $total_lots += $no_of_lots;
                            $base_array->no_of_lots = $no_of_lots;
                            $base_array->lot_price = $contract_price;
                            $base_array->doc_fee = $document_fee;
                            $base_array->pcf = $perpetual_care_fee;
                            $base_array->sales = $new_sales;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                        }
                    }

                    $arr_jv[] = [
                        'area_id' => $area_id,
                        'no_of_lots' => $total_lots,
                        'type' => $array_key,
                    ];
                    if (!empty($arr_jv)) {
                        $final_array['arrentry'] = $arr_jv;
                    }
                }
                return $final_array;
>>>>>>> 96121886bb862e30a135abbb412384d58380492d
            }
        }
    }

    public function checkDataPerType($date1, $date2, $branch_code, $sale_type, $type, )
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $area_gp = AreaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $area_gp)
            ->where('saletype', $sale_type)
            ->select('headuid')
            ->first();

        if ($lots && $type == 'triv') {
            $triv = SalesJournalTrivantage::whereIn('headuid', $lots)
                ->whereIn('headuid', $lots)
                ->where('saletype', $sale_type)
                ->first();
            return $triv;
        }
        if ($type == 'lots') {
            $lots_details = SalesJournalLot::whereIn('headuid', $sj_head)
                ->whereIn('areaid', $area_gp)
                ->where('saletype', $sale_type)
                ->first();

            return $lots_details;
        } else {
            return [];
        }

    }
    public function fetchTrivantageByType($date1, $date2, $year, $branch_code, $sale_type, &$final_array, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : 'CASH') : 'COMPLETE';
        $triv_installment = $this->checkDataPerType($date1, $date2, $branch_code, $sale_type, 'triv', );
        $inst_total_contrec = 0;
        $inst_total_sales = 0;

        if (!empty($triv_installment) > 0) {
            $final_array = [];

            $areaid = areaGPR::where('brcode', $branch_code)
                ->where('bookcode', $branch_code)
                ->where('expansion', 1)
                ->pluck('areaid')
                ->toArray();


            $headuid = SalesJournalLot::where('areaid', $areaid)
                ->pluck('headuid')
                ->toArray();

            $triv_data = SalesJournalHead::select(
                'uid as id',
                'buyer',
                'contdate as contract_date',
                'contno as contract_number',

            )
                ->where('brcode', $branch_code)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0)
                ->whereIn('uid', $headuid)
                ->orderBy('contno')
                ->get();

            if (count($triv_data) > 0) {
                $trivtype = '';
                foreach ($triv_data as $triv) {
                    $head_uid = $triv->id;
                    $contract_date = $triv->contract_date;
                    $contract_number = $triv->contract_number;
                    $buyer = $triv->buyer;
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
                        DB::raw('SUM(sales) as sales'),
                        DB::raw('MAX(trivtype) as trivtype')
                    )
                        ->where('headuid', $head_uid)
                        ->where('saletype', $sale_type)
                        ->first();

                    $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);
                    $sales = is_null($triv_plan_details->sales) ? 0 : round(floatval($triv_plan_details->sales), 2);

                    if ($plan_price > 0) {
                        $trivtype = $triv_plan_details->trivtype;
                        $base_array = (object) [
                            'contract_date' => $contract_date,
                            'contract_number' => $contract_number,
                            'buyer' => $buyer,
                            'no_of_lots' => '',
                            'lot_price' => '',
                            'doc_fee' => $plan_price,
                            'pcf' => '',
                            'sales' => $sales,
                            'remarks' => $remarks,
                            'triv' => $trivtype,
                        ];

                        $final_array['TRIVANTAGE'][$array_key][$br_name]['DETAILS'][] = $base_array;
                    }
                    $arrentry[] = [
                        "contrec" => $inst_total_contrec,
                        "docfee" => 0,
                        "pcf" => 0,
                        "sales" => $inst_total_sales,
                        "type" => $array_key,
                        "payfor" => "plan",
                        "trivtype" => $trivtype,
                        // "trivtype" => 'TRIVANTAGE GOLD'
                    ];
                    if (!empty($arrentry)) {
                        $final_array['arrentry'] = $arrentry;
                    }

                }
<<<<<<< HEAD
=======
            }
            // return $final_array;
        }

        ///COMPLETE
        if (!empty($triv_installment) > 0 && ($array_key == 'COMPLETE')) {
            $triv_data = SalesJournalHead::select(
                'uid as id',
                'buyer',
                'contdate as contract_date',
                'contno as contract_number',

            )
                ->where('brcode', $branch_code)
                ->whereBetween('contdate', [$date1, $date2])
                ->orderBy('contno')
                ->get();
            if (count($triv_data) > 0) {
                $final_array = [];
                $inst_total_contrec = 0;
                $inst_total_sales = 0;

                foreach ($triv_data as $triv) {
                    $head_uid = $triv->id;
                    $buyer = $triv->buyer;
                    $contract_date = $triv->contract_date;
                    $contract_number = $triv->contract_number;
                    $remarks = '';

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
                    $sales = is_null($triv_plan_details->sales) ? 0 : round(floatval($triv_plan_details->sales), 2);

                    if (($plan_price) > 0) {
                        $base_array = (object) [
                            'contract_date' => $contract_date,
                            'contract_number' => $contract_number,
                            'buyer' => $buyer,
                            'no_of_lots' => '',
                            'lot_price' => $plan_price,
                            'doc_fee' => '',
                            'pcf' => '',
                            'sales' => $sales,
                            'remarks' => $remarks,
                        ];

                        $final_array['TRIVANTAGE'][$array_key]['DETAILS'][] = $base_array;

                        $inst_total_contrec += $plan_price;
                        $inst_total_sales += $sales;
                    }
                }

                $final_array['TRIVANTAGE']['COMPLETE']['total_contrec'] = $inst_total_contrec;
                $final_array['TRIVANTAGE']['COMPLETE']['total_sales'] = $inst_total_sales;

                return $final_array;
>>>>>>> 96121886bb862e30a135abbb412384d58380492d
            }
        }
    }
    public function LotList($date_from, $date_to, &$final_array, $branch_code, $user_id, $list = '', $sale_type)
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$date_from, $date_to])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        $rschk = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $area_gpr)
            ->first();

        if (count($rschk) > 0) {
            $rsarea = SalesJournalLot::select('areaid', 'areaname')
                ->where('headuid', $sj_head)
                ->where('areaid', $area_gpr)
                ->orderBy('areaname')
                ->get();

            foreach ($rsarea as $row) {
                $area_id = $row->areaid;
                $area_name = $row->areaname;
                $area_lot = 0;
                $area_contrec = 0;
                $area_docfee = 0;
                $area_pcf = 0;
                $area_sales = 0;
                $brname = "";

                $rslot = SalesJournalLot::select('areaid', 'areaname')
                    ->where('headuid', $sj_head)
                    ->where('areaid', $area_id)
                    ->orderBy('contno')
                    ->get();

                if (count($rslot) > 0) {
                    foreach ($rslot as $row1) {
                        $unique_id = $row1->uid;
                        $contract_date = substr($row1->contdate, 0, 10);
                        $contract_number = $row1->contno;
                        $buyer = trim($row1->buyer);
                        $previous_contract_number = $row1->prevcn;
                        $previous_lots = $row1->prevlots == 0 ? '' : $row1->prevlots;
                        $previous_contract_price = $row1->prevcp == 0 ? '' : $row1->prevcp;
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
                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            continue;
                        }
                    }
                }
            }
        }
    }
    //SJ ENTRIES

    public function getSJentryDetails($branch_code, $date1, $date2)
    {

        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $sj_lot =
            SalesJournalLot::where('areaid', $area_gpr)
            ->pluck('headuid')
            ->toArray();

        $jl = SalesJournalHead::where('brcode', $branch_code)
            ->select('juanslife')
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->sum(DB::raw('juanslife * 12'));

        $jlc = SalesJournalHead::where('juanslife', '>', 0)
            ->where('brcode', $branch_code)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->count('juanslife');

        return ['jl' => $jl, 'jlc' => $jlc];
    }
<<<<<<< HEAD
=======
    //JUANS LIFE
    public function sjEntry($date1, $date2, $branch_code, $sale_type, $final_array, $list)
    {
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $jlDetails = $this->getSJentryDetails($branch_code, $date1, $date2);
        // return response()->json($jlDetails['jl']);
        $juanslife = is_null($jlDetails['jl']) ? 0 : round(floatval($jlDetails['jl']), 2);
        $juancount = is_null($jlDetails['jlc']) ? 0 : intval($jlDetails['jlc']);
        $juanincome = round(90 * $juancount, 2);
        $juanremit = $juanslife - $juanincome;

        $arrsj = [
            ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-02", "acctname" => "CONTRACTS RECEIVABLE PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-03", "acctname" => "CONTRACTS RECEIVABLE PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "100 200-05", "acctname" => "CONTRACTS RECEIVABLE ENTOMBMENT", "debit" => 0, "credit" => 0],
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
            ["acctcode" => "400 400-30", "acctname" => "MISCELLANEOUS INCOME - JUAN`S LIFE", "debit" => 0, "credit" => $juanincome]
        ];
        ///NOT FINAL
        ///TODO: ADD LOT ENTRY
        $lotEntry = $this->fetchTrivantageByType($date1, $date2, $branch_code, $sale_type, $final_array, $list = '');

        $arrentry = $lotEntry['arrentry'];
        $payType = $lotEntry['arrentry'][0]['payfor'];
        $trivtypes = $lotEntry['arrentry'][0]['trivtype'];
        $totaldebit = 0;
        $totalcredit = 0;
        return response()->json($arrentry);
        foreach ($arrentry as $row) {
            if ($row['payfor'] == 'lot') {
                foreach ($arrsj as $myrow) {
                    if ($myrow['acctcode'] == "100 200-01") {
                        $myrow['debit'] = round(floatval($myrow['debit']), 2) + round(floatval($row['contrec']), 2) + round(floatval($row['docfee']), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-01") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row["type"]) == "CASH") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
            if ($row['payfor'] == 'plan') {
                foreach ($arrsj as $myrow) {
                    if ($trivtypes == "TRIVANTAGE GOLD") {
                        if ($myrow['acctcode'] == "100 200-06") {
                            $myrow['debit'] = round(floatval($myrow['debit']), 2) + round(floatval($row['contrec']), 2) + round(floatval($row['docfee']), 2);
                        }
                    } else {
                        if ($myrow['acctcode'] == "100 200-02") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                        }
                    }
                    if (trim($myrow['acctcode']) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row['type']) == 'INSTALLMENT') {
                    foreach ($arrsj as $myrow) {
                        if (trim($myrow['acctcode']) == '400 100-03') {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row['type']) == 'CASH') {
                    foreach ($arrsj as $myrow) {
                        if (trim($myrow['acctcode']) == '400 100-07') {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
        }

        foreach ($arrsj as $row) {
            $acctcode = $row['acctcode'];
            $acctname = trim($row['acctname']);
            $debit = round(floatval($row['debit']), 2);
            $credit = round(floatval($row['credit']), 2);

            $totaldebit += $debit;
            $totalcredit += $credit;

            if ($debit == 0) {
                $cdebit = '';
            } else {
                $cdebit = number_format($debit, 2);
                if ($credit == 0)
                    $ccredit = "";
                else {
                    $ccredit = number_format($credit, 2);
                }
                return response()
                    ->json([$debit, $credit]);
                if ($debit != 0 || $credit != 0) {
                    if ($branch_code == '') {
                        $bc = $branch_code;
                    } else {
                        $bc = $branch_code;
                    }
                    // $saveData = SalesJournalEntry::insert([
                    //     'brcode' => $branch_code,
                    //     'bookcode' => $bc,
                    //     'acctcode' => $acctcode,
                    //     'acctname' => $acctname,
                    //     'debit' => $debit,
                    //     'credit' => $credit,
                    //     'date1' => $date1,
                    //     'date2' => $date2,
                    //     'posted' => 1,
                    // ]);
                    // DB::commit();
                    return response()
                        ->json(['message' => "You have successfully added new details!"]);
                }
            }
        }
    }

    //JV ENTRIES

    //JUANS LIFE
    public function jvEntry($date1, $date2, $branch_code, $year, $sale_type, $final_array, $list)
    {
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;
        $totaldevcost = 0;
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
        $jv_arr = [];
        $lotEntry = $this->fetchLotsByType($date1, $date2, $year, $branch_code, $sale_type, $final_array, $list = '', $jv_arr);

        foreach ($lotEntry['arrentry'] as $row) {
            $totaldevcost += floatval($row['no_of_lots']) * round(floatval($row['dev_cost']), 2);
        }

        $arr_jv[] = array("acctcode" => "100 600-02", "acctname" => "DEVELOPMENT COST - LOTS", "debit" => 0, "credit" => $totaldevcost);
        $totalsales1 = 0;
        $totalsales2 = 0;
        ///NOT FINAL
        //TODO: ADD LOT ENTRY
        $lotEntry = $this->fetchTrivantageByType($date1, $date2, $branch_code, $sale_type, $final_array, $list = '');
        $arrentry = $lotEntry['arrentry'];
        // return response()->json($lotEntry['arrentry']);

        foreach ($arrentry as $row) {
            ///LOT
            ///TODO: CHECK LOT payfor
            if (trim($row['payfor']) == 'lot') {
                if (trim($row["type"]) == "INSTALLMENT") {
                    foreach ($arr_jv as $myrow) {
                        if (trim($myrow['acctcode']) == "400 100-01") {
                            $myrow['debit'] = round(floatval($myrow['debit']), 2) + round(floatval($row['sales']), 2);
                            $totalsales1 += round(floatval($row['sales']), 2);
                        }
                    }
                }
                if (trim($row['type']) == 'CASH') {
                    foreach ($arr_jv as $myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
            ///PLAN
            if (trim($row['payfor']) == 'plan') {
                if (trim($row["type"]) == "INSTALLMENT") {
                    foreach ($arr_jv as $myrow) {
                        if (trim($myrow['acctcode']) == "400 100-03") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
                if (trim($row['type']) == 'CASH') {
                    foreach ($arr_jv as $myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);
                        }
                    }
                }
            }
        }
        $unrealized_gp = $totalsales1 - $totaldevcost;
        // return response()->json($totalsales1);
        $arr_jv[] = array("acctcode" => "200 400-01", "acctname" => "UNREALIZED GROSS PROFIT LOT", "debit" => 0, "credit" => $unrealized_gp);
        $dis_trivgold = 0;
        $arrtrivplan = $this->fetchTrivantageByType($date1, $date2, $branch_code, $sale_type, $final_array, $list = '');
        // return response()->json($arrtrivplan['arrentry']);
        foreach ($arrtrivplan['arrentry'] as $row) {
            if (trim($row['trivtype']) == "TRIVANTAGE GOLD") {
                $dis_trivgold += round(floatval($row['sales']), 2);
            }
        }

        if ($dis_trivgold > 0) {
            $arr_jv[] = ["acctcode" => "200 600-31", "acctname" => "DUE TO ETERNAL PLANS INC - TRIVANTAGE GOLD", "debit" => 0, "credit" => $dis_trivgold];
        }
        $dis_trivplan = $totalsales2 - $dis_trivgold;

        if ($dis_trivgold > 0) {
            $duetoepi = 0;
            $ugp_plan = $dis_trivplan;
            $rstrivgpr = areaGPR::where('brcode', $branch_code)
                ->where('areaname', 'TRIVANTAGE')
                ->orderBy('nyear', 'desc')
                ->first('gpr');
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

        $totaldebit = 0;
        $totalcredit = 0;
        foreach ($arr_jv as $row) {
            $acctcode = $row['acctcode'];
            $acctname = trim($row['acctname']);
            $debit = round(floatval($row['debit']), 2);
            $credit = round(floatval($row['credit']), 2);
            $totaldebit += $debit;
            $totalcredit += $credit;
            if ($debit == 0)
                $credit = '';
            else {
                $cdebit = number_format($debit, 2);
            }

            if ($credit == 0)
                $ccredit = "";
            else {
                $ccredit = number_format($credit, 2);
            }

            if ($debit != 0 || $credit != 0) {
                //TODO: Insert data For JV
                // $saveData = SalesJournalJv::insert([
                //     'jvnumber' => $date1,
                //     'brcode' => $branch_code,
                //     'bookcode' => $branch_code,
                //     'acctcode' => $acctcode,
                //     'acctname' => $acctname,
                //     'debit' => $debit,
                //     'credit' => $credit,
                //     'date1' => $date1,
                //     'date2' => $date2,
                // ]);
                // DB::commit();
                return response()
                    ->json(['message' => "You have successfully added new details!"]);
            }
        }
        //
    }
>>>>>>> 96121886bb862e30a135abbb412384d58380492d
    //Remove
    public function Remove($brcode, $date1, $date2, $begmonth, $endmonth, $bookcode, $type)
    {
        //SJ

        // if ($type = 'SJ' && ($date1 == $begmonth && $date2 == $endmonth)) {
        //     $rschecking = SalesJournalEntry::where('brcode', $brcode)
        //         ->where('bookcode', $bookcode)
        //         ->where('date1', $date1)
        //         ->where('date2', $date2)
        //         ->where('posted', 1)
        //         ->first();
        //     return response()->json($rschecking);
        // }
        // //JV
        // if ($type = 'JV' && ($date1 == $begmonth && $date2 == $endmonth)) {
        //     $rschecklang = SalesJournalJv::where('brcode', $brcode)
        //         ->where('expansion', 1)
        //         ->where('date1', $date1)
        //         ->where('date2', $date2)
        //         ->where('posted', 1)
        //         ->first();
        //     return response()->json($rschecklang);
        // }
    }
    public function juansCounts($branch_code, $details)
    {

        $areaGpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $sj_lot = SalesJournalLot::whereIn('areaid', $areaGpr)
            ->pluck('headuid')
            ->toArray();

        $juanscount = SalesJournalHead::where('brcode', $branch_code)
            ->where('juanslife', '>', 0)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->count();
        return $juanscount;
    }
    public function juansLife($branch_code, $details)
    {
        $areaGpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();


        $sj_lot = SalesJournalLot::whereIn('areaid', $areaGpr)
            ->pluck('headuid')
            ->toArray();

        $juanslife = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sj_lot)
            ->sum(DB::raw('juanslife * 12'));

        return $juanslife;
    }
}
