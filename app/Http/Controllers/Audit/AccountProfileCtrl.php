<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\UtilitiesController;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use function Laravel\Prompts\select;

class AccountProfileCtrl extends Controller
{
    public function getAccounts($brcode)
    {
        set_time_limit(0);
        $accounts = [];
        $utility = new UtilitiesController;
        try {
            $initial_query = $utility->getBranchServer($brcode, "tarmaster")->where("balance", ">", 0);

            $sub_query = (clone $initial_query)->selectRaw("distinct ContractNumber");
            $contracts = $utility->getBranchServer($brcode, table: "tslhead")
                ->selectRaw("tslhead.ClientName, tslhead.Address, tslhead.Mi, tpnpa.Cancelled, MIN(tslhead.ContractNumber) as ContractNumber")
                ->leftJoin("tpnpa", "tslhead.ContractNumber", "=", "tpnpa.ContractNumber")
                ->whereIn("tslhead.ContractNumber", $sub_query)
                ->where("tpnpa.Cancelled", 0)
                ->groupBy(["tslhead.ClientName", "tslhead.Address", "tslhead.Mi", "tpnpa.Cancelled"])
                ->get();

            if (count($contracts) < 0) return response()->json(["message" => "Data not found!", "status" => "401"]);

            foreach ($contracts as $contract) {
                $ledgerbody = $utility->getBranchServer($brcode, "tslbody")
                    ->where("ContractNumber", $contract->ContractNumber)
                    ->whereRaw("LEN(mimonth)>3")
                    ->whereNot("refnumber", "beg. bal.")
                    ->orderByDesc("uniqueid")->first();

                if (!$ledgerbody) continue;

                $balance = (clone $initial_query)->where("ContractNumber", $contract->ContractNumber)->count();

                if (str_contains($ledgerbody->MiMonth, "[")) continue;
                if ($balance <= 0 && $ledgerbody->RunBal <= 0) continue;

                $lot = $utility->getBranchServer($brcode, "tlots")
                    ->selectRaw("lbBranchLotArea.areaname, tlots.*")
                    ->leftJoin("lbBranchLotArea", "tlots.areaid", "=", "lbBranchlotarea.areaid")
                    ->where("tlots.ContractNumber", $contract->ContractNumber)
                    ->first();

                array_push($accounts, (object) [
                    "Client Name" => $utility->trimOrNull($contract->ClientName),
                    "Address" => $utility->trimOrNull($contract->Address),
                    "Contract Number" => $contract->ContractNumber,
                    "Area Name" => $utility->trimOrNull($lot->areaname),
                    "Lot Class" => $utility->trimOrNull($lot->LotClass),
                    "Lot Type" => $utility->trimOrNull($lot->LotType),
                    "Section" => $utility->trimOrNull($lot->SectId),
                    "Blk" => $utility->trimOrNull($lot->Blk),
                    "Lots" => trim($lot->LotStart) . " - " . trim($lot->LotEnd),
                    "Arrears" => number_format($ledgerbody->RunBal, 2, '.', ','),
                    "Area Status" => $balance > 6 ? "DELINQUENT" : ($ledgerbody->RunBal == 0 ? "Fully Paid" : "Active"),
                    "OR Number" => $ledgerbody->RefNumber ?? "",
                    "OR Date" => Carbon::parse($ledgerbody->RefDate)->format("F d, Y"),
                    "OR Amount" => $utility->trimOrNull($ledgerbody->CashInBank),
                    "MI Month" => $utility->trimOrNull($ledgerbody->MiMonth),
                    "Inst No" => $utility->trimOrNull($ledgerbody->InstNo),
                    "Monthly Installment" => $utility->trimOrNull($contract->Mi)
                ]);
            }
            return response()->json(["message" => "Data found!", "accounts" => $accounts, "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }
}
