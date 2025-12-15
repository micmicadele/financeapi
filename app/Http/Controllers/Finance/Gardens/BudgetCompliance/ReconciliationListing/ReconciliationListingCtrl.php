<?php

namespace App\Http\Controllers\Finance\Gardens\BudgetCompliance\ReconciliationListing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\Gardens\BudgetCompliance\ReconciliationListing\Reconciliation;
use App\Models\Finance\Gardens\HoOrMaster;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReconciliationListingCtrl extends Controller
{
    function extractReconciliationListing(Request $request)
    {
        // $brCode,$year,$month,$amtlimit
        set_time_limit(0);
        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $request->year, 'mnth' => $request->month]);
        $db = "";
        if ($request->br_code == '001') {
            return response()->json(['message' => 'No IARS database for Head Office'], 400);
        }
        if ($request->br_code == '018') {
            $db = "IARS";
        } else {
            $db = "IARS_" . $request->br_code;
        }
        ///Checking for Posted
        $getPosted = Reconciliation::select('Posted')
            ->where('brcode', $request->br_code)
            ->where('tax_month', $date->end_period)
            ->where('posted', 1)
            ->first();

        $getReconcUid = Reconciliation::select('uid')
            ->where('brcode', $request->br_code)
            ->where('tax_month', $date->end_period)
            ->orderby('registered_name')
            ->get();
        $seq = $ctr =  $checklimit = 0;

        try {
            DB::connection('tfinance')->beginTransaction();
            foreach ($getReconcUid as  $recData) {
                $seq++;
                $uid = $recData->uid;
                Reconciliation::where('brcode', $request->br_code)
                    ->where('tax_month', $date->end_period)
                    ->where('uid', $uid)
                    ->update([
                        'seq_no' => $seq,
                    ]);
            }

            $getBranchData = LBBranch::select('BusName', 'Add1', 'wtTin')
                ->where('BrCode', $request->br_code)
                ->first();

            $Branch = !$getBranchData ? "" : $getBranchData->BusName;
            $TIN = !$getBranchData ? "" : $getBranchData->wtTin;
            $Address = !$getBranchData ? "" : $getBranchData->Add1;

            $getAllReconciliation = Reconciliation::selectRaw('orsource,ordate,ornumber,refdoc,seq_no,tin,registered_name,last_name,first_name,middle_name,address1,address2,gross_sales,exempt_sales,zero_rated_sales,taxable_sales,outputamt,gtaxablesales,posted,uid')
                ->where('brcode', $request->br_code)
                ->where('tax_month', $date->end_period)
                ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                ->orderby('registered_name')
                // ->limit(100)
                ->get();
            $arrayRecon = [];
            if (count($getAllReconciliation) > 0) {
                foreach ($getAllReconciliation as $allData) {
                    $array = [
                        "orsource" => $allData->orsource,
                        "ordate" => $allData->ordate,
                        "ornumber" => $allData->ornumber,
                        "refdoc" => $allData->refdoc,
                        "tax_month" => $date->end_period,
                        "seq_no" => $allData->seq_no,
                        "tin" => $allData->tin,
                        "registered_name" => $allData->registered_name,
                        "last_name" => $allData->last_name,
                        "first_name" => $allData->first_name,
                        "middle_name" => $allData->middle_name,
                        "address1" => $allData->address1,
                        "address2" => $allData->address2,
                        "gross_sales" => $allData->gross_sales,
                        "exempt_sales" => $allData->exempt_sales,
                        "zero_rated_sales" => $allData->zero_rated_sales,
                        "taxable_sales" => $allData->taxable_sales,
                        "outputamt" => $allData->outputamt,
                        "gtaxablesales" => $allData->gtaxablesales,
                        "rem" => $allData->posted == 1 ? "posted" : "list",
                        "uid" => $allData->uid,
                        "isNew" => false,
                        "isDeleted" => 0,
                    ];

                    array_push($arrayRecon, $array);
                }
                $ctr = $seq;
            } else {
                $getOrMasts = DB::table("$db.dbo.tOrMast")
                    ->selectRaw('UniqueId as uid,OrSource,OrDate,OrNumber,RecAddress,RefDocName,RecFromName')
                    ->where('brcode', $request->br_code)
                    ->where('OrNumber', '<>', '')
                    ->where('Cancelled', 0)
                    ->whereBetween(DB::raw('CAST(OrDate as Date)'), [$date->start_period, $date->end_period])
                    ->orderby('RecFromName')
                    ->orderby('OrNumber')
                    // ->limit(100)
                    ->get();

                if (count($getOrMasts) <= 0) {
                    return response()->json(['message' => 'No Data Found', 'tableData' => [], 'success' => false,]);
                }
                $getOrMasts = $getOrMasts->map(function ($row) {
                    foreach ($row as $key => $value) {
                        if (is_string($value)) {
                            $row->$key = trim($value);
                        }
                    }
                    return $row;
                });
                if (count($getOrMasts) > 0) {
                    foreach ($getOrMasts as $orData) {
                        $getSumCredit = DB::table("$db.dbo.tOrDetail")
                            ->selectRaw('SUM(Credit) as gross_sales')
                            ->where('headuid', $orData->UniqueId)
                            ->where('OrNumber', $orData->OrNumber)
                            ->first();

                        $gross_sales = !$getSumCredit ? 0 : $getSumCredit->gross_sales;
                        $ctr++;
                        $getSumDebit = DB::table("$db.dbo.tOrDetail")
                            ->selectRaw('SUM(Debit) as exempt_sales')
                            ->where('headuid', $orData->UniqueId)
                            ->where('OrNumber', $orData->OrNumber)
                            ->whereIN('GLCode', ['503 380', '400 300-02'])
                            ->first();

                        $exempt_sales = !$getSumDebit ? 0 : $getSumDebit->exempt_sales;


                        if ($exempt_sales > 0) {
                            $exempt_sales = $gross_sales;
                            $taxable_sales = 0;
                            $outputamt = 0;
                            $gtaxablesales = 0;
                        } else {
                            $gtaxablesales = $gross_sales * 1.12;
                            $gross_sales = $gtaxablesales;
                            $taxable_sales = floatval($gtaxablesales / 1.12);
                            $gross_sales = $taxable_sales;
                            $outputamt = floatval($gtaxablesales - $taxable_sales);
                        }
                        $tin = "--";
                        $checklimit += $exempt_sales;
                        if ($request->amtlimit == 0) $request->amtlimit = $checklimit;

                        if ($gross_sales > 0 && $request->amtlimit >= $checklimit) {

                            $array = [
                                "orsource" => $orData->OrSource,
                                "ordate" => $orData->OrDate,
                                "ornumber" => $orData->OrNumber,
                                "refdoc" => "OR",
                                "tax_month" => $date->end_period,
                                "seq_no" => $ctr,
                                "tin" => $tin,
                                "registered_name" => $orData->RecFromName,
                                "fullcustomername" => "",
                                "last_name" => "",
                                "first_name" => "",
                                "middle_name" => "",
                                "address1" => "",
                                "address2" => "",
                                "gross_sales" => $gross_sales,
                                "exempt_sales" =>  $exempt_sales,
                                "zero_rated_sales" => 0,
                                "taxable_sales" =>  $taxable_sales,
                                "outputamt" => $outputamt,
                                "gtaxablesales" => $gtaxablesales,
                                "uid" => $orData->uid,
                                "isNew" => false,
                                "isDeleted" => 0,
                            ];
                        }

                        // Reconciliation::create($array);
                        $array["rem"] = "add";
                        array_push($arrayRecon, $array);
                    }
                }
                if (count($arrayRecon) <= 0) {
                    return response()->json(['message' => 'No Data Found', 'success' => false, 'tableData' => []]);
                }
            }
            return response()->json(['tableData' => $arrayRecon, 'message' => 'Extraction Success!']);
            DB::connection('tfinance')->commit();
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function saveReconciliation(Request $request)
    {
        try {
            DB::connection('tfinance')->beginTransaction();

            //  Reconciliation::insert($data);
            //  Reconciliation::upsert(
            //  $data,
            // ['uid'],         // Unique key(s) to check for conflicts
            //  // Columns to update if conflict happens
            // ['gross_sales'],
            // ['exempt_sales'],
            // ['zero_rated_sales'],
            // ['taxable_sales'],
            // ['outputamt'],
            // ['gtaxablesales'],
            // );
            $data = $request->all();
            $chunks = (array_chunk($data, 1000));

            foreach ($chunks[0] as $chunk) {
                Reconciliation::updateOrCreate(
                    ["brcode" => $chunk['orsource'], "ornumber" => $chunk['ornumber']],
                    [
                        ...$chunk,
                        "brcode" => $chunk['orsource']
                    ]
                );
            }
            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Reconciliation saved successfully',]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function getBranchOr($brCode, $year, $month)
    {
        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $year, 'mnth' => $month]);
        $db = "";
        if ($brCode == '001') {
            return response()->json(['message' => 'No IARS database for Head Office'], 400);
        }
        if ($brCode == '018') {
            $db = "IARS";
        } else {
            $db = "IARS_" . $brCode;
        }

        $getOrMasts = DB::table("$db.dbo.tOrMast")
            ->selectRaw('OrNumber')
            ->where('brcode', $brCode)
            ->where('OrNumber', '<>', '')
            ->where('Cancelled', 0)
            ->whereBetween(DB::raw('CAST(OrDate as Date)'), [$date->start_period, $date->end_period])
            ->orderby('OrNumber')
            ->get();
        $getOrMasts = $getOrMasts->map(function ($row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $row->$key = trim($value);
                }
            }
            return $row;
        });
        return response()->json($getOrMasts);
    }

    public function extractOr(Request $request)
    {

        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $request->year, 'mnth' => $request->month]);
        $db = "";
        if ($request->br_Code == '001') {
            return response()->json(['message' => 'No IARS database for Head Office'], 400);
        }
        if ($request->br_Code == '018') {
            $db = "IARS";
        } else {
            $db = "IARS_" . $request->br_Code;
        }

        $OrData = $this->getOrMastQuery($request, $db);

        if ($OrData->exempt_sales > 0) {
            $OrData->exempt_sales = $OrData->gross_sales;
            $OrData->taxable_sales = 0;
            $OrData->outputamt = 0;
            $OrData->gtaxablesales = 0;
        } else {
            $OrData->gtaxablesales = $OrData->gross_sales * 1.12;
            $OrData->gross_sales = $OrData->gtaxablesales;
            $OrData->taxable_sales = floatval($OrData->gtaxablesales / 1.12);
            $OrData->gross_sales = $OrData->taxable_sales;
            $OrData->outputamt = floatval($OrData->gtaxablesales - $OrData->taxable_sales);
        }
        $tin = "--";
        if ($OrData->gross_sales > 0) {
            $array = [
                "orsource" =>  $OrData->OrSource,
                "ordate" =>  $OrData->OrDate,
                "ornumber" =>  $OrData->OrNumber,
                "refdoc" => "OR",
                "tax_month" => $date->end_period,
                "seq_no" => $request->seq_no,
                "tin" => $tin,
                "registered_name" => $OrData->RecFromName,
                "fullcustomername" => "",
                "last_name" => "",
                "first_name" => "",
                "middle_name" => "",
                "address1" => "",
                "address2" => "",
                "gross_sales" => $OrData->gross_sales,
                "exempt_sales" =>  $OrData->exempt_sales,
                "zero_rated_sales" => 0,
                "taxable_sales" =>  $OrData->taxable_sales,
                "outputamt" => number_format($OrData->outputamt, 2),
                "gtaxablesales" => number_format($OrData->gtaxablesales, 2),
                "uid" =>  $OrData->uid,
                "isNew" => false,
                "isDeleted" => 0
            ];
        }

        // Reconciliation::create($array);
        $array["rem"] = "add";

        return response()->json($array);
    }


    public function getOrMastQuery($request, $db)
    {
        $getOrData = DB::table("$db.dbo.tOrMast")
            ->selectRaw('RTRIM(UniqueId) as uid,RTRIM(OrSource) as OrSource,CAST(OrDate as Date) as OrDate,RTRIM(OrNumber) as OrNumber,RTRIM(RecAddress) as RecAddress,RTRIM(RefDocName) as RefDocName,RTRIM(RecFromName) as RecFromName')
            ->where('BrCode', $request->br_Code)
            ->where('Cancelled', 0)
            ->where('OrNumber', $request->OrNumber)
            ->first();

        $getSumDebit = DB::table("$db.dbo.tOrDetail")
            ->selectRaw('SUM(Debit) as exempt_sales')
            ->where('headuid', $getOrData->uid)
            ->where('OrNumber', $getOrData->OrNumber)
            ->whereIN('GLCode', ['503 380', '400 300-02'])
            ->first();
        $exempt_sales = !$getSumDebit ? 0 : $getSumDebit->exempt_sales;
        $getSumCredit = DB::table("$db.dbo.tOrDetail")
            ->selectRaw('SUM(Credit) as gross_sales')
            ->where('headuid',  $getOrData->uid)
            ->where('OrNumber',  $getOrData->OrNumber)
            ->first();
        $gross_sales = !$getSumCredit ? 0 : $getSumCredit->gross_sales;
        $getOrData->exempt_sales = floatval($exempt_sales);
        $getOrData->gross_sales = floatval($gross_sales);


        return $getOrData;
    }

    public function printReconciliationListing($brcode, $year, $month)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');
        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $year, 'mnth' => $month]);
        $reconData = Reconciliation::where('brcode', $brcode)
            ->where('tax_month', $date->end_period)
            ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
            // ->limit(100)
            ->get();

        $branch = LBBranch::where('BrCode', $brcode)->first();
        $header = [
            'branch_name' => !$branch ? '' : $branch->BusName,
            'branch_address' => !$branch ? '' : $branch->BrAddress,
            'TIN' => !$branch ? '' : $branch->TIN,
            'tax_month' => $date->end_period,
        ];
        $footer['draft'] = 'Run Date: ';
        $footer['print_name'] = "RECONCILIATION OF LISTING";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($date->start_period)->format("m/d/Y") . ' - ' . Carbon::parse($date->end_period)->format("m/d/Y");
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.BudgetCompliance.Reconciliation',
            ['header' => $header, 'body' => $reconData, 'footer' => $footer]
        )->setPaper('letter', 'portrait');
        return $pdf->stream('reconciliation' . $date->end_period . ".pdf");
    }

    public function postingReconciliationListing($brcode, $year, $month)
    {
        $helper = new DateHelperCtrl();
        $date = $helper->dateRangeHandler((object) ['yr' => $year, 'mnth' => $month]);
        try {
            DB::connection('tfinance')->beginTransaction();
            Reconciliation::where('brcode', $brcode)
                ->where('tax_month', $date->end_period)
                ->update([
                    'posted' => 1,
                ]);
            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Posting Successful']);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
