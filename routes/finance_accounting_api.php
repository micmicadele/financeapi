<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\CRM\ContractReceivableMonitoringCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'accounts-receivable/advances-to-oe'],
    function () {
        Route::post('/working-paper', [WorkingPaperCtrl::class, 'print']);
    }
);

Route::group(
    ['prefix' => 'crm'],
    function () {
        Route::post('/expansion', [ContractReceivableMonitoringCtrl::class, 'expansionCRM']);
        Route::post('/recall', [ContractReceivableMonitoringCtrl::class, 'addContract']);
    }
);
