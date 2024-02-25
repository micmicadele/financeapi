<?php

namespace App\Http\Controllers\Finance\CRM;

use App\Http\Controllers\Controller;
use App\Models\Finance\CancelContract;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\CRM;
use App\Models\Finance\DMLot;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JVLot;
use App\Models\Finance\JVSundries;
use App\Models\Finance\RecallContract;
use App\Models\Finance\SJHead;
use App\Models\Finance\SJLot;
use App\Models\Finance\SJTriv;
use App\Models\Libraries\PIS\HoAcct;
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

        $date3 = date("Y", strtotime($to)) . '-' . date("m", strtotime($to));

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
                    $lot = CRJLot::select('paytype', DB::raw('SUM(principal) as principal'))
                        ->whereIn('headuid', function ($query) use ($discontno, $from, $to, $brcode) {
                            $query->select('fin_tbl_crjhead.uid')
                                ->from('fin_tbl_crjhead')
                                ->join('fin_tbl_areagpr', function ($join) {
                                    $join->on('fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                                        ->orOn('fin_tbl_crjhead.brcode', '=', 'fin_tbl_areagpr.bookcode');
                                })
                                ->where('contractnumber', $discontno)
                                ->whereBetween('ordate', [$from, $to])
                                ->where('bookcode', $brcode)
                                ->where('orstatus', 'GOOD');
                        })
                        ->groupBy('paytype')
                        ->get();

                    if (count($lot) > 0) {
                        $sjhead = SJHead::where('contno', '=', $discontno)
                            ->first();

                        $epitag = $sjhead ? 0 : intval($sjhead->epi);
                        $paytype = is_null($sjhead->paytype) ? "" : trim(strtolower(utf8_encode($sjhead->paytype)));
                        $prin = is_null($sjhead->principal) ? 0 : round(floatval($sjhead->principal), 2);

                        if ($discontno != "" && $prin != 0) {
                            foreach ($crmData as $data) {
                                $contno1 = trim($data['ContNumber']);
                                if ($contno1 == $discontno) {
                                    $crjcs = is_null($data["CrjCs"]) ? 0 : round(floatval($data["CrjCs"]), 2);
                                    $crjdp = is_null($data["CrjDp"]) ? 0 : round(floatval($data["CrjDp"]), 2);
                                    $crjfp = is_null($data["CrjFp"]) ? 0 : round(floatval($data["CrjFp"]), 2);
                                    $crjinst = is_null($data["CrjInst"]) ? 0 : round(floatval($data["CrjInst"]), 2);

                                    if ($epitag == 0) {
                                        //-- LOT
                                        if ($paytype == "cash") {
                                            $data["CrjCs"] = round($crjcs + $prin, 2);
                                        } else if ($paytype == "dp") {
                                            $data["CrjDp"] = round($crjdp + $prin, 2);
                                        } else if ($paytype == "fp") {
                                            $data["CrjFp"] = round($crjfp + $prin, 2);
                                        } else if ($paytype == "installment") {
                                            $data["CrjInst"] = round($crjinst + $prin, 2);
                                        } else {
                                            $data["CrjInst"] = round($crjinst + $prin, 2);
                                        }

                                    } else if ($epitag == 1) {
                                        //-- EPI
                                        $data["CrjCs"] = 0;
                                        $data["CrjDp"] = 0;
                                        $data["CrjFp"] = 0;
                                        $data["CrjInst"] = 0;

                                        if ($paytype == "cash") {
                                            $data["EpiCs"] = round($crjcs + $prin, 2);
                                        } else if ($paytype == "dp") {
                                            $data["EpiDp"] = round($crjdp + $prin, 2);
                                        } else if ($paytype == "fp") {
                                            $data["EpiFp"] = round($crjfp + $prin, 2);
                                        } else if ($paytype == "installment") {
                                            $data["EpiInst"] = round($crjinst + $prin, 2);
                                        } else {
                                            $data["EpiInst"] = round($crjinst + $prin, 2);
                                        }

                                    }
                                    break;
                                }
                            }
                        }
                    }

                    //-- Payments (plan)
                    $payments = CRJSundries::selectRaw('credit - debit AS payment, headuid')
                        ->whereIn('headuid', function ($query) use ($brcode, $discontno, $from, $to) {
                            $query->select('fin_tbl_crjhead.uid')
                                ->from('fin_tbl_crjhead')
                                ->join('fin_tbl_areagpr', function ($join) {
                                    $join->on('fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                                        ->orWhere('fin_tbl_crjhead.brcode', '=', 'fin_tbl_areagpr.bookcode');
                                })
                                ->where('fin_tbl_areagpr.bookcode', $brcode)
                                ->where('fin_tbl_crjhead.contractnumber', $discontno)
                                ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
                                ->where('fin_tbl_crjhead.orstatus', 'GOOD');
                        })
                        ->whereIn('acctcode', ['100 200-02', '100 200-03', '100 200-06'])
                        ->get();
                    if (count($payments) > 0) {
                        foreach ($payments as $data) {
                            $prin = is_null($data->payment) ? 0 : round(floatval($data->payment), 2);
                            $muid = trim($data->headuid);
                            $paytype = "fp";

                            if ($muid > 0) {
                                $type = CRJLot::select('paytype')
                                    ->where('headuid', '=', $muid)
                                    ->first();

                                if ($type) {
                                    $paytype = is_null($type->paytype) ? "installment" : trim(strtolower(utf8_encode($type->paytype)));
                                }
                            }

                            if ($discontno != "" && $prin != 0) {
                                foreach ($crmData as $data) {
                                    $contno1 = trim($data["ContNumber"]);
                                    if ($contno1 == $discontno) {
                                        $TrivCaBegBal = is_null($data["TrivSJ"]) ? 0 : round(floatval($data["TrivCaBegBal"]), 2);
                                        $crjcs1 = is_null($data["TrivCs"]) || empty($data["TrivCs"]) ? 0 : round(floatval($data["TrivCs"]), 2);
                                        $crjdp1 = is_null($data["TrivDp"]) || empty($data["TrivDp"]) ? 0 : round(floatval($data["TrivDp"]), 2);
                                        $crjfp1 = is_null($data["TrivFp"]) || empty($data["trivfp"]) ? 0 : round(floatval($data["TrivFp"]), 2);
                                        $crjinst1 = is_null($data["TrivInst"]) || empty($data["TrivInst"]) ? 0 : round(floatval($data["TrivInst"]), 2);

                                        if ($paytype == "cash") {
                                            $data["TrivCs"] = round($crjcs1 + $prin, 2);
                                        } else if ($paytype == "dp") {
                                            $data["TrivDp"] = round($crjdp1 + $prin, 2);
                                        } else if ($paytype == "fp") {
                                            $data["TrivFp"] = round($crjfp1 + $prin, 2);
                                        } else if ($paytype == "installment") {
                                            $data["TrivInst"] = round($crjinst1 + $prin, 2);
                                        } else {
                                            $data["TrivInst"] = round($crjinst1 + $prin, 2);
                                        }

                                        break;
                                    }
                                }
                            }
                        }
                    }

                }

            }
            //-- Adjustments (lot)

            $adjustment = JVLot::select('brcode', 'contractnumber', 'jvnumber', 'principal', 'interest', DB::raw('COUNT(*) AS doble'))
                ->where('brcode', $brcode)
                ->whereBetween('bookdate', [$from, $to])
                ->groupBy('brcode', 'contractnumber', 'jvnumber', 'principal', 'interest')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if (count($adjustment) > 0) {
                foreach ($adjustment as $data) {
                    $cn = trim($data->contractnumber);
                    $jv = trim($data->jvnumber);
                    $principal = floatval($data->principal);
                    $interest = floatval($data->interest);

                    $query = JVLot::select('uid')
                        ->where('brcode', $brcode)
                        ->where('contractnumber', $cn)
                        ->where('jvnumber', $jv)
                        ->where('principal', $principal)
                        ->where('interest', $interest)
                        ->orderBy('uid')
                        ->first();

                    $uid = intval($query->uid);

                    $delete = JVLot::where('brcode', $brcode)
                        ->where('contractnumber', $cn)
                        ->where('jvnumber', $jv)
                        ->where('principal', $principal)
                        ->where('interest', $interest)
                        ->where('uid', '!=', $uid)
                        ->delete();

                }
            }
            $results = JVLot::select('brcode', 'contractnumber', DB::raw("SUBSTRING(jvnumber, 9, 4) AS jv"), 'principal')
                ->where('brcode', $brcode)
                ->whereBetween('bookdate', [$from, $to])
                ->where('principal', '!=', 0)
                ->orderBy('contractnumber')
                ->get();

            if (count($result) > 0) {
                foreach ($result as $data) {
                    $found = 'no';

                    $disbrcode = is_null($data->brcode) ? "" : trim($data->brcode);
                    $contno = is_null($data->contractnumber) ? "" : trim($data->contractnumber);
                    $jvnumber = is_null($data->jv) ? "" : trim($data->jv);
                    $prin = is_null($data->principal) ? 0 : round(floatval($data->principal), 2);

                    if ($contno != "" && $prin != 0) {
                        foreach ($crmData as $array) {
                            $contno1 = trim($array["ContNumber"]);
                            if ($contno1 == $contno) {
                                $found = 'yes';
                                $adj1 = is_null($array["AdjEntry"]) || empty($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                                $newadjentry = round(floatval($adj1 + $prin), 2);

                                $array["AdjEntry"] = $newadjentry;
                                break;
                            }

                        }

                        if ($found == 'no' && $disbrcode != '') {
                            //-- JV Not in previous month of CRM
                            $crm = CRM::where('bookcode', $disbrcode)
                                ->where('ContNumber', $contno)
                                ->whereDate('datefrom', '<', $from)
                                ->orderBy('datefrom', 'DESC')
                                ->first();

                            if ($crm) {
                                $BookCode = is_null($crm->BookCode) ? "" : trim($crm->BookCode);
                                $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                                $Mi = floatval($crm->Mi);
                                $PayMode = trim($crm->PayMode);
                                $AreaId = trim($crm->AreaId);
                                $AreaName = htmlconv(trim($crm->AreaName));
                                $ContYear = intval($crm->Others);
                                $DevCost = intval($crm->DevCost);
                                $PrevBal = is_null($crm->EndBal) ? 0 : round(floatval($crm->EndBal), 2);
                            }
                            if ($AreaId == "ORIG") {
                                $area = DB::table("$brcode1.dbo.tSlLots")
                                    ->select('areaid', 'areaname')
                                    ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                    ->where('fin_tbl_areagpr.brcode', $brcode)
                                    ->where('tSlLots.ContractNumber', $ContNumber)
                                    ->orderBy('fin_tbl_areagpr.areaname')
                                    ->first();

                                $AreaId = ($area->EOF) ? "" : trim($area->areaid);
                                $AreaName = ($area->EOF) ? "" : htmlconv(trim($area->areaname));

                                $arrayData = [
                                    "BrCode" => $disbrcode,
                                    "BookCode" => $BookCode,
                                    "ContNumber" => $contno,
                                    "ContDate" => $ContDate,
                                    "Mi" => $Mi,
                                    "PayMode" => $PayMode,
                                    "BegBal" => "0",
                                    "TrivBegBal" => "0",
                                    "EpiBegBal" => "0",
                                    "CaBegBal" => $PrevBal,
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
                                    "AdjEntry" => $prin,
                                    "TrivAdj" => "0",
                                    "EpiAdj" => "0",
                                    "CaBalAmt" => "0",
                                    "TrivCaBalAmt" => "0",
                                    "EpiCaBalAmt" => "0",
                                    "AreaId" => $AreaId,
                                    "AreaName" => $AreaName,
                                    "ContYear" => $ContYear,
                                    "DevCost" => "0",
                                    "ContStatus" => "JV#" . $jvnumber,
                                ];

                                array_push($arrayData, $crmData);

                            }
                        }
                    }
                }
            }
            //-- Adjustments (plan)
            $adjustment = JVSundries::select('brcode', 'contractnumber', 'jvnumber', 'acctcode', 'debit', 'credit', \DB::raw('COUNT(*) AS doble'))
                ->where('brcode', $brcode)
                ->whereBetween('bookdate', [$from, $to])
                ->groupBy('brcode', 'contractnumber', 'jvnumber', 'acctcode', 'debit', 'credit')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if (count($adjustment) > 0) {
                foreach ($adjustment as $data) {
                    $cn = trim($data->contractnumber);
                    $jv = trim($data->jvnumber);
                    $acctcode = trim($data->acctcode);
                    $debit = floatval($data->debit);
                    $credit = floatval($data->credit);

                    $src = JVSundries::select('uid')
                        ->where('brcode', $brcode)
                        ->where('contractnumber', $cn)
                        ->where('jvnumber', $jv)
                        ->where('acctcode', $acctcode)
                        ->where('debit', $debit)
                        ->where('credit', $credit)
                        ->orderBy('uid')
                        ->first();

                    $uid = intval($src->uid);

                    $delete = JVSundries::where('brcode', $brcode)
                        ->where('contractnumber', $cn)
                        ->where('jvnumber', $jv)
                        ->where('acctcode', $acctcode)
                        ->where('debit', $debit)
                        ->where('credit', $credit)
                        ->where('uid', '!=', $uid)
                        ->delete();

                }
            }
            $jv = JVSundries::select('brcode', 'contractnumber', DB::raw("SUBSTRING(jvnumber, 9, 4) AS jv"), 'credit', 'debit')
                ->whereBetween('bookdate', [$from, $to])
                ->whereIn('acctcode', ['100 200-02', '100 200-03', '100 200-06'])
                ->orderBy('contractnumber')
                ->get();

            if (count($jv) > 0) {
                foreach ($jv as $data) {
                    $found = 'no';
                    $disbrcode = is_null($data->brcode) ? "" : trim($data->brcode);
                    $contno = is_null($data->contractnumber) ? "" : trim($data->contractnumber);
                    $jvnumber = is_null($data->jv) ? "" : trim($data->jv);
                    $lncredit = is_null($data->credit) ? 0 : round(floatval($data->credit), 2);
                    $lndebit = is_null($data->debit) ? 0 : round(floatval($data->debit), 2);
                    $prin = $lndebit;

                    if ($lncredit != 0) {
                        $prin = $lncredit;
                    }

                    if ($found == 'no') {
                        //-- JV Not in previous month of CRM
                        $crm = CRM::where('BookCode', $brcode)
                            ->whereDate('datefrom', '<', $from)
                            ->where('ContNumber', $contno)
                            ->orderBy('datefrom', 'DESC')
                            ->first();

                        if ($crm) {
                            $BookCode = is_null($crm->BookCode) ? "" : trim($crm->BookCode);
                            $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                            $Mi = floatval($crm->Mi);
                            $PayMode = trim($crm->PayMode);
                            $AreaId = trim($crm->AreaId);
                            $AreaName = htmlconv(trim($crm->AreaName));
                            $ContYear = intval($crm->Others);
                            $DevCost = intval($crm->DevCost);
                            $PrevBal = is_null($crm->TrivEndBal) ? 0 : round(floatval($crm->TrivEndBal), 2);

                            $arrayData = [
                                "BrCode" => $disbrcode,
                                "BookCode" => $BookCode,
                                "ContNumber" => $contno,
                                "ContDate" => $ContDate,
                                "Mi" => $Mi,
                                "PayMode" => $PayMode,
                                "BegBal" => "0",
                                "TrivBegBal" => "0",
                                "EpiBegBal" => "0",
                                "CaBegBal" => "0",
                                "TrivCaBegBal" => $PrevBal,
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
                                "TrivAdj" => $prin,
                                "EpiAdj" => "0",
                                "CaBalAmt" => "0",
                                "TrivCaBalAmt" => "0",
                                "EpiCaBalAmt" => "0",
                                "AreaId" => $AreaId,
                                "AreaName" => $AreaName,
                                "ContYear" => $ContYear,
                                "DevCost" => "0",
                                "ContStatus" => "JV#" . $jvnumber,
                            ];

                            array_push($arrayData, $crmData);

                        }
                    }

                }
            }

            //-- Adjustments Not in SL/DM/Recall
            if ($brcode == "018") {
                $db1 = "IARS";
            } else {
                $db1 = "IARS_" . $brcode;
            }

            $jv = JVDvAr::select('contractnumber', DB::raw("SUBSTRING(jvnumber, 9, 4) AS jv"), 'acctcode', DB::raw('(credit-debit) as adjamount'))
                ->where('brcode', $brcode)
                ->whereRaw("LEFT(jvnumber, 7) = '$date3'")
                ->whereRaw("LEFT(acctcode, 7) = '100 200'")
                ->where('contractnumber', '!=', '')
                ->whereNotIn('jvnumber', function ($query) use ($brcode1, $from, $to) {
                    $query->select('RefNumber')
                        ->from("$brcode1.dbo.tSlBody")
                        ->whereRaw("CAST(RefDate as date) >= '$from'")
                        ->whereRaw("CAST(RefDate as date) <= '$to'");
                })
                ->whereNotIn('contractnumber', function ($query) use ($brcode, $from, $to) {
                    $query->select('contractnumber')
                        ->from('fin_tbl_dmlot')
                        ->where('bookcode', $brcode)
                        ->whereRaw("CAST(dmdate as date) >= '$from'")
                        ->whereRaw("CAST(dmdate as date) <= '$to'");
                })
                ->whereNotIn('contractnumber', function ($query) use ($brcode, $from, $to) {
                    $query->select('contractnumber')
                        ->from('fin_tbl_cancelContract')
                        ->whereRaw("CAST(cancelDate as date) >= '$from'")
                        ->whereRaw("CAST(cancelDate as date) <= '$to'");
                })
                ->whereNotIn('contractnumber', function ($query) use ($brcode, $from, $to) {
                    $query->select('ContNumber')
                        ->from('fin_tbl_RecallContract')
                        ->where('BrCode', $brcode)
                        ->whereBetween('RecallDate', [$from, $to]);
                })
                ->orderBy('contractnumber')
                ->get();

            if (count($jv) > 0) {
                foreach ($jv as $data) {
                    $contno = is_null($data->contractnumber) ? "" : trim($data->contractnumber);
                    $jvnumber = is_null($data->jv) ? "" : trim($data->jv);
                    $acctcode = is_null($data->acctcode) ? "" : trim($data->acctcode);
                    $adjamount = is_null($data->adjamount) ? 0 : round(floatval($data->adjamount), 2);
                    $xadjamount = $adjamount;

                    if ($contno != "") {
                        foreach ($crmData as $array) {
                            $contno1 = trim($array["ContNumber"]);

                            $RecallBegBal = !isset($array["CaBegBal"]) ? 0 : round(floatval($array["CaBegBal"]), 2);
                            $RecallTrivBegBal = is_null($array["TrivCaBegBal"]) || empty($array["TrivCaBegBal"]) ? 0 : round(floatval($array["TrivCaBegBal"]), 2);
                            $RecallEpiBegBal = is_null($array["EpiCaBegBal"]) || empty($array["EpiCaBegBal"]) ? 0 : round(floatval($array["EpiCaBegBal"]), 2);
                            $adj1 = !isset($array["JV"]) ? 0 : round(floatval($array["JV"]), 2);
                            $adj2 = !isset($array["TrivJV"]) ? 0 : round(floatval($array["TrivJV"]), 2);
                            $adj3 = !isset($array["EpiJV"]) ? 0 : round(floatval($array["EpiJV"]), 2);
                            $adj1a = !isset($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                            $adj2a = !isset($array["TrivAdj"]) ? 0 : round(floatval($array["TrivAdj"]), 2);
                            $adj3a = !isset($array["EpiAdj"]) ? 0 : round(floatval($array["EpiAdj"]), 2);
                            $contstat = is_null($array["ContStatus"]) || empty($array["ContStatus"]) ? "JV#" . $jvnumber : trim($array["ContStatus"] . " JV#" . $jvnumber);

                            if ($acctcode == '100 200-01' || $acctcode == '100 200-04' || $acctcode == '100 200-05') {
                                if ($RecallBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {$xadjamount *= -1;}
                                    if ($RecallBegBal == $xadjamount) {$adjamount = 0;}
                                }

                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                    $array["JV"] = round(floatval($adj1 + $xadjamount), 2);
                                } elseif ($adjamount > 0) {
                                    $array["AdjEntry"] = round(floatval($adj1a + $xadjamount), 2);
                                }
                            } else if ($acctcode == '100 200-02' || $acctcode == '100 200-03' || $acctcode == '100 200-06') {
                                if ($RecallTrivBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {$xadjamount *= -1;}
                                    if ($RecallTrivBegBal == $xadjamount) {$adjamount = 0;}
                                }

                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                    $array["TrivJV"] = round(floatval($adj2 + $xadjamount), 2);
                                } elseif ($adjamount > 0) {
                                    $array["TrivAdj"] = round(floatval($adj2a + $xadjamount), 2);
                                }
                            } else if ($acctcode == '100 200-07') {
                                if ($RecallEpiBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {$xadjamount *= -1;}
                                    if ($RecallEpiBegBal == $xadjamount) {$adjamount = 0;}
                                }

                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                    $array["EpiJV"] = round(floatval($adj3 + $xadjamount), 2);
                                } elseif ($adjamount > 0) {
                                    $array["EpiAdj"] = round(floatval($adj3a + $xadjamount), 2);
                                }
                            }
                            $array["ContStatus"] = $contstat;
                            break;

                        }
                    }
                }
            }
            //-- DM
            $dmlot = DMLot::select('contractnumber', 'dmnumber', 'lot', 'trivplan')
                ->where('bookcode', $brcode)
                ->where(function ($query) {
                    $query->where('lot', '<>', 0)
                        ->orWhere('trivplan', '<>', 0);
                })
                ->whereBetween('dmdate', [$from, $to])
                ->orderBy('contractnumber')
                ->get();

            if (count($dmlot) > 0) {
                foreach ($dmlot as $data) {
                    $contno = is_null($data->contractnumber) ? "" : trim($data->contractnumber);
                    $dmnumber = is_null($data->dmnumber) ? "" : intval($data->dmnumber);
                    $lotadj = is_null($data->lot) ? 0 : round(floatval($data->lot), 2);
                    $trivplanadj = is_null($data->trivplan) ? 0 : round(floatval($data->trivplan), 2);

                    if ($contno != "") {
                        foreach ($crmData as $array) {
                            $contno1 = trim($array["ContNumber"]);

                            if ($contno1 == $contno) {
                                $adj1 = is_null($array["AdjEntry"]) || empty($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                                $adj2 = is_null($array["TrivAdj"]) || empty($array["TrivAdj"]) ? 0 : round(floatval($array["TrivAdj"]), 2);
                                $contstat = is_null($array["ContStatus"]) || empty($array["ContStatus"]) ? "DM#" . $dmnumber : trim($array["ContStatus"] . " DM#" . $dmnumber);

                                $newadjentry = round(floatval($adj1 + $lotadj), 2);
                                $newtrivadj = round(floatval($adj2 + $trivplanadj), 2);
                                $array["AdjEntry"] = $newadjentry;
                                $array["TrivAdj"] = $newtrivadj;
                                $array["ContStatus"] = $contstat;
                                break;
                            }
                        }
                    }
                }
            }
            //-- Double checking of adjustment if JV are all captured from TFINANCE.tJvDvAr
            $sum = JVDvAr::select('contractnumber', 'acctcode', DB::raw('SUM(credit-debit) as adjamount'))
                ->where('brcode', $brcode)
                ->whereRaw("LEFT(jvnumber, 7) = '$date3'")
                ->whereRaw("LEFT(acctcode, 7) = '100 200'")
                ->where('contractnumber', '!=', '')
                ->groupBy('contractnumber', 'acctcode')
                ->orderBy('contractnumber')
                ->get();

            if (count($sum) > 0) {
                foreach ($sum as $data) {
                    $found = 'no';
                    $contno = is_null($data->contractnumber) ? "" : trim($data->contractnumber);
                    $acctcode = is_null($data->acctcode) ? "" : trim($data->acctcode);
                    $adjamount = is_null($data->adjamount) ? 0 : round(floatval($data->adjamount), 2);
                    $xadjamount = $adjamount;
                    $jvnumber = "";

                    if ($contno != "") {
                        $dvar = JVDvAr::select(DB::raw('DISTINCT(SUBSTRING(jvnumber, 9, 4)) AS jv'))
                            ->where('brcode', $brcode)
                            ->whereRaw("LEFT(jvnumber, 7) = '$date3'")
                            ->whereRaw("LEFT(acctcode, 7) = '100 200'")
                            ->where('contractnumber', $contno)
                            ->get();

                        if (count($dvar) > 0) {
                            foreach ($dvar as $ar) {
                                $jvnumber = is_null($ar->ar) ? "" : $jvnumber . ' ' . "JV#" . trim($ar->ar);
                            }
                        }

                        foreach ($crmData as $crm) {
                            $contno1 = trim($crm["ContNumber"]);

                            if ($contno1 == $contno) {
                                $found = 'yes';
                                $RecallBegBal = !isset($crm["CaBegBal"]) ? 0 : round(floatval($crm["CaBegBal"]), 2);
                                $RecallTrivBegBal = !isset($crm["TrivCaBegBal"]) ? 0 : round(floatval($crm["TrivCaBegBal"]), 2);
                                $RecallEpiBegBal = !isset($crm["EpiCaBegBal"]) ? 0 : round(floatval($crm["EpiCaBegBal"]), 2);
                                $adj1 = !isset($crm["JV"]) ? 0 : round(floatval($crm["JV"]), 2);
                                $adj2 = !isset($crm["TrivJV"]) ? 0 : round(floatval($crm["TrivJV"]), 2);
                                $adj3 = !isset($crm["EpiJV"]) ? 0 : round(floatval($crm["EpiJV"]), 2);
                                $adj1a = !isset($crm["AdjEntry"]) ? 0 : round(floatval($crm["AdjEntry"]), 2);
                                $adj2a = !isset($crm["TrivAdj"]) ? 0 : round(floatval($crm["TrivAdj"]), 2);
                                $adj3a = !isset($crm["EpiAdj"]) ? 0 : round(floatval($crm["EpiAdj"]), 2);
                                $contstat = !isset($crm["ContStatus"]) ? $jvnumber : trim($crm["ContStatus"] . " " . $jvnumber);

                                if ($acctcode == '100 200-01' || $acctcode == '100 200-04' || $acctcode == '100 200-05') {
                                    if ($RecallBegBal > 0) {
                                        //-- Empty adjustment if same value in recall
                                        if ($adjamount < 0) {$xadjamount *= -1;}
                                        if ($RecallBegBal == $xadjamount) {$adjamount = 0;}

                                        $newadjentry1 = round(floatval($adj1 + $adjamount), 2);
                                        if ($adj1 == 0) {$crm["AdjEntry"] = $newadjentry1;} elseif ($adj1 !== $adjamount) {$crm["AdjEntry"] = $adjamount;}

                                    }

                                } else if ($acctcode == '100 200-02' || $acctcode == '100 200-03' || $acctcode == '100 200-06') {
                                    if ($RecallTrivBegBal > 0) {
                                        //-- Empty adjustment if same value in recall
                                        if ($adjamount < 0) {$xadjamount *= -1;}
                                        if ($RecallTrivBegBal == $xadjamount) {$adjamount = 0;}
                                    }
                                    $newadjentry2 = round(floatval($adj2 + $adjamount), 2);
                                    if ($adj2 == 0) {$crm["TrivAdj"] = $newadjentry2;} elseif ($adj2 !== $adjamount) {$crm["TrivAdj"] = $adjamount;}
                                } else if ($acctcode == '100 200-07') {
                                    if ($RecallEpiBegBal > 0) {
                                        //-- Empty adjustment if same value in recall
                                        if ($adjamount < 0) {$xadjamount *= -1;}
                                        if ($RecallEpiBegBal == $xadjamount) {$adjamount = 0;}
                                    }

                                    $newadjentry3 = round(floatval($adj3 + $adjamount), 2);
                                    if ($adj3 == 0) {$crm["EpiAdj"] = $newadjentry3;} elseif ($adj3 !== $adjamount) {$crm["EpiAdj"] = $adjamount;}
                                }

                                $crm["ContStatus"] = $contstat;

                                break;
                            }
                        }

                        if ($found == 'no') {
                            $crm = CRM::where('BookCode', $bookcode)
                                ->where('ContNumber', $contno)
                                ->whereDate('DateFrom', '<', $from)
                                ->orderBy('DateFrom', 'DESC')
                                ->first();

                            if ($crm) {
                                $ContNumber = is_null($crm->BookCode) ? "" : trim($crm->ContNumber);
                                $BookCode = is_null($crm->BookCode) ? "" : trim($crm->BookCode);
                                $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                                $Mi = floatval($crm->Mi);
                                $PayMode = trim($crm->PayMode);
                                $AreaId = trim($crm->AreaId);
                                $AreaName = htmlconv(trim($crm->AreaName));
                                $ContYear = intval($crm->Others);
                                $DevCost = intval($crm->DevCoste);
                                $PrevBal = is_null($crm->EndBal) ? 0 : round(floatval($crm->EndBal), 2);
                                $PrevBalTriv = is_null($crm->TrivEndBal) ? 0 : round(floatval($crm->TrivEndBal), 2);
                                $PrevBalEpi = is_null($crm->EpiEndBal) ? 0 : round(floatval($crm->EpiEndBal), 2);
                                $AdjEntry = $TrivAdj = $EpiAdj = 0;

                                if ($acctcode == '100 200-01') {$AdjEntry = $adjamount;} else if ($acctcode == '100 200-07') {$EpiAdj = $adjamount;} else { $TrivAdj = $adjamount;}

                                if ($AreaId == "ORIG") {
                                    $results = DB::table("$brcode1.dbo.tSlLots")
                                        ->select('areaid', 'areaname')
                                        ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                        ->where('fin_tbl_areagpr.brcode', $brcode)
                                        ->where('tSlLots.ContractNumber', $ContNumber)
                                        ->first();

                                    if ($results) {
                                        $AreaId = trim($results->areaid);
                                        $AreaName = htmlconv(trim($results->areaname));
                                    } else {
                                        $AreaId = "";
                                        $AreaName = "";
                                    }
                                }

                                $arrayData = [
                                    "BrCode" => $brcode,
                                    "BookCode" => $BookCode,
                                    "ContNumber" => $contno,
                                    "ContDate" => $ContDate,
                                    "Mi" => $Mi,
                                    "PayMode" => $PayMode,
                                    "BegBal" => "0",
                                    "TrivBegBal" => "0",
                                    "EpiBegBal" => "0",
                                    "CaBegBal" => $PrevBal,
                                    "TrivCaBegBal" => $PrevBalTriv,
                                    "EpiCaBegBal" => $PrevBalEpi,
                                    "ReBegBal" => "0",
                                    "TrBegBal" => "0",
                                    "UpBegBal" => "0",
                                    "DwBegBal" => "0",
                                    "TrivBegBal" => "0",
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
                                    "AdjEntry" => $AdjEntry,
                                    "TrivAdj" => $TrivAdj,
                                    "EpiAdj" => $EpiAdj,
                                    "CaBalAmt" => "0",
                                    "TrivCaBalAmt" => "0",
                                    "EpiCaBalAmt" => "0",
                                    "AreaId" => $AreaId,
                                    "AreaName" => $AreaName,
                                    "ContYear" => $ContYear,
                                    "DevCost" => "0",
                                    "ContStatus" => $jvnumber,
                                ];

                                array_push($arrayData, $crmData);

                            }

                        }
                    }
                }
            }

            //Gather cancelled contract
            if ($brcode == "018") {
                $db1 = "IARS";
            } else {
                $db1 = "IARS_" . $brcode;
            }

            $cancel = CancelContract::select('contractnumber', 'ContractDate', 'ContractYear', 'lot_bal', 'triv_bal')
                ->whereBetween('canceldate', [$from, $to])
                ->get();

            if (count($cancel) > 0) {
                foreach ($cancel as $data) {
                    $contno = trim($data->contractnumber);
                    $RunBal = round(floatval($data->lot_bal), 2);
                    $RunBalTriv = round(floatval($data->triv_bal), 2);
                    $contDate = date("Y-m-d", strtotime($data->ContractDate));
                    $contyear = intval($data->ContractYear);

                    if ($RunBal >= 0 || $RunBalTriv >= 0) {
                        foreach ($crmData as $array) {
                            if (trim($array["ContNumber"]) == $contno) {
                                $array["CaBalAmt"] = $RunBal;
                                $array["TrivCaBalAmt"] = $RunBalTriv;
                                $array["ContStatus"] = "Cancelled";
                                $recordFound = 'yes';
                                break;
                            }
                        }
                    }
                }
            }

            //-- Checking Final Record Before Saving
            foreach ($crmData as $array) {
                $cContNumber = $array["ContNumber"];
                $cContStatus = trim(substr($array["ContStatus"], 0, 9));
                $ContStatus = trim(substr($array["ContStatus"], 0, 13));
                $rContStatus = trim(substr($array["ContStatus"], 0, 14));
                $uContStatus = trim(substr($array["ContStatus"], 0, 11));

                if ($rContStatus == 'Reinstate from') {
                    $xAdjEntry = is_null($array["AdjEntry"]) || empty($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                    if ($xAdjEntry <= 0) {$xAdjEntry *= -1;}
                    $array["ReBegBal"] = $xAdjEntry;
                    $array["AdjEntry"] = 0;

                    $disCont = trim(substr($array["ContStatus"], 15, 11));

                    foreach ($crmData as $data) {
                        if (trim($data["ContNumber"]) == $disCont) {
                            $xBegBal = is_null($data["BegBal"]) || empty($data["BegBal"]) ? 0 : round(floatval($data["BegBal"]), 2);
                            $xCaBegBal = is_null($data["CaBegBal"]) || empty($data["CaBegBal"]) ? 0 : round(floatval($data["CaBegBal"]), 2);
                            $xReBegBal = is_null($data["ReBegBal"]) || empty($data["ReBegBal"]) ? 0 : round(floatval($data["ReBegBal"]), 2);
                            $xTrBegBal = is_null($data["TrBegBal"]) || empty($data["TrBegBal"]) ? 0 : round(floatval($data["TrBegBal"]), 2);
                            $xUpBegBal = is_null($data["UpBegBal"]) || empty($data["UpBegBal"]) ? 0 : round(floatval($data["UpBegBal"]), 2);
                            $xDwBegBal = is_null($data["DwBegBal"]) || empty($data["DwBegBal"]) ? 0 : round(floatval($data["DwBegBal"]), 2);
                            $xTrivBegBal = is_null($data["TrivBegBal"]) || empty($data["TrivBegBal"]) ? 0 : round(floatval($data["TrivBegBal"]), 2);
                            $xTrivCaBegBal = is_null($data["TrivCaBegBal"]) || empty($data["TrivCaBegBal"]) ? 0 : round(floatval($data["TrivCaBegBal"]), 2);
                            $xSJ = is_null($data["SJ"]) || empty($data["SJ"]) ? 0 : round(floatval($data["SJ"]), 2);
                            $xTrivSJ = is_null($data["TrivSJ"]) || empty($data["TrivSJ"]) ? 0 : round(floatval($data["TrivSJ"]), 2);
                            $xCrjCs = is_null($data["CrjCs"]) || empty($data["CrjCs"]) ? 0 : round(floatval($data["CrjCs"]), 2);
                            $xTrivCs = is_null($data["TrivCs"]) || empty($data["TrivCs"]) ? 0 : round(floatval($data["TrivCs"]), 2);
                            $xCrjDp = is_null($data["CrjDp"]) || empty($data["CrjDp"]) ? 0 : round(floatval($data["CrjDp"]), 2);
                            $xTrivDp = is_null($data["TrivDp"]) || empty($data["TrivDp"]) ? 0 : round(floatval($data["TrivDp"]), 2);
                            $xCrjFp = is_null($data["CrjFp"]) || empty($data["CrjFp"]) ? 0 : round(floatval($data["CrjFp"]), 2);
                            $xTrivFp = is_null($data["TrivFp"]) || empty($data["TrivFp"]) ? 0 : round(floatval($data["TrivFp"]), 2);
                            $xCrjInst = is_null($data["CrjInst"]) || empty($data["CrjInst"]) ? 0 : round(floatval($data["CrjInst"]), 2);
                            $xTrivInst = is_null($data["TrivInst"]) || empty($data["TrivInst"]) ? 0 : round(floatval($data["TrivInst"]), 2);
                            $xAdjEntry = is_null($data["AdjEntry"]) || empty($data["AdjEntry"]) ? 0 : round(floatval($data["AdjEntry"]), 2);
                            $xTrivAdj = is_null($data["TrivAdj"]) || empty($data["TrivAdj"]) ? 0 : round(floatval($data["TrivAdj"]), 2);
                            //$xContStatus = is_null($data["ContStatus"]) || empty($data["ContStatus"])?"Reinstate to ".$cContNumber:trim($data["ContStatus"]." Reinstate to ".$cContNumber);
                            $xContStatus = "Reinstate to " . $cContNumber;

                            $xCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                            $xTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                            $data["CaBalAmt"] = $xCaBalAmt;
                            $data["TrivCaBalAmt"] = $xTrivCaBalAmt;
                            $data["ContStatus"] = $xContStatus;

                            break;
                        }
                    }

                }

                if ($ContStatus == 'Transferred t') {
                    $disCont = trim(substr($array["ContStatus"], 15, 11));

                    foreach ($crmData as $data) {
                        if (trim($data["ContNumber"]) == $cContNumber) {
                            $xBegBal = is_null($data["BegBal"]) || empty($data["BegBal"]) ? 0 : round(floatval($data["BegBal"]), 2);
                            $xCaBegBal = is_null($data["CaBegBal"]) || empty($data["CaBegBal"]) ? 0 : round(floatval($data["CaBegBal"]), 2);
                            $xReBegBal = is_null($data["ReBegBal"]) || empty($data["ReBegBal"]) ? 0 : round(floatval($data["ReBegBal"]), 2);
                            $xTrBegBal = is_null($data["TrBegBal"]) || empty($data["TrBegBal"]) ? 0 : round(floatval($data["TrBegBal"]), 2);
                            $xUpBegBal = is_null($data["UpBegBal"]) || empty($data["UpBegBal"]) ? 0 : round(floatval($data["UpBegBal"]), 2);
                            $xDwBegBal = is_null($data["DwBegBal"]) || empty($data["DwBegBal"]) ? 0 : round(floatval($data["DwBegBal"]), 2);
                            $xTrivBegBal = is_null($data["TrivBegBal"]) || empty($data["TrivBegBal"]) ? 0 : round(floatval($data["TrivBegBal"]), 2);
                            $xTrivCaBegBal = is_null($data["TrivCaBegBal"]) || empty($data["TrivCaBegBal"]) ? 0 : round(floatval($data["TrivCaBegBal"]), 2);
                            $xSJ = is_null($data["SJ"]) || empty($data["SJ"]) ? 0 : round(floatval($data["SJ"]), 2);
                            $xTrivSJ = is_null($data["TrivSJ"]) || empty($data["TrivSJ"]) ? 0 : round(floatval($data["TrivSJ"]), 2);
                            $xCrjCs = is_null($data["CrjCs"]) || empty($data["CrjCs"]) ? 0 : round(floatval($data["CrjCs"]), 2);
                            $xTrivCs = is_null($data["TrivCs"]) || empty($data["TrivCs"]) ? 0 : round(floatval($data["TrivCs"]), 2);
                            $xCrjDp = is_null($data["CrjDp"]) || empty($data["CrjDp"]) ? 0 : round(floatval($data["CrjDp"]), 2);
                            $xTrivDp = is_null($data["TrivDp"]) || empty($data["TrivDp"]) ? 0 : round(floatval($data["TrivDp"]), 2);
                            $xCrjFp = is_null($data["CrjFp"]) || empty($data["CrjFp"]) ? 0 : round(floatval($data["CrjFp"]), 2);
                            $xTrivFp = is_null($data["TrivFp"]) || empty($data["TrivFp"]) ? 0 : round(floatval($data["TrivFp"]), 2);
                            $xCrjInst = is_null($data["CrjInst"]) || empty($data["CrjInst"]) ? 0 : round(floatval($data["CrjInst"]), 2);
                            $xTrivInst = is_null($data["TrivInst"]) || empty($data["TrivInst"]) ? 0 : round(floatval($data["TrivInst"]), 2);
                            $xAdjEntry = is_null($data["AdjEntry"]) || empty($data["AdjEntry"]) ? 0 : round(floatval($data["AdjEntry"]), 2);
                            $xTrivAdj = is_null($data["TrivAdj"]) || empty($data["TrivAdj"]) ? 0 : round(floatval($data["TrivAdj"]), 2);

                            $xCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                            $xTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                            $rec["CaBalAmt"] = $xCaBalAmt;
                            $rec["TrivCaBalAmt"] = $xTrivCaBalAmt;

                            if (($xCaBalAmt + $xTrivCaBalAmt) > 0) {
                                foreach ($crmData as $rectransfer) {
                                    if (trim($rectransfer["ContNumber"]) == $disCont) {
                                        $rectransfer["TrBegBal"] = $xCaBalAmt + $xTrivCaBalAmt;
                                        break;
                                    }
                                }
                            }

                            break;
                        }
                    }
                }

                if ($uContStatus == 'Upgraded to') {
                    $disCont = trim(substr($array["ContStatus"], 12, 11));
                    foreach ($crmData as $data) {
                        if (trim($data["ContNumber"]) == $cContNumber) {
                            $xBegBal = is_null($data["BegBal"]) || empty($data["BegBal"]) ? 0 : round(floatval($data["BegBal"]), 2);
                            $xCaBegBal = is_null($data["CaBegBal"]) || empty($data["CaBegBal"]) ? 0 : round(floatval($data["CaBegBal"]), 2);
                            $xReBegBal = is_null($data["ReBegBal"]) || empty($data["ReBegBal"]) ? 0 : round(floatval($data["ReBegBal"]), 2);
                            $xTrBegBal = is_null($data["TrBegBal"]) || empty($data["TrBegBal"]) ? 0 : round(floatval($data["TrBegBal"]), 2);
                            $xUpBegBal = is_null($data["UpBegBal"]) || empty($data["UpBegBal"]) ? 0 : round(floatval($data["UpBegBal"]), 2);
                            $xDwBegBal = is_null($data["DwBegBal"]) || empty($data["DwBegBal"]) ? 0 : round(floatval($data["DwBegBal"]), 2);
                            $xTrivBegBal = is_null($data["TrivBegBal"]) || empty($data["TrivBegBal"]) ? 0 : round(floatval($data["TrivBegBal"]), 2);
                            $xTrivCaBegBal = is_null($data["TrivCaBegBal"]) || empty($data["TrivCaBegBal"]) ? 0 : round(floatval($data["TrivCaBegBal"]), 2);
                            $xSJ = is_null($data["SJ"]) || empty($data["SJ"]) ? 0 : round(floatval($data["SJ"]), 2);
                            $xTrivSJ = is_null($data["TrivSJ"]) || empty($data["TrivSJ"]) ? 0 : round(floatval($data["TrivSJ"]), 2);
                            $xCrjCs = is_null($data["CrjCs"]) || empty($data["CrjCs"]) ? 0 : round(floatval($data["CrjCs"]), 2);
                            $xTrivCs = is_null($data["TrivCs"]) || empty($data["TrivCs"]) ? 0 : round(floatval($data["TrivCs"]), 2);
                            $xCrjDp = is_null($data["CrjDp"]) || empty($data["CrjDp"]) ? 0 : round(floatval($data["CrjDp"]), 2);
                            $xTrivDp = is_null($data["TrivDp"]) || empty($data["TrivDp"]) ? 0 : round(floatval($data["TrivDp"]), 2);
                            $xCrjFp = is_null($data["CrjFp"]) || empty($data["CrjFp"]) ? 0 : round(floatval($data["CrjFp"]), 2);
                            $xTrivFp = is_null($data["TrivFp"]) || empty($data["TrivFp"]) ? 0 : round(floatval($data["TrivFp"]), 2);
                            $xCrjInst = is_null($data["CrjInst"]) || empty($data["CrjInst"]) ? 0 : round(floatval($data["CrjInst"]), 2);
                            $xTrivInst = is_null($data["TrivInst"]) || empty($data["TrivInst"]) ? 0 : round(floatval($data["TrivInst"]), 2);
                            $xAdjEntry = is_null($data["AdjEntry"]) || empty($data["AdjEntry"]) ? 0 : round(floatval($data["AdjEntry"]), 2);
                            $xTrivAdj = is_null($data["TrivAdj"]) || empty($data["TrivAdj"]) ? 0 : round(floatval($data["TrivAdj"]), 2);

                            $xCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                            $xTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                            $data["CaBalAmt"] = $xCaBalAmt;
                            $data["TrivCaBalAmt"] = $xTrivCaBalAmt;

                            if (($xCaBalAmt + $xTrivCaBalAmt) > 0) {
                                foreach ($crmData as &$recupgrade) {
                                    if (trim($recupgrade["ContNumber"]) == $disCont) {
                                        $recupgrade["UpBegBal"] = $xCaBalAmt + $xTrivCaBalAmt;
                                        break;
                                    }
                                }
                            }

                            break;
                        }
                    }
                }

                if ($cContStatus == 'Cancelled') {
                    foreach ($crmData as $data) {
                        if (trim($data["ContNumber"]) == $cContNumber) {
                            $xBegBal = is_null($data["BegBal"]) || empty($data["BegBal"]) ? 0 : round(floatval($data["BegBal"]), 2);
                            $xTrivBegBal = is_null($data["TrivBegBal"]) || empty($data["TrivBegBal"]) ? 0 : round(floatval($data["TrivBegBal"]), 2);
                            $xEpiBegBal = is_null($data["EpiBegBal"]) || empty($data["EpiBegBal"]) ? 0 : round(floatval($data["EpiBegBal"]), 2);
                            $xCaBegBal = is_null($data["CaBegBal"]) || empty($data["CaBegBal"]) ? 0 : round(floatval($data["CaBegBal"]), 2);
                            $xTrivCaBegBal = is_null($data["TrivCaBegBal"]) || empty($data["TrivCaBegBal"]) ? 0 : round(floatval($data["TrivCaBegBal"]), 2);
                            $xEpiCaBegBal = is_null($data["EpiCaBegBal"]) || empty($data["EpiCaBegBal"]) ? 0 : round(floatval($data["EpiCaBegBal"]), 2);
                            $xReBegBal = is_null($data["ReBegBal"]) || empty($data["ReBegBal"]) ? 0 : round(floatval($data["ReBegBal"]), 2);
                            $xTrBegBal = is_null($data["TrBegBal"]) || empty($data["TrBegBal"]) ? 0 : round(floatval($data["TrBegBal"]), 2);
                            $xUpBegBal = is_null($data["UpBegBal"]) || empty($data["UpBegBal"]) ? 0 : round(floatval($data["UpBegBal"]), 2);
                            $xDwBegBal = is_null($data["DwBegBal"]) || empty($data["DwBegBal"]) ? 0 : round(floatval($data["DwBegBal"]), 2);
                            $xSJ = is_null($data["SJ"]) || empty($data["SJ"]) ? 0 : round(floatval($data["SJ"]), 2);
                            $xTrivSJ = is_null($data["TrivSJ"]) || empty($data["TrivSJ"]) ? 0 : round(floatval($data["TrivSJ"]), 2);
                            $xEpiSJ = is_null($data["EpiSJ"]) || empty($data["EpiSJ"]) ? 0 : round(floatval($data["EpiSJ"]), 2);
                            $xCrjCs = is_null($data["CrjCs"]) || empty($data["CrjCs"]) ? 0 : round(floatval($data["CrjCs"]), 2);
                            $xTrivCs = is_null($data["TrivCs"]) || empty($data["TrivCs"]) ? 0 : round(floatval($data["TrivCs"]), 2);
                            $xEpiCs = is_null($data["EpiCs"]) || empty($data["EpiCs"]) ? 0 : round(floatval($data["EpiCs"]), 2);
                            $xCrjDp = is_null($data["CrjDp"]) || empty($data["CrjDp"]) ? 0 : round(floatval($data["CrjDp"]), 2);
                            $xTrivDp = is_null($data["TrivDp"]) || empty($data["TrivDp"]) ? 0 : round(floatval($data["TrivDp"]), 2);
                            $xEpiDp = is_null($data["EpiDp"]) || empty($data["EpiDp"]) ? 0 : round(floatval($data["EpiDp"]), 2);
                            $xCrjFp = is_null($data["CrjFp"]) || empty($data["CrjFp"]) ? 0 : round(floatval($data["CrjFp"]), 2);
                            $xTrivFp = is_null($data["TrivFp"]) || empty($data["TrivFp"]) ? 0 : round(floatval($data["TrivFp"]), 2);
                            $xEpiFp = is_null($data["EpiFp"]) || empty($data["EpiFp"]) ? 0 : round(floatval($data["EpiFp"]), 2);
                            $xCrjInst = is_null($data["CrjInst"]) || empty($data["CrjInst"]) ? 0 : round(floatval($data["CrjInst"]), 2);
                            $xTrivInst = is_null($data["TrivInst"]) || empty($data["TrivInst"]) ? 0 : round(floatval($data["TrivInst"]), 2);
                            $xEpiInst = is_null($data["EpiInst"]) || empty($data["EpiInst"]) ? 0 : round(floatval($data["EpiInst"]), 2);
                            $xAdjEntry = is_null($data["AdjEntry"]) || empty($data["AdjEntry"]) ? 0 : round(floatval($data["AdjEntry"]), 2);
                            $xTrivAdj = is_null($data["TrivAdj"]) || empty($data["TrivAdj"]) ? 0 : round(floatval($data["TrivAdj"]), 2);
                            $xEpiAdj = is_null($data["EpiAdj"]) || empty($data["EpiAdj"]) ? 0 : round(floatval($data["EpiAdj"]), 2);
                            $xCaBalAmt = is_null($data["CaBalAmt"]) || empty($data["CaBalAmt"]) ? 0 : round(floatval($data["CaBalAmt"]), 2);
                            $xTrivCaBalAmt = is_null($data["TrivCaBalAmt"]) || empty($data["TrivCaBalAmt"]) ? 0 : round(floatval($data["TrivCaBalAmt"]), 2);
                            $xEpiCaBalAmt = is_null($data["EpiCaBalAmt"]) || empty($data["EpiCaBalAmt"]) ? 0 : round(floatval($data["EpiCaBalAmt"]), 2);

                            $nCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                            $nTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                            $nEpiCaBalAmt = round(floatval(($xEpiBegBal + $xEpiCaBegBal + $xEpiSJ) - ($xEpiCs + $xEpiDp + $xEpiFp + $xEpiInst + $xEpiAdj)), 2);

                            if ($nCaBalAmt == 0) {$nCaBalAmt = $xCaBalAmt;}
                            if ($nTrivCaBalAmt == 0) {$nTrivCaBalAmt = $xTrivCaBalAmt;}
                            if ($nCaBalAmt == $xAdjEntry) {$data["AdjEntry"] = 0;
                                $nCaBalAmt = $xAdjEntry;}
                            if ($nTrivCaBalAmt == $xTrivAdj) {$data["TrivAdj"] = 0;
                                $nTrivCaBalAmt = $xTrivAdj;}
                            if ($nEpiCaBalAmt == $xEpiCaBalAmt) {$data["EpiAdj"] = 0;
                                $nEpiCaBalAmt = $xEpiCaBalAmt;}
                            $data["CaBalAmt"] = $nCaBalAmt;
                            $data["TrivCaBalAmt"] = $nTrivCaBalAmt;
                            $data["EpiCaBalAmt"] = $nEpiCaBalAmt;

                            break;
                        }
                    }
                }

            }

            //-- Saving Extracted Record
            foreach ($crmData as $row) {
                $xBrCode = $row["BrCode"];
                $xBookCode = $row["BookCode"];
                $xContNumber = $row["ContNumber"];
                $xContDate = $row["ContDate"];
                $xMi = $row["Mi"];
                $xPayMode = $row["PayMode"];
                $xBegBal = $row["BegBal"];
                $xTrivBegBal = $row["TrivBegBal"];
                $xEpiBegBal = $row["EpiBegBal"];
                $xCaBegBal = $row["CaBegBal"];
                $xTrivCaBegBal = $row["TrivCaBegBal"];
                $xEpiCaBegBal = $row["EpiCaBegBal"];
                $xReBegBal = $row["ReBegBal"];
                $xTrBegBal = $row["TrBegBal"];
                $xUpBegBal = $row["UpBegBal"];
                $xDwBegBal = $row["DwBegBal"];
                $xJV = $row["JV"];
                $xSJ = $row["SJ"];
                $xTrivSJ = $row["TrivSJ"];
                $xEpiSJ = $row["EpiSJ"];
                $xCrjCs = $row["CrjCs"];
                $xTrivCs = $row["TrivCs"];
                $xEpiCs = $row["EpiCs"];
                $xCrjDp = $row["CrjDp"];
                $xTrivDp = $row["TrivDp"];
                $xEpiDp = $row["EpiDp"];
                $xCrjFp = $row["CrjFp"];
                $xTrivFp = $row["TrivFp"];
                $xEpiFp = $row["EpiFp"];
                $xCrjInst = $row["CrjInst"];
                $xTrivInst = $row["TrivInst"];
                $xEpiInst = $row["EpiInst"];
                $xAdjEntry = $row["AdjEntry"];
                $xTrivAdj = $row["TrivAdj"];
                $xEpiAdj = $row["EpiAdj"];
                $xCaBalAmt = $row["CaBalAmt"];
                $xTrivCaBalAmt = $row["TrivCaBalAmt"];
                $xEpiCaBalAmt = $row["EpiCaBalAmt"];
                $xAreaId = $row["AreaId"];
                $xAreaName = str_replace("Ñ", "N", htmlSave($row["AreaName"]));
                $xContYear = $row["ContYear"];
                $xDevCost = $row["DevCost"];
                $xContStatus = $row["ContStatus"];
                //Updating Ending Balances
                $xEndBal = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry + $xCaBalAmt)), 2);
                $xTrivEndBal = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj + $xTrivCaBalAmt)), 2);
                $xEpiEndBal = round(floatval(($xEpiBegBal + $xEpiCaBegBal + $xEpiSJ) - ($xEpiCs + $xEpiDp + $xEpiFp + $xEpiInst + $xEpiAdj + $xEpiCaBalAmt)), 2);

                $insert = CRM::create([
                    'BrCode' => $xBrCode,
                    'BookCode' => $xBookCode,
                    'ContNumber' => $xContNumber,
                    'ContDate' => $xContDate,
                    'Mi' => $xMi,
                    'PayMode' => $xPayMode,
                    'BegBal' => $xBegBal,
                    'TrivBegBal' => $xTrivBegBal,
                    'EpiBegBal' => $xEpiBegBal,
                    'CaBegBal' => $xCaBegBal,
                    'TrivCaBegBal' => $xTrivCaBegBal,
                    'EpiCaBegBal' => $xEpiCaBegBal,
                    'ReBegBal' => $xReBegBal,
                    'TrBegBal' => $xTrBegBal,
                    'UpBegBal' => $xUpBegBal,
                    'DwBegBal' => $xDwBegBal,
                    'SJ' => $xSJ,
                    'TrivSJ' => $xTrivSJ,
                    'EpiSJ' => $xEpiSJ,
                    'CrjCs' => $xCrjCs,
                    'TrivCs' => $xTrivCs,
                    'EpiCs' => $xEpiCs,
                    'CrjDp' => $xCrjDp,
                    'TrivDp' => $xTrivDp,
                    'EpiDp' => $xEpiDp,
                    'CrjFp' => $xCrjFp,
                    'TrivFp' => $xTrivFp,
                    'EpiFp' => $xEpiFp,
                    'CrjInst' => $xCrjInst,
                    'TrivInst' => $xTrivInst,
                    'EpiInst' => $xEpiInst,
                    'AdjEntry' => $xAdjEntry,
                    'TrivAdj' => $xTrivAdj,
                    'EpiAdj' => $xEpiAdj,
                    'CaBalAmt' => $xCaBalAmt,
                    'TrivCaBalAmt' => $xTrivCaBalAmt,
                    'EpiCaBalAmt' => $xEpiCaBalAmt,
                    'EndBal' => $xEndBal,
                    'TrivEndBal' => $xTrivEndBal,
                    'EpiEndBal' => $xEpiEndBal,
                    'ContStatus' => $xContStatus,
                    'DateFrom' => $from,
                    'DateTo' => $to,
                    'AreaId' => $xAreaId,
                    'AreaName' => $xAreaName,
                    'Others' => $xContYear,
                    'Posted' => 0,
                    'DevCost' => $xDevCost,
                ]);

            }
        }

    }

    public function recallContract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;
        $contract_no = $request->contract_no;

        $arrcn = explode("-", $contract_no);
        $arrbrcode = $arrcn[0];
        $arrcontract = $arrcn[1];

        if (strlen($arrbrcode) != 3) {
            return response()->json(['message' => "Invalid contract number format!"], 400);
        }

        if (strlen($arrcontract) != 7) {
            return response()->json(['message' => "Invalid contract number format!"], 400);
        }

        //-- Check if included on CRJ
        $crjHead = CRJHead::select('contractnumber')
            ->where('brcode', '=', $brcode)
            ->whereBetween('ordate', [$from, $to])
            ->get();

        //if the selectect contract no. not found on crjhead
        if (count($crjHead) > 0) {

        } else {
            return response()->json(['message' => "Contract number ' . $contract_no . ' not found on CRJ!"], 400);
        }

        //-- Check if previously posted else add recall contract
        $check = CRM::select('Posted')
            ->where('BookCode', '=', $brcode)
            ->where('DateFrom', '=', $from)
            ->where('Posted', '=', 1)
            ->first();
        if ($check) {
            return response()->json(['message' => "CRM Record previously posted!"], 400);
        }

        $recall = RecallContract::where('BrCode', '=', $brcode)
            ->where('ContNumber', '=', $contract_no)
            ->whereDate('RecallDate', '=', $from)
            ->first();

        if ($recall) {
            return response()->json(['message' => "Contract number ' . $contract_no . ' already exist!"], 400);
        }

        $insert = RecallContract::create([
            'BrCode' => $brcode,
            'RecallDate' => $from,
            'ContNumber' => $contract_no,
        ]);

        if ($insert) {
            return response()->json(['message' => "Contract number ' . $contract_no . ' Successfully Added!"]);
        }

    }

    public function postContract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $datex = date("m/Y", strtotime($from));
        $datey = date("m/Y", strtotime($to));
        $brcode = $request->brcode;
        $previousdate1 = date('Y-m-d', strtotime('-1 month', strtotime($from)));

        if ($datex != $datey) {
            return response()->json(['message' => "Invalid date range!"], 400);
        }

        $previous = CRM::where('BookCode', $brcode)
            ->where('Posted', 1)
            ->whereDate('DateFrom', $previousdate1)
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
            ->where('posted', 1)
            ->first();

        if (!$sjHead) {
            return response()->json(['message' => "Sales Journal not yet posted!"], 400);
        }

        $delete = ContractRecord::where('brcode', $brcode)
            ->whereDate('cutoffdate', $from)
            ->delete();

        $update = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', $from)
            ->whereDate('DateTo', $to)
            ->update(['Posted' => 1]);

        if ($update) {
            return response()->json(['message' => "Record Posted Successfuly!"], 400);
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
                // Update CRM records
                $update = CRM::where('BookCode', $brcode)
                    ->whereDate('DateFrom', '>=', $from)
                    ->update(['posted' => 0]);

                // Delete CRM records
                $crm = CRM::where('BookCode', $brcode)
                    ->whereDate('DateTo', '>', $to)
                    ->delete();

                // Delete ContractRecord records
                $record = ContractRecord::where('brcode', $brcode)
                    ->whereDate('cutoffdate', '>=', $from)
                    ->delete();
            });

            return response()->json(['message' => 'Branch code ' . $brcode . ' from ' . $from . ' to ' . $to . ' successfully unposted!']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

    }

    public function cancelContract(Request $request)
    {
        // return response()->json($request->all());
        $contract_no = $request->contract_no;
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        //-- Check if previously posted else tag contract as cancelled
        $posted = CRM::where("BrCode", '=', $brcode)
            ->whereDate('DateFrom', $from)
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

            if ($insert) {
                return response()->json(['message' => 'Contract number ' . $contract_no . ' Successfully Tagged as Cancelled!']);
            }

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

    public function generalFunction(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->brcode;

        $update = CRM::where('bookcode', $brcode)
            ->where('datefrom', $from)
            ->where('dateto', $to)
            ->where(function ($query) {
                $query->whereNull('Others')
                    ->orWhere('Others', 0);
            })
            ->update(['Others' => DB::raw('YEAR(Contdate)')]);

        //-- REMOVED UNWANTED CONTRACT

        $delete = CRM::where('brcode', $brcode)
            ->whereRaw("CAST(DateFrom AS DATE) >= '$from'")
            ->whereRaw("CAST(DateTo AS DATE) <= '$to'")
            ->where('BegBal', 0)
            ->where('TrivBegBal', 0)
            ->where('EpiBegBal', 0)
            ->where('CaBegBal', 0)
            ->where('TrivCaBegBal', 0)
            ->where('EpiCaBegBal', 0)
            ->where('ReBegBal', 0)
            ->where('TrBegBal', 0)
            ->where('UpBegBal', 0)
            ->where('DwBegBal', 0)
            ->where('SJ', 0)
            ->where('TrivSJ', 0)
            ->where('EpiSJ', 0)
            ->where('CrjCs', 0)
            ->where('TrivCs', 0)
            ->where('EpiCs', 0)
            ->where('CrjDp', 0)
            ->where('TrivDp', 0)
            ->where('EpiDp', 0)
            ->where('CrjFp', 0)
            ->where('TrivFp', 0)
            ->where('EpiFp', 0)
            ->where('CrjInst', 0)
            ->where('TrivInst', 0)
            ->where('EpiInst', 0)
            ->where('AdjEntry', 0)
            ->where('TrivAdj', 0)
            ->where('EpiAdj', 0)
            ->where('CaBalAmt', 0)
            ->where('TrivCaBalAmt', 0)
            ->where('EpiCaBalAmt', 0)
            ->where('EndBal', 0)
            ->where('TrivEndBal', 0)
            ->where('EpiEndBal', 0)
            ->where('ContStatus', '')
            ->delete();

        $duplicates = CRM::select('BookCode', 'ContNumber', DB::raw('COUNT(*) AS doble'))
            ->where('brcode', $brcode)
            ->whereRaw("CAST(DateFrom AS DATE) >= '$from'")
            ->whereRaw("CAST(DateTo AS DATE) <= '$to'")
            ->groupBy('BookCode', 'ContNumber')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if (count($duplicates) > 0) {
            foreach ($duplicates as $duplicate) {
                $cn = trim($duplicate->ContNumber);

                $id = CRM::where('brcode', $brcode)
                    ->where('ContNumber', $cn)
                    ->whereRaw("CAST(DateFrom AS DATE) >= '$from'")
                    ->whereRaw("CAST(DateTo AS DATE) <= '$to'")
                    ->orderBy('ContNumber')
                    ->orderBy('UniqueId')
                    ->value('UniqueId');

                $UniqueId = intval($id->UniqueId);

                $delete = CRM::where('brcode', $brcode)
                    ->where('ContNumber', $cn)
                    ->where('UniqueId', '!=', $UniqueId)
                    ->whereRaw("CAST(DateFrom AS DATE) >= '$from'")
                    ->whereRaw("CAST(DateTo AS DATE) <= '$to'")
                    ->delete();
            }
        }

    }

    public function getBrach($brcode, $empid)
    {

        function checker($data)
        {
            if (count($data) > 0) {
                return response()->json($data);
            }
            return response()->json(['message' => 'No Record Found!'], 400);
        }

        if ($empid == 168) {
            $branch = LBBranch::select('brcode', 'brloc')
                ->whereIn('brcode', ['004', '019'])
                ->get();

            return checker($branch);

        } else {
            if ($brcode == "001") {
                $branch = HoAcct::select('brcode', 'brname as brloc')
                    ->where('empid', $empid)
                    ->orderBy('brname', 'asc')
                    ->get();

                return checker($branch);
            } else {
                $branch = LBBranch::select('brcode', 'brloc')
                    ->where('brcode', $brcode)
                    ->get();
                return checker($branch);
            }
        }

    }

}
