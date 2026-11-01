<?php

namespace App\Services\Finance\AccountsReceivable\CRM;

use App\Models\Finance\CancelContract;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\CRM;
use App\Models\Finance\CRJHead;
use App\Models\Finance\RecallContract;
use App\Models\Finance\SJHead;
use Illuminate\Support\Facades\DB;

class CRMPostingService
{
    public function recallContract(string $brcode, string $contractNo, string $dateFrom, string $dateTo): array
    {
        $arrcn     = explode("-", $contractNo);
        $arrbrcode = $arrcn[0] ?? '';
        $arrcontract = $arrcn[1] ?? '';

        if (strlen($arrbrcode) != 3) {
            return ['success' => false, 'message' => "Invalid contract number format!"];
        }
        if (strlen($arrcontract) != 7) {
            return ['success' => false, 'message' => "Invalid contract number format!"];
        }

        $crjHead = CRJHead::select('contractnumber')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$dateFrom, $dateTo])
            ->get();

        if (count($crjHead) <= 0) {
            return ['success' => false, 'message' => "Contract number {$contractNo} not found on CRJ!"];
        }

        $check = CRM::select('Posted')
            ->where('BookCode', $brcode)
            ->where('DateFrom', $dateFrom)
            ->where('Posted', 1)
            ->first();

        if ($check) {
            return ['success' => false, 'message' => "CRM Record previously posted!"];
        }

        $recall = RecallContract::where('BrCode', $brcode)
            ->where('ContNumber', $contractNo)
            ->whereDate('RecallDate', $dateFrom)
            ->first();

        if ($recall) {
            return ['success' => false, 'message' => "Contract number {$contractNo} already exist!"];
        }

        $insert = RecallContract::create([
            'BrCode'      => $brcode,
            'RecallDate'  => $dateFrom,
            'ContNumber'  => $contractNo,
        ]);

        if ($insert) {
            return ['success' => true, 'message' => "Contract number {$contractNo} Successfully Added!"];
        }

        return ['success' => false, 'message' => "Failed to add recall contract."];
    }

    public function postContract(string $brcode, string $dateFrom, string $dateTo): array
    {
        $datex         = date("m/Y", strtotime($dateFrom));
        $datey         = date("m/Y", strtotime($dateTo));
        $previousdate1 = date('Y-m-d', strtotime('-1 month', strtotime($dateFrom)));

        if ($datex != $datey) {
            return ['success' => false, 'message' => "Invalid date range!"];
        }

        $previous = CRM::where('BookCode', $brcode)
            ->where('Posted', 1)
            ->whereDate('DateFrom', $previousdate1)
            ->first();

        if (!$previous) {
            if (!($brcode == '200' && $previousdate1 <= '2020-02-01')) {
                $count = CRM::select('BrCode')->where('BookCode', $brcode)->get();
                if (count($count) > 0) {
                    return ['success' => false, 'message' => "Previous month not yet posted!"];
                }
            }
        }

        $check = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', $dateFrom)
            ->whereDate('DateTo', $dateTo)
            ->first();

        if (!$check) {
            return ['success' => false, 'message' => "No existing record, please extract crm first!"];
        }

        $posted = $check->Posted ? intval($check->Posted) : 0;
        if ($posted > 0) {
            return ['success' => false, 'message' => "Record previously posted!"];
        }

        $head = CRJHead::where('BookCode', $brcode)
            ->whereBetween('ordate', [$dateFrom, $dateTo])
            ->where('Posted', 1)
            ->first();

        if (!$head) {
            return ['success' => false, 'message' => "Cash Receipts Journal not yet posted!"];
        }

        $sjHead = SJHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$dateFrom, $dateTo])
            ->where('posted', 1)
            ->first();

        if (!$sjHead) {
            return ['success' => false, 'message' => "Sales Journal not yet posted!"];
        }

        ContractRecord::where('brcode', $brcode)->whereDate('cutoffdate', $dateFrom)->delete();

        $update = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', $dateFrom)
            ->whereDate('DateTo', $dateTo)
            ->update(['Posted' => 1]);

        if ($update) {
            return ['success' => true, 'message' => "Record Posted Successfully!"];
        }

        return ['success' => false, 'message' => "Post operation failed."];
    }

    public function unpostContract(string $brcode, string $dateFrom, string $dateTo): array
    {
        try {
            DB::transaction(function () use ($dateFrom, $dateTo, $brcode) {
                CRM::where('BookCode', $brcode)
                    ->whereDate('DateFrom', '>=', $dateFrom)
                    ->update(['posted' => 0]);

                CRM::where('BookCode', $brcode)
                    ->whereDate('DateTo', '>', $dateTo)
                    ->delete();

                ContractRecord::where('brcode', $brcode)
                    ->whereDate('cutoffdate', '>=', $dateFrom)
                    ->delete();
            });

            return ['success' => true, 'message' => "Branch code {$brcode} from {$dateFrom} to {$dateTo} successfully unposted!"];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function cancelContract(string $brcode, string $contractNo, string $dateFrom, string $dateTo): array
    {
        $posted = CRM::where("BrCode", $brcode)
            ->whereDate('DateFrom', $dateFrom)
            ->where('Posted', 1)
            ->first();

        if ($posted) {
            return ['success' => false, 'message' => "CRM Record previously posted!"];
        }

        $canceled = CancelContract::select('contractnumber')
            ->where("brcode", $brcode)
            ->whereBetween('cancelDate', [$dateFrom, $dateTo])
            ->first();

        if ($canceled) {
            return ['success' => false, 'message' => "Contract number {$contractNo} already tag as cancelled!"];
        }

        $crm = CRM::select('ContDate', 'EndBal', 'TrivEndBal', 'Others')
            ->where('BookCode', $brcode)
            ->where('ContNumber', $contractNo)
            ->whereDate('DateTo', '<', $dateTo)
            ->orderBy('UniqueId', 'desc')
            ->first();

        if (!$crm) {
            return ['success' => false, 'message' => "Contract number {$contractNo} not found."];
        }

        $contractDate = date("Y-m-d", strtotime($crm->ContDate));
        $contractYear = intval($crm->Others);

        $insert = CancelContract::create([
            'brcode'          => $brcode,
            'cancelDate'      => $dateTo,
            'ContractDate'    => $contractDate,
            'contractnumber'  => $contractNo,
            'ContractYear'    => $contractYear,
            'lot_bal'         => $crm->EndBal,
            'triv_bal'        => $crm->TrivEndBal,
        ]);

        if ($insert) {
            return ['success' => true, 'message' => "Contract number {$contractNo} Successfully Tagged as Cancelled!"];
        }

        return ['success' => false, 'message' => "Cancel operation failed."];
    }

    public function addContract(string $brcode, string $contractNo, string $dateFrom, string $dateTo, string $action): array
    {
        if ($action !== 'add') {
            return ['success' => false, 'message' => "Invalid action."];
        }

        $crj = CRJHead::select('contractnumber')
            ->where("brcode", $brcode)
            ->whereBetween('ordate', [$dateFrom, $dateTo])
            ->get();

        if (count($crj) <= 0) {
            return ['success' => false, 'message' => "Contract number {$contractNo} not found on CRJ!"];
        }

        $posted = CRM::where('bookcode', $brcode)
            ->whereDate('datefrom', $dateFrom)
            ->where('Posted', 1)
            ->first();

        if ($posted) {
            return ['success' => false, 'message' => "CRM Record previously posted!"];
        }

        $recall = RecallContract::select('ContNumber')
            ->where('bookcode', $brcode)
            ->whereDate('RecallDate', $dateFrom)
            ->first();

        if ($recall) {
            return ['success' => false, 'message' => "Contract number {$contractNo} already exist!"];
        }

        $insert = RecallContract::create([
            'BrCode'     => $brcode,
            'RecallDate' => $dateFrom,
            'ContNumber' => $contractNo,
        ]);

        if ($insert) {
            return ['success' => true, 'message' => "Contract number {$contractNo} Successfully Added!"];
        }

        return ['success' => false, 'message' => "already exist!"];
    }

    public function generalFunction(string $brcode, string $dateFrom, string $dateTo): array
    {
        try {
            CRM::where('bookcode', $brcode)
                ->where('datefrom', $dateFrom)
                ->where('dateto', $dateTo)
                ->where(function ($query) {
                    $query->whereNull('Others')->orWhere('Others', 0);
                })
                ->update(['Others' => \Illuminate\Support\Facades\DB::raw('YEAR(Contdate)')]);

            CRM::where('brcode', $brcode)
                ->whereRaw("CAST(DateFrom AS DATE) >= ?", [$dateFrom])
                ->whereRaw("CAST(DateTo AS DATE) <= ?", [$dateTo])
                ->where('BegBal', 0)->where('TrivBegBal', 0)->where('EpiBegBal', 0)
                ->where('CaBegBal', 0)->where('TrivCaBegBal', 0)->where('EpiCaBegBal', 0)
                ->where('ReBegBal', 0)->where('TrBegBal', 0)->where('UpBegBal', 0)->where('DwBegBal', 0)
                ->where('SJ', 0)->where('TrivSJ', 0)->where('EpiSJ', 0)
                ->where('CrjCs', 0)->where('TrivCs', 0)->where('EpiCs', 0)
                ->where('CrjDp', 0)->where('TrivDp', 0)->where('EpiDp', 0)
                ->where('CrjFp', 0)->where('TrivFp', 0)->where('EpiFp', 0)
                ->where('CrjInst', 0)->where('TrivInst', 0)->where('EpiInst', 0)
                ->where('AdjEntry', 0)->where('TrivAdj', 0)->where('EpiAdj', 0)
                ->where('CaBalAmt', 0)->where('TrivCaBalAmt', 0)->where('EpiCaBalAmt', 0)
                ->where('EndBal', 0)->where('TrivEndBal', 0)->where('EpiEndBal', 0)
                ->where('ContStatus', '')
                ->delete();

            $duplicates = CRM::select('BookCode', 'ContNumber', DB::raw('COUNT(*) AS doble'))
                ->where('brcode', $brcode)
                ->whereRaw("CAST(DateFrom AS DATE) >= ?", [$dateFrom])
                ->whereRaw("CAST(DateTo AS DATE) <= ?", [$dateTo])
                ->groupBy('BookCode', 'ContNumber')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $duplicate) {
                $cn  = trim($duplicate->ContNumber);
                $uid = intval(CRM::where('brcode', $brcode)
                    ->where('ContNumber', $cn)
                    ->whereRaw("CAST(DateFrom AS DATE) >= ?", [$dateFrom])
                    ->whereRaw("CAST(DateTo AS DATE) <= ?", [$dateTo])
                    ->orderBy('ContNumber')
                    ->orderBy('UniqueId')
                    ->value('UniqueId'));

                CRM::where('brcode', $brcode)
                    ->where('ContNumber', $cn)
                    ->where('UniqueId', '!=', $uid)
                    ->whereRaw("CAST(DateFrom AS DATE) >= ?", [$dateFrom])
                    ->whereRaw("CAST(DateTo AS DATE) <= ?", [$dateTo])
                    ->delete();
            }

            return ['success' => true, 'message' => "General function completed."];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
