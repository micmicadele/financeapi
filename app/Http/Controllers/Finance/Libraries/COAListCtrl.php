<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CHAPELSORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CREMORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\EGORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\PAWORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\VENTURESORCtrl;
use App\Models\Libraries\PIS\LBBranch;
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

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate) {
            return response()->json(['message' => 'Duplicate entry found, please double check and try again!'], 422);
        }

        try {
            $data = DB::connection('tfinance')
                ->table($request['mydb'] . '.dbo.lbCoA')
                ->select('acctname', 'acctcode')
                ->where('acctname', $request['acctname'])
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


    private function checkIfDuplicate($request)
    {
        $status = false;

        $data = DB::connection('tfinance')
            ->table($request['mydb'] . '.dbo.lbCoA')
            ->select('acctname', 'acctcode')
            ->where('acctname', '=', $request['acctname'])
            ->where('acctcode', '=', $request['acctcode'])
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }
}
