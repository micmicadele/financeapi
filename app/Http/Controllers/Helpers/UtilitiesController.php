<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UtilitiesController extends Controller
{
    public function checkDatabaseConnection($brcode)
    {
        try {
            // Test the primary connection
            DB::connection($brcode)
                ->table('users')
                ->getPdo();
            return response()->json(['status' => 1, 'message' => 'Primary connection successful']);
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            try {
                DB::connection('tfinance')
                    ->table('users')
                    ->getPdo();
                return response()->json(['status' => 2, 'message' => 'Switched to fallback connection (Head Office)']);
            } catch (\Exception $e) {
                Log::error('Fallback connection also failed: ' . $e->getMessage());
                return response()->json(['status' => 3, 'message' => 'Both connections failed']);
            }
        }
    }
}
