<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\SubsidiaryLedger;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SubsidiaryLedgerCtrl extends Controller
{
    //

    public function extractData(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'contract_number' => 'required',
            ],
            [
                'contract_number' => 'Please indicate contract number!',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $contract_details = split('-', trim($request->contract_number));

        if (!isset($contract_details[1])) {
            return response()->json(['message' => "Invalid Contract Number format, please use 'Branch Code-Number' format."], 422);
        }

        $check_branch_code = substr($request->contract_number, 0, 3);

        if (strlen($check_branch_code) > 3) {
            return response()->json(["message" => "Invalid Branch code format, please double check and try again."], 422);
        }

        $params = (object) [
            'branch_code' => ($contract_details[0]),
            'contract_number' => $contract_details[0] . '-' . (str_pad((int)$contract_details[1], 8, '0')),
            'req_type' => $request->request_type,
        ];

        try {
            return $this->presentData($params);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function extractLedger(object $params)
    {
        $database = $params->branch_code == '018' ? 'IARS' : 'IARS_' . $params->branch_code;

        $ledger = DB::table($database . 'dbo.tSlHead')
            ->selectRaw("tSlHead.ContractDate, FirstDueDate, ClientName, Address, CONCAT(rtrim(Landline),' ',rtrim(Mobile)) as contactno, NoOfInst, PayMode, tSlHead.InterestRate, Discount, NatureOfSale, tSlHead.ContractPrice, tSlHead.PCF, tSlHead.LLP, tSlHead.DpAmount, Mi, TransSale, NIB, ChangeEffect, LastDueDate, DeferAmount, DeferBalance, DeferMI, tPNPA.cancelled, tPNPA.canceldate")
            ->leftJoin($database . 'dbo.tPNPA', 'tPNPA.ContractNumber', '=', 'tSlHead.ContractNumber')
            ->where('tSlHead.ContractNumber', $params->contract_number)
            ->first();

        if (empty($ledger)) {
            return response()->json(['message' => 'No data found on contract number - ' . $params->contract_number], 404);
        }

        $trivantage = DB::table($database . 'dbo.tTrivPlan')
            ->selectRaw('TrivCoc')
            ->where('ContractNumber', $params->contract_number)
            ->first();

        $lots = DB::table($database . 'dbo.tSlLots')
            ->selectRaw("LotType, LotArea, LotClass, LotSect, LotBlk, Lots, PaidLots, CoNumber, IoNumber")
            ->where('ContractNumber', $params->contract_number)
            ->get();

        $ledger_body = DB::table($database . 'dbo.tSlBody')
            ->selectRaw(" RefDate, RefDoc, RefNumber, MiMonth, InstNo, CashInBank, Mi, ContRecLot, ContRecPlan, IntIncLot, IntIncPlan, OB, AcctCode, Debit, Credit, InsurancePrem, RunBalTriv, OBTriv")
            ->where('ContractNumber', $params->contract_number)
            ->orderBy('refdate')
            ->map(function ($body) {

                $body['RefDate'] = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $body['RefDate'])));

                if ($body['RefDate'] <= '1970-01-01') {
                    $body['RefDate'] = '';
                }

                return $body;
            });

        return ['head' => $ledger, 'lots' => $lots, 'body' => $ledger_body];
    }

    private function presentData(object $params)
    {
        if ($params->req_type == 'extract') {
            return response()->json(['data' => $this->extractLedger($params)], 200);
        }

        return 'print';
    }
}
