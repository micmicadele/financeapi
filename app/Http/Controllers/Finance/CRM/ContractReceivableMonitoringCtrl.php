<?php

namespace App\Http\Controllers\Finance\CRM;

use App\Http\Controllers\Controller;
use App\Models\Finance\CancelContract;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRM;
use App\Models\Finance\RecallContract;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractReceivableMonitoringCtrl extends Controller
{
    //

    //-Unpost CRM (MIS Access Only)
    public function unpostCotract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        try {
            DB::transaction(function () use ($from, $to, $brcode) {
                $update = CRM::where('BookCode', $brcode)
                    ->whereDate('DateFrom', '>=', $from)
                    ->get();

                if (count($update)) {
                    $update->update(['posted' => 0]);
                }

                $crm = CRM::where('BookCode', $brcode)
                    ->whereDate('DateTo', '>', $to)
                    ->get();
                if (count($crm)) {
                    $crm->delete();
                }

                $record = ContractRecord::where('BookCode', $brcode)
                    ->whereDate('cutoffdate', '=>', $from)
                    ->get();
                if (count($record)) {
                    $record->delete();
                }

            });

            return response()->json(['message' => 'Branch code ' . $brcode . ' from ' . $from . ' to ' . $to . ' successfully unposted!']);
        } catch (\Exception $e) {
            //throw $th;
            return response()->json(['message' => $e->getMessage()], 400);
        }

    }

    public function cancelContract(Request $request)
    {
        $contract_no = $request->contract_no;
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        //-- Check if previously posted else tag contract as cancelled

        $posted = CRM::where("brcode", '=', $brcode)
            ->whereDate('datefrom', $from)
            ->where('Posted', 1)
            ->first();

        if ($posted) {
            return response()->json(['message' => 'CRM Record previously posted!'], 400);
        }

        $canceled = CancelContract::select('contractnumber')
            ->where("brcode", '=', $brcode)
            ->whereBetween('cancelDate', [$from, $to])
            ->first();

        if ($canceled) {
            return response()->json(['message' => 'Contract number ' . $contract_no . ' already tag as cancelled!'], 400);
        }

        $crm = CRM::select('ContDate', 'EndBal', 'TrivEndBal', 'Others')
            ->where('BookCode', '=', $brcode)
            ->whereDate('DateTo', '<', $to)
            ->orderBy('UniqueId', 'desc')
            ->first();

        if ($crm) {
            $contractDate = date("Y-m-d", strtotime($crm->ContDate));
            $endBal = $crm->TrivEndBal;
            $contractYear = intval($crm->Others);

            $insert = CancelContract::create([
                'brcode' => $brcode,
                'cancelDate' => $to,
                'ContractDate' => $contractDate,
                'contractnumber' => $contract_no,
                'ContractYear' => $contractYear,
                'lot_bal' => $endBal,
                'triv_bal' => $crm->TrivEndBal,
            ]);

        }

    }

    public function addContract(Request $request)
    {
        $contract_no = $request->contract_no;
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        // return response()->json($request->all());
        if ($request->action == "add") {
            $crj = CRJHead::select('contractnumber')
                ->where("brcode", '=', $brcode)
                ->whereBetween('ordate', [$from, $to])
                ->get();

            if (count($crj) > 0) {
                // return response()->json($crj);
            } else {
                return response()->json(['message' => "Contract number '.$contract_no.' not found on CRJ!"], 400);
            }

            //-- Check if previously posted else add recall contract
            $posted = CRM::where('bookcode', $brcode)
                ->whereDate('datefrom', $from)
                ->where('Posted', 1)
                ->first();

            if ($posted) {
                return response()->json(['message' => 'CRM Record previously posted!'], 400);
            }

            $recall = RecallContract::select('ContNumber')
                ->where('bookcode', $brcode)
                ->whereDate('RecallDate', $from)
                ->first();

            if ($recall) {
                return response()->json(['message' => "Contract number '.$contract_no.' already exist!"], 400);

            } else {
                $insert = RecallContract::create([
                    'BrCode' => $brcode,
                    'RecallDate' => $from,
                    'ContNumber' => $contract_no,
                ]);

                if ($insert) {
                    return response()->json(['message' => 'Contract number ' . $contract_no . ' Successfully Added!']);
                }
                return response()->json(['message' => "already exist!"]);
            }

        }
    }

    public function expansionCRM(Request $request)
    {

        $areaname = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('brcode', $request->brcode)
            ->where('BookCode', '!=', $request->brcode)
            ->whereDate('DateFrom', '>=', $request->date_from)
            ->whereDate('DateTo', '<=', $request->date_to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();

        return response()->json($areaname);

        $branch = LBBranch::select('BusName')
            ->where('brcode', '=', $request->brcode)
            ->get();

        if (count($branch) > 0) {
            return response()->json($branch);
        }

        return response()->json($request->all());

    }
}
