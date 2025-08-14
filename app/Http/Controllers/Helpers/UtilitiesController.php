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

    public function numberToWords($number)
    {
        $ones = [
            '',
            'One',
            'Two',
            'Three',
            'Four',
            'Five',
            'Six',
            'Seven',
            'Eight',
            'Nine',
            'Ten',
            'Eleven',
            'Twelve',
            'Thirteen',
            'Fourteen',
            'Fifteen',
            'Sixteen',
            'Seventeen',
            'Eighteen',
            'Nineteen'
        ];

        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $thousands = ['', 'Thousand', 'Million', 'Billion'];

        $words = '';
        $i = 0;

        while ($number > 0) {
            $chunk = $number % 1000;

            if ($chunk > 0) {
                $words = $this->convertCurrency($chunk, $ones, $tens) . ' ' . $thousands[$i] . ' ' . $words;
            }

            $number = intdiv($number, 1000);
            $i++;
        }

        return trim(preg_replace('/\s+/', ' ', $words));
    }

    public function convertCurrency($number, $ones, $tens)
    {
        $words = '';

        if ($number >= 100) {
            $words .= $ones[intdiv($number, 100)] . ' Hundred ';
            $number %= 100;
        }

        if ($number > 0) {
            if ($number < 20) {
                $words .= $ones[$number];
            } else {
                $words .= $tens[intdiv($number, 10)];
                if ($number % 10 > 0) {
                    $words .= '-' . $ones[$number % 10];
                }
            }
        }

        return trim($words);
    }


    public function multi_str_replace($options, $replace, $subject)
    {
        $str = trim($subject);
        foreach ($options as $index => $obj) {
            $str = str_replace($obj, $replace[$index], $str);
        }
        return $str;
    }
}
