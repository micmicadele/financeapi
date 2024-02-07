<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'accounts-receivable/advances-to-oe'],
    function () {
        Route::post('/working-paper', [WorkingPaperCtrl::class, 'print']);
    }
);

Route::group(
    ['prefix' => 'sales-journal'],
    function () {
        // Route::post('/salesjournal', [WorkingPaperCtrl::class, 'print']);
    }
);