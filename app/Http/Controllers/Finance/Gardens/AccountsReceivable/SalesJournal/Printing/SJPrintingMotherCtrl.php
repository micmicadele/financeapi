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
use App\Models\Finance\Source;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;


class SJPrintingMotherCtrl extends Controller
{
    // --SJ PRINT 3
    public function SJPrint($date_from, $date_to, $brcode, $userid, $format)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();


        $branch_code = $brcode;
        $UserID = $userid;
        //declare arrays
        $final_array = [];
        $arrsj = [];
        $arr_jv = [];
        $arrnolots = [];
        $arrentry = [];
        $arrtrivplan = [];
        $account_array = [];
        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array)
            [
                'title' => 'Sales Journal - ORIGINAL LOTS',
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

        //-- Lots
        //-- Installment
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry);

        //Trivantage
        //-- Installment
        $this->fetchTrivantageByType($details, $branch_code, 2, $final_array, $arrtrivplan, $arrentry);


        //-- Lots
        //-- CASH
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry);

        //-- Triv
        //-- CASH
        $this->fetchTrivantageByType($details, $branch_code, 1, $final_array, $arrtrivplan, $arrentry);


        //complete list lots
        $this->fetchLotsByType($details, $branch_code, 2, $final_array, $arrnolots, $arrentry, 'complete');
        $this->fetchLotsByType($details, $branch_code, 1, $final_array, $arrnolots, $arrentry, 'complete', );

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
        $this->fetchCompleteTrivantage($details, $branch_code, 2, $final_array, 'complete', $arrtrivplan, $arrentry);
        $this->fetchCompleteTrivantage($details, $branch_code, 1, $final_array, 'complete', $arrtrivplan, $arrentry);

        // return $arrnolots;
        $this->SJEntry($details, $branch_code, $arrsj, $arrentry, $account_array);

        $this->JVEntry($branch_code, $arr_jv, $arrnolots, $arrentry, $arrtrivplan, $details, $account_array);

        // return $final_array;

        if (count($final_array) == 0) {
            return response()->json(['message' => 'NOTICE: No data found!'], 400);
        }
        if ($format === 'excel') {
            return $final_array;
        }
        // Print
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.SalesJournal.sales-journal3',
            ['header' => $header, 'body' => $final_array, 'account' => $account_array]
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
            ->pluck('areaid')
            ->toArray();

        $areaid1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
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
    public function SJEntry($details, $branch_code, &$arrsj, &$arrentry, &$account_array)
    {
        //-- SJ Entries
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;
        $halfcount = 0;

        //-- Juan's life
        $rs = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->whereIn('uid', function ($query) use ($branch_code) {
                $query->select('headuid')
                    ->from('fin_tbl_sjlot')
                    ->whereNotIn('areaid', function ($innerQuery) use ($branch_code) {
                        $innerQuery->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $branch_code)
                            ->where('bookcode', '<>', $branch_code);
                    })
                    ->whereNotIn('areaid', function ($innerQuery) use ($branch_code) {
                        $innerQuery->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $branch_code)
                            ->where('bookcode', $branch_code)
                            ->where('expansion', 1);
                    });
            })
            ->get(['juanslife', 'term']);

        foreach ($rs as $jls) {
            $jl = is_null($jls->juanslife) ? 0 : round(floatval($jls->juanslife), 2);
            $term = is_null($jls->term) ? 0 : intval($jls->term);

            if ($jl > 0) {
                $juancount += 1;
                if ($term < 12) { // Update for terms less than 12
                    $halfcount += .5;
                    $juanslife += ($jl * $term);
                } else {
                    $juanslife += ($jl * 12);
                }
            }
        }
        $rs = null;
        $juancount = is_null($juancount) ? 0 : intval($juancount);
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
        // $final_array['ACCOUNT']['']['']['SALES JOURNAL ENTRY'][] = $arrentry;
        foreach ($arrentry as $row) {
            $trivtypes = trim($row['triv']);
            if (trim($row['payfor'] == 'lot')) {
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
                        }
                    }
                    if ($trivtypes == "TRIVANTAGE PLAN") {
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
                        if ($trivtypes == "TRIVANTAGE PLUS") {
                            if (trim($myrow["acctcode"]) == "100 200-03") {
                                $myrow["debit"] = round(floatval($myrow["debit"]), 2) + round(floatval($row["contrec"]), 2) + round(floatval($row["docfee"]), 2);
                            }
                            if (trim($myrow["acctcode"]) == "400 100-03") {
                                $myrow["credit"] = round(floatval($myrow["credit"]), 2) + round(floatval($row["sales"]), 2);
                                break;
                            }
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

        // if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
        //     $rschecklang = null;
        //     // $rschecklang = SalesJournalEntry::where('brcode', $branch_code)
        //     //     ->where('bookcode', $branch_code)
        //     //     ->where('expansion', 0)
        //     //     ->where('date1', $details->date1)
        //     //     ->where('date2', $details->date2)
        //     //     ->where('posted', 1)
        //     //     ->first();
        //     // if (!empty($rschecklang)) {
        //     //     //-- Delete
        //     //     SalesJournalEntry::where('brcode', $branch_code)
        //     //         ->where('bookcode', $branch_code)
        //     //         ->where('expansion', 0)
        //     //         ->where('date1', $details->date1)
        //     //         ->where('date2', $details->date2)
        //     //         ->delete();
        //     // }

        // }

        $totaldebit = 0;
        $totalcredit = 0;

        foreach ($arrsj as $row) {
            $acctcode = $row['acctcode'];
            $acctname = str_replace("Ñ", "N", utf8_encode($row['acctname']));
            $debit = round(floatval($row['debit']), 2);
            $credit = round(floatval($row['credit']), 2);
            $totaldebit += $debit;
            $totalcredit += $credit;

            $cdebit = $debit == 0 ? '' : $debit;
            $ccredit = $credit == 0 ? '' : $credit;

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
                    // Uncomment to insert data if needed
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

                $base_array = (object) [
                    'account_code' => $acctcode,
                    'account_name' => $acctname,
                    'cdebit' => $cdebit,
                    'ccredit' => $ccredit,
                ];
                $account_array['SALES JOURNAL ENTRY'][] = $base_array;
                // $final_array['ACCOUNT']['ENTRY']['']['SALES JOURNAL ENTRY'][] = $base_array;
            }

        }

        //-- End SJ Entries
    }
    public function JVEntry($branch_code, &$arr_jv, &$arrnolots, &$arrjvent, &$arrtrivplan, $details, &$account_array)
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
        $unrealized_gp = $totalsales1 - $totaldevcost;
        $arr_jv[] = ["acctcode" => "200 400-01", "acctname" => "UNREALIZED GROSS PROFIT LOT", "debit" => 0, "credit" => $unrealized_gp];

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
                ->orderByDesc('nyear')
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

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {

            $rschecklang = null;

            // 11/07/24 SalesJournalJv table error
            // $rschecklang = SalesJournalJv::where('brcode', $branch_code)
            //     ->where('bookcode', $branch_code)
            //     ->where('expansion', 0)
            //     ->where('date1', $details->date1)
            //     ->where('date2', $details->date2)
            //     ->where('posted', 1)
            //     ->first();

            // if ($rschecklang->RecordCount()>0) $pedeinsert = "no";
            if (!empty($rschecklang)) {
                SalesJournalJv::where('brcode', $branch_code)
                    ->where('bookcode', $branch_code)
                    ->where('expansion', 0)
                    ->where('date1', $details->date1)
                    ->where('date2', $details->date2)
                    ->delete();
            }
        }
        $totaldebit = 0;
        $totalcredit = 0;
        foreach ($arr_jv as $row) {
            $acctcode = $row['acctcode'];
            $acctname = str_replace("Ñ", "N", utf8_encode($row['acctname']));
            $debit = round(floatval($row['debit']), 2);
            $credit = round(floatval($row['credit']), 2);
            $totaldebit += $debit;
            $totalcredit += $credit;

            $cdebit = $debit == 0 ? '' : $debit;
            $ccredit = $credit == 0 ? '' : $credit;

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
                    $dis_jvno = date("Y-m", strtotime($details->date1)) . "-02";

                    // insert function
                    // SalesJournalJv::insert([
                    //     'jvnumber' => $dis_jvno,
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
                $base_array = (object) [
                    'account_code' => $acctcode,
                    'account_name' => $acctname,
                    'cdebit' => $cdebit,
                    'ccredit' => $ccredit,
                ];
                $account_array['CLOSING ENTRY'][] = $base_array;
                // $final_array['ACCOUNT']['ENTRY']['']['CLOSING ENTRY'][] = $base_array;
            }
        }
    }
    public function fetchLotsByType($details, $branch_code, $sale_type, &$final_array, &$arrnolots, &$arrentry, $list = '')
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';


        return $lots_installment = $this->checkDataPerType($details, $branch_code, $sale_type, 'lots');

        if (!empty($lots_installment)) {

            $nyear = date("Y", strtotime($details->date1));


            //-- Per area

            $lot_areas = $this->getLotType($branch_code, $details->date1, $details->date2, );

            foreach ($lot_areas as $area) {
                $area_id = strlen($area->id) > 2
                    ? str_pad($area->id, strlen($area->id) + 1, '0', STR_PAD_LEFT)
                    : str_pad($area->id, strlen($area->id) + 2, '0', STR_PAD_LEFT);

                $area_name = trim($area->name);
                $branch = LBBranch::select('BrLoc')
                    ->where('BrCode', '=', $branch_code)
                    ->first();
                $br_name = trim($branch->BrLoc);
                $inst_area_lot = 0;
                $inst_total_contrec = 0;
                $inst_total_docfee = 0;
                $inst_total_pcf = 0;
                $inst_total_sales = 0;
                $devcost = 3000;


                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $branch_code)
                    ->where('areaid', $area_id)
                    ->where('nyear', $details->year)
                    ->select('devcost')
                    ->get();

                // Check if a record was found
                if (!$rsdc->isEmpty() || $devcost != 0) {
                    foreach ($rsdc as $row) {
                        $devcost = round(floatval($row->devcost), 2);

                    }
                    if ($list != 'complete') {
                        $area_name = $area_name . '  ' . '  [Dev . cost: ' . number_format($devcost, 2) . ']';
                    }
                }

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

                $results = collect();

                foreach (array_chunk(array_unique($headuid), 2000) as $chunk) {
                    $results = $results->merge(
                        SalesJournalHead::where('brcode', $branch_code)
                            ->whereBetween('contdate', [$details->date1, $details->date2])
                            ->where('epi', 0)
                            ->whereIn('uid', $chunk)
                            ->orderBy('contno')
                            ->get()
                    );
                }

                $rslot = $results->sortBy('contno')->values();

                // Check if any records were found
                if ($rslot->isNotEmpty()) {
                    foreach ($rslot as $data) {
                        $headuid = $data->uid;
                        $contract_date = substr($data->contdate, 0, 10);
                        $contract_number = $data->contno;
                        $buyer = trim($data->buyer);
                        $previous_contract_number = $data->prevcn;
                        $previous_lots = $data->prevlots == 0 ? 0 : (float) $data->prevlots;
                        $previous_contract_price = $data->prevcp == 0
                            ? 0
                            : (float) $data->prevcp;
                        $remarks = '';
                        $appraisal = 0;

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

                        if ($buyer == "CANCELLED") {
                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                            continue;
                        }

                        //-- Transtype
                        $apprinc = 0;
                        $fromupg = "no";

                        $lot_transaction_type = SalesJournalLot::where('headuid', $headuid)
                            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
                            ->select('transtype', 'appraisal')
                            ->first();

                        // Check if any records were found
                        if (!empty($lot_transaction_type)) {
                            $transaction_type = strtoupper(trim($lot_transaction_type->transtype));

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

                            if ($transaction_type === "TRANSFER" || $transaction_type === "DOWNGRADE" || $transaction_type === "REINSTATE" || $transaction_type === "RESTRUCTURE") {
                                //change remarks
                                $base_array->remarks = $transaction_type;

                                $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                                continue;
                            }
                        }

                        //-- Lots
                        $lot_details = $this->getLotDetails($area_id, $headuid, $sale_type);
                        // $final_array['LOT'][] = [$lot_details, $sale_type];
                        // Check if any records were found
                        if (!empty($lot_details)) {
                            $no_of_lots = intval($lot_details->no_of_lots);
                            $contract_price = round(floatval($lot_details->total_amount));
                            $document_fee = round(floatval($lot_details->document_fee));
                            $perpetual_care_fee = round(floatval($lot_details->perpetual_care_fee));

                            if ($base_array->remarks != '') {

                                // return [$contract_price, $previous_contract_price, $document_fee];
                                $no_of_lots -= $previous_lots;
                                // $contract_price -= $previous_contract_price + $appraisal;
                                $contract_price -= $previous_contract_price;
                                $perpetual_care_fee = round($contract_price * 0.1, 2);
                            }

                            $new_sales = ($contract_price - $perpetual_care_fee) + $document_fee;

                            $inst_area_lot += $no_of_lots;
                            $inst_total_contrec += $contract_price;
                            $inst_total_docfee += $document_fee;
                            $inst_total_pcf += $perpetual_care_fee;
                            $inst_total_sales += $new_sales;


                            $base_array->no_of_lots = $no_of_lots;
                            $base_array->lot_price = $contract_price;
                            $base_array->doc_fee = $document_fee;
                            $base_array->pcf = $perpetual_care_fee;
                            $base_array->sales = $new_sales;

                            $final_array['LOT'][$array_key][$br_name][$area_name][] = $base_array;
                        }
                    }
                    if ($list != 'complete') {
                        $arrnolots[] = [
                            "areaid" => $area_id,
                            "nolots" => $inst_area_lot,
                            "type" => strtolower($array_key),
                            "devcost" => $devcost
                        ];
                    }
                    if (isset($final_array['LOT'][$array_key][$br_name][$area_name])) {
                        usort($final_array['LOT'][$array_key][$br_name][$area_name], function ($a, $b) {
                            return strcmp($a->contract_number, $b->contract_number);
                        });
                    }
                }
                if ($list != 'complete') {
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
            ->where(DB::raw('CAST(areaid AS INT)'), '=', $area_id)
            ->where('saletype', $sale_type)
            ->first();

        return $lot_data;
    }
    public function fetchCompleteTrivantage($details, $branch_code, $sale_type, &$final_array, $list = '', &$arrtrivplan, &$arrentry)
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->fetchTrivantageData($details, $branch_code, $sale_type, $final_array, $list = '', $array_key);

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
            $branch = LBBranch::select('BrLoc')
                ->where('BrCode', '=', $branch_code)
                ->first();

            $br_name = trim($branch->BrLoc);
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

                $rs11 = SalesJournalTrivantage::where('headuid', $head_uid)
                    ->where('saletype', $sale_type)
                    ->get();

                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);
                if (!$rs11->isEmpty()) {
                    foreach ($rs11 as $row11) {
                        $arrtrivplan[] = ["trivtype" => $row11->trivtype, "planprice" => $row11->planprice, "vat" => $row11->vat, "sales" => $row11->sales, "saletype" => $row11->saletype];
                    }
                }

                if (!empty($plan_price)) {
                    $plan_price = round(floatval($triv_plan_details->plan_price), 2);
                    $sales = round(floatval($triv_plan_details->sales), 2);

                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;
                    $final_array['TRIVANTAGE'][$array_key][$br_name]['DETAILS'][] = $base_array;
                }
            }
        }
    }
    public function fetchTrivantageByType($details, $branch_code, $sale_type, &$final_array, &$arrtrivplan, &$arrentry, $list = '', )
    {
        $array_key = $list == '' ? ($sale_type == 2 ? 'INSTALLMENT' : "CASH") : 'COMPLETE';

        $triv_installment = $this->fetchTrivantageData($details, $branch_code, $sale_type, $final_array, $list = '', $array_key);
        $inst_total_contrec = 0;
        $inst_total_sales = 0;
        $trivtype = '';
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
            $branch = LBBranch::select('BrLoc')
                ->where('BrCode', '=', $branch_code)
                ->first();

            $br_name = trim($branch->BrLoc);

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

                $rs11 = SalesJournalTrivantage::where('headuid', $head_uid)
                    ->where('saletype', $sale_type)
                    ->get();

                $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round(floatval($triv_plan_details->plan_price), 2);
                if (!$rs11->isEmpty()) {
                    foreach ($rs11 as $row11) {
                        $trivtype = $row11->trivtype;
                        $arrtrivplan[] = ["trivtype" => $row11->trivtype, "planprice" => $row11->planprice, "vat" => $row11->vat, "sales" => $row11->sales, "saletype" => $row11->saletype];
                    }
                }
                if (!empty($plan_price)) {
                    $plan_price = is_null($triv_plan_details->plan_price) ? 0 : round((float) $triv_plan_details->plan_price, 2);
                    $sales = is_null($triv_plan_details->sales) ? 0 : round((float) $triv_plan_details->sales, 2);
                    $base_array->doc_fee = $plan_price;
                    $base_array->sales = $sales;
                    $final_array['TRIVANTAGE'][$array_key][$br_name]['DETAILS'][] = $base_array;
                    $inst_total_contrec += $plan_price;
                    $inst_total_sales += $sales;
                }

            }
            if ($inst_total_contrec > 0 || $inst_total_sales > 0) {
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => strtolower($array_key),
                    "payfor" => "plan",
                    "triv" => $trivtype
                ];
            }
        }
    }
    public function fetchTrivantageData($details, $branch_code, $sale_type, &$final_array, $list = '', $array_key)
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

        $area_gp1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $lots = SalesJournalLot::whereIn('headuid', $sj_head)
            ->whereNotIn('areaid', $area_gp)
            ->whereNotIn('areaid', $area_gp1)
            ->pluck('headuid')
            ->toArray();

        if ($array_key == 'COMPLETE') {
            $sj_triv = SalesJournalTrivantage::whereIn('headuid', $lots)
                ->get();
        } else {
            $sj_triv = SalesJournalTrivantage::whereIn('headuid', $lots)
                ->where('saletype', $sale_type)
                ->get();
        }

        if (empty($sj_triv)) {
            return response()->json(['message' => 'No Data!']);
        }
        return $sj_triv;
    }
    public function getLotType($branch_code, $date1, $date2)
    {
        $area_gpr_1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->pluck('areaid');

        $area_gpr_2 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->pluck('areaid');

        return SalesJournalLot::select(
            'areaid as id',
            'areaname as name'
        )
            ->whereIn('headuid', function ($query) use ($branch_code, $date1, $date2) {
                $query->select('uid')
                    ->from('fin_tbl_sjhead')
                    ->where('brcode', $branch_code)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0);
            })
            ->whereNotIn('areaid', $area_gpr_1)
            ->whereNotIn('areaid', $area_gpr_2)
            ->distinct()
            ->orderBy('areaname')
            ->get();
    }
    public function checkDataPerType($details, $branch_code, $sale_type, $type)
    {
        $sj_head = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', $branch_code)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $area_gpr_2 = areaGPR::where('brcode', $branch_code)
            ->where('bookcode', '<>', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', $sale_type)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->first();

            if (empty($lot)) {
                return [];
            }
            return $lot;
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
