<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Helpers\UtilitiesController;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Gardens\IAPSReports\RFVHead;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\DvCheckTransmit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CheckPrepController extends Controller
{
    public function getCheckBanks($brcode)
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

    public function getVariousPayee(string $brcode, string $dvnumber)
    {
        $list = [];
        $various = DVChkVarious::selectRaw("payee, tin, amount")
            ->where("brcode", $brcode)
            ->where("dvnumber", $dvnumber)
            ->get();

        if (count($various) <= 0) return [];

        foreach ($various as $obj) {
            $dvcheck = DVCheckData::select("checkamount")
                ->where("brcode", $brcode)
                ->where("dvnumber", $dvnumber)
                ->where("payee", $obj->payee)
                ->where("checkstatus", "<", 3)
                ->first();

            if (empty($dvcheck)) continue;

            $paid = round($dvcheck?->checkamount ?? 0, 2);
            $balance = 0;

            if ($paid > $obj->amount) {
                $balance = $paid - $obj->amount;
            } else if ($paid < $obj->amount) {
                $balance = $obj->amount - $paid;
            }

            array_push($list, ["payee" => $obj->payee, "tin" => $obj->tin, "amt" => $balance]);
        }

        return $list;
    }

    public function getDvDetails(string $brcode, string $dvnumber)
    {
        $branch = LBBranch::select("company")->where("brcode", $brcode)->first();
        $paid = DVCheckData::where("brcode", $brcode)->where("dvnumber", intval($dvnumber))->where("checkstatus", "<", 3)->sum("checkamount");

        $paid = $paid ? floatval($paid) : 0.00;

        $dvnumber = str_pad(intval($dvnumber), 8, "0", STR_PAD_LEFT);

        $dv = DVHead::selectRaw("tDvHead.dvdate, tDvHead.payee, tDvBody.acctcode, tDvBody.credit, tDvHead.tin")
            ->leftJoin("tDvBody", function ($query) {
                $query->on("tDvHead.dvnumber", "=", "tDvBody.dvnumber")
                    ->on("tDvHead.brcode", "=", "tDvBody.brcode");
            })
            ->where("tDvHead.brcode", $brcode)
            ->where("tDvHead.dvnumber", $dvnumber)
            ->where("tDvHead.cancelled", 0)
            ->where("tDvBody.credit", ">", 0)
            ->get();

        if (count($dv) <= 0) {
            return response()->json(["payee" => "", "paidamount" => 0, "dvamount" => 0, "checkamount" => 0, "tin" => "xxx", "payees" => []]);
        }

        $payees = $this->getVariousPayee($brcode, $dvnumber);

        // -- Get first payee
        $payee = str_contains($dv[0]->payee, "[") ? preg_replace('/\[.*?\]/', '', $dv[0]->payee) : $dv[0]->payee;

        $dvamt = $balance = 0;
        $company = strtolower(trim($branch->company));
        foreach ($dv as $info) {
            $acctcode = trim($info->acctcode);
            $tin = trim($info->tin);
            $acde = explode("-", $acctcode);

            if ($company == "egmpc") {
                if ($acde[0] == "100 100" || $acde[0] == "200 100") {
                    if ($acctcode != "100 100-02-54") {
                        $dvamt += round(floatval($info->credit), 2);
                    }
                }
            }
            if ($company == "crematory" || $company == "garden paws") {
                if ($acde[0] == "100 100" || $acde[0] == "200 200") {
                    if ($acctcode != "100 100-02-54") {
                        $dvamt += round(floatval($info->credit), 2);
                    }
                }
            }
            if ($company == "mortuary") {
                if ($acde[0] == "100 100" || $acde[0] == "200 100") {
                    if ($acctcode != "100 100-01-05") {
                        $dvamt += round(floatval($info->credit), 2);
                    }
                }
            }
            if ($company == "ventures") {
                if ($acde[0] == "100 100" || $acde[0] == "200 200") {
                    if ($acctcode != "100 100-02-01" && $acctcode != "100 100-02-02") {
                        $dvamt += round(floatval($info->credit), 2);
                    }
                }
            }
            if ($company == "kia") {
                if ($acde[0] == "100 100" || $acde[0] == "200 200") {
                    if ($acctcode != "100 100-02-01") {
                        $dvamt += round(floatval($info->credit), 2);
                    }
                }
            }
            $balance = $dvamt - $paid;
        }
        return response()->json(["payee" => $payee, "paidamount" => $paid, "dvamount" => $dvamt, "tin" => $tin ?? 'xxx', "checkamount" => $balance, "payees" => $payees]);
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
                foreach ($request->dvchck as $dv) {
                    DVCheckData::updateOrCreate(
                        ["brcode" => $request->brcode, "accountnumber" => $request->acctnum, "dvnumber" => $dv['dvnumber'], "checkstatus" => 5],
                        [...$request->all(), "payee" => $dv["payee"], "tin" => $dv["tin"], "checkamount" => $dv["checkamount"], "dvnumber" => $dv['dvnumber'], "checkstatus" => 0, "remarks" => $request->empid . " [" . date('m-d-Y H:i:s') . "]"]
                    );

                    CheckBook::where("brcode", $request->brcode)
                        ->where("acctnum", $request->acctnum)
                        ->update(["LastChkNum" => $dv['checknumber']]);

                    $dvbody = DVBodyDetail::where("dvnumber", $dv['dvnumber'])->where("brcode", $request->brcode)->first();
                    if (!empty($dvbody)) {
                        $initial_query = DVBodyDetail::where("dvnumber", $dv['dvnumber'])->where("tin", $request->tin)->where("acctcode", "02111");
                        $detail = (clone $initial_query)->first();

                        if (!empty($detail)) {

                            (clone $initial_query)->update([
                                "amtpaid" => floatval($dv["checkamount"]) + $detail->amtpaid,
                                "checknumber" => $dv['checknumber']
                            ]);
                        }
                    }

                    DVHead::where("brcode", $request->brcode)
                        ->where("dvnumber", $dv['dvnumber'])
                        ->update(["posted" => 1]);
                }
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
                foreach ($request->checklist as $dv) {
                    $branch = $library->getBranchDetails($dv["brcode"]);
                    DvCheckTransmit::create($dv + ["tfor" => $request->Signatory, "company" => $branch->company, "dvno" => $dv["dvnumber"], "chkno" => $dv["checknumber"], "chkamt" => $dv["checkamount"], "sessionid" => $request->empid]);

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
        return Pdf::loadView('Treasury.PrintingForms.AccountsPayable.CheckPreparation.CheckPrep', [...$print_data])
            ->setPaper("letter", "portrait")
            ->stream("check-prep.pdf");
    }

    public function getForRelease()
    {
        return response()->json(DVCheckData::selectRaw("tDvChkData.brcode, dvnumber, checkamount, payee, checknumber, lbbranch.company, lbbranch.brloc, bank")
            ->join("pis.dbo.lbbranch", "lbbranch.brcode", "=", "tDvChkData.brcode")
            ->whereDate("checkdate", ">=", "2020-06-01")
            ->where("checkstatus", 0)
            ->where("transmitfor", "FOR RELEASE")
            ->orderBy("lbbranch.company")
            ->orderBy("lbbranch.brloc")
            ->orderBy("payee")
            ->get());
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

    public function releaseMultipleCheckPrep(Request $request)
    {
        try {
            foreach ($request->selected as $release) {
                DVCheckData::where("brcode", $release['brcode'])->where("bank", $release['bank'])->where("checknumber", $release['checknumber'])->update(["checkstatus" => 1, "releasedby" => $request->empid . " [" . date('m-d-Y H:i:s') . "]", "releasedon" => Carbon::now()->format("Y-m-d"), "receivedby" => $request->receivedby]);
            }
            return response()->json(["message" => "Check preparation has been released successfully!", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 400]);
        }
    }

    public function forReleaseCheckPrep()
    {
        return Pdf::loadView("treasury.PrintingForms.AccountsPayable.CheckPreparation.ForRelease", ["data" => $this->getForRelease()->getData()])->setPaper("polio", "portrait")->stream("TRANSMIT_" . date("mdY") . ".pdf");
    }

    public function printToBeTransmitted($empid)
    {
        $initial_query = DvCheckTransmit::where("sessionid", $empid)->orderBy("uid");
        $dvtransmit = (clone $initial_query)->get();
        if (count($dvtransmit) <= 0) return response()->json(["message" => "No record found!", "status" => 400]);

        $branch = LBBranch::select("BrLoc")->where("brcode", $dvtransmit[0]->brcode)->first();
        return Pdf::loadView("treasury.PrintingForms.AccountsPayable.CheckPreparation.Transmitted", ["branch" => $branch ? $branch->BrLoc : "", "data" => $dvtransmit])->setPaper("polio", "portrait")->stream("TRANSMIT_" . date("mdY") . ".pdf");
    }

    public function printDashboard(Request $request)
    {
        set_time_limit(0);
        try {
            $head = json_decode($request->head);
            $body = json_decode($request->body);
            $column = json_decode($request->column);
            $titles = ["disbursement" => "List Of Disbursements", "fundReceipt" => "List Of Fund Transfer Receipts", "releasedCheck" => "List Of Released Checks"];
            $head->title = $titles[$head->type];
            
            // Handle "ALL" branch case
            if ($head->brcode !== 'ALL') {
                $head->branch_details = LBBranch::where("brcode", $head->brcode)->first();
            } else {
                // For "ALL" branches, create a generic header
                $head->branch_details = (object)[
                    'BrLoc' => 'All Branches',
                    'Company' => 'All Branches'
                ];
            }

            // Add date range if provided
            if ($request->dateFrom && $request->dateTo) {
                $head->dateRange = (object)[
                    'from' => $request->dateFrom,
                    'to' => $request->dateTo
                ];
            }

            return Pdf::loadView("Treasury.PrintingForms.Dashboard.DashboardColumn", ["head" => $head, "body" => $body, "column" => $column])->setPaper("polio", "landscape")->stream("BankAccountReport.pdf");
        } catch (\Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), "status" => 401], 401);
        }
    }

    private function getPrintCheckData(Request $request)
    {
        $subquery = DB::connection("tfinance")->table("trfvhead as h")
            ->selectRaw("rfvnum, brcode, CASE
                            WHEN CHARINDEX('[', h.recipient) > 0
                            AND CHARINDEX(']', h.recipient) > CHARINDEX('[', h.recipient)
                            THEN LTRIM(RTRIM(
                                SUBSTRING(
                                    h.recipient,
                                    CHARINDEX('[', h.recipient) + 1,
                                    CHARINDEX(']', h.recipient) - CHARINDEX('[', h.recipient) - 1
                                )
                            ))
                            ELSE NULL
                        END AS RecipientTIN");

        $rfv = DB::connection("tfinance")
            ->table("trfvhead as h")
            ->selectRaw("h.BrCode, h.RfvNum, h.recipient, p.FirstName, p.MiddleName, p.LastName, p.Suffix, tin.RecipientTIN, h.chkdate")
            ->leftJoinSub($subquery, "tin", function ($join) {
                $join->on("tin.rfvnum", "=", "h.rfvnum")
                    ->on("tin.brcode", "=", "h.brcode");
            })
            ->leftJoin("tTaxPayer as p", function ($join) {
                $join->on("p.TIN", "=", "tin.RecipientTIN");
            })
            ->where("h.brcode", $request->BrCode)
            ->where("h.chknumber", $request->Reference)
            ->where("p.Individual", 1)
            ->whereNotNull("tin.RecipientTIN")
            ->get();

        return $rfv->transform(function ($o) {
            preg_match('/\[(.*?)\]/', $o->recipient, $match);
            $tin = $match[1] ?? null;

            $o->RecipientTIN = $tin;

            if ($o->FirstName) {
                $name = trim(
                    ($o->FirstName ?? '') . ' ' .
                        ($o->MiddleName ?? '') . ' ' .
                        ($o->LastName ?? '') .
                        ($o->Suffix ? ' ' . $o->Suffix : '')
                );

                $o->PayTo = preg_replace('/\s+/', ' ', $name);
            } else {
                $o->PayTo = preg_replace(
                    '/\[(.*?)\]/',
                    '',
                    $o->recipient
                );
            }

            return $o;
        });
    }

    public function printCheck(Request $request)
    {
        set_time_limit(0);
        $util = new UtilitiesController;
        $dateformat = new DateHelperCtrl;
        $rfv = $this->getPrintCheckData($request)->first();
        $now = Carbon::now();

        $dates = $dateformat->getDateFormats($now)->getData();

        if ($request->CheckDate) {
            $checkDate = Carbon::createFromFormat('Y-m-d', $request->CheckDate);
            $dates = $dateformat->getDateFormats($checkDate)->getData();
        }

        $payee = $request->PayTo;
        $amount = $request->Amount;
        if ($rfv) {
            $amount = RFVBody::where("rfvnum", $rfv->RfvNum)->where("brcode", $rfv->BrCode)->sum("credit");
            $payee = $rfv->PayTo;
        }

        return Pdf::loadView('Treasury.PrintingForms.AccountsPayable.CheckPreparation.CheckPrep', [
            "payee" => $util->multi_str_replace(
                ["numsign1",  "ampersign1",],
                ["#", "&"],
                $payee
            ),
            "amount" => number_format($amount, 2),
            "str_amount" => strtoupper($util->convertNumberToCurrency($amount)),
            "misc" => $request->Reference,
            "day1" => substr($dates->day, 0, 1),
            "day2" => substr($dates->day, 1, 1),
            "month1" => substr($dates->month, 0, 1),
            "month2" => substr($dates->month, 1, 1),
            "year1" => substr($dates->year, 0, 1),
            "year2" => substr($dates->year, 1, 1),
            "year3" => substr($dates->year, 2, 1),
            "year4" => substr($dates->year, 3, 1),
        ])
            ->setPaper("letter", "portrait")
            ->stream("check-prep.pdf");
    }

    public function printBankAccount(Request $request)
    {
        set_time_limit(0);
        try {
            $body = json_decode($request->body);
            $header = json_decode($request->header);
            
            // Handle "ALL" branch case
            if ($header->brcode !== 'ALL') {
                $header->branch_details = LBBranch::where("brcode", $header->brcode)->first();
            } else {
                // For "ALL" branches, create a generic header
                $header->branch_details = (object)[
                    'BrLoc' => 'All Branches',
                    'Company' => 'All Branches'
                ];
            }

            // Add date range if provided
            if ($request->dateFrom && $request->dateTo) {
                $header->dateRange = (object)[
                    'from' => $request->dateFrom,
                    'to' => $request->dateTo
                ];
            }

            return Pdf::loadView("Treasury.PrintingForms.Dashboard.BankAccountReport", ["head" => $header, "body" => $body])->setPaper("polio", "landscape")->stream("BankAccountReport.pdf");
        } catch (\Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), "status" => 401], 401);
        }
    }

    // -- Delete after print transmitted list
    public function deleteTransmitted($empid)
    {
        return DvCheckTransmit::where("sessionid", $empid)->delete();
    }

    //check extraction for check prep
    public function extractChecks(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'UserID' => 'required',
            'start_period' => 'required',
            'end_period' => 'required',
            'type' => 'required|in:summary,detailed',
        ], [
            'UserID.required' => 'You are not authorized to make this request, please try again!',
            'start_period.required' => 'Please indicate complete date period!',
            'end_period.required' => 'Please indicate complete date period!',
            'type.required' => 'Please indicate the type of data you want to extract',
            'type.in' => 'Invalid extraction type.',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 422);
        }

        $access = HoAcct::query()
            ->where('program', 'treasury')
            ->where('empid', $request->UserID)
            ->select('brcode');

        try {

            $query = DVCheckData::query()
                ->join('tDvHead as dv', function ($join) {
                    $join->on('dv.dvnumber', '=', 'tDvChkData.dvnumber')
                        ->on('dv.brcode', '=', 'tDvChkData.brcode');
                })
                ->leftJoin(
                    'PIS.dbo.lbBranch as branch',
                    'dv.brcode',
                    '=',
                    'branch.BrCode'
                )
                ->whereBetween(
                    'tDvChkData.checkdate',
                    [$request->start_period, $request->end_period]
                )
                ->whereIn('dv.brcode', $access);

            // Check status filter
            if ($request->filled('checkstatus')) {
                $query->where(
                    'tDvChkData.checkstatus',
                    $request->checkstatus
                );
            }

            if ($request->type === 'detailed') {

                $query->selectRaw("
            branch.BrLoc,
            tDvChkData.bank,
            tDvChkData.accountnumber,
            dv.dvnumber,
            dv.dvdate,
            tDvChkData.checknumber,
            CAST(tDvChkData.checkdate AS date) AS checkdate,
            CASE
                WHEN tDvChkData.checkstatus = 0 THEN 'Prepared'
                WHEN tDvChkData.checkstatus = 1 THEN 'Released'
                WHEN tDvChkData.checkstatus = 2 THEN 'Cleared'
                WHEN tDvChkData.checkstatus = 3 THEN 'Bounced'
                WHEN tDvChkData.checkstatus = 4 THEN 'Cancelled'
                WHEN tDvChkData.checkstatus = 5 THEN 'Transmitted'
                ELSE 'Unknown'
            END AS check_status,
            dv.particulars,
            tDvChkData.checkamount
        ");

                $data = $query
                    ->orderBy('branch.BrLoc')
                    ->orderBy('tDvChkData.bank')
                    ->orderBy('tDvChkData.accountnumber')
                    ->orderBy('tDvChkData.checkdate')
                    ->orderBy('tDvChkData.checknumber')
                    ->get();
            } else {

                $query->selectRaw("
            branch.BrLoc,
            tDvChkData.bank,
            tDvChkData.accountnumber,
            SUM(tDvChkData.checkamount) AS checkamount
        ");

                $data = $query
                    ->groupBy(
                        'branch.BrLoc',
                        'tDvChkData.bank',
                        'tDvChkData.accountnumber'
                    )
                    ->orderBy('branch.BrLoc')
                    ->orderBy('tDvChkData.bank')
                    ->orderBy('tDvChkData.accountnumber')
                    ->get();
            }

            return response()->json(
                $data
            );
        } catch (QueryException | Exception $e) {
            report($e);
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getDVPayees(string $brcode, string $dvnumber)
    {
        $dvnum = str_pad((int) $dvnumber, 8, "0", STR_PAD_LEFT);
        $various = DVChkVarious::selectRaw('payee, payee as label, payee as value')
            ->where('dvnumber', '=', $dvnum)
            ->where('brcode', '=', $brcode)
            ->distinct()
            ->get();

        return response()->json($various);
    }
}
