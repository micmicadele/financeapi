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

    public function getChecks($id, $brcode)
    {


        $check = DVCheckData::select(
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
            ->orderBy('tDvChkData.uid', 'DESC')
            ->get();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function getReleasedChecks($id, $brcode)
    {
        $check = DVCheckData::select(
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
            ->orderBy('tDvChkData.uid', 'DESC')
            ->get();

        if ($check) {
            return response()->json($check);
        }
        return response()->json(['message' => 'No Record Found'], 400);
    }
    public function getDisbursements($id, $brcode)
    {
        set_time_limit(0);
        $currentDate = Carbon::now()->format('Y-m-d');

        /**Working but slow */
        // $disbursement = DVCheckData::select('tDvChkData.accountnumber', 'tDvChkData.checkstatus', 'tDvChkData.checkdate', 'tDvChkData.checkamount', 'tDvChkData.dvnumber', 'tDvChkData.checknumber')
        //     ->where('tDvChkData.accountnumber', '=', $id)
        //     ->where('tDvChkData.checkstatus', '=', 2)
        //     ->where('tDvChkData.brcode', '=', $brcode)
        //     ->orderBy('tDvChkData.uid', 'DESC')
        //     ->get();

        // $array = [];

        // if (count($disbursement) > 0) {

        //     foreach ($disbursement as $data) {
        //         $head = DVHead::select('tDvHead.particulars', 'tDvHead.dvnumber', 'tDvHead.brcode')
        //             ->where('tDvHead.brcode', '=', $brcode)
        //             ->whereRaw("tDvHead.particulars NOT LIKE '%fund transfer%'")
        //             ->where('tDvHead.dvnumber', '=', $data->dvnumber)
        //             ->first();
        //         if ($head) {
        //             $array[] = [
        //                 'parcilulars' => $head->particulars,
        //                 'brcode' => $brcode,
        //                 'accountnumber' => $data->accountnumber,
        //                 'checkstatus' => $data->checkstatus,
        //                 'checkamount' => $data->checkamount,
        //                 'dvnumber' => $data->dvnumber,
        //                 'checknumber' => $data->checknumber,
        //                 'checkdate' => $data->checkdate,
        //             ];

        //         }
        //     }

        //     return response()->json($array);
        // }
        $disbursement = DVCheckData::select(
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
                    ->whereRaw("tDvHead.particulars NOT LIKE '%fund transfer%'");
            })
            ->where('tDvChkData.accountnumber', '=', $id)
            ->where('tDvChkData.checkstatus', '=', 2)
            ->where('tDvChkData.brcode', '=', $brcode)
            ->orderBy('tDvChkData.updated_date', 'DESC')
            ->orderBy('tDvChkData.uid', 'DESC')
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

        // $check = FundTransfer::select('check_amount as checkamount', 'check_date as checkdate', 'check_number as checknumber', 'particulars', 'accountnumber_to as accountnumber', 'accountnumber_from', 'accountnumber_to', 'bankname_from', 'bankname_to', 'status', 'id')

        //     ->where('status', '=', '1')
        //     ->where('accountnumber_from', '=', $request->accountnumber)
        //     ->get();
        // return $request->all();

        $brcode = $request->brcode;



        // $dv = DVHead::select(
        //     'tDVBody.acctcode',
        //     'tDVBody.dvnumber',
        //     'tDVBody.debit',
        //     'tDVBody.credit',
        //     'tDVBody.brcode',
        //     'tDVHead.particulars',
        //     'tDvChkData.checkdate',
        //     'tDvChkData.checknumber',
        //     'tDvChkData.checkamount',
        //     'tChckBook.AcctNum as to_accountnumber',
        //     'tChckBook.BankName as to_acctname'
        // )
        //     ->join('tDVBody', function ($join) use ($brcode) {
        //         $join->on('tDVBody.dvnumber', '=', 'tDVHead.dvnumber')
        //             ->where('tDVBody.brcode', $brcode);
        //     })
        //     ->join('tDvChkData', function ($join) use ($brcode) {
        //         $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
        //             ->where('tDvChkData.brcode', $brcode);
        //     })
        //     ->join('tChckBook', function ($join) use ($brcode) {
        //         $join->on('tChckBook.AcctCode', '=', 'tDVBody.acctcode')
        //             ->where('tChckBook.brcode', '=', $brcode);
        //     })
        //     ->where('tDVHead.particulars', 'like', '%fund transfer%')

        //     ->where('tDVHead.brcode', $brcode)
        //     ->where('tDvChkData.checkstatus', 2)
        //     ->where('tDVBody.debit', '>', 0)
        //     ->where('tDVBody.brcode', $brcode)
        //     ->where('tDvChkData.accountnumber', $request->accountnumber)
        //     ->get();

        // return response()->json($dv);

        $dv = DVBody::select(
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



            ->where('tDVHead.particulars', 'like', '%fund transfer%')
            ->where('tDVBody.brcode', $brcode)
            ->where('tDVBody.debit', '>', 0)
            ->where('tDvChkData.checkstatus', 2)
            ->where('tDvChkData.accountnumber', $request->accountnumber)



            ->where('tDVHead.brcode', $brcode)
            ->get();

        return response()->json($dv);




        $check = DVBody::select('tDVBody.acctcode', 'tDVBody.dvnumber', 'tDVBody.debit', 'tDVBody.credit', 'tDVBody.brcode', 'tDvHead.particulars', 'tDvChkData.checkdate', 'tDvChkData.checknumber', 'tDvChkData.checkamount', 'tChckBook.AcctNum as to_accountnumber', 'tChckBook.BankName as to_acctname')



            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
            })

            ->join('tDvChkData', function ($join) use ($brcode) {
                $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvChkData.brcode', '=', $brcode);
            })

            ->join('tChckBook', function ($join) use ($brcode) {
                $join->on('tChckBook.AcctCode', '=', 'tDVBody.acctcode')
                    ->where('tChckBook.brcode', '=', $brcode);
            })

            ->where('tDvChkData.checkstatus', '=', 2)
            ->where('tDVBody.acctcode', '=', $request->accountcode)

            ->where('tDvChkData.accountnumber', '=', $request->accountnumber)


            ->where('tDVBody.debit', '>', 0)
            ->where('tDVBody.brcode', '=', $brcode)


            // ->where('tDVBody.credit', '>', 0)
            // ->whereDate('tDvHead.dvdate', '>=', Carbon::now()->subDays(3)) //added condition to filter checks from the last 3 days

            ->get();

        // $brcode = $request->brcode;
        // $check = DVCheckData::select(
        //     'tDvChkData.accountnumber',
        //     'tDvChkData.checkstatus',
        //     'tDvChkData.checkdate',
        //     'tDvChkData.checkamount',
        //     'tDvChkData.dvnumber',
        //     'tDvChkData.checknumber',
        //     'tDvHead.particulars',
        //     'tDvHead.brcode',
        //     'tDVBody.acctcode',
        //     'trea_tbl_banks.acctnumber as to_accountnumber',
        //     'trea_tbl_banks.acctname as to_acctname'
        // )
        //     ->join('tDvHead', function ($join) use ($brcode) {
        //         $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
        //             ->where('tDvHead.brcode', '=', $brcode)
        //             ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
        //     })
        //     ->join('tDVBody', function ($join) use ($brcode) {
        //         $join->on('tDVBody.dvnumber', '=', 'tDvChkData.dvnumber')
        //             ->where('tDVBody.brcode', '=', $brcode);

        //     })

        //     ->join('trea_tbl_banks', function ($join) use ($brcode) {
        //         $join->on('trea_tbl_banks.acctcode', '=', 'tDVBody.acctcode')
        //             ->where('trea_tbl_banks.brcode', '=', $brcode);

        //     })
        // // ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'tDVBody.acctcode')

        //     ->where('tDvChkData.accountnumber', '=', $request->accountnumber)
        //     ->where('tDvChkData.checkstatus', '=', 2)
        //     ->where('tDvChkData.brcode', '=', $brcode)
        //     ->orderBy('tDvChkData.uid', 'DESC')
        //     ->get();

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

        // $intransitFundsReceiver = FundTransfer::select('check_amount as checkamount', 'check_date as checkdate', 'check_number as checknumber', 'particulars', 'accountnumber_to as accountnumber', 'accountnumber_from', 'accountnumber_to', 'bankname_from', 'bankname_to', 'status', 'id')

        // // ->where('status', '=', '1')
        //     ->where('accountnumber_to', '=', $request->accountnumber)
        //     ->get();
        $brcode = $request->brcode;

        $check = DVBody::select('tDVBody.acctcode', 'tDVBody.dvnumber', 'tDVBody.debit', 'tDVBody.credit', 'tDVBody.brcode', 'tDvHead.particulars', 'tDvChkData.checkdate', 'tDvChkData.checknumber', 'tDvChkData.checkamount', 'tDvChkData.bank as from_acctname')
            ->join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
            })
            ->join('tDvChkData', function ($join) use ($brcode) {
                $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvChkData.brcode', '=', $brcode);
            })

            ->where('tDvChkData.checkstatus', '=', 5)
            ->where('tDVBody.acctcode', '=', $request->accountcode)
            ->where('tDVBody.debit', '>', 0)
            ->where('tDVBody.brcode', '=', $brcode)
            ->orderBy('tDvChkData.updated_date', 'DESC')
            ->get();

        // return response()->json($check);

        // $check = DVCheckData::select(
        //     'tDvChkData.accountnumber',
        //     'tDvChkData.checkstatus',
        //     'tDvChkData.checkdate',
        //     'tDvChkData.checkamount',
        //     'tDvChkData.dvnumber',
        //     'tDvChkData.checknumber',
        //     'tDvHead.particulars',
        //     'tDvHead.brcode'
        // )
        //     ->join('tDvHead', function ($join) use ($brcode) {
        //         $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
        //             ->where('tDvHead.brcode', '=', $brcode)
        //             ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
        //     })

        //     ->where('tDvChkData.accountnumber', '=', $request->accountnumber)
        //     ->where('tDvChkData.checkstatus', '=', 5)
        //     ->where('tDvChkData.brcode', '=', $brcode)
        //     ->orderBy('tDvChkData.uid', 'DESC')
        //     ->get();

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
