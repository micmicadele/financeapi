<?php

namespace App\Http\Controllers\Finance\CRM;

use App\Http\Controllers\Controller;
use App\Models\Finance\CancelContract;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRM;
use App\Models\Finance\RecallContract;
use App\Models\Finance\SJHead;
use App\Models\Finance\SJLot;
use App\Models\Finance\SJTriv;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractReceivableMonitoringCtrl extends Controller
{
    //

    public function extractContract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;
        $previousdate1 = date('Y-m-d', strtotime('-1 month', strtotime($from)));
        $arrayData = [];
        if ($brcode == '018') {$brcode1 = "IARS";
        } else { $brcode1 = "IARS_" . $brcode;
        }

        if ($from != $to) {
            return response()->json(['message' => "Invalid date range!"], 400);
        }

        $previous = CRM::where('BookCode', $brcode)
            ->where('Posted', 1)
            ->whereDate('datefrom', $previousdate1)
            ->first();

        if ($previous) {
            if ($brcode == '200' && $previousdate1 <= '2020-02-01') {

            } else {
                $count = CRM::select('BrCode')
                    ->where('BookCode', $brcode)
                    ->get();
                if (count($count) > 0) {
                    return response()->json(['message' => "Previous month not yet posted!"], 400);
                }

            }
        }

        //-- Check if previously posted else remove all saved record
        $check = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', $from)
            ->whereDate('DateTo', $to)
            ->where('Posted', '=', 1)
            ->first();

        if ($check) {
            return response()->json(['message' => "Record previously posted!"], 400);
        } else {
            $deleteRecord = ContractRecord::where('BookCode', $brcode)
                ->whereDate('cutoffdate', '>=', $from)
                ->get();

            if (count($deleteRecord) > 0) {
                $deleteRecord->delete();
            }

            $deleteCRM = CRM::where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->get();

            if (count($deleteCRM) > 0) {
                $deleteCRM->delete();
            }
        }

        //-- Gather data from previous month
        $crm = CRM::select('BrCode', 'BookCode', 'ContNumber', 'ContDate', 'Mi', 'PayMode', 'EndBal', 'TrivBegBal', 'EpiEndBal', 'AreaId', 'AreaName', 'Others', 'DevCost')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', $previousdate1)
            ->where(function ($query) {
                $query->where('EndBal', '!=', 0)
                    ->orWhere('TrivEndBal', '!=', 0)
                    ->orWhere('EpiEndBal', '!=', 0);
            })
            ->orderBy('ContNumber')
            ->get();

        if (count($crm) > 0) {
            foreach ($crm as $data) {
                $code = trim($data->Brcode);
                $BookCode = trim($data->BookCode);
                $ContNumber = trim($data->ContNumber);
                $ContDate = date("Y-m-d", strtotime($data->ContDate));
                $Mi = trim($data->Mi);
                $PayMode = trim($data->PayMode);
                $BegBal = floatval($data->BegBal);
                $TrivBegBal = floatval($data->TrivBegBal);
                $EpiBegBal = floatval($data->EpiBegBal);
                $AreaId = trim($data->AreaId);
                $AreaName = htmlconv($data->AreaName);
                $ContYear = intval($data->ContYear);
                $DevCost = intval($data->DevCost);

                if ($AreaId == "ORIG") {
                    $area = "SELECT TOP (1) fin_tbl_areagpr.areaid, fin_tbl_areagpr.areaname
                    FROM $brcode1.dbo.tSlLots
                    LEFT JOIN fin_tbl_areagpr ON (tSlLots.LotArea = fin_tbl_areagpr.areaname)
                    WHERE fin_tbl_areagpr.brcode = '$brcode'
                    AND tSlLots.ContractNumber = '$ContNumber'";

                    $result = DB::select(DB::raw($area));

                    if (count($result) > 0) {
                        $AreaId = trim($data->AreaId);
                        $AreaName = htmlconv(trim($data->AreaName));
                    } else {
                        $AreaId = "";
                        $AreaName = "";
                    }
                }

                //-- Setting up beginning balances from previous month
                // arrayData
                $crmData = [
                    "BrCode" => $code,
                    "BookCode" => $BookCode,
                    "ContNumber" => $ContNumber,
                    "ContDate" => $ContDate,
                    "Mi" => $Mi,
                    "PayMode" => $PayMode,
                    "BegBal" => $BegBal,
                    "TrivBegBal" => $TrivBegBal,
                    "EpiBegBal" => $EpiBegBal,
                    "CaBegBal" => "0",
                    "TrivCaBegBal" => "0",
                    "EpiCaBegBal" => "0",
                    "ReBegBal" => "0",
                    "TrBegBal" => "0",
                    "UpBegBal" => "0",
                    "DwBegBal" => "0",
                    "JV" => "0",
                    "TrivJV" => "0",
                    "EpiJV" => "0",
                    "SJ" => "0",
                    "TrivSJ" => "0",
                    "EpiSJ" => "0",
                    "CrjCs" => "0",
                    "TrivCs" => "0",
                    "EpiCs" => "0",
                    "CrjDp" => "0",
                    "TrivDp" => "0",
                    "EpiDp" => "0",
                    "CrjFp" => "0",
                    "TrivFp" => "0",
                    "EpiFp" => "0",
                    "CrjInst" => "0",
                    "TrivInst" => "0",
                    "EpiInst" => "0",
                    "AdjEntry" => "0",
                    "TrivAdj" => "0",
                    "EpiAdj" => "0",
                    "CaBalAmt" => "0",
                    "TrivCaBalAmt" => "0",
                    "EpiCaBalAmt" => "0",
                    "AreaId" => $AreaId,
                    "AreaName" => $AreaName,
                    "ContYear" => $ContYear,
                    "DevCost" => "0",
                    "ContStatus" => "",
                ];
                array_push($arrayData, $crmData);

            }

        } else {
            if ($brcode == '200' && $previousdate1 <= '2020-02-01') {

            } else {
                $check = CRM::select('BrCode')
                    ->where('BrCode', $brcode)
                    ->get();

                if (count($check) <= 0) {

                } else {
                    return response()->json(['message' => "Previous month not yet posted!"], 400);
                }
            }
        }

        //-- Gather data from SJ
        $sjHead = SJHead::query()
            ->selectRaw("DISTINCT(fin_tbl_sjhead.uid) as uid, contno, contdate, instamt, prevcp, prevcn, fin_tbl_sjlot.areaid, fin_tbl_sjlot.areaname, transtype, fin_tbl_areagpr.brcode, BookCode, epi")
            ->leftJoin('fin_tbl_sjlot', 'fin_tbl_sjhead.uid', '=', 'fin_tbl_sjlot.headuid')
            ->join('fin_tbl_areagpr', 'fin_tbl_sjlot.areaid', '=', 'fin_tbl_areagpr.areaid')
            ->where('BookCode', $brcode)
            ->whereBetween('contdate', [$from, $to])
            ->orderBy('contno')
            ->get();
        if (count($sjHead) > 0) {
            foreach ($sjHead as $data) {

                $headuid = intval($data->uid);
                $brcode = trim($data->brcode);
                $bookcode = trim($data->BookCode);
                $contno = trim($data->contno);
                $prevcontno = is_null($data->prevcn) ? "" : trim($data->prevcn);
                $contdate = date("Y-m-d", strtotime($data->contdate));
                $areaid = is_null($data->areaid) ? "" : trim($data->areaid);
                $areaname = is_null($data->areaname) ? "" : trim(htmlconv($data->areaname));
                $trans = is_null($data->transtype) || empty($data->transtype) ? "" : trim(strtoupper($data->transtype));
                $contyear = intval(date("Y", strtotime($contdate)));
                $epi = intval($data->epi);

                $mi = round(floatval($data->epi), 2);
                $prevcp = round(floatval($data->prevcp), 2);

                if ($trans == "") {
                    //-- Lot
                    $sumAmount = SJLot::query()
                        ->selectRaw("SUM(amount + docfee - appraisal) AS sj")
                        ->where('headuid', $headuid)
                        ->first();

                    $contprice1 = $sumAmount->sj ? round(floatval($sumAmount->sj->value), 2) : 0;

                    //-- Plan
                    $sales = SJTriv::query()
                        ->selectRaw("SUM(sales) AS trivsj")
                        ->where('headuid', $headuid)
                        ->first();
                    $contprice2 = $sales->trivsj ? round(floatval($data->trivsj), 2) : 0;

                    //-- EPI
                    $contprice3 = 0;

                    $contprice3 = 0;
                    if ($epi > 0) {
                        $contprice3 = $contprice1 - $prevcp;
                        $contprice2 = $contprice1 = $prevcp = 0;
                    }

                    $sj1 = $contprice1 - $prevcp;
                    $sj2 = $contprice2;
                    $sj3 = $contprice3;

                    $crmData = [];
                    $crmData = ["BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "PayMode" => "",
                        "BegBal" => "0",
                        "TrivBegBal" => "0",
                        "EpiBegBal" => "0",
                        "CaBegBal" => "0",
                        "TrivCaBegBal" => "0",
                        "EpiCaBegBal" => "0",
                        "ReBegBal" => "0",
                        "TrBegBal" => "0",
                        "UpBegBal" => "0",
                        "DwBegBal" => "0",
                        "JV" => "0",
                        "TrivJV" => "0",
                        "EpiJV" => "0",
                        "SJ" => $sj1,
                        "TrivSJ" => $sj2,
                        "EpiSJ" => $sj3,
                        "CrjCs" => "0",
                        "TrivCs" => "0",
                        "EpiCs" => "0",
                        "CrjDp" => "0",
                        "TrivDp" => "0",
                        "EpiDp" => "0",
                        "CrjFp" => "0",
                        "TrivFp" => "0",
                        "EpiFp" => "0",
                        "CrjInst" => "0",
                        "TrivInst" => "0",
                        "EpiInst" => "0",
                        "AdjEntry" => "0",
                        "TrivAdj" => "0",
                        "EpiAdj" => "0",
                        "CaBalAmt" => "0",
                        "TrivCaBalAmt" => "0",
                        "EpiCaBalAmt" => "0",
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "DevCost" => "0",
                        "ContStatus" => ""];

                    array_push($arrayData, $crmData);
                }

                if ($trans == "REINSTATED" || $trans == "REINSTATEMENT") {
                    //Reinstate - kapag may new contract number (sa SJ) and with appraisal ang amount mangagaling sa JV
                    $restruc = DB::table("$brcode1.dbo.tSlBody")
                        ->where('ContractNumber', $prevcontno)
                        ->whereDate('RefDate', '<=', $to)
                        ->where('RefNumber', 'NOT LIKE', '%Reinstate%')
                        ->orderByDesc('UniqueId')
                        ->select('RunBal', 'RunBalTriv')
                        ->first();
                    if ($restruc) {
                        $ReBegBal = 0;
                        $TrivReBegBal = 0;
                        $EpiReBegBal = 0;
                        $ReBegBal = 0;

                        $crmData = [];
                        $crmData = [
                            "BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $Mi,
                            "PayMode" => $PayMode,
                            "BegBal" => "0",
                            "TrivBegBal" => "0",
                            "EpiBegBal" => "0",
                            "CaBegBal" => "0",
                            "TrivCaBegBal" => $TrivReBegBal,
                            "EpiCaBegBal" => $EpiReBegBal,
                            "ReBegBal" => $ReBegBal,
                            "TrBegBal" => "0",
                            "UpBegBal" => "0",
                            "DwBegBal" => "0",
                            "JV" => "0",
                            "TrivJV" => "0",
                            "EpiJV" => "0",
                            "SJ" => "0",
                            "TrivSJ" => "0",
                            "EpiSJ" => "0",
                            "CrjCs" => "0",
                            "TrivCs" => "0",
                            "EpiCs" => "0",
                            "CrjDp" => "0",
                            "TrivDp" => "0",
                            "EpiDp" => "0",
                            "CrjFp" => "0",
                            "TrivFp" => "0",
                            "EpiFp" => "0",
                            "CrjInst" => "0",
                            "TrivInst" => "0",
                            "EpiInst" => "0",
                            "AdjEntry" => "0",
                            "TrivAdj" => "0",
                            "EpiAdj" => "0",
                            "CaBalAmt" => "0",
                            "TrivCaBalAmt" => "0",
                            "EpiCaBalAmt" => "0",
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "DevCost" => "0",
                            "ContStatus" => "Reinstate from " . $prevcontno,
                        ];

                        array_push($arrayData, $crmData);
                    }

                }
                if ($trans == "TRANSFER" || $trans == "TRANSFERRED") {
                    $forwardbal = $RunBal = $RunBalTriv = 0;

                    foreach ($arrayData as $chk) {
                        if (trim($chk->ContNumber) == $prevcontno) {
                            $total = DB::table("$brcode1.dbo.tSlBody")
                                ->where('ContractNumber', $prevcontno)
                                ->whereDate('RefDate', '<=', $to)
                                ->where('RefNumber', 'NOT LIKE', '%Transfer%')
                                ->orderByDesc('UniqueId')
                                ->select('RunBal', 'RunBalTriv', DB::raw('(RunBal + RunBalTriv) as total_bal'))
                                ->first();
                            if ($total) {
                                $RunBal = floatval($total->RunBal);
                                $RunBalTriv = floatval($total->RunBalTriv);
                            } else {
                                $RunBal = 0;
                                $RunBalTriv = 0;
                            }
                        }
                    }

                    $crmData = [];
                    $crmData = [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "PayMode" => "",
                        "BegBal" => "0",
                        "TrivBegBal" => "0",
                        "EpiBegBal" => "0",
                        "CaBegBal" => "0",
                        "TrivCaBegBal" => $RunBalTriv,
                        "EpiCaBegBal" => "0",
                        "ReBegBal" => "0",
                        "TrBegBal" => $RunBal,
                        "UpBegBal" => "0",
                        "DwBegBal" => "0",
                        "JV" => "0",
                        "TrivJV" => "0",
                        "EpiJV" => "0",
                        "SJ" => "0",
                        "TrivSJ" => "0",
                        "EpiSJ" => "0",
                        "CrjCs" => "0",
                        "TrivCs" => "0",
                        "EpiCs" => "0",
                        "CrjDp" => "0",
                        "TrivDp" => "0",
                        "EpiDp" => "0",
                        "CrjFp" => "0",
                        "TrivFp" => "0",
                        "EpiFp" => "0",
                        "CrjInst" => "0",
                        "TrivInst" => "0",
                        "EpiInst" => "0",
                        "AdjEntry" => "0",
                        "TrivAdj" => "0",
                        "EpiAdj" => "0",
                        "CaBalAmt" => "0",
                        "TrivCaBalAmt" => "0",
                        "EpiCaBalAmt" => "0",
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "DevCost" => "0",
                        "ContStatus" => "Transferred From " . $prevcontno,
                    ];

                    array_push($arrayData, $crmData);
                }

                if ($trans == "DOWNGRADE" || $trans == "DOWNGRADED") {
                    $forwardbal = $RunBal = $RunBalTriv = 0;
                    foreach ($arrayData as $chk) {
                        if (trim($chk->ContNumber) == $prevcontno) {

                            $chk["ContStatus"] = "Downgraded to " . $contno;

                            $total = DB::table("$brcode1.dbo.tSlBody")
                                ->where('ContractNumber', $prevcontno)
                                ->whereDate('RefDate', '<=', $to)
                                ->where('RefNumber', 'NOT LIKE', '%Downgrade%')
                                ->orderByDesc('UniqueId')
                                ->select('RunBal', 'RunBalTriv', DB::raw('(RunBal + RunBalTriv) as total_bal'))
                                ->first();

                            if ($total) {
                                $RunBal = floatval($total->RunBal);
                                $RunBalTriv = floatval($total->RunBalTriv);
                            } else {
                                $RunBal = "";
                                $RunBalTriv = "";
                            }

                            $chk["ContStatus"] = "Downgraded to " . $contno;
                            break;

                        }

                        $crmData = [];
                        $crmData = [
                            "BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $mi,
                            "PayMode" => "",
                            "BegBal" => "0",
                            "TrivBegBal" => "0",
                            "EpiBegBal" => "0",
                            "CaBegBal" => "0",
                            "TrivCaBegBal" => "0",
                            "EpiCaBegBal" => "0",
                            "ReBegBal" => "0",
                            "TrBegBal" => "0",
                            "UpBegBal" => "0",
                            "DwBegBal" => "0",
                            "JV" => "0",
                            "TrivJV" => "0",
                            "EpiJV" => "0",
                            "SJ" => "0",
                            "TrivSJ" => "0",
                            "EpiSJ" => "0",
                            "CrjCs" => "0",
                            "TrivCs" => "0",
                            "EpiCs" => "0",
                            "CrjDp" => "0",
                            "TrivDp" => "0",
                            "EpiDp" => "0",
                            "CrjFp" => "0",
                            "TrivFp" => "0",
                            "EpiFp" => "0",
                            "CrjInst" => "0",
                            "TrivInst" => "0",
                            "EpiInst" => "0",
                            "AdjEntry" => "0",
                            "TrivAdj" => "0",
                            "EpiAdj" => "0",
                            "CaBalAmt" => "0",
                            "TrivCaBalAmt" => "0",
                            "EpiCaBalAmt" => "0",
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "DevCost" => "0",
                            "ContStatus" => "Downgraded From " . $prevcontno,
                        ];

                        array_push($arrayData, $crmData);
                    }

                }

                if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                    $forwardbal = 0;

                    foreach ($arrayData as $chk) {
                        if (trim($chk->ContNumber) == $prevcontno) {
                            //Removed na daw kasi nakasama na sa SJ yung previous balance
                            $chk["ContStatus"] = "Upgraded to " . $contno;
                            break;
                        }
                    }
                    //NOTE: balance from old contract will be the beginning balance of upgrading column.
                    $result = SJLot::where('ContractNumber', $prevcontno)
                        ->whereDate('RefDate', '<=', $to)
                        ->where('RefNumber', 'NOT LIKE', '%Downgrade%')
                        ->orderByDesc('UniqueId')
                        ->select('RunBal', 'RunBalTriv')
                        ->selectRaw('(RunBal + RunBalTriv) as total_bal')
                        ->first();
                    if ($result) {
                        $sj = is_null($result->sj) ? 0 : round(floatval($result->sj), 2);
                        $sj -= $prevcp;

                        if ($sj != 0) {

                            $crmData = [];
                            $crmData = [
                                "BrCode" => $brcode,
                                "BookCode" => $bookcode,
                                "ContNumber" => $contno,
                                "ContDate" => $contdate,
                                "Mi" => $mi,
                                "PayMode" => "",
                                "BegBal" => "0",
                                "TrivBegBal" => "0",
                                "EpiBegBal" => "0",
                                "CaBegBal" => "0",
                                "TrivCaBegBal" => "0",
                                "EpiCaBegBal" => "0",
                                "ReBegBal" => "0",
                                "TrBegBal" => "0",
                                "UpBegBal" => $forwardbal,
                                "DwBegBal" => "0",
                                "JV" => "0",
                                "TrivJV" => "0",
                                "EpiJV" => "0",
                                "SJ" => $sj,
                                "TrivSJ" => "0",
                                "EpiSJ" => "0",
                                "CrjCs" => "0",
                                "TrivCs" => "0",
                                "EpiCs" => "0",
                                "CrjDp" => "0",
                                "TrivDp" => "0",
                                "EpiDp" => "0",
                                "CrjFp" => "0",
                                "TrivFp" => "0",
                                "EpiFp" => "0",
                                "CrjInst" => "0",
                                "TrivInst" => "0",
                                "EpiInst" => "0",
                                "AdjEntry" => "0",
                                "TrivAdj" => "0",
                                "EpiAdj" => "0",
                                "CaBalAmt" => "0",
                                "TrivCaBalAmt" => "0",
                                "EpiCaBalAmt" => "0",
                                "AreaId" => $areaid,
                                "AreaName" => $areaname,
                                "ContYear" => $contyear,
                                "DevCost" => "0",
                                "ContStatus" => "Upgraded From " . $prevcontno,
                            ];

                            array_push($arrayData, $crmData);
                        }
                    }
                }

                //-- Double Checking Reinstated Contracts
                $recordFound = 'no';
                foreach ($arrayData as &$chk) {
                    if (trim($chk->ContNumber) == $prevcontno) {
                        $recordFound = 'yes';
                        break;
                    }
                }

                if ($recordFound == 'no' && $prevcontno != '') {
                    //Reinstate - kapag may new contract number (sa SJ) and with appraisal ang amount mangagaling sa JV
                    $restruc = DB::table("$brcode1.dbo.tSlBody")
                        ->where('ContractNumber', $prevcontno)
                        ->where('RefDate', '<=', $to)
                        ->where('RefNumber', 'NOT LIKE', '%Reinstate%')
                        ->orderByDesc('UniqueId')
                        ->select('RunBal')
                        ->first();

                    if ($restruc) {
                        $ReBegBal = $TrivReBegBal = 0;

                        $crmData = [];
                        $crmData = ["BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $Mi,
                            "PayMode" => $PayMode,
                            "BegBal" => "0",
                            "TrivBegBal" => "0",
                            "EpiBegBal" => "0",
                            "CaBegBal" => "0",
                            "TrivCaBegBal" => $TrivReBegBal,
                            "EpiCaBegBal" => "0",
                            "ReBegBal" => $ReBegBal,
                            "TrBegBal" => "0",
                            "UpBegBal" => "0",
                            "DwBegBal" => "0",
                            "JV" => "0",
                            "TrivJV" => "0",
                            "EpiJV" => "0",
                            "SJ" => "0",
                            "TrivSJ" => "0",
                            "EpiSJ" => "0",
                            "CrjCs" => "0",
                            "TrivCs" => "0",
                            "EpiCs" => "0",
                            "CrjDp" => "0",
                            "TrivDp" => "0",
                            "EpiDp" => "0",
                            "CrjFp" => "0",
                            "TrivFp" => "0",
                            "EpiFp" => "0",
                            "CrjInst" => "0",
                            "TrivInst" => "0",
                            "EpiInst" => "0",
                            "AdjEntry" => "0",
                            "TrivAdj" => "0",
                            "EpiAdj" => "0",
                            "CaBalAmt" => "0",
                            "TrivCaBalAmt" => "0",
                            "EpiCaBalAmt" => "0",
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "DevCost" => "0",
                            "ContStatus" => "Reinstate from " . $prevcontno];
                        array_push($arrayData, $crmData);
                    }
                }
            }

            //-- Gather data from CRJ
            $crj = CRJHead::distinct('contractnumber', 'fin_tbl_crjhead.brcode')
                ->join('fin_tbl_areagpr', 'fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                ->where('contractnumber', '<>', '')
                ->where('bookcode', '=', $brcode)
                ->whereBetween('ordate', [$from, $to])
                ->where('orstatus', '=', 'GOOD')
                ->orderBy('contractnumber')
                ->get();

            if (count($crj) > 0) {
                foreach ($crj as $data) {
                    $discontno = trim($data->contractnumber);
                    $disbrcode = trim($data->brcode);

                    //-- Checking Recalled Contracts
                    $BegBal = 0;
                    $TrivBegBal = 0;
                    $recordFound = 'no';
                    foreach ($arrayData as $chk) {
                        if (trim($chk->ContNumber) == $discontno) {
                            $recordFound = 'yes';
                            break;
                        }
                    }

                    if ($recordFound == 'no') {
                        //NOTE: Recall kapag 1 month(within 30 days or previous month) palang na cancel ang contract at walang appraisal

                        $recall = CRM::where('BookCode')
                            ->whereDate('DateFrom', $previousdate1)
                            ->where('CaBalAmt', '>', 0)
                            ->first();

                        if ($recall) {
                            $recordFound = 'yes';
                            $BrCode = trim($recall->BrCode);
                            $BookCode = trim($recall->BookCode);
                            $ContNumber = trim($recall->ContNumber);
                            $ContDate = date("Y-m-d", strtotime($recall->ContDate));
                            $Mi = floatval($recall->Mi);
                            $PayMode = trim($recall->PayMode);
                            $BegBal = floatval($recall->CaBalAmt);
                            $TrivBegBal = floatval($recall->TrivCaBalAmt);
                            $EpiBegBal = floatval($recall->EpiCaBegBal);
                            $AreaId = trim($recall->AreaId);
                            $AreaName = htmlconv(trim($recall->AreaName));
                            $ContYear = intval($recall->Others);
                            $DevCost = intval($recall->DevCost);

                            if ($AreaId == "ORIG") {
                                $area = DB::table("$brcode1.dbo.tSlLots")
                                    ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                    ->where('fin_tbl_areagpr.brcode', $brcode)
                                    ->where('tSlLots.ContractNumber', $ContNumber)
                                    ->select('areaid', 'areaname')
                                    ->orderBy('areaid')
                                    ->first();

                                if ($area) {
                                    $AreaId = trim($area->areaid);
                                    $AreaName = htmlconv(trim($area->areaname));
                                    $crmData = ["BrCode" => $BrCode,
                                        "BookCode" => $BookCode,
                                        "ContNumber" => $ContNumber,
                                        "ContDate" => $ContDate,
                                        "Mi" => $Mi,
                                        "PayMode" => $PayMode,
                                        "BegBal" => "0",
                                        "TrivBegBal" => "0",
                                        "EpiBegBal" => "0",
                                        "CaBegBal" => $BegBal,
                                        "TrivCaBegBal" => $TrivBegBal,
                                        "EpiCaBegBal" => $EpiBegBal,
                                        "ReBegBal" => "0",
                                        "TrBegBal" => "0",
                                        "UpBegBal" => "0",
                                        "DwBegBal" => "0",
                                        "JV" => "0",
                                        "TrivJV" => "0",
                                        "EpiJV" => "0",
                                        "SJ" => "0",
                                        "TrivSJ" => "0",
                                        "EpiSJ" => "0",
                                        "CrjCs" => "0",
                                        "TrivCs" => "0",
                                        "EpiCs" => "0",
                                        "CrjDp" => "0",
                                        "TrivDp" => "0",
                                        "EpiDp" => "0",
                                        "CrjFp" => "0",
                                        "TrivFp" => "0",
                                        "EpiFp" => "0",
                                        "CrjInst" => "0",
                                        "TrivInst" => "0",
                                        "EpiInst" => "0",
                                        "AdjEntry" => "0",
                                        "TrivAdj" => "0",
                                        "EpiAdj" => "0",
                                        "CaBalAmt" => "0",
                                        "TrivCaBalAmt" => "0",
                                        "EpiCaBalAmt" => "0",
                                        "AreaId" => $AreaId,
                                        "AreaName" => $AreaName,
                                        "ContYear" => $ContYear,
                                        "DevCost" => "0",
                                        "ContStatus" => "Recall"];

                                    array_push($arrayData, $crmData);

                                } else {
                                    $AreaId = "";
                                    $AreaName = "";
                                    //NOTE: Special Cases Recall with letter

                                    $recall = RecallContract::where('BrCode')
                                        ->where('ContNumber', $discontno)
                                        ->whereBetween('RecallDate', [$from, $to])
                                        ->first();

                                    if ($recall) {
                                        $BegBal = 0;

                                        $crm = CRM::where('BookCode', $brcode)
                                            ->where('ContNumber', $discontno)
                                            ->whereDate('DateFrom', '<', $previousdate1)
                                            ->where('CaBalAmt', '>', 0)
                                            ->orderBy('DateFrom', 'DESC')
                                            ->first();
                                        if ($crm) {
                                            $recordFound = 'yes';
                                            $BrCode = trim($crm->BrCode);
                                            $BookCode = trim($crm->BookCode);
                                            $ContNumber = trim($crm->ContNumber);
                                            $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                                            $Mi = floatval($crm->Mi);
                                            $PayMode = trim($crm->PayMode);
                                            $BegBal = floatval($crm->CaBalAmt);
                                            $TrivBegBal = floatval($crm->TrivCaBalAmt);
                                            $EpiBegBal = floatval($crm->EpiCaBegBal);
                                            $AreaId = trim($crm->AreaId);
                                            $AreaName = htmlconv(trim($crm->AreaNamee));
                                            $ContYear = intval($crm->Otherse);
                                            $DevCost = intval($crm->DevCost);

                                            if ($AreaId == "ORIG") {
                                                $orig = DB::table("$brcode1.dbo.tSlLots")
                                                    ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                                    ->where('fin_tbl_areagpr.brcode', $brcode)
                                                    ->where('tSlLots.ContractNumber', $ContNumber)
                                                    ->select('areaid', 'areaname')
                                                    ->orderBy('areaid')
                                                    ->first();

                                                if ($orig) {
                                                    $AreaId = trim($orig->areaid);
                                                    $AreaName = htmlconv(trim($orig->areaname));
                                                } else {
                                                    $AreaId = "";
                                                    $AreaName = "";
                                                }

                                                $crmData = [
                                                    "BrCode" => $BrCode,
                                                    "BookCode" => $BookCode,
                                                    "ContNumber" => $ContNumber,
                                                    "ContDate" => $ContDate,
                                                    "Mi" => $Mi,
                                                    "PayMode" => $PayMode,
                                                    "BegBal" => "0",
                                                    "TrivBegBal" => "0",
                                                    "EpiBegBal" => "0",
                                                    "CaBegBal" => $BegBal,
                                                    "TrivCaBegBal" => $TrivBegBal,
                                                    "EpiCaBegBal" => $EpiBegBal,
                                                    "ReBegBal" => "0",
                                                    "TrBegBal" => "0",
                                                    "UpBegBal" => "0",
                                                    "DwBegBal" => "0",
                                                    "JV" => "0",
                                                    "TrivJV" => "0",
                                                    "EpiJV" => "0",
                                                    "SJ" => "0",
                                                    "TrivSJ" => "0",
                                                    "EpiSJ" => "0",
                                                    "CrjCs" => "0",
                                                    "TrivCs" => "0",
                                                    "EpiCs" => "0",
                                                    "CrjDp" => "0",
                                                    "TrivDp" => "0",
                                                    "EpiDp" => "0",
                                                    "CrjFp" => "0",
                                                    "TrivFp" => "0",
                                                    "EpiFp" => "0",
                                                    "CrjInst" => "0",
                                                    "TrivInst" => "0",
                                                    "EpiInst" => "0",
                                                    "AdjEntry" => "0",
                                                    "TrivAdj" => "0",
                                                    "EpiAdj" => "0",
                                                    "CaBalAmt" => "0",
                                                    "TrivCaBalAmt" => "0",
                                                    "EpiCaBalAmt" => "0",
                                                    "AreaId" => $AreaId,
                                                    "AreaName" => $AreaName,
                                                    "ContYear" => $ContYear,
                                                    "DevCost" => "0",
                                                    "ContStatus" => "Recall",
                                                ];
                                                array_push($arrayData, $crmData);

                                            }
                                        } else if ($BegBal <= 0 && $recordFound == 'no') {
                                            //- INSERT CRJ ZERO ENDING BALANCE FROM PREVIOUS LOT
                                            $crjhead = CRJHead::join('fin_tbl_areagpr', 'fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                                                ->where('contractnumber', $discontno)
                                                ->where('bookcode', $brcode)
                                                ->whereBetween('ordate', [$from, $to])
                                                ->where('orstatus', 'GOOD')
                                                ->select('fin_tbl_crjhead.uid')
                                                ->orderBy('fin_tbl_crjhead.uid')
                                                ->first();
                                            if ($crjhead) {
                                                $uid = $crjhead->uid;

                                                $crjlot = CRJLot::where('headuid', '=', $uid)
                                                    ->first();

                                                if ($crjlot) {
                                                    $recordFound = 'yes';
                                                    $crm = CRM::where('BookCode', $brcode)
                                                        ->where('ContNumber', '=', $discontno)
                                                        ->whereDate('DateFrom', '<', $from)
                                                        ->orderBy('DateFrom', 'DESC')
                                                        ->first();

                                                    if ($crm) {
                                                        $BrCode = trim($crm->BrCode);
                                                        $BookCode = trim($crm->BookCode);
                                                        $ContNumber = trim($crm->ContNumber);
                                                        $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                                                        $Mi = floatval($crm->Mi);
                                                        $PayMode = trim($crm->PayMode);
                                                        $BegBal = floatval($crm->EndBale);
                                                        $TrivBegBal = floatval($crm->TrivEndBal);
                                                        $EpiBegBal = floatval($crm->EpiEndBal);
                                                        $AreaId = trim($crm->AreaId);
                                                        $AreaName = htmlconv(trim($crm->AreaName));
                                                        $ContYear = intval($crm->Others);
                                                        $DevCost = intval($crm->DevCost);

                                                        if ($AreaId == "ORIG") {
                                                            $area = DB::table("$brcode1.dbo.tSlLots")
                                                                ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                                                ->where('fin_tbl_areagpr.brcode', $brcode)
                                                                ->where('tSlLots.ContractNumber', $ContNumber)
                                                                ->select('areaid', 'areaname')
                                                                ->orderBy('areaid')
                                                                ->first();

                                                            $AreaId = ($area->areaid) ? "" : trim($area->areaid);
                                                            $AreaName = ($area->areaid) ? "" : htmlconv(trim($area->areaid));
                                                        }

                                                        $crmData = [
                                                            "BrCode" => $BrCode,
                                                            "BookCode" => $BookCode,
                                                            "ContNumber" => $ContNumber,
                                                            "ContDate" => $ContDate,
                                                            "Mi" => $Mi,
                                                            "PayMode" => $PayMode,
                                                            "BegBal" => $BegBal,
                                                            "TrivBegBal" => $TrivBegBal,
                                                            "EpiBegBal" => $EpiBegBal,
                                                            "CaBegBal" => "0",
                                                            "TrivCaBegBal" => "0",
                                                            "EpiCaBegBal" => "0",
                                                            "ReBegBal" => "0",
                                                            "TrBegBal" => "0",
                                                            "UpBegBal" => "0",
                                                            "DwBegBal" => "0",
                                                            "JV" => "0",
                                                            "TrivJV" => "0",
                                                            "EpiJV" => "0",
                                                            "SJ" => "0",
                                                            "TrivSJ" => "0",
                                                            "EpiSJ" => "0",
                                                            "CrjCs" => "0",
                                                            "TrivCs" => "0",
                                                            "EpiCs" => "0",
                                                            "CrjDp" => "0",
                                                            "TrivDp" => "0",
                                                            "EpiDp" => "0",
                                                            "CrjFp" => "0",
                                                            "TrivFp" => "0",
                                                            "EpiFp" => "0",
                                                            "CrjInst" => "0",
                                                            "TrivInst" => "0",
                                                            "EpiInst" => "0",
                                                            "AdjEntry" => "0",
                                                            "TrivAdj" => "0",
                                                            "EpiAdj" => "0",
                                                            "CaBalAmt" => "0",
                                                            "TrivCaBalAmt" => "0",
                                                            "EpiCaBalAmt" => "0",
                                                            "AreaId" => $AreaId,
                                                            "AreaName" => $AreaName,
                                                            "ContYear" => $ContYear,
                                                            "DevCost" => "0",
                                                            "ContStatus" => "",
                                                        ];
                                                        array_push($arrayData, $crmData);

                                                    }
                                                }
                                            }
                                        }
                                    }

                                }

                            }

                        } else {

                        }
                    }
                    //-- Payments (lot/epi)
                }
            }
        }

    }

    public function postContract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;
        $previousdate1 = date('Y-m-d', strtotime('-1 month', strtotime($from)));
        if ($from != $to) {
            return response()->json(['message' => "Invalid date range!"], 400);
        }

        $previous = CRM::where('BookCode', $brcode)
            ->where('Posted', 1)
            ->whereDate('datefrom', $previousdate1)
            ->first();

        if ($previous) {
            if ($brcode == '200' && $previousdate1 <= '2020-02-01') {

            } else {
                $count = CRM::select('BrCode')
                    ->where('BookCode', $brcode)
                    ->get();
                if (count($count) > 0) {
                    return response()->json(['message' => "Previous month not yet posted!"], 400);
                }

            }
        }

        $check = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', $from)
            ->whereDate('DateTo', $to)
            ->first();

        if (!$check) {
            return response()->json(['message' => "No existing record, please extract crm first!"], 400);
        }

        $posted = $check->Posted ? intval($check->Posted) : 0;
        if ($posted > 0) {
            return response()->json(['message' => "Record previously posted!"], 400);
        }

        $head = CRJHead::where('BookCode', $brcode)
            ->whereBetween('ordate', [$from, $to])
            ->where('Posted', 1)
            ->first();

        if (!$head) {
            return response()->json(['message' => "Cash Receipts Journal not yet posted!"], 400);
        }

        $sjHead = SJHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$from, $to])
            ->where('Posted', 1)
            ->first();

        if (!$sjHead) {
            return response()->json(['message' => "Sales Journal not yet posted!"], 400);
        }

        $delete = ContractRecord::where('brcode', $brcode)
            ->whereDate('cutoffdate', $from)
            ->get();

        if (count($delete) > 0) {
            $delete->delete();
        }

        $update = CRM::where('BookCode', $brcode)
            ->whereDate('datefrom', $from)
            ->whereDate('dateto', $to)
            ->get();

        if (count($update) > 0) {
            $update->update(['Posted' => 1]);

            if ($update) {
                return response()->json(['message' => "Record Posted Successfuly!"], 400);
            }
        }

    }

    //-Unpost CRM (MIS Access Only)
    public function unpostCotract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        try {
            DB::transaction(function () use ($from, $to, $brcode) {
                $update = CRM::where('BookCode', $brcode)
                    ->whereDate('DateFrom', '>=', $from)
                    ->get();

                if (count($update)) {
                    $update->update(['posted' => 0]);
                }

                $crm = CRM::where('BookCode', $brcode)
                    ->whereDate('DateTo', '>', $to)
                    ->get();
                if (count($crm)) {
                    $crm->delete();
                }

                $record = ContractRecord::where('BookCode', $brcode)
                    ->whereDate('cutoffdate', '=>', $from)
                    ->get();
                if (count($record)) {
                    $record->delete();
                }

            });

            return response()->json(['message' => 'Branch code ' . $brcode . ' from ' . $from . ' to ' . $to . ' successfully unposted!']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

    }

    public function cancelContract(Request $request)
    {
        $contract_no = $request->contract_no;
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        //-- Check if previously posted else tag contract as cancelled

        $posted = CRM::where("brcode", '=', $brcode)
            ->whereDate('datefrom', $from)
            ->where('Posted', 1)
            ->first();

        if ($posted) {
            return response()->json(['message' => 'CRM Record previously posted!'], 400);
        }

        $canceled = CancelContract::select('contractnumber')
            ->where("brcode", '=', $brcode)
            ->whereBetween('cancelDate', [$from, $to])
            ->first();

        if ($canceled) {
            return response()->json(['message' => 'Contract number ' . $contract_no . ' already tag as cancelled!'], 400);
        }

        $crm = CRM::select('ContDate', 'EndBal', 'TrivEndBal', 'Others')
            ->where('BookCode', '=', $brcode)
            ->whereDate('DateTo', '<', $to)
            ->orderBy('UniqueId', 'desc')
            ->first();

        if ($crm) {
            $contractDate = date("Y-m-d", strtotime($crm->ContDate));
            $endBal = $crm->TrivEndBal;
            $contractYear = intval($crm->Others);

            $insert = CancelContract::create([
                'brcode' => $brcode,
                'cancelDate' => $to,
                'ContractDate' => $contractDate,
                'contractnumber' => $contract_no,
                'ContractYear' => $contractYear,
                'lot_bal' => $endBal,
                'triv_bal' => $crm->TrivEndBal,
            ]);

        }

    }

    public function addContract(Request $request)
    {
        $contract_no = $request->contract_no;
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        // return response()->json($request->all());
        if ($request->action == "add") {
            $crj = CRJHead::select('contractnumber')
                ->where("brcode", '=', $brcode)
                ->whereBetween('ordate', [$from, $to])
                ->get();

            if (count($crj) > 0) {
                // return response()->json($crj);
            } else {
                return response()->json(['message' => "Contract number '.$contract_no.' not found on CRJ!"], 400);
            }

            //-- Check if previously posted else add recall contract
            $posted = CRM::where('bookcode', $brcode)
                ->whereDate('datefrom', $from)
                ->where('Posted', 1)
                ->first();

            if ($posted) {
                return response()->json(['message' => 'CRM Record previously posted!'], 400);
            }

            $recall = RecallContract::select('ContNumber')
                ->where('bookcode', $brcode)
                ->whereDate('RecallDate', $from)
                ->first();

            if ($recall) {
                return response()->json(['message' => "Contract number '.$contract_no.' already exist!"], 400);

            } else {
                $insert = RecallContract::create([
                    'BrCode' => $brcode,
                    'RecallDate' => $from,
                    'ContNumber' => $contract_no,
                ]);

                if ($insert) {
                    return response()->json(['message' => 'Contract number ' . $contract_no . ' Successfully Added!']);
                }
                return response()->json(['message' => "already exist!"]);
            }

        }
    }

    public function expansionCRM(Request $request)
    {

        $areaname = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('brcode', $request->brcode)
            ->where('BookCode', '!=', $request->brcode)
            ->whereDate('DateFrom', '>=', $request->date_from)
            ->whereDate('DateTo', '<=', $request->date_to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();

        return response()->json($areaname);

        $branch = LBBranch::select('BusName')
            ->where('brcode', '=', $request->brcode)
            ->get();

        if (count($branch) > 0) {
            return response()->json($branch);
        }

        return response()->json($request->all());

    }
}
