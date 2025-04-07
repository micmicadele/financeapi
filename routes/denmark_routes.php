<?php

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting3Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingExpsnCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJUnpostCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\SalesJournalCtrl;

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
                        // Route::get('/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrintingCtrl::class, 'SJPrint']);
                        //
                        Route::get('/first/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting1Ctrl::class, 'SJPrint']);
                        Route::get('/triv/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'Trivantage']);
                        Route::get('/lotList/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'LotList']);
                        Route::get('/second/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'SJPrint']);
                        Route::get('/third/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting3Ctrl::class, 'SJPrint']);

                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/fourthM/2023-01-01/2023-12-31/009/1428
                        Route::get('/fourthM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingMotherCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/fourthC/2023-01-01/2023-12-31/009/1428
                        Route::get('/fourthC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingChildCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiM/2023-01-01/2023-12-31/009/1428
                        Route::get('/epiM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiMotherCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiC/2023-01-01/2023-12-31/009/1428
                        Route::get('/epiC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiChildCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/expansion/2023-01-01/2023-12-31/009/1428
                        Route::get('/expansion/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingExpsnCtrl::class, 'SJPrint']);

                        //Unpost
                        Route::get('/unpost/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJUnpostCtrl::class, 'Unpost']);

                        Route::get('/first/{dateFrom}/{dateTo}/{branch_code}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'fetchTrivantageByType']);
                        Route::get('/second/{dateFrom}/{dateTo}/{year}/{branch_code}/{sale_type}/{final_array}/{list}/{arr_jv}', [SJPrinting2Ctrl::class, 'fetchLotsByType']);
                        Route::get('/sjEntry/{dateFrom}/{dateTo}/{branch_code}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'sjEntry']);
                        Route::get('/jvEntry/{dateFrom}/{dateTo}/{branch_code}/{year}/{sale_type}/{final_array}/{list}', [SJPrinting2Ctrl::class, 'jvEntry']);
                        Route::get('/lotList/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'LotList']);
                        Route::get('/printSJMother/{dateFrom}/{dateTo}/{branch_code}', [SJPrintingMotherCtrl::class, 'print']);
                        Route::get('/printSJChild/{dateFrom}/{dateTo}/{branch_code}', [SJPrintingChildCtrl::class, 'print']);
                        Route::get('/2/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting3Ctrl::class, 'SJPrintings']);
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
