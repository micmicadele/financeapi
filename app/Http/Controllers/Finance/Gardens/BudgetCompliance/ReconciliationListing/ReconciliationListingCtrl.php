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
        $arrayRecon = [];
        if ($request->br_code == '001') {
            return response()->json(['message' => 'No IARS database for Head Office'], 400);
        }


        ///Checking for Posted


        $seq = $ctr =  $checklimit = 0;

        try {

            $getBranchData = LBBranch::select('BusName', 'Add1', 'wtTin')
                ->where('BrCode', $request->br_code)
                ->first();

            $Branch = !$getBranchData ? "" : $getBranchData->BusName;
            $TIN = !$getBranchData ? "" : $getBranchData->wtTin;
            $Address = !$getBranchData ? "" : $getBranchData->Add1;

            $getAllReconciliation = Reconciliation::selectRaw('orsource,brcode,ordate,ornumber,refdoc,seq_no,tin,registered_name,last_name,first_name,middle_name,address1,address2,tax_month,gross_sales,exempt_sales,zero_rated_sales,taxable_sales,outputamt,gtaxablesales,posted,uid,COALESCE(isDeleted,0) as isDeleted')
                ->where('brcode', $request->br_code)
                ->where('tax_month', $date->end_period)
                ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                ->orderby('registered_name')
                ->orderby('seq_no')
                ->get();

            if (count($getAllReconciliation) > 0) {
                foreach ($getAllReconciliation as &$recData) {
                $seq++;
                $uid = $recData->uid;

                if ($recData->seq_no != $seq) {
                      Reconciliation::where('brcode', $request->br_code)
                    ->where('tax_month', $date->end_period)
                    ->where('uid', $uid)
                    ->update([
                        'seq_no' => $seq,
                    ]);
                }
                $recData->gross_sales == 0.00 ? $recData->gross_sales = floatval(0) :$recData->gross_sales = floatval($recData->gross_sales);
                $recData->exempt_sales == 0.00 ? $recData->exempt_sales = floatval(0) :$recData->exempt_sales = floatval($recData->exempt_sales);
                $recData->zero_rated_sales == 0.00 ? $recData->zero_rated_sales = floatval(0) :$recData->zero_rated_sales = floatval($recData->zero_rated_sales);
                $recData->taxable_sales == 0.00 ? $recData->taxable_sales = floatval(0) :$recData->taxable_sales = floatval($recData->taxable_sales);
                $recData->outputamt == 0.00 ? $recData->outputamt = floatval(0) :$recData->outputamt = floatval($recData->outputamt);
                $recData->gtaxablesales == 0.00 ? $recData->gtaxablesales = floatval(0) :$recData->gtaxablesales = floatval($recData->gtaxablesales);
            }
             return response()->json(['tableData' => $getAllReconciliation, 'clone' => $arrayRecon,'message' => 'Extraction Success!']);
            $ctr = $seq;
            } else {

                $getOrMasts =  DB::connection($request->br_code)
                    ->table('tOrMast')
                    ->selectRaw('RTRIM(UniqueId) as uid,RTRIM(OrSource) as OrSource,CAST(OrDate as Date) as OrDate,RTRIM(OrNumber) as ornumber,RTRIM(RecAddress) as RecAddress,RTRIM(RefDocName) as RefDocName,RTRIM(RecFromName) as RecFromName,BrCode as brcode')
                    ->where('BrCode', $request->br_code)
                    ->where('OrNumber', '!=', '')
                    ->where('Cancelled', 0)
                    ->whereBetween(DB::raw('CAST(OrDate as Date)'), [$date->start_period, $date->end_period])
                    ->orderby('RecFromName')
                    ->orderby('OrNumber')
                    ->get();


                if (count($getOrMasts) == 0) {
                    return response()->json(['message' => 'No Data Found', 'tableData' => []], 400);
                }


                foreach ($getOrMasts as $orData) {
                    $array = [];
                    $getSumCredit = DB::connection($request->br_code)
                        ->table('tOrDetail')
                        ->selectRaw('COALESCE(SUM(Credit), 0) as gross_sales')
                        ->where('headuid', $orData->uid)
                        ->where('OrNumber', $orData->ornumber)
                        ->first();

                    $gross_sales = !$getSumCredit ? 0 : $getSumCredit->gross_sales;
                    $ctr++;
                    $getSumDebit = DB::connection($request->br_code)
                        ->table('tOrDetail')
                        ->selectRaw('COALESCE(SUM(Debit), 0) as exempt_sales')
                        ->where('headuid', $orData->uid)
                        ->where('OrNumber', $orData->ornumber)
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
                    $checklimit = $exempt_sales;
                    if ($request->amtlimit == 0) $request->amtlimit = $checklimit;

                    if ($gross_sales > 0 && $request->amtlimit >= $checklimit) {

                        $array = [
                            "orsource" => $orData->OrSource,
                            "brcode" => $orData->brcode,
                            "ordate" => $orData->OrDate,
                            "ornumber" => $orData->ornumber,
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
                            "exempt_sales" =>  0.00,
                            "zero_rated_sales" => 0,
                            "taxable_sales" =>  $taxable_sales,
                            "outputamt" => $outputamt,
                            "gtaxablesales" => $gtaxablesales,
                            "uid" => $orData->uid,
                            "isNew" => false,
                            "isDeleted" => 0,
                        ];

                    }
                    array_push($arrayRecon, $array);
                    // Reconciliation::create($array);
                    // $array["rem"] = "add";
                }
            }
            return response()->json(['tableData' => $arrayRecon,'clone' => $arrayRecon, 'message' => 'Extraction Success!']);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function saveReconciliation(Request $request)
    {
        try {
            DB::connection('tfinance')->beginTransaction();


            $data = $request->all();
            $chunks = (array_chunk($data, 1000));

            foreach ($chunks[0] as $chunk) {
                Reconciliation::updateOrCreate(
                    ["brcode" => $chunk['orsource'], "ornumber" => $chunk['ornumber']],
                    [
                        ...$chunk,
                    ]
                );
            }
            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Reconciliation saved successfully',]);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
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


        $getOrMasts = DB::connection($brCode)
            ->table('tOrMast')
            ->selectRaw('RTRIM(OrNumber) as ornumber')
            ->where('BrCode', $brCode)
            ->where('OrNumber', '<>', '')
            ->where('Cancelled', 0)
            ->whereBetween(DB::raw('CAST(OrDate as Date)'), [$date->start_period, $date->end_period])
            ->orderby('OrNumber')
            ->get();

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


        $OrData = $this->getOrMastQuery($request);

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
                "brcode" =>  $request->otherCode,
                "ordate" =>  $OrData->OrDate,
                "ornumber" =>  $OrData->ornumber,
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
                "outputamt" => $OrData->outputamt,
                "gtaxablesales" => $OrData->gtaxablesales,
                "uid" =>  '',
                "isNew" => false,
                "isDeleted" => 0
            ];
        }

        // Reconciliation::create($array);
        $array["rem"] = "add";

        return response()->json($array);
    }


    public function getOrMastQuery($request)
    {
        $getOrData = DB::connection($request->br_code)
            ->table('tOrMast')
            ->selectRaw('RTRIM(UniqueId) as uid,RTRIM(OrSource) as OrSource,CAST(OrDate as Date) as OrDate,RTRIM(OrNumber) as ornumber,RTRIM(RecAddress) as RecAddress,RTRIM(RefDocName) as RefDocName,RTRIM(RecFromName) as RecFromName,RTRIM(BrCode) as brcode')
            ->where('BrCode', $request->br_code)
            ->where('Cancelled', 0)
            ->where('OrNumber', $request->ornumber)
            ->first();

        $getSumDebit = DB::connection($request->br_code)
            ->table('tOrDetail')
            ->selectRaw('SUM(Debit) as exempt_sales')
            ->where('headuid', $getOrData->uid)
            ->where('OrNumber', $getOrData->ornumber)
            ->whereIN('GLCode', ['503 380', '400 300-02'])
            ->first();
        $exempt_sales = !$getSumDebit ? 0 : $getSumDebit->exempt_sales;
        $getSumCredit = DB::connection($request->br_code)
            ->table('tOrDetail')
            ->selectRaw('SUM(Credit) as gross_sales')
            ->where('headuid',  $getOrData->uid)
            ->where('OrNumber',  $getOrData->ornumber)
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
        if (count($reconData) == 0) {
            return response()->json(['message' => 'Save your reconciliation listing first.'], 400);
        }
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
        )->setPaper('letter', 'landscape');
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
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }


}
