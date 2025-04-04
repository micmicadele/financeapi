<?php

use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\Libraries\BranchController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;



Route::group(
    ['prefix' => 'branch'],
    function () {
        Route::get('/', [BranchController::class, 'getBranches']);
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
                Route::get('/all-employees', [LibrariesCtrl::class, 'getEmployees']);
                Route::get('/all-branches', [LibrariesCtrl::class, 'getBranches']);
                Route::get('/branches/{company}', [UsersController::class, 'getBranchAccess']);
            }
        );


        // others
    }
);
