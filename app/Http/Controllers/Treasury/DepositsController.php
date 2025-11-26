<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Deposits;
use App\Models\Finance\DVBody;
use App\Models\Libraries\PIS\LBBranch;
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
        $deposits = Deposits::select('trea_tbl_deposits.*', 'trea_tbl_banks.bankbranch', 'trea_tbl_banks.acctname as bankname')
            ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
            // ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->whereRaw("trea_tbl_deposits.acctcode NOT LIKE '%tokwa%'")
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
        set_time_limit(0);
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

    public function getReport($brcode)
    {
        set_time_limit(0);
        $currentDate = Carbon::now()->format('Y-m-d');
        $array = [];

        // $brcode = '018';
        // $dvhead = DVHead::select('dvnumber')
        //     ->where('particulars', 'like', '%fund transfer%')
        //     ->where('brcode', $brcode)
        //     ->get();

        // if (count($dvhead) > 0) {
        //     foreach ($dvhead as $data) {

        //         $checkData = DVCheckData::select('accountnumber')
        //             ->where('dvnumber', '=', $data->dvnumber)
        //             ->where('brcode', $brcode)
        //             ->where('checkstatus', 6)
        //             ->first();
        //         if ($checkData) {

        //             $array[] = [
        //                 'accountnumber' => $checkData->accountnumber,
        //             ];
        //         }

        //          get the bibigy
        //         $dvBody = DVBody::select('acctcode')
        //             ->where('dvnumber', '=', $data->dvnumber)
        //             ->where('debit', '>', 0)
        //             ->where('brcode', $brcode)
        //             ->get();

        //         if (count($dvBody) > 0) {

        //             foreach ($dvBody as $body) {
        //                 $checkBook = CheckBook::select('BankName', 'AcctNum')
        //                     ->where('BrCode', $brcode)
        //                     ->where('AcctCode', $body->acctcode)
        //                     ->first();

        //                 if ($checkBook) {
        //                     $array[] = [
        //                         'BankName' => $checkBook->BankName,
        //                         'AcctNum' => $checkBook->AcctNum,
        //                     ];
        //                 }

        //             }

        //         }

        //     }

        // }

        //Get all the banks and avoid repeating banks

        // $banks = Bank::select('acctcode', 'BegBal', 'acctname as BankName', 'brcode', 'acctnumber')
        // // ->groupBy('acctcode', 'BegBal', 'acctname', 'brcode', 'acctnumber')
        //     ->distinct()
        //     ->orderBy('BankName')
        //     ->get();

        $banks = Bank::select('acctcode', 'BegBal', 'acctname as BankName', 'brcode', 'acctnumber')
            ->groupBy('acctcode', 'BegBal', 'acctname', 'brcode', 'acctnumber') // Group by the alias expression
            ->orderBy('BankName') // Order by the original column name 'acctname'
            // ->where('acctname', '!=', 'tokwa')
            // ->where('acctcode', '!=', 'tokwa')
            ->whereRaw("acctcode NOT LIKE '%tokwa%'")
            ->where('brcode', '!=', '999')
            ->where('brcode', '=', $brcode)

            ->get();

        // return $banks;
        $array = [];
        foreach ($banks as $bank) {
            $brcode = $bank->brcode;
            $dvTotal = DVCheckData::where('tDvChkData.checkstatus', 2)
                ->join('tDVHead', 'tDVHead.dvnumber', '=', 'tDvChkData.dvnumber')
                ->where('tDvChkData.accountnumber', $bank->acctnumber)
                // ->where('tDvChkData.checkdate', '<=', $currentDate)
                ->where('tDvChkData.brcode', '=', $bank->brcode)
                ->where('tDVHead.brcode', '=', $bank->brcode)
                ->whereRaw("tDVHead.particulars NOT LIKE '%fund transfer%'")
                ->sum('tDvChkData.checkamount');

            // $releasedTotal = DVCheckData::where('checkstatus', 1)
            //     ->where('accountnumber', $bank->acctnumber)
            // // ->where('checkdate', '<=', $currentDate)
            //     ->where('tDvChkData.brcode', '=', $bank->brcode)
            //     ->sum('checkamount');

            $releasedTotal = DVCheckData::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode);
            })

                // ->join('tDvBody', function ($join) use ($brcode) {
                //     $join->on('tDvBody.dvnumber', '=', 'tDvChkData.dvnumber')
                //         ->where('tDvBody.brcode', '=', $brcode);

                // })

                ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
                ->where('tDvChkData.checkstatus', '=', 1)
                ->where('tDvChkData.brcode', '=', $brcode)
                // ->where('tDvBody.debit', '>', 0)

                ->orderBy('tDvChkData.uid', 'DESC')
                ->sum('tDvChkData.checkamount');

            //working 03-19-24
            // $intransitFunds = DVCheckData::join('tDVHead', 'tDvChkData.dvnumber', '=', 'tDVHead.dvnumber')
            //     ->where('accountnumber', $bank->acctnumber)
            //     ->where('tDVHead.particulars', 'like', '%fund transfer%')
            //     ->where('tDvChkData.transmitfor', 'like', '%admin%')
            // // ->where('checkdate', '<=', $currentDate)
            //     ->sum('checkamount');

            // $intransitFunds = DVCheckData::where('tDvChkData.checkstatus', 2)
            //     ->join('tDVHead', 'tDVHead.dvnumber', '=', 'tDvChkData.dvnumber')
            //     ->where('tDvChkData.accountnumber', $bank->acctnumber)
            // // ->where('tDvChkData.checkdate', '<=', $currentDate)
            //     ->where('tDvChkData.brcode', '=', $bank->brcode)
            //     ->where('tDVHead.brcode', '=', $bank->brcode)
            //     ->whereRaw("tDVHead.particulars LIKE '%fund transfer%'")
            //     ->sum('tDvChkData.checkamount');

            // $intransitFunds = DVBody::join('tDvHead', function ($join) use ($brcode) {
            //     $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
            //         ->where('tDvHead.brcode', '=', $brcode)
            //         ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
            // })
            //     ->join('tDvChkData', function ($join) use ($brcode) {
            //         $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
            //             ->where('tDvChkData.brcode', '=', $brcode);

            //     })

            //     ->where('tDvChkData.checkstatus', '=', 2)
            //     ->where('tDVBody.acctcode', '=', $bank->acctcode)
            //     ->where('tDVBody.credit', '>', 0)
            //     ->where('tDVBody.brcode', '=', $brcode)
            //     ->get();

            $intransitFunds = DVBody::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
            })
                ->join('tDvChkData', function ($join) use ($brcode) {
                    $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                        ->where('tDvChkData.brcode', '=', $brcode);
                })

                ->where('tDvChkData.checkstatus', '=', 2)
                ->where('tDVBody.acctcode', '=', $bank->acctcode)
                ->where('tDVBody.debit', '>', 0)
                ->where('tDVBody.brcode', '=', $brcode)
                ->sum('tDvChkData.checkamount');

            // $intransitFunds = DVCheckData::join('tDVHead', 'tDvChkData.dvnumber', '=', 'tDVHead.dvnumber')
            //     ->where('accountnumber', $bank->acctnumber)
            //     ->where('tDVHead.particulars', 'like', '%fund transfer%')
            //     ->where('tDvChkData.transmitfor', 'like', '%admin%')
            //     ->select('tDVHead.dvnumber', DB::raw('SUM(checkamount) as total'))
            //     ->groupBy('tDVHead.dvnumber')
            //     ->first();

            //get the bibigy
            // $dvBody = DVBody::select('acctcode')
            //     ->where('dvnumber', '=', $data->dvnumber)
            //     ->where('debit', '>', 0)
            //     ->where('brcode', $bank->brcode)
            //     ->get();

            // if (count($dvBody) > 0) {

            //     foreach ($dvBody as $body) {
            //         $checkBook = CheckBook::select('BankName', 'AcctNum')
            //             ->where('BrCode', $bank->brcode)
            //             ->where('AcctCode', $body->acctcode)
            //             ->first();

            //         if ($checkBook) {
            //             $array[] = [
            //                 'BankName' => $checkBook->BankName,
            //                 'AcctNum' => $checkBook->AcctNum,
            //             ];
            //         }

            //     }

            // }

            // $intransitFundsReceiver = DVCheckData::where('checkstatus', 7)
            //     ->where('accountnumber', $bank->acctnumber)
            //     ->sum('checkamount');

            // $intransitFundsReceiver = DVHead::join('tDvBody', 'tDvBody.dvnumber', '=', 'tDVHead.dvnumber')

            //     ->join('tChckBook', 'tChckBook.AcctCode', '=', 'tDvBody.acctcode')
            //     ->where('tChckBook.BrCode', '=', $bank->brcode)

            //     ->where('tDVHead.particulars', 'like', '%fund transfer%')
            // // ->where('tChckBook.transmitfor', 'like', '%admin%')
            //     ->where('tChckBook.AcctCode', '=', $bank->acctcode)
            //     ->where('tDvBody.debit', '>', 0)
            //     ->sum('tDvBody.debit');

            //working 03-19-24
            // $intransitFundsReceiver = DVHead::join('tDvBody', 'tDvBody.dvnumber', '=', 'tDVHead.dvnumber')
            //     ->join('tChckBook', 'tChckBook.AcctCode', '=', 'tDvBody.acctcode')
            //     ->where('tChckBook.BrCode', '=', $bank->brcode)
            //     ->where('tChckBook.AcctCode', '=', $bank->acctcode)
            //     ->where('tDvBody.debit', '>', 0)
            //     ->sum('tDvBody.debit');

            // $intransitFundsReceiver = FundTransfer::where('status', '=', 2)
            //     ->where('accountnumber_to', $bank->acctnumber)
            //     ->sum('check_amount');

            // $intransitFundsReceiver = DVCheckData::where('tDvChkData.checkstatus', 5)
            //     ->join('tDVHead', 'tDVHead.dvnumber', '=', 'tDvChkData.dvnumber')
            //     ->where('tDvChkData.accountnumber', $bank->acctnumber)
            // // ->where('tDvChkData.checkdate', '<=', $currentDate)
            //     ->where('tDvChkData.brcode', '=', $bank->brcode)
            //     ->where('tDVHead.brcode', '=', $bank->brcode)
            //     ->whereRaw("tDVHead.particulars LIKE '%fund transfer%'")
            //     ->sum('tDvChkData.checkamount');

            $intransitFundsReceiver = DVBody::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->whereRaw("tDvHead.particulars  LIKE '%fund transfer%'");
            })
                ->join('tDvChkData', function ($join) use ($brcode) {
                    $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                        ->where('tDvChkData.brcode', '=', $brcode);
                })

                ->where('tDvChkData.checkstatus', '=', 5)
                ->where('tDVBody.acctcode', '=', $bank->acctcode)
                ->where('tDVBody.debit', '>', 0)
                ->where('tDVBody.brcode', '=', $brcode)
                ->sum('tDvChkData.checkamount');

            $deposits = Deposits::where('acctcode', trim($bank->acctcode))
                ->selectRaw('
                    SUM(CASE WHEN CAST(collectiondate AS DATE) = ? THEN amount ELSE 0 END) as sum_with_date,
                    SUM(amount) as total_sum
                ', [$currentDate])
                ->first();


            $bankBanalnce =  ((float) $deposits->total_sum + (float) $bank->BegBal + (float) $intransitFundsReceiver) - (float) $dvTotal;

            $array[] = [
                "Daily" => $deposits->sum_with_date,
                // "BankBalance" => $deposits->total_sum,
                "AcctCode" => $bank->acctcode,
                'brcode' => $bank->brcode,
                'AcctNum' => $bank->acctnumber,
                'BegBal' => $bank->BegBal,
                'BankName' => $bank->BankName,
                'TotalDV' => $dvTotal,
                'TotalReleasedCheck' => $releasedTotal,
                'TotalIntransitFunds' => $intransitFunds,
                'TotalIntransitReceivedFunds' => $intransitFundsReceiver,
                'BankBalance' => $bankBanalnce,
                'AdjustedBalance' => $bankBanalnce - ((float) $releasedTotal),

                // (Bank bal + fund transit - checks released)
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
