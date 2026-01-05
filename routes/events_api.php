<?php

use App\Http\Controllers\Events\EventController;
use Illuminate\Support\Facades\Route;

Route::group(["prefix" => "event"], function () {
    Route::post("/bank-update", [EventController::class, "bankUpdateEvent"]);
    Route::post("/notification", [EventController::class, "notificationEvent"]);
});
