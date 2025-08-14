<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVController extends Controller
{
    //
    private $dateToday;

    public function __construct()
    {
        $this->dateToday = date('Y-m-d');
    }

    // CANCELLATION OF DV - API
    private $cancelRules = [
        'dvnumber' => 'required',
        'empid' => 'required',
        'brcode' => 'required',
    ];

    private $cancelMessages = [
        'dvnumber.required' => 'DV Number is required.',
        'empid.required' => 'Employee ID is required.',
        'brcode.required' => 'Branch Code is required.',
    ];

    public function cancelDV(Request $request)
    {
        $validation = Validator::make($request->all(), $this->cancelRules, $this->cancelMessages);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $cancelRem = $request->empid . [$this->dateToday];
        $dvnumber = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        //check if dv is posted
        $isPosted = DVCheckData::where('brcode', '=', $request->brcode)
            ->where('dvnumber', '=', $dvnumber)
            ->where('checkstatus', '!=', '5')
            ->first();

        if (!empty($isPosted)) {
            return response()->json(['message' => 'DV is not posted or already cancelled.'], 400);
        }

        $dvHead = DVHead::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($dvHead)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        if (date('m', strtotime($dvHead->dvdate)) != date('m', strtotime($this->dateToday))) {
            return response()->json(['message' => 'DV can only be cancelled within the same month.'], 400);
        }

        try {
            DB::beginTransaction();

            DVHead::where('dvnumber', '=', $dvnumber)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    'cancelled' => 1,
                    'canceldate' => $this->dateToday,
                    'edited' => $cancelRem,
                ]);

            //delete check data
            DVCheckData::where('brcode', '=', $request->brcode)
                ->where('dvnumber', '=', $dvnumber)
                ->where('checkstatus', '=', 5)
                ->delete();

            DB::commit();
            return response()->json(['message' => 'DV cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
