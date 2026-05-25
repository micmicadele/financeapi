<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead as AccountsPayableRFVHead;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\InputTax;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSReports\RFVHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Gardens\IAPSReports\RFVHead as IAPSReportsRFVHead;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use App\Models\Treasury\PISAdvancesHist;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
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
        set_time_limit(0);

        $checkInputTax = InputTax::where('brcode',$request->brcode)
        ->where('tax_month',$request->dateTo)
        ->where('posted',1)
        ->first();
        if ($checkInputTax) {
               return response()->json(['message' => 'Sorry, data have been previously posted', 'Rows' => []], 400);
        }
        $totalServices = 0;
        $totalCapital = 0;
        $totalOtherCap =0;
        $totalInputTax =0;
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
                $services =  $inputData->gtservpurchase;
                $capitalgoods = $inputData->gtcappurchase;
                $othergoods =$inputData->gtothpurchase;
                $intTax = $inputData->inputamt;
                $intTaxDv = 0;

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
                    "uid" => $inputData->uid,
                    "seq_no"=>$inputData->seq_no,
                    "recnum"=>$inputData->seq_no,
                    "origbrcode"=>$inputData->brcode,
                    "brcode"=>$inputData->brcode,
                    "dvdate"=>$inputData->dvdate,
                    "dvnumber"=>$inputData->dvnumber,
                    "refdoc"=>$inputData->refdoc,
                    "tax_month"=>$inputData->tax_month,
                    "tin"=>$inputData->tin,
                    "registered_name"=>$registered_name,
                    "address1"=>$address1,
                    "address2"=>$address2,
                    "gtservpurchase"=>number_format($services,2),
                    "gtcappurchase"=>number_format($capitalgoods,2),
                    "gtothpurchase"=>number_format($othergoods,2),
                    "inputamt"=>number_format($intTax,2),
                    "intTaxDv"=>number_format($intTaxDv,2),
                    "modified"=>1,
                ];
                $totalServices += $services;
                $totalCapital += $capitalgoods;
                $totalOtherCap +=$othergoods;
                $totalInputTax +=$intTax;
            }
            return response()->json(["Rows"=>$final_data,'Services'=>number_format($totalServices,2),'Capital'=>number_format($totalCapital,2),'OtherCap'=>number_format($totalOtherCap,2),'InputTax'=>number_format($totalInputTax,2),"message"=>"Record found!"]);
        }
        $allDvNumbers = [];
        // if there is no input tax
        $getDvNumbers = DVHead::selectRaw("DISTINCT(dvnumber)")
        ->where('brcode',$request->brcode)
        ->where('cancelled',0)
        ->whereNotNull('dvnumber')
        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
        ->orderby('dvnumber')
        ->get();

        if (empty($getDvNumbers)) {
               return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }

        array_push($allDvNumbers,$getDvNumbers);

        $getJvNumber = JvDvHead::selectRaw("DISTINCT(tDvHead.dvnumber)")
        ->leftjoin('tDvHead', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tDvHead.brcode')
                ->on('tJvDvHead.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tJvDvHead.brcode',$request->brcode)
            ->whereNotNull('tDvHead.dvnumber')
            ->where('tJvDvHead.cancelled',0)
            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
            ->get();

        array_push($allDvNumbers,$getJvNumber);

        $dvnumbers = collect($allDvNumbers)->flatten(1)->pluck('dvnumber')->values()->toArray();
        $arrJv = [];
        $arrDv = [];

        for ($ix=0; $ix <count($dvnumbers); $ix++) {
            $getDvHead = DVHead::selectRaw("dvdate,certno,rrfnumber,jvnumber,jvbrcode,remarks")
            ->where('brcode',$request->brcode)
            ->where('dvnumber',$dvnumbers[$ix])
            ->first();
            $arrDv[] = $dvnumbers[$ix];
            $jvno = floatval($getDvHead->jvnumber);
            if ($getDvHead->brcode != $request->brcode) {
                $jvno = 0;
            }
            if ($getDvHead->certno != "") {
                $arrCert = explode(",",$getDvHead->certno);
                foreach ($arrCert as $cert) {
                    $certnum = "";
                    if ($getDvHead->remarks == "ho" && $request->brcode == "011") {
                        $certnum = "001-".str_pad((int) $cert, 8, '0', STR_PAD_LEFT);
                    }else{
                        $certnum = $request->brcode ."-". str_pad((int) $cert, 8, '0', STR_PAD_LEFT);
                    }

                    $getCert = CertificationAcctEntry::where('certnumber',$certnum)
                    ->where('debit','>',0)
                    ->whereIN('acctcode',[$inputTaxCode,'01215'])
                    ->get();

                    if (empty($getCert)) {
                        $certnum = "011-" . intval($cert);
                        $getCert = CertificationAcctEntry::where('certnumber',$certnum)
                        ->where('debit','>',0)
                        ->whereIN('acctcode',[$inputTaxCode,'01215'])
                        ->get();
                    }
                    if (count($getCert)>0) {
                        foreach ($getCert as $certData) {
                            $seq_no++;
                            $src = "C#" . $cert . "-". $certData->uid;
                            $payer = $certData->taxpayer;
                            $tin = $certData->tin;
                            $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));

                            if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin  = trim($certData->taxpayer);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos >0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                            }
                            $payer = str_replace("xxx", "", $payer);
                            $tin       = str_replace("-", "", $tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input     = round(floatval($certData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross     = $compgross - $input;
                            $ardet = is_null($certData->details) ? "GOOD" : strtoupper(substr(trim($certData->details), 0, 4));
                            $good = 0;
                            $capi=0;
                            $serv =0;
                            if ($ardet == "GOOD" || $ardet == "") {
                                $good = $gross;
                            }
                            if ($ardet == "CAPI") {
                                $capi = $gross;
                            }
                            if ($ardet == "SERV") {
                                $serv = $gross;
                            }

                            $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid")
                            ->where('tin',$tinmust)
                            ->first();
                            $addr1 = "";
                            $addr2 = "";
                            $uid = "";
                            if (!$getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                    ->orderby('uid')
                                    ->first();
                                    if ($getAddress) {
                                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid   = intval($getAddress->uid);
                                        $tinmust   = intval($getAddress->tin);
                                    }
                                }
                            }else{
                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                $uid   = intval($getAddress->uid);
                            }

                                if ($input > 0) {
                                    $final_data[]=[
                                    "uid" => $uid,
                                    "seq_no"=>$seq_no,
                                    "recnum"=>$seq_no,
                                    "origbrcode"=>$request->brcode,
                                    "brcode"=>$request->brcode,
                                    "dvdate"=>$getDvHead->dvdate,
                                    "dvnumber"=>$dvnumbers[$ix],
                                    "refdoc"=>$src,
                                    "tax_month"=>$request->dateTo,
                                    "tin"=>$tinmust,
                                    "registered_name"=>$payer,
                                    "address1"=>$addr1,
                                    "address2"=>$addr2,
                                    "gtservpurchase"=>number_format($serv,2),
                                    "gtcappurchase"=>number_format($capi,2),
                                    "gtothpurchase"=>number_format($good,2),
                                    "inputamt"=>number_format($input,2),
                                    "intTaxDv"=>0,
                                    "modified"=>1,
                                ];
                                $totalServices += $serv;
                                $totalCapital += $capi;
                                $totalOtherCap +=$good;
                                $totalInputTax +=$input;
                            }

                        }
                        // end of cert condition
                    }

                }
            }
                if ($getDvHead->rrfnumber != "") {
                    $arrF = explode(",",$getDvHead->rrfnumber);
                    foreach ($arrF as $rrfnum) {
                        if ($request->brcode != "001" && $request->brcode != "011") {
                            $getRfv = RFVHead::select('rfvnum')
                            ->where('remarks','PCV')
                            ->where('cancelled',0)
                            ->where('rrfnum',$rrfnum)
                            ->where('brcode',$request->brcode)
                            ->get();
                            foreach ($getRfv as $rfvnum) {
                              $rfv = intval($rfvnum);
                                if ($rfv > 0) {
                                    $getPCV = PCVHead::where('rfvnum',$rfv)
                                    ->where('cancelled',0)
                                    ->where('brcode',$request->brcode)
                                    ->orderby('pcvnum')
                                    ->get();
                                    foreach ($getPCV as $pcvnum) {
                                        $src = "P#".$pcvnum->pcvnum."-".Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                        $getPCVBody = PCVBody::where('pcvnum',$pcvnum->pcvnum)
                                        ->where('debit','>',0)
                                        ->whereIN('acctcode',[$inputTaxCode,'01215'])
                                        ->where('brcode',$request->brcode)
                                        ->get();
                                        foreach ($getPCVBody as $pcvBody) {
                                            $seq_no++;
                                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                            $tin = $pcvnum->tin;
                                            $payer = $pcvnum->paidto;
                                            if (ctype_alpha($chkpayee)) {
                                                $payer = $tin;
                                                $tin  = trim($payer);
                                            }
                                            $paypos = stripos($payer, "[");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                             $paypos = stripos($payer, "(");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                            $payer = str_replace("xxx", "", $payer);
                                            $tin   = str_replace("-", "", $tin);
                                            $tin1  = substr($tin, 0, 9);
                                            $tin2  = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                            $tinmust   = $tin1 . $tin2;
                                            $input     = round(floatval($pcvBody->debit), 2);
                                            $compgross     = round(($input * 1.12) / 0.12, 2);
                                            $gross = $compgross - $input;
                                            $det = is_null($pcvBody->details) ?  "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                            $good = 0;
                                            $capi = 0;
                                            $serv = 0;
                                            $addr1 = "";
                                            $addr2 = "";
                                            $uid = "";
                                            if ($det == "GOOD" || $det == "") {
                                                $good = $gross;
                                            }
                                            if ($det =="CAPI") {
                                                $capi = $gross;
                                            }
                                            if ($det == "SERV") {
                                                $serv = $gross;
                                            }
                                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                            if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                                }
                                            }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capi,2),
                                                "gtothpurchase"=>number_format($good,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capi;
                                                $totalOtherCap +=$good;
                                                $totalInputTax +=$input;
                                            }
                                        }
                                    }
                                }

                            }
                        }else{
                            $getPCV = PCVHead::where('rrfnum',$rrfnum)
                            ->where('cancelled',0)
                            ->where('brcode',$request->brcode)
                            ->orderby('pcvnum')
                            ->get();
                            if (!empty($getPCV)) {
                                foreach ($getPCV as $pcvnum) {
                                        $src = "P#".$pcvnum->pcvnum."-".Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                        $getPCVBody = PCVBody::where('pcvnum',$pcvnum->pcvnum)
                                        ->where('debit','>',0)
                                        ->whereIN('acctcode',[$inputTaxCode,'01215'])
                                        ->where('brcode',$request->brcode)
                                        ->get();
                                    foreach ($getPCVBody as $pcvBody) {
                                        $seq_no++;
                                        $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                        $tin = $pcvnum->tin;
                                        $payer = $pcvnum->paidto;
                                        if (ctype_alpha($chkpayee)) {
                                            $payer = $tin;
                                            $tin  = trim($payer);
                                        }
                                        $paypos = stripos($payer, "[");
                                        if ($paypos > 0) {
                                            $payer = substr($payer, 0, $paypos);
                                        }
                                         $paypos = stripos($payer, "(");
                                        if ($paypos > 0) {
                                            $payer = substr($payer, 0, $paypos);
                                        }
                                        $payer = str_replace("xxx", "", $payer);
                                        $tin   = str_replace("-", "", $tin);
                                        $tin1  = substr($tin, 0, 9);
                                        $tin2  = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                        $tinmust   = $tin1 . $tin2;
                                        $input     = round(floatval($pcvBody->debit), 2);
                                        $compgross     = round(($input * 1.12) / 0.12, 2);
                                        $gross = $compgross - $input;
                                        $det = is_null($pcvBody->details) ?  "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                        $good = 0;
                                        $capi = 0;
                                        $serv = 0;
                                        $addr1 = "";
                                        $addr2 = "";
                                        $uid = "";
                                        if ($det == "GOOD" || $det == "") {
                                            $good = $gross;
                                        }
                                        if ($det =="CAPI") {
                                            $capi = $gross;
                                        }
                                        if ($det == "SERV") {
                                            $serv = $gross;
                                        }
                                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                        if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                    if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                    }
                                                }
                                        }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                        }
                                        if ($input > 0) {
                                            $final_data[]=[
                                            "uid" => $uid,
                                            "seq_no"=>$seq_no,
                                            "recnum"=>$seq_no,
                                            "origbrcode"=>$request->brcode,
                                            "brcode"=>$request->brcode,
                                            "dvdate"=>$getDvHead->dvdate,
                                            "dvnumber"=>$dvnumbers[$ix],
                                            "refdoc"=>$src,
                                            "tax_month"=>$request->dateTo,
                                            "tin"=>$tinmust,
                                            "registered_name"=>$payer,
                                            "address1"=>$addr1,
                                            "address2"=>$addr2,
                                            "gtservpurchase"=>number_format($serv,2),
                                            "gtcappurchase"=>number_format($capi,2),
                                            "gtothpurchase"=>number_format($good,2),
                                            "inputamt"=>number_format($input,2),
                                            "intTaxDv"=>0,
                                            "modified"=>1,
                                            ];
                                            $totalServices += $serv;
                                            $totalCapital += $capi;
                                            $totalOtherCap +=$good;
                                            $totalInputTax +=$input;
                                        }
                                    }
                                }
                            }else{
                                    $getRfv = RFVHead::select('rfvnum')
                                    ->where('remarks','PCV')
                                    ->where('cancelled',0)
                                    ->where('rrfnum',$rrfnum)
                                    ->where('brcode',$request->brcode)
                                    ->get();
                                     foreach ($getRfv as $rfvnum) {
                              $rfv = intval($rfvnum);
                                if ($rfv > 0) {
                                    $getPCV = PCVHead::where('rfvnum',$rfv)
                                    ->where('cancelled',0)
                                    ->where('brcode',$request->brcode)
                                    ->orderby('pcvnum')
                                    ->get();
                                    foreach ($getPCV as $pcvnum) {
                                        $src = "P#".$pcvnum->pcvnum."-".Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                        $getPCVBody = PCVBody::where('pcvnum',$pcvnum->pcvnum)
                                        ->where('debit','>',0)
                                        ->whereIN('acctcode',[$inputTaxCode,'01215'])
                                        ->where('brcode',$request->brcode)
                                        ->get();
                                        foreach ($getPCVBody as $pcvBody) {
                                            $seq_no++;
                                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                            $tin = $pcvnum->tin;
                                            $payer = $pcvnum->paidto;
                                            if (ctype_alpha($chkpayee)) {
                                                $payer = $tin;
                                                $tin  = trim($payer);
                                            }
                                            $paypos = stripos($payer, "[");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                             $paypos = stripos($payer, "(");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                            $payer = str_replace("xxx", "", $payer);
                                            $tin   = str_replace("-", "", $tin);
                                            $tin1  = substr($tin, 0, 9);
                                            $tin2  = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                            $tinmust   = $tin1 . $tin2;
                                            $input     = round(floatval($pcvBody->debit), 2);
                                            $compgross     = round(($input * 1.12) / 0.12, 2);
                                            $gross = $compgross - $input;
                                            $det = is_null($pcvBody->details) ?  "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                            $good = 0;
                                            $capi = 0;
                                            $serv = 0;
                                            $addr1 = "";
                                            $addr2 = "";
                                            $uid = "";
                                            if ($det == "GOOD" || $det == "") {
                                                $good = $gross;
                                            }
                                            if ($det =="CAPI") {
                                                $capi = $gross;
                                            }
                                            if ($det == "SERV") {
                                                $serv = $gross;
                                            }
                                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                            if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                                }
                                            }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capi,2),
                                                "gtothpurchase"=>number_format($good,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capi;
                                                $totalOtherCap +=$good;
                                                $totalInputTax +=$input;
                                            }
                                        }
                                    }
                                 }

                                }
                            }
                        }

                    // after if in brcode
                        $getRfvHeads = RFVHead::select('trfvbody.*','trfvhead.rfvdate')
                        ->leftjoin('trfvbody', function ($join) {
                            $join->on('trfvhead.brcode', '=', 'trfvbody.brcode')
                             ->on('trfvhead.rfvnum', '=', 'trfvbody.rfvnum');
                            })
                            ->where('trfvhead.brcode',$request->brcode)
                            ->where('trfvhead.rrfnum',$rrfnum)
                            ->where('trfvhead.remarks','<>','PCV')
                            ->where('cancelled',0)
                            ->where('trfvbody.debit','>',0)
                            ->whereIN('acctcode',[$inputTaxCode,'01215'])
                            ->where(function ($query) {
                            $query->orwhereNULL("jvnum")
                                  ->orWhere("jvnum",0);
                            })
                            ->get();
                            if (!empty($getRfvHeads)) {
                                foreach ($getRfvHeads as $rfvData) {
                                    $seq_no++;
                                    $src = "R1#". $rfvData->rfvnum . "-". Carbon::parse($rfvData->rfvdate)->format('n-j');
                                    $tin = $rfvData->tin;
                                    $payer = $rfvData->paidto;
                                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin  = trim($rfvData->paidto);
                                    }
                                    $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                         $payer = substr($payer, 0, $paypos);
                                    }
                                    $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $tin = str_replace("-","",$tin);
                                    $tin1      = substr($tin, 0, 9);
                                    $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                    $tinmust   = $tin1 . $tin2;
                                    $input = round(floatval($rfvData->debit), 2);
                                    $compgross = round(($input * 1.12) / 0.12, 2);
                                    $gross = $compgross - $input;
                                    $det = is_null($rfvData->details) ? "GOOD" : strtoupper(substr(trim($rfvData->details), 0, 4));
                                    $goods = 0;
                                    $capital =0;
                                    $serv= 0;
                                    $uid = "";
                                    $addr1 = "";
                                    $addr2 ="";
                                    if ($det == "GOOD" || $det="") {
                                       $goods =$gross;
                                    }
                                    if ($det == "CAPI") {
                                        $capital = $gross;
                                    }
                                    if ($det == "SERV") {
                                        $serv = $gross;
                                    }
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                            if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                                }
                                            }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capital,2),
                                                "gtothpurchase"=>number_format($goods,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capital;
                                                $totalOtherCap +=$goods;
                                                $totalInputTax +=$input;
                                            }

                                }
                            }
                            // end of rfvdata

                            $getJvBody = JvBody::whereIn('jvnum', function ($subQuery) use ($request,$rrfnum) {
                                    $subQuery->select(DB::connection('tfinance')->raw('DISTINCT jvnum'))
                            ->from(DB::connection('tfinance')->getTablePrefix() . 'trfvhead')
                            ->where('brcode', '=', $request->brcode)
                            ->where('rrfnum',$rrfnum)
                            ->where('cancelled',0)
                            ->where('remarks','!=','PCV');
                             })
                             ->where('brcode',$request->brcode)
                             ->where('debit','>',0)
                             ->whereIN('acctcode',[$inputTaxCode,'01215'])
                             ->get();

                             if (!empty($getJvBody)) {
                                foreach ($getJvBody as $jvData) {
                                    $seq_no++;
                                    $src = "R2#". $jvData->jvnum ."-".intval($jvData->uid);
                                    $tin = $jvData->tin;
                                    $payer = $jvData->paidto;
                                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin  = trim($jvData->paidto);
                                    }
                                    $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                         $payer = substr($payer, 0, $paypos);
                                    }
                                    $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $tin = str_replace("-","",$tin);
                                    $tin1      = substr($tin, 0, 9);
                                    $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                    $tinmust   = $tin1 . $tin2;
                                    $input = round(floatval($jvData->debit), 2);
                                    $compgross = round(($input * 1.12) / 0.12, 2);
                                    $gross = $compgross - $input;
                                    $det = is_null($jvData->details) ? "GOOD" : strtoupper(substr(trim($jvData->details), 0, 4));
                                    $goods = 0;
                                    $capital = 0;
                                    $serv= 0;
                                    $uid = "";
                                    $addr1 = "";
                                    $addr2 ="";
                                    if ($det == "GOOD" || $det="") {
                                       $goods =$gross;
                                    }
                                    if ($det == "CAPI") {
                                        $capital = $gross;
                                    }
                                    if ($det == "SERV") {
                                        $serv = $gross;
                                    }
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                            if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                                }
                                            }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capital,2),
                                                "gtothpurchase"=>number_format($goods,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capital;
                                                $totalOtherCap +=$goods;
                                                $totalInputTax +=$input;
                                            }
                                }
                             }
                            //  end of jvdata

                            if ($jvno > 0) {
                                $getJvDvBodyDetail = JvDvBodyDetail::leftjoin('tJvDvHead', function ($join) {
                                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                                    ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                                })
                                ->where('tJvDvBodyDetail.brcode',$request->brcode)
                                ->where('tJvDvBodyDetail.jvnumber',$getDvHead->jvnumber)
                                ->where('debit','>',0)
                                ->whereIN('acctcode',[$inputTaxCode,'01215'])
                                ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
                                ->get();
                                if (!empty($getJvDvBodyDetail)) {
                                    $arrJv[] = $getDvHead->jvnumber;
                                    foreach ($getJvDvBodyDetail as $jvBodyDetData) {
                                    $seq_no++;
                                    $src = "J#". $jvBodyDetData->jvnum ."-".intval($jvBodyDetData->uid);
                                    $tin = $jvBodyDetData->tin;
                                    $payer = $jvBodyDetData->paidto;
                                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin  = trim($jvBodyDetData->paidto);
                                    }
                                    $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                         $payer = substr($payer, 0, $paypos);
                                    }
                                    $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $tin = str_replace("-","",$tin);
                                    $tin1      = substr($tin, 0, 9);
                                    $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                    $tinmust   = $tin1 . $tin2;
                                    $input = round(floatval($jvBodyDetData->debit), 2);
                                    $compgross = round(($input * 1.12) / 0.12, 2);
                                    $gross = $compgross - $input;
                                    $det = is_null($jvBodyDetData->details) ? "GOOD" : strtoupper(substr(trim($jvBodyDetData->details), 0, 4));
                                    $goods = 0;
                                    $capital = 0;
                                    $serv= 0;
                                    $uid = "";
                                    $addr1 = "";
                                    $addr2 ="";
                                    if ($det == "GOOD" || $det="") {
                                       $goods =$gross;
                                    }
                                    if ($det == "CAPI") {
                                        $capital = $gross;
                                    }
                                    if ($det == "SERV") {
                                        $serv = $gross;
                                    }
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin',$tinmust)
                                            ->first();
                                            if (!$getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                        $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                                }
                                            }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capital,2),
                                                "gtothpurchase"=>number_format($goods,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capital;
                                                $totalOtherCap +=$goods;
                                                $totalInputTax +=$input;
                                            }
                                    }
                                }
                            }
                            // end of jv > 0
                        if ($getDvHead->certno == "" && $getDvHead->rrfnumber =="" && $getDvHead->jvnumber <= 0) {
                            $getDvBodyDetail = DVBodyDetail::where('brcode',$request->brcode)
                            ->where('dvnumber',$dvnumbers[$ix])
                            ->where('debit','>',0)
                            ->whereIN('acctcode',[$inputTaxCode,'01215'])
                            ->first();
                            if (empty($getDvBodyDetail)) {
                                $getDvBody = DVBody::where('brcode',$request->brcode)
                                ->where('dvnumber',$dvnumbers[$ix])
                                ->whereIN('acctcode',[$inputTaxCode,'01215'])
                                ->get();
                                if (!empty($getDvBody)) {
                                    foreach ($getDvBody as $dvBodyData) {
                                        $seq_no++;
                                        if ($dvBodyData->debit > 0) {
                                            $final_data[]=[
                                                "uid" => 0,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>$dvnumbers[$ix],
                                                "refdoc"=>"D1#". trim(strval(intval($dvnumbers[$ix]))),
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>"",
                                                "registered_name"=>"",
                                                "address1"=>"",
                                                "address2"=>"",
                                                "gtservpurchase"=>0,
                                                "gtcappurchase"=>0,
                                                "gtothpurchase"=>round(($dvBodyData->debit * 1.12)/0.12,2) - round(floatval($dvBodyData->debit),2),
                                                "inputamt"=>round(floatval($dvBodyData->debit),2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                        }
                                    }
                                }
                            }
                        }




                    }
                }

        }
        // end of for loop
        $getJvDvBodyDetail2 = JvDvBodyDetail::selectRaw("tJvDvBodyDetail.brcode,tJvDvBodyDetail.jvnumber,tJvDvBodyDetail.acctcode,tJvDvBodyDetail.acctname,tJvDvBodyDetail.taxpayer,tJvDvBodyDetail.tin,
        tJvDvBodyDetail.gross,tJvDvBodyDetail.debit,tJvDvBodyDetail.credit,tJvDvBodyDetail.details,tJvDvBodyDetail.remarks")
        ->leftjoin('tJvDvHead', function ($join) {
                $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
            })
        ->where('tJvDvBodyDetail.brcode',$request->brcode)
        ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
        ->whereIN('tJvDvBodyDetail.acctcode',[$inputTaxCode,'01215'])
        ->orwhere('tJvDvBodyDetail.brcode',$request->brcode)
        ->whereIN('tJvDvBodyDetail.acctcode',[$inputTaxCode,'01215'])
        ->where('tJvDvHead.remarks',$request->dateFrom)
        ->get();

        if (!empty($getJvDvBodyDetail2)) {
            foreach ($getJvDvBodyDetail2 as $jvDvBodyData) {
                if (!in_array($jvDvBodyData->jvnumber, $arrJv) && !in_array($jvDvBodyData->jvnumber,$arrDv)) {
                    $seq_no++;
                    $src = "J#".$jvDvBodyData->jvnumber;
                    $tin = $jvDvBodyData->tin;
                    $payer = $jvDvBodyData->paidto;
                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                        if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin  = trim($jvDvBodyData->paidto);
                        }
                            $paypos = stripos($payer, "[");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                            $paypos = stripos($payer, "(");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                            $tin = str_replace("-","",$tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input = round(floatval($jvDvBodyData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross = $compgross - $input;
                            $det = is_null($jvDvBodyData->details) ? "GOOD" : strtoupper(substr(trim($jvDvBodyData->details), 0, 4));
                            $goods = 0;
                            $capital = 0;
                            $serv= 0;
                            $uid = "";
                            $addr1 = "";
                            $addr2 ="";
                        if ($det == "GOOD" || $det="") {
                            $goods =$gross;
                        }
                        if ($det == "CAPI") {
                            $capital = $gross;
                        }
                        if ($det == "SERV") {
                            $serv = $gross;
                        }
                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                            ->where('tin',$tinmust)
                            ->first();
                            if (!$getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                    ->orderby('uid')
                                    ->first();
                                    if ($getAddress) {
                                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid   = intval($getAddress->uid);
                                        $tinmust   = intval($getAddress->tin);
                                    }
                                }
                            }else{
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid   = intval($getAddress->uid);
                                 }
                            if ($input > 0) {
                                $final_data[]=[
                                    "uid" => $uid,
                                    "seq_no"=>$seq_no,
                                    "recnum"=>$seq_no,
                                    "origbrcode"=>$request->brcode,
                                    "brcode"=>$request->brcode,
                                    "dvdate"=>"",
                                    "dvnumber"=>"",
                                    "refdoc"=>$src,
                                    "tax_month"=>$request->dateTo,
                                    "tin"=>$tinmust,
                                    "registered_name"=>$payer,
                                    "address1"=>$addr1,
                                    "address2"=>$addr2,
                                    "gtservpurchase"=>number_format($serv,2),
                                    "gtcappurchase"=>number_format($capital,2),
                                    "gtothpurchase"=>number_format($goods,2),
                                    "inputamt"=>number_format($input,2),
                                    "intTaxDv"=>0,
                                    "modified"=>1,
                                    ];
                                    $totalServices += $serv;
                                    $totalCapital += $capital;
                                    $totalOtherCap +=$goods;
                                    $totalInputTax +=$input;
                            }
                }
            }
        }

        $getJvDvHead = JvDvHead::select('jvnumber','bookdate','rrfnumber')
        ->where('brcode',$request->brcode)
        ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
        ->where('rrfnumber','!=','')
        ->get();
        if (!empty($getJvDvHead)) {
            foreach ($getJvDvHead as $JvDvBodyHeadData) {
                $getJvNums = RFVHead::selectRaw("DISTINCT(jvnum) as alno")
                ->leftJoin('trfvbody',function ($join){
                    $join->on('trfvhead.brcode','=','trfvbody.brcode')
                    ->on('trfvhead.rfvnum','=','trfvbody.rfvnum');
                })
                ->where('trfvhead.brcode',$request->brcode)
                ->whereIN('trfvhead.rrfnum',[$JvDvBodyHeadData->rrfnumber])
                ->where('trfvhead.remarks','!=','PCV')
                ->where('cancelled',0)
                ->where('jvnum','>',0)
                ->get();
                if (!empty($getJvNums)) {
                    foreach ($getJvNums as $jvNum) {
                        $getJvBody = JvBody::selectRaw("acctcode,acctname,gross,debit,credit,paidto,tin,details")
                        ->where('brcode',$request->brcode)
                        ->where('jvnum',$jvNum->alno)
                        ->whereIN('acctcode',[$inputTaxCode,'01215'])
                        ->get();
                        if (!empty($getJvBody)) {
                            foreach ($getJvBody as $jvBodyData) {
                                $seq_no++;
                                $src = "J2#". $JvDvBodyHeadData->jvnumber. "-". $jvNum->alno;
                                $tin = $jvBodyData->tin;
                                $payer = $jvBodyData->paidto;
                                $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin  = trim($jvBodyData->paidto);
                                    }
                                        $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                        $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                        $tin = str_replace("-","",$tin);
                                        $tin1      = substr($tin, 0, 9);
                                        $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                        $tinmust   = $tin1 . $tin2;
                                        $input = round(floatval($jvBodyData->debit), 2);
                                        $compgross = round(($input * 1.12) / 0.12, 2);
                                        $gross = $compgross - $input;
                                        $det = is_null($jvBodyData->details) ? "GOOD" : strtoupper(substr(trim($jvBodyData->details), 0, 4));
                                        $goods = 0;
                                        $capital = 0;
                                        $serv= 0;
                                        $uid = "";
                                        $addr1 = "";
                                        $addr2 ="";
                                    if ($det == "GOOD" || $det="") {
                                        $goods =$gross;
                                    }
                                    if ($det == "CAPI") {
                                        $capital = $gross;
                                    }
                                    if ($det == "SERV") {
                                        $serv = $gross;
                                    }
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                        ->where('tin',$tinmust)
                                        ->first();
                                        if (!$getAddress) {
                                            $lenme = strlen(trim($payer));
                                            if ($lenme > 0) {
                                                $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                ->orderby('uid')
                                                ->first();
                                                if ($getAddress) {
                                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid   = intval($getAddress->uid);
                                                    $tinmust   = intval($getAddress->tin);
                                                }
                                            }
                                        }else{
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                             }
                                        if ($input > 0) {
                                            $final_data[]=[
                                                "uid" => $uid,
                                                "seq_no"=>$seq_no,
                                                "recnum"=>$seq_no,
                                                "origbrcode"=>$request->brcode,
                                                "brcode"=>$request->brcode,
                                                "dvdate"=>$getDvHead->dvdate,
                                                "dvnumber"=>"",
                                                "refdoc"=>$src,
                                                "tax_month"=>$request->dateTo,
                                                "tin"=>$tinmust,
                                                "registered_name"=>$payer,
                                                "address1"=>$addr1,
                                                "address2"=>$addr2,
                                                "gtservpurchase"=>number_format($serv,2),
                                                "gtcappurchase"=>number_format($capital,2),
                                                "gtothpurchase"=>number_format($goods,2),
                                                "inputamt"=>number_format($input,2),
                                                "intTaxDv"=>0,
                                                "modified"=>1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital += $capital;
                                                $totalOtherCap +=$goods;
                                                $totalInputTax +=$input;
                                        }
                            }
                        }
                    }
                }
                // end of rfvhead data
                     $getRfvBody = RFVBody::select('trfvbody.*')
                    ->leftjoin('trfvhead',function ($join){
                        $join->on('trfvhead.brcode','=','trfvbody.brcode')
                        ->on('trfvhead.rfvnum','=','trfvbody.rfvnum');
                    })
                    ->where('trfvhead.brcode',$request->brcode)
                    ->whereIN('trfvhead.rrfnum',[$JvDvBodyHeadData->rrfnumber])
                    ->where('trfvhead.remarks','!=','PCV')
                    ->where('cancelled',0)
                    ->where('trfvbody.debit','>',0)
                    ->whereIN('acctcode',[$inputTaxCode,'01215'])
                    ->where(function($query){
                        $query->orWhereNull('jvnum')
                        ->orwhere('jvnum',0);
                    })
                    ->get();
                    if (!empty($getRfvBody)) {
                        foreach ($getRfvBody as $rfvBodyData) {
                            $seq_no++;
                            $src = "J#". $JvDvBodyHeadData->jvnumber;
                            $tin = $rfvBodyData->tin;
                            $payer = $rfvBodyData->paidto;
                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                            if (ctype_alpha($chkpayee)) {
                                $payer = $tin;
                                $tin  = trim($rfvBodyData->paidto);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $tin = str_replace("-","",$tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input = round(floatval($rfvBodyData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross = $compgross - $input;
                            $det = is_null($rfvBodyData->details) ? "GOOD" : strtoupper(substr(trim($rfvBodyData->details), 0, 4));
                            $goods = 0;
                            $capital = 0;
                            $serv= 0;
                            $uid = "";
                            $addr1 = "";
                            $addr2 ="";
                            if ($det == "GOOD" || $det="") {
                                $goods =$gross;
                            }
                            if ($det == "CAPI") {
                                $capital = $gross;
                            }
                            if ($det == "SERV") {
                                $serv = $gross;
                            }
                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                    ->where('tin',$tinmust)
                                    ->first();
                            if (!$getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress= TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                        ->orderby('uid')
                                        ->first();
                                    if ($getAddress) {
                                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid   = intval($getAddress->uid);
                                        $tinmust   = intval($getAddress->tin);
                                    }
                                }
                            }else{
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid   = intval($getAddress->uid);
                            }
                            if ($input > 0) {
                                    $final_data[]=[
                                        "uid" => $uid,
                                        "seq_no"=>$seq_no,
                                        "recnum"=>$seq_no,
                                        "origbrcode"=>$request->brcode,
                                        "brcode"=>$request->brcode,
                                        "dvdate"=>$getDvHead->dvdate,
                                        "dvnumber"=>"",
                                        "refdoc"=>$src,
                                        "tax_month"=>$request->dateTo,
                                        "tin"=>$tinmust,
                                        "registered_name"=>$payer,
                                        "address1"=>$addr1,
                                        "address2"=>$addr2,
                                        "gtservpurchase"=>number_format($serv,2),
                                        "gtcappurchase"=>number_format($capital,2),
                                        "gtothpurchase"=>number_format($goods,2),
                                        "inputamt"=>number_format($input,2),
                                        "intTaxDv"=>0,
                                        "modified"=>1,
                                        ];
                                        $totalServices += $serv;
                                        $totalCapital += $capital;
                                        $totalOtherCap +=$goods;
                                        $totalInputTax +=$input;
                            }
                        }
                    }
            }
        }
        // end of jvdvhead data
        //return $final_data;

        try {

            DB::connection('tfinance')->beginTransaction();
            InputTax::where('origbrcode',$request->brcode)
            ->where('brcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->where('modified',0)
            ->delete();
            $seq_no = 0;
            foreach ($final_data as $data) {
                $seq_no++;
                InputTax::create([
                        "uid" => $data['uid'],
                        "seq_no"=>$seq_no,
                        "recnum"=>$seq_no,
                        "origbrcode"=>$request->brcode,
                        "brcode"=>$request->brcode,
                        "dvdate"=>$data['dvdate'],
                        "dvnumber"=>$data['dvnumber'],
                        "refdoc"=>$data['refdoc'],
                        "tax_month"=>$request->dateTo,
                        "tin"=>$data['tin'],
                        "registered_name"=>$data['registered_name'],
                        "address1"=>$data['address1'],
                        "address2"=>$data['address2'],
                        "gtservpurchase"=>intval($data['gtservpurchase']),
                        "gtcappurchase"=>intval($data['gtcappurchase']),
                        "gtothpurchase"=>intval($data['gtothpurchase']),
                        "inputamt"=>intval($data['inputamt']),
                        "modified"=>1,
                ]);
            }

            InputTax::where('origbrcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->update([
            "seq_no"=>0,
            "recnum"=>0
            ]);
            $seq_no = 0;
            $getAllInputTax = InputTax::selectRaw("dvnumber,refdoc,tin,inputamt,seq_no,uid")
            ->where('brcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->orderby('dvdate')
            ->orderby('dvnumber')
            ->orderby('refdoc')
            ->orderby('tin')
            ->get();

            foreach ($getAllInputTax as $inputData) {
                if ($inputData->inputamt > 0 && $inputData->seq_no == 0) {
                   $seq_no++;
                    InputTax::where('brcode',$request->brcode)
                    ->where('tax_month',$request->dateTo)
                    ->where('dvnumber',$inputData->dvnumber)
                    ->where('refdoc',$inputData->refdoc)
                    ->where('tin',$inputData->tin)
                    ->where('inputamt',$inputData->inputamt)
                    ->where('uid',$inputData->uid)
                    ->update([
                        "seq_no"=>$seq_no,
                        "recnum"=>$seq_no,
                    ]);
                }
            }
            $getAllInputTax = InputTax::selectRaw("dvnumber,refdoc,tin,inputamt,seq_no,uid")
            ->where('brcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->orderby('dvdate')
            ->orderby('dvnumber')
            ->orderby('refdoc')
            ->orderby('tin')
            ->get();
            foreach ($getAllInputTax as $inputData) {
                if ($inputData->inputamt == 0 && $inputData->seq_no == 0) {
                   $seq_no++;
                    InputTax::where('brcode',$request->brcode)
                    ->where('tax_month',$request->dateTo)
                    ->where('dvnumber',$inputData->dvnumber)
                    ->where('refdoc',$inputData->refdoc)
                    ->where('tin',$inputData->tin)
                    ->where('inputamt',$inputData->inputamt)
                    ->where('uid',$inputData->uid)
                    ->update([
                        "seq_no"=>$seq_no,
                        "recnum"=>$seq_no,
                    ]);
                }
            }

            $getInputDvnumbers = InputTax::selectRaw("DISTINCT dvnumber,brcode")
            ->where('origbrcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->orderby('dvnumber')
            ->get();

            foreach ($getInputDvnumbers as $intDvNum) {
                $getSumDebitDv = DVBody::selectRaw("SUM(debit) as total")
                ->where('brcode',$request->brcode)
                ->whereIN('acctcode',[$inputTaxCode,'01215'])
                ->where('dvnumber',$intDvNum->dvnumber)
                ->first();
                $dvtotal = is_null($getSumDebitDv->total) || !$getSumDebitDv ? 0 : $getSumDebitDv->total;

                $getSumDebitJv = JvDvBody::selectRaw("SUM(debit) as total")
                ->where('brcode',$request->brcode)
                ->whereIN('acctcode',[$inputTaxCode,'01215'])
                ->whereIn('jvnumber', function ($subQuery) use ($request,$intDvNum) {
                                    $subQuery->select(DB::connection('tfinance')->raw('DISTINCT jvnumber'))
                            ->from(DB::connection('tfinance')->getTablePrefix() . 'tdvhead')
                            ->where('brcode',$request->brcode)
                            ->where('dvnumber',$intDvNum->dvnumber)
                            ->where('cancelled',0)
                            ->whereRaw("LEFT(jvnumber, ?) = ?", ['2', '20']);
                })
                ->first();

                $jvtotal = is_null($getSumDebitJv->total) || !$getSumDebitJv ? 0 : $getSumDebitJv->total;

                InputTax::where('origbrcode',$request->brcode)
                ->where('dvnumber',$intDvNum->dvnumber)
                ->where('tax_month',$request->dateTo)
                ->update([
                    "dvtotal"=>$dvtotal,
                    "jvtotal"=>$jvtotal,
                    "modified"=>1
                ]);
            }

            InputTax::where('origbrcode',$request->brcode)
            ->where('tax_month',$request->dateTo)
            ->update([
                "modified"=>1
            ]);

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Input Tax extracted successfully','Rows'=>$final_data]);
       } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }


     }

     public function saveInputTax(Request $request)
     {
         try {

            $checkPosting = InputTax::select('posted')
            ->where('tax_month',$request->dateTo)
            ->where('brcode',$request->brcode)
            ->first();

            if ($checkPosting->posted == 1) {
                return response()->json(['message'=>'Listing already posted for this month','Posted'=>1]);
            }
            DB::connection('tfinance')->beginTransaction();
            $data = $request->data;
            $chunks = (array_chunk($data, 1000));

              foreach ($chunks[0] as $chunk) {
                InputTax::updateOrCreate(
                      ['uid' => $chunk['uid']],
                    [
                    "seq_no"=>$chunk['seq_no'],
                    "recnum"=>$chunk['seq_no'],
                    "origbrcode"=>$chunk['brcode'],
                    "brcode"=>$chunk['brcode'],
                    "dvdate"=>$chunk['dvdate'],
                    "dvnumber"=>$chunk['dvnumber'],
                    "refdoc"=>$chunk['refdoc'],
                    "tax_month"=>$chunk['tax_month'],
                    "tin"=>$chunk['tin'],
                    "registered_name"=>$chunk['registered_name'],
                    "address1"=>$chunk['address1'],
                    "address2"=>$chunk['address2'],
                    "gtservpurchase"=>(float) str_replace(',', '', $chunk['gtservpurchase']),
                    "gtcappurchase"=>(float) str_replace(',', '', $chunk['gtcappurchase']),
                    "gtothpurchase"=>(float) str_replace(',', '', $chunk['gtothpurchase']),
                    "inputamt"=>(float) str_replace(',', '', $chunk['inputamt']),
                    "modified"=>1,
                    ]
                );
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Input Tax saved successfully','Posted'=>0]);
          } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
     }
}