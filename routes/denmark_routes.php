<?php

use App\Http\Controllers\Finance\Gardens\AccountsPayable\RFVCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingExpsnCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJUnpostCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\Gardens\DebitCreditMemo\MemoEntryCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVController;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVUtilities;
use App\Http\Controllers\Treasury\AccountsPayable\PCV\PCVController;
use App\Http\Controllers\Treasury\AccountsPayable\PCV\PCVHelperCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt\ORController;
use App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt\ORHelperCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => '/accounts-payable'],
    function () {
        //pcv
        Route::group(
            ['prefix' => '/petty-cash-voucher'],
            function () {
                Route::get('/', [PCVController::class, 'index']);
                Route::get('/brcode-{brcode}/month-{month}/year-{year}', [PCVController::class, 'pcvByBranchMonthYear']);
                Route::post('/filter-dashboard', [PCVController::class, 'filterDashboard']);

                // utilities
                Route::group(
                    ['prefix' => '/utilities'],
                    function () {
                        Route::get('/employees', [PCVHelperCtrl::class, 'getEmployees']);
                        Route::get('/cash-accounts', [PCVHelperCtrl::class, 'getCashAccounts']);
                        Route::get('/coa/company-{company}', [PCVHelperCtrl::class, 'getCOAList']);
                        Route::get('/other-coa/brcode-{BrCode}', [PCVHelperCtrl::class, 'getOtherDBCOA']);
                        Route::get('/branches/empid-{empid}', [PCVHelperCtrl::class, 'getIAPSBranches']);
                        Route::get('/previous-signatory/brcode-{BrCode}', [PCVHelperCtrl::class, 'getPreviousSignatory']);
                        Route::get('/tax-payers/filter-by-{type}/search-{search}', [PCVHelperCtrl::class, 'filterTaxPayers']);
                        Route::get('/atc/tin-{tin}', [PCVHelperCtrl::class, 'getATC']);
                        Route::get('/rate/taxcode-{type}/tin-{search}', [PCVHelperCtrl::class, 'getRate']);
                    }
                );

                // transactions
                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::get('/pcv-number/brcode-{BrCode}', [PCVController::class, 'create']);
                        Route::post('save', [PCVController::class, 'savePCV']);
                        Route::get('/edit/brcode-{brcode}/pcvnum-{pcvnum}', [PCVController::class, 'edit']);
                        Route::patch('/update/brcode-{brcode}/pcvnum-{pcvnum}', [PCVController::class, 'update']);
                        Route::post('pre-post1', [PCVController::class, 'prePost1']);
                        Route::post('post-ho', [PCVController::class, 'postHeadOffice']);
                        Route::post('post-2', [PCVController::class, 'post2']);

                        // PRINT PCV
                        // ref: PCV_PRINT.PHP
                        Route::get('/print-pcv/brcode-{BrCode}/pcvnum-{pcvNumber}', [PCVController::class, 'printPCV']);
                        // PRE-POST
                        // ref: PCV_Post.php and PCV_Post1.php
                        Route::get('/pre-print1/brcode-{brcode}/empid-{empid}/pcv-numbers:{pcvnumbers}', [PCVController::class, 'prePrint1']);
                        // POST RRF
                        // ref: PCV_POST_HO.PHP AND PCV_POST2.PHP
                        Route::get('/print-ho/brcode-{brcode}/rrfnumber-{rrfnumber}/dvnumber-{dvnumber}', [PCVController::class, 'printHeadOffice']);
                        Route::get('/print-2/brcode-{brcode}/rrfnumber-{rrfnumber}', [PCVController::class, 'print2']);
                        // PRINT RRF
                        // ref: PCV_PRINT3.PHP
                        Route::get('/print-3/brcode-{brcode}/rrfnumber-{rrfnumber}', [PCVController::class, 'print3']);
                    }
                );
            }
        );

        // dv
        Route::group(
            ['prefix' => '/disbursement-voucher'],
            function () {

                Route::group(
                    ['prefix' => '/reports'],
                    function () {
                        Route::post('/dv-detailed-print', [DVController::class, 'printDetailedDV']);
                        Route::post('/2307-print', [DVController::class, 'print2307']);
                        Route::post('/dv-print', [DVController::class, 'printDV']);
                    }
                );

                Route::group(
                    ['prefix' => '/utilities'],
                    function () {
                        Route::get('/next-dv-number/{brcode}', [DVController::class, 'getDVNumber']);
                        Route::get('/cash-accounts/{company}', [DVController::class, 'getCashAccounts']);
                        Route::get('/branch-details/{brcode}', [DVController::class, 'fetchBranchDetails']);
                        Route::get('/taxpayer-details/{tin}', [DVController::class, 'fetchTaxPayerDetails']);
                        Route::get('/all-series/{empid}', [DVController::class, 'getAllSeries']);
                        Route::get('/accounts/{brcode}', [DVController::class, 'getAccounts']);
                        Route::get('/coa-list/{brcode}', [DVController::class, 'getCOAList']);
                        Route::get('/tax-payers', [DVController::class, 'getTaxPayers']);

                        // util
                        Route::post('/fetch-util-suppliers', [DVUtilities::class, 'getSuppliers']);
                        Route::post('/fetch-var', [DVUtilities::class, 'getVar']);
                    }
                );

                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::post('/fetch-pro-forma-entries', [DVUtilities::class, 'getProFormaEntries']);
                        Route::post('/fetch-info-from-cfp', [DVUtilities::class, 'getInfoFromCertificate']);
                        Route::post('/fetch-dv-details', [DVController::class, 'getDVDetails']);
                        Route::post('/auto-compute-tax', [DVController::class, 'autoComputeTax']);
                        Route::post('/save-util-dv', [DVUtilities::class, 'saveDVDetails']);
                        Route::post('/update-cfp', [DVController::class, 'updateCertificationAccountingEntries']);
                        Route::post('/cancel-dv', [DVController::class, 'cancelDV']);
                        Route::post('/fetch-cfp', [DVController::class, 'getCertificationAcctEntry']);
                        Route::post('/fetch-dv', [DVController::class, 'getAllDV']);
                        Route::post('/save-dv', [DVController::class, 'saveDVDetails']);
                    }
                );
            }
        );

        // rrf
        Route::group(
            ['prefix' => '/revolving-fund-voucher'],
            function () {
                Route::get('/rrf-print/{rfv_number}/{branch_code}', [RFVCtrl::class, 'printRFV']);
            }
        );

        //
    }
);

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
                        Route::get('/sjprint/{date_from}/{date_to}/{branch_code}/{userID}', [SJPrintingCtrl::class, 'SJPrint']);
                        Route::get('/first/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting1Ctrl::class, 'SJPrint']);
                        Route::get('/second/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/thirdM/2023-01-01/2023-12-31/009/1428
                        Route::get('/thirdM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingMotherCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/thirdC/2023-01-01/2023-12-31/009/1428
                        Route::get('/thirdC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingChildCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiM/2023-01-01/2023-12-31/009/1428
                        Route::get('/epiM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiMotherCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiC/2023-01-01/2023-12-31/009/1428
                        Route::get('/epiC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiChildCtrl::class, 'SJPrint']);
                        // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/expansion/2023-01-01/2023-12-31/009/1428
                        Route::get('/expansion/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingExpsnCtrl::class, 'SJPrint']);

                        //Unpost
                        Route::get('/unpost/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJUnpostCtrl::class, 'Unpost']);
                    }
                );

                //extraction and posting
                Route::post('/extract', [SalesJournalCtrl::class, 'getAllData']);
                Route::post('/post', [SalesJournalCtrl::class, 'postSJ']);
                Route::post('/unpost', [SalesJournalCtrl::class, 'unpostSj']);
            }
        );

        //official receipt
        Route::group(
            ['prefix' => '/official-receipt'],
            function () {

                //utilities
                Route::group(
                    ['prefix' => '/utilities'],
                    function () {
                        Route::get('/get-cash-accounts/{company}/{acctcode}', [ORHelperCtrl::class, 'getCashAccounts']);
                        Route::get('/get-or-series/{brcode}', [ORHelperCtrl::class, 'getORSeries']);
                        Route::get('/get-coa-list/{BrCode}', [ORHelperCtrl::class, 'getCOAList']);
                        Route::get('/get-all-series/{EmpId}', [ORHelperCtrl::class, 'getORSeriesOfBranches']);
                        Route::post('/fetch-or-details', [ORHelperCtrl::class, 'fetchORDetails']);
                        Route::post('/fetch-reference', [ORHelperCtrl::class, 'fetchReference']);
                        Route::post('/save-or-series', [ORHelperCtrl::class, 'saveNewOrSeries']);
                        Route::post('/cancel-or', [ORHelperCtrl::class, 'cancelOR']);
                    }
                );

                //transactions
                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::get('/print-or/{OrNumber}/{BrCode}/{UniqueId}', [ORHelperCtrl::class, 'printOR']);
                        Route::post('/get-details', [ORController::class, 'getOR']);
                        Route::post('/save-details', [ORController::class, 'saveOrDetails']);
                    }
                );

                //reports
                Route::group(
                    ['prefix' => '/reports'],
                    function () {
                        Route::get('/dcr/{start_period}/{end_period}/{BrCode}', [ORController::class, 'generateDCR']);
                    }
                );
            }
        );
    }
);

