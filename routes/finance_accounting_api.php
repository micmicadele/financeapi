<?php

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJprinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11_09182018;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrintingExpandCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM\ContractReceivableMonitoringCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\SalesJournalCtrl;
use App\Http\Controllers\Finance\Gardens\BudgetCompliance\ReconciliationListing\ReconciliationListingCtrl;
use App\Http\Controllers\Finance\Gardens\BudgetCompliance\ScheduleSalesDiscountSC\ScheduleSalesDiscountScController;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\Cashflow\MainExtractionCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPositionCtr;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetLiabilitiesCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl1;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl2;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition\BalanceSheetScheduledCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\GeneralLedger;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\StatementOfIncome;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\TrialBalance\TrialBalanceCtrl;
use App\Http\Controllers\Finance\Gardens\FinanceStatement\UGPController;
use App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports\IAPSExtractionCtrl;
use App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports\IAPSPrintingCtrl;
use App\Http\Controllers\Finance\PrintCtrl;
use Illuminate\Support\Facades\Route;

require __DIR__ . "/denmark_routes.php";

Route::post('print', [PrintCtrl::class, "print"]);

Route::group(
    ['prefix' => 'crm'],
    function () {
        // Branch Accountants
        Route::group(
            ['prefix' => 'branch'],
            function () {
                Route::get('/crm-expn/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMExpansion']);          //crmprintepi working with data
                Route::get('/crm-epi/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprintepi']);         //crmEPI... wala pa nito.
                Route::get('/crm-print-1/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'printCRMLot']);             //crmprint1 working
                Route::get('/crm-print-2/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint2']);               //crmprint2 working plan
                Route::get('/crm-print-3/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'printCRMSummary']); //crmprint3
                Route::get('/crm-print-4/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmChecker']);              //crmprint4 working
            }
        );

        // Head Office Accountants
        Route::group(
            ['prefix' => 'head-office'],
            function () {
                Route::get('/crm-print-5/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint5']);         //crmprint5
                Route::get('/crm-print-6/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint6']);         //crmprint6
                Route::get('/crm-print-7/{brcode}/{date_from}/{date_to}/{empid}', [ContractReceivableMonitoringCtrl::class, 'crmprint7']); //crmprint7
                Route::get('/crm-print-8/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'crmprint8']);         //crmprint8
            }
        );
        // other contract
        Route::get('/crm-other-contract/{brcode}/{date_from}/{date_to}', [ContractReceivableMonitoringCtrl::class, 'otherContract']); //crmprint4 working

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

