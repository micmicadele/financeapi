<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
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

        $company =  $request->mydb == 'EGMPC' ? 'GARDENS' : $request->mydb;

        $data = CentralCOA::select('acctname', 'acctcode')
            ->where('eg_group', $company)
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

        $company =  $request->mydb == 'EGMPC' ? 'GARDENS' : $request->mydb;

        $is_duplicate = $this->checkIfDuplicate($request->all(), $company);

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate entry found, please double check and try again!'], 422);
        }

        try {

            $data = CentralCOA::select('acctname', 'acctcode')
                ->where('acctcode', $request['acctcode'])
                ->where('eg_group', $company)
                ->first();

            if (!empty($data)) {
                return response()->json(['message' => 'Duplicate entry found, please double check and try again!'], 422);
            }

            CentralCOA::create([
                'acctname' => $request['acctname'],
                'acctcode' => $request['acctcode'],
                'eg_group' => $company,
            ]);

            return response()->json(['message' => 'New account has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }


    private function checkIfDuplicate(array $request, string $company)
    {
        $status = false;

        $data = DB::connection('tfinance')
            ->table($request['mydb'] . '.dbo.lbCoA')
            ->select('acctname', 'acctcode')
            ->where('acctcode', '=', $request['acctcode'])
            ->where('eg_group', $company)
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
