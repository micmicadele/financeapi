<?php

use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\ForwardedBalanceCtrl;
use App\Http\Controllers\Finance\AccountsReceivable\AdvancesToOE\OutstandingBalanceCtrl;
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
        Route::group(
            ['prefix' => 'accounts-receivable/advances-to-oe'],
            function () {
                Route::get('/working-paper/{BrCode}/{acctcode}/{year}/{month}', [WorkingPaperCtrl::class, 'printWorkingPaper']);
                Route::get('/outstanding-balance/{BrCode}/{acctcode}/{year}/{month}', [OutstandingBalanceCtrl::class, 'printOutstandingBalance']);
                Route::get('/outstanding-balance-detailed/{empid}/{tin}/{BrCode}/{acctcode}/{month}', [OutstandingBalanceCtrl::class, 'printOutstandingDetailed']);
                Route::get('/forwarded-balance-per-emp/{combined}/{BrCode}/{acctcode}/{cutoff}', [ForwardedBalanceCtrl::class, 'printPerEmployeeForwarded']);
            }
        );
    }
);

Route::get('/', function () {
    return view('welcome');
});
