<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Libraries\Finance\AdvancesLedgerNameList;
use App\Models\Libraries\Finance\TaxPayers;
use App\Services\Finance\AccountsReceivable\AdvancesToOE\ForwardedBalanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ForwardedBalanceCtrl extends Controller
{
    public function __construct(
        private readonly ForwardedBalanceService $forwardedBalanceUtil,
        private readonly LibrariesCtrl $librariesUtil,
    ) {}

    public function getAdvancesLedgerNameList()
    {
        $data = AdvancesLedgerNameList::select('disname', DB::raw("CONCAT(empid, '|', tin) as id"))
            ->orderBy('disname')
            ->get();

        return response()->json($data);
    }

    public function addNameToList(Request $request)
    {
        $branch_details = $this->librariesUtil->getBranchDetails($request->BrCode);

        $TIN = $request->TIN;
        $PADDED_TIN = str_pad($TIN, 13, "0", STR_PAD_RIGHT);

        $is_existing = $this->forwardedBalanceUtil->checkIfTINexists($PADDED_TIN);

        if ($is_existing == true) {
            return response()
                ->json(['message' => "TIN number already exists!"], 400);
        }

        $formatted_name = array_filter([$request?->fname, $request?->mname, $request?->suffix]);
        $formatted_name_with_tin = array_filter([$request?->fname, $request?->mname, $request?->lname, $request?->suffix]);

        $name = (object) [
            'first' => $request->fname ?? '',
            'middle' => $request->mname ?? '',
            'last' => $request->lname ?? '',
            'suffix' => $request->suffix ?? '',
            'full' => $request?->lname . ", " . implode(' ', $formatted_name),
            'full_tin' => implode(' ', $formatted_name_with_tin) . " [" . $PADDED_TIN . "]",
        ];

        DB::connection('tfinance')->beginTransaction();
        try {
            TaxPayers::create((array) [
                "TIN" => $PADDED_TIN,
                "TIN1" => $TIN,
                "TIN2" => '0000',
                "LastName" => $name->last,
                "FirstName" => $name->first,
                "MiddleName" => $name->middle,
                "Suffix" => $name->suffix,
                "RegName" => $name->full_tin,
                "Address1" => $request->address,
                "Individual" => 1,
            ]);

            AdvancesLedgerNameList::create((array) [
                'empid' => $request->EmpID,
                'tin' => $PADDED_TIN,
                'disname',
                $name->full,
                'division' => trim($branch_details->BrLoc),
            ]);

            DB::connection('tfinance')->commit();
            return response()
                ->json(['message' => "You have successfully added new details!"]);
        } catch (QueryException $e) {
            DB::connection('tfinance')->rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function addAdvances(Request $request)
    {
        $libraries = new LibrariesCtrl();

        $account_details = $libraries->getAccountDetails($request->acctcode)->getData();

        $TIN = $request->TIN;
        $PADDED_TIN = str_pad($TIN, 13, "0", STR_PAD_RIGHT);

        $ledger_head = (array) [
            'brcode',
            'empid',
            'tin' => $PADDED_TIN,
            'acctcode' => $request->acctcode,
            'acctname' => $account_details?->acctname,
            'refdate',
            'refno',
            'particulars',
            'remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
            'posted' => 0,
        ];

        $ledger_body = (array) [
            'refdates' => '',
            'refnos' => '',
            'refdoc' => '',
            'remarks' => 'BEGINNING BALANCE',
            'begbal' => 0,
            'debit' => 0,
            'credit' => 0,
            'endbal' => 0,
            'cutoffdate' => 0,
        ];

        DB::connection('tfinance')->beginTransaction();
        try {
            $advances_ledger_head = AdvancesLedgerHead::create($ledger_head);

            if ($advances_ledger_head) {
                $ledger_body['myuid'] = $advances_ledger_head->uid;

                AdvancesLedgerBody::create($ledger_body);
            }

            DB::connection('tfinance')->commit();
            return response()
                ->json(['message' => "Saving of Advances has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('tfinance')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function postBalance(Request $request, string $uid)
    {
        $data = (array) [
            'posted' => 1,
            'posted_remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
        ];

        DB::connection('tfinance')->beginTransaction();
        try {

            AdvancesLedgerHead::where('uid', '=', $uid)
                ->update($data);

            DB::connection('tfinance')->commit();
            return response()
                ->json(['message' => "Posting has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('tfinance')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteBalance(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'uid' => 'required',
                'cutoff' => 'required',
            ],
            [
                'uid.required' => 'Invalid reference id passed, unable to proceed.',
                'cutoff.required' => 'Cutoff date must be defined, unable to proceed.'
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $head = AdvancesLedgerBody::find($request->uid);

        if (empty($head)) {
            return response()->json(['message' => 'No data found from this reference number, please try again. '], 422);
        }

        $cutoff_date = date('Y-m-d', strtotime($request->cutoff));

        $data = (array) [
            'posted' => 2,
            'posted_remarks' => $request->EmpID . ' | ' . date('Y-m-d h:i:s'),
        ];

        DB::connection('tfinance')->beginTransaction();
        try {
            //update head
            $head->update([$data]);

            //delete body
            AdvancesLedgerBody::where('uid', '=', $request->uid)
                ->whereDate('cutoffdate', '=', $cutoff_date)
                ->delete();

            DB::connection('tfinance')->commit();

            return response()
                ->json(['message' => "Removal of balance has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('tfinance')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function updateAdvances(Request $request, $uid)
    {
        DB::connection('tfinance')->beginTransaction();
        try {
            AdvancesLedgerHead::where('uid', '=', $uid)
                ->update([$request->all()]);

            DB::connection('tfinance')->commit();
            return response()
                ->json(['message' => "Advances has been successfully updated!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('tfinance')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteTransaction(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'uid' => 'required'
            ],
            [
                'uid.required' => 'Invalid reference id passed, unable to proceed.'
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $data = AdvancesLedgerBody::find($request->uid);

        if (empty($data)) {
            return response()->json(['message' => 'No data found from this reference number, please try again. '], 422);
        }

        DB::connection('tfinance')->beginTransaction();
        try {
            //delete
            $data->delete();

            DB::connection('tfinance')->commit();
            return response()
                ->json(['message' => "Delete has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('tfinance')->rollback();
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

        return $advances;
    }


    private function getEmployeeBalance(object $data)
    {
        $final_array = array();

        $details = AdvancesLedgerHead::select('tAdvLedgerHead.uid')
            ->leftJoin('tAdvLedgerNameList', function ($join) {
                $join->on('tAdvLedgerNameList.empid', '=', 'tAdvLedgerHead.empid');
                $join->on('tAdvLedgerNameList.tin', '=', 'tAdvLedgerHead.tin');
            })
            ->where('tAdvLedgerHead.empid', '=', $data->employee_id)
            ->where('tAdvLedgerHead.tin', '=', $data->tin_number)
            ->where('acctcode', '=', $data->acctcode)
            ->where('posted', '=', 0)
            ->orderBy('disname')
            ->get();

        foreach ($details as $value) {
            $params = (object) [
                'tin_number' => $data->tin_number,
                'employee_id' => $data->employee_id,
                'acctcode' => $data->acctcode,
                'cutoff' => $data->cutoff,
                'uid' => $value['uid'],
                'branch_code' => $data->branch_code,
            ];

            $advances_balance = $this->forwardedBalanceUtil->getAdvancesBalance($params);

            //assign data
            if (!empty($advances_balance)) {
                $value['refdate'] = $advances_balance->refdate;
                $value['refno'] = $advances_balance->refno;
                $value['particulars'] = $advances_balance->particulars;
                $value['debit'] = $advances_balance->debit;
                $value['credit'] = $advances_balance->credit;
                $value['endbal'] = $advances_balance->endbal;

                array_push($final_array, $value);
            }
        }

        return $final_array;
    }

    public function printForwardedBalance(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'UserID' => 'required',
            ],
            [
                'UserID.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $branch_details = $this->librariesUtil->getBranchDetails(trim($request->brcode));
        $account_details = $this->librariesUtil->getAccountDetails(trim($request->acctcode))->getData();

        $combined_emp_tin = explode('|', $request?->combined);
        $employee_id = $combined_emp_tin[0];
        $tin_number = isset($combined_emp_tin[1]) ? $combined_emp_tin[1] : '';

        $employee_details = $this->forwardedBalanceUtil->getLedgerName($tin_number, $employee_id);

        $period = date('Y-m-d', strtotime($request->cutoff));

        $head = (object) [
            'branch_code' => trim($branch_details->BrCode),
            'branch_location' => $branch_details->BusName,
            'branch_address' => $branch_details->BrAddress,
            'employee_name' => $employee_details->disname,
            'acctcode' => trim($account_details?->acctcode),
            'account_name' => trim($account_details?->acctname),
            'tin_number' => $tin_number,
            'employee_id' => $employee_id,
            'cutoff' => $period,
        ];

        $body = $this->getEmployeeBalance($head);

        if (count($body) == 0) {
            return response()->json(['message' => 'No data found...']);
        }

        $ref = array_column($body, 'refdate');

        array_multisort($ref, SORT_ASC, $body);

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.forwarded-balance.per-emp-forwarded-report',
            ['header' => $head, 'body' => $body]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('forwarded-balance_' . $period . ".pdf");
    }
}
