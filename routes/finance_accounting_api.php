<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\CRM\ContractReceivableMonitoringCtrl;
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
        Route::get('/lot/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMLot']); //crmprint1
        Route::get('/exp/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMExpansion']); //crmprintexpn

        Route::get('/branch/{brcode}/{empid}', [ContractReceivableMonitoringCtrl::class, 'getBrach']);
        Route::post('/expansion', [ContractReceivableMonitoringCtrl::class, 'expansionCRM']);
        Route::post('/add', [ContractReceivableMonitoringCtrl::class, 'addContract']);
        Route::post('/cancel', [ContractReceivableMonitoringCtrl::class, 'cancelContract']);
        Route::post('/unpost', [ContractReceivableMonitoringCtrl::class, 'unpostCotract']);
        Route::post('/post', [ContractReceivableMonitoringCtrl::class, 'postContract']);
        Route::post('/recall', [ContractReceivableMonitoringCtrl::class, 'recallContract']);
        Route::post('/extract', [ContractReceivableMonitoringCtrl::class, 'extractContract']);

        Route::post('/checker', [ContractReceivableMonitoringCtrl::class, 'crmChecker']); //ongoing pa sa api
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
