<?php

namespace App\Services\Finance\AccountsReceivable\CRM;

use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Enterprise\PNPA as EnterprisePNPA;
use App\Models\Enterprise\SlBody as EnterpriseSlBody;
use App\Models\Finance\CRM;
use App\Models\Finance\CRJHead;
use Barryvdh\DomPDF\Facade\Pdf;

class CRMPrintService
{
    public function printCRM(array $params)
    {
        $header = $this->getPrintHeader($params);
        $data   = $this->getPrintData($params);

        if (count($data["myarray"]) <= 0) {
            return response(["message" => "No data found!"], 400);
        }

        return PDF::loadView($header["route"], [...$data, "header" => $header, "footer_remarks" => ""])
            ->setPaper('folio', $header["page_format"])
            ->stream($header["pdf_name"]);
    }

    private function getPrintHeader(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to, "type" => $type] = $params;
        $libraries = new LibrariesCtrl();
        $base_route = "Finance.Gardens.PrintingForms.CRM";
        $from = date("MY", strtotime($date_from));
        $details = ["pdf_name" => "", "title" => "", "route" => "", "page_format" => ""];

        switch ($type) {
            case "crm-expn":
                $details = ["pdf_name" => "CRM_SUMMARY_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - EXPANSION", "route" => "{$base_route}.CRMExpn.crm-expn", "page_format" => "landscape"];
                break;
            case "crm-epi":
                $details = ["pdf_name" => "CRM_EPI_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - EPI", "route" => "{$base_route}.CRMEPI.crm-epi", "page_format" => "landscape"];
                break;
            case "crm-print-1":
            case "crm-print-5":
                $details = ["pdf_name" => "CRM_LOT_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - LOT", "route" => "{$base_route}.CRMPrint1.crm-print-1", "page_format" => "landscape"];
                break;
            case "crm-print-2":
            case "crm-print-6":
                $details = ["pdf_name" => "CRM_PLAN_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - PLAN", "route" => "{$base_route}.CRMPrint2.crm-print-2", "page_format" => "landscape"];
                break;
            case "crm-print-3":
            case "crm-print-7":
                $details = ["pdf_name" => "CRM_SUMMARY_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - SUMMARY", "route" => "{$base_route}.CRMPrint3.crm-print-3", "page_format" => "landscape"];
                break;
            case "crm-print-4":
            case "crm-print-8":
                $details = ["pdf_name" => "CRM_CHECKER_{$from}.pdf", "title" => "CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER", "route" => "{$base_route}.CRMPrint4.crm-print-4", "page_format" => "portrait"];
                break;
        }

