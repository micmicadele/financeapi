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
use App\Models\Finance\tLots;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;

final class SJPrintingChildCtrl extends Controller
{

    public function SJPrint($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $final_array = array();
        $arrjvent = array();
        $arrentry = array();
        $arr_sj = array();
        $arrtrivplan = array();
        $trivtypes = array();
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

        $no_data = $helper->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        //-- Installment
        //-- Lot`
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrjvent);

        //-- Installment
        //-- Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrentry, $arrjvent, $arrtrivplan);

        //-- CASH
        //-- Lot
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrjvent);

        //-- CASH
        //-- Trivantage
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrentry, $arrjven, $arrtrivplan);

        //-- COMPLETE
        //-- Lot
        $this->fetchCompleteLots($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete', );
        $this->fetchCompleteLots($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete', );

        //-- COMPLETE
        //-- Trivantages
        $this->fetchCompleteTrivantage($details, $branch_code, 1, $final_array, 'complete');
        $this->fetchCompleteTrivantage($details, $branch_code, 2, $final_array, 'complete');


        $this->SJEntry($branch_code, 2, $arr_sj, $arrnolots, $arrentry, $arrtrivplan, $details, $arrjvent, $trivtypes);
        $this->JVEntry($branch_code, 2, $arr_sj, $arrnolots, $arrjvent, $arrtrivplan);

        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        // Print
        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal3',
            ['header' => $header, 'body' => $final_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_4_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");

    }
    public function SJEntry($branch_code, $sale_type, $arr_jv, $arrnolots, $arrentry, $arrtrivplan, $details, $arrjvent, $trivtypes)
    {
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $juanslife = $this->JuansLife($branch_code, $details);
        $juanlifecount = $this->JuanslifeCount($branch_code, $details);
        $juancount = is_null($juanlifecount) ? 0 : intval($juanlifecount);
        $juanincome = round(90 * $juancount, 2);
        $juanremit = $juanslife - $juanincome;

        $arrsj = [];
        $arrsj[] = ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 200-02", "acctname" => "CONTRACTS RECEIVABLE PLAN", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 200-03", "acctname" => "CONTRACTS RECEIVABLE PLUS", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 200-05", "acctname" => "CONTRACTS RECEIVABLE ENTOMBMENT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 200-06", "acctname" => "CONTRACTS RECEIVABLE GOLD", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "100 500-10", "acctname" => "PREPAID INSURANCE - JUAN`S LIFE", "debit" => $juanslife, "credit" => 0];
        $arrsj[] = ["acctcode" => "200 1400", "acctname" => "RESERVE FOR PERPETUAL CARE FUND", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "200 600-32", "acctname" => "DUE TO ETERNAL PLANS INC JUAN`S LIFE", "debit" => 0, "credit" => $juanremit];
        $arrsj[] = ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-04", "acctname" => "INSTALLMENT SALES - ENTOMBMENT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0];
        $arrsj[] = ["acctcode" => "400 400-30", "acctname" => "MISCELLANEOUS INCOME - JUAN`S LIFE", "debit" => 0, "credit" => $juanincome];

        foreach ($arrjvent as $row) {
            $trivtypes = trim($row['triv']);
            if ($row['payfor'] == 'lot') {
                foreach ($arrsj as $myrow) {
                    if ($myrow['acctcode'] == '100 200-01') {
                        $myrow['debit'] = round(floatval($myrow['debit']), 2) + round(floatval($row['contrec']), 2) + round(floatval($row['docfee']), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                    if (trim($row["type"]) == "installment") {
                        foreach ($arrsj as $myrow) {
                            if (trim($myrow["acctcode"]) == "400 100-01") {
                                $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                                break;
                            }
                        }
                    }
                    if (trim($row["type"]) == "cash") {
                        foreach ($arrsj as $myrow) {
                            if (trim($myrow["acctcode"]) == "400 100-05") {
                                $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                                break;
                            }
                        }
                    }
                }
            }
            if (trim($row["payfor"]) == "crypt") {
                foreach ($arrsj as &$myrow) {
                    if (trim($myrow["acctcode"]) == "100 200-04") {
                        $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
                    }
                }
                if (trim($row["type"]) == "installment") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-02") {
                            $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arrsj as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-06") {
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
                        }
                    } else {
                        if (trim($myrow["acctcode"]) == "100 200-02") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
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

        $totaldebit = 0;
        $totalcredit = 0;

        foreach ($arrsj as $row) {
            $acctcode = $row["acctcode"];
            $acctname = str_replace("Ñ", "N", utf8_encode($row["acctname"]));
            $debit = round(floatval($row["debit"]), 2);
            $credit = round(floatval($row["credit"]), 2);

            $totaldebit += $debit;
            $totalcredit += $credit;


            if ($debit == 0)
                $cdebit = "";
            else
                $cdebit = number_format($debit, 2);

            if ($credit == 0)
                $ccredit = "";
            else
                $ccredit = number_format($credit, 2);
            if ($debit != 0 || $credit != 0) {


                if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
                    //TODO: insert fucntion 
                    // SalesJournalEntry::insert([
                    //     'brcode' => $branch_code,
                    //     'bookcode' => $branch_code,
                    //     'acctcode' => $acctcode,
                    //     'acctname' => $acctname,
                    //     'debit' => $debit,
                    //     'credit' => $credit,
                    //     'date1' => $details->date1,
                    //     'date2' => $details->date2,
                    //     'posted' => 1
                    // ]);
                    // DB::commit();
                }
            }
        }
    }
    public function JuanslifeCount($branch_code, $details)
    {
        $areagpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->pluck('areaid')
            ->toArray();

        $areagpr1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $sjlot = SalesJournalLot::whereNotIn('areaid', $areagpr)
            ->whereNotIn('areaid', $areagpr1)
            ->pluck('headuid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sjlot, $chunkSize);

        $totalJuansCount = 0;


        foreach ($chunks as $chunk) {
            $juanscount = SalesJournalHead::where('brcode', $branch_code)
                ->where('juanslife', '>', 0)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->count();

            $totalJuansCount += $juanscount;
        }

        return $totalJuansCount;
    }
    public function JuansLife($branch_code, $details)
    {

        $areagpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->pluck('areaid')
            ->toArray();

        $areagpr1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $sjlot = SalesJournalLot::whereNotIn('areaid', $areagpr)
            ->whereNotIn('areaid', $areagpr1)
            ->pluck('headuid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sjlot, $chunkSize);

        $totalJuansLife = 0;


        foreach ($chunks as $chunk) {
            $juanslife = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->whereIn('uid', $chunk)
                ->sum(DB::raw('juanslife * 12'));

            $totalJuansLife += $juanslife;
        }

        return $totalJuansLife;
    }

    public function JVEntry($branch_code, $sale_type, $arr_jv, $arrnolots, $arrjvent, $arrtrivplan)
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

        $totaldevcost1 = 0;
        $totaldevcost2 = 0;
        foreach ($arrnolots as $row) {
            if ($row["ltype"] == "lot")
                $totaldevcost1 += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
            if ($row["ltype"] == "crypt")
                $totaldevcost2 += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
        }

        $arr_jv[] = ["acctcode" => "100 600-02", "acctname" => "DEVELOPMENT COST - LOTS", "debit" => 0, "credit" => $totaldevcost1];
        $arr_jv[] = ["acctcode" => "100 600-03", "acctname" => "DEVELOPMENT COST - CRYPT", "debit" => 0, "credit" => $totaldevcost2];

        $totalsales1 = 0;
        $totalsales2 = 0;
        $totalsales3 = 0;

        foreach ($arrjvent as $row) {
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
            if (trim($row["payfor"]) == "crypt") {
                if (trim($row["type"]) == "installment") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-02") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales3 += round(floatval($row["sales"]), 2);
                            break;
                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-06") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales3 += round(floatval($row["sales"]), 2);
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
        $unrealized_gp = $totalsales1 - $totaldevcost1;
        $arr_jv[] = ["acctcode" => "200 400-01", "acctname" => "UNREALIZED GROSS PROFIT LOT", "debit" => 0, "credit" => $unrealized_gp];
        $unrealized_gp = $totalsales3 - $totaldevcost2;
        $arr_jv[] = ["acctcode" => "200 400-04", "acctname" => "UNREALIZED GROSS PROFIT CRYPT", "debit" => 0, "credit" => $unrealized_gp];

        $dis_trivgold = 0;
        foreach ($arrtrivplan as $row) {
            if (trim(strtoupper($row['trivtype'])) == "TRIVANTAGE GOLD") {
                $dis_trivgold += round(floatval($row['sales']), 2);
            }
            if ($dis_trivgold > 0) {
                $arr_jv[] = ["acctcode" => "200 600-31", "acctname" => "DUE TO ETERNAL PLANS INC - TRIVANTAGE GOLD", "debit" => 0, "credit" => $dis_trivgold];
            }
        }
        $dis_trivplan = $totalsales2 - $dis_trivgold;

        if ($dis_trivplan > 0) {

            $duetoepi = 0;
            $ugp_plan = $dis_trivplan;
            $rstrivgpr = areaGPR::where('brcode', $branch_code)
                ->where('areaname', 'TRIVANTAGE')
                ->orderBy('nyear')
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
        return $arr_jv;
    }
    public function fetchCompleteTrivantage($details, $branch_code, $sale_type, &$final_array, $list)
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $triv_installment = [];

        ///Complete
        $triv_installment = $this->fetchTrivantageInstallmentComplete($details, $branch_code, 'triv');

        if (!empty($triv_installment)) {

            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = "";


            $triv_data = $this->getLotsTriv($details, $branch_code, $sale_type);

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
                // -- Plan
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
        }
    }
    public function fetchTrivantageInstallmentComplete($details, $branch_code, $type)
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
        $aregpr1 = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', '<>', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();
        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereIn('areaid', $aregpr)
            ->whereNot('areaid', $aregpr1)
            ->pluck('headuid')
            ->toArray();

        $triv = SalesJournalTrivantage::whereIn('headuid', $lots)
            ->first();

        if ((!empty($lots) && $type == 'lots') || (!empty($triv) && $type == 'triv')) {
            return $triv;
        } else {
            return [];
        }
    }
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, &$arrentry, &$arrjvent, &$arrtrivplan, $list = '')
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        if ($array_key != 'COMPLETE') {

            ///INSTALLMENT & CASH
            $triv_installment = $this->checkTrivInstallment($details, $branch_code, $sale_type, 'triv');
        } else {

            ///Complete
            $triv_installment = $this->fetchTrivantageInstallmentComplete($details, $branch_code, 'triv');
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

                //-- Plan
                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);

                if ($triv_plan_details->plan_price != null || $triv_plan_details->sales != null) {

                    foreach ($triv_plan_details as $row11) {
                        if (empty($trivtypes)) {
                            $trivtypes = trim(strtoupper($row11->trivtype));
                            $arrtrivplan[] = ['trivtype' => $row11->trivtype, "planprice" => $row11->plan_price, "vat" => $row11->vat, "sales" => $row11->sales, "saletype" => $row11->sale_type];
                        }
                    }
                }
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

            $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "plan", "triv" => "$trivtypes"];
            $arrjvent[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => strtolower($array_key), "payfor" => "plan", "triv" => "$trivtypes"];
        }

    }
    public function getLotsTriv($details, $branch_code, $sale_type)
    {
        $aregpr = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();
        $aregpr1 = areaGPR::where('brcode', $branch_code)
            ->distinct()
            ->where('bookcode', '<>', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();
        $sj_lot = SalesJournalLot::whereNot('areaid', $aregpr)
            ->whereNot('areaid', $aregpr1)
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
    public function checkTrivInstallment($details, $branch_code, $sale_type, $type)
    {
        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $area_gpr1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        if (!empty($sj_head)) {
            $sj_lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->whereNotIn('areaid', $area_gpr)
                ->whereNotIn('areaid', $area_gpr1)
                ->pluck('headuid')
                ->toArray();

            if (!empty($sj_lot)) {
                $chunkSize = 2000;
                $chunks = array_chunk($sj_lot, $chunkSize);
                $results = collect();

                foreach ($chunks as $chunk) {
                    $sj_triv = SalesJournalTrivantage::whereIn('headuid', $chunk)
                        ->where('saletype', $sale_type)
                        ->first();
                    if ($sj_triv) {
                        $results = $results->merge($sj_triv);
                    }
                }

                if ($results->isEmpty()) {
                    return response()->json(['message' => "NOTICE: No data found!"], 400);
                }

                return $results;
            }
        }
    }
    public function fetchCompleteLots($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots', $array_key);

        if (!empty($lots_installment)) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per Area
            $lot_areas = $this->checkLotArea($branch_code, $details, $sale_type, $array_key, 'lots');
            foreach ($lot_areas as $area) {
                $area_id = trim($area->id);
                $area_name = trim($area->name);
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;

                $inst_lots = $this->getCompleteLots($details, $branch_code, $area_id);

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

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            continue;
                        }
                    }

                    //--Lots 
                    $lot_details = $this->getCompleteLotDetails($area_id, $unique_id, $sale_type);
                    if (!empty($lot_details)) {

                        $no_of_lots = intval($lot_details->no_of_lots);
                        $contract_price = round(floatval($lot_details->total_amount), 2);
                        $document_fee = round(floatval($lot_details->document_fee), 2);
                        $perpetual_care_fee = round(floatval($lot_details->perpetual_care_fee), 2);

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
    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots', $array_key);

        if (!empty($lots_installment)) {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per Area
            $lot_areas = $this->checkLotArea($branch_code, $details, $sale_type, $array_key, 'lots');
            foreach ($lot_areas as $area) {
                $area_id = trim($area->id);
                $area_name = trim($area->name);
                $nyear = date("Y", strtotime($details->date1));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                //-- Dev cost
                $rsdc = areaGPR::select('devcost')
                    ->where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->where('nyear', $nyear)
                    ->first();

                if ($rsdc != null) {
                    foreach ($rsdc as $row) {
                        return $devcost = round(floatval($row), 2);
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

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "RESTRUCTURE") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$area_name][] = $base_array;
                            continue;
                        }
                    }

                    //--Lots 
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


                        $inst_total_lot += $no_of_lots;
                        $inst_total_contrec += $contract_price;
                        $inst_total_docfee += $document_fee;
                        $inst_total_pcf += $perpetual_care_fee;
                        $inst_total_sales += $new_sales;



                        $final_array['LOT'][$array_key][$area_name][] = $base_array;
                    }
                    $arrnolots[] = [
                        "areaid" => $area_id,
                        "nolots" => $inst_area_lot,
                        "type" => strtolower($array_key),
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "nolots" => $inst_area_lot,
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
    public function getTransactionType($area_id, $head_uid)
    {
        $lot_details = SalesJournalLot::select('transtype', 'appraisal')
            ->where('headuid', $head_uid)
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->first();

        return $lot_details;
    }
    public function getCompleteLots($details, $branch_code, $area_id)
    {

        $sj_lot = SalesJournalLot::where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->pluck('headuid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);
        $results = collect();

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
    public function getLots($details, $branch_code, $area_id, $sale_type, $array_key)
    {

        $sj_lot = SalesJournalLot::select('headuid')
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->when($array_key != 'CASH', function ($query) {
                return $query->where('saletype', '<>', 1);
            }, function ($query) {
                return $query->where('saletype', '=', 1);
            })
            ->get()
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sj_lot, $chunkSize);
        $results = collect();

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
    public function checkLotArea($branch_code, $details, $sale_type, $array_key, $type)
    {

        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $lots = SalesJournalLot::select(
            'areaid as id',
            'areaname as name',
        )
            ->whereIn('headuid', $sj_head)
            ->whereNot('areaid', $area_gpr)
            ->whereNot('areaid', $area_gpr1)
            ->orderBy('areaname')
            ->distinct()
            ->get();

        // $lots = $array_key != 'COMPLETE' ?
        //     SalesJournalLot::whereIn('headuid', $sj_head)
        //         ->where('saletype', $sale_type)
        //         ->whereIn('areaid', $area_gpr)
        //         ->first()
        //     :
        //     SalesJournalLot::whereIn('headuid', $sj_head)
        //         ->whereIn('areaid', $area_gpr)
        //         ->first();

        if (!empty($lots) && $type == 'lots') {
            return $lots;
        } else {
            return [];
        }

    }

    public function checkDataPerType($details, $branch_code, $sale_type, $type, $array_key)
    {
        $area_gpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        $area_gpr1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->where('expansion', 1)
            ->pluck('areaid')
            ->toArray();

        if (!empty($area_gpr)) {
            $sj_head = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                ->pluck('uid')
                ->toArray();


            $chunkSize = 2000;
            $chunks = array_chunk($sj_head, $chunkSize);
            $results = collect();

            if (!empty($sj_head)) {
                if ($array_key != "COMPLETE") {
                    ///List & Installment
                    foreach ($chunks as $chunk) {
                        $sjLot = SalesJournalLot::whereIn('headuid', $chunk)
                            ->where('saletype', $sale_type)
                            ->whereNotIn('areaid', $area_gpr)
                            ->whereNotIn('areaid', $area_gpr1)
                            ->first();
                        $results = $results->merge($sjLot);
                    }
                    ///Complete
                } else {
                    foreach ($chunks as $chunk) {
                        $sjLot = SalesJournalLot::whereIn('headuid', $chunk)
                            ->whereNotIn('areaid', $area_gpr)
                            ->whereNotIn('areaid', $area_gpr1)
                            ->first();
                        $results = $results->merge($sjLot);
                    }
                }

                if (empty($sjLot)) {
                    return response()->json(['message' => "NOTICE: No data found!"], 400);
                }
                return $results;
            }
        }
    }
    public function getRecordCount($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->first();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }
    public function getLotType($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }

}

