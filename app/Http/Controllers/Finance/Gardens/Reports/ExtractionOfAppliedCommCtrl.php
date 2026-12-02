<?php

namespace App\Http\Controllers\Finance\Gardens\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DBConfigCtrl;
use App\Models\Finance\Gardens\AppliedCommission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ExtractionOfAppliedCommCtrl extends Controller
{
    //
    protected $db_helper;

    public function __construct()
    {
        $this->db_helper = new DBConfigCtrl();
    }
    public function extractAppliedComm(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'branch_code' => 'required',
                'start_period' => 'required',
                'end_period' => 'required'
            ],
            [
                'branch_code.required' => 'Please select a branch!',
                'start_period.required' => 'Please complete date period!',
                'end_period.required' => 'Please complete date period!',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        //check if can connect to database before proceeding
        $connection = $this->db_helper->getBranchIsolatedConnection($request->branch_code);

        DB::connection($connection->getName())->beginTransaction();

        $params = (object) [
            'branch_code' => $request->branch_code,
            'start_period' => $request->start_period,
            'end_period' => $request->end_period,
            'connection' => $connection->getName(),
        ];


        //fetch
        $check_if_extracted = AppliedCommission::where('brcode', $request->branch_code)
            ->where('wtax', '>', 0)
            ->whereBetween(DB::raw('CAST(cadate as date)'), [$request->start_period, $request->end_period])
            ->orderBy('contractnumber', 'desc')
            ->orderBy('ordinal', 'desc')
            ->get();

        if (count($check_if_extracted)) {
            return response()->json($check_if_extracted);
        }

        try {
            //extract initial commission
            $this->gatherAppliedComm($params);

            //extract bonus commission
            $this->gatherBonusAppliedComm($params);

            //fetch
            $data = AppliedCommission::where('brcode', $request->branch_code)
                ->where('wtax', '>', 0)
                ->whereBetween(DB::raw('CAST(cadate as date)'), [$request->start_period, $request->end_period])
                ->orderBy('contractnumber', 'desc')
                ->orderBy('ordinal', 'desc')
                ->get();

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function saveAppliedCommission(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'branch_code' => 'required',
                'start_period' => 'required',
                'end_period' => 'required',
                'details.*' => 'required',
            ],
            [
                'branch_code.required' => 'Please select a branch!',
                'start_period.required' => 'Please complete date period!',
                'end_period.required' => 'Please complete date period!',
                'details.*.required' => 'No data submitted, please check and try again.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        DB::connection('tfinance')->beginTransaction();

        try {

            $this->saveCommission($request->details);

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Successfully saved applied commission data!'], 200);
        } catch (QueryException $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function saveCommission($data)
    {
        foreach ($data as $comm) {
            $commission = AppliedCommission::find($comm['uid']);

            if (empty($commission)) {
                continue;
            }

            $commission->update(
                [
                    'tin' => $comm['tin'],
                    'gross' => round($comm['gross'], 2),
                    'wtax' => round($comm['wtax'], 2),
                    'net' => round($comm['net'], 2),
                    'taxcode' => $comm['taxcode'],
                    'taxrate' => $comm['taxrate'],
                ]
            );
        }
    }

    private function gatherAppliedComm(object $params)
    {
        $connection = $params->connection;

        $data = DB::connection($connection)
            ->table('tCommApplied')
            ->selectRaw("tCommStatement.ContractNum, tCommApplied.UniqueId, tCommApplied.BrCode, tCommApplied.CaNumber, tCommApplied.CaDate, tCommApplied.CsNumber, tCommApplied.AgentCode, tCommApplied.GrossComm, tCommApplied.Wtax, tCommApplied.NetComm, tCommApplied.ChkAmount, tCommApplied.Remarks, tAgentsProfile.TIN, tAgentsProfile.FirstName, tAgentsProfile.MiddleName, tAgentsProfile.LastName, tAgentsProfile.levelid")
            ->leftJoin('tAgentsProfile', 'tCommApplied.AgentCode', 'tAgentsProfile.AgentCode')
            ->leftJoin('tCommStatement', 'tCommApplied.CsNumber', 'tCommStatement.CsNumber')
            ->where('tCommApplied.NetComm', '>', 0)
            ->whereBetween(DB::raw("CAST(tCommApplied.CaDate as date)"), [$params->start_period, $params->end_period])
            ->orderBy('tCommApplied.CaDate')
            ->orderBy('tCommApplied.CaNumber')
            ->get();

        foreach ($data as $item) {
            $gross = round((float) $item->GrossComm, 2);
            $wtax = round((float) $item->Wtax, 2);
            $net = round((float) $item->NetComm, 2);

            $taxcode = 'WI140';

            $rate = round($wtax / $gross, 4);

            if ($rate > 0.02 && $rate < .1) {
                $taxrate = 0.05;
                $taxcode = "WI139";
            } else if ($rate == 0.02) {
                $taxrate = 0.02;
                $taxcode = "WI120";
            } else {
                $taxrate = 0.1;
            }

            //get ar book code
            $contract_list = DB::connection($connection)
                ->table('tContractList')
                ->selectRaw('BookCode')
                ->where('ContractNumber', $item->ContractNum)
                ->first();

            $details = (object) [
                'contract_number' => $item->ContractNum,
                'date' => date('Y-m-d', strtotime(str_replace([":AM", ":PM"], '', $item->CaDate))),
                'AR_branch_code' => $contract_list ? $contract_list->BookCode : $params->branch_code,
                'branch_code' => $params->branch_code,
                'LevelID' => intval($item->levelid),
                'TIN' => str_replace("-", "", trim($item->TIN)),
                'FirstName' => str_replace('.', '', trim($item->FirstName)),
                'MiddleName' => str_replace('.', '', trim($item->MiddleName)),
                'LastName' => str_replace('.', '', trim($item->LastName)),
                'Gross' => $gross,
                'Wtax' => $wtax,
                'Net' => $net,
                'taxcode' => $taxcode,
                'taxrate' => $taxrate,
            ];

            $is_dup = $this->checkIfDuplicate($details);

            if ($is_dup) {
                continue;
            }

            $this->saveCommissionData($details);
        }
    }

    private function gatherBonusAppliedComm(object $params)
    {
        $connection = $params->connection;

        $data = DB::connection($connection)
            ->table('tBonusCommApplied')
            ->selectRaw("tBonusCommStatement.ContractNum, tBonusCommApplied.UniqueId, tBonusCommApplied.BrCode, tBonusCommApplied.CaNumber, tBonusCommApplied.CaDate, tBonusCommApplied.CsNumber, tBonusCommApplied.AgentCode, tBonusCommApplied.GrossComm, tBonusCommApplied.Wtax, tBonusCommApplied.NetComm, tBonusCommApplied.ChkAmount, tBonusCommApplied.Remarks, tAgentsProfile.TIN, tAgentsProfile.FirstName, tAgentsProfile.MiddleName, tAgentsProfile.LastName, tAgentsProfile.levelid")
            ->leftJoin('tAgentsProfile', 'tBonusCommApplied.AgentCode', 'tAgentsProfile.AgentCode')
            ->leftJoin('tBonusCommStatement', 'tBonusCommApplied.CsNumber', 'tBonusCommStatement.CsNumber')
            ->where('tBonusCommApplied.NetComm', '>', 0)
            ->whereBetween(DB::raw("CAST(tBonusCommApplied.CaDate as date)"), [$params->start_period, $params->end_period])
            ->orderBy('tBonusCommApplied.CaDate')
            ->orderBy('tBonusCommApplied.CaNumber')
            ->get();

        foreach ($data as $item) {
            $gross = round((float) $item->GrossComm, 2);
            $wtax = round((float) $item->Wtax, 2);
            $net = round((float) $item->NetComm, 2);

            $taxcode = 'WI140';

            $rate = round($wtax / $gross, 4);

            if ($rate >= 0.02 && $rate < .1) {
                $taxrate = 0.05;
            } else {
                $taxrate = 0.1;
            }

            //get ar book code
            $contract_list = DB::connection($connection)
                ->table('tContractList')
                ->selectRaw('BookCode')
                ->where('ContractNumber', $item->ContractNum)
                ->first();

            $details = (object) [
                'contract_number' => $item->ContractNum,
                'date' => date('Y-m-d', strtotime(str_replace([":AM", ":PM"], '', $item->CaDate))),
                'AR_branch_code' => $contract_list ? $contract_list->BookCode : $params->branch_code,
                'branch_code' => $params->branch_code,
                'LevelID' => intval($item->levelid),
                'TIN' => str_replace("-", "", trim($item->TIN)),
                'FirstName' => str_replace('.', '', trim($item->FirstName)),
                'MiddleName' => str_replace('.', '', trim($item->MiddleName)),
                'LastName' => str_replace('.', '', trim($item->LastName)),
                'Gross' => $gross,
                'Wtax' => $wtax,
                'Net' => $net,
                'taxcode' => $taxcode,
                'taxrate' => $taxrate,
            ];

            $is_dup = $this->checkIfDuplicate($details);

            if ($is_dup) {
                continue;
            }

            $this->saveCommissionData($details);
        }
    }

    private function saveCommissionData(object $params)
    {
        AppliedCommission::create([
            'brcode' => $params->branch_code,
            'bookcode' => $params->AR_branch_code,
            'contractnumber' => $params->contract_number,
            'cadate' => $params->date,
            'tin' => $params->TIN,
            'firstname' => $params->FirstName,
            'middlename' => $params->MiddleName,
            'lastname' => $params->LastName,
            'suffix' => '',
            'gross' => $params->Gross,
            'wtax' => $params->Wtax,
            'taxcode' => $params->taxcode,
            'taxrate' => $params->taxrate,
            'net' => $params->Net,
            'ordinal' => $params->LevelID
        ]);
    }

    private function checkIfDuplicate(object $params)
    {
        $is_existing = false;

        $data = AppliedCommission::where('bookcode', $params->AR_branch_code)
            ->where('contractnumber', $params->contract_number)
            ->whereDate('cadate', $params->date)
            ->where('ordinal', $params->LevelID)
            ->exists();

        if ($data) {
            $is_existing = true;
        }

        return $is_existing;
    }
}
