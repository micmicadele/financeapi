<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\BankList;
use App\Models\Treasury\CheckBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BankController extends Controller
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
            'brcode' => 'required',
            'company' => 'required',
            'acctcode' => 'required',
            'acctname' => 'required',
            'acctnumber' => 'required',
            'bankid' => 'required',
            'BegBal' => 'required',
            'accttype' => 'required',
            // 'bankbranch' => 'required',
            // 'begbalsetupdate' => 'required',
        ];
    }

    public function message()
    {
        return [
            'brcode.required' => 'Company Branch is required',
            'company.required' => 'Company is required',
            'acctcode.required' => 'Account Code is required',
            'acctname.required' => 'Account Name is required',
            'acctnumber.required' => 'Account Number is required',
            'bankid.required' => 'Bank is required',
            'BegBal.required' => 'Begining Balance is required',
            'accttype.required' => 'Account Type is required',
            // 'bankbranch.required' => 'Bank Branch is required',
            // 'begbalsetupdate.required' => 'data is required',
        ];
    }

    public function getBanks()
    {

        // $banks = Bank::join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
        //     ->select('trea_tbl_banks.*', 'trea_lib_banks.bankname', )
        //     ->get();

        $banks = Bank::join('pis.dbo.lbBranch', 'lbBranch.BrCode', 'trea_tbl_banks.brcode')
            ->leftJoin('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->select('trea_tbl_banks.*', 'trea_lib_banks.bankname', 'lbBranch.BrLoc', 'lbBranch.BusName', 'trea_tbl_banks.status',)
            ->orderBy('uid', 'desc')
            // ->where('trea_tbl_banks.acctcode', '!=', 'tokwa')
            ->whereRaw("trea_tbl_banks.acctcode NOT LIKE '%tokwa%'")
            // ->where('trea_tbl_banks.status')
            // ->where('trea_tbl_banks.status', '!=', 1)
            ->where(function ($query) {
                $query->whereNull('trea_tbl_banks.status')
                    ->orWhere('trea_tbl_banks.status', '=', '0')
                    ->orWhere('trea_tbl_banks.status', '=', '');
            })
            ->get();

        $inactive = Bank::join('pis.dbo.lbBranch', 'lbBranch.BrCode', 'trea_tbl_banks.brcode')
            ->leftJoin('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->select('trea_tbl_banks.*', 'trea_lib_banks.bankname', 'lbBranch.BrLoc', 'lbBranch.BusName', 'trea_tbl_banks.status',)
            ->orderBy('uid', 'desc')
            ->whereRaw("trea_tbl_banks.acctcode NOT LIKE '%tokwa%'")
            ->where('trea_tbl_banks.status', '=', 1)
            ->get();

        // $banks = Bank::join('pis.dbo.lbBranch AS lbBranch1', 'lbBranch1.BrCode', '=', 'trea_tbl_banks.brcode')
        // ->leftJoin('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
        // ->join('pis.dbo.lbBranch AS lbBranch2', 'lbBranch2.BrCode', '=', 'trea_tbl_banks.brcode')
        // ->select('trea_tbl_banks.*', 'trea_lib_banks.bankname', 'lbBranch1.BrLoc')
        // ->get();

        return response()->json(['banks' => $banks, 'inactive' => $inactive]);

        // return $this->resultChecker($banks);
    }

    public function getBank($id)
    {
        $bank = Bank::find($id);
        return $this->resultChecker($bank);
    }

    public function store(Request $request)
    {

        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        DB::connection('tfinance')->beginTransaction();

        try {
            $bank = Bank::create([
                'brcode' => $request->brcode,
                'company' => $request->company,
                'acctcode' => $request->acctcode,
                'acctname' => $request->acctname,
                'acctnumber' => $request->acctnumber,
                'bankid' => $request->bankid,
                'BegBal' => $request->BegBal,
                'accttype' => $request->accttype,
                'bankbranch' => $request->bankbranch,
                'begbalsetupdate' => date('Y-m-d'),
            ]);

            $bankName = BankList::where('bankid', $request->bankid)->first();

            $chekBook = CheckBook::firstOrCreate([
                "AcctNum" => $request->acctnumber,
                "BrCode" => $request->brcode,
                "AcctCode" => $request->acctcode,
            ], [
                "BankName" => $bankName ? $bankName->bankname : null,
                "AcctType" => $request->accttype,
                "Status" => '0',
            ]);

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'New Bank Saved Succesfully']);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error Saving: ' . $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $bank = Bank::find($id);
        if ($bank) {
            $updated = $bank->update([
                'brcode' => $request->brcode,
                'company' => $request->company,
                'acctcode' => $request->acctcode,
                'acctname' => $request->acctname,
                'acctnumber' => $request->acctnumber,
                'bankid' => $request->bankid,
                'BegBal' => $request->BegBal,
                'accttype' => $request->accttype,
                'bankbranch' => $request->bankbranch,
                'begbalsetupdate' => date('Y-m-d'),
                // 'status' =>
            ]);

            if ($updated) {
                return response()->json(['message' => 'Bank Updated Succesfully']);
            }
            return response()->json(['message' => 'Error Updating'], 400);
        }
        return response()->json(['message' => 'Record Not Found'], 400);
    }

    public function updateBankStatus(Request $request, $id)
    {
        $bank = Bank::where('uid', $id)->first();
        if ($bank) {
            $updated = $bank->update([
                'status' => $request->status,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Bank Status Updated Succesfully', 'bank' => $bank]);
            }
            return response()->json(['message' => 'Error Updating'], 400);
        }
        return response()->json(['message' => 'Record Not Found'], 400);
    }
}
