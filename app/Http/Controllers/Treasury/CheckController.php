<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Treasury\DVCheckData;
use Carbon\Carbon;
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

    public function updateCheck($id)
    {
        $checkStatus = 2;

        $check = DVCheckData::where('checknumber', '=', $id)
            ->first();

        if ($check) {
            $updated = $check->update(['checkstatus' => $checkStatus]);
            if ($updated) {
                return response()->json(['message' => 'New Check Succesfully Added to Disbursement', 'check' => $check]);
            }
            return response()->json(['message' => 'No Record Found'], 400);

        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

}