        return array_merge([
            "branch_details"   => $libraries->getBranchDetails($brcode),
            "period_covered"   => "Period from " . date("F j, Y", strtotime($date_from)) . " to " . date("F j, Y", strtotime($date_to)),
            "employee_details" => $libraries->getEmployee($params['empid'])->getData(),
        ], $details);
    }

    private function getPrintData(array $params): array
    {
        $type = $params['type'] ?? '';
        return match ($type) {
            "crm-expn"                      => $this->getCRMExpansion($params),
            "crm-epi"                       => $this->getCRMEpi($params),
            "crm-print-1", "crm-print-5"   => $this->getCRMLot($params),
            "crm-print-2", "crm-print-6"   => $this->getCRMPlan($params),
            "crm-print-3", "crm-print-7"   => $this->getCRMSummary($params),
            "crm-print-4", "crm-print-8"   => $this->getCRMChecker($params),
            default                         => ["myarray" => []],
        };
    }

    public function getCRMSummary(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;

        $initial_query = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', '<=', $date_from)
            ->whereDate('DateTo', '>=', $date_to);

        $area = (clone $initial_query)
            ->selectRaw("RTRIM(BrCode) as BrCode, Type='LOT', RTRIM(AreaName) as ContactGroup, SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "AreaName")->orderBy("AreaName")->get();

        $year = (clone $initial_query)
            ->selectRaw("RTRIM(BrCode) as BrCode, RTRIM(Others) as ContactGroup, Type='LOT', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "Others")->orderBy("Others")->get();

        $combine = (clone $initial_query)
            ->selectRaw("RTRIM(BrCode) as BrCode, RTRIM(AreaName) as ContactGroup, RTRIM(Others) as Others, Type='LOT', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "AreaName", "Others")->orderBy("Others")->orderBy("AreaName")->get();

        $total_query = (clone $initial_query)->groupBy("BrCode");

        $total_lot  = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL LOT', Type='', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal, SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ, SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry, SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")->first();
        $total_plan = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL PLAN', Type='', SUM(TrivBegBal) as BegBal, SUM(TrivCaBegBal) as CaBegBal, ReBegBal=0, TrBegBal=0, UpBegBal=0, DwBegBal=0,SUM(TrivSJ) as SJ, SUM(TrivCs) as CrjCs,SUM(TrivFp) as CrjFp,SUM(TrivDp) as CrjDp,SUM(TrivInst) as CrjInst,SUM(TrivAdj) as AdjEntry, SUM(TrivCaBalAmt) as CaBalAmt,SUM(TrivEndBal) as EndBal")->first();
        $total_epi  = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL EPI', Type='', SUM(EpiBegBal) as BegBal, SUM(EpiCaBegBal) as CaBegBal, ReBegBal=0, TrBegBal=0, UpBegBal=0, DwBegBal=0,SUM(EpiSJ) as SJ, SUM(EpiCs) as CrjCs,SUM(EpiFp) as CrjFp,SUM(EpiDp) as CrjDp,SUM(EpiInst) as CrjInst,SUM(EpiAdj) as AdjEntry, SUM(EpiCaBalAmt) as CaBalAmt,SUM(EpiEndBal) as EndBal")->first();
        $grand_total = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='GRAND TOTAL', Type='',
            SUM(BegBal) + SUM(TrivBegBal) + SUM(EpiBegBal) as BegBal,
            SUM(CaBegBal) + SUM(TrivCaBegBal) + SUM(EpiCaBegBal) as CaBegBal,
            ReBegBal=0, TrBegBal=0, UpBegBal=0, DwBegBal=0,
            SUM(SJ) + SUM(TrivSJ) + SUM(EpiSJ) as SJ,
            SUM(CrjCs) + SUM(TrivCs) + SUM(EpiCs) as CrjCs,
            SUM(CrjFp) + SUM(TrivFp) + SUM(EpiFp) as CrjFp,
            SUM(CrjDp) + SUM(TrivDp) + SUM(EpiDp) as CrjDp,
            SUM(CrjInst) + SUM(TrivInst) + SUM(EpiInst) as CrjInst,
            SUM(AdjEntry) + SUM(TrivAdj) + SUM(EpiAdj) as AdjEntry,
            SUM(CaBalAmt) + SUM(TrivCaBalAmt) + SUM(EpiCaBalAmt) as CaBalAmt,
            SUM(EndBal) + SUM(TrivEndBal) + SUM(EpiEndBal) as EndBal")->first();

        return ["area" => $area, "myarray" => $combine, "year" => $year, "total" => [$total_lot, $total_plan, $total_epi, $grand_total]];
    }

    public function getCRMChecker(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;

        $is_balance = true;
        $from = str_replace('-', '/', $date_from);
        $to   = str_replace('-', '/', $date_to);
        $paytypes = ['cash', 'fp', 'dp', 'installment'];

        $contracts = CRJHead::select('fin_tbl_crjhead.contractnumber as cn')
            ->join('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->join('tcrm', 'fin_tbl_crjhead.contractnumber', '=', 'tcrm.contnumber')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereIn('fin_tbl_crjlot_detail.paytype', ['cash', 'fp', 'dp', 'installment'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->where(function ($query) use ($brcode, $from) {
                $query->whereNull('tcrm.contnumber')
                    ->orWhere('tcrm.bookcode', '!=', $brcode)
                    ->orWhere('tcrm.DateFrom', '!=', $from);
            })
            ->distinct()->orderBy('fin_tbl_crjhead.contractnumber')->get();

        $list = [];
        if (count($contracts) > 0) $list = $this->computeChecker(["info" => $contracts, "list" => $list, "brcode" => $brcode, "from" => $from, "to" => $to]);

        $crm = CRM::select('ContNumber as cn', 'EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
            ->where('BookCode', $brcode)->whereDate('DateFrom', '>=', $from)->whereDate('DateTo', '<=', $to)
            ->where('ContStatus', '!=', 'Cancelled')->orderBy('ContNumber')->distinct()->get();

        if (count($crm) > 0) $list = $this->computeChecker(["info" => $crm, "list" => $list, "brcode" => $brcode, "from" => $from, "to" => $to]);

        if (count($list) <= 0) return ["myarray" => []];

        $runbal     = collect($list)->sum('RunBal');
        $runbaltriv = collect($list)->sum('RunBalTriv');
        $endbal     = collect($list)->sum('EndBal');
        $trivendbal = collect($list)->sum('TrivEndBal');
        $lot        = collect($list)->sum('difflot');
        $plan       = collect($list)->sum('diffplan');

        if (($lot + $plan) == 0) $is_balance = false;

        $totalcrj = 0;
        foreach ($paytypes as $paytype) {
            $totalcrj += $this->getCrjPayments(["brcode" => $brcode, "from" => $from, "to" => $to, "paytype" => $paytype]);
        }

        $initial_crm = CRM::whereDate('DateFrom', '>=', $from)->whereDate('DateTo', '<=', $to);

        $result    = (clone $initial_crm)->where('BookCode', $brcode)->selectRaw('SUM(CrjCs + CrjDp + CrjFp + CrjInst) as totalcrj')->first();
        $totalcrj1 = $result ? round(floatval($result->totalcrj), 2) : 0;

        $contractnumbers = [];
        if ($totalcrj != $totalcrj1) {
            $crjs = CRJHead::select("contractnumber")
                ->where("brcode", $brcode)->whereNotNull("contractnumber")->whereNot("contractnumber", "")
                ->whereBetween("ordate", [$from, $to])->where("orstatus", "good")
                ->whereNotIn("contractnumber", (clone $initial_crm)->select("ContNumber")->where('BrCode', $brcode))
                ->orderBy("contractnumber")->distinct("contractnumber")->get()->toArray();

            if (count($crjs) > 0) $contractnumbers = array_map(fn($data) => $data["contractnumber"], $crjs);
        }

        $totals = (object) compact('runbal', 'runbaltriv', 'endbal', 'trivendbal', 'lot', 'plan');

        return ["myarray" => $list, "is_balance" => $is_balance, "contractnumbers" => $contractnumbers, "totals" => $totals];
    }

    private function computeChecker(array $request): array
    {
        ["info" => $info, "brcode" => $brcode, "from" => $from, "to" => $to, "list" => $list] = $request;

        foreach ($info as $data) {
            $contno = trim($data->cn);
            $EndBal = $TrivEndBal = $tcrm = 0;

            if (!isset($data->EndBal)) {
                $data = CRM::select('EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
                    ->where('BrCode', $brcode)->where('ContNumber', $contno)
                    ->whereDate('DateFrom', '>=', $from)->whereDate('DateTo', '<=', $to)
                    ->orderBy('UniqueId', 'DESC')->first();
            }
            if (empty($data) || !$data) continue;

            $EndBal     = round(floatval($data->EndBal), 2) + round(floatval($data->EpiEndBal), 2);
            $TrivEndBal = round(floatval($data->TrivEndBal), 2);
            $tcrm       = round($EndBal + $TrivEndBal, 2);

            $sl = EnterpriseSlBody::on($brcode)
                ->selectRaw("CAST(COALESCE(RunBal, 0) as float) as RunBal, CAST(COALESCE(RunBalTriv, 0) as float) as RunBalTriv")
                ->where("ContractNumber", $contno)->whereDate("RefDate", $to)
                ->orderByDesc("UniqueId")->first();

            $RunBal     = empty($sl) ? 0 : round(floatval($sl?->RunBal), 2);
            $RunBalTriv = empty($sl) ? 0 : round(floatval($sl?->RunBalTriv), 2);
            $tsl        = round($RunBal + $RunBalTriv, 2);

            $cancel = EnterprisePNPA::on($brcode)
                ->selectRaw("CAST(COALESCE(Cancelled, 0) as float) as Cancelled")
                ->where("ContractNumber", $contno)->where("Cancelled", ">", 0)->first();

            $tsl = empty($cancel) ? $tsl : 0;

            if ($tsl != $tcrm) {
                $difflot  = round(floatval($RunBal - $EndBal), 2);
                $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                if ($difflot != 0 || $diffplan != 0) {
                    $list[] = compact('contno', 'RunBal', 'RunBalTriv', 'EndBal', 'TrivEndBal', 'difflot', 'diffplan');
                }
            }
        }

        return $list;
    }

    private function getCrjPayments(array $request): float|int
    {
        ["brcode" => $brcode, "from" => $from, "to" => $to, "paytype" => $paytype] = $request;

        $total = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', $paytype)
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as principal')
            ->first();

        return $total ? $total->principal : 0;
    }

    private function getDefaultTotal(string $type): array
    {
        return match ($type) {
            "CRM Lot"  => ["BegBal" => 0, "CaBegBal" => 0, "ReBegBal" => 0, "TrBegBal" => 0, "UpBegBal" => 0, "DwBegBal" => 0, "SJ" => 0, "CrjCs" => 0, "CrjFp" => 0, "CrjDp" => 0, "CrjInst" => 0, "AdjEntry" => 0, "CaBalAmt" => 0, "EndBal" => 0],
            "CRM Plan" => ["TrivBegBal" => 0, "TrivCaBegBal" => 0, "TrivSJ" => 0, "TrivCs" => 0, "TrivFp" => 0, "TrivDp" => 0, "TrivInst" => 0, "TrivAdj" => 0, "TrivCaBalAmt" => 0, "TrivEndBal" => 0],
            "CRM EPI"  => ["EpiBegBal" => 0, "EpiCaBegBal" => 0, "EpiSJ" => 0, "EpiCs" => 0, "EpiFp" => 0, "EpiDp" => 0, "EpiInst" => 0, "EpiAdj" => 0, "EpiCaBalAmt" => 0, "EpiEndBal" => 0],
            default    => [],
        };
    }

    private function getCRMColumn(string $type): array
    {
        return match ($type) {
            "CRM Lot"  => ["BegBal", "CaBegBal", "ReBegBal", "TrBegBal", "UpBegBal", "DwBegBal", "SJ", "CrjCs", "CrjFp", "CrjDp", "CrjInst", "AdjEntry", "CaBalAmt", "EndBal"],
            "CRM EPI"  => ["EpiBegBal", "EpiCaBegBal", "EpiSJ", "EpiCs", "EpiFp", "EpiDp", "EpiInst", "EpiCaBalAmt", "EpiEndBal"],
            "CRM Plan" => ["TrivBegBal", "TrivCaBegBal", "TrivSJ", "TrivCs", "TrivFp", "TrivDp", "TrivInst", "TrivAdj", "TrivCaBalAmt", "TrivEndBal"],
            default    => [],
        };
    }

    private function getSelectQuery(array $columns): array
    {
        return [
            "select_query" => implode(",", $columns),
            "sum_query"    => implode(",", array_map(fn($col) => "SUM({$col}) as {$col}", $columns)),
        ];
    }

    private function formatCRM($initial_query, string $crm_type): array
    {
        $myarray       = [];
        $default_total = $this->getDefaultTotal($crm_type);
        $columns       = $this->getCRMColumn($crm_type);
        ["select_query" => $select_query, "sum_query" => $sum_query] = $this->getSelectQuery($columns);

        $areas = (clone $initial_query)
            ->select('AreaName', 'Others', 'DevCost')
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')->orderBy('Others')->get();

        $grand_total = (clone $initial_query)->selectRaw($sum_query)->first()->toArray();

        if (count($areas) <= 0) return [];

        foreach ($areas as $area) {
            $totals   = $default_total;
            $areaName = trim($area->AreaName);
            $contYear = trim($area->Others);

            $crm = (clone $initial_query)
                ->selectRaw('ContNumber, ContDate, ContStatus, Posted, DevCost,' . $select_query)
                ->where('AreaName', $areaName)->where('Others', $contYear)
                ->orderBy('ContNumber')->get();

            if (count($crm) <= 0) continue;

            $crm = $crm->map(function ($data) use (&$totals, &$default_total) {
                $ContNumber = $data->ContNumber;
                $ContDate   = date("Y-m-d", strtotime($data->ContDate));

                $values = collect($default_total)
                    ->map(fn($value, $key) => CRMHelper::balanceChecker($data?->$key))
                    ->toArray();

                if (!collect($values)->contains(fn($v) => $v > 0)) return [];

                $totals = collect($totals)
                    ->map(fn($value, $key) => CRMHelper::formatSum($totals[$key], $values[$key]))
                    ->toArray();

                $format_values = collect($values)->map(fn($v) => $v ? number_format($v, 2) : "")->toArray();

                return ['ContNumber' => trim($ContNumber), 'ContDate' => $ContDate, ...$format_values];
            });

            $devCost = number_format($area->DevCost, 2, '.', ',');
            $myarray[$areaName]['Contract Year ' . $contYear . ' DEVELOPMENT COST: ' . $devCost] = [
                'data'     => $crm,
                'subtotal' => ['contYear' => $contYear, 'totals' => $totals, 'area' => $areaName],
            ];
        }

        $myarray["GROUP AREA TOTAL"] = $this->getGroupAreaTotal($myarray);
        $myarray["GRAND TOTAL"]      = $grand_total;

        return $myarray;
    }

    public function getCRMExpansion(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;
        $columns = $this->getCRMColumn("CRM Lot");

        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->whereNot("ContStatus", "LIKE", "%Transfer%")
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) $query->orWhere($column, '!=', 0);
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Lot")];
    }

    public function getCRMEpi(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;
        $columns = $this->getCRMColumn("CRM EPI");

        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) $query->orWhere($column, '!=', 0);
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM EPI")];
    }

    public function getCRMLot(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;
        $columns = $this->getCRMColumn("CRM Lot");

        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) $query->orWhere($column, '!=', 0);
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Lot")];
    }

    public function getCRMPlan(array $params): array
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $params;
        $columns = $this->getCRMColumn("CRM Plan");

        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) $query->orWhere($column, '!=', 0);
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Plan")];
    }

    private function getGroupAreaTotal(array $myarray): array
    {
        $groupTotal = [];

        foreach ($myarray as $value) {
            foreach ($value as $data) {
                if (!isset($data['subtotal'])) continue;
                $areaName = $data['subtotal']['area'];

                if (!isset($groupTotal[$areaName])) {
                    $groupTotal[$areaName] = ["groupTotal" => []];
                }

                foreach ($data['subtotal']['totals'] as $field => $amount) {
                    $sum = round(($groupTotal[$areaName]["groupTotal"][$field] ?? '0.00') + (float) $amount, 2);
                    $groupTotal[$areaName]["groupTotal"][$field] = number_format($sum, 2, '.', '');
                }
            }
        }

        return $groupTotal;
    }
}
