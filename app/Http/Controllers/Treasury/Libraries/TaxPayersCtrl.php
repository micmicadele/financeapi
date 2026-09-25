<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\TaxPayers;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TaxPayersCtrl extends Controller
{
    //

    public function showAllTaxPayers(Request $request)
    {
        $data = TaxPayers::select('RegName', 'vat', 'uid', 'TIN')
            ->where('status', 0)
            ->whereRaw("(LEN(RTRIM(LTRIM(TIN))) <= ?)", [14])
            ->orderBy('RegName', 'ASC')
            ->get();

        return response()->json($data);
    }

    public function fetchTaxPayerDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'uid' => 'required',
        ], [
            'uid.required' => 'No Tax Payer Selected.',
        ]);

        if ($validate->fails()) {
            return response()->json(['errors' => $validate->errors()->first()], 422);
        }

        $uid = $request->input('uid');

        $data = TaxPayers::where('uid', $uid)
            ->first();

        if (empty($data)) {
            return response()->json(['errors' => 'Tax Payer not found.'], 404);
        }

        if ($data?->status != 0) {
            return response()->json(['errors' => 'The selected Tax Payer is inactive.'], 400);
        }

        return response()->json($data);
    }

    public function saveTaxPayerDetails(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'RegName' => 'required',
                'TIN' => 'required',
                'Address1' => 'required',
            ],
            [
                'RegName.required' => 'Registered Name is required.',
                'TIN.required' => 'TIN Number is required.',
                'Address1.required' => 'Address is required.',
            ]
        );

        if ($validate->fails()) {
            return response()->json(['errors' => $validate->errors()->first()], 422);
        }

        DB::connection('finance')->beginTransaction();

        try {

            TaxPayers::updateOrCreate(
                [
                    'uid' => $request->input('uid'),
                ],
                $request->all(),
            );

            DB::connection('finance')->commit();
            return response()->json(['message' => 'Tax Payer details saved successfully.']);
        } catch (QueryException $e) {
            DB::connection('finance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function tagTaxPayerInactive(Request $request) {}
}
