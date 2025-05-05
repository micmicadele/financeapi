<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Libraries\Finance\AdvancesLedgerNameList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutstandingBalanceCtrl extends Controller
{
    //
    public function getOutstandingBalance(Request $request)
    {
        $date_helper = new DateHelperCtrl();

        $final_array = array();

        $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $request->date, 'yr' => $request->year]);

        $primary = (object) [
            'branch_code' => trim($request->brcode),
            'acctcode' => trim($request->acctcode),
            'cutoff' => $date_periods->end_period,
        ];

        $Employees = $this->getEmployeesData($primary);

        foreach ($Employees as $value) {

            $data = (object) [
                'empid' => $value['empid'],
                'tin' => trim($value['tin']),
                'disname' => trim($value['disname']),
                'branch_code' => trim($request->brcode),
                'acctcode' => trim($request->acctcode),
                'cutoff' => $primary->cutoff,
            ];

            $balance = $this->getAdvancesDetails($data);

            $data->balance = round($balance, 2);

            if ($balance != 0) {
                array_push($final_array, $data);
            }
        }

        return response()->json($final_array);
    }

    public function getAdvancesDetails(object $data)
    {
        $balance = 0;

        $details = AdvancesLedgerHead::select('myuid')
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', '=', 'tAdvLedgerHead.uid')
            ->where('tAdvLedgerHead.brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.empid', '=', $data->empid)
            ->where('tAdvLedgerHead.tin', '=', $data->tin)
            ->where('tAdvLedgerHead.acctcode', '=', $data->acctcode)
            ->whereDate('refdate', '<=', $data->cutoff)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->where('tAdvLedgerHead.posted', '<=', 1)
            ->distinct('tAdvLedgerHead.myuid')
            ->get();

        foreach ($details as $value) {
            $balance += $this->getEndBalance((object) ['myuid' => $value['myuid'], 'cutoff' => $data->cutoff]);
        }

        return (float) $balance;
    }

    public function getEndBalance(object $data)
    {
        $balance = AdvancesLedgerBody::select('endbal')
            ->where('myuid', '=', $data->myuid)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->orderBy('uid', 'desc')
            ->first();

        return (float) is_null($balance->endbal) ? 0 : $balance->endbal;
    }

    public function getEmployeesData(object $data)
    {
        $data = AdvancesLedgerHead::select('tAdvLedgerHead.empid', 'tAdvLedgerHead.tin', 'tAdvLedgerNameList.disname')
            ->leftJoin('tAdvLedgerNameList', 'tAdvLedgerNameList.empid', '=', 'tAdvLedgerHead.empid')
            ->where('tAdvLedgerHead.brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.acctcode', '=', $data->acctcode)
            ->where('tAdvLedgerHead.posted', '<=', 1)
            ->distinct('tAdvLedgerHead.empid')
            ->orderBy('tAdvLedgerNameList.disname')
            ->get();

        return $data;
    }

    public function printOutstandingBalance($brcode, $acctcode, $year, $month)
    {
        $date_helper = new DateHelperCtrl();
        $libraries = new LibrariesCtrl();

        $body = array();

        $branch_details = $libraries->getBranchDetails(trim($brcode));

        $account_details = $libraries->getAccountDetails(trim($acctcode))->getData();;

        $date_periods = $date_helper->dateRangeHandler((object) ['mnth' => $month, 'yr' => $year]);

        $header = (object) [
            'branch_code' => trim($brcode),
            'branch_location' => $branch_details->BusName,
            'branch_address' => $branch_details->BrAddress,
            'acctcode' => trim($acctcode),
            'account_name' => trim($account_details->acctname ? $account_details->acctname : ''),
            'cutoff' => $date_periods->end_period,
        ];

        $Employees = $this->getEmployeesData($header);

        //total
        $total_balance = 0;
        $row_number = 1;

        foreach ($Employees as $value) {

            $data = (array) [
                'no' => $row_number,
                'empid' => $value['empid'],
                'tin' => trim($value['tin']),
                'disname' => trim($value['disname']),
                'branch_code' => trim($brcode),
                'acctcode' => trim($acctcode),
                'cutoff' => $date_periods->end_period,
            ];

            $balance = $this->getAdvancesDetails((object) $data);

            $data['balance'] = round($balance, 2);

            if ($balance != 0) {
                $row_number += 1;

                $total_balance += $data['balance'];

                array_push($body, $data);
            }
        }

        $header->total_balance = $total_balance;

        // HERE
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.outstanding-balance.outstanding-balance',
            ['header' => $header, 'body' => $body]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('outstanding-balance_' . $brcode . '_' . $acctcode . '_' . $date_periods->end_period . ".pdf");
    }

    //for detailed
    public function getAdvancesDetailsForDetailed(object $data)
    {

        $details = AdvancesLedgerHead::select('myuid', 'acctname', 'refdate', 'refno', 'particulars')
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', '=', 'tAdvLedgerHead.uid')
            ->where('tAdvLedgerHead.brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.empid', '=', $data->empid)
            ->where('tAdvLedgerHead.tin', '=', $data->tin)
            ->where('tAdvLedgerHead.acctcode', '=', $data->acctcode)
            ->whereDate('refdate', '<=', $data->cutoff)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->where('tAdvLedgerHead.posted', '<=', 1)
            ->distinct('tAdvLedgerHead.myuid')
            ->orderBy('refdate', 'asc')
            ->get();

        foreach ($details as $value) {
            $value['balance'] = $this->getEndBalance((object) ['myuid' => $value['myuid'], 'cutoff' => $data->cutoff]);
        }

        return $details;
    }

    public function printOutstandingDetailed($empid, $tin, $brcode, $acctcode, $month)
    {
        $libraries = new LibrariesCtrl();

        $branch_details = $libraries->getBranchDetails(trim($brcode));

        $ledger_data = AdvancesLedgerNameList::select(DB::raw('RTRIM(disname) as disname'))
            ->where('empid', '=', trim($empid))
            ->where('tin', '=', trim($tin))
            ->first();

        $account_details = $libraries->getAccountDetails(trim($acctcode))->getData();;

        $header = (object) [
            'empid' => trim($empid),
            'tin' => trim($tin),
            'branch_code' => trim($brcode),
            'branch_location' => $branch_details->BusName,
            'branch_address' => $branch_details->BrAddress,
            'acctcode' => trim($acctcode),
            'account_name' => trim($account_details->acctname ? $account_details->acctname : ''),
            'name' => trim($ledger_data->disname),
            'cutoff' => $month,
        ];

        $body = $this->getAdvancesDetailsForDetailed($header);

        if (count($body) == 0) {
            return response()->json(['message' => 'No data to print...']);
        }

        // HERE
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.outstanding-balance.outstanding-balance-detailed',
            ['header' => $header, 'body' => $body]
        )->setPaper('letter', 'Landscape');

        return $pdf->stream('outstanding-balance_detailed_' . $header->empid . '_' . $header->cutoff . ".pdf");
    }
}
