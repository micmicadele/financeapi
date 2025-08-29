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
            $query = $utility->getBranchServer($brcode, "tlots")
                ->selectRaw("lbBranchlotarea.areaname, tlots.*")
                ->leftJoin("lbbranchlotarea", "tlots.areaid", "=", "lbbranchlotarea.areaid")
                ->orderBy("lbbranchlotarea.areaname")
                ->get();

            if (count($query) <= 0) return response()->json(["message" => "Data not found!", "status" => "401"]);

            foreach ($query as $lot) {
                array_push($lots, (object) [
                    "Lot ID" => $lot->LotId ?? "",
                    "Contact Number" => $lot->CoNumber ?? "",
                    "Contract Number" => $lot->ContractNumber ?? "",
                    "Client Name" => $this->getClientName($lot->ContractNumber, $brcode),
                    "Area Name" => $lot->areaname ?? "",
                    "Lot Type" => $lot->LotType ?? "",
                    "Lot Class" => $lot->LotClass ?? "",
                    "Section" => $lot->SectId ?? "",
                    "Blk" => $lot->Blk ?? "",
                    "Lot Start" => $lot->LotStart ?? "",
                    "Lot End" => $lot->LotEnd ?? "",
                    "Remarks" => $lot->cStat ?? ""
                ]);
            }
            return response()->json(["message" => "Data found!", "lots" => $lots, "status" => "201"]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }

    public function getClientName($contractnumber, $brcode)
    {
        if (!$contractnumber) return "";
        $utility = new UtilitiesController;
        $ledger = $utility->getBranchServer($brcode, "tslhead")
            ->select("ClientName")
            ->where("contractnumber", $contractnumber)
            ->first();
        return $ledger ? $ledger->ClientName : "";
    }
}
