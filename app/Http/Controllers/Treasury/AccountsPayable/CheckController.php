<?php

namespace App\Http\Controllers\Treasury\AccountsPayable;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\FundTransfer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckController extends Controller
{
    //

    public function getCheckReceiver(Request $request)
    {
        $brcode = $request->brcode;
        $dvnumber = $request->dvnumber;

        $account = DVBody::select('tDVBody.acctcode', 'tChckBook.AcctNum as to_accountnumber', 'tChckBook.BankName as to_acctname')
            ->join('tChckBook', function ($join) use ($brcode) {
                $join->on('tChckBook.AcctCode', '=', 'tDVBody.acctcode');
                // ->where('tChkBook.BrCode', '=', $brcode);
            })
            ->where('tDVBody.dvnumber', $dvnumber)
            ->where('tDVBody.debit', '>', 0)
            ->first();

        if ($account) {
            return response()->json($account);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function transferCheck($id, $brcode)
    {

        $check = DVCheckData::select('tDvChkData.accountnumber', 'tDvChkData.checkstatus', 'tDvChkData.checkdate', 'tDvChkData.checkamount', 'tDvChkData.dvnumber', 'tDvChkData.checknumber', 'tDVBody.acctcode', 'tDvChkData.brcode', 'tDvChkData.accountnumber', 'tDVHead.particulars')
            ->join('tDVHead', 'tDVHead.dvnumber', '=', 'tDvChkData.dvnumber')
            ->join('tDVBody', 'tDVBody.dvnumber', '=', 'tDvChkData.dvnumber')
            ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'tDVBody.acctcode')
            ->where('tDvChkData.checknumber', '=', $id)
            // ->where('trea_tbl_banks.brcode', '=', $brcode)

            ->first();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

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

    public function getChecks($id, $brcode, Request $request)
    {
        // Get date range from query parameters
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = DVCheckData::select(
            'tDvChkData.accountnumber',
            'tDvChkData.checkstatus',
            'tDvChkData.checkdate',
            'tDvChkData.checkamount',
            'tDvChkData.dvnumber',
            'tDvChkData.checknumber',
            'tDvHead.particulars',
            'tDvHead.brcode',
        )
            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode);
            })
            ->where('tDvChkData.accountnumber', '=', $id)
            ->where('tDvChkData.checkstatus', '=', 1)
            ->where('tDvChkData.brcode', '=', $brcode)
            ->whereNull('tDvChkData.isScheduled')
            ->orderBy('tDvChkData.uid', 'DESC');
        
