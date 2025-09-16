<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\DVUtility;
use App\Models\Libraries\Finance\DVUtilitySignatories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVUtilities extends Controller
{
    //
    private $dateToday;
    private $dateHelper;
    private $dvHelper;
    private $auth;

    public function __construct()
    {
        $this->dateToday = date('Y-m-d');
        $this->dateHelper = new DateHelperCtrl();
        $this->dvHelper = new DVHelperCtrl();
        $this->auth = new UsersController();
    }

    private $proFormaRules = [
        'brcode' => 'required',
        'empid' => 'required',
        'datefrom' => 'required',
        'dateto' => 'required',
    ];

    private $proFormaMessages = [
        'empid.required' => 'You are not authenticated, please re-login.',
        'brcode.required' => 'Branch Code is required.',
        'datefrom.required' => 'Please provide complete details.',
        'dateto.required' => 'Please provide complete details.',
    ];

    private function validateForm($request, $rules, $messages)
    {
        $validation = Validator::make($request->all(), $rules, $messages);

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 400);
        }
    }

    public function getSuppliers(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {
            // Fetch pro-forma entries based on the provided criteria
            //check
            $suppliers = DVUtility::select('supplier', 'tin')
                ->where('paybrcode', $request->brcode)
                ->where('uname', $request->type)
                ->orderBy('supplier')
                ->orderBy('tin')
                ->distinct()
                ->get();

            return response()->json($suppliers, 200);
            DB::connection('tfinance')->commit();
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getVar(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {
            // Fetch pro-forma entries based on the provided criteria
            //check
            $var = DVUtility::select('remarks')
                ->where('paybrcode', $request->brcode)
                ->where('supplier', $request->supplier)
                ->where('tin', $request->tin)
                ->orderBy('supplier')
                ->orderBy('tin')
                ->distinct()
                ->get();

            return response()->json($var, 200);
            DB::connection('tfinance')->commit();
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getProFormaEntries(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        try {
            // Fetch pro-forma entries based on the provided criteria
            //check
            $entries = DVUtility::select('*')
                ->where('paybrcode', $request->brcode)
                ->where('uname', $request->type)
                ->where('supplier', $request->supplier)
                ->where('tin', $request->tin)
                ->where('remarks', $request->var)
                ->orderBy('ordinal')
                ->get();

            if (count($entries) == 0) {
                return response()->json([
                    'message' => 'No pro-forma entries found for the given criteria.'
                ], 404);
            }

            //check if duplicate
            $is_existing = $this->checkIfDuplicate($request);

            if ($is_existing) {
                return response()->json([
                    'message' => 'Duplicate entry found for the given criteria within the specified date range.'
                ], 409);
            }

            $signatories = DVUtilitySignatories::select('prep', 'chk', 'recapp', 'app')
                ->where('brcode', $request->brcode)
                ->first();

            return response()->json(['entries' => $entries, 'signatories' => $signatories ?? (object) ['prep' => '', 'chk' => '', 'recapp' => '', 'app' => '']], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function checkIfDuplicate($request)
    {
        $is_existing = false;

        $head = DVHead::select('dvnumber')
            ->where('payee', $request->payee)
            ->where('tin', $request->tin)
            ->whereNotNull('date1')
            ->whereNotNull('date2')
            ->whereRaw('(? BETWEEN date1 AND date2 OR ? BETWEEN date1 AND date2)', [
                date('Y-m-d', strtotime($request->datefrom)),
                date('Y-m-d', strtotime($request->dateto))
            ])
            ->first();

        if (!empty($head)) {
            $is_existing = true;
        }

        return $is_existing;
    }
}
