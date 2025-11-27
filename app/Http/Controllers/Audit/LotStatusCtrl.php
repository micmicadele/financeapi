<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\UtilitiesController;
use Exception;
use Illuminate\Http\Request;

class LotStatusCtrl extends Controller
{
    public function getLot($brcode)
    {
        set_time_limit(0);
        try {
            $lots = [];
            $utility = new UtilitiesController;
            $lots = $utility->getBranchServer($brcode, "tlots")
                ->selectRaw("tlots.LotId as 'Lot ID', tlots.CoNumber as 'Co Number', tlots.ContractNumber as 'Contract Number', CASE WHEN tlots.ContractNumber is null OR tlots.ContractNumber = '' THEN '' ELSE tslhead.ClientName END as 'Client Name', lbBranchlotarea.AreaName as 'Area Name', tlots.LotType as 'Lot Type', tlots.LotClass as 'Lot Class', tlots.SectId as Section, tlots.Blk, tlots.LotStart as 'Lot Start', tlots.LotEnd as 'Lot End', tlots.cStat as Remarks")
                ->leftJoin("lbbranchlotarea", "tlots.areaid", "=", "lbbranchlotarea.areaid")
                ->leftJoin("tslhead", "tlots.contractnumber", "=", "tslhead.contractnumber")
                ->orderBy("lbbranchlotarea.AreaName")
                ->get();

            if (count($lots) <= 0) return response()->json(["message" => "Data not found!", "status" => "401"]);

            return response()->json(["message" => "Data found!", "lots" => $utility->trimArray($lots), "status" => "201"]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }
}
