<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\TaxPayers;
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
        $data = TaxPayers::select('RegName', 'vat', 'uid', 'TIN', 'status')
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
                'RegName' => 'required',
                'TIN' => 'required',
                'LastName' => 'required',
                'FirstName' => 'required',
                'Address1' => 'required',
                'Address2' => 'required',
                'zipcode' => 'required',
                'Individual' => 'required',
                'purctype' => 'required',
                'vat' => 'required',
            ],
            [
                'PayeeName.required' => 'Please indicate Payee Name.',
                'RegName.required' => 'Please indicate Registered Name.',
                'TIN.required' => 'Please indicate TIN.',
                'LastName.required' => 'Please indicate Last Name.',
                'FirstName.required' => 'Please indicate First Name.',
                'Address1.required' => 'Please indicate complete address.',
                'Address2.required' => 'Please indicate complete address.',
                'zipcode.required' => 'Please indicate Zip Code.',
                'purctype.required' => 'Please indicate purchase type.',
                'vat.required' => 'Please indicate if taxpayer is vatable or not.',

            ]
        );

        if ($validate->fails()) {
            return response()->json(['errors' => $validate->errors()->first()], 422);
        }

        DB::connection('finance')->beginTransaction();

        try {

            $request['RegName'] .= '[' . $request->TIN . ']';
            $request['PayeeName'] .= '[' . $request->TIN . ']';

            TaxPayers::updateOrCreate(
                [
                    'uid' => $request->input('uid'),
                ],
                $request->all() +
                    [
                        'atc_code' => implode(',', $request->atc_codes),
                        'encodedby' => implode(' | ', [$request->UserID, date('m/d/Y')]),
                    ],
            );

            DB::connection('finance')->commit();
            return response()->json(['message' => 'Tax Payer details saved successfully.']);
        } catch (QueryException $e) {
            DB::connection('finance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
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
