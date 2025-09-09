<?php

use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\Libraries\BranchController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;


Route::group(
    ['prefix' => 'menu'],
    function () {
        Route::get('/branch-access/{EmpID}/{company}', [UsersController::class, 'getAccountantAccess']);
        Route::get('/branches-treasury/{EmpID}', [UsersController::class, 'getBranchTreasury']);
        Route::post('/user', [UsersController::class, 'UACShow']);
        Route::post('/user/save', [UsersController::class, 'saveMenu']);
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
                Route::get('/all-branch', [LibrariesCtrl::class, "getAllBranch"]);
                Route::get('/all-coa', [LibrariesCtrl::class, 'getCOA']);
            }
        );
        // others
    }
);
