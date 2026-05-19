<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\Advances;
use App\Models\Finance\DMCMHead;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\PISAdvancesHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSMiscPrintingCtrl extends Controller
{
    public function debitcreditMemoPrint(Request $request){
        $final_data = array();
            $getDmCm = DMCMHead::selectRaw("tDmCmHead.dmcm_no,TransDate,FirstDueDate,memoType,name,empid,reference,remarks,sd,AdvNumber,particulars,(debit-credit) as amt, monthly_due")
             ->leftjoin('tDmCmBody', function ($join) {
                $join->on('tDmCmHead.BrCode', '=', 'tDmCmBody.BrCode')
                ->on('tDmCmHead.dmcm_no', '=', 'tDmCmBody.dmcm_no');
            })
            ->where('tDmCmHead.BrCode',$request->brcode)
            ->whereBetween('TransDate',[$request->dateFrom,$request->dateTo])
            ->where('status','<',2)
            ->orderby('tDmCmHead.dmcm_no')
            ->get();

            if (empty($getDmCm)) {
               return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
            }

            foreach ($getDmCm as $dmcmData) {
                $getMemoBal = PISAdvancesHist::select(DB::raw("advbal-advdue as memo_bal"))
                ->where('empid',$dmcmData->empid)
                ->where('AdvId',$dmcmData->AdvNumber)
                ->orderby('AdvNumber','desc')
                ->first();

                $memo_bal = !$getMemoBal || is_null($getMemoBal->memo_bal) ? 0 : $getMemoBal->memo_bal;

                if ($dmcmData->sd == 0) {
                    $dmcmData->FirstDueDate = $dmcmData->monthly_due = "";
                }
                $final_data[]=[
                    "dmcm_no"=>$dmcmData->dmcm_no,
                    "transdate"=>$dmcmData->TransDate,
                    "memotype"=>$dmcmData->memoType,
                    "name"=>$dmcmData->name,
                    "reference"=>$dmcmData->reference,
                    "remarks"=>$dmcmData->remarks,
                    "firstduedate"=>$dmcmData->FirstDueDate,
                    "sd"=>$dmcmData->sd == 0 ? "NO" : "YES",
                    "advnumber"=>$dmcmData->AdvNumber,
                    "particulars"=>$dmcmData->particulars,
                    "amt"=>$dmcmData->amt,
                    "monthly_due"=>$dmcmData->monthly_due,
                    "memo_bal"=>$memo_bal,
                ];
            }

        $branch = LBBranch::select('BrLoc','Add1')
        ->where('BrCode', $request->brcode)->first();
        $header = [
            'title' => "DEBIT / CREDIT MEMO",
            'branch_name' => ! $branch ? '' : $branch->BrLoc,
            'branch_address'=> ! $branch ? '' : $branch->Add1,
            'month'       => Carbon::parse($request->dateFrom)->format("F"),
            'year'        => Carbon::parse($request->dateFrom)->format("Y"),
            'period'      => Carbon::parse($request->dateFrom)->format('Y-m-d') . ' to ' . Carbon::parse($request->dateTo)->format('Y-m-d'),
        ];

        $footer['draft']          = 'Run Date: ';
        $footer['print_name']     = "CASH OUTFLOW";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

        $pdf = Pdf::loadView(
         'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.DmCmPrinting',
         ['header' => $header, 'body' => $final_data, 'footer' => $footer]
        )->setPaper('legal', 'landscape');
        return $pdf->stream('cfrprint' . $request->dateFrom . ' - ' . $request->dateTo . ".pdf");
    }

}