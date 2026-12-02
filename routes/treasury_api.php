<?php

use App\Http\Controllers\Treasury\Transactions\DebitCreditMemo\MemoEntryCtrl;
use App\Http\Controllers\Treasury\Reports\IAPSReports\IAPSExtractionCtrl;
use App\Http\Controllers\Treasury\Reports\IAPSReports\IAPSMiscPrintingCtrl;
use App\Http\Controllers\Treasury\Reports\IAPSReports\IAPSPrintingCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\CheckPrepController;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVController;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JvApprovalRequestController;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\RFV\AdvancesLiquidationCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\RFV\RFVController;
use App\Http\Controllers\Treasury\AccountsPayable\RFV\RfvUnpostingRequestController;
use App\Http\Controllers\Treasury\AccountsPayable\CheckController;
use App\Http\Controllers\Treasury\Libraries\ApproverProfilesController;
use App\Http\Controllers\Treasury\Transactions\DepositsController;
use App\Http\Controllers\Treasury\Libraries\ApproversController;
use App\Http\Controllers\Treasury\Libraries\BankController;
use App\Http\Controllers\Treasury\Libraries\BankLibraryController;
use App\Http\Controllers\Treasury\NotificationController;
use App\Http\Controllers\UsersController;
use App\Http\Middleware\AuditJvActions;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'user'],
    function () {
        Route::get('/dashboard/info', [UsersController::class, "getDashboard"]);
        Route::get('treasury/all ', [UsersController::class, "getAllUsers"]);
        Route::get('/branch-access/{EmpID}/{program}', [UsersController::class, 'getBranches']);
        Route::get('menu/{id}/{system}', [UsersController::class, 'getUserMenu']);
        Route::get('/menu/{system}', [UsersController::class, "getMenu"]);
        Route::get('/menu-access/{empid}/{system}', [UsersController::class, "getMenuAccess"]);
        Route::get('/{id}', [UsersController::class, 'getUserInfo']);
        Route::post('/menu', [UsersController::class, "saveUserMenu"]);
    }
);

Route::group(['prefix' => 'treasury'], function () {
    Route::get('/approver-profiles', [ApproverProfilesController::class, 'index']);
    Route::post('/approver-profiles', [ApproverProfilesController::class, 'store']);
    Route::get('/rfv/unposting-requests', [RfvUnpostingRequestController::class, 'index']);
    Route::post('/rfv/unposting-requests', [RfvUnpostingRequestController::class, 'store']);
    Route::post('/rfv/unposting-requests/{id}/decision', [RfvUnpostingRequestController::class, 'decide']);
    Route::post('/alldata', [RFVController::class, 'fetchAllData']);
    Route::post('newrfv/{brCode}', [RFVController::class, 'newRFV']);
    Route::post('printrfv/{rrfnumber}/{brCode}', [RFVController::class, 'printRFV']);
    Route::post('/2307-print', [RFVController::class, 'print2307']);
    Route::post('/updateVat', [RFVController::class, 'updateVat']);
    Route::post('/getSignatories/{brCode}', [RFVController::class, 'getSignatories']);
    Route::post('/getBankDetails/{brcode}', [RFVController::class, 'getBankDetials']);
    Route::post('/latestRFV/{brcode}', [RFVController::class, 'latestRFV']);
    Route::post('/search/{empid}/{rfvnum}', [RFVController::class, 'searchRFV']);
    Route::post('/getPayTo', [RFVController::class, 'getPayTo']);
    Route::post('/getCheckNumber', [RFVController::class, 'getCheckNumber']);
    Route::get('/getAccountCode', [RFVController::class, 'getAccountCode']);
    Route::post('/save', [RFVController::class, 'save']);
    Route::post('/fetchRowData', [RFVController::class, 'fetchRowData']);
    Route::post('/updateRFV', [RFVController::class, 'updateRFV']);
    Route::post('/replenish/{brcode}', [RFVController::class, 'replenish']);
    Route::post('/fetchAccountDetails', [RFVController::class, 'fetchAccountDetails']);
    Route::post('/handleRFV', [RFVController::class, 'handleRFV']);
    Route::post('/printrrf', [RFVController::class, 'printRRF']);
    Route::post('/cancelCheck', [RFVController::class, 'cancelCheck']);
    Route::post('/releaseCheck', [RFVController::class, 'releaseCheck']);
    Route::post('/printCheck', [RFVController::class, 'printCheck']);
    Route::post('/newCheck', [RFVController::class, 'newCheck']);
    Route::post('/CheckOptions', [RFVController::class, 'getCheckOptions']);
});

