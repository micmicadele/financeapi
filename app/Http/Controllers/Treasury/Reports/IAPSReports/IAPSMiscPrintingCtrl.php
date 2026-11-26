<?php

namespace App\Http\Controllers\Treasury\Reports\IAPSReports;


use App\Http\Controllers\Controller;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\InputTax;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\WTax;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\PISAdvancesHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSMiscPrintingCtrl extends Controller
{
    public function debitcreditMemoPrint(Request $request)
    {
        $final_data = [];
        $getDmCm    = DMCMHead::selectRaw("tDmCmHead.dmcm_no,TransDate,FirstDueDate,memoType,name,empid,reference,remarks,sd,AdvNumber,particulars,(debit-credit) as amt, monthly_due")
            ->leftjoin('tDmCmBody', function ($join) {
                $join->on('tDmCmHead.BrCode', '=', 'tDmCmBody.BrCode')
                    ->on('tDmCmHead.dmcm_no', '=', 'tDmCmBody.dmcm_no');
            })
            ->where('tDmCmHead.BrCode', $request->brcode)
            ->whereBetween('TransDate', [$request->dateFrom, $request->dateTo])
            ->where('status', '<', 2)
            ->orderby('tDmCmHead.dmcm_no')
            ->get();

        if (count($getDmCm) == 0) {
            return response()->json(['message' => 'No Record Found', 'Rows' => [], 'success' => false]);
        }

        foreach ($getDmCm as $dmcmData) {
            $getMemoBal = PISAdvancesHist::select(DB::raw("advbal-advdue as memo_bal"))
                ->where('empid', $dmcmData->empid)
                ->where('AdvId', $dmcmData->AdvNumber)
                ->orderby('AdvNumber', 'desc')
                ->first();

            $memo_bal = ! $getMemoBal || is_null($getMemoBal->memo_bal) ? 0 : $getMemoBal->memo_bal;

            if ($dmcmData->sd == 0) {
                $dmcmData->FirstDueDate = $dmcmData->monthly_due = "";
            }
            $final_data[] = [
                "dmcm_no"      => $dmcmData->dmcm_no,
                "transdate"    => $dmcmData->TransDate,
                "memotype"     => $dmcmData->memoType,
                "name"         => $dmcmData->name,
                "reference"    => $dmcmData->reference,
                "remarks"      => $dmcmData->remarks,
                "firstduedate" => $dmcmData->FirstDueDate,
                "sd"           => $dmcmData->sd == 0 ? "NO" : "YES",
                "advnumber"    => $dmcmData->AdvNumber,
                "particulars"  => $dmcmData->particulars,
                "amt"          => $dmcmData->amt,
                "monthly_due"  => $dmcmData->monthly_due,
                "memo_bal"     => $memo_bal,
            ];
        }

        $branch = LBBranch::select('BrLoc', 'Add1')
            ->where('BrCode', $request->brcode)->first();
        $header = [
            'title'          => "DEBIT / CREDIT MEMO",
            'branch_name'    => ! $branch ? '' : $branch->BrLoc,
            'branch_address' => ! $branch ? '' : $branch->Add1,
            'month'          => Carbon::parse($request->dateFrom)->format("F"),
            'year'           => Carbon::parse($request->dateFrom)->format("Y"),
            'period'         => Carbon::parse($request->dateFrom)->format('Y-m-d') . ' to ' . Carbon::parse($request->dateTo)->format('Y-m-d'),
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

    public function csvDMCM(Request $request)
    {
        $final_data = [];
        $getDmCm    = DMCMHead::selectRaw("tDmCmHead.dmcm_no,TransDate,FirstDueDate,memoType,name,empid,reference,remarks,sd,AdvNumber,particulars,(debit-credit) as amt, monthly_due")
            ->leftjoin('tDmCmBody', function ($join) {
                $join->on('tDmCmHead.BrCode', '=', 'tDmCmBody.BrCode')
                    ->on('tDmCmHead.dmcm_no', '=', 'tDmCmBody.dmcm_no');
            })
            ->where('tDmCmHead.BrCode', $request->brcode)
            ->whereBetween('TransDate', [$request->dateFrom, $request->dateTo])
            ->where('status', '<', 2)
            ->orderby('tDmCmHead.dmcm_no')
            ->get();

        if (count($getDmCm) == 0) {
            return response()->json(['message' => 'No Record Found', 'Rows' => [], 'success' => false]);
        }

        foreach ($getDmCm as $dmcmData) {
            $getMemoBal = PISAdvancesHist::select(DB::raw("advbal-advdue as memo_bal"))
                ->where('empid', $dmcmData->empid)
                ->where('AdvId', $dmcmData->AdvNumber)
                ->orderby('AdvNumber', 'desc')
                ->first();

            $memo_bal = ! $getMemoBal || is_null($getMemoBal->memo_bal) ? 0 : $getMemoBal->memo_bal;

            if ($dmcmData->sd == 0) {
                $dmcmData->FirstDueDate = $dmcmData->monthly_due = "";
            }
            $final_data[] = [
                "dmcm_no"      => $dmcmData->dmcm_no,
                "transdate"    => $dmcmData->TransDate,
                "memotype"     => $dmcmData->memoType,
                "name"         => $dmcmData->name,
                "reference"    => $dmcmData->reference,
                "remarks"      => $dmcmData->remarks,
                "firstduedate" => $dmcmData->FirstDueDate,
                "sd"           => $dmcmData->sd == 0 ? "NO" : "YES",
                "advnumber"    => $dmcmData->AdvNumber,
                "particulars"  => $dmcmData->particulars,
                "amt"          => $dmcmData->amt,
                "monthly_due"  => $dmcmData->monthly_due,
                "memo_bal"     => $memo_bal,
            ];
        }
        return response()->json(['message' => 'Record Found', 'Rows' => $final_data, 'success' => true]);
    }

    public function printInputTax(Request $request)
    {
        set_time_limit(0);
        $totalServices = 0;
        $totalCapital  = 0;
        $totalOtherCap = 0;
        $totalInputTax = 0;
        $totalInputDv  = 0;
        $getInputTax   = InputTax::select('*')
            ->where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->orderby('dvdate')
            ->orderby('dvnumber')
            ->orderby('refdoc')
            ->orderby('tin')
            ->get();
        $seq_no = 0;
        if (count($getInputTax) > 0) {
            foreach ($getInputTax as $input) {
                $seq_no++;
                InputTax::where('brcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where('uid', $input->uid)
                    ->update([
                        "seq_no" => $seq_no,
                    ]);
            }
        }

        $final_data = [];

        $getAllInputTax = InputTax::where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where('inputamt', '!=', 0)
            ->orderby('seq_no')
            ->orderby('dvnumber')
            ->get();

        if (count($getAllInputTax) == 0) {
            return response()->json(['message' => 'No Record Found! Extract first and save', 'Rows' => [], 'success' => false]);
        }
        foreach ($getAllInputTax as $inputData) {
            $registered_name = $inputData->registered_name;
            $address1        = $inputData->address1;
            $address2        = $inputData->address2;
            $services        = $inputData->gtservpurchase;
            $capitalgoods    = $inputData->gtcappurchase;
            $othergoods      = $inputData->gtothpurchase;
            $intTax          = $inputData->inputamt;
            $intTaxDv        = 0;

            $nextDvNumber = $getAllInputTax->where('seq_no', $inputData->seq_no + 1)->pluck('dvnumber')->first();
            if ($inputData->dvnumber != $nextDvNumber) {
                $intTaxDv = $inputData->dvtotal + $inputData->jvtotal;
            }

            $getTaxPayer = TaxPayers::selectRaw("uid,RegName,Address1,Address2")
                ->where("TIN", $inputData->tin)
                ->first();
            if ($getTaxPayer) {
                $explodedRegName = explode("[", $getTaxPayer->RegName);
                $disRegName      = $explodedRegName[0];
                if ($inputData->registered_name != $disRegName || $address1 != $getTaxPayer->Address1 || $address2 != $getTaxPayer->Address2) {
                    InputTax::where('TIN', $inputData->tin)
                        ->update([
                            "tinuid"          => $getTaxPayer->uid,
                            "registered_name" => $disRegName,
                            "address1"        => $getTaxPayer->Address1,
                            "address2"        => $getTaxPayer->Address2,
                        ]);
                    $registered_name = $disRegName;
                    $address1        = $getTaxPayer->Address1;
                    $address2        = $getTaxPayer->Address2;
                }
            }
            $final_data[] = [
                "uid"             => $inputData->uid,
                "seq_no"          => $inputData->seq_no,
                "recnum"          => $inputData->seq_no,
                "origbrcode"      => $inputData->brcode,
                "brcode"          => $inputData->brcode,
                "dvdate"          => $inputData->dvdate,
                "dvnumber"        => $inputData->dvnumber,
                "refdoc"          => $inputData->refdoc,
                "tax_month"       => $inputData->tax_month,
                "tin"             => $inputData->tin,
                "registered_name" => $registered_name,
                "address1"        => $address1,
                "address2"        => $address2,
                "gtservpurchase"  => number_format($services, 2),
                "gtcappurchase"   => number_format($capitalgoods, 2),
                "gtothpurchase"   => number_format($othergoods, 2),
                "inputamt"        => number_format($intTax, 2),
                "intTaxDv"        => number_format($intTaxDv, 2),
                "modified"        => 1,
            ];
            $totalServices += $services;
            $totalCapital  += $capitalgoods;
            $totalOtherCap += $othergoods;
            $totalInputTax += $intTax;
            $totalInputDv  += $intTaxDv;
        }

        $branch = LBBranch::select('BrLoc', 'Add1')
            ->where('BrCode', $request->brcode)->first();
        $header = [
            'title'          => "DEBIT / CREDIT MEMO",
            'branch_name'    => ! $branch ? '' : $branch->BrLoc,
            'branch_address' => ! $branch ? '' : $branch->Add1,
            'month'          => Carbon::parse($request->dateFrom)->format("F"),
            'year'           => Carbon::parse($request->dateFrom)->format("Y"),
            'period'         => Carbon::parse($request->dateFrom)->format('Y-m-d') . ' to ' . Carbon::parse($request->dateTo)->format('Y-m-d'),
        ];

        $footer['draft']          = 'Run Date: ';
        $footer['print_name']     = "INPUT TAX PROOFLIST";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.ITPPrinting',
            ['header' => $header, 'body' => $final_data, 'TotalServices' => $totalServices, 'TotalCapital' => $totalCapital, 'TotalOtherCap' => $totalOtherCap, 'TotalInputTax' => $totalInputTax, 'TotalInputDv' => $totalInputDv, 'footer' => $footer]
        )->setPaper('legal', 'landscape');
        return $pdf->stream('cfrprint' . $request->dateFrom . ' - ' . $request->dateTo . ".pdf");
        // return response()->json(["Rows" => $final_data, 'Services' => number_format($totalServices, 2), 'Capital' => number_format($totalCapital, 2), 'OtherCap' => number_format($totalOtherCap, 2), 'InputTax' => number_format($totalInputTax, 2), "message" => "Record found!", 'success' => true]);
    }

    public function csvInputTax(Request $request)
    {
        set_time_limit(0);
        $totalServices = 0;
        $totalCapital  = 0;
        $totalOtherCap = 0;
        $totalInputTax = 0;
        $totalInputDv  = 0;
        $getInputTax   = InputTax::select('*')
            ->where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->orderby('dvdate')
            ->orderby('dvnumber')
            ->orderby('refdoc')
            ->orderby('tin')
            ->get();
        $seq_no = 0;
        if (count($getInputTax) > 0) {
            foreach ($getInputTax as $input) {
                $seq_no++;
                InputTax::where('brcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where('uid', $input->uid)
                    ->update([
                        "seq_no" => $seq_no,
                    ]);
            }
        }

        $final_data = [];

        $getAllInputTax = InputTax::where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where('inputamt', '!=', 0)
            ->orderby('seq_no')
            ->orderby('dvnumber')
            ->get();

        if (count($getAllInputTax) == 0) {
            return response()->json(['message' => 'No Record Found! Extract first and save', 'Rows' => [], 'success' => false]);
        }
        foreach ($getAllInputTax as $inputData) {
            $registered_name = $inputData->registered_name;
            $address1        = $inputData->address1;
            $address2        = $inputData->address2;
            $services        = $inputData->gtservpurchase;
            $capitalgoods    = $inputData->gtcappurchase;
            $othergoods      = $inputData->gtothpurchase;
            $intTax          = $inputData->inputamt;
            $intTaxDv        = 0;

            $nextDvNumber = $getAllInputTax->where('seq_no', $inputData->seq_no + 1)->pluck('dvnumber')->first();
            if ($inputData->dvnumber != $nextDvNumber) {
                $intTaxDv = $inputData->dvtotal + $inputData->jvtotal;
            }

            $getTaxPayer = TaxPayers::selectRaw("uid,RegName,Address1,Address2")
                ->where("TIN", $inputData->tin)
                ->first();
            if ($getTaxPayer) {
                $explodedRegName = explode("[", $getTaxPayer->RegName);
                $disRegName      = $explodedRegName[0];
                if ($inputData->registered_name != $disRegName || $address1 != $getTaxPayer->Address1 || $address2 != $getTaxPayer->Address2) {
                    InputTax::where('TIN', $inputData->tin)
                        ->update([
                            "tinuid"          => $getTaxPayer->uid,
                            "registered_name" => $disRegName,
                            "address1"        => $getTaxPayer->Address1,
                            "address2"        => $getTaxPayer->Address2,
                        ]);
                    $registered_name = $disRegName;
                    $address1        = $getTaxPayer->Address1;
                    $address2        = $getTaxPayer->Address2;
                }
            }
            $final_data[] = [
                "uid"          => $inputData->uid,
                "Seq"          => $inputData->seq_no,
                "recnum"       => $inputData->seq_no,
                "origbrcode"   => $inputData->brcode,
                "Br"           => $inputData->brcode,
                "DvDate"       => $inputData->dvdate,
                "DvNo"         => $inputData->dvnumber,
                "RefDoc"       => $inputData->refdoc,
                "tax_month"    => $inputData->tax_month,
                "Tin"          => $inputData->tin,
                "RegName"      => $registered_name,
                "Add1"         => $address1,
                "Add2"         => $address2,
                "Services"     => number_format($services, 2),
                "Capital"      => number_format($capitalgoods, 2),
                "OtherCapital" => number_format($othergoods, 2),
                "IntTax"       => number_format($intTax, 2),
                "IntTaxDv"     => number_format($intTaxDv, 2),
                "modified"     => 1,
            ];
            $totalServices += $services;
            $totalCapital  += $capitalgoods;
            $totalOtherCap += $othergoods;
            $totalInputTax += $intTax;
            $totalInputDv  += $intTaxDv;
        }
        return response()->json(['message' => 'Record Found', 'Rows' => $final_data, 'success' => true]);
    }

    public function printWTax(Request $request)
    {
        set_time_limit(0);
        $final_data = [];
        $totalGross = 0;
        $totalWtax  = 0;
        $seq_no     = 0;
        $company    = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();

        $getWtax = WTax::where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where('taxamt', '!=', 0)
            ->orderby('seq_no')
            ->get();

        if (count($getWtax) == 0) {
            return response()->json(['message' => 'No Record Found! Extract first and save', 'Rows' => [], 'success' => false]);
        }

        foreach ($getWtax as $wTax) {

            $cnArr             = is_null($wTax->contnumber) || $wTax->contnumber == "" ? 0 : explode('-', $wTax->contnumber);
            $cndisp1           = $cnArr == 0 ? "" : intval(substr(trim($cnArr[1]), 0, 7));
            $data['uid']       = $wTax->tinuid;
            $data['Seq']       = $wTax->seq_no;
            $data['ContNo']    = $cndisp1;
            $data['DvNo']      = is_null($wTax->dvnumber) ? "" : $wTax->dvnumber;
            $data['RefDoc']    = $wTax->refdoc;
            $data['Br']        = $wTax->brcode;
            $data['Tin']       = $wTax->tin;
            $data['RegName']   = $wTax->registered_name;
            $data['Add1']      = $wTax->address1;
            $data['Add2']      = $wTax->address2;
            $data['Gross']     = is_null($wTax->grossamt) || $wTax->grossamt == 0 ? "" : number_format($wTax->grossamt, 2);
            $data['TaxCode']   = strtoupper($wTax->taxcode);
            $data['TaxRate']   = is_null($wTax->taxrate) || $wTax->taxrate == 0 ? "" : $wTax->taxrate;
            $data['TaxAmount'] = is_null($wTax->taxamt) || $wTax->taxamt == 0 ? "" : number_format($wTax->taxamt, 2);
            $data['isDeleted'] = 0;

            $totalGross += $wTax->grossamt;
            $totalWtax  += $wTax->taxamt;

            $getTaxPayer = TaxPayers::select('uid', 'RegName', 'Address1', 'Address1', 'Address2')
                ->where('TIN', $wTax->tin)
                ->first();
            if ($getTaxPayer) {
                $data['uid'] = $getTaxPayer->uid;
                $xregName    = strtoupper(trim($getTaxPayer->RegName));
                $arrReg      = explode('[', $xregName);
                $disRegName  = trim($arrReg[0]);
                $disAddress1 = trim($getTaxPayer->Address1);
                $disAddress2 = trim($getTaxPayer->Address2);
                if ($data['RegName'] != $disRegName || $data['Add1'] != $disAddress1 || $data['Add2'] != $disAddress2) {
                    WTax::where('tin', $data['Tin'])
                        ->update([
                            'tinuid'          => $getTaxPayer->uid,
                            'registered_name' => $disRegName,
                            'address1'        => $disAddress1,
                            'address2'        => $disAddress2,
                        ]);
                    $data['RegName'] = $disRegName;
                    $data['Add1']    = $disAddress1;
                    $data['Add2']    = $disAddress2;
                }
            }
            $final_data[] = $data;
        }
        $branch = LBBranch::select('BrLoc', 'Add1')
            ->where('BrCode', $request->brcode)->first();
        $header = [
            'title'          => "DEBIT / CREDIT MEMO",
            'branch_name'    => ! $branch ? '' : $branch->BrLoc,
            'branch_address' => ! $branch ? '' : $branch->Add1,
            'month'          => Carbon::parse($request->dateFrom)->format("F"),
            'year'           => Carbon::parse($request->dateFrom)->format("Y"),
            'period'         => Carbon::parse($request->dateFrom)->format('Y-m-d') . ' to ' . Carbon::parse($request->dateTo)->format('Y-m-d'),
        ];

        $footer['draft']           = 'Run Date: ';
        $footer['print_name']      = "W/TAX PROOFLIST";
        $footer['covered_period']  = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSMisc.WTPPrinting',
            ['header' => $header, 'body' => $final_data, 'TotalGross' => $totalGross, 'TotalWtax' => $totalWtax, 'footer' => $footer]
        )->setPaper('legal', 'landscape');
        return $pdf->stream('cfrprint' . $request->dateFrom . ' - ' . $request->dateTo . ".pdf");
    }

    public function csvWtax(Request $request)
    {
        set_time_limit(0);
        $final_data = [];
        $totalGross = 0;
        $totalWtax  = 0;
        $seq_no     = 0;
        $company    = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();

        $getWtax = WTax::where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where('taxamt', '!=', 0)
            ->orderby('seq_no')
            ->get();

        if (count($getWtax) == 0) {
            return response()->json(['message' => 'No Record Found! Extract first and save', 'Rows' => [], 'success' => false]);
        }

        foreach ($getWtax as $wTax) {
            $cnArr             = is_null($wTax->contnumber) || $wTax->contnumber == "" ? 0 : explode('-', $wTax->contnumber);
            $cndisp1           = $cnArr == 0 ? "" : intval(substr(trim($cnArr[1]), 0, 7));
            $data['uid']       = $wTax->tinuid;
            $data['Seq']       = $wTax->seq_no;
            $data['ContNo']    = $cndisp1;
            $data['DvNo']      = is_null($wTax->dvnumber) ? "" : $wTax->dvnumber;
            $data['RefDoc']    = $wTax->refdoc;
            $data['Br']        = $wTax->brcode;
            $data['Tin']       = $wTax->tin;
            $data['RegName']   = $wTax->registered_name;
            $data['Add1']      = $wTax->address1;
            $data['Add2']      = $wTax->address2;
            $data['Gross']     = is_null($wTax->grossamt) || $wTax->grossamt == 0 ? "" : number_format($wTax->grossamt, 2);
            $data['TaxCode']   = strtoupper($wTax->taxcode);
            $data['TaxRate']   = is_null($wTax->taxrate) || $wTax->taxrate == 0 ? "" : $wTax->taxrate;
            $data['TaxAmount'] = is_null($wTax->taxamt) || $wTax->taxamt == 0 ? "" : number_format($wTax->taxamt, 2);
            $data['isDeleted'] = 0;

            $totalGross += $wTax->grossamt;
            $totalWtax  += $wTax->taxamt;

            $getTaxPayer = TaxPayers::select('uid', 'RegName', 'Address1', 'Address1', 'Address2')
                ->where('TIN', $wTax->tin)
                ->first();
            if ($getTaxPayer) {
                $data['uid'] = $getTaxPayer->uid;
                $xregName    = strtoupper(trim($getTaxPayer->RegName));
                $arrReg      = explode('[', $xregName);
                $disRegName  = trim($arrReg[0]);
                $disAddress1 = trim($getTaxPayer->Address1);
                $disAddress2 = trim($getTaxPayer->Address2);
                if ($data['RegName'] != $disRegName || $data['Add1'] != $disAddress1 || $data['Add2'] != $disAddress2) {
                    WTax::where('tin', $data['Tin'])
                        ->update([
                            'tinuid'          => $getTaxPayer->uid,
                            'registered_name' => $disRegName,
                            'address1'        => $disAddress1,
                            'address2'        => $disAddress2,
                        ]);
                    $data['RegName'] = $disRegName;
                    $data['Add1']    = $disAddress1;
                    $data['Add2']    = $disAddress2;
                }
            }
            $final_data[] = $data;
        }
        return response()->json(['message' => 'Record Found', 'Rows' => $final_data, 'success' => true]);
    }
}
