<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Libraries\Finance\AdvancesLedgerNameList;
use App\Models\Libraries\Finance\TaxPayers;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ForwardedBalanceCtrl extends Controller
{
    public function checkIfTINexists($TIN)
    {
        $Advances_Ledger = AdvancesLedgerNameList::find($TIN);

        $Tax_Payer = TaxPayers::find($TIN);

        if (!empty($Advances_Ledger) || !empty($Tax_Payer)) {
            return true;
        }
    }

    public function checkIfAdvancesExist(object $data)
    {

        $data = AdvancesLedgerHead::where('brcode', '=', $data->brcode)
            ->where('empid', '=', $data->empid)
            ->where('tin', '=', $data->TIN)
            ->where('acctcode', '=', $data->acctcode)
            ->where('refno', '=', $data->refno)
            ->where('particulars', 'LIKE', '%' . $data->particulars . '%')
            ->whereDate('refdate', '<=', $data->cutoff)
            ->first();

        if (!empty($data)) {
            return true;
        }
    }

    public function addNameToList(Request $request)
    {

        $libraries = new LibrariesCtrl();

        $branch_details = $libraries->getBranchDetails($request->BrCode);

        $TIN = $request->TIN;
        $PADDED_TIN = str_pad($TIN, 13, "0", STR_PAD_RIGHT);
        $formatted_name = array_filter([$request?->fname, $request?->mname, $request?->suffix]);
        $formatted_name_with_tin = array_filter([$request?->fname, $request?->mname, $request?->lname, $request?->suffix]);

        $name = (object) [
            'first' => $request->fname,
            'middle' => $request->mname,
            'last' => $request->lname,
            'suffix' => $request->suffix,
            'full' => $request?->lname . ", " . implode(' ', $formatted_name),
            'full_tin' =>   implode(' ', $formatted_name_with_tin) . " [" . $PADDED_TIN . "]",
        ];

        $data_for_advances_ledger_list = (array) [
            'empid' => $request->EmpID,
            'tin' => $PADDED_TIN,
            'disname', $name->full,
            'division' => trim($branch_details->BrLoc),
        ];

        $data_for_tax_payer_list = (array) [
            "TIN"  => $PADDED_TIN,
            "TIN1"  => $TIN,
            "TIN2" => '0000',
            "LastName" => $name->last,
            "FirstName"  => $name->first,
            "MiddleName" => $name->middle,
            "Suffix" => $name->suffix,
            "RegName" => $name->full_tin,
            "Address1" => $request->address,
            "Individual" => 1,
        ];

        try {

            $is_existing = $this->checkIfTINexists($PADDED_TIN);

            if ($is_existing == true) {
                return response()
                    ->json(['message' => "TIN number already exists!"], 400);
            }

            TaxPayers::create($data_for_tax_payer_list);
            AdvancesLedgerNameList::create($data_for_advances_ledger_list);

            DB::commit();
            return response()
                ->json(['message' => "You have successfully added new details!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function addAdvances(Request $request)
    {
        $libraries = new LibrariesCtrl();

        $account_details = $libraries->getAccountDetails($request->acctcode);

        $TIN = $request->TIN;
        $PADDED_TIN = str_pad($TIN, 13, "0", STR_PAD_RIGHT);

        $ledger_head = (array) [
            'brcode',
            'empid',
            'tin' => $PADDED_TIN,
            'acctcode' => $request->acctcode,
            'acctname' => $account_details->acctname,
            'refdate',
            'refno',
            'particulars',
            'remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
            'posted' => 0,
        ];

        $ledger_body = (array) [
            'refdates' => '',
            'refnos',
            'refdoc',
            'remarks' => 'BEGINNING BALANCE',
            'begbal' => 0,
            'debit' => 0,
            'credit' => 0,
            'endbal' => 0,
            'cutoffdate' => 0,
        ];

        try {
            $advances_ledger_head = AdvancesLedgerHead::create($ledger_head);

            if ($advances_ledger_head) {
                $ledger_body['myuid'] = $advances_ledger_head->uid;

                AdvancesLedgerBody::create($ledger_body);
            }

            DB::commit();
            return response()
                ->json(['message' => "Saving of Advances has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function postBalance(Request $request, string $id)
    {
        $data = (array) [
            'posted' => 1,
            'posted_remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
        ];

        try {

            AdvancesLedgerHead::where('uid', '=', $id)
                ->update($data);

            DB::commit();
            return response()
                ->json(['message' => "Posting has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteBalance(Request $request, string $uid)
    {
        $cutoff_date = date('Y-m-d', strtotime($request->cutoff));

        $data = (array) [
            'posted' => 2,
            'posted_remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
        ];

        try {
            //update head
            AdvancesLedgerHead::where('uid', '=', $uid)
                ->update([$data]);

            //delete body
            AdvancesLedgerBody::where('uid', '=', $uid)
                ->whereDate('cutoffdate', '=', $cutoff_date)
                ->delete();

            DB::commit();
            return response()
                ->json(['message' => "Delete has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteTransaction(string $uid)
    {

        try {
            //delete
            AdvancesLedgerBody::where('uid', '=', $uid)
                ->delete();

            DB::commit();
            return response()
                ->json(['message' => "Delete has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getAdvancesDetails(object $data)
    {
        $data = AdvancesLedgerHead::select('tAdvLedgerHead.uid', DB::raw("CAST(tAdvLedgerHead.refdate as date) as refdate"), 'tAdvLedgerHead.refno', 'tAdvLedgerHead.particulars', 'tAdvLedgerHead.posted')
            ->where('tAdvLedgerHead.brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.empid', '=', $data->EmpID)
            ->whereDate('tAdvLedgerHead.refdate', '<=', $data->cutoff)
            ->where('tAdvLedgerHead.acctcode', '=', $data->acctcode)
            ->where('tAdvLedgerHead.tin', '=', $data->TIN)
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->distinct('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerHead.uid')
            ->get();

        return $data;
    }

    public function getEndingBalance(object $data)
    {
        $data = AdvancesLedgerBody::select('endbal')
            ->where('myuid', '=', $data->uid)
            ->whereDate('cutoffdate', '<=', $data->cutoff)
            ->orderBy('uid', 'desc')
            ->first();

        return $data;
    }

    public function displayAdvances(Request $request)
    {
        $date_helper = new DateHelperCtrl();

        $advances = array();

        $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);
        $TIN = $request->TIN;
        $PADDED_TIN = str_pad($TIN, 13, "0", STR_PAD_RIGHT);

        $data = (object) [
            'branch_code' => $request->BrCode,
            'acctcode' => $request->acctcode,
            'cutoff' => $date_periods->end_period,
            'TIN' => $PADDED_TIN,
            'EmpID' => $request->EmpID,
        ];

        $advances_details = $this->getAdvancesDetails($data);

        if (count($advances_details) > 0) {
            //
            foreach ($advances_details as $value) {

                $balance = $this->getEndingBalance((object) ['uid' => $value['uid'], 'cutoff' => $data->cutoff]);

                $adv_details = (array) [
                    'uid' => $value['uid'],
                    'branch_code' => $value['brcode'],
                    'reference_date' => date('Y-m-d', strtotime($value['refdate'])),
                    'reference_number' => $value['refno'],
                    'balance' => $balance?->endbal ? $balance->endbal : 0,
                    'particulars' => $value['particulars'],
                    'posted' => $value['posted'],
                ];

                //fill array
                array_push($advances, $adv_details);
            }
        }

        //return all data
        return $advances;
    }

    public function printDeletedAdvances(string $employee_id, string $tin_number, string $branch_code, string $cutoff_date)
    {
        $data = (array)
        [
            'employee_information' => '',
            'deleted_advances' => [],
        ];

        $deleted_advances = AdvancesLedgerNameList::select('tAdvLedgerHead.uid', 'disname', 'refdate', 'refno', 'particulars')
        ->leftJoin('tAdvLedgerHead', 'tAdvLedgerHead.empid', '=', 'tAdvLedgerNameList.empid')
        ->where('tAdvLedgerHead.BrCode', '=', $branch_code)
        ->where('tAdvLedgerHead.empid', '=', $employee_id)
        ->where('tAdvLedgerHead.tin', '=', $tin_number)
        ->whereDate('refdate', '<=', $cutoff_date)
        ->where('POSTED', '=', 2)
        ->distinct('tAdvLedgerHead.uid')
        ->orderBy('refno', 'desc')
        ->orderBy('refdate', 'desc')
        ->get();

        if(count($deleted_advances) > 0) {
            $data['employee_information']  = explode('[', trim($deleted_advances[0]['disname']))[0];
            $data['deleted_advances'] = $deleted_advances;

        }


        return response()->json($data);
    }

    public function draftPrint(Request $request)
    {
        $date_helper = new DateHelperCtrl();

        $advances = array();

        $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $head = (object) [
            'branch_location' => 'ETERNAL GARDENS - DAGUPAN',
            'branch_address' => 'A.B. FERNANDEZ AVE., WEST, DAGUPAN CITY',
            'account_name' => 'MARCELINO, KERBY LAMAYO',
            'acctcode' => '100 300',
            'acctname' => 'ADVANCES TO OFFICERS AND EMPLOYEES'
        ];
        $body = [];
        // HERE

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.forwarded-balance',
            ['header' => $head, 'body' => $body]
        )->setPaper('a4', 'portrait');
        return $pdf->stream('forwarded-balance_' . $date_periods->end_period . ".pdf");
    }
}