Route::group(
    ['prefix' => '/bank'],
    function () {
        Route::put('status/{id}', [BankController::class, 'updateBankStatus']);
        Route::post('/', [BankController::class, 'store']);
        Route::get('/', [BankController::class, 'getBanks']);
        Route::get('/{id}', [BankController::class, 'getBank']);
        Route::put('/{id}', [BankController::class, 'update']);
    }
);

Route::group(
    ['prefix' => 'profiling'],
    function () {
        Route::post('bank', [BankLibraryController::class, 'store']);
        Route::get('bank', [BankLibraryController::class, 'index']);
        Route::get('bank/{id}', [BankLibraryController::class, 'show']);
        Route::put('bank/{id}', [BankLibraryController::class, 'update']);

        Route::get('modules', [ApproversController::class, 'modules']);
        Route::post('modules', [ApproversController::class, 'storeModule']);
        Route::get('modules/{id}', [ApproversController::class, 'showModule']);
        Route::put('modules/{id}', [ApproversController::class, 'updateModule']);
        Route::delete('modules/{id}', [ApproversController::class, 'destroyModule']);

        Route::get('approvers', [ApproversController::class, 'index']);
        Route::post('approvers', [ApproversController::class, 'store']);
        Route::get('approvers/{id}', [ApproversController::class, 'show']);
        Route::put('approvers/{id}', [ApproversController::class, 'update']);
        Route::delete('approvers/{id}', [ApproversController::class, 'destroy']);
    }
);

Route::group(
    ['prefix' => '/deposit'],
    function () {
        Route::get('account/{id}', [DepositsController::class, 'getBankAccount']);
        Route::get('files/{id}', [DepositsController::class, 'getFiles']);
        Route::post('/update', [DepositsController::class, 'update']);
        Route::post('/approve', [DepositsController::class, 'approveDeposit']);
        Route::post('/', [DepositsController::class, 'store']);
        Route::get('/', [DepositsController::class, 'getDeposits']);
        Route::get('/{id}', [DepositsController::class, 'getDeposit']);
    }
);

Route::group(
    ['prefix' => 'dashboard'],
    function () {
        Route::get('report/{brcode}', [DepositsController::class, 'getReport']);
    }
);

