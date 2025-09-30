<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SJLot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UtilitiesCtrl extends Controller
{
    public function fetchDateDetails($date_from, $date_to)
    {
        $details = (object) [
            'date1' => date("m/d/Y", strtotime($date_from)),
            'date2' => date("m/d/Y", strtotime($date_to)),
            'beg_month' => date("m/d/Y", strtotime(date("m", strtotime($date_from)) . "/1/" . date("Y", strtotime($date_from)))),
            'end_month' => date("m/t/Y", strtotime($date_from)),
            'month' => date("F Y", strtotime($date_from)),
            'year' => date('Y', strtotime($date_from)),
        ];

        return $details;
    }

    public function checkSJHead(object $details, $branch_code)
    {
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->first();

        if (empty($sjhead)) {

            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }
    public function checkSJHeadEpi(object $details, $branch_code)
    {

        $sjhead = SalesJournalHead::join('fin_tbl_sjlot as b', 'fin_tbl_sjhead.uid', '=', 'b.headuid')
            ->join('fin_tbl_areagpr as c', 'c.areaid', '=', 'b.areaid')
            ->where('c.bookcode', $branch_code)
            ->whereBetween('fin_tbl_sjhead.contdate', [$details->date1, $details->date2])
            ->where('fin_tbl_sjhead.epi', 1)
            ->take(1)
            ->first();

        if (empty($sjhead)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }

    public function checkSJLot(object $details, $branch_code)
    {

        $sjhead = SalesJournalHead::where('brcode', '<>', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();


        $areagpr = areaGPR::where('brcode', '<>', $branch_code)
            ->where('bookcode', $branch_code)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        $chunkSize = 2000;
        $chunks = array_chunk($sjhead, $chunkSize);
        $results = collect();

        foreach ($chunks as $chunk) {

            $sjLot = SalesJournalLot::whereIn('headuid', $chunk)
                ->whereIn('areaid', $areagpr)
                ->get();

            $results = $results->merge($sjLot);

            if ($sjLot) {

                return response()->json($sjLot);
            }
        }

        return response()->json(['message' => "NOTICE: No data found!"], 400);
    }

    public function hasValue($arr, $key, $input)
    {
        // Check if array has value of
        return count(array_filter($arr, function ($obj) use ($key, $input) {
            $value = is_array($obj) ? ($obj[$key] ?? null) : (is_object($obj) ? ($obj->$key ?? null) : null);
            return $value == $input;
        })) > 0;
    }

    public function mergeObjects(...$arrays)
    {
        $merged = [];

        foreach ($arrays as $arr) {
            foreach ($arr as $obj) {
                $data = (array) $obj;

                foreach ($data as $key => $value) {
                    if (!empty($value)) {
                        $merged[$key] = $value;
                    } elseif (!array_key_exists($key, $merged)) {
                        $merged[$key] = null;
                    }
                }
            }
        }

        return (object) $merged;
    }
}