Route::group(['prefix' => 'fs'], function () {
    // statement of income
    // Route::post('/getChart', action: [GeneralLedger::class, 'getChart']);
    // Route::get('/printGL/{BrCode}/{dateFrom}/{dateTo}', [GeneralLedger::class, 'print']);
    // Route::get('/income_statement/print/{brcode}/{acctcode}/{cutoffdate}', [StatementOfIncome::class, 'printData']);

    Route::group(['prefix' => 'tb'], function () {
        Route::get('/print', [TrialBalanceCtrl::class, 'printTrialBalance']);

        Route::post('/post', [TrialBalanceCtrl::class, 'postTB']);
        Route::post('/egmpc/extract/1', [TrialBalanceCtrl::class, 'EgmpcTrialBalance']);
        Route::post('/egmpc/extract/2', [TrialBalanceCtrl::class, 'EgmpcTrialBalance2']);
        Route::post('/crem/extract', [TrialBalanceCtrl::class, 'CremTrialBalance']);
        Route::post('/mortuary/extract', [TrialBalanceCtrl::class, 'MortuaryTrialBalance']);
        Route::post('/unpost', [TrialBalanceCtrl::class, 'unpost']);
    });

    Route::group(['prefix' => 'income_statement'], function () {
        Route::get('/{brcode}/{cutoffdate}', [StatementOfIncome::class, 'getStatementOfIncomeData']);
        Route::get('/print', [StatementOfIncome::class, "printStatementOfIncome"]);
        Route::get('/print/sched/{brcode}/{cutoffdate}/{acctcode}', [StatementOfIncome::class, "printStatementOfIncomeSchedule"]);
        Route::get('/printa/{brcode}/{cutoffdate}/{acctcode}', [StatementOfIncome::class, "printStatementOfIncomeIntermentA"]);
    });

    //UGP Analysis
    Route::get('extractugp/{brcode}/{month}/{year}', [UGPController::class, 'getUGP']);

    // Statement of Financial Position
    Route::group(['prefix' => 'financial_position'], function () {
        Route::get('/extract/{brcode}/{cutoff}', [FinancialPositionCtr::class, "extractFinancialPosition"]);
        Route::get('/asset/{brcode}/{cutoff}', [FinancialPositionCtr::class, "printFinancialPositionAsset"]);
        Route::post('/modify', [FinancialPositionCtr::class, "modifyRecord"]);
    });

    //GL
    Route::post('/getChart', [GeneralLedger::class, 'getChart']);
    Route::post('/post', [GeneralLedger::class, 'post']);
    Route::post('/update', [GeneralLedger::class, 'update']);
    Route::post('/addEntry', [GeneralLedger::class, 'addEntry']);
    Route::post('/load', [GeneralLedger::class, 'load']);
    Route::get('/printGLTrans', [GeneralLedger::class, 'printGLTrans']);
    Route::get('/printBal/{BrCode}/{fromDate}', [GeneralLedger::class, 'printBal']);
    Route::get('/viewAnnual', [GeneralLedger::class, 'viewAnnual']);
    Route::get('/openGLTransRef/{brcode}/{acctcode}/{refno}/{acctname}/{dateFrom}/{dateTo}', [GeneralLedger::class, 'openGLTransRef']);
    Route::post('/openGLTransRef', [GeneralLedger::class, 'openGLTransRef']);
    Route::post('/openJvDvPrint', [GeneralLedger::class, 'jvDvPrint']);
    Route::post('/downloadGLTrans', [GeneralLedger::class, 'downloadGLTrans']);
    Route::post('/updateChart', [GeneralLedger::class, 'updateChart']);
    Route::post('/addChart', [GeneralLedger::class, 'addChart']);

    //Get Brach
    Route::get('/branch/{brcode}/{empid}', [GeneralLedger::class, 'getBranch']);
});
//Budget and Compliance
Route::group(
    ['prefix' => 'budget-compliance'],
    function () {
        Route::group(
            ['prefix' => 'reconciliation'],
            function () {
                Route::get('brOr/{brcode}/{year}/{month}', [ReconciliationListingCtrl::class, 'getBranchOr']);
                Route::get('postReconc/{brcode}/{year}/{month}', [ReconciliationListingCtrl::class, 'postingReconciliationListing']);
                Route::get('printReconc/{brcode}/{year}/{month}', [ReconciliationListingCtrl::class, 'printReconciliationListing']);
                Route::post('extractReconc', [ReconciliationListingCtrl::class, 'extractReconciliationListing']);
                Route::post('extractOr', [ReconciliationListingCtrl::class, 'extractOr']);
                Route::post('saveReconc', [ReconciliationListingCtrl::class, 'saveReconciliation']);
            }
        );
        Route::group(
            ['prefix' => 'schedule-sales'],
            function () {
                Route::post('extractSC', [ScheduleSalesDiscountScController::class, 'extractScheduleSalesDiscountSC']);
                Route::post('printSC', [ScheduleSalesDiscountScController::class, 'printScheduleSalesDiscountSC']);
            }
        );
    }
);