Route::group(
    ['prefix' => 'check'],
    function () {
        Route::get('/transfered/{id}/{brcode}', [CheckController::class, 'transferCheck']);
        Route::get('/disbursement/{id}/{brcode}', [CheckController::class, 'getDisbursements']);
        Route::get('/account/{id}/{brcode}', [CheckController::class, 'getChecks']);
        Route::get('/released/{id}/{brcode}', [CheckController::class, 'getReleasedChecks']);
        Route::get('/sum/disbursement/{id}', [CheckController::class, 'getDisbursementSum']);

        Route::put('/{id}/{checkStatus}', [CheckController::class, 'updateCheck']);
        Route::put('/updatefunds', [CheckController::class, 'updateFundCheck']);
        Route::post('/receipt', [CheckController::class, 'getFundReceipts']);
        Route::post('/receiver', [CheckController::class, 'getCheckReceiver']);
        Route::post('/transfer', [CheckController::class, 'getTransferChecks']);
        Route::post('/forrelease', [CheckController::class, 'updateForReleasedCheck']);
        Route::post('/storetransfer', [CheckController::class, 'storeFundTransfer']);
        Route::get('/{id}', [CheckController::class, 'getCheck']);

        Route::group(['prefix' => 'prep'], function () {
            Route::get('/banks/{brcode}', [CheckPrepController::class, "getCheckBanks"]);
            Route::get('/check-form', [CheckPrepController::class, "checkForm"]);
            Route::get('/data', [CheckPrepController::class, "getCheckData"]);
            Route::get('/dashboard', [CheckPrepController::class, "getDashboard"]);
            Route::get('/print-data', [CheckPrepController::class, "getPrintData"]);
            Route::get('/print-transmit/{empid}', [CheckPrepController::class, "printToBeTransmitted"]);
            Route::get('/for-release/data', [CheckPrepController::class, "getForRelease"]);
            Route::get('/for-release', [CheckPrepController::class, "forReleaseCheckPrep"]);
            Route::get('/transmit', [CheckPrepController::class, "getTransmitDV"]);
            Route::get('/dv/payee/{brcode}/{dvnumber}', [CheckPrepController::class, "getDVPayees"]);
            Route::get('/dv/{brcode}/{dvnumber}', [CheckPrepController::class, "getDvDetails"]);

            Route::post('/extract', [CheckPrepController::class, "extractChecks"]);
            Route::post('/print', [CheckPrepController::class, "printCheckPrep"]);
            Route::post('/save', [CheckPrepController::class, "saveCheckPrep"]);
            Route::post('/transmit', [CheckPrepController::class, "saveTransmit"]);
            Route::post('/release', [CheckPrepController::class, "releaseCheckPrep"]);
            Route::post('/multiple-release', [CheckPrepController::class, "releaseMultipleCheckPrep"]);
            Route::delete('/delete-transmit/{empid}', [CheckPrepController::class, "deleteTransmitted"]);
        });

        Route::group(['prefix' => 'print'], function () {
            Route::post('/', [CheckPrepController::class, "printDashboard"]);
            Route::post('/all', [CheckPrepController::class, "printBankAccount"]);
            Route::post('/new', [CheckPrepController::class, "printCheck"]);
        });
    }
);

Route::group(["prefix" => "al"], function () {
    Route::get('/dashboard', [AdvancesLiquidationCtrl::class, "getDashboard"]);
    Route::get('/particulars', [AdvancesLiquidationCtrl::class, "getParticulars"]);
    Route::post('/print-data', [AdvancesLiquidationCtrl::class, "getPrintData"]);
    Route::get('/coa/{brcode}', [AdvancesLiquidationCtrl::class, "getCOA"]);
    Route::get('/check/{rfv}/{brcode}', [AdvancesLiquidationCtrl::class, "checkIfValid"]);
    Route::get('/initial-data/{rfv}/{brcode}', [AdvancesLiquidationCtrl::class, "getInitialData"]);
    Route::get('/get-data/{rfv}/{brcode}/{jvnum}', [AdvancesLiquidationCtrl::class, "getAL"]);

    Route::post('/cancel', [AdvancesLiquidationCtrl::class, "cancelAL"]);
    Route::post('/save', [AdvancesLiquidationCtrl::class, "saveAL"]);
});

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
        Route::get('/advances', [MemoEntryCtrl::class, 'getAdvances']);
        Route::get('/iaps-branches', [MemoEntryCtrl::class, 'IAPSBranches']);

        // printing
        Route::get('/print-dcmemo/id-{dmcm_no}', [MemoEntryCtrl::class, 'printMemo']);
        Route::get('/print-ledger/id-{dmcm_no}/particular-{particular}/empname-{empname}', [MemoEntryCtrl::class, 'printLedger']);
    }
);

