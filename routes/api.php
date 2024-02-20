<?php

use App\Http\Controllers\Treasury\Libraries\BranchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__ . "/treasury_api.php";
require __DIR__ . "/finance_accounting_api.php";

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
 */

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(
    ['prefix' => 'branch'],
    function () {
        Route::get('/', [BranchController::class, 'getBranches']);
    }
);
