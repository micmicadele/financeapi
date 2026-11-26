<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Throwable;
use PDO;

class DBConfigCtrl extends Controller
{
    public function checkDatabaseConnection(Model $Model)
    {
        $model = new $Model();

        try {
            // Test the primary connection
            DB::connection($model->getConnectionName())->getPdo();
            return true;
        } catch (Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());

            try {
                // Switch to the fallback connection
                $model->setConnection('tfinance');
                DB::connection($model->getConnectionName())->getPdo();
                return true;
            } catch (Exception $e) {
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
        } catch (Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getIsolatedConnection(string $branch_code)
    {
        $host = '';

        $branch_details = LBBranch::select()
            ->where('BrCode', $branch_code)
            ->first();

        if (empty($branch_details) || !$branch_details?->ipadd) {
            return response()->json(['message' => 'Could not connect to selected branch, please double check and try again'], 500);
        }

        $host = $branch_details->ipadd;

        $baseConfig = config('database.connections.tfinance');

        config([
            'database.connections.isolated_session' => array_merge($baseConfig, [
                'host' => $host,
                'database' => $branch_code == '018' ? 'IARS' : ('IARS_' . $branch_code),
                'options' => array_merge(
                    $baseConfig['options'] ?? [],
                    [
                        PDO::ATTR_TIMEOUT => 3,
                    ]
                ),
            ]),
        ]);

        try {
            DB::purge('isolated_session');

            $connection = DB::connection('isolated_session');

            $connection->getPdo();

            return $connection;
        } catch (Throwable $e) {
            logger()->warning(
                "Unable to connect to SQL Server host {$host}. Using local connection.",
                [
                    'error' => $e->getMessage(),
                ]
            );

            DB::purge('isolated_session');

            return DB::connection('tfinance');
        }
    }

    public function getBranchIsolatedConnection(string $branch_code)
    {
        $host = '';

        $branch_details = LBBranch::select()
            ->where('BrCode', $branch_code)
            ->first();

        if (empty($branch_details) || !$branch_details?->ipadd) {
            return response()->json(['message' => 'Could not connect to selected branch, please double check and try again'], 500);
        }

        $host = $branch_details->ipadd;

        $baseConfig = config('database.connections.tfinance');

        config([
            'database.connections.isolated_session' => array_merge($baseConfig, [
                'host' => $host,
                'database' => $branch_code == '018' ? 'IARS' : ('IARS_' . $branch_code),
                'options' => array_merge(
                    $baseConfig['options'] ?? [],
                    [
                        PDO::ATTR_TIMEOUT => 3,
                    ]
                ),
            ]),
        ]);

        try {
            DB::purge('isolated_session');

            $connection = DB::connection('isolated_session');

            $connection->getPdo();

            return $connection;
        } catch (Throwable $e) {
            logger()->warning(
                "Unable to connect to SQL Server host {$host}. Using local connection.",
                [
                    'error' => $e->getMessage(),
                ]
            );

            DB::purge('isolated_session');

            $baseConfig = config('database.connections.tfinance');

            config([
                'database.connections.branch_local' => array_merge($baseConfig, [
                    'host' => env('PROD_HOST'),
                    'database' => $branch_code == '018' ? 'IARS' : ('IARS_' . $branch_code),
                    'options' => array_merge(
                        $baseConfig['options'] ?? [],
                        [
                            PDO::ATTR_TIMEOUT => 3,
                        ]
                    ),
                ]),
            ]);

            DB::purge('branch_local');

            $connection = DB::connection('branch_local');

            $connection->getPdo();

            return $connection;
        }
    }
}
