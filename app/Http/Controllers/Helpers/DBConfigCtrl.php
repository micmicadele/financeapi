<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DBConfigCtrl extends Controller
{
    public function checkDatabaseConnection(Model $Model)
    {
        $model = new $Model();

        try {
            // Test the primary connection
            DB::connection($model->getConnectionName())->getPdo();
            return true;
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());

            try {
                // Switch to the fallback connection
                $model->setConnection('tfinance');
                DB::connection($model->getConnectionName())->getPdo();
                return true;
            } catch (\Exception $e) {
                Log::error('Fallback connection also failed: ' . $e->getMessage());
                return false;
            }
        }
    }

    public function checkConnectionOfServer()
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            DB::connection('kia')->getPdo();
            DB::connection('kia')->table('users')->count();
            return true;
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return false;
        }
    }
}
