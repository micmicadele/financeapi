<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\OR;

use App\Http\Controllers\Controller;
use App\Models\Finance\Gardens\HoOrDetails;
use App\Models\Finance\Gardens\HoOrMaster;
use App\Models\Finance\Gardens\HoOrNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ORController extends Controller
{
    private $rules = [
        'brCode' => 'required|string|max:10',
        'orNumber' => 'required|integer|min:1|max:9999999',
        'orDate' => 'required|date_format:Y-m-d H:i',
        'payee' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0',
        // Add other validation rules as needed
    ];

    private $messages = [
        'brCode.required' => 'Branch code is required.',
        'orNumber.required' => 'OR number is required.',
        'orDate.required' => 'OR date is required.',
        'payee.required' => 'Payee name is required.',
        'amount.required' => 'Amount is required.',
        // Add other custom messages as needed
    ];

    private $orHelper;
    private $today;

    public function __construct()
    {
        $this->orHelper = new ORHelperCtrl();
        $this->today = date("Y-m-d H:i");
    }

    public function getOR(Request $request)
    {
        $brCode = $request?->brCode ? $request->brCode : null;
        $datePeriods = $request?->datePeriods ? $request->datePeriods : null;

        $query = HoOrMaster::select('*')
            ->where('Extracted', 0)
            ->where('Cancelled', 0);

        if ($brCode) {
            $query = $query
                ->where('BrCode', $brCode);
        }

        if ($datePeriods) {
            $query = $query->whereBetween('OrDate', [$datePeriods['start'], $datePeriods['end']]);
        }

        $data = $query->orderBy('OrDate', 'desc')
            ->get();

        return response()->json($data);
    }

    public function saveOrDetails(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $checkOrNumber = $this->checkORSeries($request->OrNumber, $request->brCode);

        if ($checkOrNumber) {
            return response()->json(['message' => 'OR number already exists for this branch.'], 400);
        }

        DB::beginTransaction();
        try {

            //save_head
            $orHead = HoOrMaster::updateOrCreate(['UniqueId' => $request->UniqueId], $request->except(['Accounts']));

            //save_details
            HoOrDetails::where('BrCode', $request->brCode)
                ->where('OrNumber', str_pad($request->OrNumber, 7, "0", STR_PAD_LEFT))
                ->delete();

            foreach ($request->Accounts as &$detail) {
                $detail['OrNumber'] = str_pad($request->OrNumber, 7, "0", STR_PAD_LEFT);
                $detail['BrCode'] = $request->brCode;
                $detail['headuid'] = $orHead->id;

                HoOrDetails::create((array) $detail);
            }

            DB::commit();
            return response()->json(['message' => 'OR saved successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }

    private function checkORSeries($orNumber, $brCode)
    {
        $isDuplicate = false;

        $formattedOrNumber = str_pad($orNumber, 7, "0", STR_PAD_LEFT);

        $check_or = HoOrNumber::where('brcode', $brCode)
            ->where('LastNumber', $formattedOrNumber)
            ->first();

        if (!empty($check_or)) {
            $isDuplicate = true;
        }

        return $isDuplicate;
    }

    public function getCurrentORSeries()
    {
        $orseries = HoOrNumber::get();

        return response()->json($orseries);
    }

    public function updateORSeries(Request $request)
    {
        $brcode = $request->brCode;
        $last_number = intval($request->last_number);

        // Check if the latest OR number already exists
        $check_latest_or = HoOrNumber::where('LastNumber', $last_number)
            ->where('BrCode', $brcode)
            ->first();

        if (!empty($check_latest_or)) {
            return response()->json(['message' => 'Latest OR number already exists.'], 400);
        }

        DB::beginTransaction();
        try {
            HoOrNumber::updateOrCreate(['BrCode' => $brcode], ['LastNumber' => $last_number]);

            DB::commit();
            return response()->json(['message' => 'OR series updated successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update OR series: ' . $e->getMessage()], 500);
        }
    }
}
