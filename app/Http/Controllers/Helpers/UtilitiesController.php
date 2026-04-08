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

    // public function convertNumberToCurrency($num)
    // {
    //     // $wholenum = null;

    //     // // -- This allows function to convert also decimal point
    //     // if (str_contains($num, '.')) {
    //     //     $split = explode(".", $num);
    //     //     $centavos = $split[1] == 0 ? "." : ' and ' . NumberToWords::transformNumber('en', $split[1]) . ' centavos.';
    //     //     $wholenum = NumberToWords::transformNumber('en', $split[0]) . ' pesos' . $centavos;
    //     // }

    //     // return str_replace(['(', ')'], '', $wholenum ?? NumberToWords::transformNumber('en', floatval($num)) . ' pesos');
    // }


    public function padAMT($amt)
    {
        $BAD = "INVALID AMOUNT:'$amt'";
        $amt = rtrim($amt);

        if (strrpos($amt, ' ') or strrpos($amt, ',')) {
            echo "Invalid amount: '$amt'<br>";
            exit();
        }

        $rm_len = strlen($amt);
        if ($rm_len == 0) {
            return '0.00';
        }

        // Check for invalid characters in $amt
        $dot = 0;
        for ($i = 0; $i < $rm_len; $i++) {
            if (!(strrpos($amt, '-') == 0 or $amt[$i] == '.' or $amt[$i] >= 0 and $amt[$i] <= 9)) {
                return $BAD;
            }
            if ($amt[$i] == '.') {
                $dot++;
            }
        }

        if ($dot > 1) {
            return $BAD;
        }

        // Pad with zeros as necessary: .1 => 0.10 etc..
        $copy = $amt;
        $left = strtok($copy, '.');
        $right = strtok('.');

        // Handle inputs like ".10" and "10."
        if (($pos = strrpos($copy, '.')) and !$pos) {
            if (!$right) {
                $right = $left;
            }
            if (!$left) {
                $left = $right;
            }
        }

        // d( "left + right : $left + $right<br>");
        $lenr = strlen($right);
        $lenl = strlen($left);

        if ($lenr > 2) {
            return $BAD;
        }
        if ($lenl == 0) {
            $left = '0';
        }
        if ($lenr == 0) {
            $right = '00';
        }
        if ($lenr == 1) {
            $right .= '0';
        }
        if ($amt[0] == '.') {
            $amt = '0' . $amt;
        } else {
            $amt = $left . '.' . $right;
        }
        $pos_dot = strrpos($amt, '.');

        // if $amt = 34201.00:
        $dotdd = substr($amt, $pos_dot); // .00 and
        $no_commas = substr($amt, 0, $pos_dot); // 34201
        $with_commas = '';
        $pos = strlen($no_commas);
        $cdigit = 0; // count digit

        if ($pos > 3) {
            while ($pos > 0) {
                $pos--;
                $cdigit++;
                if ($cdigit == 3 and $pos) {
                    $cdigit = 0;
                    $with_commas = ',' . substr($no_commas, $pos, 3) . $with_commas;
                }
            }
            $with_commas = $with_commas . $dotdd;
            if ($cdigit) {
                $with_commas = substr($amt, 0, $cdigit) . $with_commas;
            }
        } else {
            $with_commas = $no_commas . $dotdd;
        }
        return $with_commas;
    }

    // Accepts 3-character length string amount and convert it
    public function words($amount, $order = '', $and = '')
    {
        $word = '';
        $N1 = (array) ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE'];
        $N2 = (array) ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
        $Nt = (array) [
            'TEN',
            'ELEVEN',
            'TWELVE',
            'THIRTEEN',
            'FOURTEEN',
            'FIFTEEN',
            'SIXTEEN',
            'SEVENTEEN',
            'EIGHTEEN',
            'NINETEEN',
        ];

        if (strlen($amount) != 3) {
            $amount = str_pad($amount, 3, '0', STR_PAD_LEFT);
        }
        $a = $amount[0];
        $b = $amount[1];
        $c = $amount[2];

        if ($a != 0) {
            $word .= $N1[$a] . ' HUNDRED';
        }

        if ($and and ($b or $c)) {
            $word .= $word ? ' ' : '';
            $word .= 'AND';
        }

        if ($b > 1) {
            $word .= ($word ? ' ' : '') . $N2[$b];
            $word .= ($word ? ' ' : '') . $N1[$c];
        } elseif ($b == 1) {
            $word .= ($word ? ' ' : '') . $Nt[$c];
        } elseif ($b == 0) {
            if ($c != 0) {
                $word .= ($word ? ' ' : '') . $N1[$c];
            }
        }
        return $word . ($word ? $order : '');
    }

    public function convertNumberToCurrency($amount)
    {
        $part = '';
        $CENTS = '';

        $POWER = (array) ['', 'THOUSAND', 'MILLION', 'BILLION'];

        // $amount should be the amount, with no commas
        $withcomma = $this->padAMT($amount);

        // $withcomma must look like 3,204.00, padAMT() must ensure this.
        $len = strlen($withcomma);
        assert($len);

        // 999,999,999,999.00 max: BILLION (18)
        // 999,999,999.00 max: MILLION (14)

        if ($len > 18) {
            return $withcomma;
        }

        $c = 0;
        for ($i = 0; $i < $len; $i++) {
            if ($withcomma[$i] == ',' or $withcomma[$i] == '.') {
                $c++;
            }
        }

        $triples_count = $c - 1;
        $comma = strtok($withcomma, '.');
        $cent = strtok('.');
        $triples = strtok($comma, ',');

        while ($triples) {
            $c--;
            if ($c == 0 and $cent == '00' and $len > 5) {
                // len > strlen('23.00')
                $part = $part . $this->words($triples, ' ' . $POWER[$c] . '', 'AND');
            } else {
                $part = $part . $this->words($triples, ' ' . $POWER[$c] . ' ');
            }
            $triples = strtok(',');
        }

        $part = rtrim($part);
        $part = ucwords(strtolower($part));
        if ($CENTS = $this->words($cent)) {
            return $part .= ($part ? ' Pesos and ' : '') . number_format($cent) . '/100';
        } else {
            return $part .= $part ? ' Pesos' : '';
        }
    }

    public function arrayFixer($codes)
    {
        if ($codes instanceof \Illuminate\Support\Collection) {
            $codes = $codes->toArray();
        }

        // Now it's ALWAYS an array from here on
        $items = [];
        $withholding = [];
        $vouchersPayable = [];

        foreach ($codes as $row) {
            $type = strtoupper(trim($row['acctname']));
            $normalized = preg_replace('/\s+/', ' ', $type);

            if (str_contains($normalized, 'VOUCHERS PAYABLE')) {
                $vouchersPayable[] = $row;
            } elseif (str_contains($normalized, 'WITHHOLDING TAX PAYABLE')) {
                $withholding[] = $row;
            } else {
                $items[] = $row;
            }
        }

        return array_merge($items, $withholding, $vouchersPayable);
    }
}
