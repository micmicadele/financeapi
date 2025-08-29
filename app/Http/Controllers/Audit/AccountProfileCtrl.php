<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\UtilitiesController;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;

class AccountProfileCtrl extends Controller
{
    public function getLedger($brcode, $contractnumber)
    {
        try {
            $utility = new UtilitiesController;
            $head = $utility->getBranchServer($brcode, table: "tslhead")
                ->selectRaw("tslhead.ClientName, tslhead.Address, tslhead.Mi, tpnpa.Cancelled")
                ->leftJoin("tpnpa", "tslhead.ContractNumber", "=", "tpnpa.ContractNumber")
                ->where("tslhead.ContractNumber", $contractnumber)
                ->first();
            $body = $utility->getBranchServer($brcode, "tslbody")->where("ContractNumber", $contractnumber)->whereRaw("LEN(mimonth)>3")->whereNot("refnumber", "beg. bal.")->orderByDesc("uniqueid")->first();

            return ["head" => $head, "body" => $body];
        } catch (Exception $e) {
            throw $e;
        }
    }
    public function getAccounts($brcode)
    {
        set_time_limit(0);
        $accounts = [];
        $utility = new UtilitiesController;
        try {
            $initial_query = $utility->getBranchServer($brcode, "tarmaster")->where("balance", ">", 0);

            $contracts = (clone $initial_query)->selectRaw("distinct ContractNumber")->get();
            if (count($contracts) < 0) return response()->json(["message" => "Data not found!", "status" => "401"]);

            foreach ($contracts as $contract) {
                if (!$contract->ContractNumber) continue;
                ["head" => $ledgerhead, "body" => $ledgerbody] = $this->getLedger($brcode, $contract->ContractNumber);

                if (!$ledgerhead || !$ledgerbody) continue;
                if ($ledgerhead->Cancelled > 0) continue;

                $balance = (clone $initial_query)->where("ContractNumber", $contract->ContractNumber)->count();

                if (str_contains($ledgerbody->MiMonth, "[")) continue;
                if ($balance <= 0 && $ledgerbody->RunBal <= 0) continue;

                $lot = $utility->getBranchServer($brcode, "tlots")
                    ->selectRaw("lbBranchLotArea.areaname, tlots.*")
                    ->leftJoin("lbBranchLotArea", "tlots.areaid", "=", "lbBranchlotarea.areaid")
                    ->where("tlots.ContractNumber", $contract->ContractNumber)
                    ->first();

                array_push($accounts, (object) [
                    "Client Name" => $ledgerhead->ClientName ?? "",
                    "Address" => $ledgerhead->Address ?? "",
                    "Contract Number" => $contract->ContractNumber,
                    "Area Name" => $lot->areaname ?? "",
                    "Lot Class" => $lot->LotClass ?? "",
                    "Lot Type" => $lot->LotType ?? "",
                    "Section" => $lot->SectId ?? "",
                    "Blk" => $lot->Blk ?? "",
                    "Lots" => trim($lot->LotStart) . " - " . trim($lot->LotEnd),
                    "Arrears" => number_format($ledgerbody->RunBal, 2, '.', ','),
                    "Area Status" => $balance > 6 ? "DELINQUENT" : ($ledgerbody->RunBal == 0 ? "Fully Paid" : "Active"),
                    "OR Number" => $ledgerbody->RefNumber ?? "",
                    "OR Date" => Carbon::parse($ledgerbody->RefDate)->format("F d, Y"),
                    "OR Amount" => $ledgerbody->CashInBank ?? "",
                    "MI Month" => $ledgerbody->MiMonth ?? "",
                    "Inst No" => $ledgerbody->InstNo ?? "",
                    "Monthly Installment" => $ledgerhead->Mi ?? ""
                ]);
            }
            return response()->json(["message" => "Data found!", "accounts" => $accounts, "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }
}
