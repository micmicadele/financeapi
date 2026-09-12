<?php

use App\Http\Controllers\Finance\Kia\FinanceStatement\GeneralLedgerCtrl as KiaGeneralLedger;
use App\Http\Controllers\Finance\Kia\FinanceStatement\BudgetCtrl as KiaBudget;
use Illuminate\Support\Facades\Route;

// KIA (Prime Legacy Motors) — General Ledger
// Mirrors the Gardens `fs/*` GL routes (finance_accounting_api.php) but reads
// through the KIA-specific controller, which filters branches by
// Company = 'KIA' instead of 'EGMPC'. Same shared GL data tables.
Route::group(['prefix' => 'fs/kia'], function () {
    Route::post('/getChart',                    [KiaGeneralLedger::class, 'getChart']);
    Route::post('/post',                        [KiaGeneralLedger::class, 'post']);
    Route::post('/update',                      [KiaGeneralLedger::class, 'update']);
    Route::post('/addEntry',                    [KiaGeneralLedger::class, 'addEntry']);
    Route::post('/load',                        [KiaGeneralLedger::class, 'load']);
    Route::get('/printGLTrans',                 [KiaGeneralLedger::class, 'printGLTrans']);
    Route::get('/printBal/{BrCode}/{fromDate}', [KiaGeneralLedger::class, 'printBal']);
    Route::get('/viewAnnual',                   [KiaGeneralLedger::class, 'viewAnnual']);
    Route::get('/openGLTransRef/{brcode}/{acctcode}/{refno}/{acctname}/{dateFrom}/{dateTo}', [KiaGeneralLedger::class, 'openGLTransRef']);
    Route::post('/openGLTransRef',              [KiaGeneralLedger::class, 'openGLTransRef']);
    Route::post('/openJvDvPrint',               [KiaGeneralLedger::class, 'jvDvPrint']);
    Route::post('/downloadGLTrans',             [KiaGeneralLedger::class, 'downloadGLTrans']);
    Route::post('/updateChart',                 [KiaGeneralLedger::class, 'updateChart']);
    Route::post('/addChart',                    [KiaGeneralLedger::class, 'addChart']);
    Route::get('/branch/{brcode}/{empid}',      [KiaGeneralLedger::class, 'getBranch']);
});

// KIA (Prime Legacy Motors) — Budget
// Mirrors the GL Balance entry flow above, but reads/writes tfin_budget (single
// `amount` column) instead of tfin_gl (debit/credit). Budget must be filled in
// before GeneralLedger::post() will allow a month to be posted.
Route::group(['prefix' => 'fs/kia/budget'], function () {
    Route::post('/getChart',                    [KiaBudget::class, 'getChart']);
    Route::post('/updateChart',                 [KiaBudget::class, 'updateChart']);
    Route::get('/print/{BrCode}/{fromDate}',    [KiaBudget::class, 'printBudget']);
});
