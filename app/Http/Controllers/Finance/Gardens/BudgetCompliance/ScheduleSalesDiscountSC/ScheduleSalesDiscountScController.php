<?php

namespace App\Http\Controllers\Finance\Gardens\BudgetCompliance\ScheduleSalesDiscountSC;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleSalesDiscountScController extends Controller
{
    public function extractScheduleSalesDiscountSC(Request $request)
    {

         $db="";
        if ($request->br_code == '001') {
            return response()->json(['message'=>'No IARS database for Head Office'], 400);
        }
         if ($request->br_code == '018') {
            $db = "IARS";
        } else {
            $db = "IARS_" . $request->br_code;
        }
         $getBranchData = LBBranch::select('BrLoc','Add1','wtTin')
        ->where('BrCode',$request->br_code)
        ->first();

         $getOrMasts = DB::table("$db.dbo.tOrMast")
            ->selectRaw('CAST(tOrMast.ordate as DATE) as ordate,RTRIM(tOrMast.refnumber) as refnumber,tOrMast.uniqueid,RTRIM(tOrMast.ornumber) as ornumber,RTRIM(tOrMast.orsource) as orsource,tOrDetail.debit,tOrDetail.credit')
            ->leftJoin("$db.dbo.tOrDetail",'tOrMast.uniqueid','=','tOrDetail.headuid')
            ->where('tOrDetail.glcode','503 380')
            ->where('tOrMast.OrNumber','!=','')
            ->where(DB::raw('COALESCE(tOrMast.Cancelled,0)'),0)
            ->whereBetween(DB::raw('CAST(tOrMast.OrDate as Date)'),[$request->dateFrom,$request->dateTo])
            ->orderby('OrDate')
            ->orderby('OrNumber')
            ->get();

            if (count($getOrMasts) > 0 ) {
                foreach ($getOrMasts as $data) {


                    $getIOMaster = DB::table("$db.dbo.tIOMaster")
                    ->selectRaw('DFirstName,DLastName,IOFee,OSCAID,SCDiscount')
                    ->where("OrNumber", "like", "%".$data->ornumber."%")
                    ->whereNotNull('OSCAID')
                    ->orderby('ionumber','desc')
                    ->first();
                    $scdiscount = $getIOMaster->SCDiscount;
                    if ($getIOMaster) {
                    if($data->debit!=$scdiscount) { $scdiscount = $data->debit; }
                    $netsales = floatval($getIOMaster->IOFee - $scdiscount);
                         $response[] = [
                      'ordate'=>$data->ordate,
                    'refname'=>$getIOMaster ? $getIOMaster->DFirstName .' '. $getIOMaster->DLastName : 'N/A',
                    'osca'=>$getIOMaster->OSCAID,
                    'ornumber'=>$data->ornumber,
                    'grosssale'=>number_format($getIOMaster->IOFee,2),
                    'scdiscount'=>number_format($getIOMaster->SCDiscount,2),
                    'netsale'=>number_format($netsales,2),
                    ];
                }
            }
               return response()->json(['tableData'=> $response,'message'=>'Extraction Success!']);
            }else {
                 return response()->json(['message' => 'No Data Found','tableData'=>[], 'success' => false,]);
            }
    }

    public function printScheduleSalesDiscountSC(Request $request)
    {
         $db="";
        if ($request->br_code == '001') {
            return response()->json(['message'=>'No IARS database for Head Office'], 400);
        }
         if ($request->br_code == '018') {
            $db = "IARS";
        } else {
            $db = "IARS_" . $request->br_code;
        }
         $getBranchData = LBBranch::select('BrLoc','Add1','wtTin')
        ->where('BrCode',$request->br_code)
        ->first();

         $getOrMasts = DB::table("$db.dbo.tOrMast")
            ->selectRaw('CAST(tOrMast.ordate as DATE) as ordate,RTRIM(tOrMast.refnumber) as refnumber,tOrMast.uniqueid,RTRIM(tOrMast.ornumber) as ornumber,RTRIM(tOrMast.orsource) as orsource,tOrDetail.debit,tOrDetail.credit')
            ->leftJoin("$db.dbo.tOrDetail",'tOrMast.uniqueid','=','tOrDetail.headuid')
            ->where('tOrDetail.glcode','503 380')
            ->where('tOrMast.OrNumber','!=','')
            ->where(DB::raw('COALESCE(tOrMast.Cancelled,0)'),0)
            ->whereBetween(DB::raw('CAST(tOrMast.OrDate as Date)'),[$request->dateFrom,$request->dateTo])
            ->orderby('OrDate')
            ->orderby('OrNumber')
            ->get();

            if (count($getOrMasts) > 0 ) {
                foreach ($getOrMasts as $data) {
                    $getIOMaster = DB::table("$db.dbo.tIOMaster")
                    ->selectRaw('DFirstName,DLastName,IOFee,OSCAID,SCDiscount')
                    ->where("OrNumber", "like", "%".$data->ornumber."%")
                    ->whereNotNull('OSCAID')
                    ->orderby('ionumber','desc')
                    ->first();
                    $scdiscount = $getIOMaster->SCDiscount;
                    if ($getIOMaster) {
                    if($data->debit!=$scdiscount) { $scdiscount = $data->debit; }
                    $netsales = floatval($getIOMaster->IOFee - $scdiscount);
                         $response[] = [
                      'ordate'=>$data->ordate,
                    'refname'=>$getIOMaster ? $getIOMaster->DFirstName .' '. $getIOMaster->DLastName : 'N/A',
                    'osca'=>$getIOMaster->OSCAID,
                    'ornumber'=>$data->ornumber,
                    'grosssale'=>($getIOMaster->IOFee),
                    'scdiscount'=>($getIOMaster->SCDiscount),
                    'netsale'=>($netsales),
                    ];
                }
            }
               $branch = LBBranch::where('BrCode',$request->br_code)->first();
            $header = [
                'branch_name' => !$branch ? '' : $branch->BusName,
                'covered_period' => 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("F d, Y") . ' to ' . Carbon::parse($request->dateTo)->format("F d, Y")
            ];
            $footer['draft'] = 'Run Date: ';
            $footer['print_name'] = "Schedule of Sales Discount for Senior Citizen";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");
             $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.BudgetCompliance.ScheduleSales',
            ['header' => $header, 'body' => $response,'footer' => $footer]
        )->setPaper('letter', 'portrait');
          return $pdf->stream('reconciliation' . $request->dateFrom.' - '.$request->dateTo . ".pdf");

            }else {
                 return response()->json(['message' => 'No Data Found','tableData'=>[], 'success' => false,]);
            }
    }
}