Route::group(
    ['prefix' => 'notification'],
    function () {
        Route::post('/request', [NotificationController::class, 'getNotification']);
        Route::get('/{id}', [NotificationController::class, 'getNotifications']);
        Route::post('/dashboard', [NotificationController::class, 'getNotifDashboard']);

        Route::post('/', [NotificationController::class, 'getNotification']);
    }
);

// Ron
// Journal Voucher
Route::group(
    ['prefix' => 'accounts-payable'],
    function () {

        Route::group(
            ['prefix' => 'jv', 'middleware' => [AuditJvActions::class]],
            function () {

                Route::get('/cancellation-checks', [JVController::class, 'cancellationChecks']);
                Route::get('/alljv', [JVController::class, 'getAllJV']);
                Route::get('/accounts/{brcode}', [LibrariesCtrl::class, 'getJvAccounts']);
                Route::post('/extract-rrf', [JVController::class, 'extractRrf']);
                Route::post('/reverse-jv', [JVController::class, 'reverseJv']);
                Route::post('/transfer-expense', [JVController::class, 'transferExpense']);
                Route::post('/take-up-sharing', [JVController::class, 'takeUpSharing']);
                Route::post('/take-up-expense', [JVController::class, 'takeUpExpense']);
                Route::post('/reports/jv-print', [JVController::class, 'printJV']);
                Route::post('/reports/jvdetail-print', [JVController::class, 'printJvDetail']);
                Route::post('/reports/jvdvtransfer-print', [JVController::class, 'printJvDvTransfer']);
                Route::post('/reports/jvdvtransfersummary-print', [JVController::class, 'printJvDvTransferSummary']);
                Route::post('/reports/jvar', [JVController::class, 'printJvAr']);
                Route::post('/reports/jvar-print', [JVController::class, 'printJvAr']);
                Route::post('/save', [JVController::class, 'saveJvData']);
                Route::post('/fetch/{brcode}/{jvnumber}', [JVController::class, 'fetchJvData']);
                Route::post('fetch-detail', [JVController::class, 'fetchJvBodyDetails']);
                Route::post('/fetch-complete-jv-details', [JVController::class, 'fetchCompleteJvDetails']);
                Route::post('/fetch-ar-detail', [JVController::class, 'fetchJvArDetails']);
                Route::post('/fetch-complete-jv-ar-details', [JVController::class, 'fetchCompleteJvArDetails']);
                Route::put('/update/{brcode}/{jvnumber}', [JVController::class, 'updateJvData']);
                Route::post('/dv-preview', [JVController::class, 'getDVPreview']);
                Route::get('bank-accounts/{brcode}', [JVHelperCtrl::class, 'getBanks']);
                Route::post('save/detail', [JVController::class, 'saveJvDvBodyDetail']);
                Route::post('save/jvdvar', [JVController::class, 'saveJvDvAr']);
                Route::post('/check-jv-exists', [JVController::class, 'checkJvExists']);

                Route::post('/check-cutoff', [JVController::class, 'checkCutoffPostedAPI']);
                // Delete JV is disabled. Use Cancel for voiding JV transactions.
                // Route::post('/delete', [JVController::class, 'deleteJV']);
                Route::post('/cancel', [JVController::class, 'cancelJV']);
                Route::post('/unpost', [JVController::class, 'unpostJV']);
                Route::post('/postjv', [JVController::class, 'postJV']);
                Route::get('/approval-requests', [JvApprovalRequestController::class, 'index']);
                Route::post('/approval-requests', [JvApprovalRequestController::class, 'store']);
                Route::post('/approval-requests/{id}/approve', [JvApprovalRequestController::class, 'approve']);
                Route::post('/approval-requests/{id}/disapprove', [JvApprovalRequestController::class, 'disapprove']);
                // Route::post('/contract/{brcode}', [JVHelperCtrl::class, 'getContract']);

                Route::get('/default-signatories/{brcode}', [JVHelperCtrl::class, 'getDefaultSignatories']);
                Route::post('/default-signatories', [JVHelperCtrl::class, 'saveDefaultSignatories']);
                Route::get('/area/{brcode}', [JVHelperCtrl::class, 'getAreaName']);
            }
        );
    }
);

