<?php

use App\Http\Controllers\Finance\Gardens\AccountsPayable\RFVCtrl;
use App\Http\Controllers\Finance\Gardens\DebitCreditMemo\MemoEntryCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\DV\CheckPrepController;
use App\Http\Controllers\Treasury\AccountsPayable\RFV\AdvancesLiquidationCtrl;
use App\Http\Controllers\Treasury\AccountsPayable\RFV\RFVController;
use App\Http\Controllers\Treasury\CheckController;
use App\Http\Controllers\Treasury\DepositsController;
use App\Http\Controllers\Treasury\Libraries\BankController;
use App\Http\Controllers\Treasury\Libraries\BankLibraryController;
use App\Http\Controllers\Treasury\Libraries\ApproversController;
use App\Http\Controllers\Treasury\NotificationController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVController;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVHelperCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'user'],
    function () {
        Route::get('/dashboard/info', [UsersController::class, "getDashboard"]);
        Route::get('treasury/all ', [UsersController::class, "getAllUsers"]);
        Route::get('/branch-access/{EmpID}', [UsersController::class, 'getBranches']);
        Route::get('menu/{id}/{system}', [UsersController::class, 'getUserMenu']);
        Route::get('/menu/{system}', [UsersController::class, "getMenu"]);
        Route::get('/menu-access/{empid}/{system}', [UsersController::class, "getMenuAccess"]);
        Route::get('/{id}', [UsersController::class, 'getUserInfo']);
        Route::post('/menu', [UsersController::class, "saveUserMenu"]);
    }
);

Route::group(['prefix' => 'treasury'], function () {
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
            Route::get('/dv/{brcode}/{dvnumber}', [CheckPrepController::class, "getDvDetails"]);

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
            ['prefix' => 'jv'],
            function () {

                Route::get('/alljv', [JVController::class, 'getAllJV']);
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
                Route::put('/update/{brcode}/{jvnumber}', [JVController::class, 'updateJvData']);
                Route::post('/dv-preview', [JVController::class, 'getDVPreview']);
                Route::get('bank-accounts/{brcode}', [JVHelperCtrl::class, 'getBanks']);
                Route::post('save/detail', [JVController::class, 'saveJvDvBodyDetail']);
                Route::post('save/jvdvar', [JVController::class, 'saveJvDvAr']);
                Route::post('/check-jv-exists', [JVController::class, 'checkJvExists']);

                Route::post('/check-cutoff', [JVController::class, 'checkCutoffPostedAPI']);
                Route::post('/delete', [JVController::class, 'deleteJV']);
                Route::post('/cancel', [JVController::class, 'cancelJV']);
                Route::post('/unpost', [JVController::class, 'unpostJV']);
                Route::post('/postjv', [JVController::class, 'postJV']);
                // Route::post('/contract/{brcode}', [JVHelperCtrl::class, 'getContract']);

                Route::get('/default-signatories/{brcode}', [JVHelperCtrl::class, 'getDefaultSignatories']);
                Route::post('/default-signatories', [JVHelperCtrl::class, 'saveDefaultSignatories']);
            }
        );
    }
);
