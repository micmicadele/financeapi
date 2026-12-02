<?php

namespace App\Http\Controllers\Treasury\Reports\IAPSReports;


use App\Http\Controllers\Controller;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\ArCommApplied;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\InputTax;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc\WTax;
use App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSReports\RFVHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use App\Models\Treasury\PISAdvancesHist;
use App\Models\Treasury\RegAtcs;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSMiscExtractionCtrl extends Controller
{
    public function debitcreditMemoExtract(Request $request)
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

        if (empty($getDmCm)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }

        foreach ($getDmCm as $dmcmData) {
            $getMemoBal = PISAdvancesHist::select(DB::raw("advbal-advdue as memo_bal"))
                ->where('empid', $dmcmData->empid)
                ->where('AdvId', $dmcmData->AdvNumber)
                ->orderby('AdvNumber', 'desc')
                ->first();

            $memo_bal = ! $getMemoBal || is_null($getMemoBal->memo_bal) ? 0 : $getMemoBal->memo_bal;

            $final_data[] = [
                "dmcm_no"     => $dmcmData->dmcm_no,
                "transdate"   => $dmcmData->TransDate,
                "memotype"    => $dmcmData->memoType,
                "name"        => $dmcmData->name,
                "reference"   => $dmcmData->reference,
                "amt"         => $dmcmData->amt,
                "monthly_due" => $dmcmData->monthly_due,
                "memo_bal"    => $memo_bal,
            ];
        }

        if (count($final_data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $final_data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function inputTaxProoflistExtract(Request $request)
    {
        set_time_limit(0);

        $checkInputTax = InputTax::where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where('posted', 1)
            ->first();
        if ($checkInputTax) {
            return response()->json(['message' => 'Sorry, data have been previously posted', 'Rows' => [], 'Posted' => 1, 'success' => false]);
        }
        $totalServices = 0;
        $totalCapital  = 0;
        $totalOtherCap = 0;
        $totalInputTax = 0;
        $getInputTax   = InputTax::select('*')
            ->where('brcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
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
        $getCompany = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();
        $inputTaxCode = "100 500-01";
        if ($getCompany->company == "CREMATORY" || $getCompany->company == "KIA" || $getCompany->company == "VENTURES" || $getCompany->company == "GARDEN PAWS") {
            $inputTaxCode = "100 500-04";
        }

        $getInp = $getInputTax->where('modified', 1)
            ->first();
        $final_data = [];
        if ($getInp) {
            $getAllInputTax = InputTax::where('brcode', $request->brcode)
                ->where('tax_month', $request->dateTo)
                ->where('inputamt', '!=', 0)
                ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                ->orderby('seq_no')
                ->orderby('dvnumber')
                ->get();

            if (! $getAllInputTax) {
                return response()->json(['message' => 'No Record Found', 'Rows' => [], 'success' => false]);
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
                    "tinuid"       => $inputData->tinuid,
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
                    "isDeleted"    => 0,
                    "modified"     => 1,
                ];
                $totalServices += $services;
                $totalCapital  += $capitalgoods;
                $totalOtherCap += $othergoods;
                $totalInputTax += $intTax;
            }
            return response()->json(["Rows" => $final_data, 'Services' => number_format($totalServices, 2), 'Capital' => number_format($totalCapital, 2), 'OtherCap' => number_format($totalOtherCap, 2), 'InputTax' => number_format($totalInputTax, 2), "message" => "Record found!", 'success' => true]);
        }
        $allDvNumbers = [];
        // if there is no input tax
        $getDvNumbers = DVHead::selectRaw("DISTINCT(dvnumber)")
            ->where('brcode', $request->brcode)
            ->where('cancelled', 0)
            ->whereNotNull('dvnumber')
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('dvnumber')
            ->get();

        array_push($allDvNumbers, $getDvNumbers);

        $getJvNumber = JvDvHead::selectRaw("DISTINCT(tDvHead.dvnumber)")
            ->leftjoin('tDvHead', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tDvHead.brcode')
                    ->on('tJvDvHead.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tJvDvHead.brcode', $request->brcode)
            ->whereNotNull('tDvHead.dvnumber')
            ->where('tJvDvHead.cancelled', 0)
            ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
            ->get();

        array_push($allDvNumbers, $getJvNumber);

        $dvnumbers = collect($allDvNumbers)->flatten(1)->pluck('dvnumber')->values()->toArray();
        $arrJv     = [];
        $arrDv     = [];

        for ($ix = 0; $ix < count($dvnumbers); $ix++) {
            $getDvHead = DVHead::selectRaw("dvdate,certno,rrfnumber,jvnumber,jvbrcode,remarks")
                ->where('brcode', $request->brcode)
                ->where('dvnumber', $dvnumbers[$ix])
                ->first();
            $arrDv[] = $dvnumbers[$ix];
            $dvDate  = $getDvHead->dvdate;
            $dvno    = $dvnumbers[$ix];
            $jvno    = floatval($getDvHead->jvnumber);
            if ($getDvHead->brcode != $request->brcode) {
                $jvno = 0;
            }
            if ($getDvHead->certno != "") {
                $arrCert = explode(",", $getDvHead->certno);
                foreach ($arrCert as $cert) {
                    $certnum = "";
                    if ($getDvHead->remarks == "ho" && $request->brcode == "011") {
                        $certnum = "001-" . str_pad((int)$cert, 8, '0', STR_PAD_LEFT);
                    } else {
                        $certnum = $request->brcode . "-" . str_pad((int)$cert, 8, '0', STR_PAD_LEFT);
                    }

                    $getCert = CertificationAcctEntry::where('certnumber', $certnum)
                        ->where('debit', '>', 0)
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->get();

                    if (count($getCert) == 0) {
                        $certnum = "011-" . intval($cert);
                        $getCert = CertificationAcctEntry::where('certnumber', $certnum)
                            ->where('debit', '>', 0)
                            ->whereIN('acctcode', [$inputTaxCode, '01215'])
                            ->get();
                    }
                    if (count($getCert) > 0) {
                        foreach ($getCert as $certData) {
                            $seq_no++;
                            $src      = "C#" . $cert . "-" . $certData->uid;
                            $payer    = $certData->taxpayer;
                            $tin      = $certData->tin;
                            $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));

                            if (ctype_alpha($chkpayee)) {
                                $payer = $tin;
                                $tin   = trim($certData->taxpayer);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $payer     = str_replace("xxx", "", $payer);
                            $tin       = str_replace("-", "", $tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input     = round(floatval($certData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross     = $compgross - $input;
                            $ardet     = is_null($certData->details) ? "GOOD" : strtoupper(substr(trim($certData->details), 0, 4));
                            $good      = 0;
                            $capi      = 0;
                            $serv      = 0;
                            if ($ardet == "GOOD" || $ardet == "") {
                                $good = $gross;
                            }
                            if ($ardet == "CAPI") {
                                $capi = $gross;
                            }
                            if ($ardet == "SERV") {
                                $serv = $gross;
                            }

                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid")
                                ->where('tin', $tinmust)
                                ->first();
                            $addr1 = "";
                            $addr2 = "";
                            $uid   = "";
                            if (! $getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                        ->orderby('uid')
                                        ->first();
                                    if ($getAddress) {
                                        $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid     = intval($getAddress->uid);
                                        $tinmust = intval($getAddress->tin);
                                    }
                                }
                            } else {
                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                $uid   = intval($getAddress->uid);
                            }

                            if ($input > 0) {
                                $final_data[]  = [
                                    "tinuid"       => $uid,
                                    "Seq"          => $seq_no,
                                    "recnum"       => $seq_no,
                                    "origbrcode"   => $request->brcode,
                                    "Br"           => $request->brcode,
                                    "DvDate"       => $getDvHead->dvdate,
                                    "Dvno"         => $dvnumbers[$ix],
                                    "RefDoc"       => $src,
                                    "tax_month"    => $request->dateTo,
                                    "Tin"          => $tinmust,
                                    "RegName"      => $payer,
                                    "Add1"         => $addr1,
                                    "Add2"         => $addr2,
                                    "Services"     => number_format($serv, 2),
                                    "Capital"      => number_format($capi, 2),
                                    "OtherCapital" => number_format($good, 2),
                                    "IntTax"       => number_format($input, 2),
                                    "IntTaxDv"     => 0,
                                    "modified"     => 1,
                                ];
                                $totalServices += $serv;
                                $totalCapital  += $capi;
                                $totalOtherCap += $good;
                                $totalInputTax += $input;
                            }
                        }
                        // end of cert condition
                    }
                }
            }
            if ($getDvHead->rrfnumber != "") {
                $arrF = explode(",", $getDvHead->rrfnumber);
                foreach ($arrF as $rrfnum) {
                    if ($request->brcode != "001" && $request->brcode != "011") {
                        $getRfv = RFVHead::select('rfvnum')
                            ->where('remarks', 'PCV')
                            ->where('cancelled', 0)
                            ->where('rrfnum', $rrfnum)
                            ->where('brcode', $request->brcode)
                            ->get();
                        foreach ($getRfv as $rfvnum) {
                            $rfv = intval($rfvnum);
                            if ($rfv > 0) {
                                $getPCV = PCVHead::where('rfvnum', $rfv)
                                    ->where('cancelled', 0)
                                    ->where('brcode', $request->brcode)
                                    ->orderby('pcvnum')
                                    ->get();
                                foreach ($getPCV as $pcvnum) {
                                    $src        = "P#" . $pcvnum->pcvnum . "-" . Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                    $getPCVBody = PCVBody::where('pcvnum', $pcvnum->pcvnum)
                                        ->where('debit', '>', 0)
                                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                                        ->where('brcode', $request->brcode)
                                        ->get();
                                    foreach ($getPCVBody as $pcvBody) {
                                        $seq_no++;
                                        $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                        $tin      = $pcvnum->tin;
                                        $payer    = $pcvnum->paidto;
                                        if (ctype_alpha($chkpayee)) {
                                            $payer = $tin;
                                            $tin   = trim($payer);
                                        }
                                        $paypos = stripos($payer, "[");
                                        if ($paypos > 0) {
                                            $payer = substr($payer, 0, $paypos);
                                        }
                                        $paypos = stripos($payer, "(");
                                        if ($paypos > 0) {
                                            $payer = substr($payer, 0, $paypos);
                                        }
                                        $payer     = str_replace("xxx", "", $payer);
                                        $tin       = str_replace("-", "", $tin);
                                        $tin1      = substr($tin, 0, 9);
                                        $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                        $tinmust   = $tin1 . $tin2;
                                        $input     = round(floatval($pcvBody->debit), 2);
                                        $compgross = round(($input * 1.12) / 0.12, 2);
                                        $gross     = $compgross - $input;
                                        $det       = is_null($pcvBody->details) ? "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                        $good      = 0;
                                        $capi      = 0;
                                        $serv      = 0;
                                        $addr1     = "";
                                        $addr2     = "";
                                        $uid       = "";
                                        if ($det == "GOOD" || $det == "") {
                                            $good = $gross;
                                        }
                                        if ($det == "CAPI") {
                                            $capi = $gross;
                                        }
                                        if ($det == "SERV") {
                                            $serv = $gross;
                                        }
                                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                            ->where('tin', $tinmust)
                                            ->first();
                                        if (! $getAddress) {
                                            $lenme = strlen(trim($payer));
                                            if ($lenme > 0) {
                                                $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                    ->orderby('uid')
                                                    ->first();
                                                if ($getAddress) {
                                                    $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                    $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                    $uid     = intval($getAddress->uid);
                                                    $tinmust = intval($getAddress->tin);
                                                }
                                            }
                                        } else {
                                            $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                            $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                            $uid   = intval($getAddress->uid);
                                        }
                                        if ($input > 0) {
                                            $final_data[]  = [
                                                "tinuid"       => $uid,
                                                "Seq"          => $seq_no,
                                                "recnum"       => $seq_no,
                                                "origbrcode"   => $request->brcode,
                                                "Br"           => $request->brcode,
                                                "DvDate"       => $getDvHead->dvdate,
                                                "DvNo"         => $dvnumbers[$ix],
                                                "RefDoc"       => $src,
                                                "tax_month"    => $request->dateTo,
                                                "Tin"          => $tinmust,
                                                "RegName"      => $payer,
                                                "Add1"         => $addr1,
                                                "Add2"         => $addr2,
                                                "Services"     => number_format($serv, 2),
                                                "Capital"      => number_format($capi, 2),
                                                "OtherCapital" => number_format($good, 2),
                                                "IntTax"       => number_format($input, 2),
                                                "intTaxDv"     => 0,
                                                "modified"     => 1,
                                            ];
                                            $totalServices += $serv;
                                            $totalCapital  += $capi;
                                            $totalOtherCap += $good;
                                            $totalInputTax += $input;
                                        }
                                    }
                                }
                            }
                        }
                    } else {
                        $getPCV = PCVHead::where('rrfnum', $rrfnum)
                            ->where('cancelled', 0)
                            ->where('brcode', $request->brcode)
                            ->orderby('pcvnum')
                            ->get();
                        if (count($getPCV) > 0) {
                            foreach ($getPCV as $pcvnum) {
                                $src        = "P#" . $pcvnum->pcvnum . "-" . Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                $getPCVBody = PCVBody::where('pcvnum', $pcvnum->pcvnum)
                                    ->where('debit', '>', 0)
                                    ->whereIN('acctcode', [$inputTaxCode, '01215'])
                                    ->where('brcode', $request->brcode)
                                    ->get();
                                foreach ($getPCVBody as $pcvBody) {
                                    $seq_no++;
                                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                    $tin      = $pcvnum->tin;
                                    $payer    = $pcvnum->paidto;
                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin   = trim($payer);
                                    }
                                    $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $payer     = str_replace("xxx", "", $payer);
                                    $tin       = str_replace("-", "", $tin);
                                    $tin1      = substr($tin, 0, 9);
                                    $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                    $tinmust   = $tin1 . $tin2;
                                    $input     = round(floatval($pcvBody->debit), 2);
                                    $compgross = round(($input * 1.12) / 0.12, 2);
                                    $gross     = $compgross - $input;
                                    $det       = is_null($pcvBody->details) ? "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                    $good      = 0;
                                    $capi      = 0;
                                    $serv      = 0;
                                    $addr1     = "";
                                    $addr2     = "";
                                    $uid       = "";
                                    if ($det == "GOOD" || $det == "") {
                                        $good = $gross;
                                    }
                                    if ($det == "CAPI") {
                                        $capi = $gross;
                                    }
                                    if ($det == "SERV") {
                                        $serv = $gross;
                                    }
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                        ->where('tin', $tinmust)
                                        ->first();
                                    if (! $getAddress) {
                                        $lenme = strlen(trim($payer));
                                        if ($lenme > 0) {
                                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                ->orderby('uid')
                                                ->first();
                                            if ($getAddress) {
                                                $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid     = intval($getAddress->uid);
                                                $tinmust = intval($getAddress->tin);
                                            }
                                        }
                                    } else {
                                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid   = intval($getAddress->uid);
                                    }
                                    if ($input > 0) {
                                        $final_data[]  = [
                                            "tinuid"       => $uid,
                                            "Seq"          => $seq_no,
                                            "recnum"       => $seq_no,
                                            "origbrcode"   => $request->brcode,
                                            "Br"           => $request->brcode,
                                            "DvDate"       => $getDvHead->dvdate,
                                            "DvNo"         => $dvnumbers[$ix],
                                            "RefDoc"       => $src,
                                            "tax_month"    => $request->dateTo,
                                            "Tin"          => $tinmust,
                                            "RegName"      => $payer,
                                            "Add1"         => $addr1,
                                            "Add2"         => $addr2,
                                            "Services"     => number_format($serv, 2),
                                            "Capital"      => number_format($capi, 2),
                                            "OtherCapital" => number_format($good, 2),
                                            "IntTax"       => number_format($input, 2),
                                            "intTaxDv"     => 0,
                                            "modified"     => 1,
                                        ];
                                        $totalServices += $serv;
                                        $totalCapital  += $capi;
                                        $totalOtherCap += $good;
                                        $totalInputTax += $input;
                                    }
                                }
                            }
                        } else {
                            $getRfv = RFVHead::selectRaw("RTRIM(rfvnum) as rfvnum")
                                ->where('remarks', 'PCV')
                                ->where('cancelled', 0)
                                ->where('rrfnum', $rrfnum)
                                ->where('brcode', $request->brcode)
                                ->get();
                            foreach ($getRfv as $rfvData) {
                                $rfv = intval($rfvData->rfvnum);
                                if ($rfv > 0) {
                                    $getPCV = PCVHead::where('rfvnum', $rfv)
                                        ->where('cancelled', 0)
                                        ->where('brcode', $request->brcode)
                                        ->orderby('pcvnum')
                                        ->get();
                                    foreach ($getPCV as $pcvnum) {
                                        $src        = "P#" . $pcvnum->pcvnum . "-" . Carbon::parse($pcvnum->pcvdate)->format('n-j');
                                        $getPCVBody = PCVBody::where('pcvnum', $pcvnum->pcvnum)
                                            ->where('debit', '>', 0)
                                            ->whereIN('acctcode', [$inputTaxCode, '01215'])
                                            ->where('brcode', $request->brcode)
                                            ->get();
                                        foreach ($getPCVBody as $pcvBody) {
                                            $seq_no++;
                                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $pcvnum->tin), 0, 3));
                                            $tin      = $pcvnum->tin;
                                            $payer    = $pcvnum->paidto;
                                            if (ctype_alpha($chkpayee)) {
                                                $payer = $tin;
                                                $tin   = trim($payer);
                                            }
                                            $paypos = stripos($payer, "[");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                            $paypos = stripos($payer, "(");
                                            if ($paypos > 0) {
                                                $payer = substr($payer, 0, $paypos);
                                            }
                                            $payer     = str_replace("xxx", "", $payer);
                                            $tin       = str_replace("-", "", $tin);
                                            $tin1      = substr($tin, 0, 9);
                                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                            $tinmust   = $tin1 . $tin2;
                                            $input     = round(floatval($pcvBody->debit), 2);
                                            $compgross = round(($input * 1.12) / 0.12, 2);
                                            $gross     = $compgross - $input;
                                            $det       = is_null($pcvBody->details) ? "GOOD" : strtoupper(substr(trim($pcvBody->details), 0, 4));
                                            $good      = 0;
                                            $capi      = 0;
                                            $serv      = 0;
                                            $addr1     = "";
                                            $addr2     = "";
                                            $uid       = "";
                                            if ($det == "GOOD" || $det == "") {
                                                $good = $gross;
                                            }
                                            if ($det == "CAPI") {
                                                $capi = $gross;
                                            }
                                            if ($det == "SERV") {
                                                $serv = $gross;
                                            }
                                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                                ->where('tin', $tinmust)
                                                ->first();
                                            if (! $getAddress) {
                                                $lenme = strlen(trim($payer));
                                                if ($lenme > 0) {
                                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                                        ->orderby('uid')
                                                        ->first();
                                                    if ($getAddress) {
                                                        $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                        $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                        $uid     = intval($getAddress->uid);
                                                        $tinmust = intval($getAddress->tin);
                                                    }
                                                }
                                            } else {
                                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid   = intval($getAddress->uid);
                                            }
                                            if ($input > 0) {
                                                $final_data[]  = [
                                                    "tinuid"       => $uid,
                                                    "Seq"          => $seq_no,
                                                    "recnum"       => $seq_no,
                                                    "origbrcode"   => $request->brcode,
                                                    "Br"           => $request->brcode,
                                                    "DvDate"       => $getDvHead->dvdate,
                                                    "DvNo"         => $dvnumbers[$ix],
                                                    "RefDoc"       => $src,
                                                    "tax_month"    => $request->dateTo,
                                                    "Tin"          => $tinmust,
                                                    "RegName"      => $payer,
                                                    "Add1"         => $addr1,
                                                    "Add2"         => $addr2,
                                                    "Services"     => number_format($serv, 2),
                                                    "Capital"      => number_format($capi, 2),
                                                    "OtherCapital" => number_format($good, 2),
                                                    "IntTax"       => number_format($input, 2),
                                                    "IntTaxDv"     => 0,
                                                    "modified"     => 1,
                                                ];
                                                $totalServices += $serv;
                                                $totalCapital  += $capi;
                                                $totalOtherCap += $good;
                                                $totalInputTax += $input;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // after if in brcode
                    $getRfvHeads = RFVHead::select('trfvbody.*', 'trfvhead.rfvdate')
                        ->leftjoin('trfvbody', function ($join) {
                            $join->on('trfvhead.brcode', '=', 'trfvbody.brcode')
                                ->on('trfvhead.rfvnum', '=', 'trfvbody.rfvnum');
                        })
                        ->where('trfvhead.brcode', $request->brcode)
                        ->where('trfvhead.rrfnum', $rrfnum)
                        ->where('trfvhead.remarks', '<>', 'PCV')
                        ->where('cancelled', 0)
                        ->where('trfvbody.debit', '>', 0)
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->where(function ($query) {
                            $query->orwhereNULL("jvnum")
                                ->orWhere("jvnum", 0);
                        })
                        ->get();
                    if (count($getRfvHeads) > 0) {
                        foreach ($getRfvHeads as $rfvData) {
                            $seq_no++;
                            $src      = "R1#" . $rfvData->rfvnum . "-" . Carbon::parse($rfvData->rfvdate)->format('n-j');
                            $tin      = $rfvData->tin;
                            $payer    = $rfvData->paidto;
                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                            if (ctype_alpha($chkpayee)) {
                                $payer = $tin;
                                $tin   = trim($rfvData->paidto);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $tin       = str_replace("-", "", $tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input     = round(floatval($rfvData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross     = $compgross - $input;
                            $det       = is_null($rfvData->details) ? "GOOD" : strtoupper(substr(trim($rfvData->details), 0, 4));
                            $goods     = 0;
                            $capital   = 0;
                            $serv      = 0;
                            $uid       = "";
                            $addr1     = "";
                            $addr2     = "";
                            if ($det == "GOOD" || $det = "") {
                                $goods = $gross;
                            }
                            if ($det == "CAPI") {
                                $capital = $gross;
                            }
                            if ($det == "SERV") {
                                $serv = $gross;
                            }
                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                ->where('tin', $tinmust)
                                ->first();
                            if (! $getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                        ->orderby('uid')
                                        ->first();
                                    if ($getAddress) {
                                        $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid     = intval($getAddress->uid);
                                        $tinmust = intval($getAddress->tin);
                                    }
                                }
                            } else {
                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                $uid   = intval($getAddress->uid);
                            }
                            if ($input > 0) {
                                $final_data[]  = [
                                    "tinuid"       => $uid,
                                    "Seq"          => $seq_no,
                                    "recnum"       => $seq_no,
                                    "origbrcode"   => $request->brcode,
                                    "Br"           => $request->brcode,
                                    "DvDate"       => $getDvHead->dvdate,
                                    "DvNo"         => $dvnumbers[$ix],
                                    "RefDoc"       => $src,
                                    "tax_month"    => $request->dateTo,
                                    "Tin"          => $tinmust,
                                    "RegName"      => $payer,
                                    "Add1"         => $addr1,
                                    "Add2"         => $addr2,
                                    "Services"     => number_format($serv, 2),
                                    "Capital"      => number_format($capital, 2),
                                    "OtherCapital" => number_format($goods, 2),
                                    "IntTax"       => number_format($input, 2),
                                    "IntTaxDv"     => 0,
                                    "modified"     => 1,
                                ];
                                $totalServices += $serv;
                                $totalCapital  += $capital;
                                $totalOtherCap += $goods;
                                $totalInputTax += $input;
                            }
                        }
                    }
                    // end of rfvdata

                    $getJvBody = JvBody::whereIn('jvnum', function ($subQuery) use ($request, $rrfnum) {
                        $subQuery->select(DB::connection('tfinance')->raw('DISTINCT jvnum'))
                            ->from(DB::connection('tfinance')->getTablePrefix() . 'trfvhead')
                            ->where('brcode', '=', $request->brcode)
                            ->where('rrfnum', $rrfnum)
                            ->where('cancelled', 0)
                            ->where('remarks', '!=', 'PCV');
                    })
                        ->where('brcode', $request->brcode)
                        ->where('debit', '>', 0)
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->get();

                    if (count($getJvBody) > 0) {
                        foreach ($getJvBody as $jvData) {
                            $seq_no++;
                            $src      = "R2#" . $jvData->jvnum . "-" . intval($jvData->uid);
                            $tin      = $jvData->tin;
                            $payer    = $jvData->paidto;
                            $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                            if (ctype_alpha($chkpayee)) {
                                $payer = $tin;
                                $tin   = trim($jvData->paidto);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $tin       = str_replace("-", "", $tin);
                            $tin1      = substr($tin, 0, 9);
                            $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust   = $tin1 . $tin2;
                            $input     = round(floatval($jvData->debit), 2);
                            $compgross = round(($input * 1.12) / 0.12, 2);
                            $gross     = $compgross - $input;
                            $det       = is_null($jvData->details) ? "GOOD" : strtoupper(substr(trim($jvData->details), 0, 4));
                            $goods     = 0;
                            $capital   = 0;
                            $serv      = 0;
                            $uid       = "";
                            $addr1     = "";
                            $addr2     = "";
                            if ($det == "GOOD" || $det = "") {
                                $goods = $gross;
                            }
                            if ($det == "CAPI") {
                                $capital = $gross;
                            }
                            if ($det == "SERV") {
                                $serv = $gross;
                            }
                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                ->where('tin', $tinmust)
                                ->first();
                            if (! $getAddress) {
                                $lenme = strlen(trim($payer));
                                if ($lenme > 0) {
                                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                        ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                        ->orderby('uid')
                                        ->first();
                                    if ($getAddress) {
                                        $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid     = intval($getAddress->uid);
                                        $tinmust = intval($getAddress->tin);
                                    }
                                }
                            } else {
                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                $uid   = intval($getAddress->uid);
                            }
                            if ($input > 0) {
                                $final_data[]  = [
                                    "tinuid"       => $uid,
                                    "Seq"          => $seq_no,
                                    "recnum"       => $seq_no,
                                    "origbrcode"   => $request->brcode,
                                    "Br"           => $request->brcode,
                                    "DvDate"       => $getDvHead->dvdate,
                                    "DvNo"         => $dvnumbers[$ix],
                                    "RefDoc"       => $src,
                                    "tax_month"    => $request->dateTo,
                                    "Tin"          => $tinmust,
                                    "RegName"      => $payer,
                                    "Add1"         => $addr1,
                                    "Add2"         => $addr2,
                                    "Services"     => number_format($serv, 2),
                                    "Capital"      => number_format($capital, 2),
                                    "OtherCapital" => number_format($goods, 2),
                                    "IntTax"       => number_format($input, 2),
                                    "IntTaxDv"     => 0,
                                    "modified"     => 1,
                                ];
                                $totalServices += $serv;
                                $totalCapital  += $capital;
                                $totalOtherCap += $goods;
                                $totalInputTax += $input;
                            }
                        }
                    }
                }
            } //rfvnum loop

            if ($jvno > 0) {
                $getJvDvBodyDetail = JvDvBodyDetail::leftjoin('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                    ->where('tJvDvBodyDetail.brcode', $request->brcode)
                    ->where('tJvDvBodyDetail.jvnumber', $getDvHead->jvnumber)
                    ->where('debit', '>', 0)
                    ->whereIN('acctcode', [$inputTaxCode, '01215'])
                    ->whereBetween('tJvDvHead.bookdate', [$request->dateFrom, $request->dateTo])
                    ->get();
                if (count($getJvDvBodyDetail) > 0) {
                    $arrJv[] = $getDvHead->jvnumber;
                    foreach ($getJvDvBodyDetail as $jvBodyDetData) {
                        $seq_no++;
                        $src      = "J#" . $jvBodyDetData->jvnum . "-" . intval($jvBodyDetData->uid);
                        $tin      = $jvBodyDetData->tin;
                        $payer    = $jvBodyDetData->paidto;
                        $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                        if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin   = trim($jvBodyDetData->paidto);
                        }
                        $paypos = stripos($payer, "[");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $paypos = stripos($payer, "(");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $tin       = str_replace("-", "", $tin);
                        $tin1      = substr($tin, 0, 9);
                        $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                        $tinmust   = $tin1 . $tin2;
                        $input     = round(floatval($jvBodyDetData->debit), 2);
                        $compgross = round(($input * 1.12) / 0.12, 2);
                        $gross     = $compgross - $input;
                        $det       = is_null($jvBodyDetData->details) ? "GOOD" : strtoupper(substr(trim($jvBodyDetData->details), 0, 4));
                        $goods     = 0;
                        $capital   = 0;
                        $serv      = 0;
                        $uid       = "";
                        $addr1     = "";
                        $addr2     = "";
                        if ($det == "GOOD" || $det = "") {
                            $goods = $gross;
                        }
                        if ($det == "CAPI") {
                            $capital = $gross;
                        }
                        if ($det == "SERV") {
                            $serv = $gross;
                        }
                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                            ->where('tin', $tinmust)
                            ->first();
                        if (! $getAddress) {
                            $lenme = strlen(trim($payer));
                            if ($lenme > 0) {
                                $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                    ->orderby('uid')
                                    ->first();
                                if ($getAddress) {
                                    $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid     = intval($getAddress->uid);
                                    $tinmust = intval($getAddress->tin);
                                }
                            }
                        } else {
                            $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                            $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                            $uid   = intval($getAddress->uid);
                        }
                        if ($input > 0) {
                            $final_data[]  = [
                                "tinuid"       => $uid,
                                "Seq"          => $seq_no,
                                "recnum"       => $seq_no,
                                "origbrcode"   => $request->brcode,
                                "Br"           => $request->brcode,
                                "DvDate"       => $getDvHead->dvdate,
                                "DvNo"         => $dvnumbers[$ix],
                                "RefDoc"       => $src,
                                "tax_month"    => $request->dateTo,
                                "Tin"          => $tinmust,
                                "RegName"      => is_null($payer) || $payer == "" ? "" : $payer,
                                "Add1"         => $addr1,
                                "Add2"         => $addr2,
                                "Services"     => number_format($serv, 2),
                                "Capital"      => number_format($capital, 2),
                                "OtherCapital" => number_format($goods, 2),
                                "IntTax"       => number_format($input, 2),
                                "IntTaxDv"     => 0,
                                "modified"     => 1,
                            ];
                            $totalServices += $serv;
                            $totalCapital  += $capital;
                            $totalOtherCap += $goods;
                            $totalInputTax += $input;
                        }
                    }
                }
            }
            // end of jv > 0
            if ($getDvHead->certno == "" && $getDvHead->rrfnumber == "" && $getDvHead->jvnumber <= 0) {
                $getDvBodyDetail = DVBodyDetail::where('brcode', $request->brcode)
                    ->where('dvnumber', $dvnumbers[$ix])
                    ->where('debit', '>', 0)
                    ->whereIN('acctcode', [$inputTaxCode, '01215'])
                    ->get();
                if (count($getDvBodyDetail) > 0) {
                    foreach ($getDvBodyDetail as $dvbodyData) {
                        $seq_no++;
                        $src      = "D#" . $dvnumbers[$ix] . "-" . intval($dvbodyData->uid);
                        $tin      = $dvbodyData->tin;
                        $payer    = $dvbodyData->taxpayer;
                        $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                        if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin   = trim($dvbodyData->taxpayer);
                        }
                        $paypos = stripos($payer, "[");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $paypos = stripos($payer, "(");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $tin       = str_replace("-", "", $tin);
                        $tin1      = substr($tin, 0, 9);
                        $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                        $tinmust   = $tin1 . $tin2;
                        $input     = round(floatval($dvbodyData->debit), 2);
                        $compgross = round(($input * 1.12) / 0.12, 2);
                        $gross     = $compgross - $input;
                        $det       = is_null($dvbodyData->details) ? "GOOD" : strtoupper(substr(trim($dvbodyData->details), 0, 4));
                        $goods     = 0;
                        $capital   = 0;
                        $serv      = 0;
                        $uid       = "";
                        $addr1     = "";
                        $addr2     = "";
                        if ($det == "GOOD" || $det = "") {
                            $goods = $gross;
                        }
                        if ($det == "CAPI") {
                            $capital = $gross;
                        }
                        if ($det == "SERV") {
                            $serv = $gross;
                        }
                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                            ->where('tin', $tinmust)
                            ->first();
                        if (! $getAddress) {
                            $lenme = strlen(trim($payer));
                            if ($lenme > 0) {
                                $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                    ->orderby('uid')
                                    ->first();
                                if ($getAddress) {
                                    $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid     = intval($getAddress->uid);
                                    $tinmust = intval($getAddress->tin);
                                }
                            }
                        } else {
                            $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                            $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                            $uid   = intval($getAddress->uid);
                        }
                        if ($input > 0) {
                            $final_data[]  = [
                                "tinuid"       => $uid,
                                "Seq"          => $seq_no,
                                "recnum"       => $seq_no,
                                "origbrcode"   => $request->brcode,
                                "Br"           => $request->brcode,
                                "DvDate"       => $getDvHead->dvdate,
                                "DvNo"         => $dvnumbers[$ix],
                                "RefDoc"       => $src,
                                "tax_month"    => $request->dateTo,
                                "Tin"          => $tinmust,
                                "RegName"      => is_null($payer) || $payer == "" ? "" : $payer,
                                "Add1"         => $addr1,
                                "Add2"         => $addr2,
                                "Services"     => number_format($serv, 2),
                                "Capital"      => number_format($capital, 2),
                                "OtherCapital" => number_format($goods, 2),
                                "IntTax"       => number_format($input, 2),
                                "IntTaxDv"     => 0,
                                "modified"     => 1,
                            ];
                            $totalServices += $serv;
                            $totalCapital  += $capital;
                            $totalOtherCap += $goods;
                            $totalInputTax += $input;
                        }
                    }

                    //// After Loop
                    $getDvBody = DVBody::where('brcode', $request->brcode)
                        ->where('dvnumber', $dvnumbers[$ix])
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->get();
                    ////Last Progress fixing kulang na code
                    if (count($getDvBody) > 0) {
                        foreach ($getDvBody as $dvBodyData) {
                            $seq_no++;
                            if ($dvBodyData->debit > 0) {
                                $final_data[] = [
                                    "tinuid"       => 0,
                                    "Seq"          => $seq_no,
                                    "recnum"       => $seq_no,
                                    "origbrcode"   => $request->brcode,
                                    "Br"           => $request->brcode,
                                    "DvDate"       => $getDvHead->dvdate,
                                    "DvNo"         => $dvnumbers[$ix],
                                    "RefDoc"       => "D1#" . trim(strval(intval($dvnumbers[$ix]))),
                                    "tax_month"    => $request->dateTo,
                                    "Tin"          => "",
                                    "RegName"      => "",
                                    "Add1"         => "",
                                    "Add2"         => "",
                                    "Services"     => 0,
                                    "Capital"      => 0,
                                    "OtherCapital" => round(($dvBodyData->debit * 1.12) / 0.12, 2) - round(floatval($dvBodyData->debit), 2),
                                    "IntTax"       => round(floatval($dvBodyData->debit), 2),
                                    "IntTaxDv"     => 0,
                                    "modified"     => 1,
                                ];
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
            ->where('tJvDvBodyDetail.brcode', $request->brcode)
            ->whereBetween('tJvDvHead.bookdate', [$request->dateFrom, $request->dateTo])
            ->whereIN('tJvDvBodyDetail.acctcode', [$inputTaxCode, '01215'])
            ->orwhere('tJvDvBodyDetail.brcode', $request->brcode)
            ->whereIN('tJvDvBodyDetail.acctcode', [$inputTaxCode, '01215'])
            ->where('tJvDvHead.remarks', $request->dateFrom)
            ->get();

        if (count($getJvDvBodyDetail2) > 0) {
            foreach ($getJvDvBodyDetail2 as $jvDvBodyData) {
                if (! in_array($jvDvBodyData->jvnumber, $arrJv) && ! in_array($jvDvBodyData->jvnumber, $arrDv)) {
                    $seq_no++;
                    $src      = "J#" . $jvDvBodyData->jvnumber;
                    $tin      = $jvDvBodyData->tin;
                    $payer    = $jvDvBodyData->paidto;
                    $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                    if (ctype_alpha($chkpayee)) {
                        $payer = $tin;
                        $tin   = trim($jvDvBodyData->paidto);
                    }
                    $paypos = stripos($payer, "[");
                    if ($paypos > 0) {
                        $payer = substr($payer, 0, $paypos);
                    }
                    $paypos = stripos($payer, "(");
                    if ($paypos > 0) {
                        $payer = substr($payer, 0, $paypos);
                    }
                    $tin       = str_replace("-", "", $tin);
                    $tin1      = substr($tin, 0, 9);
                    $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                    $tinmust   = $tin1 . $tin2;
                    $input     = round(floatval($jvDvBodyData->debit), 2);
                    $compgross = round(($input * 1.12) / 0.12, 2);
                    $gross     = $compgross - $input;
                    $det       = is_null($jvDvBodyData->details) ? "GOOD" : strtoupper(substr(trim($jvDvBodyData->details), 0, 4));
                    $goods     = 0;
                    $capital   = 0;
                    $serv      = 0;
                    $uid       = "";
                    $addr1     = "";
                    $addr2     = "";
                    if ($det == "GOOD" || $det = "") {
                        $goods = $gross;
                    }
                    if ($det == "CAPI") {
                        $capital = $gross;
                    }
                    if ($det == "SERV") {
                        $serv = $gross;
                    }
                    $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                        ->where('tin', $tinmust)
                        ->first();
                    if (! $getAddress) {
                        $lenme = strlen(trim($payer));
                        if ($lenme > 0) {
                            $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                ->orderby('uid')
                                ->first();
                            if ($getAddress) {
                                $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                $uid     = intval($getAddress->uid);
                                $tinmust = intval($getAddress->tin);
                            }
                        }
                    } else {
                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                        $uid   = intval($getAddress->uid);
                    }
                    if ($input > 0) {
                        $final_data[]  = [
                            "tinuid"       => $uid,
                            "Seq"          => $seq_no,
                            "recnum"       => $seq_no,
                            "origbrcode"   => $request->brcode,
                            "Br"           => $request->brcode,
                            "DvDate"       => $dvDate,
                            "DvNo"         => "",
                            "RefDoc"       => $src,
                            "tax_month"    => $request->dateTo,
                            "Tin"          => $tinmust,
                            "RegName"      => is_null($payer) || $payer == "" ? "" : $payer,
                            "Add1"         => $addr1,
                            "Add2"         => $addr2,
                            "Services"     => number_format($serv, 2),
                            "Capital"      => number_format($capital, 2),
                            "OtherCapital" => number_format($goods, 2),
                            "IntTax"       => number_format($input, 2),
                            "IntTaxDv"     => 0,
                            "modified"     => 1,
                        ];
                        $totalServices += $serv;
                        $totalCapital  += $capital;
                        $totalOtherCap += $goods;
                        $totalInputTax += $input;
                    }
                }
            }
        }

        $getJvDvHead = JvDvHead::select('jvnumber', 'bookdate', 'rrfnumber')
            ->where('brcode', $request->brcode)
            ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
            ->where('rrfnumber', '!=', '')
            ->get();
        if (! empty($getJvDvHead)) {
            foreach ($getJvDvHead as $JvDvBodyHeadData) {
                $getJvNums = RFVHead::selectRaw("DISTINCT(jvnum) as alno")
                    ->leftJoin('trfvbody', function ($join) {
                        $join->on('trfvhead.brcode', '=', 'trfvbody.brcode')
                            ->on('trfvhead.rfvnum', '=', 'trfvbody.rfvnum');
                    })
                    ->where('trfvhead.brcode', $request->brcode)
                    ->whereIN('trfvhead.rrfnum', [$JvDvBodyHeadData->rrfnumber])
                    ->where('trfvhead.remarks', '!=', 'PCV')
                    ->where('cancelled', 0)
                    ->where('jvnum', '>', 0)
                    ->get();
                if (! empty($getJvNums)) {
                    foreach ($getJvNums as $jvNum) {
                        $getJvBody = JvBody::selectRaw("acctcode,acctname,gross,debit,credit,paidto,tin,details")
                            ->where('brcode', $request->brcode)
                            ->where('jvnum', $jvNum->alno)
                            ->whereIN('acctcode', [$inputTaxCode, '01215'])
                            ->get();
                        if (! empty($getJvBody)) {
                            foreach ($getJvBody as $jvBodyData) {
                                $seq_no++;
                                $src      = "J2#" . $JvDvBodyHeadData->jvnumber . "-" . $jvNum->alno;
                                $tin      = $jvBodyData->tin;
                                $payer    = $jvBodyData->paidto;
                                $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                                if (ctype_alpha($chkpayee)) {
                                    $payer = $tin;
                                    $tin   = trim($jvBodyData->paidto);
                                }
                                $paypos = stripos($payer, "[");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $paypos = stripos($payer, "(");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $tin       = str_replace("-", "", $tin);
                                $tin1      = substr($tin, 0, 9);
                                $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                $tinmust   = $tin1 . $tin2;
                                $input     = round(floatval($jvBodyData->debit), 2);
                                $compgross = round(($input * 1.12) / 0.12, 2);
                                $gross     = $compgross - $input;
                                $det       = is_null($jvBodyData->details) ? "GOOD" : strtoupper(substr(trim($jvBodyData->details), 0, 4));
                                $goods     = 0;
                                $capital   = 0;
                                $serv      = 0;
                                $uid       = "";
                                $addr1     = "";
                                $addr2     = "";
                                if ($det == "GOOD" || $det = "") {
                                    $goods = $gross;
                                }
                                if ($det == "CAPI") {
                                    $capital = $gross;
                                }
                                if ($det == "SERV") {
                                    $serv = $gross;
                                }
                                $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                                    ->where('tin', $tinmust)
                                    ->first();
                                if (! $getAddress) {
                                    $lenme = strlen(trim($payer));
                                    if ($lenme > 0) {
                                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                            ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                            ->orderby('uid')
                                            ->first();
                                        if ($getAddress) {
                                            $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                            $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                            $uid     = intval($getAddress->uid);
                                            $tinmust = intval($getAddress->tin);
                                        }
                                    }
                                } else {
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid   = intval($getAddress->uid);
                                }
                                if ($input > 0) {
                                    $final_data[]  = [
                                        "tinuid"       => $uid,
                                        "Seq"          => $seq_no,
                                        "recnum"       => $seq_no,
                                        "origbrcode"   => $request->brcode,
                                        "Br"           => $request->brcode,
                                        "DvDate"       => $JvDvBodyHeadData->bookdate,
                                        "DvNo"         => "",
                                        "RefDoc"       => $src,
                                        "tax_month"    => $request->dateTo,
                                        "Tin"          => $tinmust,
                                        "RegName"      => $payer,
                                        "Add1"         => $addr1,
                                        "Add2"         => $addr2,
                                        "Services"     => number_format($serv, 2),
                                        "Capital"      => number_format($capital, 2),
                                        "OtherCapital" => number_format($goods, 2),
                                        "IntTax"       => number_format($input, 2),
                                        "IntTaxDv"     => 0,
                                        "modified"     => 1,
                                    ];
                                    $totalServices += $serv;
                                    $totalCapital  += $capital;
                                    $totalOtherCap += $goods;
                                    $totalInputTax += $input;
                                }
                            }
                        }
                    }
                }
                // end of rfvhead data
                $getRfvBody = RFVBody::select('trfvbody.*')
                    ->leftjoin('trfvhead', function ($join) {
                        $join->on('trfvhead.brcode', '=', 'trfvbody.brcode')
                            ->on('trfvhead.rfvnum', '=', 'trfvbody.rfvnum');
                    })
                    ->where('trfvhead.brcode', $request->brcode)
                    ->whereIN('trfvhead.rrfnum', [$JvDvBodyHeadData->rrfnumber])
                    ->where('trfvhead.remarks', '!=', 'PCV')
                    ->where('cancelled', 0)
                    ->where('trfvbody.debit', '>', 0)
                    ->whereIN('acctcode', [$inputTaxCode, '01215'])
                    ->where(function ($query) {
                        $query->orWhereNull('jvnum')
                            ->orwhere('jvnum', 0);
                    })
                    ->get();
                if (count($getRfvBody) > 0) {
                    foreach ($getRfvBody as $rfvBodyData) {
                        $seq_no++;
                        $src      = "J#" . $JvDvBodyHeadData->jvnumber;
                        $tin      = $rfvBodyData->tin;
                        $payer    = $rfvBodyData->paidto;
                        $chkpayee = str_replace("0", "1", substr(str_replace(" ", "", $tin), 0, 3));
                        if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin   = trim($rfvBodyData->paidto);
                        }
                        $paypos = stripos($payer, "[");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $paypos = stripos($payer, "(");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $tin       = str_replace("-", "", $tin);
                        $tin1      = substr($tin, 0, 9);
                        $tin2      = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                        $tinmust   = $tin1 . $tin2;
                        $input     = round(floatval($rfvBodyData->debit), 2);
                        $compgross = round(($input * 1.12) / 0.12, 2);
                        $gross     = $compgross - $input;
                        $det       = is_null($rfvBodyData->details) ? "GOOD" : strtoupper(substr(trim($rfvBodyData->details), 0, 4));
                        $goods     = 0;
                        $capital   = 0;
                        $serv      = 0;
                        $uid       = "";
                        $addr1     = "";
                        $addr2     = "";
                        if ($det == "GOOD" || $det = "") {
                            $goods = $gross;
                        }
                        if ($det == "CAPI") {
                            $capital = $gross;
                        }
                        if ($det == "SERV") {
                            $serv = $gross;
                        }
                        $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2,uid")
                            ->where('tin', $tinmust)
                            ->first();
                        if (! $getAddress) {
                            $lenme = strlen(trim($payer));
                            if ($lenme > 0) {
                                $getAddress = TaxPayers::selectRaw("RTRIM(address1) as addr1,RTRIM(address2) as addr2, uid,tin")
                                    ->whereRaw("LEFT(regname, ?) = ?", [$lenme, $payer])
                                    ->orderby('uid')
                                    ->first();
                                if ($getAddress) {
                                    $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid     = intval($getAddress->uid);
                                    $tinmust = intval($getAddress->tin);
                                }
                            }
                        } else {
                            $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                            $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                            $uid   = intval($getAddress->uid);
                        }
                        if ($input > 0) {
                            $final_data[]  = [
                                "tinuid"       => $uid,
                                "Seq"          => $seq_no,
                                "recnum"       => $seq_no,
                                "origbrcode"   => $request->brcode,
                                "Br"           => $request->brcode,
                                "DvDate"       => $rfvBodyData->bookdate,
                                "DvNo"         => "",
                                "RefDoc"       => $src,
                                "tax_month"    => $request->dateTo,
                                "Tin"          => $tinmust,
                                "RegName"      => is_null($payer) || $payer == "" ? "" : $payer,
                                "Add1"         => $addr1,
                                "Add2"         => $addr2,
                                "Services"     => number_format($serv, 2),
                                "Capital"      => number_format($capital, 2),
                                "OtherCapital" => number_format($goods, 2),
                                "IntTax"       => number_format($input, 2),
                                "IntTaxDv"     => 0,
                                "modified"     => 1,
                            ];
                            $totalServices += $serv;
                            $totalCapital  += $capital;
                            $totalOtherCap += $goods;
                            $totalInputTax += $input;
                        }
                    }
                }
            }
        }
        // end of jvdvhead data
        //   return $final_data;
        if (count($final_data) > 0) {
            try {
                DB::connection('tfinance')->beginTransaction();
                // InputTax::where('origbrcode', $request->brcode)
                //  ->where('brcode', $request->brcode)
                //  ->where('tax_month', $request->dateTo)
                //  ->where('modified', 0)
                //  ->delete();
                $seq_no = 0;
                foreach ($final_data as $data) {
                    $seq_no++;
                    InputTax::create([
                        "tinuid"          => $data['tinuid'],
                        "seq_no"          => $seq_no,
                        "recnum"          => $seq_no,
                        "origbrcode"      => $request->brcode,
                        "brcode"          => $request->brcode,
                        "dvdate"          => $data['DvDate'],
                        "dvnumber"        => $data['DvNo'],
                        "refdoc"          => $data['RefDoc'],
                        "tax_month"       => $request->dateTo,
                        "tin"             => $data['Tin'],
                        "registered_name" => $data['RegName'],
                        "address1"        => $data['Add1'],
                        "address2"        => $data['Add2'],
                        "gtservpurchase"  => intval($data['Services']),
                        "gtcappurchase"   => intval($data['Capital']),
                        "gtothpurchase"   => intval($data['OtherCapital']),
                        "inputamt"        => intval($data['IntTax']),
                        "modified"        => 1,
                        "isDeleted"       => 0,
                    ]);
                }

                InputTax::where('origbrcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->update([
                        "seq_no" => 0,
                        "recnum" => 0,
                    ]);
                $seq_no                = 0;
                $getAllInputTaxNotZero = InputTax::selectRaw("dvnumber,refdoc,tin,inputamt,seq_no,uid")
                    ->where('brcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where('inputamt', '!=', 0)
                    ->orderby('dvdate')
                    ->orderby('dvnumber')
                    ->orderby('refdoc')
                    ->orderby('tin')
                    ->get();

                foreach ($getAllInputTaxNotZero as $noZeroData) {
                    $seq_no++;
                    InputTax::where('brcode', $request->brcode)
                        ->where('tax_month', $request->dateTo)
                        ->where('dvnumber', $noZeroData->dvnumber)
                        ->where('refdoc', $noZeroData->refdoc)
                        ->where('tin', $noZeroData->tin)
                        ->where('inputamt', $noZeroData->inputamt)
                        ->where('uid', $noZeroData->uid)
                        ->update([
                            "seq_no" => $seq_no,
                            "recnum" => $seq_no,
                        ]);
                }
                $getAllInputTaxZero = InputTax::selectRaw("dvnumber,refdoc,tin,inputamt,seq_no,uid")
                    ->where('brcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where('inputamt', 0)
                    ->orderby('dvdate')
                    ->orderby('dvnumber')
                    ->orderby('refdoc')
                    ->orderby('tin')
                    ->get();
                foreach ($getAllInputTaxZero as $zeroData) {
                    $seq_no++;
                    InputTax::where('brcode', $request->brcode)
                        ->where('tax_month', $request->dateTo)
                        ->where('dvnumber', $zeroData->dvnumber)
                        ->where('refdoc', $zeroData->refdoc)
                        ->where('tin', $zeroData->tin)
                        ->where('inputamt', $zeroData->inputamt)
                        ->where('uid', $zeroData->uid)
                        ->update([
                            "seq_no" => $seq_no,
                            "recnum" => $seq_no,
                        ]);
                }

                $getInputDvnumbers = InputTax::selectRaw("DISTINCT dvnumber,brcode")
                    ->where('origbrcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->orderby('dvnumber')
                    ->get();

                foreach ($getInputDvnumbers as $intDvNum) {
                    $getSumDebitDv = DVBody::selectRaw("SUM(debit) as total")
                        ->where('brcode', $request->brcode)
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->where('dvnumber', $intDvNum->dvnumber)
                        ->first();
                    $dvtotal = is_null($getSumDebitDv->total) || ! $getSumDebitDv ? 0 : $getSumDebitDv->total;

                    $getSumDebitJv = JvDvBody::selectRaw("SUM(debit) as total")
                        ->where('brcode', $request->brcode)
                        ->whereIN('acctcode', [$inputTaxCode, '01215'])
                        ->whereIn('jvnumber', function ($subQuery) use ($request, $intDvNum) {
                            $subQuery->select(DB::connection('tfinance')->raw('DISTINCT jvnumber'))
                                ->from(DB::connection('tfinance')->getTablePrefix() . 'tdvhead')
                                ->where('brcode', $request->brcode)
                                ->where('dvnumber', $intDvNum->dvnumber)
                                ->where('cancelled', 0)
                                ->whereRaw("LEFT(jvnumber, ?) = ?", ['2', '20']);
                        })
                        ->first();

                    $jvtotal = is_null($getSumDebitJv->total) || ! $getSumDebitJv ? 0 : $getSumDebitJv->total;

                    InputTax::where('origbrcode', $request->brcode)
                        ->where('dvnumber', $intDvNum->dvnumber)
                        ->where('tax_month', $request->dateTo)
                        ->update([
                            "dvtotal"  => $dvtotal,
                            "jvtotal"  => $jvtotal,
                            "modified" => 1,
                        ]);
                }

                InputTax::where('origbrcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->update([
                        "modified" => 1,
                    ]);

                //  selectRaw("seq_no as Seq,dvdate as DvDate,dvnumber as DvNo,refdoc as RefDoc,brcode as Br,tin as Tin,registered_name as RegName,address1  as Add1,address2 as Add2,gtservpurchase as Services, gtcappurchase as Capital, gtothpurchase as OtherCapital, inputamt as IntTax,COALESCE(isDeleted,0) as isDeleted,tinuid,uid")

                $getInputTax = InputTax::where('inputamt', '!=', 0)
                    ->where('brcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                    ->orderby('seq_no')
                    ->orderby('dvnumber')
                    ->get();
                $rowsData = [];

                foreach ($getInputTax as $inputData) {
                    $registered_name = $inputData->registered_name;
                    $address1        = $inputData->address1;
                    $address2        = $inputData->address2;
                    $services        = $inputData->gtservpurchase;
                    $capitalgoods    = $inputData->gtcappurchase;
                    $othergoods      = $inputData->gtothpurchase;
                    $intTax          = $inputData->inputamt;
                    $intTaxDv        = 0;

                    $nextDvNumber = $getInputTax->where('seq_no', $inputData->seq_no + 1)->pluck('dvnumber')->first();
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
                    $rowsData[] = [
                        "uid"          => $inputData->uid,
                        "tinuid"       => $inputData->tinuid,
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
                        "isDeleted"    => 0,
                    ];
                    $totalServices += $services;
                    $totalCapital  += $capitalgoods;
                    $totalOtherCap += $othergoods;
                    $totalInputTax += $intTax;
                }

                DB::connection('tfinance')->commit();
                return response()->json(["Rows" => $rowsData, 'Services' => number_format($totalServices, 2), 'Capital' => number_format($totalCapital, 2), 'OtherCap' => number_format($totalOtherCap, 2), 'InputTax' => number_format($totalInputTax, 2), "message" => "Extracted Successfully!", 'success' => true]);
            } catch (QueryException $e) {
                DB::rollback();
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
            }
        } else {
            return response()->json(['message' => 'No Data found', 'Rows' => [], 'success' => false]);
        }
    }

    public function saveWTax(Request $request)
    {
        try {
            DB::connection('tfinance')->beginTransaction();
            $data   = $request->data;
            $chunks = (array_chunk($data, 1000));

            //    if (count($chunks[0]) > 0) {
            //     WTax::where('tax_month', $request->dateTo)
            //      ->where('brcode', $request->brcode)
            //      ->delete();
            //    }

            foreach ($chunks[0] as $chunk) {
                WTax::updateOrCreate(
                    ['uid' => $chunk['uid']],
                    [
                        "seq_no"          => $chunk['Seq'],
                        "recnum"          => $chunk['Seq'],
                        "origbrcode"      => $chunk['Br'],
                        "contnumber"      => is_null($chunk['ContNo']) ? "" : $chunk['ContNo'],
                        "brcode"          => $chunk['Br'],
                        "tax_month"       => $request->dateTo,
                        "dvnumber"        => is_null($chunk['DvNo']) ? "" : $chunk['DvNo'],
                        "refdoc"          => $chunk['RefDoc'],
                        "tin"             => $chunk['Tin'],
                        "registered_name" => $chunk['RegName'],
                        "address1"        => $chunk['Add1'],
                        "address2"        => $chunk['Add2'],
                        "grossamt"        => (float)str_replace(',', '', $chunk['Gross']),
                        "taxcode"         => $chunk['TaxCode'],
                        "taxrate"         => $chunk['TaxRate'],
                        "taxamt"          => (float)str_replace(',', '', $chunk['TaxAmount']),
                        "modified"        => 1,
                        "isDeleted"       => $chunk['isDeleted'],
                    ]
                );
            }
            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Input Tax saved successfully', 'Posted' => 0]);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function saveInputTax(Request $request)
    {
        try {

            $checkPosting = InputTax::select('posted')
                ->where('tax_month', $request->dateTo)
                ->where('brcode', $request->brcode)
                ->first();

            if ($checkPosting->posted == 1) {
                return response()->json(['message' => 'Listing already posted for this month', 'Posted' => 1]);
            }
            DB::connection('tfinance')->beginTransaction();
            $data   = $request->data;
            $chunks = (array_chunk($data, 1000));

            foreach ($chunks[0] as $chunk) {
                InputTax::updateOrCreate(
                    ['uid' => $chunk['uid']],
                    [
                        "seq_no"          => $chunk['Seq'],
                        "recnum"          => $chunk['Seq'],
                        "origbrcode"      => $chunk['Br'],
                        "brcode"          => $chunk['Br'],
                        "dvdate"          => is_null($chunk['DvDate']) ? "" : $chunk['DvDate'],
                        "dvnumber"        => is_null($chunk['DvNo']) ? "" : $chunk['DvNo'],
                        "refdoc"          => is_null($chunk['RefDoc']) ? "" : $chunk['RefDoc'],
                        "tax_month"       => $request->dateTo,
                        "tin"             => $chunk['Tin'],
                        "tinuid"          => "",
                        "registered_name" => $chunk['RegName'],
                        "address1"        => $chunk['Add1'],
                        "address2"        => $chunk['Add2'],
                        "gtservpurchase"  => (float)str_replace(',', '', $chunk['Services']),
                        "gtcappurchase"   => (float)str_replace(',', '', $chunk['Capital']),
                        "gtothpurchase"   => (float)str_replace(',', '', $chunk['OtherCapital']),
                        "inputamt"        => (float)str_replace(',', '', $chunk['IntTax']),
                        "modified"        => 1,
                        "isDeleted"       => $chunk['isDeleted'],
                    ]
                );
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Input Tax saved successfully', 'Posted' => 0]);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function getInfo(Request $request)
    {
        $getInfo = TaxPayers::selectRaw("RTRIM(RegName) as RegName,RTRIM(Address1) as Address1, RTRIM(Address2) as Address2")
            ->where('TIN', $request->tin)
            ->first();

        if (! $getInfo) {
            return response()->json(['message' => 'No Data Found', 'success' => false, 'Info' => []]);
        }
        $regN             = explode("[", $getInfo->RegName);
        $getInfo->RegName = $regN[0];
        return response()->json(['message' => 'Data Found', 'success' => true, 'Info' => $getInfo]);
    }

    public function extractWtaxProoflist(Request $request)
    {

        set_time_limit(0);
        $final_data = [];
        $totalGross = 0;
        $totalWtax  = 0;
        $seq_no     = 0;
        $company    = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();
        $wtaxcode = "200 500-04";

        if ($company->company == 'CREMATORY' || $company->company == "KIA" || $company->company == "MORTUARY" || $company->company == "VENTURES" || $company->company == "GARDEN PAWS") {
            $wtaxcode = "200 400-04";
        }

        $checkWtax = WTax::select('posted')
            ->where('origbrcode', $request->brcode)
            ->where('tax_month', $request->dateTo)
            ->first();

        if ($checkWtax) {
            if ($checkWtax->posted == 1) {

                return response()->json(['message' => 'Sorry, data have been previously posted', 'Posted' => 1, 'success' => false, 'Rows' => []]);
            }
            $getWtax = WTax::where('brcode', $request->brcode)
                ->where('tax_month', $request->dateTo)
                ->where('taxamt', '!=', 0)
                ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                ->orderby('seq_no')
                ->get();

            if (count($getWtax) > 0) {
                foreach ($getWtax as $wTax) {

                    $cnArr             = is_null($wTax->contnumber) || $wTax->contnumber == "" ? 0 : explode('-', $wTax->contnumber);
                    $cndisp1           = $cnArr == 0 ? "" : intval(substr(trim($cnArr[1]), 0, 7));
                    $data['uid']       = $wTax->uid;
                    $data['tinuid']    = $wTax->tinuid;
                    $data['Seq']       = $wTax->seq_no;
                    $data['ContNo']    = $cndisp1;
                    $data['DvNo']      = is_null($wTax->dvnumber) ? "" : $wTax->dvnumber;
                    $data['RefDoc']    = $wTax->refdoc;
                    $data['Br']        = $wTax->brcode;
                    $data['Tin']       = $wTax->tin;
                    $data['RegName']   = $wTax->registered_name;
                    $data['Add1']      = is_null($wTax->address1) ? "" : $wTax->address1;
                    $data['Add2']      = is_null($wTax->address2) ? "" : $wTax->address2;
                    $data['Gross']     = is_null($wTax->grossamt) || $wTax->grossamt == 0 ? "" : number_format($wTax->grossamt, 2);
                    $data['TaxCode']   = strtoupper($wTax->taxcode);
                    $data['TaxRate']   = is_null($wTax->taxrate) || $wTax->taxrate == 0 ? "" : number_format($wTax->taxrate, 2);
                    $data['TaxAmount'] = is_null($wTax->taxamt) || $wTax->taxamt == 0 ? "" : number_format($wTax->taxamt, 2);
                    $data['isDeleted'] = 0;

                    $totalGross += $wTax->grossamt;
                    $totalWtax  += $wTax->taxamt;

                    $getTaxPayer = TaxPayers::select('uid', 'RegName', 'Address1', 'Address1', 'Address2')
                        ->where('TIN', $wTax->tin)
                        ->first();
                    if ($getTaxPayer) {
                        $data['tinuid'] = $getTaxPayer->uid;
                        $xregName       = strtoupper(trim($getTaxPayer->RegName));
                        $arrReg         = explode('[', $xregName);
                        $disRegName     = trim($arrReg[0]);
                        $disAddress1    = trim($getTaxPayer->Address1);
                        $disAddress2    = trim($getTaxPayer->Address2);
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
                return response()->json(["Rows" => $final_data, "message" => "Record found!", "TotalGross" => number_format($totalGross, 2), "TotalWtax" => number_format($totalWtax, 2), 'Posted' => 0, 'success' => true]);
            }
        }

        $getArCommApplied = ArCommApplied::where('bookcode', $request->brcode)
            ->whereBetween('cadate', [$request->dateFrom, $request->dateTo])
            ->orderby('contractnumber')
            ->get();

        if (count($getArCommApplied) > 0) {
            foreach ($getArCommApplied as $commData) {
                $seq_no++;
                $data['Seq']       = $seq_no;
                $data['ContNo']    = $commData->contractnumber;
                $data['DvNo']      = '';
                $data['RefDoc']    = 'CA';
                $data['Tin']       = $commData->tin;
                $data['RegName']   = $commData->firstname . " " . $commData->middlename . " " . $commData->lastname;
                $data['Add1']      = '';
                $data['Add2']      = '';
                $data['Gross']     = $commData->gross;
                $data['TaxCode']   = $commData->taxcode;
                $data['TaxRate']   = $commData->taxrate;
                $data['TaxAmount'] = $commData->wtax;
                $data['isDeleted'] = 0;
                $final_data[]      = $data;
            }
        }
        $getDvHead = DVHead::selectRaw("dvnumber,dvdate,certno,rrfnumber,jvnumber")
            ->where('brcode', $request->brcode)
            ->where('cancelled', 0)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('dvnumber')
            ->get();

        if ($getDvHead) {
            foreach ($getDvHead as $dvHeadData) {
                $jvno1 = is_null($dvHeadData->jvnumber) ? "" : $dvHeadData->jvnumber;

                if ($dvHeadData->certno != "" && ! is_null($dvHeadData->certno)) {
                    $arrCert = explode(",", $dvHeadData->certno);

                    foreach ($arrCert as $cert) {
                        if ($request->brcode == '001' || $request->brcode == '011') {
                            $certnum1         = $request->brcode . "011-" . str_pad(trim(strval(intval($cert))), 8, "0", STR_PAD_LEFT);
                            $certnum2         = $request->brcode . "001-" . str_pad(trim(strval(intval($cert))), 8, "0", STR_PAD_LEFT);
                            $getCertification = CertificationAcctEntry::where('brcode', $request->brcode)
                                ->where('certnumber', $certnum1)
                                ->whereIn('acctcode', [$wtaxcode, '02115'])
                                ->first();
                            if (! $getCertification) {
                                $getCertification = CertificationAcctEntry::where('brcode', $request->brcode)
                                    ->where('certnumber', $certnum2)
                                    ->whereIn('acctcode', [$wtaxcode, '02115'])
                                    ->first();
                            }
                        } else {
                            $certnum1         = $request->brcode . "-" . str_pad(trim(strval(intval($cert))), 8, "0", STR_PAD_LEFT);
                            $getCertification = CertificationAcctEntry::where('brcode', $request->brcode)
                                ->where('certnumber', $certnum1)
                                ->whereIn('acctcode', [$wtaxcode, '02115'])
                                ->first();
                        }
                        if ($getCertification) {
                            foreach ($getCertification as $certData) {
                                $seq_no++;
                                $src      = "C#" . $cert;
                                $payer    = $certData->taxpayer;
                                $tin      = $certData->tin;
                                $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));

                                if (ctype_alpha($chkpayee)) {
                                    $payer = $tin;
                                    $tin   = trim($certData->taxpayer);
                                }
                                $paypos = stripos($payer, "[");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $paypos = stripos($payer, "(");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $payer   = str_replace("xxx", "", $payer);
                                $tin     = str_replace("-", "", $tin);
                                $tin1    = substr($tin, 0, 9);
                                $tin2    = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                $tinmust = $tin1 . $tin2;
                                $trate   = 0;
                                $tcode   = is_null($certData->details) ? "" : str_replace(" ", "", strtoupper(trim($certData->details)));
                                if ($tcode != "") {
                                    switch ($tcode) {
                                        case "WC100":
                                            $trate = 5;
                                            break;
                                        case "WI120":
                                            $trate = 2;
                                            break;
                                        case "WC120":
                                            $trate = 2;
                                            break;
                                        case "WI140":
                                            $trate = 10;
                                            break;
                                        case "WI158":
                                            $trate = 1;
                                            break;
                                        case "WC160":
                                            $trate = 2;
                                            break;
                                        default:
                                            $tcode = "WI140";
                                            $trate = 10;
                                            break;
                                    }
                                }
                                $credit = round(floatval($certData->credit), 2);
                                $debit  = round(floatval($certData->debit), 2);
                                $tamt   = $debit > 0 ? ($debit * -1) : $credit;
                                $gamt   = round($tamt / ($trate / 100), 2);

                                $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as add2'), 'uid')
                                    ->where('tin', $tinmust)
                                    ->first();
                                if (! $getTaxPayer) {
                                    $lenme = strlen(trim($payer));
                                    $addr1 = "";
                                    $addr2 = "";
                                    $uid   = 0;
                                    if ($lenme > 0) {
                                        $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                            ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                            ->orderby('uid')
                                            ->first();
                                        if ($getAddress) {
                                            $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                            $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                            $uid     = intval($getAddress->uid);
                                            $tinmust = trim($getAddress->tin);
                                        }
                                    }
                                } else {
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                                    $uid   = intval($getTaxPayer->uid);
                                }
                                if ($tamt != 0) {
                                    $final_data[] = [
                                        "Seq"       => $seq_no,
                                        "ContNo"    => "",
                                        "DvNo"      => $dvHeadData->dvnumber,
                                        "RefDoc"    => $src,
                                        "Tin"       => $tinmust,
                                        "RegName"   => $payer,
                                        "Add1"      => $addr1,
                                        "Add2"      => $addr2,
                                        "Gross"     => $gamt,
                                        "TaxCode"   => $tcode,
                                        "TaxRate"   => $trate,
                                        "TaxAmount" => $tamt,
                                        "Tinuid"    => $uid,
                                    ];
                                }
                            }
                        }
                    }
                } // End of Cert No
                if ($dvHeadData->rrfnumber != "") {
                    $arrRf = explode(",", $dvHeadData->rrfnumber);
                    foreach ($arrRf as $rfno) {
                        $getRfv = RFVHead::select('rfvnum')
                            ->where('remarks', 'PCV')
                            ->where('cancelled', 0)
                            ->where('rrfnum', $rfno)
                            ->where('brcode', $request->brcode)
                            ->get();
                        foreach ($getRfv as $rfvData) {
                            $getPcvBody = PCVHead::selectRaw('tpcvbody.*')
                                ->leftjoin('tpcvbody', function ($join) {
                                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                                })
                                ->where('tpcvhead.brcode', $request->brcode)
                                ->where('tpcvhead.rfvnum', $rfvData->rfvnum)
                                ->whereIN('acctcode', [$wtaxcode, '02115'])
                                ->get();
                            if ($getPcvBody) {
                                foreach ($getPcvBody as $pcvData) {
                                    $seq_no++;
                                    $src      = "P#" . $pcvData->pcvnum;
                                    $payer    = $pcvData->paidto;
                                    $tin      = $pcvData->tin;
                                    $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));

                                    if (ctype_alpha($chkpayee)) {
                                        $payer = $tin;
                                        $tin   = trim($pcvData->paidto);
                                    }
                                    $paypos = stripos($payer, "[");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $paypos = stripos($payer, "(");
                                    if ($paypos > 0) {
                                        $payer = substr($payer, 0, $paypos);
                                    }
                                    $payer   = str_replace("xxx", "", $payer);
                                    $tin     = str_replace("-", "", $tin);
                                    $tin1    = substr($tin, 0, 9);
                                    $tin2    = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                    $tinmust = $tin1 . $tin2;
                                    $trate   = 0;
                                    $tcode   = is_null($pcvData->atc_code) ? "" : str_replace(" ", "", strtoupper(trim($pcvData->atc_code)));
                                    if ($tcode == "") {
                                        $tcode = is_null($pcvData->details) ? "" : str_replace(" ", "", strtoupper(trim($pcvData->details)));
                                    }
                                    $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                                    $tcode       = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                                    $trate       = ! $getAtcCode ? '10' : $getAtcCode->rate;
                                    $credit      = round(floatval($pcvData->credit), 2);
                                    $debit       = round(floatval($pcvData->debit), 2);
                                    $tamt        = $debit > 0 ? ($debit * -1) : $credit;
                                    $gamt        = round($tamt / ($trate / 100), 2);
                                    $addr1       = "";
                                    $addr2       = "";
                                    $uid         = 0;
                                    $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                        ->where('tin', $tinmust)
                                        ->orderby('uid')
                                        ->first();
                                    if (! $getTaxPayer) {
                                        $lenme = strlen(trim($payer));
                                        $addr1 = "";
                                        $addr2 = "";
                                        $uid   = 0;
                                        if ($lenme > 0) {
                                            $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                                ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                                ->first();
                                            if ($getAddress) {
                                                $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                                $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                                $uid     = intval($getAddress->uid);
                                                $tinmust = trim($getAddress->tin);
                                            }
                                        }
                                    } else {
                                        $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                                        $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                                        $uid   = intval($getTaxPayer->uid);
                                    }
                                    if ($tamt != 0) {
                                        $final_data[] = [
                                            "Seq"       => $seq_no,
                                            "ContNo"    => "",
                                            "DvNo"      => $dvHeadData->dvnumber,
                                            "RefDoc"    => $src,
                                            "Tin"       => $tinmust,
                                            "RegName"   => $payer,
                                            "Add1"      => $addr1,
                                            "Add2"      => $addr2,
                                            "Gross"     => $gamt,
                                            "TaxCode"   => $tcode,
                                            "TaxRate"   => $trate,
                                            "TaxAmount" => $tamt,
                                            "Uid"       => $uid,
                                        ];
                                    }
                                }
                            }
                        }
                        $getRfvNoPCV = RFVHead::select('trfvbody.*')
                            ->leftjoin('trfvbody', function ($join) {
                                $join->on('trfvhead.brcode', '=', 'trfvbody.brcode')
                                    ->on('trfvhead.rfvnum', '=', 'trfvbody.rfvnum');
                            })
                            ->where('trfvhead.brcode', $request->brcode)
                            ->where('trfvhead.rrfnum', $rfno)
                            ->where('trfvhead.remarks', '!=', 'PCV')
                            ->where('cancelled', 0)
                            ->whereIN('acctcode', [$wtaxcode, '02115'])
                            ->get();
                        if ($getRfvNoPCV) {
                            foreach ($getRfvNoPCV as $rfvHData) {
                                $seq_no++;
                                $src      = "R1#" . $rfvHData->rfvnum;
                                $payer    = $rfvHData->paidto;
                                $tin      = $rfvHData->tin;
                                $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));
                                if (ctype_alpha($chkpayee)) {
                                    $payer = $tin;
                                    $tin   = trim($rfvHData->paidto);
                                }
                                $paypos = stripos($payer, "[");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $paypos = stripos($payer, "(");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $payer   = str_replace("xxx", "", $payer);
                                $tin     = str_replace("-", "", $tin);
                                $tin1    = substr($tin, 0, 9);
                                $tin2    = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                $tinmust = $tin1 . $tin2;
                                $trate   = 0;
                                $tcode   = is_null($rfvHData->atc_code) ? "" : str_replace(" ", "", strtoupper(trim($rfvHData->atc_code)));
                                if ($tcode == "") {
                                    $tcode = is_null($rfvHData->details) ? "" : str_replace(" ", "", strtoupper(trim($rfvHData->details)));
                                }
                                $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                                $tcode  = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                                $trate  = ! $getAtcCode ? '10' : $getAtcCode->rate;
                                $credit = round(floatval($rfvHData->credit), 2);
                                $debit  = round(floatval($rfvHData->debit), 2);
                                $tamt   = $debit > 0 ? ($debit * -1) : $credit;
                                $gamt   = 0;
                                if ($trate > 0) {
                                    $gamt = round($tamt / ($trate / 100), 2);
                                }
                                $addr1       = "";
                                $addr2       = "";
                                $uid         = 0;
                                $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                    ->where('tin', $tinmust)
                                    ->first();
                                if (! $getTaxPayer) {
                                    $lenme = strlen(trim($payer));
                                    $addr1 = "";
                                    $addr2 = "";
                                    $uid   = 0;
                                    if ($lenme > 0) {
                                        $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                            ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                            ->orderby('uid')
                                            ->first();
                                        if ($getAddress) {
                                            $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                            $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                            $uid     = intval($getAddress->uid);
                                            $tinmust = trim($getAddress->tin);
                                        }
                                    }
                                } else {
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                                    $uid   = intval($getTaxPayer->uid);
                                }
                                if ($tamt != 0) {
                                    $final_data[] = [
                                        "Seq"       => $seq_no,
                                        "ContNo"    => "",
                                        "DvNo"      => $dvHeadData->dvnumber,
                                        "RefDoc"    => $src,
                                        "Tin"       => $tinmust,
                                        "RegName"   => $payer,
                                        "Add1"      => $addr1,
                                        "Add2"      => $addr2,
                                        "Gross"     => $gamt,
                                        "TaxCode"   => $tcode,
                                        "TaxRate"   => $trate,
                                        "TaxAmount" => $tamt,
                                        "tinuid"    => $uid,
                                    ];
                                }
                            }
                        }
                        $getJvData = JvBody::whereIn('jvnum', [DB::raw("SELECT  tjvhead.jvnum  from tjvhead LEFT JOIN trfvhead ON tjvhead.brcode = trfvhead.brcode AND tjvhead.rfvnum
      =trfvhead.rfvnum WHERE trfvhead.brcode = " . $request->brcode . " AND trfvhead.rrfnum =" . $rfno . " AND trfvhead.cancelled = 0 AND trfvhead.remarks != 'PCV'")])
                            ->where('brcode', $request->brcode)
                            ->whereIN('acctcode', [$wtaxcode, '02115'])
                            ->get();
                        if (count($getJvData) > 0) {
                            foreach ($getJvData as $jvData) {
                                $seq_no++;
                                $src      = "R2#" . $jvData->jvnum;
                                $payer    = $jvData->paidto;
                                $tin      = $jvData->tin;
                                $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));
                                if (ctype_alpha($chkpayee)) {
                                    $payer = $tin;
                                    $tin   = trim($jvData->paidto);
                                }
                                $paypos = stripos($payer, "[");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $paypos = stripos($payer, "(");
                                if ($paypos > 0) {
                                    $payer = substr($payer, 0, $paypos);
                                }
                                $payer      = str_replace("xxx", "", $payer);
                                $tin        = str_replace("-", "", $tin);
                                $tin1       = substr($tin, 0, 9);
                                $tin2       = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                                $tinmust    = $tin1 . $tin2;
                                $trate      = 0;
                                $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                                $tcode       = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                                $trate       = ! $getAtcCode ? '10' : $getAtcCode->rate;
                                $credit      = round(floatval($rfvHData->credit), 2);
                                $debit       = round(floatval($rfvHData->debit), 2);
                                $tamt        = $debit > 0 ? ($debit * -1) : $credit;
                                $gamt        = 0;
                                $addr1       = "";
                                $addr2       = "";
                                $uid         = 0;
                                $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                    ->where('tin', $tinmust)
                                    ->first();
                                if (! $getTaxPayer) {
                                    $lenme = strlen(trim($payer));
                                    $addr1 = "";
                                    $addr2 = "";
                                    $uid   = 0;
                                    if ($lenme > 0) {
                                        $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                            ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                            ->orderby('uid')
                                            ->first();
                                        if ($getAddress) {
                                            $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                            $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                            $uid     = intval($getAddress->uid);
                                            $tinmust = trim($getAddress->tin);
                                        }
                                    }
                                } else {
                                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                                    $uid   = intval($getTaxPayer->uid);
                                }
                                if ($tamt != 0) {
                                    $final_data[] = [
                                        "Seq"       => $seq_no,
                                        "ContNo"    => "",
                                        "DvNo"      => $dvHeadData->dvnumber,
                                        "RefDoc"    => $src,
                                        "Tin"       => $tinmust,
                                        "RegName"   => $payer,
                                        "Add1"      => $addr1,
                                        "Add2"      => $addr2,
                                        "Gross"     => $gamt,
                                        "TaxCode"   => $tcode,
                                        "TaxRate"   => $trate,
                                        "TaxAmount" => $tamt,
                                        "tinuid"    => $uid,
                                    ];
                                }
                            }
                        }
                    }
                } //End of RfvNum
                if (floatval($jvno1) > 0) {
                    $getJvDvBodyDetail = JvDvBodyDetail::where('brcode', $request->brcode)
                        ->where('jvnumber', $jvno1)
                        ->whereIN('acctcode', [$wtaxcode, '02115'])
                        ->get();
                    if ($getJvDvBodyDetail) {
                        foreach ($getJvDvBodyDetail as $jvdvBody) {
                            $seq_no++;
                            $src      = "J#" . $jvno1;
                            $payer    = $jvdvBody->taxpayer;
                            $tin      = $jvdvBody->tin;
                            $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));
                            if (ctype_alpha($chkpayee)) {
                                $payer = $tin;
                                $tin   = trim($jvdvBody->taxpayer);
                            }
                            $paypos = stripos($payer, "[");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $paypos = stripos($payer, "(");
                            if ($paypos > 0) {
                                $payer = substr($payer, 0, $paypos);
                            }
                            $payer   = str_replace("xxx", "", $payer);
                            $tin     = str_replace("-", "", $tin);
                            $tin1    = substr($tin, 0, 9);
                            $tin2    = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                            $tinmust = $tin1 . $tin2;
                            $trate   = 0;
                            $tcode   = is_null($jvdvBody->atc_code) ? "" : str_replace(" ", "", strtoupper(trim($jvdvBody->atc_code)));
                            if ($tcode == "") {
                                $tcode = is_null($jvdvBody->details) ? "" : str_replace(" ", "", strtoupper(trim($jvdvBody->details)));
                            }
                            $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                            $tcode       = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                            $trate       = ! $getAtcCode ? '10' : $getAtcCode->rate;
                            $credit      = round(floatval($jvdvBody->credit), 2);
                            $debit       = round(floatval($jvdvBody->debit), 2);
                            $tamt        = $debit > 0 ? ($debit * -1) : $credit;
                            $gamt        = round($tamt / ($trate / 100), 2);
                            $addr1       = "";
                            $addr2       = "";
                            $uid         = 0;
                            $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                ->where('tin', $tinmust)
                                ->first();
                            if (! $getTaxPayer) {
                                $lenme = strlen(trim($payer));
                                $addr1 = "";
                                $addr2 = "";
                                $uid   = 0;
                                if ($lenme > 0) {
                                    $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                        ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                        ->orderby('uid')
                                        ->first();
                                    if ($getAddress) {
                                        $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                        $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                        $uid     = intval($getAddress->uid);
                                        $tinmust = trim($getAddress->tin);
                                    }
                                }
                            } else {
                                $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                                $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                                $uid   = intval($getTaxPayer->uid);
                            }
                            if ($tamt != 0) {
                                $final_data[] = [
                                    "Seq"       => $seq_no,
                                    "ContNo"    => "",
                                    "DvNo"      => $dvHeadData->dvnumber,
                                    "RefDoc"    => $src,
                                    "Tin"       => $tinmust,
                                    "RegName"   => is_null($payer) || $payer == "" ? "" : $payer,
                                    "Add1"      => $addr1,
                                    "Add2"      => $addr2,
                                    "Gross"     => $gamt,
                                    "TaxCode"   => $tcode,
                                    "TaxRate"   => $trate,
                                    "TaxAmount" => $tamt,
                                    "tinuid"    => $uid,
                                ];
                            }
                        }
                    }
                } // end of jvno1
                $getDvBodyDetail = DVBodyDetail::where('brcode', $request->brcode)
                    ->where('dvnumber', $dvHeadData->dvnumber)
                    ->whereIN('acctcode', [$wtaxcode, '02115'])
                    ->get();
                if (count($getDvBodyDetail) > 0) {
                    foreach ($getDvBodyDetail as $dvBodyDetailData) {
                        $seq_no++;
                        $src      = "D#" . $dvHeadData->dvnumber;
                        $payer    = $dvBodyDetailData->taxpayer;
                        $tin      = $dvBodyDetailData->tin;
                        $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));
                        if (ctype_alpha($chkpayee)) {
                            $payer = $tin;
                            $tin   = trim($dvBodyDetailData->taxpayer);
                        }
                        $paypos = stripos($payer, "[");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $paypos = stripos($payer, "(");
                        if ($paypos > 0) {
                            $payer = substr($payer, 0, $paypos);
                        }
                        $payer   = str_replace("xxx", "", $payer);
                        $tin     = str_replace("-", "", $tin);
                        $tin1    = substr($tin, 0, 9);
                        $tin2    = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                        $tinmust = $tin1 . $tin2;
                        $trate   = 0;
                        $tcode   = is_null($dvBodyDetailData->atc_code) ? "" : str_replace(" ", "", strtoupper(trim($dvBodyDetailData->atc_code)));
                        if ($tcode == "") {
                            $tcode = is_null($dvBodyDetailData->details) ? "" : str_replace(" ", "", strtoupper(trim($dvBodyDetailData->details)));
                        }
                        $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                        $tcode       = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                        $trate       = ! $getAtcCode ? '10' : $getAtcCode->rate;
                        $credit      = round(floatval($dvBodyDetailData->credit), 2);
                        $debit       = round(floatval($dvBodyDetailData->debit), 2);
                        $tamt        = $debit > 0 ? ($debit * -1) : $credit;
                        $gamt        = round($tamt / ($trate / 100), 2);
                        $addr1       = "";
                        $addr2       = "";
                        $uid         = 0;
                        $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                            ->where('tin', $tinmust)
                            ->first();
                        if (! $getTaxPayer) {
                            $lenme = strlen(trim($payer));
                            $addr1 = "";
                            $addr2 = "";
                            $uid   = 0;
                            if ($lenme > 0) {
                                $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                                    ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                                    ->orderby('uid')
                                    ->first();
                                if ($getAddress) {
                                    $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                                    $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                                    $uid     = intval($getAddress->uid);
                                    $tinmust = trim($getAddress->tin);
                                }
                            }
                        } else {
                            $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                            $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                            $uid   = intval($getTaxPayer->uid);
                        }
                        if ($tamt != 0) {
                            $final_data[] = [
                                "Seq"       => $seq_no,
                                "ContNo"    => "",
                                "DvNo"      => $dvHeadData->dvnumber,
                                "RefDoc"    => $src,
                                "Tin"       => $tinmust,
                                "RegName"   => $payer,
                                "Add1"      => $addr1,
                                "Add2"      => $addr2,
                                "Gross"     => $gamt,
                                "TaxCode"   => $tcode,
                                "TaxRate"   => $trate,
                                "TaxAmount" => $tamt,
                                "tinuid"    => $uid,
                            ];
                        }
                    }
                } else {
                    if ($dvHeadData->certno == "" && $dvHeadData->rrfnumber == "" && floatval($jvno1) == 0) {
                        $getDvBody = DVBody::where('brcode', $request->brcode)
                            ->where('dvnumber', $dvHeadData->dvnumber)
                            ->whereIN('acctcode', [$wtaxcode, '02115'])
                            ->get();
                        if (count($getDvBody) > 0) {
                            foreach ($getDvBody as $bodyData) {
                                $seq_no++;
                                $credit = round(floatval($bodyData->credit), 2);
                                $debit  = round(floatval($bodyData->debit), 2);
                                $tamt   = $debit > 0 ? ($debit * -1) : $credit;
                                $gamt   = $credit + $debit;

                                if ($tamt != 0) {
                                    $final_data[] = [
                                        "Seq"       => $seq_no,
                                        "ContNo"    => "",
                                        "DvNo"      => $dvHeadData->dvnumber,
                                        "RefDoc"    => "D#" . $dvHeadData->dvnumber,
                                        "Tin"       => "",
                                        "RegName"   => "",
                                        "Add1"      => "",
                                        "Add2"      => "",
                                        "Gross"     => $gamt,
                                        "TaxCode"   => 'WI140',
                                        "TaxRate"   => 10,
                                        "TaxAmount" => $tamt,
                                        "tinuid"    => 0,
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        } // end of loop for dvhead

        //-- FROM JV ONLY WITH WITHHOLDING
        $getJvDvHead  = tJvDvHead::leftjoin('tJvDvBodyDetail', function ($join) {
            $join->on('tJvDvhead.brcode', '=', 'tJvDvBodyDetail.brcode')
                ->on('tJvDvhead.jvnumber', '=', 'tJvDvBodyDetail.jvnumber');
        })
            ->where('tJvDvHead.brcode', $request->brcode)
            ->where('dvnumber', '')
            ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
            ->where('acctcode', $wtaxcode)
            ->where('credit', '>', 0)
            ->whereNotIn('tJvDvHead.jvnumber', [DB::raw("SELECT jvnumber FROM tDvHead WHERE brcode =" . $request->brcode)])
            ->get();

        if (count($getJvDvHead) > 0) {
            foreach ($getJvDvHead as $jvdvData) {
                $seq_no++;
                $src      = "J#" . $jvno1;
                $payer    = $jvdvData->taxpayer;
                $tin      = $jvdvData->tin;
                $chkpayee = str_replace('0', '1', substr(str_replace(' ', '', $tin), 0, 3));
                if (ctype_alpha($chkpayee)) {
                    $payer = $tin;
                    $tin   = trim($jvdvData->taxpayer);
                }
                $paypos = stripos($payer, "[");
                if ($paypos > 0) {
                    $payer = substr($payer, 0, $paypos);
                }
                $paypos = stripos($payer, "(");
                if ($paypos > 0) {
                    $payer = substr($payer, 0, $paypos);
                }
                $payer      = str_replace("xxx", "", $payer);
                $tin        = str_replace("-", "", $tin);
                $tin1       = substr($tin, 0, 9);
                $tin2       = str_pad(strval(intval(substr($tin, 9, 4))), 4, "0", STR_PAD_LEFT);
                $tinmust    = $tin1 . $tin2;
                $trate      = 0;
                $getAtcCode = RegAtcs::select('atc_code', 'rate')->where('atc_code', $tcode)->first();

                $tcode       = ! $getAtcCode ? 'WI140' : $getAtcCode->atc_code;
                $trate       = ! $getAtcCode ? '10' : $getAtcCode->rate;
                $credit      = round(floatval($jvdvData->credit), 2);
                $debit       = round(floatval($jvdvData->debit), 2);
                $tamt        = $debit > 0 ? ($debit * -1) : $credit;
                $gamt        = round($tamt / ($trate / 100), 2);
                $getTaxPayer = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                    ->where('tin', $tinmust)
                    ->first();
                if (! $getTaxPayer) {
                    $lenme = strlen(trim($payer));
                    $addr1 = "";
                    $addr2 = "";
                    $uid   = 0;
                    if ($lenme > 0) {
                        $getAddress = TaxPayers::select(DB::raw('RTRIM(address1) as addr1'), DB::raw('RTRIM(address2) as addr2'), 'uid', 'tin')
                            ->where(DB::raw("LEFT(regname," . $lenme . ")"), $payer)
                            ->orderby('uid')
                            ->first();
                        if ($getAddress) {
                            $addr1   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr1)));
                            $addr2   = strtoupper(str_replace(",", "", str_replace(".", "", $getAddress->addr2)));
                            $uid     = intval($getAddress->uid);
                            $tinmust = trim($getAddress->tin);
                        }
                    }
                } else {
                    $addr1 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr1)));
                    $addr2 = strtoupper(str_replace(",", "", str_replace(".", "", $getTaxPayer->addr2)));
                    $uid   = intval($getTaxPayer->uid);
                }
                if ($tamt != 0) {
                    $final_data[] = [
                        "Seq"       => $seq_no,
                        "ContNo"    => "",
                        "DvNo"      => "",
                        "RefDoc"    => $src,
                        "Tin"       => $tinmust,
                        "RegName"   => is_null($payer) || $payer == "" ? "" : $payer,
                        "Add1"      => $addr1,
                        "Add2"      => $addr2,
                        "Gross"     => $gamt,
                        "TaxCode"   => $tcode,
                        "TaxRate"   => $trate,
                        "TaxAmount" => $tamt,
                        "tinuid"    => $uid,
                    ];
                }
            }
        } //end of creating final data

        $seq_no = 0;
        $sorted = collect($final_data)
            ->sortBy([
                ['DvNo', 'asc'],
                ['ContNo', 'asc'],
            ])
            ->values();

        $sorted->transform(function ($item) use (&$seq_no) {
            if ($item['TaxAmount'] != 0) {
                $item['Seq'] = ++$seq_no;
            }

            return $item;
        });

        $sorted->transform(function ($item) use (&$seq_no) {
            if ($item['TaxAmount'] == 0) {
                $item['Seq'] = ++$seq_no;
            }

            return $item;
        });

        try {
            DB::connection('tfinance')->beginTransaction();
            WTax::where('origbrcode', $request->brcode)
                ->where('tax_month', $request->dateTo)
                ->where('modified', 0)
                ->delete();

            foreach ($sorted as $data) {
                $checking = WTax::select('dvnumber')
                    ->where('origbrcode', $request->brcode)
                    ->where('tax_month', $request->dateTo)
                    ->where('contnumber', $data['ContNo'])
                    ->where('dvnumber', $data['DvNo'])
                    ->where('refdoc', $data['RefDoc'])
                    ->where('tin', $data['Tin'])
                    ->where('modified', 1)
                    ->first();
                if (! $checking) {
                    WTax::create([
                        'origbrcode'      => $request->brcode,
                        'brcode'          => $request->brcode,
                        'contnumber'      => $data['ContNo'],
                        'dvnumber'        => $data['DvNo'],
                        'refdoc'          => $data['RefDoc'],
                        'tax_month'       => $request->dateTo,
                        'seq_no'          => $data['Seq'],
                        'recnum'          => $data['Seq'],
                        'tin'             => $data['Tin'],
                        'registered_name' => $data['RegName'],
                        'address1'        => $data['Add1'],
                        'address2'        => $data['Add2'],
                        'grossamt'        => $data['Gross'],
                        'taxcode'         => $data['TaxCode'],
                        'taxrate'         => $data['TaxRate'],
                        'taxamt'          => $data['TaxAmount'],
                        'tinuid'          => $data['tinuid'],
                        'remarks'         => "",
                        'modified'        => 1,
                        'isDeleted'       => 0,
                    ]);
                }
            }

            //    Summary
            $dvgtotal  = 0;
            $jvgtotal  = 0;
            $getArComm = ArCommApplied::selectRaw("DISTINCT(contractnumber) , cadate")
                ->where('bookcode', $request->brcode)
                ->whereBetween('cadate', [$request->dateFrom, $request->dateTo])
                ->orderby('contractnumber')
                ->get();

            foreach ($getArComm as $arCommData) {
                $getSumWtax = ArCommApplied::select(DB::raw("SUM(wtax) as total1"))
                    ->where('bookcode', $request->brcode)
                    ->where('cadate', $arCommData->cadate)
                    ->where('contractnumber', $arCommData->contractnumber)
                    ->first();
                $wtaxTotal = 0;
                if ($getSumWtax) {
                    $wtaxTotal = is_null($getSumWtax->total1) ? 0 : round(floatval($getSumWtax->total1), 2);
                }
                $dvgtotal += $wtaxTotal;

                $getWtax = WTax::selectRaw("contnumber, remarks")
                    ->where('brcode', $request->brcode)
                    ->where('contnumber', $arCommData->contractnumber)
                    ->where('tax_month', $request->dateTo)
                    ->where(function ($query) use ($request) {
                        $query->where('dvtotal', '=', 0)
                            ->orwhereNull('dvtotal');
                    })
                    ->first();
                if ($getWtax) {
                    $cn  = is_null($getWtax->contnumber) ? "" : trim($getWtax->contnumber);
                    $rem = is_null($getWtax->remarks) ? "" : trim($getWtax->remarks);
                    WTax::where('dvtotal', $wtaxTotal)
                        ->where('tax_month', $request->dateTo)
                        ->where('contnumber', $cn)
                        ->where('remarks', $rem)
                        ->update([
                            'dvtotal' => $wtaxTotal,
                        ]);
                }
            }

            //Total From DV
            $getAllWtax = WTax::selectRaw("dvnumber,brcode")
                ->where('origbrcode', $request->brcode)
                ->where('tax_month', $request->dateTo)
                ->where('dvnumber', '!=', '')
                ->orderby('dvnumber')
                ->get();

            foreach ($getAllWtax as $wtaxData) {
                $getSums = DVBody::selectRaw("SUM(debit) as total1, SUM(credit) as total2")
                    ->where('brcode', $request->brcode)
                    ->whereIN('acctcode', [$wtaxcode, '02115'])
                    ->where('dvnumber', $wtaxData->dvnumber)
                    ->first();
                $dr      = is_null($getSums->total1) || ! $getSums ? 0 : round(floatval($getSums->total1), 2);
                $cr      = is_null($getSums->total2) || ! $getSums ? 0 : round(floatval($getSums->total2), 2);
                $dvtotal = $cr - $dr;

                $getSumJvDvBody = JvDvBody::selectRaw("SUM(debit) as total1,SUM(credit) as total2")
                    ->where('brcode', $request->brcode)
                    ->whereIN('acctcode', [$wtaxcode, '02115'])
                    ->whereIN('jvnumber', [DB::raw("SELECT jvnumber FROM tdvhead WHERE brcode=" . $request->brcode . " AND dvnumber=" . $wtaxData->dvnumber . " AND cancelled = 0 AND LEFT(jvnumber,2) = '20'")])
                    ->first();
                $dr      = is_null($getSumJvDvBody->total1) || ! $getSumJvDvBody ? 0 : round(floatval($getSumJvDvBody->total1), 2);
                $cr      = is_null($getSumJvDvBody->total2) || ! $getSumJvDvBody ? 0 : round(floatval($getSumJvDvBody->total2), 2);
                $jvtotal = $cr - $dr;

                if ($request->brcode == $wtaxData->brcode) {
                    $dvgtotal += $dvtotal;
                    $jvgtotal += $jvtotal;
                }

                WTax::where('brcode', $request->brcode)
                    ->where('dvnumber', $wtaxData->dvnumber)
                    ->where('tax_month', $request->dateTo)
                    ->update([
                        'dvtotal' => $dvtotal,
                        'jvtotal' => $jvtotal,
                    ]);
            }

            DB::connection('tfinance')->commit();

            $getWtaxReports = WTax::selectRaw("seq_no as Seq,contnumber as ContNo,dvnumber as DvNo,refdoc as RefDoc,brcode as Br,tin as Tin,registered_name as RegName,address1  as Add1,address2 as Add2,grossamt as Gross, taxcode as TaxCode, taxrate as TaxRate, taxamt as TaxAmount,COALESCE(isDeleted,0) as isDeleted,tinuid,uid")
                ->where('brcode', $request->brcode)
                ->where('tax_month', $request->dateTo)
                ->where('taxamt', '!=', 0)
                ->where(DB::raw('COALESCE(isDeleted,0)'), 0)
                ->orderby('seq_no')
                ->get();
            return response()->json(['message' => 'WTax Prooflist extracted successfully', 'Rows' => $getWtaxReports, 'Posted' => 0, 'success' => true]);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
        //   return;
    }
}
