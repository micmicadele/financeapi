<?php

use App\Http\Controllers\Audit\AccountProfileCtrl;
use App\Http\Controllers\Audit\LotStatusCtrl;
use Illuminate\Support\Facades\Route;

Route::group(["prefix" => "audit"], function () {
    Route::get("/lot-status/{brcode}", [LotStatusCtrl::class, "getLot"]);
    Route::get("/account-profile/{brcode}/{duedate}", [AccountProfileCtrl::class, "getAccountStatus"]);
});
