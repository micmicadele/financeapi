<?php

use App\Http\Controllers\Finance\Gardens\AccountsPayable\RFVCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJUnpostCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\Gardens\Reports\ExtractionOfAppliedCommCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\AccountDetail\AccountDetailListingCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVConsolidationCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVController;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVHelperCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVUtilities;
use App\Http\Controllers\Treasury\AccountsPayable\SIDRMonitoring\SIDRMonitoringController;
use App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt\ORController;
use App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt\OREditingCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt\ORHelperCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\SubsidiaryLedger\SubsidiaryLedgerCtrl;
use App\Http\Controllers\Treasury\Reports\FindPayeeCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => '/accounts-payable'],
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
                    ['prefix' => '/printing-forms'],
                    function () {
                        Route::post('/working-paper', [WorkingPaperCtrl::class, 'printWorkingPaper']);
                        Route::post('/outstanding-balance', [OutstandingBalanceCtrl::class, 'printOutstandingBalance']);
                        Route::post('/outstanding-balance-detailed', [OutstandingBalanceCtrl::class, 'printOutstandingDetailed']);
                        Route::post('/forwarded-balance-per-employee', [ForwardedBalanceCtrl::class, 'printPerEmployeeForwarded']);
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
                        Route::post('/fetch-consolidation-details', [DVConsolidationCtrl::class, 'fetchConsolidation']);
                        Route::post('/fetch-complete-dv-details', [DVController::class, 'fetchDetailsFromExistingDV']);
                        Route::post('/save-attached-documents', [DVHelperCtrl::class, 'uploadDocument']);
                        Route::post('/fetch-reference-details', [DVUtilities::class, 'extractDocumentDetails']);
                        Route::post('/fetch-checking-accounts', [DVHelperCtrl::class, 'extractCheckingAccounts']);
                        Route::post('/fetch-util-suppliers', [DVUtilities::class, 'getSuppliers']);
                        Route::post('fetch-reference', [DVUtilities::class, 'fetchDetails']);
                        Route::post('/fetch-var', [DVUtilities::class, 'getVar']);
                        Route::post('/pre-form', [DVUtilities::class, 'fetchFormData']);
                    }
                );

                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::post('/fetch-pro-forma-entries', [DVUtilities::class, 'getProFormaEntries']);
                        Route::post('/save-detailed-accounts', [DVUtilities::class, 'saveDVAccountDetails']);
                        Route::post('/save-various-payees', [DVUtilities::class, 'saveVariousPayee']);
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

        // sidr monitoring
        Route::group(
            ['prefix' => '/sidr-monitoring'],
            function () {
                Route::group(
                    ['prefix' => '/transactions'],
                    function () {
                        Route::post('/fetch', [SIDRMonitoringController::class, 'fetch']);
                        Route::post('/entry', [SIDRMonitoringController::class, 'show']);
                        Route::post('/save', [SIDRMonitoringController::class, 'save']);
                        Route::post('/delete', [SIDRMonitoringController::class, 'delete']);
                        Route::get('/taxpayers', [SIDRMonitoringController::class, 'taxpayers']);
                        Route::post('/po-numbers', [SIDRMonitoringController::class, 'poNumbers']);
                        Route::post('/jo-numbers', [SIDRMonitoringController::class, 'joNumbers']);
                    }
                );
            }
        );

        //detail lsiting
        Route::group(
            ['prefix' => '/account-detail-listing'],
            function () {
                Route::post('/extract-data', [AccountDetailListingCtrl::class, 'extractData']);
            }
        );
    }
);

Route::group(
    ['prefix' => '/accounts-receivable'],
    function () {

        //sales journal
        Route::group(
            ['prefix' => '/sales-journal'],
            function () {

                //printing
                Route::group(
                    ['prefix' => '/print'],
                    function () {
                        Route::post('/', [SalesJournalCtrl::class, 'print']);
                        // Route::get('/sjprint/{date_from}/{date_to}/{branch_code}/{userID}', [SJPrintingCtrl::class, 'SJPrint']);
                        // Route::get('/first/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting1Ctrl::class, 'SJPrint']);
                        // Route::get('/second/{date_from}/{date_to}/{branch_code}/{UserID}', [SJPrinting2Ctrl::class, 'SJPrint']);
                        // // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/thirdM/2023-01-01/2023-12-31/009/1428
                        // Route::get('/thirdM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingMotherCtrl::class, 'SJPrint']);
                        // // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/thirdC/2023-01-01/2023-12-31/009/1428
                        // Route::get('/thirdC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingChildCtrl::class, 'SJPrint']);
                        // // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiM/2023-01-01/2023-12-31/009/1428
                        // Route::get('/epiM/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiMotherCtrl::class, 'SJPrint']);
                        // // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/epiC/2023-01-01/2023-12-31/009/1428
                        // Route::get('/epiC/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingEpiChildCtrl::class, 'SJPrint']);
                        // // http://127.0.0.1:8000/api/accounts-receivable/sales-journal/print/expansion/2023-01-01/2023-12-31/009/1428
                        // Route::get('/expansion/{dateFrom}/{dateTo}/{branch_code}/{UserID}', [SJPrintingExpsnCtrl::class, 'SJPrint']);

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
                        //for or editing
                        Route::post('/fetch-branch-or-for-editing', [OREditingCtrl::class, 'index']);
                        Route::post('/disapprove-branch-request', [OREditingCtrl::class, 'disapproveRequest']);
                        Route::post('/fetch-branch-or-details', [OREditingCtrl::class, 'fetchORDetails']);
                        Route::post('/fetch-branch-accounts', [OREditingCtrl::class, 'getBranchAccounts']);
                        Route::post('/cancel-branch-or', [OREditingCtrl::class, 'cancelOR']);
                        //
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
                        // save or
                        Route::post('/save-or-details-branch', [OREditingCtrl::class, 'saveORDetails']);
                        //
                        Route::post('/save-details', [ORController::class, 'saveOrDetails']);
                        Route::post('/get-details', [ORController::class, 'getOR']);
                        Route::post('/print-or', [ORHelperCtrl::class, 'printOR']);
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

        //find SL
        Route::group(
            ['prefix' => '/subsidiary-ledger'],
            function () {
                Route::post('/extract-data', [SubsidiaryLedgerCtrl::class, 'extractData']);
            }
        );
    }
);

Route::group(
    ['prefix' => '/reports'],
    function () {
        Route::group(
            ['prefix' => '/find-payee'],
            function () {
                Route::post('/extract-data', [FindPayeeCtrl::class, 'extractData']);
            }
        );

        //applied comm
        Route::group(
            ['prefix' => '/applied-commission'],
            function () {
                Route::post('/extract', [ExtractionOfAppliedCommCtrl::class, 'extractAppliedComm']);
                Route::post('/save', [ExtractionOfAppliedCommCtrl::class, 'saveAppliedCommission']);
            }
        );
    }
);
