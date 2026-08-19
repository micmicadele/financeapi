<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM\ContractReceivableMonitoringCtrl;
use Illuminate\Http\Request;

class PrintCtrl extends Controller
{
    public function print(Request $request)
    {
        set_time_limit(0);
        // Create variable for using other funtion

        if (isset($request->type) && str_contains(strtolower(trim($request->type)), "crm")) return app(ContractReceivableMonitoringCtrl::class)->printCRM($request);
    }
}
