<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class DVHelperCtrl extends Controller
{
    //

    public function getTaxPayers()
    {
        $data = TaxPayers::where('Individual', '<=', 1)
            ->where('status', '=', 0)
            ->orderBy('RegName', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function getAccounts($brcode)
    {
        $branch = LBBranch::select('BrLoc', 'company', 'mydb')
            ->where('BrCode', '=', $brcode)
            ->first();

        if (empty($branch)) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }


        $separator = $branch->company == 'KIA' || $branch->company == 'VENTURES' ? ' ' : ' - ';

        $br_split = explode($separator, $branch->BrLoc);
        $br_main = isset($br_split[1]) && ($branch->company != 'KIA') ? str_replace('.', '', trim($br_split[1])) : (($branch->company == 'KIA') ? str_replace('.', '', trim($br_split[0])) : '');

        $additional_queries = [
            'CONSTRUCTION' => "",
            'CREMATORY' => "acctname not like '%ECC - $br_main%' and acctname not like '%ECC $br_main%' and acctname not like '%CREMATORY - $br_main%' and acctname not like '%CREMATORY $br_main%'",
            'EGMPC' => "acctname not like '%EG - $br_main%' and acctname not like '%EGMPC - $br_main%' and acctname not like '%EGMPC $br_main%' and acctname not like '%EG $br_main%' and acctname not like '%ETERNAL GARDENS - $br_main%' and acctname not like '%ETERNAL GARDENS $br_main%'",
            'GARDEN PAWS' => "acctname not like '%Eternal Paw - $br_main%' and acctname not like '%Eternal Paw $br_main%'  and acctname not like '%GARDEN PAWS CORPORATION - $br_main%'  and acctname not like '%GARDEN PAWS CORPORATION $br_main%' and acctname not like '%PAW - $br_main%' and acctname not like '%PAW $br_main%'",
            'GARDEN SPRINGS' => "acctname not like '%Garden Springs - $br_main%' and acctname not like '%Garden Springs $br_main%' and acctname not like '%Springs - $br_main%' and acctname not like '%Springs $br_main%'",
            'KIA' => "acctname not like '%$br_main%'",
            'MORTUARY' => "acctname not like '%ECMC - $br_main%' and acctname not like '%ECMC $br_main%' and acctname not like '%MORTUARY - $br_main%' and acctname not like '%ECMC $br_main%' and acctname not like '%CHAPELS - $br_main%' and acctname not like '%CHAPELS $br_main%'",
            'VENTURES' => "acctname not like '%$br_main%'",
        ];

        $accounts = CentralCOA::select('acctcode', 'acctname')
            ->where('company', '=', $branch->company == 'EGMPC' ? 'GARDENS' : $branch->company)
            ->where(function ($query) use ($additional_queries, $branch) {
                if (isset($additional_queries[$branch->company])) {
                    $query->whereRaw($additional_queries[$branch->company]);
                }
            })
            ->orderBy('acctname', 'asc')
            ->get();

        return response()->json($accounts, 200);
    }
}
