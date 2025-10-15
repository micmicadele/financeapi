<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\OREditRequests;
use App\Models\Libraries\Finance\HoAcct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OREditingCtrl extends Controller
{
    protected $libraries;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
    }

    //fetch all OR for Editing
    public function index(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $EmpID = $request->empid;

        $branchAccess = $this->fetchBranchAcces($EmpID);

        $ORForEdit = OREditRequests::select('requests.id', 'requests.OrNumber', 'requests.BrCode', 'lbBranch.BrLoc', 'requests.Status', 'requests.Type', 'requests.Remarks')
            ->leftJoin('PIS.dbo.lbBranch', 'requests.BrCode', '=', 'PIS.dbo.lbBranch.BrCode')
            ->whereIn('requests.BrCode', $branchAccess)
            ->where('requests.Status', 0)
            ->orderBy('requests.OrNumber', 'desc')
            ->get();

        return response()->json($ORForEdit);
    }

    public function disapproveRequest(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection($request->brcode)->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection($request->brcode)->beginTransaction();
        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id', $request->id)
                ->where('Status', '!=', 0)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This Request has already expired.'], 400);
            }

            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id',  $request->id)
                ->where('Status', 0)
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 2
                    ]
                );

            DB::connection($request->brcode)
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 7,
                ]);

            DB::connection($request->brcode)->commit();
            return response()->json(['message' => 'OR disapproved.']);
        } catch (\Exception $e) {
            DB::connection($request->brcode)->rollBack();
            Log::error('Error in disapproval of OR: ' . $e->getMessage());
            return response()->json(['message' => 'Error disapproving OR details.', 'error' => $e->getMessage()], 400);
        }
    }

    public function getBranchAccounts(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        // //check if can connect to branch
        // try {
        //     DB::connection($request->brcode)->getPdo();
        // } catch (\Exception $e) {
        //     Log::error('Primary connection failed: ' . $e->getMessage());
        //     return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        // }

        $accounts = DB::connection('tfinance')
            ->table('lbCoa')
            ->select(DB::Raw('RTRIM(acctcode) as acctcode'), DB::raw('RTRIM(acctname) as acctname'), DB::raw("RTRIM(acctcode) + ' - ' + RTRIM(acctname) as custom_value"))
            ->get();

        //push other codes
        //         100 200
        // DOWN PAYMENT
        // FULL PAYMENT
        // INSTALLMENT PAYMENT
        // TOTAL PRICE [AT NEED]
        // TOTAL PRICE [SPOT CASH]
        $otherAccts = [
            ['acctcode' => '100 200', 'acctname' => 'DOWN PAYMENT', 'custom_value' => '100 200 - DOWN PAYMENT'],
            ['acctcode' => '100 200', 'acctname' => 'FULL PAYMENT', 'custom_value' => '100 200 - FULL PAYMENT'],
            ['acctcode' => '100 200', 'acctname' => 'INSTALLMENT PAYMENT', 'custom_value' => '100 200 - INSTALLMENT PAYMENT'],
            ['acctcode' => '100 200', 'acctname' => 'TOTAL PRICE [AT NEED]', 'custom_value' => '100 200 - TOTAL PRICE [AT NEED]'],
            ['acctcode' => '100 200', 'acctname' => 'TOTAL PRICE [SPOT CASH]', 'custom_value' => '100 200 - TOTAL PRICE [SPOT CASH]'],
        ];

        foreach ($otherAccts as $acct) {
            $accounts->push((object)$acct);
        }

        return response()->json($accounts);
    }

    public function fetchORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection($request->brcode)->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        try {
            //
            $orDetails = DB::connection($request->brcode)
                ->table('tOrMast')
                ->where('tOrMast.OrNumber', $request->ornumber)
                ->where('tOrMast.BrCode', $request->brcode)
                ->orderBy('UniqueId', 'desc')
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

            $entries = DB::connection($request->brcode)
                ->table('tOrDetail')
                ->selectRaw('RTRIM(tOrDetail.GLCode) as acctcode, RTRIM(tOrDetail.GLName) as acctname, tOrDetail.Debit as debit, tOrDetail.Credit as credit')
                ->where('tOrDetail.headuid', $orDetails->UniqueId)
                ->where('tOrDetail.OrNumber', $request->ornumber)
                ->where('tOrDetail.BrCode', $request->brcode)
                ->get();


            foreach ($entries as $acct) {
                //check if cash acct
                $isNotChangeable = 0;

                $cashAcct = DB::connection($request->brcode)
                    ->table('tCashAccounts')
                    ->select('AcctCode')
                    ->where('AcctCode', $acct->acctcode)
                    ->where('BrCode', $request->brcode)
                    ->first();

                if (!empty($cashAcct)) {
                    $isNotChangeable = 1;
                } else {
                    //advances
                    $advancesAcct = DB::connection($request->brcode)
                        ->table('lbAdvancesAccounts')
                        ->select('AcctCode')
                        ->where('AcctCode', $acct->acctcode)
                        ->where('brcode', $request->brcode)
                        ->first();

                    if (!empty($advancesAcct)) {
                        $isNotChangeable = 1;
                    }
                }

                $acct->isNotChangeable = $isNotChangeable;
            }

            return response()->json(['head' => $orDetails, 'entries' => $entries]);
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
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection($request->brcode)->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection($request->brcode)->beginTransaction();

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

            $orDetails = DB::connection($request->brcode)
                ->table('tOrMast')
                ->select('UniqueId', 'Cancelled', 'Posted')
                ->where('tOrMast.OrNumber', $request->ornumber)
                ->where('tOrMast.BrCode', $request->brcode)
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

            DB::connection($request->brcode)
                ->table('tOrMast')
                ->select('UniqueId')
                ->where('tOrMast.OrNumber', $request->ornumber)
                ->where('tOrMast.BrCode', $request->brcode)
                ->where('tOrMast.Posted', 0)
                ->where('tOrMast.Cancelled', 0)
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

            DB::connection($request->brcode)
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 6,
                ]);

            DB::connection($request->brcode)->commit();
            return response()->json(['message' => 'OR cancelled successfully.']);
        } catch (\Exception $e) {
            DB::connection($request->brcode)->rollBack();
            Log::error('Error in cancellation of OR: ' . $e->getMessage());
            return response()->json(['message' => 'Error cancelling OR.', 'error' => $e->getMessage()], 400);
        }
    }

    public function saveORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'OrNumber' => 'required',
                'BrCode' => 'required',
                'empid' => 'required',
                'entries' => 'required|array|min:1',
            ],
            [
                'OrNumber.required' => 'OR Number is required.',
                'BrCode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'entries.required' => 'At least one entry is required for saving.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection($request->BrCode)->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection($request->BrCode)->beginTransaction();
        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->OrNumber)
                ->where('BrCode', $request->BrCode)
                ->where('id', $request->id)
                ->where('Type', 'edit')
                ->where('Status', 1)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This OR has already been edited'], 400);
            }

            $orDetails = DB::connection($request->BrCode)
                ->table('tOrMast')
                ->where('tOrMast.OrNumber', $request->OrNumber)
                ->where('tOrMast.BrCode', $request->BrCode)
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
                $mainCash = DB::connection($request->BrCode)
                    ->table('tCashAccounts')
                    ->select('AcctCode')
                    ->where('AcctCode', $entry['acctcode'])
                    ->where('BrCode', $orDetails->BrCode)
                    ->first();

                if (!empty($mainCash)) {
                    $totalAmounts += floatval($entry['debit']);
                }

                //advances
                $mainAdvances = DB::connection($request->BrCode)
                    ->table('lbAdvancesAccounts')
                    ->select('AcctCode')
                    ->where('AcctCode', $entry['acctcode'])
                    ->where('brcode', $orDetails->BrCode)
                    ->first();

                if (!empty($mainAdvances)) {
                    $totalAmounts += floatval($entry['debit']);
                }
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'The total debit must be equal to total credit.'], 422);
            }

            $totalCash = floatval($request->Amount) + floatval($request->CARDAMOUNT) + floatval($request->ChkAmount);

            if (round($totalAmounts, 2) != round($totalCash, 2)) {
                return response()->json(['message' => 'New Entries are not equal to the total cash amount of the OR.'], 422);
            }

            //insert row to hist
            DB::connection($request->BrCode)
                ->table('tOrMast_hist')
                ->insert([
                    'OrNumber' => $orDetails->OrNumber,
                    'BrCode' => $orDetails->BrCode,
                    'OrDate' => $orDetails->OrDate,
                    'CheckNumber' => $orDetails->CheckNumber,
                    'CheckDate' => $orDetails->CheckDate,
                    'BankName' => $orDetails->BankName,
                    'RecAddress' => $orDetails->RecAddress,
                    'RefDoc' => $orDetails->RefDoc,
                    'RefDocName' => $orDetails->RefDocName,
                    'RefNumber' => $orDetails->RefNumber,
                    'RecFromName' => $orDetails->RecFromName,
                    'RecFrom' => $orDetails->RecFrom,
                    'Amount' => $orDetails->Amount,
                    'VAT' => $orDetails->VAT,
                    'Posted' => $orDetails->Posted,
                    'Cancelled' => $orDetails->Cancelled,
                    'OrSource' => $orDetails->OrSource,
                    'Remarks' => $orDetails->Remarks,
                    'PrNumber' => $orDetails->PrNumber,
                    'PrDate' => $orDetails->PrDate,
                    'SoaNumber' => $orDetails->SoaNumber,
                    'Ordinal' => $orDetails->Ordinal,
                    'ChkAmount' => $orDetails->ChkAmount,
                    'OrNoApplied' => $orDetails->OrNoApplied,
                    'DateApplied' => $orDetails->DateApplied,
                    'CARDAMOUNT' => $orDetails->CARDAMOUNT,
                    'TrDate'    => $orDetails->TrDate,
                    'Extracted' => $orDetails->Extracted,
                    'paidfor' => $orDetails->paidfor,
                    'paidforaddress' => $orDetails->paidforaddress,
                    'notes' => $orDetails->notes,
                ]);

            //update tOrMast amounts
            DB::connection($request->BrCode)
                ->table('tOrMast')
                ->where('tOrMast.OrNumber', $request->OrNumber)
                ->where('tOrMast.BrCode', $request->BrCode)
                ->where('tOrMast.Posted', 0)
                ->where('tOrMast.Cancelled', 0)
                ->update([
                    'OrNumber' => $request->OrNumber,
                    'BrCode' => $request->BrCode,
                    'OrDate' => $request->OrDate,
                    'CheckNumber' => $request->CheckNumber,
                    'CheckDate' => $request->CheckDate,
                    'BankName' => $request->BankName,
                    'RecAddress' => $request->RecAddress,
                    'RefDoc' => $request->RefDoc,
                    'RefDocName' => $request->RefDocName,
                    'RefNumber' => $request->RefNumber,
                    'RecFromName' => $request->RecFromName,
                    'RecFrom' => $request->RecFrom,
                    'Amount' => $request->Amount,
                    'VAT' => $request->VAT,
                    'Posted' => $request->Posted,
                    'Cancelled' => $request->Cancelled,
                    'OrSource' => $request->OrSource,
                    'Remarks' => $request->Remarks,
                    'PrNumber' => $request->PrNumber,
                    'PrDate' => $request->PrDate,
                    'SoaNumber' => $request->SoaNumber,
                    'Ordinal' => $request->Ordinal,
                    'ChkAmount' => $request->ChkAmount,
                    'OrNoApplied' => $request->OrNoApplied,
                    'DateApplied' => $request->DateApplied,
                    'CARDAMOUNT' => $request->CARDAMOUNT,
                    'TrDate'    => $request->TrDate,
                    'Extracted' => $request->Extracted,
                    'paidfor' => $request->paidfor,
                    'paidforaddress' => $request->paidforaddress,
                    'notes' => $request->notes,
                ]);

            $oldEntries = DB::connection($request->BrCode)
                ->table('tOrDetail')
                ->where('headuid', $orDetails->UniqueId)
                ->where('OrNumber', $request->OrNumber)
                ->where('BrCode', $request->BrCode)
                ->get();

            foreach ($oldEntries as $entry) {
                //add existing entries to a different table before deletion
                DB::connection($request->BrCode)
                    ->table('tOrDetail_hist')
                    ->insert([
                        'headuid' => $entry->headuid,
                        'OrNumber' => $entry->OrNumber,
                        'BrCode' => $entry->BrCode,
                        'GLCode' => $entry->GLCode,
                        'GLName' => $entry->GLName,
                        'Debit' => $entry->Debit ?? 0,
                        'Credit' => $entry->Credit ?? 0,
                        'OrSource' => $entry->OrSource,
                    ]);
            }

            //delete existing entries
            DB::connection($request->BrCode)
                ->table('tOrDetail')
                ->where('headuid', $orDetails->UniqueId)
                ->where('OrNumber', $request->OrNumber)
                ->where('BrCode', $request->BrCode)
                ->delete();

            foreach ($request->entries as $entry) {
                DB::connection($request->BrCode)
                    ->table('tOrDetail')
                    ->insert([
                        'headuid' => $orDetails->UniqueId,
                        'OrNumber' => $request->OrNumber,
                        'BrCode' => $request->BrCode,
                        'GLCode' => $entry['acctcode'],
                        'GLName' => $entry['acctname'],
                        'Debit' => $entry['debit'] ?? 0,
                        'Credit' => $entry['credit'] ?? 0,
                        'OrSource' => $orDetails->OrSource,
                    ]);
            }

            // update request status to 1 - approved
            OREditRequests::where('OrNumber', $request->OrNumber)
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

            DB::connection($request->BrCode)
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 5,
                ]);

            DB::connection($request->BrCode)->commit();
            return response()->json(['message' => 'OR details saved successfully.']);
        } catch (\Exception $e) {
            DB::connection($request->BrCode)->rollBack();
            Log::error('Error saving OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error saving OR details.', 'error' => $e->getMessage()], 500);
        }
    }

    private function fetchBranchAcces($EmpID)
    {
        $branchList = [];
        //fetch your access
        $branches = HoAcct::select('brcode')
            ->where('empid', $EmpID)
            ->get();

        foreach ($branches as $branch) {
            $branchList[] = trim($branch->brcode);
        }

        return $branchList;
    }
}