// TODO:
Route::group(
    ['prefix' => '/debit-credit-memo'],
    function () {

        // dashboard
        Route::get('/memos', [MemoEntryCtrl::class, 'index']);
        Route::get('/cancel/{dmcmnum}', [MemoEntryCtrl::class, 'cancel']);
        Route::get('/edit/{dmcmnum}', [MemoEntryCtrl::class, 'edit']);

        // submit form
        Route::post('/save-dcmemo', [MemoEntryCtrl::class, 'save']);
        Route::post('/save-balance', [MemoEntryCtrl::class, 'balanceSave']);
        Route::patch('/update-dcmemo/id-{dmcmnum}', [MemoEntryCtrl::class, 'update']);

        // fetch
        Route::get('/previous-signatory', [MemoEntryCtrl::class, 'getPreviousSignatory']);
        Route::get('/companies/branch-{brcode}', [MemoEntryCtrl::class, 'getCompanies']);
        Route::get('/employee-advances/empid-{empid}', [MemoEntryCtrl::class, 'getEmployeeAdvances']);
        Route::get('/advances-amount/empid-{empid}', [MemoEntryCtrl::class, 'getAmount']);

        // printing
        Route::get('/print-dcmemo/id-{dmcm_no}', [MemoEntryCtrl::class, 'printMemo']);
        Route::get('/print-ledger/id-{dmcm_no}/particular-{particular}/empname-{empname}', [MemoEntryCtrl::class, 'printLedger']);
    }
);
