<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Requests\Finance\CRM\AddContractRequest;
use App\Http\Requests\Finance\CRM\CancelContractRequest;
use App\Http\Requests\Finance\CRM\ExpansionCRMRequest;
use App\Http\Requests\Finance\CRM\ExtractContractRequest;
use App\Http\Requests\Finance\CRM\PostContractRequest;
use App\Http\Requests\Finance\CRM\RecallContractRequest;
use App\Http\Requests\Finance\CRM\UnpostContractRequest;
use App\Models\Finance\CRM;
use App\Models\Libraries\PIS\LBBranch;
use App\Services\Finance\AccountsReceivable\CRM\CRMExtractionService;
use App\Services\Finance\AccountsReceivable\CRM\CRMPostingService;
use App\Services\Finance\AccountsReceivable\CRM\CRMPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ContractReceivableMonitoringCtrl extends Controller
{
    public function extractContract(ExtractContractRequest $request)
    {
        try {
            $service  = new CRMExtractionService();
            $data     = $service->extractContract($request->validated());
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function postContract(PostContractRequest $request)
    {
        $v      = $request->validated();
        $result = (new CRMPostingService())->postContract($v['branch_code'], $v['date_from'], $v['date_to']);
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function unpostContract(UnpostContractRequest $request)
    {
        $v      = $request->validated();
        $result = (new CRMPostingService())->unpostContract($v['branch_code'], $v['date_from'], $v['date_to']);
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function cancelContract(CancelContractRequest $request)
    {
        $v      = $request->validated();
        $result = (new CRMPostingService())->cancelContract($v['branch_code'], $v['contract_no'], $v['date_from'], $v['date_to']);
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function recallContract(RecallContractRequest $request)
    {
        $v      = $request->validated();
        $result = (new CRMPostingService())->recallContract($v['branch_code'], $v['contract_no'], $v['date_from'], $v['date_to']);
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function addContract(AddContractRequest $request)
    {
        $v      = $request->validated();
        $result = (new CRMPostingService())->addContract($v['branch_code'], $v['contract_no'], $v['date_from'], $v['date_to'], $v['action']);
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function expansionCRM(ExpansionCRMRequest $request)
    {
        $v = $request->validated();

        $areaname = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('brcode', $v['branch_code'])
            ->where('BookCode', '!=', $v['branch_code'])
            ->whereDate('DateFrom', '>=', $v['date_from'])
            ->whereDate('DateTo', '<=', $v['date_to'])
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();

        return response()->json($areaname);
    }

    public function generalFunction(Request $request)
    {
        $result = (new CRMPostingService())->generalFunction(
            $request->branch_code,
            $request->date_from,
            $request->date_to
        );
        return response()->json(['message' => $result['message']], $result['success'] ? 200 : 400);
    }

    public function getCRMChecker(Request $request)
    {
        $result = (new CRMPrintService())->getCRMChecker([
            'brcode'    => $request->brcode,
            'date_from' => $request->date_from,
            'date_to'   => $request->date_to,
        ]);
        return response()->json($result);
    }

    public function compareCrmCrj($brcode, $dates)
    {
        return (new CRMExtractionService())->compareCrmCrj($brcode, $dates);
    }

    public function printCRM(Request $request)
    {
        return (new CRMPrintService())->printCRM([
            'brcode'    => $request->brcode,
            'date_from' => $request->date_from,
            'date_to'   => $request->date_to,
            'type'      => $request->type,
            'empid'     => $request->empid,
        ]);
    }

    public function otherContract($brcode, $date_from, $date_to)
    {
        $libraries = new LibrariesCtrl();
        $from      = str_replace('-', '/', $date_from);
        $pdfile    = "CRM_OTHER_CONTRACT_" . date("MY", strtotime($from)) . ".pdf";

        $header = [
            'branch_details'  => $libraries->getBranchDetails($brcode),
            'pdf_name'        => 'CRM_BALANCE_CHECKER_' . date("MY", strtotime($from)),
            'period_covered'  => 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to)),
        ];

        return Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMOtherContract.crm-other-contract',
            ['header' => $header, 'myarray' => []]
        )->setPaper('a4', 'portrait')->stream($pdfile);
    }

    public function getBranch($brcode, $empid)
    {
        $branch = LBBranch::select('brcode', 'brloc')
            ->whereIn('company', ['EGMPC'])
            ->get();

        return count($branch) > 0
            ? response()->json($branch)
            : response()->json(['message' => 'No Record Found!'], 400);
    }

    /**
     * @deprecated Dead code — early return on line 1 makes all other logic unreachable.
     * Kept as reference only. Do not call.
     */
    public function extractCRM(Request $request)
    {
        return response()->json(['message' => 'This method is deprecated.'], 410);
    }
}
