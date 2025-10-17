<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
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
            return response()->json([$brcode]);
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            try {
                DB::connection('tfinance')
                    ->table('users')
                    ->getPdo();
                return response()->json([$brcode]);
            } catch (\Exception $e) {
                Log::error('Fallback connection also failed: ' . $e->getMessage());
                return false;
            }
        }
    }
}
