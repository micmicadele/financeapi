<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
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

class SJPrintingChildCtrl extends Controller
{

    public function SJPrint($date_from, $date_to, $brcode, $userid)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();


        $branch_code = $brcode;
        $UserID = $userid;
        //declare arrays
        $final_array = array();
        $arrjvent = array();
        $arrentry = array();
        $arrsj = array();
        $arrtrivplan = array();
        $trivtypes = array();
        $arrnolots = array();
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

        // $no_data = $this->checkSJLot($details, $branch_code);

        // if ($no_data) {
        //     return $no_data;
        // }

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
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrentry, $arrjvent, $arrtrivplan);

        //-- COMPLETE
        //-- Lot
        $this->fetchCompleteLots($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete', );
        $this->fetchCompleteLots($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete', );

        //-- COMPLETE
        //-- Trivantages
        $this->fetchCompleteTrivantage($details, $branch_code, 2, $final_array, 'complete');
        $this->fetchCompleteTrivantage($details, $branch_code, 1, $final_array, 'complete');
        // return $arrnolots;

        $this->SJEntry($details, $branch_code, 2, $arrsj, $arrjvent, $trivtypes, $sjentry, $final_array);
        // return $arrjvent;
        $this->JVEntry($details, $branch_code, 2, $arrsj, $arrnolots, $arrjvent, $arrtrivplan, $arrentry, $final_array);

        // return $final_array;
        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }

        // Print
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.SalesJournal.sales-journal3',
            ['header' => $header, 'body' => $final_array]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('SALES-JOURNAL_4_' . $branch_code . '_' . strtoupper($header['period_covered']) . ".pdf");
    }
    public function checkSJLot($details, $branch_code)
    {
        $sjhead = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $areaid = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();




        $areaid1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();




        $lot = SalesJournalLot::whereIn('headuid', $sjhead)
            ->whereNotIn('areaid', $areaid)
            ->whereNotIn('areaid', $areaid1)
            ->first();


        if (empty($lot)) {

            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }

    }
    public function SJEntry($details, $branch_code, $sale_type, $arrsj, $arrjvent, &$trivtypes, &$sjentry, &$final_array)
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
            ["acctcode" => "400 400-30", "acctname" => "MISCELLANEOUS INCOME - JUAN`S LIFE", "debit" => 0, "credit" => $juanincome]
        ];
        foreach ($arrjvent as $row) {
            $trivtypes = trim($row['triv']);
            if ($row['payfor'] == 'lot') {
                foreach ($arrsj as &$myrow) {
                    if ($myrow['acctcode'] == '100 200-01') {
                        $myrow['debit'] = round(floatval($myrow['debit']), 2) + round(floatval($row['contrec']), 2) + round(floatval($row['docfee']), 2);
                    }
                    if (trim($myrow["acctcode"]) == "200 1400") {
                        $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["pcf"]), 2);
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
        //Remove
        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            // $rschecklang = SalesJournalEntry::where('brcode', $branch_code)
            //     ->where('bookcode', $branch_code)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->where('expansion', 0)
            //     ->where('posted', 1)
            //     ->first();

            // if (!empty($rschecklang)) {
            //     SalesJournalEntry::where('brcode', $branch_code)
            //         ->where('bookcode', $branch_code)
            //         ->where('date1', $details->date1)
            //         ->where('date2', $details->date2)
            //         ->where('expansion', 0)
            //         ->delete();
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

            if ($debit == 0) {
                $cdebit = 0;
            } else {
                $cdebit = $debit;
            }

            if ($credit == 0) {
                $ccredit = 0;
            } else {
                $ccredit = $credit;
            }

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
                $sjentry->account_code = $acctcode;
                $sjentry->account_name = $acctname;
                $sjentry->cdebit = $cdebit;
                $sjentry->ccredit = $ccredit;

                $final_array['ACCOUNT']['ENTRY']['']['SALES JOURNAL ENTRY'][] = $sjentry;

            }
        }
    }
    public function JuanslifeCount($branch_code, $details)
    {
        $areagpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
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

        $juanscount = SalesJournalHead::where('brcode', $branch_code)
            ->where('juanslife', '>', 0)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sjlot)
            ->count();
        return $juanscount;
    }
    public function JuansLife($branch_code, $details)
    {
        $areagpr = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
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

        $juanslife = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', $sjlot)
            ->sum(DB::raw('juanslife * 12'));

        return $juanslife;
    }


    public function JVEntry($details, $branch_code, $sale_type, &$arr_jv, &$arrnolots, &$arrjvent, &$arrtrivplan, &$arrentry, &$final_array)
    {

        //-- JV Entries
        $arr_jv = [
            ["acctcode" => "400 100-01", "acctname" => "INSTALLMENT SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-02", "acctname" => "INSTALLMENT SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-03", "acctname" => "INSTALLMENT SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-05", "acctname" => "CASH SALES - LOT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-06", "acctname" => "CASH SALES - CRYPT", "debit" => 0, "credit" => 0],
            ["acctcode" => "400 100-07", "acctname" => "CASH SALES - PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-02", "acctname" => "UNREALIZED GROSS PROFIT PLAN", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-03", "acctname" => "UNREALIZED GROSS PROFIT PLUS", "debit" => 0, "credit" => 0],
            ["acctcode" => "200 400-04", "acctname" => "UNREALIZED GROSS PROFIT CRYPT", "debit" => 0, "credit" => 0],
        ];

        $totaldevcost1 = 0;
        $totaldevcost2 = 0;

        foreach ($arrnolots as $row) {
            if ($row["ltype"] == "lot") {
                $totaldevcost1 += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
            }

            if ($row["ltype"] == "crypt") {
                $totaldevcost2 += round(floatval($row["nolots"]), 0) * round(floatval($row["devcost"]), 2);
            }
        }

        $arrnolots[] = $totaldevcost2;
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

                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-05") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales1 += round(floatval($row["sales"]), 2);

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

                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-06") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales3 += round(floatval($row["sales"]), 2);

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

                        }
                    }
                }
                if (trim($row["type"]) == "cash") {
                    foreach ($arr_jv as &$myrow) {
                        if (trim($myrow["acctcode"]) == "400 100-07") {
                            $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["sales"]), 2);
                            $totalsales2 += round(floatval($row["sales"]), 2);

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
    public function fetchCompleteTrivantage($details, $branch_code, $sale_type, &$final_array, $list)
    {

        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';
        $triv_installment = [];

        ///Complete
        $triv_installment = $this->fetchTrivantageInstallmentComplete($details, $branch_code, 'triv');

        if (!empty($triv_installment)) {

            $inst_total_contrec = 0;
            $inst_total_sales = 0;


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

                if ($plan_price > 0) {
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
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, $arrtrivplan, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'triv', $list);

        if (!empty($triv_installment)) {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;
            $trivtypes = '';

            // $areaid = $this->areaGPR($details, $branch_code);
            // $headuid = [];

            // if (!empty($areaid)) {
            //     $headuid = SalesJournalLot::whereIn('areaid', $areaid)
            //         ->pluck('headuid')
            //         ->toArray();
            // }

            $triv_data = SalesJournalHead::select(
                'uid as id',
                'buyer',
                'contdate as contract_date',
                'contno as contract_number',

            )
                ->where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->where('epi', 0)
                // ->whereIn('uid', $headuid)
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
                        // $trivtypes = trim(strtoupper($row['trivtype']));
                    }
                    $arrtrivplan[] = [
                        "trivtype" => $row["trivtype"] ?? '',
                        "planprice" => $row["planprice"] ?? 0,
                        "vat" => $row["vat"] ?? 0,
                        "sales" => $row["sales"] ?? 0,
                        "saletype" => $row["saletype"] ?? ''
                    ];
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
            $saletype = $sale_type == 2 ? 'installment' : 'cash';
            $arrentry[] = ["contrec" => $inst_total_contrec, "docfee" => 0, "pcf" => 0, "sales" => $inst_total_sales, "type" => $saletype, "payfor" => "plan", "triv" => "$trivtypes"];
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

    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrjvent, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots', $list);
        $rsltype = Lots::select('AreaId', 'LotType')
            ->where('LotType', 'crypt')
            ->get();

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


                foreach ($rsltype as $reco) {
                    $chk_areaid = trim($reco["AreaId"]);

                    if ($chk_areaid == $area_id) {
                        $payfor1 = "crypt";
                    }

                }

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->where('nyear', $details->year)
                    ->select('devcost')
                    ->get();

                if (!$rsdc->isEmpty() || $devcost != 0) {
                    foreach ($rsdc as $row) {
                        $devcost = round(floatval($row->devcost), 2);
                    }
                    ///DevCost for installment and cash only
                    if ($list != 'complete') {
                        $area_name = $area_name . '  ' . '  [Dev . cost: ' . number_format($devcost, 2) . ' ]';
                    }

                }


                $branch = LBBranch::select('BrLoc')
                    ->where('BrCode', '=', $branch_code)
                    ->first();
                $br_name = trim($branch->BrLoc);

                if ($sale_type == 2) {
                    $headuid = SalesJournalLot::where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
                        ->where('saletype', '<>', 1)
                        ->distinct()
                        ->pluck('headuid')
                        ->toArray();
                } elseif ($sale_type == 1) {
                    $headuid = SalesJournalLot::where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
                        ->where('saletype', '=', 1)
                        ->distinct()
                        ->pluck('headuid')
                        ->toArray();
                } else {
                    $headuid = SalesJournalLot::where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
                        ->distinct()
                        ->pluck('headuid')
                        ->toArray();
                }


                $rslot = SalesJournalHead::where('brcode', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->where('epi', 0)
                    ->whereIn('uid', $headuid)
                    ->orderBy('contno')
                    ->get();
                foreach ($rslot as $data) {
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
                        $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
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

                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                        }

                        if ($transaction_type == "TRANSFER" || $transaction_type == "DOWNGRADE" || $transaction_type == "REINSTATE" || $transaction_type == "RESTRUCTURE") {
                            //change remarks
                            $base_array->remarks = $transaction_type;

                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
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

                        $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                        $saletype = $sale_type == 2 ? 'installment' : 'cash';
                        $arrjvent[] = [
                            "contrec" => $contract_price,
                            // "nolots" => $inst_area_lot,
                            "docfee" => $document_fee,
                            "pcf" => $perpetual_care_fee,
                            "sales" => $new_sales,
                            "type" => $saletype,
                            "payfor" => $payfor1,
                            "triv" => "",
                        ];
                    }
                }
                $saletype = $sale_type == 2 ? 'installment' : 'cash';
                if ($list != 'complete') {
                    $arrnolots[] = [
                        "areaid" => $area_id,
                        "nolots" => $inst_total_lot,
                        "type" => strtolower($array_key),
                        "devcost" => $devcost,
                        "ltype" => $payfor1,
                    ];
                }
            }
            if ($list != 'complete') {
                $arrentry[] = array("contrec" => $inst_total_contrec, "docfee" => $inst_total_docfee, "pcf" => $inst_total_pcf, "sales" => $inst_total_sales, "type" => $saletype, "payfor" => "lot", "triv" => "");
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
            ->whereNotIn('areaid', $area_gpr)
            ->whereNotIn('areaid', $area_gpr1)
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
        //         ->first();return $lots;
        if (!empty($lots) && $type == 'lots') {
            return $lots;
        } else {
            return [];
        }
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type, $list)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();

        $area_gp = AreaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $area_gp1 = AreaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $lots[] = [];
        if ($list == 'complete') {
            $lots = SalesJournalLot::whereIn('headuid', $sj_head)
                ->whereNotIn('areaid', $area_gp)
                ->whereNotIn('areaid', $area_gp1)
                ->first();
        } else {
            $lots = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', $sale_type)
                ->whereNotIn('areaid', $area_gp)
                ->whereNotIn('areaid', $area_gp1)
                ->first();
        }

        // $triv = SalesJournalTrivantage::whereIn('headuid', $lots)
        //     ->whereIn('headuid', $lots)
        //     ->where('saletype', $sale_type)
        //     ->first();

        if ($type == 'lots') {
            return $lots;
        } elseif ($type == 'triv') {
            return '$triv';
        } else {
            return [];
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
