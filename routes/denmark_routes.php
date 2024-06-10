<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrinting1Ctrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrinting2Ctrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrinting3Ctrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing\SJPrintingCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\SalesJournalCtrl;

use Illuminate\Support\Facades\Route;


Route::group(
    ['prefix' => '/accounts-receivable'],
    function () {

        //aoe
        Route::group(
            ['prefix' => '/advances-to-oe'],
            function () {
            Route::get('/advances-ledger-names', [ForwardedBalanceCtrl::class, 'getAdvancesLedgerNameList']);
            Route::post('/add-transactions', [ForwardedBalanceCtrl::class, 'addAdvances']);
            Route::post('/add-ledger-names', [ForwardedBalanceCtrl::class, 'addNameToList']);
            Route::post('/outstanding-advances', [OutstandingBalanceCtrl::class, 'getOutstandingBalance']);
            Route::patch('/post-balance/{uid}', [ForwardedBalanceCtrl::class, 'postBalance']);
            Route::patch('/delete-balance/{uid}', [ForwardedBalanceCtrl::class, 'deleteBalance']);
            Route::patch('/update-advances-details/{uid}', [ForwardedBalanceCtrl::class, 'updateAdvances']);
            Route::delete('/delete-transaction/{uid}', [ForwardedBalanceCtrl::class, 'deleteTransaction']);

            //printing for AOE
            Route::group(
                ['prefix' => 'printing-forms'],
                function () {
                Route::get('/working-paper/{brcode}/{acctcode}/{year}/{month}', [WorkingPaperCtrl::class, 'printWorkingPaper']);
                Route::get('/outstanding-balance/{brcode}/{acctcode}/{year}/{month}', [OutstandingBalanceCtrl::class, 'printOutstandingBalance']);
                Route::get('/outstanding-balance-detailed/{empid}/{tin}/{brcode}/{acctcode}/{month}', [OutstandingBalanceCtrl::class, 'printOutstandingDetailed']);
                Route::get('/forwarded-balance-per-employee/{combined}/{brcode}/{acctcode}/{cutoff}', [ForwardedBalanceCtrl::class, 'printPerEmployeeForwarded']);
            }
            );
        }
        );

        //sales journal
        Route::group(
            ['prefix' => '/sales-journal'],
            function () {

            //printing
            Route::group(
                ['prefix' => '/print'],
                function () {
                Route::get('/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrintingCtrl::class, 'SJPrint']);
                Route::get('/first/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting1Ctrl::class, 'SJPrint']);
                Route::get('/triv/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'Trivantage']);
                Route::get('/lotList/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'LotList']);
                Route::get('/second/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'SJPrint']);
                Route::get('/third/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting3Ctrl::class, 'SJPrint']);
            }
            );

            //extraction and posting
            Route::post('/extract', [SalesJournalCtrl::class, 'getAllData']);
            Route::post('/post', [SalesJournalCtrl::class, 'postSJ']);
            Route::post('/unpost', [SalesJournalCtrl::class, 'unpostSj']);
        }
        );
    }
);
