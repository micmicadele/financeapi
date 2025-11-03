<?php

use App\Http\Controllers\Helpers\UtilitiesController;
use App\Http\Controllers\Treasury\Libraries\BranchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__ . "/treasury_api.php";
require __DIR__ . "/libraries_routes.php";
require __DIR__ . "/finance_accounting_api.php";
require __DIR__ . "/util_api.php";
require __DIR__ . "/audit_routes.php";
require __DIR__ . "/events_api.php";

//check utilities controller for database connection check
Route::get('/check-active-connection/{brcode}', [UtilitiesController::class, 'checkDatabaseConnection']);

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

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });
