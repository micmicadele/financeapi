<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM\ContractReceivableMonitoringCtrl;
use Illuminate\Http\Request;

class PrintCtrl extends Controller
{
    public function print(Request $request)
    {
        set_time_limit(0);
        // Create variable for using other funtion
        $crm = new ContractReceivableMonitoringCtrl();

        if ($request->type == "crm-expn") return $crm->printCRMExpansion($request);
        if ($request->type == "crm-epi") return $crm->crmprintepi($request);
        if ($request->type == "crm-print-1") return $crm->printCRMLot($request);
        if ($request->type == "crm-print-2") return $crm->crmprint2($request);
        if ($request->type == "crm-print-3") return $crm->printCRMSummary($request);
        if ($request->type == "crm-print-4") return $crm->printCRMChecker($request);
        if ($request->type == "crm-print-5") return $crm->crmprint5($request);
        if ($request->type == "crm-print-6") return $crm->crmprint6($request);
        if ($request->type == "crm-print-7") return $crm->crmprint7($request);
        if ($request->type == "crm-print-8") return $crm->crmprint8($request);
    }
}
