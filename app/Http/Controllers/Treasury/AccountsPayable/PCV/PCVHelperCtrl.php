<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\PCVHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVHelperCtrl extends Controller
{
    //

    public function getSignatories($BrCode, $pcvNumber = null)
    {
        $signatories = [
            'preparedBy' => ['name' => '', 'position' => ''],
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $query = PCVHead::select('checkedby', 'auditedby', 'approvedby')
            ->where('brcode', $BrCode);

        if ($pcvNumber) {
            $query->where('pcvnum', $pcvNumber);
        }

        $data = $query->orderBy('pcvdate', 'desc')
            ->first();

        if (!empty($data)) {
            $prepared = explode('|', $data->preparedby);
            $checked = explode('|', $data->checkedby);
            $audited = explode('|', $data->auditedby);
            $approved = explode('|', $data->approvedby);

            $signatories['preparedBy']['name'] = $prepared[0];
            $signatories['preparedBy']['position'] = isset($prepared[1]) ? $prepared[1] : '';

            $signatories['checkedBy']['name'] = $checked[0];
            $signatories['checkedBy']['position'] = isset($checked[1]) ? $checked[1] : '';

            $signatories['auditedBy']['name'] = $audited[0];
            $signatories['auditedBy']['position'] = isset($audited[1]) ? $audited[1] : '';

            $signatories['approvedBy']['name'] = $approved[0];
            $signatories['approvedBy']['position'] = isset($approved[1]) ? $approved[1] : '';
        }

        return response()->json($signatories);
    }

    public function getPCVNumber($BrCode)
    {
        $pcvHead = PCVHead::where('brcode', $BrCode)
            ->max('pcvnumber');

        $pcvNumber = $pcvHead ? ($pcvHead + 1) : 1;

        return response()->json(['pcvnumber' => $pcvNumber]);
    }

    public function getCashAccounts()
    {
        $cashAccounts = DB::connection('tfinance')
            ->table('lbCashAccts')
            ->select('acctcode')
            ->get();

        return response()->json($cashAccounts);
    }

    public function getCOAList($BrCode)
    {
        $branchDetails = LBBranch::select('Company')
            ->where('BrCode', trim($BrCode))
            ->first();

        if (empty($branchDetails)) {
            return response()->json([]);
        }

        $data = CentralCOA::selectRaw("RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname")
            ->where('eg_group', '=', trim($branchDetails->Company) == 'EGMPC' ? 'GARDENS' : trim($branchDetails->Company))
            ->orderBy('acctcode', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getTaxPayers()
    {
        $taxPayers = TaxPayers::select("RegName", "TIN", "vat")
            ->where('status', '=', 0)
            ->where('Individual', '<=', 1)
            ->get();

        return response()->json($taxPayers);
    }
}
