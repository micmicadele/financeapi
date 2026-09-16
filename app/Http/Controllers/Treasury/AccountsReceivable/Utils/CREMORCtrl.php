<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\Utils;

use App\Http\Controllers\Controller;
use App\Models\Finance\OREditRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CREMORCtrl extends Controller
{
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
            DB::connection('crematory')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        try {
            //
            $orDetails = DB::connection('crematory')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->orderBy('uid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch.'], 404);
            }

            if ($orDetails->orstatus == 2) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.'], 422);
            }

            if ($orDetails->orstatus == 1) {
                return response()->json(['message' => 'This OR has been posted. Editing is not allowed.'], 422);
            }

            $entries = DB::connection('crematory')
                ->table('tOrBody')
                ->selectRaw('RTRIM(tOrBody.acctcode) as acctcode, RTRIM(tOrBody.acctname) as acctname, tOrBody.debit as debit, tOrBody.credit as credit')
                ->where('tOrBody.ornumber', $request->ornumber)
                ->where('tOrBody.brcode', $request->brcode)
                ->where('tOrBody.headuid', $orDetails->uid)
                ->get();

            foreach ($entries as $acct) {
                //check if cash acct
                $isNotChangeable = 0;

                $cashAcct = DB::connection('crematory')
                    ->table('lbCashAccts')
                    ->select('acctcode')
                    ->where('acctcode', $acct->acctcode)
                    ->where('brcode', $request->brcode)
                    ->first();

                if (!empty($cashAcct)) {
                    $isNotChangeable = 1;
                }

                $acct->isNotChangeable = $isNotChangeable;
            }

            return response()->json(['head' => $orDetails, 'entries' => $entries, 'company' => 'CREMATORY']);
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
            DB::connection('crematory')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('crematory')->beginTransaction();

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

            $orDetails = DB::connection('crematory')
                ->table('tOrHead')
                ->select('uid', 'orstatus')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->orderBy('uid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Cancellation was cancelled'], 404);
            }

            if ($orDetails->orstatus == 2) {
                return response()->json(['message' => 'This OR has been cancelled. Cancellation is not allowed.']);
            }

            if ($orDetails->orstatus == 1) {
                return response()->json(['message' => 'This OR has been posted. Cancellation is not allowed.']);
            }

            DB::connection('crematory')
                ->table('tOrHead')
                ->select('uid')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->where('tOrHead.orstatus', 0)
                ->update(
                    ['orstatus' => 2]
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

            DB::connection('crematory')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 6,
                ]);

            DB::connection('crematory')->commit();
            return response()->json(['message' => 'OR cancelled successfully.']);
        } catch (\Exception $e) {
            DB::connection('crematory')->rollBack();
            Log::error('Error in cancellation of OR: ' . $e->getMessage());
            return response()->json(['message' => 'Error cancelling OR.', 'error' => $e->getMessage()], 400);
        }
    }

    public function saveORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
                'entries' => 'required|array|min:1',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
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
            DB::connection('crematory')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('crematory')->beginTransaction();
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

            $orDetails = DB::connection('crematory')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->orderBy('uid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Editing was cancelled'], 404);
            }

            if ($orDetails->orstatus == 2) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.']);
            }

            if ($orDetails->orstatus == 1) {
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
                $mainCash = DB::connection('crematory')
                    ->table('lbCashAccts')
                    ->select('acctcode')
                    ->where('acctcode', $entry['acctcode'])
                    ->where('brcode', $orDetails->brcode)
                    ->first();

                if (!empty($mainCash)) {
                    $totalAmounts += floatval($entry['debit']);
                }
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'The total debit must be equal to total credit.'], 422);
            }

            $totalCash = floatval($request->oramount) + floatval($request->chkamount);

            if (round($totalDebit, 2) != round($totalCash, 2)) {
                return response()->json(['message' => 'New Entries are not equal to the total cash amount of the OR.'], 422);
            }

            //insert row to hist
            DB::connection('crematory')
                ->table('tOrHead_hist')
                ->insert([
                    'brcode' => $orDetails->brcode,
                    'ordate' => $orDetails->ordate,
                    'ornumber' => $orDetails->ornumber,
                    'payor' => $orDetails->payor,
                    'address' => $orDetails->address,
                    'opnumber' => $orDetails->opnumber,
                    'checknumber' => $orDetails->checknumber,
                    'checkdate' => $orDetails->checkdate,
                    'bank' => $orDetails->bank,
                    'oramount' => $orDetails->oramount,
                    'chkamount' => $orDetails->chkamount,
                    'vat' => $orDetails->vat,
                    'orstatus' => $orDetails->orstatus,
                    'remarks' => $orDetails->remarks,
                    'vatable' => $orDetails->vatable,
                    'orsource' => $orDetails->orsource,
                ]);

            //update tOrHead amounts
            DB::connection('crematory')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->where('tOrHead.orstatus', 0)
                ->update([
                    'brcode' => $request->brcode,
                    'ordate' => $request->ordate,
                    'ornumber' => $request->ornumber,
                    'payor' => $request->payor,
                    'address' => $request->address,
                    'opnumber' => $request->opnumber,
                    'checknumber' => $request->checknumber,
                    'checkdate' => $request->checkdate,
                    'bank' => $request->bank,
                    'oramount' => $request->oramount,
                    'chkamount' => $request->chkamount,
                    'vat' => $request->vat,
                    'orstatus' => $request->orstatus,
                    'remarks' => $request->remarks,
                    'vatable' => $request->vatable,
                    'orsource' => $request->orsource,
                ]);

            $oldEntries = DB::connection('crematory')
                ->table('tOrBody')
                ->where('ornumber', $request->ornumber)
                ->where('brcode', $request->brcode)
                ->where('headuid', $orDetails->uid)
                ->get();

            foreach ($oldEntries as $entry) {
                //add existing entries to a different table before deletion
                DB::connection('crematory')
                    ->table('tOrBody_hist')
                    ->insert([
                        'ornumber' => $entry->ornumber,
                        'brcode' => $entry->brcode,
                        'acctcode' => $entry->acctcode,
                        'acctname' => $entry->acctname,
                        'debit' => $entry->debit ?? 0,
                        'credit' => $entry->credit ?? 0,
                        'remarks' => $entry->remarks,
                        'headuid' => $entry->headuid,
                        'orsource' => $entry->orsource,
                    ]);
            }

            //delete existing entries
            DB::connection('crematory')
                ->table('tOrBody')
                ->where('headuid', $orDetails->uid)
                ->where('ornumber', $request->ornumber)
                ->where('brcode', $request->brcode)
                ->delete();

            foreach ($request->entries as $entry) {
                DB::connection('crematory')
                    ->table('tOrBody')
                    ->insert([
                        'ornumber' => $entry->ornumber,
                        'brcode' => $entry->brcode,
                        'acctcode' => $entry->acctcode,
                        'acctname' => $entry->acctname,
                        'debit' => $entry['debit'] ?? 0,
                        'credit' => $entry['credit'] ?? 0,
                        'remarks' => $entry->remarks,
                        'headuid' => $orDetails->uid,
                        'orsource' => $orDetails->orsource,
                    ]);
            }

            // update request status to 1 - approved
            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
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

            DB::connection('crematory')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 5,
                ]);

            DB::connection('crematory')->commit();
            return response()->json(['message' => 'OR details saved successfully.']);
        } catch (\Exception $e) {
            DB::connection('crematory')->rollBack();
            Log::error('Error saving OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error saving OR details.', 'error' => $e->getMessage()], 500);
        }
    }

    public function getBranchAccounts()
    {
        $accounts = DB::connection('crematory')
            ->table('lbCoA')
            ->select(DB::Raw('RTRIM(acctcode) as acctcode'), DB::raw('RTRIM(acctname) as acctname'), DB::raw("RTRIM(acctcode) + ' - ' + RTRIM(acctname) as custom_value"))
            ->get();

        return response()->json($accounts);
    }
}
