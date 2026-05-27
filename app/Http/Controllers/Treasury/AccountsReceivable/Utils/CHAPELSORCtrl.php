<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\Utils;

use App\Http\Controllers\Controller;
use App\Models\Finance\OREditRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CHAPELSORCtrl extends Controller
{
    public function fetchORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'uniqueID' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'uniqueID.required' => 'Unique ID is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('mortuary')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        try {
            //
            $orDetails = DB::connection('mortuary')
                ->table('tbl_tOrmast')
                ->where('tbl_tOrmast.Ornumber', $request->ornumber)
                ->where('tbl_tOrmast.BrCode', $request->brcode)
                ->where('tbl_tOrmast.Uniqueid', $request->uniqueID)
                ->orderBy('Uniqueid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch.'], 404);
            }

            if ($orDetails->Cancelled == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.'], 422);
            }

            if ($orDetails->Posted == 1) {
                return response()->json(['message' => 'This OR has been posted. Editing is not allowed.'], 422);
            }

            $entries = DB::connection('mortuary')
                ->table('tbl_tORDetail')
                ->selectRaw('RTRIM(tbl_tORDetail.AcctCode) as acctcode, RTRIM(tbl_tORDetail.AcctName) as acctname, tbl_tORDetail.Debit as debit, tbl_tORDetail.Credit as credit')
                ->where('tbl_tORDetail.Ornumber', $request->ornumber)
                ->where('tbl_tORDetail.BrCode', $request->brcode)
                ->where('tbl_tORDetail.headuid', $orDetails->Uniqueid)
                ->get();


            foreach ($entries as $acct) {
                //check if cash acct
                $isNotChangeable = 0;

                $cashAcct = DB::connection('mortuary')
                    ->table('lib_lbCashAccounts')
                    ->select('AcctCode')
                    ->where('AcctCode', $acct->acctcode)
                    ->where('BrCode', $request->brcode)
                    ->first();

                if (!empty($cashAcct)) {
                    $isNotChangeable = 1;
                }

                $acct->isNotChangeable = $isNotChangeable;
            }

            return response()->json(['head' => $orDetails, 'entries' => $entries, 'company' => 'CHAPELS']);
        } catch (\Exception $e) {
            Log::error('Error fetching OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error fetching OR details.', 'error' => $e->getMessage()], 400);
        }
    }

    public function cancelOR(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'uniqueID' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'uniqueID.required' => 'Unique ID is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('mortuary')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('mortuary')->beginTransaction();

        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id', $request->id)
                ->where('Type', 'cancel')
                ->where('Status', 1)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This OR has already been cancelled'], 400);
            }

            $orDetails = DB::connection('mortuary')
                ->table('tbl_tOrmast')
                ->select('Uniqueid', 'Cancelled', 'Posted')
                ->where('tbl_tOrmast.Ornumber', $request->ornumber)
                ->where('tbl_tOrmast.BrCode', $request->brcode)
                ->where('tbl_tOrmast.Uniqueid', $request->uniqueID)
                ->orderBy('Uniqueid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Cancellation was cancelled'], 404);
            }

            if ($orDetails->Cancelled == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Cancellation is not allowed.']);
            }

            if ($orDetails->Posted == 1) {
                return response()->json(['message' => 'This OR has been posted. Cancellation is not allowed.']);
            }

            DB::connection('mortuary')
                ->table('tbl_tOrmast')
                ->select('Uniqueid')
                ->where('tbl_tOrmast.Ornumber', $request->ornumber)
                ->where('tbl_tOrmast.BrCode', $request->brcode)
                ->where('tbl_tOrmast.Posted', 0)
                ->where('tbl_tOrmast.Cancelled', 0)
                ->where('tbl_tOrmast.Uniqueid', $request->uniqueID)
                ->update(
                    ['Cancelled' => 1]
                );

            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id',  $request->id)
                ->where('Type', 'cancel')
                ->where('Status', 0)
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 1
                    ]
                );

            DB::connection('mortuary')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'transaction_type' => 2,
                    'approve_by' => $request->empid,
                    'approved_date' => date('Y-m-d'),
                ]);


            DB::connection('mortuary')->commit();
            return response()->json(['message' => 'OR cancelled successfully.']);
        } catch (\Exception $e) {
            DB::connection('mortuary')->rollBack();
            Log::error('Error in cancellation of OR: ' . $e->getMessage());
            return response()->json(['message' => 'Error cancelling OR.', 'error' => $e->getMessage()], 400);
        }
    }

    public function saveORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'Ornumber' => 'required',
                'BrCode' => 'required',
                'empid' => 'required',
                'uniqueID' => 'required',
                'entries' => 'required|array|min:1',
            ],
            [
                'Ornumber.required' => 'OR Number is required.',
                'BrCode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'uniqueID.required' => 'Unique ID is required.',
                'entries.required' => 'At least one entry is required for saving.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('mortuary')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('mortuary')->beginTransaction();
        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->Ornumber)
                ->where('BrCode', $request->BrCode)
                ->where('id', $request->id)
                ->where('Type', 'edit')
                ->where('Status', 1)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This OR has already been edited'], 400);
            }

            $orDetails = DB::connection('mortuary')
                ->table('tbl_tOrmast')
                ->where('tbl_tOrmast.Ornumber', $request->Ornumber)
                ->where('tbl_tOrmast.BrCode', $request->BrCode)
                ->where('tbl_tOrmast.Uniqueid', $request->uniqueID)
                ->orderBy('UniqueId', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Editing was cancelled'], 404);
            }

            if ($orDetails->Cancelled == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.']);
            }

            if ($orDetails->Posted == 1) {
                return response()->json(['message' => 'This OR has been posted. Editing is not allowed.']);
            }

            //check if sum of debit is equal to sum of credit
            $totalDebit = 0;
            $totalCredit = 0;
            $totalAmounts = 0;

            foreach ($request->entries as $entry) {
                $totalDebit += floatval($entry['debit']);
                $totalCredit += floatval($entry['credit']);

                //check account
                $mainCash = DB::connection('mortuary')
                    ->table('lib_lbCashAccounts')
                    ->select('AcctCode')
                    ->where('AcctCode', $entry['acctcode'])
                    ->where('BrCode', $orDetails->BrCode)
                    ->first();

                if (!empty($mainCash)) {
                    $totalAmounts += floatval($entry['debit']);
                }
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'The total debit must be equal to total credit.'], 422);
            }

            $totalCash = floatval($request->CashAmount) + floatval($request->CheckAmount) + floatval($request->CCAmount);

            if (round($totalAmounts, 2) != round($totalCash, 2)) {
                return response()->json(['message' => 'New Entries are not equal to the total cash amount of the OR.'], 422);
            }

            //insert row to hist
            DB::connection('mortuary')
                ->table('tbl_tOrmast_hist')
                ->insert([
                    'Ornumber' => $orDetails->Ornumber,
                    'BrCode' => $orDetails->BrCode,
                    'OrDate' => $orDetails->OrDate,
                    'Orsource' => $orDetails->Orsource,
                    'PayType' => $orDetails->PayType,
                    'Referencenumber' => $orDetails->Referencenumber,
                    'Payor' => $orDetails->Payor,
                    'DeceasedName' => $orDetails->DeceasedName,
                    'CashAmount' => $orDetails->CashAmount,
                    'CheckAmount' => $orDetails->CheckAmount,
                    'CCAmount' => $orDetails->CCAmount,
                    'CheckNumber' => $orDetails->CheckNumber,
                    'BankName' => $orDetails->BankName,
                    'CheckDate' => $orDetails->CheckDate,
                    'Cancelled' => $orDetails->Cancelled,
                    'Posted' => $orDetails->Posted,
                    'PostedWhen' => $orDetails->PostedWhen,
                    'Remarks' => $orDetails->Remarks,
                    'OrPrinted' => $orDetails->OrPrinted,
                    'VATRate' => $orDetails->VATRate,
                    'CCBank' => $orDetails->CCBank,
                    'ApprovalCode' => $orDetails->ApprovalCode,
                    'MID' => $orDetails->MID,
                    'trdate' => $orDetails->trdate,
                ]);

            //update tbl_tOrmast amounts
            DB::connection('mortuary')
                ->table('tbl_tOrmast')
                ->where('tbl_tOrmast.Ornumber', $request->Ornumber)
                ->where('tbl_tOrmast.BrCode', $request->BrCode)
                ->where('tbl_tOrmast.Uniqueid', $request->uniqueID)
                ->where('tbl_tOrmast.Posted', 0)
                ->where('tbl_tOrmast.Cancelled', 0)
                ->update([
                    'Ornumber' => $request->Ornumber,
                    'BrCode' => $request->BrCode,
                    'OrDate' => $request->OrDate,
                    'Orsource' => $request->Orsource,
                    'PayType' => $request->PayType,
                    'Referencenumber' => $request->Referencenumber,
                    'Payor' => $request->Payor,
                    'DeceasedName' => $request->DeceasedName,
                    'CashAmount' => $request->CashAmount,
                    'CheckAmount' => $request->CheckAmount,
                    'CCAmount' => $request->CCAmount,
                    'CheckNumber' => $request->CheckNumber,
                    'BankName' => $request->BankName,
                    'CheckDate' => $request->CheckDate,
                    'Cancelled' => $request->Cancelled,
                    'Posted' => $request->Posted,
                    'PostedWhen' => $request->PostedWhen,
                    'Remarks' => $request->Remarks,
                    'OrPrinted' => $request->OrPrinted,
                    'VATRate' => $request->VATRate,
                    'CCBank' => $request->CCBank,
                    'ApprovalCode' => $request->ApprovalCode,
                    'MID' => $request->MID,
                    'trdate' => $request->trdate,
                ]);

            $oldEntries = DB::connection('mortuary')
                ->table('tbl_tORDetail')
                ->where('Ornumber', $request->Ornumber)
                ->where('BrCode', $request->BrCode)
                ->where('headuid', $request->uniqueID)
                ->get();

            foreach ($oldEntries as $entry) {
                //add existing entries to a different table before deletion
                DB::connection('mortuary')
                    ->table('tbl_tORDetail_hist')
                    ->insert([
                        'Ornumber' => $entry->Ornumber,
                        'BrCode' => $entry->BrCode,
                        'AcctCode' => $entry->AcctCode,
                        'AcctName' => $entry->AcctName,
                        'Debit' => $entry->Debit ?? 0,
                        'Credit' => $entry->Credit ?? 0,
                        'Orsource' => $entry->Orsource,
                        'trdate' => $entry->trdate,
                    ]);
            }

            //delete existing entries
            DB::connection('mortuary')
                ->table('tbl_tORDetail')
                ->where('headuid', $orDetails->UniqueId)
                ->where('Ornumber', $request->Ornumber)
                ->where('headuid', $request->uniqueID)
                ->where('BrCode', $request->BrCode)
                ->delete();

            foreach ($request->entries as $entry) {
                DB::connection('mortuary')
                    ->table('tbl_tORDetail')
                    ->insert([
                        'Ornumber' => $request->Ornumber,
                        'BrCode' => $request->BrCode,
                        'AcctCode' => $entry['acctcode'],
                        'AcctName' => $entry['acctname'],
                        'Debit' => $entry['debit'] ?? 0,
                        'Credit' => $entry['credit'] ?? 0,
                        'Orsource' => $orDetails->Orsource,
                        'trdate' => date('Y-m-d'),
                        'headuid' => $request->uniqueID,
                    ]);
            }

            // update request status to 1 - approved
            OREditRequests::where('OrNumber', $request->Ornumber)
                ->where('BrCode', $request->BrCode)
                ->where('id', $request->id)
                ->where('Status', 0)
                ->where('Type', 'edit')
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 1
                    ]
                );

            DB::connection('mortuary')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'transaction_type' => 1,
                    'approve_by' => $request->empid,
                    'approved_date' => date('Y-m-d'),
                ]);

            DB::connection('mortuary')->commit();
            return response()->json(['message' => 'OR details saved successfully.']);
        } catch (\Exception $e) {
            DB::connection('mortuary')->rollBack();
            Log::error('Error saving OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error saving OR details.', 'error' => $e->getMessage()], 500);
        }
    }

    public function getBranchAccounts()
    {
        $accounts = DB::connection('mortuary')
            ->table('lbCoa')
            ->select(DB::Raw('RTRIM(acctcode) as acctcode'), DB::raw('RTRIM(acctname) as acctname'), DB::raw("RTRIM(acctcode) + ' - ' + RTRIM(acctname) as custom_value"))
            ->get();

        return response()->json($accounts);
    }
}
