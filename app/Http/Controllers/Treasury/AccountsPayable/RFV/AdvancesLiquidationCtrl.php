<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        return response()->json($request->brcode == "1234" ? $initial_data->get() : $initial_data->where("trfvhead.brcode", $request->brcode)->get());
    }

    public function getMaxJV($brcode)
    {
        $jv = JVHead::selectRaw("MAX(jvnum) as jvnum")->where("brcode", $brcode)->first();
        return $jv ? intval($jv->jvnum) + 1 : 1;
    }

    public function saveAL(Request $request)
    {
        try {
            $jvnum = $request->jvnum ?? $this->getMaxJV($request->brcode);
            DB::connection("finance")->transaction(function () use ($request, $jvnum) {
                $intial_rfv = RFVHead::where("rfvnum", $request->rfvnum)->where("brcode", $request->brcode);
                $rfv = (clone $intial_rfv)->select("posted")->first();
                $jvdate = Carbon::parse($request->datenow);

                if ($request->save == 1) {
                    JvHead::create($request->all() + [
                        "jvnum" => $jvnum,
                        "jvdate" => (clone $jvdate)->format("Y-m-d 00.00.00.000"),
                        "printed" => 1,
                        "posted" => $rfv->posted,
                        "cancelled" => 0,
                        "remarks" => $request->brcode . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')',
                        "addedby" => $request->empid . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')'
                    ]);

                    (clone $intial_rfv)->update(["jvnum" => $jvnum]);
                } else {
                    JvHead::where("jvnum", $jvnum)->where("brcode", $request->brcode)->update([
                        "jvdate" => (clone $jvdate)->format("Y-m-d 00.00.00.000"),
                        "editedby" => $request->empid . ' ("' . (clone $jvdate)->format("m/d/Y") . '" ' . date('H:i:s') . ')',
                        "particular" => $request->particular,
                        "checkedby" => $request->checkedby,
                        "checkedpos" => $request->checkedpos,
                        "approvedby" => $request->approvedby,
                        "approvedpos" => $request->approvedpos,
                    ]);
                }

                JvBody::where("jvnum", $request->jvnum)->where("brcode", $request->brcode)->delete();

                foreach ($request->jvs as $jv) {
                    JvBody::create($jv);
                }
            });

            $message = $request->jvnum ? "Please Re-Print AL No. $request->jvnum and RRF No. $request->rfvnum in the branch." : "Successfully Save!";

            return response()->json(["message" => $message, "status" => 201, "jvnum" => $jvnum]);
        } catch (\Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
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

        return Pdf::loadView("treasury.PrintingForms.AccountsPayable.AdvancesLiquidation", ["head" => $head, "body" => $body, "branch" => $branch])->setPaper("letter", "portrait")->stream("advances-liquidation.pdf");
    }
}
