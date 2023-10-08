<?php

use App\Http\Controllers\BankController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'user'],
    function () {
        Route::get('menu/{id}', [UsersController::class, 'getUserMenu']);
        Route::get('/{id}', [UsersController::class, 'getUserInfo']);
    }
);

Route::group(
    ['prefix' => 'bank'],
    function () {
        Route::post('/', [BankController::class, 'store']);
        Route::get('/', [BankController::class, 'getBanks']);
        Route::get('/{id}', [BankController::class, 'getBank']);
        Route::put('/{id}', [BankController::class, 'update']);
    }
);