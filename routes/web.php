<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\WorkingPaperCtrl;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::group(
    ['prefix' => 'printing-forms'],
    function () {
        Route::get('working-paper', [WorkingPaperCtrl::class, 'print']);
    }
);

Route::get('/', function () {
    return view('welcome');
});
