<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkingPaperCtrl extends Controller
{
    public function printWorkingPaper(Request $request)
    {
        $libraries = new LibrariesCtrl();

        $validation = Validator::make(
            $request->all(),
            [
                'brcode' => 'required',
                'account' => 'required',
                'cutoff' => 'required',
            ],
            [
                'brcode.required' => 'Please indicate branch code!',
                'account.required' => 'Please indicate account!',
                'cutoff.required' => 'Please indicate cutoff date.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $branch_details = $libraries->getBranchDetails(trim($request->brcode));
        $account_details = $libraries->getAccountDetails(trim($request->account))->getData();

        $header = (object) [
            'branch_code' => trim($request->brcode),
            'branch_location' => trim($branch_details->BusName),
            'branch_address' => trim($branch_details->BrAddress),
            'acctcode' => trim($request->account),
            'account_name' => trim($account_details->acctname ? $account_details->acctname : ''),
            'cutoff' => $request->cutoff,
        ];

        $Employees = $this->getEmployeeData($header);

        if (count($Employees) == 0) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        //set variable that will hold all details
        $advances = array();

        //get advances of employees
        foreach ($Employees as $value) {

            if ($value['empid'] == '' || !isset($value['empid'])) {
                continue;
            }

            $advances_details = $this->getAdvancesDetails($header, $value['empid']);

            if (count($advances_details) == 0) {
                continue;
            }

            $ee_advances_details = array();

            $uid_placeholder = '';
            //get balances and other values
            foreach ($advances_details as $details) {

                $details['cutoff'] = $header->cutoff;

                $data = (array) [
                    'uid' => $details['uid'],
                    'refdates' => $details['refdate'],
                    'refno' => trim($details['refno']),
                    'particulars' => trim($details['particulars']),
                ];

                //if not already in array then push
                if ($uid_placeholder !==  $details['uid']) {
                    $additional_details = $this->getBalanceAndAmounts($details);
                    //merge and push
                    array_push($ee_advances_details, array_merge($data, $additional_details));
                }

                //to prevent duplicates
                $uid_placeholder = $details['uid'];
            }
            //return complete data
            array_push($advances, ['ee_details' => $value, 'merged_details' => $ee_advances_details]);
        }

        if (count($advances) == 0) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.workingpaper',
            ['header' => $header, 'body' => $advances]
        )->setPaper('legal', 'landscape');

        return $pdf->stream('workingpaper_' . $header->cutoff . '_' . $header->branch_code . '_' . $header->acctcode . ".pdf");
    }

    private function getEmployeeData(object $data)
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

    private function getAdvancesDetails(object $data, string $EmpID)
    {
        $data = AdvancesLedgerHead::select(
            'tAdvLedgerHead.uid',
            'tAdvLedgerHead.refdate',
            'tAdvLedgerHead.refno',
            'tAdvLedgerHead.particulars'
        )
            ->distinct()
            ->join('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
            ->where('tAdvLedgerHead.brcode', $data->branch_code)
            ->where('tAdvLedgerHead.empid', $EmpID)
            ->whereDate('tAdvLedgerHead.refdate', '<=', $data->cutoff)
            ->whereDate('tAdvLedgerBody.cutoffdate', '=', $data->cutoff)
            ->where('tAdvLedgerHead.acctcode', $data->acctcode)
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->orderBy('tAdvLedgerHead.refdate')
            ->get();

        return $data;
    }

    private function sumAdvances(object $data, string $type)
    {
        $sum_val =  AdvancesLedgerHead::select(
            DB::raw('SUM(tAdvLedgerBody.debit) as debit'),
            DB::raw('SUM(tAdvLedgerBody.credit) as credit'),
        )
            ->join('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
            ->where('tAdvLedgerBody.myuid', '=', $data->uid)
            ->where('tAdvLedgerBody.refnos', 'LIKE',  $type . "#%")
            ->whereDate('tAdvLedgerBody.cutoffdate', '=', date('Y-m-d', strtotime($data->cutoff)))
            ->where('tAdvLedgerHead.posted', '<', 2)
            ->first();

        return $sum_val;
    }

    private function getBalanceAndAmounts(object $data)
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

        $beginning_balance = AdvancesLedgerBody::select('begbal')
            ->where('myuid', '=', $data->uid)
            ->where('begbal', '!=', 0)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->orderBy('uid', 'asc')
            ->first();

        //set beg bal
        $values['beginning_balance'] = ($beginning_balance?->begbal) ? floatval($beginning_balance->begbal) : 0;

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
}
