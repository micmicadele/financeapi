<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use NumberToWords\NumberToWords;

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

    public function getBranchServer(string $brcode, string $table, string $db = "")
    {
        try {
            $library = new LibrariesCtrl;
            $branch = $library->getBranchDetails($brcode);

            $ip = $branch->ipadd;
            $dbName = $db != "" ? $db : "IARS_" . $brcode;
            $dbName = $dbName != "" && $brcode == "018" ? "IARS" : $dbName;

            // Create dynamic DB connection
            config([
                'database.connections.dynamic_mysql' => [
                    'driver' => 'sqlsrv',
                    'host' => $ip,
                    'port' => '1433',
                    'database' => $dbName,
                    'username' => "sa",
                    'password' => "morpheus",
                    'charset' => 'utf8',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'encrypt' => true,
                    'trust_server_certificate' => true,
                    'options' => [
                        'TrustServerCertificate' => true,
                        'Encrypt' => true,
                        'LoginTimeout' => 5,   // this is the correct way for sqlsrv
                    ],
                ],
            ]);

            // Use that connection
            return DB::connection('dynamic_mysql')->table($table);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function trimArray($arr)
    {
        return $arr->map(function ($row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $row->$key = trim($value);
                }
            }
            return $row;
        });
    }

    public function trimOrNull($str)
    {
        return $str ? trim($str) : '';
    }

    public function resultChecker($result)
    {

        if ($result != null) {
            if (is_object($result)) {
                if (!empty(get_object_vars($result))) {
                    return response()->json($result);
                } elseif (count($result) > 0) {
                    // If $result is an array and it's not empty, you can return it here.
                    return response()->json($result);
                } else {
                    return response()->json(["message" => "No Record Found"], 400);
                }
            }
        }
        // If $result is null, an empty array, or an empty object, return "No Record Found."
        return response()->json(["message" => "No Record Found"], 400);
    }

    public function multi_str_replace($options, $replace, $subject)
    {
        $str = trim($subject);
        foreach ($options as $index => $obj) {
            $str = str_replace($obj, $replace[$index], $str);
        }
        return $str;
    }

    public function convertNumberToCurrency($num)
    {
        $wholenum = null;

        // -- This allows function to convert also decimal point
        if (str_contains($num, '.')) {
            $split = explode(".", $num);
            $centavos = $split[1] == 0 ? "." : ' and ' . NumberToWords::transformNumber('en', $split[1]) . ' centavos.';
            $wholenum = NumberToWords::transformNumber('en', $split[0]) . ' pesos' . $centavos;
        }

        return str_replace(['(', ')'], '', $wholenum ?? NumberToWords::transformNumber('en', floatval($num)) . ' pesos');
    }
}