//Reports and Miscellaneous
Route::group(
    ['prefix' => 'reports-miscellaneous'],
    function () {
        Route::group(
            ['prefix' => 'iaps-reports'],
            function () {
                Route::post('print/PCV', [IAPSPrintingCtrl::class, 'printPCVReport']);
                // RFV
                Route::post('print/RFRB', [IAPSPrintingCtrl::class, 'printRRF']);
                Route::post('print/RFVSum', [IAPSPrintingCtrl::class, 'printRFV']);
                Route::post('print/CRB', [IAPSPrintingCtrl::class, 'printCrb']);

                // RFV

                // VRB
                Route::post('print/VRB', [IAPSPrintingCtrl::class, 'printVRB']);
                Route::post('print/VRB1', [IAPSPrintingCtrl::class, 'vrbPrint1']);
                //

                // JVRB
                Route::post('print/JVRB', [IAPSPrintingCtrl::class, 'JVRBPrint']);
                Route::post('print/JVRB1', [IAPSPrintingCtrl::class, 'printJVRB1']);

                // CRB
                Route::post('print/CRB', [IAPSPrintingCtrl::class, 'checkRegisterBook']);
                Route::post('print/CRB2', [IAPSPrintingCtrl::class, 'checkRegisterBook2']);
                Route::post('print/CRB3', [IAPSPrintingCtrl::class, 'checkRegisterBook3']);
                Route::post('print/CRB4', [IAPSPrintingCtrl::class, 'checkRegisterBook4']);
                Route::post('print/OC', [IAPSPrintingCtrl::class, 'checkRegisterBook5']);




                // Schedule of Check Disbursement
                Route::post('print/SCD', [IAPSPrintingCtrl::class, 'chkRelSched']);

                // Cash Flow Report
                Route::post('print/CFR', [IAPSPrintingCtrl::class, 'cashFlowReport']);


                // Route::post('extractInputTax', [IAPSReportsCtrl::class, 'intaxProoflist']);
                Route::post('extract/PCV', [IAPSExtractionCtrl::class, 'extractPcvReport']);
                Route::post('extract/RFRB', [IAPSExtractionCtrl::class, 'extractRrfReport']);
                Route::post('extract/VRB', [IAPSExtractionCtrl::class, 'extractVRB']);
                Route::post('extract/CRB', [IAPSExtractionCtrl::class, 'extractCDR']);
                Route::post('extract/JVRB', [IAPSExtractionCtrl::class, 'extractJVRB']);
                Route::post('extract/SCD', [IAPSExtractionCtrl::class, 'extractSCD']);
                Route::post('extract/OC', [IAPSExtractionCtrl::class, 'extractCRB5']);
            }
        );
        //    Route::group(['prefix'=>'schedule-sales'],
        //     function(){
        //         Route::post('extractSC', [ScheduleSalesDiscountScController::class, 'extractScheduleSalesDiscountSC']);
        //         Route::post('printSC', [ScheduleSalesDiscountScController::class, 'printScheduleSalesDiscountSC']);

        //     }
        //    );
    }
);

Route::group(
    ['prefix' => 'crj'],
    function () {
        Route::get('/extract/{brcode}/{start_period}/{end_period}', [CashReceiptsJournalCtrl::class, 'getAllData']);
        Route::post('/post', [CashReceiptsJournalCtrl::class, 'postCRJ']);
        Route::post('/posted', [CashReceiptsJournalCtrl::class, 'postedCRJ']);
        Route::post('/unpost', [CashReceiptsJournalCtrl::class, 'unpostCRJ']);
        Route::post('/crjprint', [CashReceiptsJournalCtrl::class, 'crjprint']);

        Route::get('/checker/{brcode}/{date_from}/{date_to}', [CRJprinting1Ctrl::class, 'crjprint1_data']); //crjprint1
        // check datas of crj before printing
        Route::get('/check-datas/{company_code}/{brcode}/{date_from}/{date_to}', [CashReceiptsJournalCtrl::class, 'checkDatas']);

        Route::group(
            ['prefix' => 'print'],
            function () {
                // IF BRANCH ARE (002) BINAN, (004) BATANGAS, (011) BAESA
                Route::get('crjprint11/{company_code}/{brcode}/{start_period}/{end_period}/{UserId}', [CRJPrinting11Ctrl::class, 'CRJPrinting11']);
                Route::get('crjprint1_expand/{company_code}/{brcode}/{start_period}/{end_period}', [CRJPrintingExpandCtrl::class, 'CRJPrintingExpand']);
                // ELSE
                Route::get('/crjprint1/{company_code}/{brcode}/{date_from}/{date_to}', [CRJprinting1Ctrl::class, 'CRJPrinting1']); //crjprint1
                Route::get('/crjprint2/{company_code}/{brcode}/{date_from}/{date_to}', [CRJPrinting2Ctrl::class, 'CRJPrinting2']); //crjprint
                Route::get('crjprint11_09182018/{company_code}/{brcode}/{start_period}/{end_period}/{UserId}', [CRJPrinting11_09182018::class, 'CRJPrinting11_09182018']);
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

Route::group(
    ['prefix' => 'financial-statement'],
    function () {
        Route::get('/print-cashflow/{brcode}/{date}', [MainExtractionCtrl::class, 'printCashFlow']);
        Route::post('/statement-of-cashflow', [MainExtractionCtrl::class, 'extractStatementOfCashflow']);
        Route::post('/post-statement', [MainExtractionCtrl::class, 'postStatementOfCashflow']);
    }
);
