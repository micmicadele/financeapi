<?php

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CRJCachingCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CRJExcelCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11_09182018;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrintingExpandCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetLiabilitiesCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl1;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl2;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\PCV\PCVController;
use App\Http\Controllers\Treasury\AccountsPayable\PCV\PCVHelperCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => '/accounts-payable'],
    function () {
        //pcv
        Route::group(
            ['prefix' => '/petty-cash-voucher'],
            function () {
                Route::get('/',                     [PCVController::class, 'index']);
                Route::post('/filter-dashboard',    [PCVController::class, 'filterDashboard']);

                // utilities
                Route::group(
                    ['prefix' => '/utilities'],
                    function () {
                        Route::get('/employees',                            [PCVHelperCtrl::class, 'getEmployees']);
                        Route::get('/cash-accounts',                        [PCVHelperCtrl::class, 'getCashAccounts']);
                        Route::get('/coa/company-{company}',                [PCVHelperCtrl::class, 'getCOAList']);
                        Route::get('/ho-coa',                               [PCVHelperCtrl::class, 'getHOCOA']);
                        Route::get('/other-coa/brcode-{BrCode}',            [PCVHelperCtrl::class, 'getOtherDBCOA']);
                        Route::get('/branches/empid-{empid}',               [PCVHelperCtrl::class, 'getIAPSBranches']);
                        Route::get('/previous-signatory/brcode-{BrCode}',   [PCVHelperCtrl::class, 'getPreviousSignatory']);
                        Route::get('/rrf-signatory/brcode-{brcode}/emp-{empid}', [PCVHelperCtrl::class, 'getRrfSignatory']);
                        Route::get('/tax-payers/filter-by-{type}/search-{search}', [PCVHelperCtrl::class, 'filterTaxPayers'])->where('search', '.*');
                        Route::get('/atc/tin-{tin}',                        [PCVHelperCtrl::class, 'getATC']);
                        Route::get('/rate/taxcode-{type}/tin-{search}',     [PCVHelperCtrl::class, 'getRate']);
                    }
                );

                // transactions
                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::patch('/update/brcode-{brcode}/pcvnum-{pcvnum}', [PCVController::class, 'update']);
                        Route::get('/edit/brcode-{brcode}/pcvnum-{pcvnum}', [PCVController::class, 'edit']);
                        Route::get('/pcv-number/brcode-{BrCode}',   [PCVController::class, 'create']);
                        Route::post('/pre-print1',                  [PCVController::class, 'prePrint1']);
                        Route::post('/print-pcv',                   [PCVController::class, 'printPCV']);
                        Route::post('/pre-post1',                   [PCVController::class, 'prePost1']);
                        Route::post('/print-ho',                    [PCVController::class, 'printHeadOffice']);
                        Route::post('/print-2',                     [PCVController::class, 'print2']);
                        Route::post('/print-3',                     [PCVController::class, 'print3']);
                        Route::post('/post-ho',                     [PCVController::class, 'postHeadOffice']);
                        Route::post('/post-2',                      [PCVController::class, 'post2']);
                        Route::post('/cancel',                      [PCVController::class, 'cancelPCV']);
                        Route::post('/save',                        [PCVController::class, 'savePCV']);
                    }
                );
            }
        );

    });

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
                Route::post('/excel',       [CRJExcelCtrl::class, 'download']);

                Route::group(
                    ['prefix' => 'print'],
                    function () {
                        // IF BRANCH ARE (002) BINAN, (004) BATANGAS, (011) BAESA
                        Route::post('/crjprint11',              [CRJPrinting11Ctrl::class, 'CRJPrinting11']);
                        Route::post('/crjprint1_expand',        [CRJPrintingExpandCtrl::class, 'CRJPrintingExpand']);
                        // ELSE
                        Route::post('/crjprint1',               [CRJPrinting1Ctrl::class, 'CRJPrinting1']); // crjprint1
                        Route::post('/crjprint2',               [CRJPrinting2Ctrl::class, 'CRJPrinting2']); // crjprint
                        Route::post('/crjprint11_09182018',     [CRJPrinting11_09182018::class, 'CRJPrinting11_09182018']);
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
                Route::post('balsheet_liabities_print1/{brcode}/{cutoff}',  [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitesBeforeClosing']);
                // AFTER CLOSING
                Route::post('balsheet_liabities_print2/{brcode}/{cutoff}',  [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitiesAfterClosing']);
                // CONSOLIDATED
                Route::post('balsheet_liabities_print3/{brcode}/{cutoff}',  [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilitiesConsolidated']);
                // ESLE
                Route::post('balsheet_liabities_print/{brcode}/{cutoff}',   [BalanceSheetLiabilitiesCtrl::class, 'generateBalanceSheetLiabilites']);
            }
        );

        Route::group(
            ['prefix' => 'scheduled'],
            function () {
                // IF CHOSEN 1
                Route::post('balsheet_scheduled1/{brcode}/{cutoff}/{disacctcode}',      [BalanceSheetScheduledCtrl1::class, 'generateBalanceSheetSchedule']);
                // IF CHOSEN 2
                Route::post('balsheet_scheduled2/{brcode}/{cutoff}/{disacctcode}',      [BalanceSheetScheduledCtrl2::class, 'generateBalanceSheetSchedule']);
                // IF CHOSEN 3
                // WALA AKONG LEGACY NG BALSHEET 3
                // Route::post('balsheet_scheduled2/{brcode}/{cutoff}/{disacctcode}',   [BalanceSheetScheduledCtrl2::class, 'generateBalanceSheetSchedule']); // ELSE
                // ELSE
                Route::post('balsheet_scheduled/{brcode}/{cutoff}/{disacctcode}',       [BalanceSheetScheduledCtrl::class, 'generateBalanceSheetSchedule']);
            }
        );
    }
);
