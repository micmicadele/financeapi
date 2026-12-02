<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Treasury\RegAtcs;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TaxPayersCtrl extends Controller
{
    //
    public function showAllTaxPayers()
    {
        $data = TaxPayers::select('RegName', 'vat', 'uid', 'TIN', 'status', 'Individual')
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

        $data = TaxPayers::find($uid);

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
                'PayeeName' => 'required',
                'TIN1' => 'required',
                'TIN2' => 'required',
                'Address1' => 'required',
                'Address2' => 'required',
                'zipcode' => 'required',
            ],
            [
                'PayeeName.required' => 'Please indicate Payee Name.',
                'TIN1.required' => 'Please indicate TIN.',
                'TIN2.required' => 'Please complete TIN.',
                'Address1.required' => 'Please indicate complete address.',
                'Address2.required' => 'Please indicate complete address.',
                'zipcode.required' => 'Please indicate Zip Code.',
            ]
        );

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        if ($request->Individual == 1) {
            if (!$request->FirstName || !$request->LastName) {
                return response()->json(['message' => 'Please indicate name of taxpayer'], 422);
            }
        } else if ($request->Individual == 0) {
            if (!$request->RegName) {
                return response()->json(['message' => 'Please indicate registered name of taxpayer'], 422);
            }
        }

        //check atc
        $atc_check = $this->checkATC($request->atc_code);

        if ($atc_check) {
            return response()->json(['message' => 'The ff. atc codes are not in the library - ' . $atc_check], 422);
        }

        //check if duplicate
        $check_if_duplicate = $this->checkIfDuplicate($request);

        if ($check_if_duplicate) {
            return response()->json(['message' => 'This TIN was already profiled, please double check and try again.'], 422);
        }

        DB::connection('tfinance')->beginTransaction();

        try {

            $TIN = $request->TIN1 . $request->TIN2;

            $request['RegName'] .= ' [' . $TIN . ']';
            $request['PayeeName'] .= ' [' . $TIN . ']';
            $request['TIN'] = $TIN;

            TaxPayers::updateOrCreate(
                [
                    'uid' => $request?->input('uid'),
                ],
                $request->all() +
                    [
                        'encodedby' => implode(' | ', [$request->UserID, date('m/d/Y')]),
                    ],
            );

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Tax Payer details saved successfully.']);
        } catch (QueryException $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicate(Request $request)
    {
        $status = false;

        $exists = TaxPayers::where('uid', '!=', $request?->uid)
            ->where('TIN1', '=', $request?->TIN1)
            ->where('TIN2', '=', $request?->TIN2)
            ->first();

        if ($exists) {
            $status = true;
        }

        return $status;
    }

    private function checkATC(string | null $codes)
    {
        if (!$codes) {
            return '';
        }

        $atc_codes = explode(',', $codes);

        $missing = [];

        foreach ($atc_codes as $atc) {
            $check_if_existing = RegAtcs::where('atc_code', $atc)->first();

            if (empty($check_if_existing)) {
                $missing[] = $atc;
            }
        }

        if (count($missing) > 0) {
            return implode(',', array_values($missing));
        }

        return '';
    }

    public function tagTaxPayerStatus(Request $request)
    {
        $meaning = [
            0 => 'Active',
            1 => 'Inactive',
        ];

        $status = 0;

        $validate = Validator::make($request->all(), [
            'uid' => 'required',
            'UserID' => 'required',
        ], [
            'uid.required' => 'No Tax Payer Selected.',
            'UserID.required' => 'You are not authorized!',
        ]);

        if ($validate->fails()) {
            return response()->json(['errors' => $validate->errors()->first()], 422);
        }

        $uid = $request->input('uid');

        $data = TaxPayers::find($uid);

        if (empty($data)) {
            return response()->json(['errors' => 'Tax Payer not found.'], 404);
        }

        DB::connection('tfinance')->beginTransaction();

        try {
            if ($data?->status == 0) {
                $status = 1;
            }

            //update status of tin
            $data->update(['status' => $status]);

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Taxpayer has been tagged as ' . $meaning[$status]]);
        } catch (QueryException | Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
