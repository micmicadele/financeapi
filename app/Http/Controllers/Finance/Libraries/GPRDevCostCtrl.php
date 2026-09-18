<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\areaGPRHist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class GPRDevCostCtrl extends Controller
{
    //
    public function fetchAreaGPR(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'branch_code' => 'required',
            ],
            [
                'branch_code.required' => 'Branch is required',
            ]
        );

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        try {
            DB::connection($request->branch_code)->getPdo();

            $data = DB::connection($request->branch_code)->table('fin_tbl_areagpr')
                ->select('bookcode', 'expansion', 'areaid', 'areaname', 'gpr', 'devcost', 'nyear', 'uid')
                ->where('brcode', $request->input('branch_code'))
                ->orderBy('areaname')
                ->get();

            if (count($data) == 0) {
                $data = $this->fetchHOGPR($request->input('branch_code'));
            }
        } catch (\Exception $e) {
            $data = $this->fetchHOGPR($request->input('branch_code'));
        }

        return response($data);
    }

    private function fetchHOGPR(string $branch_code)
    {
        $data = areaGPR::select('bookcode', 'expansion', 'areaid', 'areaname', 'gpr', 'devcost', 'nyear', 'uid')
            ->where('brcode', $branch_code)
            ->orderBy('areaname')
            ->get();

        return $data;
    }

    public function fetchAreas(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'branch_code' => 'required',
        ], [
            'branch_code.required' => 'Branch is required',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        try {
            DB::connection($request->branch_code)->getPdo();

            $data = DB::connection($request->input('branch_code'))
                ->table('lbBranchlotarea')
                ->leftJoin('tExpand', 'lbBranchlotarea.AreaId', '=', 'tExpand.AreaId')
                ->selectRaw("RTRIM(lbBranchlotarea.areaid) as areaid, RTRIM(areaname) as areaname, CASE WHEN tExpand.BrCode<>tExpand.BookCode THEN 1 ELSE 0 END AS expansion")
                ->get();

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Could not establish a connection with the selected branch, please try again later.'], 500);
        }
    }

    public function fetchAreaGPRDetails(Request $request)
    {
        $data = areaGPR::find($request->input('uid'));

        if (empty($data)) {
            return response()->json(['message' => 'Record not found'], 404);
        }

        return response($data);
    }

    public function removeGPRDetails(Request $request)
    {
        $uid = $request->input('uid');

        $record = areaGPR::find($uid);

        DB::connection('tfinance')->beginTransaction();
        try {

            if (empty($record)) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            $record->delete();

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Record deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error deleting record', 'error' => $e->getMessage()], 500);
        }
    }

    public function saveGPRDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'brcode' => 'required',
            'bookcode' => 'required',
            'areaid' => 'required',
            'areaname' => 'required',
            'gpr' => 'required|numeric',
            'devcost' => 'required|numeric',
            'nyear' => 'required|integer',
        ], [
            'brcode.required' => 'Branch code is required',
            'bookcode.required' => 'Book code is required',
            'areaid.required' => 'Area ID is required',
            'areaname.required' => 'Area name is required',
            'gpr.required' => 'GPR is required',
            'gpr.numeric' => 'GPR must be a numeric value',
            'devcost.required' => 'Development cost is required',
            'devcost.numeric' => 'Development cost must be a numeric value',
            'nyear.required' => 'Year is required',
            'nyear.integer' => 'Year must be an integer',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            areaGPR::updateOrCreate(
                [
                    'uid' => $request->input('uid'),
                ],
                $request->all(),
            );

            areaGPRHist::create($request->all());

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Record saved successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error saving record', 'error' => $e->getMessage()], 500);
        }
    }
}
