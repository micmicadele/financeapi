<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Helpers\UtilitiesController;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\DvCheckTransmit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckPrepController extends Controller
{
    public function getBanks($brcode)
    {
        return response()->json(CheckBook::selectRaw("bankname as bank, chknumfr as chkfrom, chknumto as chkto, lastchknum as lastchk, acctcode, acctnum")->where("brcode", $brcode)->orderBy("bankname")->orderBy("acctnum")->get());
    }

    public function getTransmitDV()
    {
        $brcode = ['001', '800', '801', '802', '803', '804', '805', '806', '807', '808', '809', '810'];

        $first_query = DVHead::selectRaw("tdvhead.brcode, '-' as bank,  '-' as checknumber, tDvHead.dvnumber, dvdate, payee, (tDvBody.credit) AS checkamount")
            ->leftJoin("tDvBody", function ($query) {
                $query->on("tDvHead.brcode", "=", "tDvBody.brcode")
                    ->on("tDvHead.dvnumber", "=", "tDvBody.dvnumber");
            })
            ->whereNotIn("tdvhead.brcode", $brcode)
            ->whereDate("dvdate", ">=", "2023-08-01")
            ->whereIn("acctcode", ['200 100', '200 200'])
            ->where("cancelled", 0)
            ->where("credit", ">", 0)
            ->whereRaw("tDvHead.dvnumber NOT IN (SELECT dvnumber FROM tDvChkData where tdvchkdata.brcode=tdvhead.brcode and checkstatus<>5 )")
            ->orderBy("tDvHead.dvnumber")
            ->get()->toArray();

        $initial_query = DVCheckData::selectRaw("brcode, bank, checknumber, checkdate, checkamount, dvnumber, payee")
            ->whereNotIn("brcode", $brcode)
            ->whereYear("checkdate", ">=", 2024)
            ->orderBy("checknumber");

        $second_query = (clone $initial_query)->where("checkstatus", 0)->get()->toArray();
        $third_query = (clone $initial_query)->where("checkstatus", 2)->whereIn("transmitfor", ['AUDIT', 'ADMIN'])->get()->toArray();

        return response()->json(array_merge($first_query, $second_query, $third_query));
    }

    public function getDashboard(Request $request)
    {
        $intial_query = DVCheckData::selectRaw("tDvChkData.BrCode, BrLoc, DVNumber, CheckNumber, Bank, CheckDate, CheckAmount, CheckStatus, Payee")
            ->join("tHoAcct", "tDvChkData.BrCode", "=", "tHoAcct.BrCode")
            ->join("pis.dbo.lbbranch", "lbbranch.BrCode", "=", "tHoAcct.brcode")
            ->where("tHoAcct.empid", $request->empid)
            ->whereBetween("checkdate", [$request->datefrom, $request->dateto])
            ->orderByDesc("checkdate");
        return response()->json($request->brcode == 1234 ? (clone $intial_query)->get() : (clone $intial_query)->where("tDvChkData.brcode", $request->brcode)->get());
    }

    public function getCheckData(Request $request)
    {
        return response()->json(DVCheckData::where([["checknumber", $request->checknumber], ["bank", $request->bank], ["accountnumber", $request->accountnumber]])->first());
    }

    // Will check if checknumber has been previously used for other or selected DV
    public function checkForm(Request $request)
    {
        try {
            $chckdata = DVCheckData::where("checknumber", $request->checknumber)->where("bank", $request->bank)->where("accountnumber", $request->acctnum)->first();
            if ($chckdata) return response()->json(["message" => "The check number has been previously used for DV #" . $chckdata->dvnumber, "status" => 401]);

            return response()->json(["message" => "Continue", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function saveCheckPrep(Request $request)
    {
        try {
            DB::connection("tfinance")->transaction(function () use ($request) {
                DVCheckData::updateOrCreate(
                    ["brcode" => $request->brcode, "dvnumber" => $request->dvnumber, "checkstatus" => 5],
                    [...$request->all(), "checkstatus" => 0, "remarks" => $request->empid . " [" . date('m-d-Y H:i:s') . "]"]
                );

                CheckBook::where("brcode", $request->brcode)
                    ->where("acctnum", $request->accountnumber)
                    ->update(["LastChkNum" => $request->checknumber]);

                $dvbody = DVBodyDetail::where("dvnumber", $request->dvnumber)->where("brcode", $request->brcode)->first();
                if ($dvbody) {
                    $initial_query = DVBodyDetail::where("dvnumber", $request->dvnumber)->where("tin", $request->tin)->where("acctcode", "02111");
                    $detail = (clone $initial_query)->first();
                    (clone $initial_query)->update([
                        "amtpaid" => floatval($detail) + $detail->amtpaid,
                        "checknumber" => $request->checknumber
                    ]);
                }

                DVHead::where("brcode", $request->brcode)
                    ->where("dvnumber", $request->dvnumber)
                    ->update(["posted" => 1]);
            });

            return response()->json(["message" => "Check preparation save successfully!", 'status' => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function saveTransmit(Request $request)
    {
        try {
            DB::connection("tfinance")->transaction(function () use ($request) {
                $library = new LibrariesCtrl;
                foreach ($request->dvchck as $dv) {
                    $branch = $library->getBranchDetails($dv["brcode"]);
                    DvCheckTransmit::create($dv + ["tfor" => $request->Signatory, "company" => $branch->company, "dvno" => $dv["dvnumber"], "chkno" => $dv["checknumber"], "chkamt" => $dv["checkamount"]]);

                    $intial_query = DVCheckData::where("brcode", $dv["brcode"])->where("dvnumber", $dv["dvnumber"]);
                    $dvchk = (clone $intial_query)->where(function ($query) use ($dv) {
                        $query->where("checknumber", $dv["checknumber"])->orWhere("checkstatus", 5);
                    })->first();

                    if ($dvchk) {
                        (clone $intial_query)->where("checknumber", $dv["checknumber"])->update([
                            "transmitdate" => Carbon::now(),
                            "transmitfreq" => $dvchk->transmitfreq + 1,
                            "transmitfor" => $request->Signatory
                        ]);

                        continue;
                    }

                    DVCheckData::create([
                        "brcode" => $dv["brcode"],
                        "dvnumber" => $dv["dvnumber"],
                        "bank" => "",
                        "accountnumber" => "",
                        "checkdate" => "",
                        "checknumber" => "",
                        "checkamount" => 0,
                        "checkstatus" => 5,
                        "payee" => $dv["payee"],
                        "tin" => "",
                        "transmitdate" => Carbon::now(),
                        "transmitfreq" => 1,
                        "transmitfor" => $request->Signatory,
                        "remarks" => "NO CHECK"
                    ]);
                }
            });
            return response()->json(["message" => "Transmital has been save successfully!", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function getPrintData(Request $request)
    {
        $util = new UtilitiesController;
        $dateformat = new DateHelperCtrl;
        $dvchkdata = DVCheckData::selectRaw("dvnumber, bank, checkdate as chkdate, checkamount as chkamt, payee")
            ->where("brcode", $request->BrCode)->where("bank", $request->Bank)->where("checknumber", $request->CheckNumber)->where("checkstatus", "<", 3)->first();

        if (!$dvchkdata) return response()->json(null);
        $dates = $dateformat->getDateFormats($dvchkdata->chkdate)->getData();
        return response()->json((object) [
            "payee" => $util->multi_str_replace(
                ["numsign1",  "ampersign1",],
                ["#", "&"],
                $dvchkdata->payee
            ),
            "amount" => number_format($dvchkdata->chkamt, 2),
            "str_amount" => strtoupper($util->convertNumberToCurrency($dvchkdata->chkamt)),
            "misc" => $dvchkdata->dvnumber . " : " . $request->CheckNumber,
            "day1" => substr($dates->day, 0, 1),
            "day2" => substr($dates->day, 1, 1),
            "month1" => substr($dates->month, 0, 1),
            "month2" => substr($dates->month, 1, 1),
            "year1" => substr($dates->year, 0, 1),
            "year2" => substr($dates->year, 1, 1),
            "year3" => substr($dates->year, 2, 1),
            "year4" => substr($dates->year, 3, 1),
        ]);
    }

    public function printCheckPrep(Request $request)
    {
        $print_data = (array) json_decode($request->data);
        return Pdf::loadView('treasury.PrintingForms.AccountsPayable.CheckPrep', [...$print_data])
            ->setPaper("letter", "landscape")
            ->stream("check-prep.pdf");
    }

    public function releaseCheckPrep(Request $request)
    {
        try {
            DVCheckData::where("brcode", $request->BrCode)->where("bank", $request->Bank)->where("checknumber", $request->CheckNumber)->update(["checkstatus" => 1, "releasedby" => $request->empid . " [" . date('m-d-Y H:i:s') . "]", "releasedon" => Carbon::now()->format("Y-m-d"), "receivedby" => $request->receivedby]);

            return response()->json(["message" => "Check preparation has been released successfully!", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 400]);
        }
    }

    public function forReleaseCheckPrep()
    {
        $print_data = DVCheckData::selectRaw("tDvChkData.brcode, dvnumber, checkamount, payee, checknumber, lbbranch.company, lbbranch.brloc")
            ->join("pis.dbo.lbbranch", "lbbranch.brcode", "=", "tDvChkData.brcode")
            ->whereDate("checkdate", ">=", "2020-06-01")
            ->where("checkstatus", 0)
            ->where("transmitfor", "FOR RELEASE")
            ->orderBy("lbbranch.company")
            ->orderBy("lbbranch.brloc")
            ->orderBy("payee")
            ->get();

        return Pdf::loadView("treasury.PrintingForms.AccountsPayable.ForRelease", ["data" => $print_data])->setPaper("polio", "portrait")->stream("TRANSMIT_" . date("mdY") . ".pdf");
    }
}
