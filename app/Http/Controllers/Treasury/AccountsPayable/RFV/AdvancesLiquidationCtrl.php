<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\AccountsPayable\VoucherEditGuard;
use App\Http\Controllers\Helpers\UtilitiesController;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use App\Models\Treasury\RegAtcs;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\select;

class AdvancesLiquidationCtrl extends Controller
{
    public function getDashboard(Request $request)
    {
        $initial_data = RFVHead::selectRaw("tjvhead.jvnum, tjvhead.jvdate, trfvhead.rfvnum, trfvhead.rfvdate, tjvhead.Posted, tjvhead.Cancelled, tJvHead.Preparedby, trfvhead.brcode")
            ->join("tjvhead", function ($query) {
                $query->on("trfvhead.rfvnum", "=", "tjvhead.rfvnum")
                    ->on("trfvhead.jvnum", "=", "tjvhead.jvnum");
            })
            ->join("tHOacct", "trfvhead.brcode", "=", "tHOacct.brcode")
            ->whereBetween("tjvhead.jvdate", [$request->datefrom, $request->dateto])
            ->where("tHOacct.empid", $request->empid);
        if ($request->filled('brcode') && $request->brcode !== '1234') {
            $initial_data->where('trfvhead.brcode', $request->brcode);
        }
        return response()->json($initial_data->get());
    }

