<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM\ContractReceivableMonitoringCtrl;
use Illuminate\Http\Request;

class PrintCtrl extends Controller
{
    public function print(Request $request)
    {
        set_time_limit(0);
        // Create variable for using other funtion
        $crm = new ContractReceivableMonitoringCtrl();
        $crj = new CashReceiptsJournalCtrl();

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

        // CASH RECEIPTS JOURNAL
        if ($request->type == "crj-print-1") return $crj->CRJPrinting1($request);
        if ($request->type == "crj-print-2") return $crj->CRJPrinting2($request);
        if ($request->type == "crj-print-11") return $crj->CRJPrinting11($request);
        if ($request->type == "crj-print-11-09182028") return $crj->CRJPrinting11_09182018($request);
        if ($request->type == "crj-expand") return $crj->CRJPrintingExpand($request);
    }
}
