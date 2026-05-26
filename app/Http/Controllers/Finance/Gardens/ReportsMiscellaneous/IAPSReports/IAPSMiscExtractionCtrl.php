<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DMCMHead;
use App\Models\Treasury\PISAdvancesHist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSMiscExtractionCtrl extends Controller
{
     public function debitcreditMemoExtract(Request $request){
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


                $final_data[]=[
                    "dmcm_no"=>$dmcmData->dmcm_no,
                    "transdate"=>$dmcmData->TransDate,
                    "memotype"=>$dmcmData->memoType,
                    "name"=>$dmcmData->name,
                    "reference"=>$dmcmData->reference,
                    "amt"=>$dmcmData->amt,
                    "monthly_due"=>$dmcmData->monthly_due,
                    "memo_bal"=>$memo_bal,
                ];
            }

            if (count($final_data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $final_data]);
            } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
            }
     }
}