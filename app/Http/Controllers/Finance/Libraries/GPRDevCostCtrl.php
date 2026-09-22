<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DBConfigCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\areaGPRHist;
use App\Models\Libraries\PIS\LBBranch;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class GPRDevCostCtrl extends Controller
{
    //
    protected $db_helper;

    public function __construct()
    {
        $this->db_helper = new DBConfigCtrl();
    }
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
            $connection = $this->db_helper->getIsolatedConnection($request->branch_code);

            $data = $connection->table('fin_tbl_areagpr')
                ->select('bookcode', 'expansion', 'areaid', 'areaname', 'gpr', 'devcost', 'nyear', 'uid')
                ->where('brcode', $request->input('branch_code'))
                ->orderBy('areaname')
                ->get();
        } catch (QueryException | Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }

        return response($data);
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
            $connection = $this->db_helper->getIsolatedConnection($request->branch_code);

            $data = $connection->table('lbBranchlotarea')
                ->leftJoin('tExpand', 'lbBranchlotarea.AreaId', '=', 'tExpand.AreaId')
                ->selectRaw("RTRIM(lbBranchlotarea.areaid) as areaid, RTRIM(areaname) as areaname, CASE WHEN tExpand.BrCode<>tExpand.BookCode THEN 1 ELSE 0 END AS expansion")
                ->get();

            return response()->json($data);
        } catch (QueryException | Exception $e) {
            return response()->json(['message' => 'Could not establish a connection with the selected branch, please try again later.' . $e->getMessage()], 500);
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

        $connection = $this->db_helper->getIsolatedConnection($request->branch_code);

        DB::connection($connection->getName())->beginTransaction();
        try {

            $record = areaGPR::on($connection->getName())->find($uid);

            if (empty($record)) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            $record->delete();

            DB::connection($connection->getName())->commit();
            return response()->json(['message' => 'Record deleted successfully'], 200);
        } catch (QueryException | Exception $e) {
            DB::connection($connection->getName())->rollBack();
            return response()->json(['message' => 'Error deleting record', 'error' => $e->getMessage()], 500);
        }
    }

    public function saveGPRDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'brcode' => 'required',
            'bookcode' => 'required',
            'areaid' => 'required',
            'gpr' => 'required|numeric',
            'devcost' => 'required|numeric',
            'nyear' => 'required|integer',
        ], [
            'brcode.required' => 'Branch code is required',
            'bookcode.required' => 'Book code is required',
            'areaid.required' => 'Area ID is required',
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

        $connection = $this->db_helper->getIsolatedConnection($request->brcode);


        DB::connection($connection->getName())->beginTransaction();
        try {

            $areaname = $connection->table('lbBranchlotarea')
                ->selectRaw("RTRIM(lbBranchlotarea.areaid) as areaid, RTRIM(areaname) as areaname")
                ->where('areaid', $request->areaid)
                ->first();

            areaGPR::on($connection->getName())->updateOrCreate(
                [
                    'uid' => $request->input('uid'),
                ],
                $request->all() + ['areaname' => $areaname->areaname ?? ''],
            );

            areaGPRHist::on($connection->getName())->create($request->all());

            DB::connection($connection->getName())->commit();
            return response()->json(['message' => 'Record saved successfully'], 200);
        } catch (QueryException | Exception $e) {
            DB::connection($connection->getName())->rollBack();
            return response()->json(['message' => 'Error saving record', 'error' => $e->getMessage()], 500);
        }
    }
}
