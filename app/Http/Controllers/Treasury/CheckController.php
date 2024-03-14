<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Treasury\DVCheckData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckController extends Controller
{
    //

    public function getCheck($id)
    {
        $check = DVCheckData::select('accountnumber', 'checkstatus', 'checkdate', 'checkamount', 'dvnumber')
            ->where('checknumber', '=', $id)
            ->first();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getChecks($id)
    {
        $check = DVCheckData::select('accountnumber', 'checknumber', 'checkstatus', 'checkdate', 'checkamount', 'dvnumber')

            ->where('checkstatus', '=', 1)
            ->where('accountnumber', '=', $id)
            ->get();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getDisbursements($id)
    {
        $currentDate = Carbon::now()->format('Y-m-d');

        $disbursement = DVCheckData::select('accountnumber', 'checkstatus', 'checkdate', 'checkamount', 'dvnumber', 'checknumber')
            ->where('accountnumber', '=', $id)
            ->where('checkstatus', '=', 2)
            ->where('checkdate', '<=', $currentDate)
            ->orderBy('uid', 'DESC')
            ->get();

        if (count($disbursement) > 0) {
            return response()->json($disbursement);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getTransferChecks(Request $request)
    {
        $array = [];
        $array = DVHead::select('tDVHead.dvnumber', 'tDvChkData.checkdate', 'tDvChkData.checknumber', 'tDvChkData.checkamount', 'tDvChkData.dvnumber')
            ->join('tDvChkData', 'tDvChkData.dvnumber', '=', 'tDVHead.dvnumber')
        // ->where('tDvChkData.checkstatus', $request->checkStatus)
            ->where('tDvChkData.transmitfor', 'like', '%admin%')
            ->where('tDVHead.particulars', 'like', '%fund transfer%')
            ->where('tDVHead.brcode', $request->brcode)
            ->get();

        // $dvhead = DVHead::select('dvnumber')
        //     ->where('particulars', 'like', '%fund transfer%')
        //     ->where('brcode', $request->brcode)
        //     ->get();

        // if (count($dvhead) > 0) {
        //     foreach ($dvhead as $data) {
        //         $checkData = DVCheckData::select('checkdate', 'checknumber', 'checkamount', 'dvnumber')
        //             ->where('accountnumber', $request->accountnumber)
        //             ->where('dvnumber', '=', $data->dvnumber)
        //             ->where('brcode', $request->brcode)
        //             ->where('checkstatus', $request->checkStatus)
        //             ->first();
        //         if ($checkData) {
        //             $array[] = [
        //                 'checkdate' => $checkData->checkdate,
        //                 'checknumber' => $checkData->checknumber,
        //                 'checkamount' => $checkData->checkamount,
        //                 'dvnumber' => $checkData->dvnumber,
        //             ];
        //         }
        //     }
        // }

        if (count($array) > 0) {
            return response()->json($array);
        }
        return response()->json(['message' => 'No Record Found'], 400);

    }

    public function getDisbursementSum($id)
    {
        $currentDate = Carbon::now()->format('Y-m-d');

        $disbursement = DVCheckData::select(DB::raw('SUM("checkamount") as Total'))
            ->where('accountnumber', '=', $id)
            ->where('checkstatus', '=', 2)
            ->where('checkdate', '<=', $currentDate)
            ->get();

        if (count($disbursement) > 0) {
            return response()->json($disbursement);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function updateCheck($id, $checkStatus)
    {

        $check = DVCheckData::where('checknumber', '=', $id)
            ->first();

        if ($check) {
            $updated = $check->update(['checkstatus' => $checkStatus]);
            if ($updated) {
                return response()->json(['message' => 'Update Success', 'check' => $check]);
            }
            return response()->json(['message' => 'No Record Found'], 400);

        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

}
