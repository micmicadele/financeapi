<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\Utils;

use App\Http\Controllers\Controller;
use App\Models\Finance\OREditRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PAWORCtrl extends Controller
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
            DB::connection('paw')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        try {
            //
            $query = DB::connection('paw')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode);

            if ($request->has('uniqueID') && $request->uniqueID != '') {
                $query = $query->where('tOrHead.id', $request->uniqueID);
            }

            $orDetails = $query->orderBy('id', 'desc')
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

            $entries = DB::connection('paw')
                ->table('tOrBody')
                ->selectRaw('RTRIM(tOrBody.acctcode) as acctcode, RTRIM(tOrBody.acctname) as acctname, tOrBody.debit as debit, tOrBody.credit as credit')
                ->where('tOrBody.ornumber', $request->ornumber)
                ->where('tOrBody.brcode', $request->brcode)
                ->where('tOrBody.headid', $orDetails->id)
                ->get();

            foreach ($entries as $acct) {
                //check if cash acct
                $isNotChangeable = 0;

                $cashAcct = DB::connection('paw')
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

            return response()->json(['head' => $orDetails, 'entries' => $entries, 'company' => 'PAW']);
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
            DB::connection('paw')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('paw')->beginTransaction();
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

            $query = DB::connection('paw')
                ->table('tOrHead')
                ->select('id', 'orstatus')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode);

            if ($request->has('uniqueID') && $request->uniqueID != '') {
                $query = $query->where('tOrHead.id', $request->uniqueID);
            }

            $orDetails = $query->orderBy('id', 'desc')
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

            DB::connection('paw')
                ->table('tOrHead')
                ->select('id')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->where('tOrHead.id', $orDetails->id)
                ->where('tOrHead.orstatus', 0)
                ->update(
                    ['orstatus' => 2]
                );

            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                // ->where('id',  $request->id)
                ->where('Type', 'cancel')
                ->where('Status', 0)
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 1
                    ]
                );

            DB::connection('paw')
                ->table('notifications')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'transaction_type' => 6,
                    'approve_by' => $request->empid,
                    'approved_date' => date('Y-m-d'),
                ]);

            DB::connection('paw')->commit();
            return response()->json(['message' => 'OR cancelled successfully.']);
        } catch (\Exception $e) {
            DB::connection('paw')->rollBack();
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
            DB::connection('paw')->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection('paw')->beginTransaction();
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

            $query = DB::connection('paw')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode);

            if ($request->has('ORuniqueID') && $request->ORuniqueID != '') {
                $query = $query->where('tOrHead.id', $request->ORuniqueID);
            }

            $orDetails = $query->orderBy('id', 'desc')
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

                // //check account
                $mainCash = DB::connection('paw')
                    ->table('lbCashAccts')
                    ->select('acctcode')
                    ->where('acctcode', $entry['acctcode'])
                    ->where('brcode', $orDetails->brcode)
                    ->first();

                if (!empty($mainCash)) {
                    if (floatval($entry['debit']) > 0) {
                        $totalAmounts += floatval($entry['debit']);
                    }
                }
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'The total debit must be equal to total credit.'], 422);
            }

            $totalCash = floatval($request->bankdepoamt) + floatval($request->chkamount) + floatval($request->ccamount) + floatval($request->cashamount);

            if (round($totalAmounts, 2) != round($totalCash, 2)) {
                return response()->json(['message' => 'New Entries are not equal to the total cash amount of the OR.'], 422);
            }

            //insert row to hist
            DB::connection('paw')
                ->table('tOrHead_hist')
                ->insert([
                    'brcode' => $orDetails->brcode,
                    'ordate' => $orDetails->ordate,
                    'ornumber' => $orDetails->ornumber,
                    'payor' => $orDetails->payor,
                    'address' => $orDetails->address,
                    'reftype' => $orDetails->reftype,
                    'opnumber' => $orDetails->opnumber,
                    'checknumber' => $orDetails->checknumber,
                    'checkdate' => $orDetails->checkdate,
                    'checkbank' => $orDetails->checkbank,
                    'oramount' => floatval($orDetails->oramount),
                    'bankdeponame' => $orDetails->bankdeponame,
                    'bankdepoamt' => floatval($orDetails->bankdepoamt),
                    'chkamount' => floatval($orDetails->chkamount),
                    'ccamount' => floatval($orDetails->ccamount),
                    'cashamount' => floatval($orDetails->cashamount),
                    'vat' => $orDetails->vat,
                    'paytype' => $orDetails->paytype,
                    'orstatus' => $orDetails->orstatus,
                    'remarks' => $orDetails->remarks,
                    'vatable' => $orDetails->vatable,
                    'paidfor' => $orDetails->paidfor,
                    'orsource' => $orDetails->orsource,
                    'orapplied' => $orDetails->orapplied,
                    'created_at' => $orDetails->created_at,
                    'updated_at' => $orDetails->updated_at,
                ]);

            //update tOrHead amounts
            DB::connection('paw')
                ->table('tOrHead')
                ->where('tOrHead.ornumber', $request->ornumber)
                ->where('tOrHead.brcode', $request->brcode)
                ->where('tOrHead.id', $orDetails->id)
                ->where('tOrHead.orstatus', 0)
                ->update([
                    'ordate' => $request->ordate,
                    'ornumber' => $request->ornumber,
                    'payor' => $request->payor,
                    'address' => $request->address,
                    'reftype' => $request->reftype,
                    'opnumber' => $request->opnumber,
                    'checknumber' => $request->checknumber,
                    'checkdate' => $request->checkdate,
                    'checkbank' => $request->checkbank,
                    'oramount' => floatval($request->oramount),
                    'bankdeponame' => $request->bankdeponame,
                    'bankdepoamt' => floatval($request->bankdepoamt),
                    'chkamount' => floatval($request->chkamount),
                    'ccamount' => floatval($request->ccamount),
                    'cashamount' => floatval($request->cashamount),
                    'vat' => $request->vat,
                    'paytype' => $request->paytype,
                    'orstatus' => $request->orstatus,
                    'remarks' => $request->remarks,
                    'vatable' => $request->vatable,
                    'paidfor' => $request->paidfor,
                    'orsource' => $request->orsource,
                    'orapplied' => $request->orapplied,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->updated_at,
                ]);

            $oldEntries = DB::connection('paw')
                ->table('tOrBody')
                ->where('ornumber', $request->ornumber)
                ->where('brcode', $request->brcode)
                ->where('headid', $orDetails->id)
                ->get();

            foreach ($oldEntries as $entry) {
                //add existing entries to a different table before deletion
                DB::connection('paw')
                    ->table('tOrBody_hist')
                    ->insert([
                        'ornumber' => $entry->ornumber,
                        'brcode' => $entry->brcode,
                        'acctcode' => $entry->acctcode,
                        'acctname' => $entry->acctname,
                        'debit' => $entry->debit ?? 0,
                        'credit' => $entry->credit ?? 0,
                        'remarks' => $entry->remarks ?? '    ',
                        'headid' => $entry->headid,
                        'orsource' => $entry->orsource,
                    ]);
            }

            //delete existing entries
            DB::connection('paw')
                ->table('tOrBody')
                ->where('headid', $orDetails->id)
                ->where('ornumber', $request->ornumber)
                ->where('brcode', $request->brcode)
                ->delete();

            foreach ($request->entries as $entry) {
                DB::connection('paw')
                    ->table('tOrBody')
                    ->insert([
                        'ornumber' => $orDetails->ornumber,
                        'brcode' => $orDetails->brcode,
                        'acctcode' => $entry['acctcode'],
                        'acctname' => $entry['acctname'],
                        'debit' => $entry['debit'] ?? 0,
                        'credit' => $entry['credit'] ?? 0,
                        'remarks' => '   ',
                        'headid' => $orDetails->id,
                        'orsource' => $orDetails->orsource,
                    ]);
            }

            // update request status to 1 - approved
            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                // ->where('id', $request->id)
                ->where('Status', 0)
                ->where('Type', 'edit')
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 1
                    ]
                );

            DB::connection('paw')
                ->table('notifications')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'transaction_type' => 5,
                    'approve_by' => $request->empid,
                    'approved_date' => date('Y-m-d'),
                ]);

            DB::connection('paw')->commit();
            return response()->json(['message' => 'OR details saved successfully.']);
        } catch (\Exception $e) {
            DB::connection('paw')->rollBack();
            Log::error('Error saving OR details: ' . $e->getMessage());
            return response()->json(['message' => 'Error saving OR details.', 'error' => $e->getMessage()], 500);
        }
    }

    public function getBranchAccounts()
    {
        $accounts = DB::connection('paw')
            ->table('lbCoA')
            ->select(DB::Raw('RTRIM(acctcode) as acctcode'), DB::raw('RTRIM(acctname) as acctname'), DB::raw("RTRIM(acctcode) + ' - ' + RTRIM(acctname) as custom_value"))
            ->get();

        return response()->json($accounts);
    }
}
