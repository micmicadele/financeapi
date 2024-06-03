<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\CRM\ContractReceivableMonitoringCtrl;
use App\Http\Controllers\Finance\TrialBalance\TrialBalanceCtrl;
use Illuminate\Support\Facades\Route;

// Route::group(
//     ['prefix' => 'finance/user'],
//     function () {
//         Route::get('menu/{id}', [UsersController::class, 'getUserMenu']);
//         Route::get('/{id}', [UsersController::class, 'getUserInfo']);
//     }
// );

Route::group(
    ['prefix' => 'accounts-receivable/advances-to-oe'],
    function () {
        Route::get('/advances-ledger-names', [OutstandingBalanceCtrl::class, 'getAdvancesLedgerNameList']);
        Route::post('/outstanding-advances', [OutstandingBalanceCtrl::class, 'getOutstandingBalance']);
    }
);

Route::group(
    ['prefix' => 'crm'],
    function () {
        //Print Routes
        Route::get('/summary/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'printCRMSummary']); //crmprint3
        Route::get('/checker/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprint7']); //crmprint7
        Route::get('/lot/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMLot']); //crmprint1
        Route::get('/exp/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMExpansion']); //crmprintexpn
        Route::get('/checker/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmChecker']); //crmprint4
        Route::get('/checker/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint2']); //crmprint2
        Route::get('/checker/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint5']); //crmprint5
        Route::get('/checker/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint6']); //crmprint6

        Route::get('/branch/{brcode}/{empid}', [ContractReceivableMonitoringCtrl::class, 'getBrach']);
        Route::post('/expansion', [ContractReceivableMonitoringCtrl::class, 'expansionCRM']);
        Route::post('/add', [ContractReceivableMonitoringCtrl::class, 'addContract']);
        Route::post('/cancel', [ContractReceivableMonitoringCtrl::class, 'cancelContract']);
        Route::post('/unpost', [ContractReceivableMonitoringCtrl::class, 'unpostCotract']);
        Route::post('/post', [ContractReceivableMonitoringCtrl::class, 'postContract']);
        Route::post('/recall', [ContractReceivableMonitoringCtrl::class, 'recallContract']);
        Route::post('/extract', [ContractReceivableMonitoringCtrl::class, 'extractContract']);
    }
);

Route::group(
    ['prefix' => 'sj'],
    function () {
        Route::post('/extract', [SalesJournalCtrl::class, 'getAllData']);
        Route::post('/post', [SalesJournalCtrl::class, 'postSJ']);
        Route::post('/unpost', [SalesJournalCtrl::class, 'unpostSj']);

        Route::post('/sjprint3', [SalesJournalCtrl::class, 'sjprint3']);
    }
);

Route::group(['prefix' => 'tb'], function () {
    Route::post('/post', [TrialBalanceCtrl::class, 'postTB']);
    Route::post('/egmpc/extract/1', [TrialBalanceCtrl::class, 'EgmpcTrialBalance']);
    Route::post('/egmpc/extract/2', [TrialBalanceCtrl::class, 'EgmpcTrialBalance2']);
    Route::post('/crem/extract', [TrialBalanceCtrl::class, 'CremTrialBalance']);
    Route::post('/mortuary/extract', [TrialBalanceCtrl::class, 'MortuaryTrialBalance']);
    Route::post('/unpost', [TrialBalanceCtrl::class, 'unpost']);

});
