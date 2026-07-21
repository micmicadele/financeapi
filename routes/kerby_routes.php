<?php

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CRJCachingCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CRJExcelCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\ORReposting;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11_09182018;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrintingExpandCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetLiabilitiesCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl1;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl2;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'accounts-receivable'],
    function () {

        Route::group(
            ['prefix' => 'crj'],
            function () {
                // CRJ Cache management (warm at 07:00, 12-hour cooldown)
                Route::prefix('cache')->group(function () {
                    Route::get('status',   [CRJCachingCtrl::class, 'status']);
                    Route::post('warm',    [CRJCachingCtrl::class, 'warmCache']);
                    Route::delete('clear', [CRJCachingCtrl::class, 'clearCache']);
                });

                Route::post('/extract',     [CashReceiptsJournalCtrl::class, 'getAllData']);
                Route::post('/recalculate', [CashReceiptsJournalCtrl::class, 'recalculate']);
                Route::post('/post',        [CashReceiptsJournalCtrl::class, 'postCRJ']);
                Route::post('/posted',      [CashReceiptsJournalCtrl::class, 'postedCRJ']);
                Route::post('/unpost',      [CashReceiptsJournalCtrl::class, 'unpostCRJ']);
                Route::post('/or-detail',   [CashReceiptsJournalCtrl::class, 'getOrDetail']);
                Route::post('/recalibrate', [ORReposting::class, 'recalibrate']);
                Route::post('/excel',       [CRJExcelCtrl::class, 'download']);

                Route::group(
                    ['prefix' => 'print'],
                    function () {
                        // IF BRANCH ARE (002) BINAN, (004) BATANGAS, (011) BAESA
                        // Route::get('crjprint11/{company_code}/{brcode}/{start_period}/{end_period}/{user_id}', [CRJPrinting11Ctrl::class, 'CRJPrinting11']);
                        // Route::get('crjprint1_expand/{company_code}/{brcode}/{start_period}/{end_period}/{user_id}', [CRJPrintingExpandCtrl::class, 'CRJPrintingExpand']);
                        // ELSE
                        // Route::get('/crjprint1/{company_code}/{brcode}/{start_period}/{end_period}', [CRJprinting1Ctrl::class, 'CRJPrinting1']); //crjprint1
                        // Route::get('/crjprint2/{company_code}/{brcode}/{start_period}/{end_period}', [CRJPrinting2Ctrl::class, 'CRJPrinting2']); //crjprint
                        // Route::get('crjprint11_09182018/{company_code}/{brcode}/{start_period}/{end_period}/{user_id}', [CRJPrinting11_09182018::class, 'CRJPrinting11_09182018']);

                        // IF BRANCH ARE (002) BINAN, (004) BATANGAS, (011) BAESA
                        Route::post('/crjprint11',          [CRJPrinting11Ctrl::class, 'CRJPrinting11']);
                        Route::post('/crjprint1_expand',    [CRJPrintingExpandCtrl::class, 'CRJPrintingExpand']);
                        // ELSE
                        Route::post('/crjprint1',           [CRJPrinting1Ctrl::class, 'CRJPrinting1']); //crjprint1
                        Route::post('/crjprint2',           [CRJPrinting2Ctrl::class, 'CRJPrinting2']); //crjprint
                        Route::post('/crjprint11_09182018',  [CRJPrinting11_09182018::class, 'CRJPrinting11_09182018']);
                    }
                );
            }
        );
    }
);

Route::group(
    ['prefix' => 'financial-position'],
    function () {

        Route::group(
            ['prefix' => 'liabilities'],
            function () {
                // IF CHOICE IS 'YES'
                // BEFORE CLOSING
                Route::get('balsheet_liabities_print1/{brcode}/{cutoff}', [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitesBeforeClosing']);
                // AFTER CLOSING
                Route::get('balsheet_liabities_print2/{brcode}/{cutoff}', [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitiesAfterClosing']);
                // CONSOLIDATED
                Route::get('balsheet_liabities_print3/{brcode}/{cutoff}', [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitiesConsolidated']);
                // ESLE
                Route::get('balsheet_liabities_print/{brcode}/{cutoff}', [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilites']);
            }
        );

        Route::group(
            ['prefix' => 'scheduled'],
            function () {
                // IF CHOSEN 1
                Route::get('balsheet_scheduled1/{brcode}/{cutoff}/{disacctcode}', [BalanceSheetScheduledCtrl1::class, 'generateBalanceSheetSchedule']);
                // IF CHOSEN 2
                Route::get('balsheet_scheduled2/{brcode}/{cutoff}/{disacctcode}', [BalanceSheetScheduledCtrl2::class, 'generateBalanceSheetSchedule']);
                // IF CHOSEN 3
                // WALA AKONG LEGACY NG BALSHEET 3
                // Route::get('balsheet_scheduled2/{brcode}/{cutoff}/{disacctcode}', [BalanceSheetScheduledCtrl2::class, 'generateBalanceSheetSchedule']); // ELSE
                // ELSE
                Route::get('balsheet_scheduled/{brcode}/{cutoff}/{disacctcode}', [BalanceSheetScheduledCtrl::class, 'generateBalanceSheetSchedule']);
            }
        );
    }
);
