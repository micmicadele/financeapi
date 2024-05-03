<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\FundTransfer;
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
        // ->where('checkdate', '<=', $currentDate)
            ->orderBy('uid', 'DESC')
            ->get();

        if (count($disbursement) > 0) {
            return response()->json($disbursement);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getTransferChecks(Request $request)
    {

        // $check = DVHead::select('tDVHead.dvnumber', 'tDvChkData.checkdate', 'tDvChkData.checknumber', 'tDvChkData.checkamount', 'tDvChkData.dvnumber')
        //     ->join('tDvChkData', 'tDvChkData.dvnumber', '=', 'tDVHead.dvnumber')
        // // ->where('tDvChkData.checkstatus', $request->checkStatus)
        //     ->where('tDvChkData.transmitfor', 'like', '%admin%')
        //     ->where('tDVHead.particulars', 'like', '%fund transfer%')
        //     ->where('tDVHead.brcode', $request->brcode)
        //     ->get();

        $check = FundTransfer::select('check_amount as checkamount', 'check_date as checkdate', 'check_number as checknumber', 'particulars', 'accountnumber_to as accountnumber', 'accountnumber_from', 'accountnumber_to', 'bankname_from', 'bankname_to', 'status', 'id')

            ->where('status', '=', '1')
            ->where('accountnumber_from', '=', $request->accountnumber)
            ->get();

        if (count($check) > 0) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);

    }

    public function getFundReceipts(Request $request)
    {
        $currentDate = Carbon::now()->format('Y-m-d');

        // $intransitFundsReceiver = DVHead::select('tDvBody.debit', 'tDVHead.dvnumber', 'tDVHead.particulars', 'tDvHead.dvdate')
        //     ->join('tDvBody', 'tDvBody.dvnumber', '=', 'tDVHead.dvnumber')
        //     ->join('tChckBook', 'tChckBook.AcctCode', '=', 'tDvBody.acctcode')
        //     ->where('tChckBook.BrCode', '=', $brcode)

        // // ->where('tChckBook.transmitfor', 'like', '%admin%')
        //     ->where('tChckBook.AcctCode', '=', $id)
        //     ->where('tDvBody.debit', '>', 0)
        //     ->orderBy('tDvHead.dvdate', 'desc')
        //     ->get();

        $intransitFundsReceiver = FundTransfer::select('check_amount as checkamount', 'check_date as checkdate', 'check_number as checknumber', 'particulars', 'accountnumber_to as accountnumber', 'accountnumber_from', 'accountnumber_to', 'bankname_from', 'bankname_to', 'status', 'id')

        // ->where('status', '=', '1')
            ->where('accountnumber_to', '=', $request->accountnumber)
            ->get();

        if (count($intransitFundsReceiver) > 0) {
            return response()->json($intransitFundsReceiver);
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

    public function updateFundCheck(Request $request)
    {

        $check = FundTransfer::where('check_number', '=', $request->check_number)
            ->where('accountnumber_to', '=', $request->accountnumber_to)
        // ->where('brcode_to', '=', $request->brcode)
            ->first();

        if ($check) {
            $updated = $check->update(['status' => $request->checkstatus]);

            if ($updated) {
                return response()->json(['message' => 'Update Success']);
            }

            return response()->json(['message' => 'No Record Found'], 400);

        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function storeFundTransfer(Request $request)
    {
        $insert = FundTransfer::create([
            'accountnumber_from' => $request->accountnumber_from,
            'accountnumber_to' => $request->accountnumber_to,
            'brcode_from' => $request->brcode_from,
            'brcode_to' => $request->brcode_to,
            'check_number' => $request->check_number,
            'check_amount' => $request->check_amount,
            'check_date' => $request->check_date,
            'particulars' => $request->particulars,
            'status' => $request->status,
            'bankname_from' => $request->bankname_from,
            'bankname_to' => $request->bankname_to,
        ]);

        $check = DVCheckData::where('checknumber', '=', $request->check_number)
            ->where('brcode', '=', $request->brcode_from)
            ->first();
        $updated = $check->update(['checkstatus' => 6]); //intransit
        if ($insert && $updated) {
            return response()->json(['message' => 'New Fund In Trasfer Success!']);
            // if ($updated) {
            //     return response()->json(['message' => 'Update Success', 'check' => $check]);
            // }
            // return response()->json(['message' => 'No Record Found'], 400);

        }

        return response()->json(['message' => 'Error'], 400);
    }

}
