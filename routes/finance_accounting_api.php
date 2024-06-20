<?php

use App\Http\Controllers\Finance\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrinting2Ctrl;

use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrintingChildCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrintingMotherCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\CRM\ContractReceivableMonitoringCtrl;
use App\Http\Controllers\Finance\CRM\Printing\CRMPrint3Ctrl;
use App\Http\Controllers\Finance\CRM\Printing\CRMSummaryPrintCtrl;
use App\Http\Controllers\Finance\FinanceStatement\GeneralLedgerTransaction;
use App\Http\Controllers\Finance\FinanceStatement\StatementOfIncome;
use App\Http\Controllers\Finance\FinanceStatement\UGPController;
use App\Http\Controllers\Finance\TrialBalance\TrialBalanceCtrl;
use Illuminate\Support\Facades\Route;

// Route::group(
//     ['prefix' => 'finance/user'],
//     function () {
//         Route::get('menu/{id}', [UsersController::class, 'getUserMenu']);
//         Route::get('/{id}', [UsersController::class, 'getUserInfo']);
//     }
// );

require __DIR__ . "/denmark_routes.php";

Route::group(
    ['prefix' => 'crm'],
    function () {


        // Branch Accountants
        Route::group(
            ['prefix' => 'branch'],
            function () {
            Route::get('/crm-expn/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMExpansion']);  //crmprintepi working with data
            Route::get('/crm-epi/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprintepi']); //crmEPI... wala pa nito.
            Route::get('/crm-print-1/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMLot']);  //crmprint1 working
            Route::get('/crm-print-2/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint2']);  //crmprint2 working
            Route::get('/crm-print-3/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'printCRMSummary']); //crmprint3
            Route::get('/crm-print-4/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmChecker']);  //crmprint4 working
        }
        );

        // Head Office Accountants
        Route::group(
            ['prefix' => 'head-office'],
            function () {
            Route::get('/crm-print-5/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint5']); //crmprint5
            Route::get('/crm-print-6/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint6']); //crmprint6
            Route::get('/crm-print-7/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprint7']); //crmprint7
            Route::get('/crm-print-8/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint8']); //crmprint4
        }
        );

        //Print Routes
        Route::get('/lot/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMLot']); //crmprint1 working
    
        Route::get('/crmprint2/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint2']); //crmprint2 working
    
        Route::get('/summary/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'printCRMSummary']); //crmprint3
    
        Route::get('/crmprint4/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmChecker']); //crmprint4 working
    
        Route::get('/crmprint5/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint5']); //crmprint5
    
        Route::get('/crmprint6/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint6']); //crmprint6
    
        Route::get('/checker/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprint7']); //crmprint7
    
        Route::get('/crmprint8/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint8']); //crmprint8
    
        Route::get('/exp/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMExpansion']); //crmprintexpn
    
        Route::get('/crmprintepi/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprintepi']); //crmprintepi working with data
    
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

Route::group(['prefix' => 'tb'], function () {
    Route::post('/post', [TrialBalanceCtrl::class, 'postTB']);
    Route::post('/egmpc/extract/1', [TrialBalanceCtrl::class, 'EgmpcTrialBalance']);
    Route::post('/egmpc/extract/2', [TrialBalanceCtrl::class, 'EgmpcTrialBalance2']);
    Route::post('/crem/extract', [TrialBalanceCtrl::class, 'CremTrialBalance']);
    Route::post('/mortuary/extract', [TrialBalanceCtrl::class, 'MortuaryTrialBalance']);
    Route::post('/unpost', [TrialBalanceCtrl::class, 'unpost']);
});

Route::group(['prefix' => 'fs'], function () {
    // statement of income
    Route::get('/income_statement/{brcode}/{cutoffdate}', [StatementOfIncome::class, 'getAllData']);
    Route::get('/income_statement/print/{brcode}/{acctcode}/{cutoffdate}', [StatementOfIncome::class, 'printData']);

    //UGP Analysis
    Route::get('extractugp/{brcode}/{month}/{year}', [UGPController::class, 'getUGP']);

    //GL
    Route::post('/getChart', [GeneralLedgerTransaction::class, 'getChart']);
    Route::post('/post', [GeneralLedgerTransaction::class, 'post']);
    Route::post('/update', [GeneralLedgerTransaction::class, 'update']);
    Route::post('/addEntry', [GeneralLedgerTransaction::class, 'addEntry']);
    Route::post('/load', [GeneralLedgerTransaction::class, 'load']);
    Route::get('/printGL/{BrCode}/{dateFrom}/{dateTo}', [GeneralLedgerTransaction::class, 'print']);

    //SJ
    Route::get('/first/{dateFrom}/{dateTo}/{branch_code}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'fetchTrivantageByType']);
    Route::get('/second/{dateFrom}/{dateTo}/{year}/{branch_code}/{sale_type}/{final_array}/{list}/{arr_jv}', [SJPrinting2Ctrl::class, 'fetchLotsByType']);
    Route::get('/sjEntry/{dateFrom}/{dateTo}/{branch_code}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'sjEntry']);
    Route::get('/jvEntry/{dateFrom}/{dateTo}/{branch_code}/{year}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'jvEntry']);
    Route::get('/lotList/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'LotList']);
    Route::get('/printSJMother/{dateFrom}/{dateTo}/{branch_code}', [SJPrintingMotherCtrl::class, 'print']);
    Route::get('/printSJChild/{dateFrom}/{dateTo}/{branch_code}', [SJPrintingChildCtrl::class, 'print']);
});
Route::group(
    ['prefix' => 'crj'],
    function () {
        Route::post('/extract', [CashReceiptsJournalCtrl::class, 'getAllData']);
        Route::post('/post', [CashReceiptsJournalCtrl::class, 'postCRJ']);
        Route::post('/posted', [CashReceiptsJournalCtrl::class, 'postedCRJ']);
        Route::post('/unpost', [CashReceiptsJournalCtrl::class, 'unpostCRJ']);
        Route::post('/crjprint', [CashReceiptsJournalCtrl::class, 'crjprint']);
    }
);
