<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CollectionForecastCtrl extends Controller
{
    //
    public function print($params)
    {
        $decoded_params = json_decode($params);

        $final_array = [];

        $today = date('Y-m-d');
        $currentYear = date("Y");

        $utils = (object) [
            'brcode' => $decoded_params->brcode ?? null, // Handle potential missing property
            'cutoffdate' => $decoded_params->cutoffdate ?? null, // Handle potential missing property
            'today_last_year' => date("Y-m-d", strtotime('-1 year', strtotime($today))),
            'date1' => "$currentYear-12-01", // December 1st of the current year
            'date2' => "$currentYear-12-31", // December 31st of the current year
        ];

        $check_data = DB::connection($utils->brcode)
            ->table('tArMaster')
            ->select('ContractNumber')
            ->whereYear('DueDate', $utils->cutoffdate)
            ->distinct('ContractNumber')
            ->orderBy('ContractNumber')
            ->get();

        if (count($check_data) == 0) {
            return response()->json(['message' => 'No data found.'], 400);
        }

        foreach ($check_data as $receivables) {
            $contract_number = $receivables->ContractNumber;

            $coll_sched = DB::connection($utils->brcode)
                ->table('tCollSched')
                ->selectRaw("Buyer, (InstAmt) as pastdue")
                ->whereBetween('CollSchedDate', [$utils->date1, $utils->date2])
                ->where('ContNumber', $contract_number)
                ->orderBy('CollSchedDate', 'desc')
                ->first();

            $disclient = $coll_sched->Buyer ? $coll_sched->Buyer :  '-';
            $arrclient = explode('[', $disclient);
            $client = trim($arrclient[0]);
            $pastdue = $coll_sched->pastdue ? (float) $coll_sched->pastdue :  '-';

            $data = [
                'contract_number' => $contract_number,
                'client' => $client,
                'pastdue' => $pastdue,
                '1' => 0,
                '2' => 0,
                '3' => 0,
                '4' => 0,
                '5' => 0,
                '6' => 0,
                '7' => 0,
                '8' => 0,
                '9' => 0,
                '10' => 0,
                '11' => 0,
                '12' => 0,
                'total' => 0,
            ];

            $accounts_receivable = DB::connection($utils->brcode)
                ->table('tArMaster')
                ->selectRaw("MONTH(DueDate) as month, MI")
                ->where('ContractNumber', $contract_number)
                ->whereYear('DueDate', $utils->cutoffdate)
                ->orderBy('DueDate')
                ->get();

            foreach ($accounts_receivable as $ar) {
                $month = (int) $ar->month;
                $mi = (float) $ar->MI;

                $data[$month] = $mi;
                $data['total'] += $mi;
            }

            if ($disclient != '-') {
                $final_array[] = $data;
            }
        }

        return response()->json($final_array);
    }
}
