<?php

use App\Http\Controllers\Finance\Libraries\COAListCtrl;
use App\Http\Controllers\Finance\Libraries\GPRDevCostCtrl;
use App\Http\Controllers\Treasury\Libraries\TaxPayersCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;


Route::group(
    ['prefix' => 'menu'],
    function () {
        Route::get('/branch-access/{EmpID}/{company}', [UsersController::class, 'getAccountantAccess']);
        Route::post('/user', [UsersController::class, 'UACShow']);
        Route::post('/user/save', [UsersController::class, 'saveMenu']);
        Route::get('/user/granted-by/{empid}/{program}/{company}', [UsersController::class, 'getGrantedBy']);
    }
);


Route::group(
    ['prefix' => 'utilities'],
    function () {
        //libraries
        Route::group(
            ['prefix' => '/libraries'],
            function () {
                Route::get('/find-account/{account_code}', [LibrariesCtrl::class, 'getAccountDetails']);
                Route::get('/find-employee/{empid}', [LibrariesCtrl::class, 'getAccountDetails']);
                Route::get('/find-branch/{br_code}', [LibrariesCtrl::class, 'getBranchDetails']);
                Route::get('/branches/{company}', [UsersController::class, 'getBranchAccess']);
                Route::get('/all-employees', [LibrariesCtrl::class, 'getEmployees']);
                Route::get('/all-kia-employees', [LibrariesCtrl::class, 'getKiaEmployees']);
                Route::get('/all-ventures-employees', [LibrariesCtrl::class, 'getVenturesEmployees']);
                Route::get('/employee/{empid}', [LibrariesCtrl::class, 'getEmployeeById']);
                Route::get('/all-companies', [LibrariesCtrl::class, "getOptions"]);
                Route::get('/all-branch', [LibrariesCtrl::class, "getAllBranch"]);
                Route::get('/all-payto', [LibrariesCtrl::class, "getPayTo"]);
                Route::get('/all-coa', [LibrariesCtrl::class, 'getCOA']);

                //coa
                Route::group(
                    ['prefix' => '/chart-of-accounts'],
                    function () {
                        Route::post('/print-coa-list', [COAListCtrl::class, 'printCOAList']);
                        Route::post('/save-coa', [COAListCtrl::class, 'saveNewAccount']);
                        Route::post('/all-coa', [COAListCtrl::class, 'getBranchAccounts']);
                    }
                );

                //gpr
                Route::group(
                    ['prefix' => '/gpr-dev-cost'],
                    function () {
                        Route::post('/fetch-area-details', [GPRDevCostCtrl::class, 'fetchAreaGPRDetails']);
                        Route::post('/fetch-areas', [GPRDevCostCtrl::class, 'fetchAreas']);
                        Route::post('/remove', [GPRDevCostCtrl::class, 'removeGPRDetails']);
                        Route::post('/save', [GPRDevCostCtrl::class, 'saveGPRDetails']);
                        Route::post('/all', [GPRDevCostCtrl::class, 'fetchAreaGPR']);
                    }
                );

                //taxpayer
                Route::group(
                    ['prefix' => '/taxpayer'],
                    function () {
                        Route::post('/fetch-taxpayer', [TaxPayersCtrl::class, 'fetchTaxPayerDetails']);
                        Route::post('/change-status', [TaxPayersCtrl::class, 'tagTaxPayerStatus']);
                        Route::post('/save', [TaxPayersCtrl::class, 'saveTaxPayerDetails']);
                        Route::get('/all', [TaxPayersCtrl::class, 'showAllTaxPayers']);
                    }
                );
            }
        );
        // others
    }
);
