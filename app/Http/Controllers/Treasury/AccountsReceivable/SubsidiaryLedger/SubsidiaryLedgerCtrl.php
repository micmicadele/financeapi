<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\SubsidiaryLedger;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SubsidiaryLedgerCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        set_time_limit(0);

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

        $contract_details = explode('-', trim($request->contract_number));

        if (!isset($contract_details[1])) {
            return response()->json(['message' => "Invalid Contract Number format, please use 'Branch Code-Number' format."], 422);
        }


        $check_branch_code = substr($request->contract_number, 0, 3);

        if ((int) strlen($check_branch_code) != 3) {
            return response()->json(["message" => "Invalid Branch code format, please double check and try again."], 422);
        }

        if ((int) strlen($contract_details[1])  != 7) {
            return response()->json(["message" => "Invalid contract number format, please double check and try again."], 422);
        }

        $params = (object) [
            'branch_code' => ($contract_details[0]),
            'contract_number' => $contract_details[0] . '-' . (str_pad((int)$contract_details[1], 7, '0', STR_PAD_LEFT)),
        ];

        try {
            $data = $this->extractLedger($params);

            if (empty($data['head'])) {
                return response()->json(['message' => 'No data found on contract number - ' . $params->contract_number], 404);
            }

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsReceivable.SL.SL',
                ['data' => $data]
            )->setPaper('letter', 'landscape');

            return $pdf->stream('subsidiary_ledger_' . $contract_details[1] . '.pdf');
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function extractLedger(object $params)
    {
        $database = $params->branch_code == '018' ? 'IARS' : 'IARS_' . $params->branch_code;

        $ledger = DB::connection('tfinance')
            ->table($database . '.dbo.tSlHead')
            ->selectRaw("lbBranch.BusName, lbBranch.Company, tSlHead.ContractDate, tSlHead.FirstDueDate, tSlHead.ClientName, tSlHead.Address, CONCAT(rtrim(tPNPA.Landline),' ',rtrim(tPNPA.Mobile)) as contactno, NoOfInst, PayMode, tSlHead.InterestRate, Discount, NatureOfSale, tSlHead.ContractPrice, tSlHead.PCF, tSlHead.LLP, tSlHead.DpAmount, Mi, TransSale, NIB, ChangeEffect, LastDueDate, DeferAmount, DeferBalance, DeferMI, tPNPA.cancelled, tPNPA.canceldate, tPNPA.ContractNumber")
            ->leftJoin($database . '.dbo.tPNPA', 'tPNPA.ContractNumber', '=', 'tSlHead.ContractNumber')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tPNPA.BrCode')
            ->where('tSlHead.ContractNumber', $params->contract_number)
            ->first();

        $trivantage = DB::connection('tfinance')
            ->table($database . '.dbo.tTrivPlan')
            ->selectRaw('TrivCoc')
            ->where('ContractNumber', $params->contract_number)
            ->first();


        $lots = DB::connection('tfinance')
            ->table($database . '.dbo.tSlLots')
            ->selectRaw("LotType, LotArea, LotClass, LotSect, LotBlk, Lots, PaidLots, CoNumber, IoNumber")
            ->where('ContractNumber', $params->contract_number)
            ->get();


        $ledger_body = DB::connection('tfinance')
            ->table($database . '.dbo.tSlBody')
            ->selectRaw("
        RefDate,
        RefDoc,
        RefNumber,
        MiMonth,
        InstNo,
        CashInBank,
        Mi,
        ContRecLot,
        ContRecPlan,
        IntIncLot,
        IntIncPlan,
        OB,
        AcctCode,
        Debit,
        Credit,
        InsurancePrem,
        RunBalTriv,
        OBTriv
    ")
            ->where('ContractNumber', $params->contract_number)
            ->orderBy('RefDate')
            ->get()
            ->map(function ($body) {

                $refDate = str_replace(
                    [':AM', ':PM'],
                    '',
                    $body->RefDate
                );

                $body->RefDate = date('Y-m-d', strtotime($refDate));

                if ($body->RefDate <= '1970-01-01') {
                    $body->RefDate = '';
                }

                return $body;
            });

        return ['head' => $ledger, 'triv' => $trivantage, 'lots' => $lots, 'body' => $ledger_body];
    }
}