    public function cancelAL(Request $request)
    {
        //validate if with jvnum or brcode
        $validator = Validator::make($request->all(), [
            'jvnum' => 'required',
            'brcode' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        //check if jv exists

        $exists = JvHead::select('cancelled', 'posted')
            ->where("jvnum", $request->jvnum)
            ->where("brcode", $request->brcode)
            ->first();

        if (empty($exists)) {
            return response()->json(['message' => 'No record found.'], 422);
        }

        if ($exists->posted == 1 || $exists->cancelled == 1) {
            return response()->json(['message' => 'Cannot cancel this AL.'], 422);
        }


        DB::connection('tfinance')->beginTransaction();
        try {

            JvHead::where("jvnum", $request->jvnum)
                ->where("brcode", $request->brcode)
                ->update([
                    "cancelled" => 1,
                    "cancelledby" => $request->empid . ' ("' . Carbon::now()->format("m/d/Y") . '" ' . date('H:i:s') . ')',
                ]);

            RFVHead::where("jvnum", $request->jvnum)
                ->where("brcode", $request->brcode)
                ->update([
                    "jvnum" => 0,
                    "posted" => 0,
                ]);

            DB::connection('tfinance')->commit();
            return response()->json(["message" => "Successfully Cancelled!"]);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function getMaxJV($brcode)
    {
        $jv = JVHead::selectRaw("MAX(jvnum) as jvnum")->where("brcode", $brcode)->first();
        return $jv ? intval($jv->jvnum) + 1 : 1;
    }

    private function convertStrAmount($amount)
    {
        if (!$amount || $amount == "") return 0;
        if (!str_contains($amount, ",")) return floatval($amount);
        return floatval(str_replace(",", "", $amount));
    }

    public function saveAL(Request $request)
    {
        if ($request->jvnum) {
            VoucherEditGuard::branch($request, $request->brcode);
        }
        try {
            $jvnum = $request->jvnum ?? $this->getMaxJV($request->brcode);
            DB::connection("tfinance")->transaction(function () use ($request, $jvnum) {
                if ($request->jvnum) {
                    $head = JvHead::where('jvnum', $jvnum)->where('brcode', $request->brcode)
                        ->where('rfvnum', $request->rfvnum)->lockForUpdate()->first();
                    VoucherEditGuard::check($request, $head, 'AL');
                }
                $intial_rfv = RFVHead::where("rfvnum", $request->rfvnum)->where("brcode", $request->brcode);
                $rfv = (clone $intial_rfv)->select("posted")->first();
                $jvdate = Carbon::parse($request->datenow);

                if (!$request->jvnum) {
                    JvHead::create($request->all() + [
                        "jvnum" => $jvnum,
                        "jvdate" => (clone $jvdate)->format("Y-m-d"),
                        "amount" => $this->convertStrAmount($request->rfvamount),
                        "printed" => 1,
                        "posted" => $rfv->posted,
                        "cancelled" => 0,
                        "remarks" => $request->brcode . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')',
                        "addedby" => $request->empid . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')'
                    ]);

                    (clone $intial_rfv)->update(["jvnum" => $jvnum]);
                } else {
                    JvHead::where("jvnum", $jvnum)->where("brcode", $request->brcode)->update([
                        "jvdate" => (clone $jvdate)->format("Y-m-d"),
                        "amount" => str_replace(',', '', $request->rfvamount),
                        "editedby" => $request->empid . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')',
                        "particular" => $request->particular,
                        "checkedby" => $request->checkedby,
                        "checkedpos" => $request->checkedpos,
                        "approvedby" => $request->approvedby,
                        "approvedpos" => $request->approvedpos,
                    ]);
                }

                JvBody::where("jvnum", $jvnum)->where("brcode", $request->brcode)->delete();

                foreach ($request->alform as $jv) {
                    JvBody::create([
                        "jvnum" => $jvnum,
                        "acctcode" => $jv["acctcode"] ?? "",
                        "acctname" => $jv["acctname"] ?? "",
                        "gross" => $jv["gross"],
                        "debit" => $jv["debit"] ?? 0,
                        "credit" => $jv["credit"] ?? 0,
                        "paidto" => $jv["paidto"] ?? "",
                        "tin" => $jv["tin"] ?? "",
                        "brcode" => $request->brcode
                    ]);
                }
            });

            RFVHead::where("rfvnum", $request->rfvnum)->where("brcode", $request->brcode)->update(['posted' => 1]);

            $message = $request->jvnum ? "Please Re-Print AL No. $request->jvnum and RRF No. $request->rfvnum in the branch." : "Successfully Save!";

            return response()->json(["message" => $message, "status" => 201, "jvnum" => $jvnum]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function checkIfValid($rfvnum, $brcode)
    {
        $initial_query = RFVBody::where("rfvnum", $rfvnum)->where("brcode", $brcode);
        $branch = LBBranch::where("brcode", $brcode)->first();

        if ((clone $initial_query)->count() == 0) return response()->json(["message" => "No record found..", "status" => 401]);
        if ((clone $initial_query)->count() < 2) return response()->json(["message" => "Can't create AL..", "status" => 401]);

        $second_query = (clone $initial_query)->where("acctname", "like", "%Advances%")->count();

        if ($second_query == 0) return response()->json(["message" => "Can't create AL..", "status" => 401]);

        $jv = JvHead::selectRaw("posted, jvnum, cancelled")->where("rfvnum", $rfvnum)->where("brcode", $brcode)->orderbyDesc("jvdate")->first();
        if (!$jv || $jv->cancelled == 1) return response()->json(["message" => "Continue", "status" => 201]);

        if ($jv->posted == 1) return response()->json(["message" => "AL already posted..", "status" => 401]);
        return response()->json(["message" => "There's an existing record..", "status" => 401]);
    }

    public function getParticulars()
    {
        return response()->json(RegAtcs::select("atc_code", "description")->whereIN("atc_code", ["WI140", "WC140"])->get());
    }

    public function getInitialData($rfvnum, $brcode)
    {
        $util = new UtilitiesController;
        $jv = JvHead::where("brcode", $brcode)->orderByDesc("jvnum")->first();
        $rfv = RFVHead::where("rfvnum", $rfvnum)->where("brcode", $brcode)->first();


        if (!empty($rfv) && $rfv?->rfvamount == 0) {
            $rfvamount = RFVBody::where("rfvnum", $rfvnum)
                ->where("brcode", $brcode)
                ->where('acctname', 'REVOLVING FUND')
                ->sum(DB::raw("credit + debit"));

            $rfv->rfvamount = $rfvamount;
        }

        return response()->json([
            'alform' => [],
            "recipient" => $util->trimOrNull($rfv->recipient),
            "particular" => $util->trimOrNull($rfv->particular),
            "rfvamount" => $rfv ? number_format(floatval($rfv->rfvamount), 2, '.', ',') : 0,
            "preparedby" => $jv ? $util->trimOrNull($jv->preparedby) : "",
            "preparedpos" => $jv ? $util->trimOrNull($jv->preparedpos) : "",
            "checkedby" => $jv ? $util->trimOrNull($jv->checkedby) : "",
            "checkedpos" => $jv ? $util->trimOrNull($jv->checkedpos) : "",
            "approvedby" => $jv ? $util->trimOrNull($jv->approvedby) : "",
            "approvedpos" => $jv ? $util->trimOrNull($jv->approvedpos) : "",
        ]);
    }

    public function getAL(Request $request, string $rfvnum, string $brcode, string $jvnum)
    {
        $brcode = VoucherEditGuard::branch($request, $brcode);
        $editableHead = JvHead::where('jvnum', $jvnum)->where('brcode', $brcode)
            ->where('rfvnum', $rfvnum)->first();
        VoucherEditGuard::check($request, $editableHead, 'AL');
        $util = new UtilitiesController;
        $head = JvHead::selectRaw("RTRIM(recipient) as recipient, RTRIM(particular) as particular, RTRIM(particular) as description, CAST(amount as float) as rfvamount, RTRIM(preparedby) as preparedby, RTRIM(preparedpos) as preparedpos, RTRIM(checkedby) as checkedby, RTRIM(checkedpos) as checkedpos, RTRIM(approvedby) as approvedby, RTRIM(approvedpos) as approvedpos, RTRIM(lbbranch.BrLoc) as branch")
            ->leftJoin("pis.dbo.lbbranch", "lbbranch.brcode", "=", "tjvhead.brcode")
            ->where("tjvhead.brcode", $brcode)
            ->where("jvnum", $jvnum)
            ->where("rfvnum", $rfvnum)
            ->first();
        if (!$head || empty($head) || $head == null) return response()->json(["message" => "No AL found!"], 400);

        $body = JvBody::where("brcode", $brcode)->where("jvnum", $jvnum)->get();
        if (count($body) <= 0) return response()->json(["message" => "No AL found!"], 400);

        $alform = collect($body)->map(function ($item) use ($util) {
            $item->acctcode = $util->trimOrNull($item?->acctcode);
            $item->acctname = $util->trimOrNull($item?->acctname);
            $item->paidto = $util->trimOrNull($item?->paidto);
            $item->particulars = $util->trimOrNull($item?->details);
            $item->gross = $item->gross ?? 0;
            $item->debit = $item->debit ?? 0;
            $item->credit = $item->credit ?? 0;

            return $item;
        });

        return response()->json([...$head->toArray(), "alform" => $alform]);
    }

    public function getCOA($brcode)
    {
        $branch = LBBranch::selectRaw("RTRIM(mydb) as mydb, Company")->where("brcode", $brcode)->first();
        $initial_query = DB::connection($branch->Company != "EGMPC" ? strtolower($branch->mydb) : "tfinance")->table("lbCoA")->selectRaw("acctcode as cde, acctname as nme")->orderBy("acctcode");
        if ($branch->Company != "EGMPC") return response()->json($initial_query->get());
        return response()->json($initial_query->where("status", 1)->get());
    }

    public function getPrintData(Request $request)
    {
        $head = RFVHead::selectRaw("tjvhead.*, tjvhead.jvdate, trfvhead.chkdate, trfvhead.rfvdate, trfvhead.chknumber")
            ->join("tjvhead", function ($query) {
                $query->on("trfvhead.rfvnum", "=", "tjvhead.rfvnum")
                    ->on("trfvhead.jvnum", "=", "tjvhead.jvnum");
            })
            ->where("trfvhead.rfvnum", $request->rfvnum)
            ->where("tjvhead.jvnum", $request->jvnum)
            ->first();

        $body_initial = JvBody::where("brcode", $request->brcode)
            ->where("jvnum", $request->jvnum)->groupBy("acctcode", "acctname");

        $credits = (clone $body_initial)->selectRaw("sum(credit) as credit, 0 as debit, acctcode, acctname")->where("debit", 0)->get()->toArray();
        $debits = (clone $body_initial)->selectRaw("0 as credit, sum(debit) as debit, acctcode, acctname")->where("credit", 0)->get()->toArray();

        $body = array_merge($debits, $credits);

        $branch = LBBranch::where("brcode", $request->brcode)->first();

        return Pdf::loadView("Treasury.PrintingForms.AccountsPayable.AdvancesLiquidation", ["head" => $head, "body" => $body, "branch" => $branch])->setPaper("letter", "portrait")->stream("advances-liquidation.pdf");
    }

    public function compute($acctcode, $tin)
    {
        $regacts = RegAtcs::select("rate")->where("atc_code", $acctcode);
    }
}
