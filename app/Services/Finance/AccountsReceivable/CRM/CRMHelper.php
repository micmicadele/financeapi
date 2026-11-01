<?php

namespace App\Services\Finance\AccountsReceivable\CRM;

use App\Models\Finance\CRM;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CRMHelper
{
    public static function templateData(): array
    {
        return [
            "BrCode" => "",
            "BookCode" => "",
            "ContNumber" => "",
            "ContDate" => "",
            "Mi" => "",
            "PayMode" => "",
            "BegBal" => 0,
            "TrivBegBal" => 0,
            "EpiBegBal" => 0,
            "CaBegBal" => 0,
            "TrivCaBegBal" => 0,
            "EpiCaBegBal" => 0,
            "ReBegBal" => 0,
            "TrBegBal" => 0,
            "UpBegBal" => 0,
            "DwBegBal" => 0,
            "JV" => 0,
            "TrivJV" => 0,
            "EpiJV" => 0,
            "SJ" => 0,
            "TrivSJ" => 0,
            "EpiSJ" => 0,
            "CrjCs" => 0,
            "TrivCs" => 0,
            "EpiCs" => 0,
            "CrjDp" => 0,
            "TrivDp" => 0,
            "EpiDp" => 0,
            "CrjFp" => 0,
            "TrivFp" => 0,
            "EpiFp" => 0,
            "CrjInst" => 0,
            "TrivInst" => 0,
            "EpiInst" => 0,
            "AdjEntry" => 0,
            "TrivAdj" => 0,
            "EpiAdj" => 0,
            "CaBalAmt" => 0,
            "TrivCaBalAmt" => 0,
            "EpiCaBalAmt" => 0,
            "AreaId" => "",
            "AreaName" => "",
            "ContYear" => "",
            "DevCost" => 0,
            "ContStatus" => "",
        ];
    }

    public static function trimData($value): string
    {
        return is_null($value) ? '' : trim($value);
    }

    public static function convertToFloat($data): float
    {
        return is_null($data) ? 0 : floatval($data);
    }

    public static function roundOffFloat($data, int $precision = 2): float
    {
        return is_null($data) ? 0 : round(floatval($data), $precision);
    }

    public static function roundSum($a, $b, int $precision = 2): float
    {
        return round(floatval($a) + floatval($b), $precision);
    }

    public static function amountChecker($data, int $precision = 2): float
    {
        return is_null($data) || empty($data) ? 0 : round(floatval($data), $precision);
    }

    public static function resolveArea(string $brcode, string $contractNumber, ?string $brcode1 = null): array
    {
        if ($brcode1) {
            $result = DB::table("{$brcode1}.dbo.tSlLots")
                ->select('areaid', 'areaname')
                ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                ->where('fin_tbl_areagpr.brcode', $brcode)
                ->where('tSlLots.ContractNumber', $contractNumber)
                ->first();
        } else {
            $result = DB::connection($brcode)
                ->table('tSlLots')
                ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                ->where('fin_tbl_areagpr.brcode', $brcode)
                ->where('tSlLots.ContractNumber', $contractNumber)
                ->select('fin_tbl_areagpr.areaid', 'fin_tbl_areagpr.areaname')
                ->orderBy('fin_tbl_areagpr.areaid')
                ->first();
        }

        return [
            'areaid'   => $result ? trim($result->areaid) : '',
            'areaname' => $result ? trim($result->areaname) : '',
        ];
    }

    public static function findPreviousCRM(string $brcode, string $contractNumber, string $beforeDate)
    {
        return CRM::selectRaw(
            "RTRIM(BookCode) as BookCode, CAST(ContDate as Date) as ContDate, COALESCE(CAST(Mi as float), 0) as Mi, " .
                "RTRIM(PayMode) as PayMode, RTRIM(AreaId) as AreaId, RTRIM(AreaName) as AreaName, " .
                "CAST(Others as int) as Others, CAST(DevCost as int) as DevCost, " .
                "COALESCE(CAST(EndBal as float), 0) as EndBal, " .
                "COALESCE(CAST(TrivEndBal as float), 0) as TrivEndBal, " .
                "COALESCE(CAST(EpiEndBal as float), 0) as EpiEndBal"
        )
            ->where("bookcode", $brcode)
            ->where("ContNumber", $contractNumber)
            ->whereDate("datefrom", "<", $beforeDate)
            ->orderByDesc("datefrom")
            ->first();
    }

    public static function getTrimmedSubstr(string $string, int $length): string
    {
        return trim(substr($string, 0, $length));
    }

    public static function mergeObject(array $template, array $comparison): array
    {
        $obj = [];
        foreach ($template as $tempkey => $temp) {
            foreach ($comparison as $compkey => $comp) {
                if ($compkey == $tempkey) {
                    if (!empty($comp)) {
                        $obj[$tempkey] = $comp;
                        break;
                    }
                } else if (!array_key_exists($tempkey, $obj)) {
                    $obj[$tempkey] = $temp;
                    break;
                }
            }
        }
        return $obj;
    }

    public static function mergeData(array $filledData): array
    {
        $resultArry = [];
        foreach ($filledData as $item) {
            $mergedData = array_merge(self::templateData(), (array) $item);
            $resultArry[] = $mergedData;
        }
        return $resultArry;
    }

    public static function arrayAmountChecker(array $data): array
    {
        $xValues = [];
        $fields = [
            "BegBal",
            "CaBegBal",
            "ReBegBal",
            "TrBegBal",
            "UpBegBal",
            "DwBegBal",
            "TrivBegBal",
            "TrivCaBegBal",
            "SJ",
            "TrivSJ",
            "CrjCs",
            "TrivCs",
            "CrjDp",
            "TrivDp",
            "CrjFp",
            "TrivFp",
            "CrjInst",
            "TrivInst",
            "AdjEntry",
            "TrivAdj",
        ];

        foreach ($fields as $field) {
            $xValues['x' . $field] = self::amountChecker($data[$field] ?? null);
        }

        return $xValues;
    }

    public static function balanceChecker($amount)
    {
        $amount = round((float) $amount, 2);
        return $amount == 0 ? '' : $amount;
    }

    public static function formatSum($total, $value): float
    {
        return (float) $total + (float) $value;
    }

    public static function useDates(string $dateFrom, string $dateTo): array
    {
        $from = Carbon::parse($dateFrom);
        $to   = Carbon::parse($dateTo);

        return [
            "from"        => (clone $from)->format("m/d/Y"),
            "to"          => (clone $to)->format("m/d/Y"),
            "year"        => (clone $from)->format("Y"),
            "month"       => (clone $from)->format("m"),
            "monthyear"   => (clone $from)->format("MY"),
            "from_format" => (clone $from)->format("F j, Y"),
            "to_format"   => (clone $to)->format("F j, Y"),
        ];
    }

    public static function getAreas(string $brcode, string $from, string $to): array
    {
        $areaarray = [];
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$from, $to])
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc')
            ->orderBy('Others', 'asc')
            ->get();

        foreach ($areas as $area) {
            $disarr = trim(mb_convert_encoding(str_replace("Ñ", "N", $area->AreaName), "UTF-8", "ISO-8859-1"))
                . '^' . intval($area->Others)
                . '^' . floatval($area->DevCost);

            $areaarray[] = [
                "disarr"           => $disarr,
                'disContractYear'  => trim($area->Others),
                'DevCost'          => $area->DevCost,
            ];
        }

        return $areaarray;
    }
}
