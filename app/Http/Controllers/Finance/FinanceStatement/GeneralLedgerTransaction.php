<?php

namespace App\Http\Controllers\Finance\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\GeneralLedger;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TDGLTrans;
use App\Models\Libraries\Finance\TFGeneralLedger;
use App\Models\Libraries\Finance\TFINBudget;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Http\Request;

class GeneralLedgerTransaction extends Controller
{
    public function getChart(Request $request)
    {

        $rsChart = LBCoa::select('acctcode', 'acctname')->distinct()->orderBy('acctcode')->get()->toArray();
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $previousCutoffDate = Carbon::parse($cutoffdate)->subMonth()->toDateString();
        $nextcutoffdate = Carbon::parse($cutoffdate)->addMonth()->toDateString();
        $xyear = Carbon::parse($previousCutoffDate)->format('Y');



        foreach ($rsChart as $row) {
            $count = TFGeneralLedger::where('acctcode', '=', trim($row['acctcode']))
                ->whereDate('cutoffdate', '=', $request->cutoffdate)
                ->where('brcode', '=', $request->brcode)
                ->count();
            if ($count == 0) {
                try {
                    TFGeneralLedger::create([
                        'brcode' => $request->brcode,
                        'acctcode' => $row->acctcode,
                        'particulars' => '',
                        'cutoffdate' => $cutoffdate,
                        'remarks' => $request->remarks,
                    ]);
                } catch (\Exception $e) {
                    return response()->json(['error' => $e->getMessage()]);
                }
            }
            return response()->json($count);
        }
        return response()->json(['message' => 'Chart data updated successfully'], 200);
    }

    public function postMe(Request $request)
    {
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $previousCutoffDate = Carbon::parse($cutoffdate)->subMonth()->toDateString();
        $nextcutoffdate = Carbon::parse($cutoffdate)->addMonth()->toDateString();
        $xyear = Carbon::parse($previousCutoffDate)->format('Y');

        if ($xyear > 2016) {

            $rspos1 = TDGLTrans::where('brcode', '=', $request->brcode)
                ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $previousCutoffDate)
                ->first();
            $posted = $rspos1 ? '0' : intval($rspos1['posted']);

            if ($posted <= 0) {
                $sql2 = TDGLTrans::select('brcode')->where('brcode', '=', $request->brcode)->get();

                if ($sql2->count() <= 0) {

                } else {
                    echo ('Not Posted');

                }
            }
        }

        $rspos2 = TDGLTrans::select('posted')
            ->where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->first();
        if (!$rspos2) {
            exit();
        }

        $rspos3 = TFINBudget::selectRaw('SUM(amount) as amt')
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->where('brcode', '=', $request->brcode)
            ->sum('amount');

        return response()->json($rspos3);
    }
}
