<?php

use App\Http\Controllers\Helpers\LibrariesCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => '/utilities'],
    function () {
        Route::group(
            ['prefix' => '/libraries'],
            function () {
                Route::get('/fetch-tax-payers/search-{search}', [LibrariesCtrl::class, 'filterTaxPayers']);
                Route::get('/fetch-branches/{empid}/{company}', [LibrariesCtrl::class, 'getBranchAccess']);
                Route::get('/fetch-branch-details/{brcode}', [LibrariesCtrl::class, 'fetchBranchDetails']);
                Route::get('/fetch-taxpayer-details/{tin}', [LibrariesCtrl::class, 'fetchTaxPayerDetails']);
                Route::get('/fetch-accounts/{brcode}', [LibrariesCtrl::class, 'getAccounts']);
                Route::get('/fetch-all-taxpayers', [LibrariesCtrl::class, 'getTaxPayers']);
                Route::get('/fetch-all-branches', [LibrariesCtrl::class, 'getAllBranch']);
                Route::get('/fetch-employees', [LibrariesCtrl::class, 'getEmployees']);
            }
        );
    }
);