        // Apply date range filter if provided
        if ($dateFrom && $dateTo) {
            $query->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo]);
        }
        
        $check = $query->get();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getReleasedChecks($id, $brcode, Request $request)
    {
        // Get date range from query parameters
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = DVCheckData::select(
            'tDvChkData.accountnumber',
            'tDvChkData.checkstatus',
            'tDvChkData.checkdate',
            'tDvChkData.checkamount',
            'tDvChkData.dvnumber',
            'tDvChkData.checknumber',
            'tDvHead.particulars',
            'tDvHead.brcode',
        )
            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode);
            })
            ->where('tDvChkData.accountnumber', '=', $id)
            ->where('tDvChkData.checkstatus', '=', 1)
            ->where('tDvChkData.brcode', '=', $brcode)
            ->where('tDvChkData.isScheduled', '=', 'true')
            ->orderBy('tDvChkData.schedule_date', 'DESC')
            ->orderBy('tDvChkData.uid', 'DESC');
        
        // Apply date range filter if provided
        if ($dateFrom && $dateTo) {
            $query->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo]);
        }
        
        $check = $query->get();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }
    public function getDisbursements($id, $brcode, Request $request)
    {
        set_time_limit(0);
        $currentDate = Carbon::now()->format('Y-m-d');
        
        // Get date range from query parameters
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = DVCheckData::select(
            'tDvChkData.accountnumber',
            'tDvChkData.checkstatus',
            'tDvChkData.checkdate',
            'tDvChkData.checkamount',
            'tDvChkData.dvnumber',
            'tDvChkData.updated_date',
            'tDvChkData.checknumber',
            'tDvHead.particulars',
            'tDvHead.brcode'
        )
            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->where("tDvHead.is_fundtransfer", 1);
            })
            ->where('tDvChkData.accountnumber', '=', $id)
            ->where('tDvChkData.checkstatus', '=', 2)
            ->where('tDvChkData.brcode', '=', $brcode)
            ->orderBy('tDvChkData.updated_date', 'DESC')
            ->orderBy('tDvChkData.uid', 'DESC');
        
        // Apply date range filter if provided
        if ($dateFrom && $dateTo) {
            $query->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo]);
        }
        
        $disbursement = $query->get();

        if (count($disbursement) > 0) {
            return response()->json($disbursement);
        }

        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getTransferChecks(Request $request)
    {
        $brcode = $request->brcode;
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = DVBody::select(
            'tDVBody.acctcode',
            'tDVBody.dvnumber',
            'tDVBody.debit',
            'tDVBody.credit',
            'tDVBody.brcode',
            'tDVHead.particulars',
            'tDvChkData.checkdate',
            'tDvChkData.checknumber',
            'tDvChkData.checkamount',
            'tChckBook.AcctNum as to_accountnumber',
            'tChckBook.BankName as to_acctname'
        )
            ->join('tDVHead', function ($join) use ($brcode) {
                $join->on('tDVHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDVHead.brcode', '=', $brcode);
            })
            ->join('tDvChkData', function ($join) use ($brcode) {
                $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvChkData.brcode', '=', $brcode);
            })
            ->join('tChckBook', function ($join) use ($brcode) {
                $join->on('tChckBook.AcctCode', '=', 'tDVBody.acctcode')
                    ->where('tChckBook.brcode', '=', $brcode);
            })
            ->where('tDVHead.is_fundtransfer', 1)
            ->where('tDVBody.brcode', $brcode)
            ->where('tDVBody.debit', '>', 0)
            ->where('tDvChkData.checkstatus', 2)
            ->where('tDvChkData.accountnumber', $request->accountnumber);
        
        // Apply date range filter if provided
        if ($dateFrom && $dateTo) {
            $query->whereBetween('tDVHead.dvdate', [$dateFrom, $dateTo]);
        }

        $dv = $query->get();

        if (count($dv) > 0) {
            return response()->json($dv);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getFundReceipts(Request $request)
    {
        $brcode = $request->brcode;
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = DVBody::select('tDVBody.acctcode', 'tDVBody.dvnumber', 'tDVBody.debit', 'tDVBody.credit', 'tDVBody.brcode', 'tDvHead.particulars', 'tDvChkData.checkdate', 'tDvChkData.checknumber', 'tDvChkData.checkamount', 'tDvChkData.bank as from_acctname')
            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->where('tDVHead.is_fundtransfer', 1);
            })
            ->join('tDvChkData', function ($join) use ($brcode) {
                $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvChkData.brcode', '=', $brcode);
            })
            ->where('tDvChkData.checkstatus', '=', 5)
            ->where('tDVBody.acctcode', '=', $request->accountcode)
            ->where('tDVBody.debit', '>', 0)
            ->where('tDVBody.brcode', '=', $brcode)
            ->orderBy('tDvChkData.updated_date', 'DESC');
        
        // Apply date range filter if provided
        if ($dateFrom && $dateTo) {
            $query->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo]);
        }
        
        $check = $query->get();

        if (count($check) > 0) {
            return response()->json($check);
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

        $currentDateTime = Carbon::now();

        $check = DVCheckData::where('checknumber', '=', $id)
            ->first();

        if ($check) {
            $updated = $check->update(['checkstatus' => $checkStatus, 'updated_date' => $currentDateTime]);

            if ($updated) {
                return response()->json(['message' => 'Update Success', 'check' => $check]);
            }
            return response()->json(['message' => 'No Record Found'], 400);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }
    public function updateForReleasedCheck(Request $request)
    {
        $check = DVCheckData::where('checknumber', '=', $request->checknumber)
            ->where('brcode', '=', $request->brcode)
            ->first();
        if ($check) {
            $currentDateTime = Carbon::now();

            $updated = $check->update([
                'isScheduled' => 'true',
                "updated_date" => $currentDateTime,
                "schedule_date" => $currentDateTime,
                "scheduled_by" => $request->scheduled_by,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Update Success']);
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
