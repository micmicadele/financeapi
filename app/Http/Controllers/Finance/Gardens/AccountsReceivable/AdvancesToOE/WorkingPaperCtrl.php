<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkingPaperCtrl extends Controller
{
    public function getEmployeeData(object $data)
    {
        $Ledger_data = AdvancesLedgerHead::select('tAdvLedgerHead.empid', 'tAdvLedgerHead.tin', 'tAdvLedgerNameList.disname')
            ->join('tAdvLedgerNameList', function ($join) {
                $join->on('tAdvLedgerHead.empid', '=', 'tAdvLedgerNameList.empid')
                    ->on('tAdvLedgerHead.tin', '=', 'tAdvLedgerNameList.tin');
            })
            ->where('tAdvLedgerHead.BrCode', '=', $data->branch_code)
            ->whereDate('tAdvLedgerHead.refdate', '<=', $data->cutoff)
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->orderBy('tAdvLedgerNameList.disname')
            ->distinct('tAdvLedgerHead.empid')
            ->get();

        return $Ledger_data;
    }

    public function getAdvancesDetails(object $data, string $EmpID)
    {
        $data = AdvancesLedgerHead::select('tAdvLedgerHead.uid', 'tAdvLedgerHead.refdate', DB::raw("CAST(tAdvLedgerBody.refdates as date) as refdates"), 'tAdvLedgerHead.refno', 'tAdvLedgerHead.particulars')
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
            ->where('tAdvLedgerHead.brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.empid', '=', $EmpID)
            ->whereDate('tAdvLedgerHead.refdate', '<=', $data->cutoff)
            ->whereDate('tAdvLedgerBody.cutoffdate', '=', $data->cutoff)
            ->where('tAdvLedgerHead.acctcode', '=', $data->acctcode)
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->distinct('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerHead.refdate')
            ->get();

        return $data;
    }

    public function sumAdvances(object $data, string $type)
    {
        $sum_val =  AdvancesLedgerHead::select(
            DB::raw('SUM(tAdvLedgerBody.debit) as debit'),
            DB::raw('SUM(tAdvLedgerBody.credit) as credit'),
        )
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
            ->where('tAdvLedgerBody.myuid', '=', $data->uid)
            ->where('tAdvLedgerBody.refnos', 'LIKE', $type . "#%")
            ->whereDate('tAdvLedgerBody.cutoffdate', '=', date('Y-m-d', strtotime($data->cutoff)))
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->first();

        return $sum_val;
    }

    public function getBalanceAndAmounts(object $data)
    {
        $values = (array) [
            'beginning_balance' => 0,
            'debit_dv' => 0,
            'credit_dv' => 0,
            'debit_crj' => 0,
            'credit_crj' => 0,
            'debit_jv' => 0,
            'credit_jv' => 0,
        ];

        $beggining_balance = AdvancesLedgerBody::select('begbal')
            ->where('myuid', '=', $data->uid)
            ->where('begbal', '!=', 0)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->orderBy('uid', 'asc')
            ->first();

        //set beg bal
        $values['beginning_balance'] = ($beggining_balance?->begbal) ? floatval($beggining_balance->begbal) : 0;

        //sum of advances
        $dv = $this->sumAdvances($data, 'DV');
        $values['debit_dv'] = $dv?->debit ? floatval($dv->debit) : 0;
        $values['credit_dv'] = $dv?->credit ? floatval($dv->credit) : 0;

        $crj = $this->sumAdvances($data, 'CRJ');
        $values['debit_crj'] = $crj?->debit ? floatval($crj->debit) : 0;
        $values['credit_crj'] = $crj?->credit ? floatval($crj->credit) : 0;

        $jv = $this->sumAdvances($data, 'JV');
        $values['debit_jv'] = $jv?->debit ? floatval($jv->debit) : 0;
        $values['credit_jv'] = $jv?->credit ? floatval($jv->debit) : 0;

        return $values;
    }


    public function printWorkingPaper(Request $request)
    {
        //validate form
        $validation = Validator::make(
            $request->all(),
            [
                'brcode' => 'required',
                'acctcode' => 'required',
                'cutoff' => 'required|date_format:Y-m-d',
            ],
            [
                'brcode.required' => 'Branch code is required.',
                'acctcode.required' => 'Account code is required.',
                'cutoff.required' => 'Cutoff date is required.',
                'cutoff.date_format' => 'Cutoff date must be in the format YYYY-MM-DD.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 400);
        }

        $libraries = new LibrariesCtrl();

        $branch_details = $libraries->getBranchDetails(trim($request->brcode));

        $account_details = CentralCOA::where('eg_group', $branch_details->Company == 'EGMPC' ? 'GARDENS' : $branch_details->Company)
            ->where('acctcode', trim($request->acctcode))
            ->first();

        $header = (object) [
            'branch_code' => trim($request->brcode),
            'branch_location' => trim($branch_details->BusName),
            'branch_address' => trim($branch_details->BrAddress),
            'acctcode' => trim($request->acctcode),
            'account_name' => trim($account_details?->acctname ? $account_details->acctname : ''),
            'cutoff' => $request->cutoff,
        ];

        $Employees = $this->getEmployeeData($header);

        if (count($Employees) == 0) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        $advances = array();

        //get advances of employees
        foreach ($Employees as $value) {
            if ($value['empid'] != '') {
                $ee_advances_details = array();

                $advances_details = $this->getAdvancesDetails($header, $value['empid']);

                if (count($advances_details) > 0) {

                    $uid_placeholder = '';
                    //get balances and other values
                    foreach ($advances_details as $value_2) {

                        $value_2['cutoff'] = $header->cutoff;

                        $data = (array) [
                            'uid' => $value_2['uid'],
                            'refdates' => $value_2['refdates'],
                            'refno' => trim($value_2['refno']),
                            'particulars' => trim($value_2['particulars']),
                        ];

                        //if not already in array then push
                        if ($uid_placeholder !==  $value_2['uid']) {
                            $additional_details = $this->getBalanceAndAmounts($value_2);
                            //merge and push
                            array_push($ee_advances_details, array_merge($data, $additional_details));
                        }

                        //to prevent duplicates
                        $uid_placeholder = $value_2['uid'];
                    }
                    //return complete data
                    array_push($advances, ['ee_details' => $value, 'merged_details' => $ee_advances_details]);
                }
            }
        }

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.working-paper.workingpaper',
            ['header' => $header, 'body' => $advances]
        )->setPaper('legal', 'landscape');

        return $pdf->stream('working_paper_' . $request->brcode . '_' . $request->acctcode . '_' . $request->cutoff . ".pdf");
    }
}
