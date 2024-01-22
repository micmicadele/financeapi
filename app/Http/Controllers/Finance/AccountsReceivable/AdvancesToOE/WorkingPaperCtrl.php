<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\AdvancesLedger1;
use App\Models\Finance\AdvancesLedger3;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;

class WorkingPaperCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all());

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $Date_Helper = new DateHelperCtrl();

        $date = $Date_Helper->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        try {

            $data = (object) [
                'end_period' => $date->end_period,
                'branch_code' => $request->BrCode,
                'account_code' => $request->account_code,
            ];

            $Employee_Data = $this->getEmployeeData($data);

            $data->Employee_Data = $Employee_Data;

            $this->loadAdvaces($data);


            DB::commit();
            return response()
                ->json(['message' => "Success"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getEmployeeData(object $data)
    {
        $Ledger1 = AdvancesLedger1::select(
            'tAdvancesLedger1.empid',
            DB::raw("CONCAT(FName, ' ', SUBSTRING(Mname, 1, 1), '. ', LName, ' ', Suffix) as full_name"),
            'tAdvancesLedger1.tin',
        )
            ->leftJoin('PIS.dbo.tEmployee', 'tAdvancesLedger1.empid', '=', 'PIS.dbo.tEmployee.EmpID')
            ->leftJoin('PIS.dbo.lbBranch', 'PIS.dbo.lbBranch.BrLoc', '=', 'PIS.dbo.tEmployee.Division')
            ->where('CAST(tAdvancesLedger1.refdate as date)', '<=', $data->end_period)
            ->where('tAdvancesLedger1.BrCode', '=', $data->branch_code)
            ->where('tAdvancesLedger1.empid', '!=', '')
            ->distinct('tAdvancesLedger1.empid')
            ->orderBy('Fname')
            ->orderBy('Lname')
            ->get();

        return $Ledger1;
    }

    public function loadAdvaces(object $data)
    {
        foreach ($data->Employee_Data as $ee_data) {
            $row = (array) [
                'empid' => $ee_data->empid,
                'tin' => $ee_data->tin,
                'employee_name' => $ee_data->full_name,
                'cutoffdate' => $data->end_period,
                'amount' => 0,
                'brcode' => $data->branch_code,
            ];

            $Advances_Ledger_1 = AdvancesLedger1::select('uid', 'refdate', 'refno', 'particulars')
                ->where('brcode', '=', $row['brcode'])
                ->where('empid', '=', $row['empid'])
                ->where('acctcode', '=', $row['acctcode'])
                ->where('posted', '<=', 0)
                ->where('CAST(refdate as date)', '<=', $row['cutoffdate'])
                ->orderBy('refdate')
                ->get();


            foreach ($Advances_Ledger_1 as $Ledger_Row) {
                $row_2 = (array) [
                    'uid' => $Ledger_Row['uid'],
                    'refdate' => date('Y-m-d', strtotime($Ledger_Row['refdate'])),
                    'refno' => $Ledger_Row['refno'],
                    'particulars' => $Ledger_Row['particulars']
                ];

                $Advances_Ledger_3 = AdvancesLedger3::where('myuid', '=', $row_2['uid'])
                    ->where('brcode', '=', $row_2['brcode'])
                    ->where('empid', '=', $row_2['empid'])
                    ->where('refno', '=', $row_2['refno'])
                    ->where('CAST(cutoffdate as date)', '=', $row['cutoffdate'])
                    ->get();

                if ($Advances_Ledger_3->count() <= 0) {
                    $data_to_create = array_merge($row, $row_2);

                    AdvancesLedger3::create($data_to_create);
                }
            }
        }
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all());

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $data = (array) [
                'amount' => round(floatval($request->amount), 2),
            ];

            $Ledger3 = AdvancesLedger3::find($id);

            $Ledger3->update($data);

            DB::commit();
            return response()
                ->json(['message' => "Success"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    // public function print(Request $request)
    // {
    //     $Date_Helper = new DateHelperCtrl();

    //     $date = $Date_Helper->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

    //     $processed_data = AdvancesLedger3::where('brcode', '=', $request->branch_code)
    //         ->where('CAST(cutoffdate as date)', '=', $date->end_period)
    //         ->get();

    //     $pdf = Pdf::loadView('Finance.PrintingForms.AccountsReceivable.workingpaper', $processed_data);
    //     return $pdf->stream($request->file_name . ".pdf");
    // }
    public function print()
    {

        $pdf = Pdf::loadView('Finance.PrintingForms.AccountsReceivable.workingpaper', [])->setPaper('legal', 'landscape');
        return $pdf->stream('workingpaper' . ".pdf");
    }
}
