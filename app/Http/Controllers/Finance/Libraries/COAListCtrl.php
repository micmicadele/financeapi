<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class COAListCtrl extends Controller
{
    public function getBranchAccounts(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'mydb' => 'required',
                'UserID' => 'required',
            ],
            [
                'mydb.required' => 'Please select a company.',
                'UserID.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $data = DB::connection('tfinance')
            ->table($request->mydb . '.dbo.lbCoA')
            ->select('acctname', 'acctcode')
            ->where('status', 1)
            ->orderBy('acctcode')
            ->orderBy('acctname')
            ->get();

        return response()->json($data);
    }

    public function saveNewAccount(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'mydb' => 'required',
                'acctname' => 'required',
                'acctcode' => 'required',
                'UserID' => 'required',
            ],
            [
                'mydb.required' => 'Please select a company.',
                'acctname.required' => 'Please indicate account name.',
                'acctcode.required' => 'Please indicate account code.',
                'UserID.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $is_duplicate = $this->checkIfDuplicate($request->all());

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate entry found, please double check and try again!'], 422);
        }

        try {
            $data = DB::connection('tfinance')
                ->table($request['mydb'] . '.dbo.lbCoA')
                ->select('acctname', 'acctcode')
                ->where('acctcode', $request['acctcode'])
                ->first();

            if (empty($data)) {
                DB::connection('tfinance')
                    ->table($request['mydb'] . '.dbo.lbCoA')
                    ->insert([
                        'acctname' => $request['acctname'],
                        'acctcode' => $request['acctcode'],
                    ]);
            }

            return response()->json(['message' => 'New account has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicate(array $request)
    {
        $status = false;

        $data = DB::connection('tfinance')
            ->table($request['mydb'] . '.dbo.lbCoA')
            ->select('acctname', 'acctcode')
            ->where('acctcode', '=', $request['acctcode'])
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }

    public function printCOAList(Request $request)
    {
        set_time_limit(0);

        $validation = Validator::make(
            $request->all(),
            [
                'company' => 'required',
                'UserID' => 'required',
            ],
            [
                'company.required' => 'Please select a company.',
                'UserID.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        try {

            $codes = CentralCOA::select('acctcode', 'acctname')
                ->where('eg_group', $request->company)
                ->orderBy('acctcode')
                ->get();

            $pdf = Pdf::loadView(
                'Finance.Libraries.COAList',
                [
                    'data' => (array) [
                        'company' => $request->company,
                        'body' => $codes,
                    ]
                ]
            )->setPaper('letter', 'portrait');

            return $pdf->stream('coa_list_' . $request->company . 'pdf');
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
