<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\InputTax;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\PISAdvancesHist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\Input;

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

     public function inputTaxProoflistExtract(Request $request){
        $checkInputTax = InputTax::where('brcode',$request->brcode)
        ->where('tax_month',$request->dateTo)
        ->where('posted',1)
        ->first();
        if ($checkInputTax) {
               return response()->json(['message' => 'Sorry, data have been previously posted', 'Rows' => []], 400);
        }
        $getInputTax = InputTax::select('*')
        ->where('brcode',$request->brcode)
        ->where('tax_month',$request->dateTo)
        ->orderby('dvdate')
        ->orderby('dvnumber')
        ->orderby('refdoc')
        ->orderby('tin')
        ->get();

        $seq_no = 0;

        if (count($getInputTax)> 0) {
            foreach ($getInputTax as $input) {
                $seq_no++;
                InputTax::where('brcode',$request->brcode)
                ->where('tax_month',$request->dateTo)
                ->where('uid',$input->uid)
                ->update([
                    "seq_no"=>$seq_no,
                ]);
            }
        }
        $getCompany = LBBranch::select('company')
        ->where('brcode',$request->brcode)
        ->first();
        $inputTaxCode = "100 500-01";
        if ($getCompany->company == "CREMATORY" || $getCompany->company == "KIA" || $getCompany->company == "VENTURES" || $getCompany->company == "GARDEN PAWS") {
            $inputTaxCode = "100 500-04";
        }

        $getInp = $getInputTax->where('modified',1)
        ->first();
        $final_data = array();
        if ($getInp) {
            $getAllInputTax = InputTax::where('brcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->where('inputamt','!=',0)
            ->orderby('seq_no')
            ->orderby('dvnumber')
            ->get();
            if (!$getAllInputTax) {
               return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
            }

            foreach ($getAllInputTax as $inputData) {

                $registered_name = $inputData->registered_name;
                $address1 = $inputData->address1;
                $address2 = $inputData->address2;
                $services = $inputData->gtservpurchase == 0 ? "": $inputData->gtservpurchase;
                $capitalgoods = $inputData->gtcappurchase ==0 ?"":$inputData->gtcappurchase;
                $othergoods = $inputData->gtothpurchase==0?"":$inputData->gtothpurchase;
                $intTax = $inputData->inputamt==0?"":$inputData->inputamt;
                $intTaxDv = "--";

                $nextDvNumber = $getAllInputTax->where('seq_no',$inputData->seq_no+1)->pluck('dvnumber')->first();
                if ($inputData->dvnumber!=$nextDvNumber) {
                    $intTaxDv = $inputData->dvtotal + $inputData->jvtotal;
                }

                $getTaxPayer = TaxPayers::selectRaw("uid,RegName,Address1,Address2")
                ->where("TIN",$inputData->tin)
                ->first();
                if ($getTaxPayer) {
                    $explodedRegName = explode("[",$getTaxPayer->RegName);
                    $disRegName = $explodedRegName[0];
                    if ($inputData->registered_name!=$disRegName || $address1!=$getTaxPayer->Address1 || $address2 != $getTaxPayer->Address2) {
                        InputTax::where('TIN',$inputData->tin)
                        ->update([
                            "tinuid"=>$getTaxPayer->uid,
                            "registered_name"=>$disRegName,
                            "address1"=>$getTaxPayer->Address1,
                            "address2"=>$getTaxPayer->Address2,
                        ]);
                        $registered_name = $disRegName;
                        $address1 = $getTaxPayer->Address1;
                        $address2 = $getTaxPayer->Address2;
                    }
                }
                $final_data[]=[
                    "seq"=>$inputData->seq_no,
                    "dvdate"=>$inputData->dvdate,
                    "dvdisp"=>$inputData->dvnumber,
                    "ref"=>$inputData->refdoc,
                    "brcode"=>$inputData->brcode,
                    "tin"=>$inputData->tin,
                    "registered_name"=>$registered_name,
                    "address1"=>$address1,
                    "address2"=>$address2,
                    "services"=>$services,
                    "capitalgoods"=>$capitalgoods,
                    "othergoods"=>$othergoods,
                    "intTax"=>$intTax,
                    "intTaxDv"=>$intTaxDv,
                ];
            }
            return response()->json(["Rows"=>$final_data,"message"=>"Record found!"]);
        }


     }
}