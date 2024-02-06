<?php

namespace App\Http\Controllers\Finance\CRM;

use App\Http\Controllers\Controller;
use App\Models\Finance\CancelContract;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\CRJHead;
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