// Jp IAPS Report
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
                Route::post('print/RFVCRB', [IAPSPrintingCtrl::class, 'printCrb']);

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

                // Schedule Advances
                Route::post('print/SA', [IAPSPrintingCtrl::class, 'printScAdvances']);
                Route::post('print/advance1', [IAPSPrintingCtrl::class, 'printScAdvances1']);
                Route::post('print/advance2', [IAPSPrintingCtrl::class, 'printScAdvances2']);

                // Daily Collection Report
                Route::post('print/DCR', [IAPSPrintingCtrl::class, 'printDcr']);

                // JV Monitoring
                Route::post('print/JVM', [IAPSPrintingCtrl::class, 'jvmPrint']);

                // DV Monitoring
                Route::post('print/DVM', [IAPSPrintingCtrl::class, 'dvmPrint']);

                // DR SI Monitoring
                Route::post('print/DRSI', [IAPSPrintingCtrl::class, 'drsiPrinting']);

                // Debit Credit Memo
                Route::post('print/DMCM', [IAPSMiscPrintingCtrl::class, 'debitcreditMemoPrint']);

                // Input Tax
                Route::post('print/ITP', [IAPSMiscPrintingCtrl::class, 'printInputTax']);

                // WTAX

                Route::post('print/WTP', [IAPSMiscPrintingCtrl::class, 'printWTax']);

                // Route::post('extractInputTax', [IAPSReportsCtrl::class, 'intaxProoflist']);
                Route::post('extract/PCV', [IAPSExtractionCtrl::class, 'extractPcvReport']);

                Route::post('extract/RFRB', [IAPSExtractionCtrl::class, 'extractRrfReport']);
                Route::post('extract/RFVSum', [IAPSExtractionCtrl::class, 'extractRFV']);
                Route::post('extract/RFVCRB', [IAPSExtractionCtrl::class, 'extractRfvCd']);

                Route::post('extract/VRB', [IAPSExtractionCtrl::class, 'extractVRB']);
                Route::post('extract/VRB1', [IAPSExtractionCtrl::class, 'extractVrb1']);

                Route::post('extract/JVRB', [IAPSExtractionCtrl::class, 'extractJVRB']);
                Route::post('extract/JVRB1', [IAPSExtractionCtrl::class, 'extjvrb1']);

                Route::post('extract/CRB', [IAPSExtractionCtrl::class, 'extractCDR']);
                Route::post('extract/CRB2', [IAPSExtractionCtrl::class, 'extractcrb2']);
                Route::post('extract/CRB3', [IAPSExtractionCtrl::class, 'extractcrb3']);
                Route::post('extract/CRB4', [IAPSExtractionCtrl::class, 'extractCrb4']);

                Route::post('extract/SCD', [IAPSExtractionCtrl::class, 'extractSCD']);

                Route::post('extract/OC', [IAPSExtractionCtrl::class, 'extractCRB5']);

                Route::post('extract/CFR', [IAPSExtractionCtrl::class, 'extractCFR']);

                Route::post('extract/SA', [IAPSExtractionCtrl::class, 'extractScAdvances']);
                Route::post('extract/advances1', [IAPSExtractionCtrl::class, 'extractAdvances1']);
                Route::post('extract/advances2', [IAPSExtractionCtrl::class, 'extractAdvances2']);

                Route::post('extract/DCR', [IAPSExtractionCtrl::class, 'extractDcr']);
                Route::post('extract/JVM', [IAPSExtractionCtrl::class, 'extractJvm']);
                Route::post('extract/DVM', [IAPSExtractionCtrl::class, 'extractDvm']);
                Route::post('extract/DRSI', [IAPSExtractionCtrl::class, 'extractDrSi']);
                Route::post('extract/CFR', [IAPSExtractionCtrl::class, 'extractCFR']);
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
