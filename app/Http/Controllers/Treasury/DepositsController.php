<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Deposits;
use App\Models\Treasury\DVCheckData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DepositsController extends Controller
{
    //

    public function resultChecker($result)
    {

        if ($result != null) {
            if (is_object($result)) {
                if (!empty(get_object_vars($result))) {
                    return response()->json($result);
                } elseif (count($result) > 0) {
                    // If $result is an array and it's not empty, you can return it here.
                    return response()->json($result);
                } else {
                    return response()->json(["message" => "No Record Found"], 400);
                }
            }
        }
        // If $result is null, an empty array, or an empty object, return "No Record Found."
        return response()->json(["message" => "No Record Found"], 400);
    }

    public function rules()
    {
        return [
            'brcode' => 'required|max:255',
            'acctcode' => 'required|max:255',
            'amount' => 'required|max:255',
            'collectiondate' => 'required|max:255',
            'depositdate' => 'required|max:255',
        ];
    }

    public function message()
    {
        return [
            'brcode.required' => 'BrCode is requiried',
            'acctcode.required' => 'Account Code is required',
            'amount.required' => 'Amount is requiried',
            'collectiondate.required' => 'Collection Date is requiried',
            'depositdate.required' => 'Deposit Date is requiried',
        ];
    }

    public function getDeposits()
    {
        // $deposits = Deposits::all();
        $deposits = Deposits::select('trea_tbl_deposits.*', 'trea_tbl_banks.bankbranch', 'trea_lib_banks.bankname')
            ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
            ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
        // ->join('tDvBody', 'tDvBody.acctname', '=', 'trea_tbl_deposits.acctcode')

            ->get();

        return $this->resultChecker($deposits);
    }

    public function getDeposit($id)
    {
        // $deposit = Deposits::find($id);
        $deposit = Deposits::select('trea_tbl_deposits.*', 'trea_tbl_banks.bankbranch', 'trea_lib_banks.bankname', 'trea_tbl_banks.acctnumber')
            ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
            ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->where('trea_tbl_deposits.uid', '=', $id)
            ->first();
        return $this->resultChecker($deposit);
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }
        $deposit = Deposits::create([
            'brcode' => $request->brcode,
            'acctcode' => $request->acctcode,
            'amount' => $request->amount,
            'collectiondate' => $request->collectiondate,
            'depositdate' => $request->depositdate,
            'remarks' => $request->remarks,
        ]);

        if ($deposit) {
            return response()->json(['message' => 'New Bank Saved Succesfully']);
        }
        return response()->json(['message' => 'Error Saving'], 400);
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $deposit = Deposits::find($id);

        if ($deposit) {
            $updated = $deposit->update([
                'brcode' => $request->brcode,
                'acctcode' => $request->acctcode,
                'amount' => $request->amount,
                'collectiondate' => $request->collectiondate,
                'depositdate' => $request->depositdate,
                'remarks' => $request->remarks,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Bank Deposit Updated Succesfully']);
            }
            return response()->json(['message' => 'Error Updating'], 400);
        }
        return response()->json(['message' => 'Record Not Found'], 400);
    }

    public function getBankAccount($id)
    {
        $banks = Bank::select('trea_tbl_banks.bankbranch', 'trea_tbl_banks.acctcode', 'trea_lib_banks.bankname')
            ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->where('brcode', '=', $id)
            ->get();
        return $this->resultChecker($banks);
    }

    public function getReport()
    {
        $currentDate = Carbon::now()->format('Y-m-d');
        $array = [];

        //Get all the banks and avoid repeating banks
        // $banks = Bank::select('acctcode', 'BegBal', 'acctname as BankName', 'brcode', 'acctnumber')
        //     ->orderBy('BankName')
        //     ->get();

        // if (count($banks) > 0) {
        //     foreach ($banks as $bank) {
        //         $dv = DVCheckData::select(DB::raw('SUM(tDvChkData.checkamount) as Total'))
        //             ->where('tDvChkData.checkstatus', '=', 2)
        //             ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
        //             ->where('tDvChkData.checkdate', '<=', $currentDate)
        //             ->first();

        //         $released = DVCheckData::select(DB::raw('SUM(tDvChkData.checkamount) as TotalReleasedCheck'))
        //             ->where('tDvChkData.checkstatus', '=', 1)
        //             ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
        //             ->where('tDvChkData.checkdate', '<=', $currentDate)
        //             ->first();

        //         array_push($array, [
        //             'brcode' => $bank->brcode,
        //             'AcctNum' => $bank->acctnumber,
        //             'BankName' => $bank->BankName,
        //             'TotalDV' => $dv->Total,
        //             'TotalReleasedCheck' => $released->TotalReleasedCheck,
        //         ]);

        //     }
        // }
        $banks = Bank::select('acctcode', 'BegBal', 'acctname as BankName', 'brcode', 'acctnumber')
            ->groupBy('acctcode', 'BegBal', 'acctname', 'brcode', 'acctnumber')
            ->orderBy('acctname')
            ->get();

        $array = [];
        foreach ($banks as $bank) {
            $dvTotal = DVCheckData::where('checkstatus', 2)
                ->where('accountnumber', $bank->acctnumber)
                ->where('checkdate', '<=', $currentDate)
                ->sum('checkamount');

            $releasedTotal = DVCheckData::where('checkstatus', 1)
                ->where('accountnumber', $bank->acctnumber)
                ->where('checkdate', '<=', $currentDate)
                ->sum('checkamount');

            $array[] = [
                'brcode' => $bank->brcode,
                'AcctNum' => $bank->acctnumber,
                'BegBal' => $bank->BegBal,
                'BankName' => $bank->BankName,
                'TotalDV' => $dvTotal,
                'TotalReleasedCheck' => $releasedTotal,
            ];
        }

        //Fund trasfer sana
        // $fund = DVHead::select('tDVHead.dvnumber', 'tDVHead.brcode', 'tDvChkData.accountnumber', 'tDVBody.acctname', 'tDVBody.debit')
        //     ->join('tDvChkData', 'tDvChkData.dvnumber', '=', 'tDVHead.dvnumber')
        //     ->join('tDVBody', 'tDVBody.dvnumber', '=', 'tDVHead.dvnumber')
        //     ->where('tDVHead.particulars', 'like', '%fund transfer%')
        //     ->where('tDVBody.debit', '>', 0)
        //     ->where('acctcode', 'like', '%100 100-%')
        //     ->get();

        // return $fund;

        /*WORKING */
        // $banks = CheckBook::select(
        //     'tChckBook.AcctNum',
        //     'tChckBook.BankName',
        //     'trea_tbl_banks.BegBal',
        //     DB::raw('SUM(tDvChkData.checkamount) as Total')
        // )
        //     ->join('tDvChkData', 'tDvChkData.accountnumber', '=', 'tChckBook.AcctNum')
        //     ->join('trea_tbl_banks', 'trea_tbl_banks.acctnumber', '=', 'tChckBook.AcctNum')
        //     ->where('tDvChkData.checkstatus', '=', 2)
        //     ->where('tDvChkData.checkdate', '<=', $currentDate)
        //     ->groupBy('tChckBook.AcctNum', 'tChckBook.BankName', 'trea_tbl_banks.BegBal')
        //     ->distinct()
        //     ->get();
        return $array;
        return $this->resultChecker($array);

    }

}
