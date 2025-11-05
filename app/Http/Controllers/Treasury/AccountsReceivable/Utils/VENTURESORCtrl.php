<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\Utils;

use App\Http\Controllers\Controller;
use App\Models\Finance\OREditRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class VENTURESORCtrl extends Controller
{
    public function fetchORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
                'uniqueID' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'uniqueID.required' => 'Unique ID is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('ventures')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        try {
            //
            $orDetails = DB::connection('ventures')
                ->table('tOrMast')
                ->selectRaw("cast(uniqueid as int) as uniqueid, rtrim(ornumber) as ornumber, ordate, rtrim(payeetype) as payeetype, rtrim(unittype) as unittype,
referenceno, rtrim(payee) as payee, rtrim(checknumber) as checknumber, checkdate, rtrim(bankname) as bankname, checkamount, cashamount, otherreference, orsource, logid, coalesce(cancelled,0) as cancelled, coalesce(POSTED,0) as POSTED, vat")
                ->where('tOrMast.ornumber', $request->ornumber)
                ->where('tOrMast.uniqueid', $request->uniqueID)
                ->orderBy('uniqueid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch.'], 404);
            }

            if (intval($orDetails->cancelled) == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.'], 422);
            }

            if (intval($orDetails->POSTED) == 1) {
                return response()->json(['message' => 'This OR has been posted. Editing is not allowed.'], 422);
            }

            $orDetails->brcode = $request->brcode;

            $entries = DB::connection('ventures')
                ->table('tOrDetails')
                ->selectRaw('RTRIM(tOrDetails.acctcode) as acctcode, RTRIM(tOrDetails.acctname) as acctname, tOrDetails.debit as debit, tOrDetails.credit as credit')
                ->where('tOrDetails.ornumber', $request->ornumber)
                ->where('tOrDetails.headuid', $request->uniqueID)
                ->orderBy('tOrDetails.acctcode', 'asc')
                ->get();

            foreach ($entries as $acct) {
                //check if cash acct
                $isNotChangeable = 0;

                $cashAcct = DB::connection('ventures')
                    ->table('tcashaccounts')
                    ->select('acctcode')
                    ->where('acctcode', $acct->acctcode)
                    ->first();

                if (!empty($cashAcct)) {
                    $isNotChangeable = 1;
                }

                $acct->isNotChangeable = $isNotChangeable;
            }

            return response()->json(['head' => $orDetails, 'entries' => $entries, 'company' => 'VENTURES']);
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
                'uniqueID' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'uniqueID.required' => 'Unique ID is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('ventures')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('ventures')->beginTransaction();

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

            $orDetails = DB::connection('ventures')
                ->table('tOrMast')
                ->select('uniqueid', 'cancelled', 'POSTED', 'referenceno')
                ->where('tOrMast.OrNumber', $request->ornumber)
                ->where('tOrMast.BrCode', $request->brcode)
                ->where('tOrMast.uniqueid', $request->uniqueID)
                ->orderBy('uniqueid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Editing was cancelled'], 404);
            }

            if (intval($orDetails->cancelled) == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.']);
            }

            if ($orDetails->POSTED == 1) {
                return response()->json(['message' => 'This OR has been posted. Editing is not allowed.']);
            }

            DB::connection('ventures')
                ->table('tOrderofPayment')
                ->select('uniqueid')
                ->where('tOrderofPayment.opnumber', $orDetails->referenceno)
                ->update(
                    ['done' => 0]
                );

            DB::connection('ventures')
                ->table('tOrMast')
                ->select('UniqueId')
                ->where('tOrMast.ornumber', $request->ornumber)
                ->where('tOrMast.POSTED', 0)
                ->where('tOrMast.cancelled', 0)
                ->where('tOrMast.uniqueid', $request->uniqueID)
                ->update(
                    ['cancelled' => 1]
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

            DB::connection('ventures')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 6,
                ]);

            DB::connection('ventures')->commit();
            return response()->json(['message' => 'OR cancelled successfully.']);
        } catch (\Exception $e) {
            DB::connection('ventures')->rollBack();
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
                'ORuniqueID' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'entries.required' => 'At least one entry is required for saving.',
                'ORuniqueID.required' => 'Unique ID is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection('ventures')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('ventures')->beginTransaction();
        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id', $request->id)
                ->where('Type', 'edit')
                ->where('Status', 1)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This OR has already been edited'], 400);
            }

            $orDetails = DB::connection('ventures')
                ->table('tOrMast')
                ->where('tOrMast.ornumber', $request->ornumber)
                ->where('tOrMast.uniqueid', $request->ORuniqueID)
                ->orderBy('uniqueid', 'desc')
                ->first();

            if (empty($orDetails)) {
                return response()->json(['message' => 'OR Number not found in the specified branch. Editing was cancelled'], 404);
            }

            if (intval($orDetails->cancelled) == 1) {
                return response()->json(['message' => 'This OR has been cancelled. Editing is not allowed.']);
            }

            if ($orDetails->POSTED == 1) {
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
                $mainCash = DB::connection('ventures')
                    ->table('tcashaccounts')
                    ->select('acctcode')
                    ->where('acctcode', $entry['acctcode'])
                    ->first();

                if (!empty($mainCash)) {
                    $totalAmounts += floatval($entry['debit']);
                }
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'The total debit must be equal to total credit.'], 422);
            }

            $totalCash = floatval($request->checkamount) + floatval($request->cashamount);

            if (round($totalAmounts, 2) != round($totalCash, 2)) {
                return response()->json(['message' => 'New Entries are not equal to the total cash amount of the OR.'], 422);
            }

            //insert row to hist
            DB::connection('ventures')
                ->table('tOrMast_hist')
                ->insert([
                    'ornumber' => $orDetails->ornumber,
                    'ordate' => $orDetails->ordate,
                    'payeetype' => $orDetails->payeetype,
                    'unittype' => $orDetails->unittype,
                    'referenceno' => $orDetails->referenceno,
                    'payee' => $orDetails->payee,
                    'checknumber' => $orDetails->checknumber,
                    'checkdate' => $orDetails->checkdate,
                    'bankname' => $orDetails->bankname,
                    'checkamount' => $orDetails->checkamount,
                    'cashamount' => $orDetails->cashamount,
                    'otherreference' => $orDetails->otherreference,
                    'orsource' => $orDetails->orsource,
                    'logid' => $orDetails->logid,
                    'cancelled' => $orDetails->cancelled,
                    'POSTED' => $orDetails->POSTED,
                    'vat' => $orDetails->vat,
                    'REMARKS' => $orDetails->REMARKS,
                    'payformonth' => $orDetails->payformonth,
                ]);

            //update tOrMast amounts
            DB::connection('ventures')
                ->table('tOrMast')
                ->where('tOrMast.ornumber', $request->ornumber)
                ->where('tOrMast.POSTED', 0)
                ->where('tOrMast.cancelled', 0)
                ->update([
                    'ornumber' => $request->ornumber,
                    'ordate' => $request->ordate,
                    'payeetype' => $request->payeetype,
                    'unittype' => $request->unittype,
                    'referenceno' => $request->referenceno,
                    'payee' => $request->payee,
                    'checknumber' => $request->checknumber,
                    'checkdate' => $request->checkdate,
                    'bankname' => $request->bankname,
                    'checkamount' => $request->checkamount,
                    'cashamount' => $request->cashamount,
                    'otherreference' => $request->otherreference,
                    'orsource' => $request->orsource,
                    'logid' => $request->logid,
                    'cancelled' => $request->cancelled,
                    'POSTED' => $request->POSTED,
                    'vat' => $request->vat,
                    'REMARKS' => $request->REMARKS,
                    'payformonth' => $request->payformonth,
                ]);

            $oldEntries = DB::connection('ventures')
                ->table('tOrDetails')
                ->where('ornumber', $request->ornumber)
                ->get();

            foreach ($oldEntries as $entry) {
                //add existing entries to a different table before deletion
                DB::connection('ventures')
                    ->table('tOrDetails_hist')
                    ->insert([
                        'orsource' => $entry->orsource,
                        'ornumber' => $entry->ornumber,
                        'acctcode' => $entry->acctcode,
                        'acctname' => $entry->acctname,
                        'particulars' => $entry->particulars,
                        'debit' => $entry->debit,
                        'credit' => $entry->credit,
                        'trdate' => $entry->trdate,
                    ]);
            }

            //delete existing entries
            DB::connection('ventures')
                ->table('tOrDetails')
                ->where('ornumber', $request->ornumber)
                ->delete();

            foreach ($request->entries as $entry) {
                DB::connection('ventures')
                    ->table('tOrDetails')
                    ->insert([
                        'ornumber' => $request->ornumber,
                        'orsource' => $orDetails->orsource,
                        'acctcode' => $entry['acctcode'],
                        'acctname' => $entry['acctname'],
                        'debit' => $entry['debit'] ?? 0,
                        'credit' => $entry['credit'] ?? 0,
                        'particulars' => $entry['particulars'] ?? '',
                        'trdate' => date('Y-m-d'),
                        'headuid' => $orDetails->uniqueid,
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

            DB::connection('ventures')
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 5,
                ]);

            DB::connection('ventures')->commit();
            return response()->json(['message' => 'OR details saved successfully.']);
        } catch (\Exception $e) {
            DB::connection('ventures')->rollBack();
            Log::error('Error saving OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error saving OR details.', 'error' => $e->getMessage()], 500);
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

        //check if can connect to branch
        try {
            DB::connection('ventures')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        $accounts = DB::connection('ventures')
            ->table('lbCOA')
            ->select(DB::Raw('RTRIM(acctcode) as acctcode'), DB::raw('RTRIM(acctname) as acctname'), DB::raw("RTRIM(acctcode) + ' - ' + RTRIM(acctname) as custom_value"))
            ->get();

        return response()->json($accounts);
    }
}
