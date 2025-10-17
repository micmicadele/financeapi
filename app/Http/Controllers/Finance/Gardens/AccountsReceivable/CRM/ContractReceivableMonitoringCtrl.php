<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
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
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractReceivableMonitoringCtrl extends Controller
{


    public function templateData()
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

    public function trimData($value)
    {
        return is_null($value) ? '' : trim($value);
    }
    public function convertToFloat($data)
    {
        return is_null($data) ? 0 : floatval($data);
    }
    public function roundOffFloat($data, $precision = 2)
    {
        return is_null($data) ? 0 : round(floatval($data), $precision);
    }

    public function roundSum($a, $b, $precision = 2)
    {
        return round(floatval($a) + floatval($b), $precision);
    }

    public function amountChecker($data, $precision = 2)
    {
        return is_null($data) || empty($data) ? 0 : round(floatval($data), $precision);
    }

    function getTrimmedSubstr($string, $length)
    {
        return trim(substr($string, 0, $length));
    }

    public function mergeObject($template, $comparison)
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


    public function mergeData($filledData)
    {
        $resultArry = [];
        foreach ($filledData as $item) {
            $mergedData = array_merge($this->templateData(), (array) $item);
            $resultArry[] = $mergedData;
        }
        return $resultArry;
    }

    public function arrayAmountCheker($data)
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
            "TrivAdj"
        ];


        foreach ($fields as $field) {
            $key = 'x' . $field;
            $xValues[$key] = $this->amountChecker($data[$field] ?? null);
        }

        return $xValues;
    }

    public function checkPrevMonth($brcode, $prevmonth)
    {
        $initial_crm = CRM::where('BookCode', $brcode);
        if ((clone $initial_crm)->whereDate("datefrom", $prevmonth)->where("Posted", 1)->first()) return 1;
        if ((clone $initial_crm)->count() <= 0) return 1;
        return 0;
    }

    public function getSJ($brcode, $dates, $crm)
    {
        ["date_from" => $date_from, "date_to" => $date_to] = $dates;
        $sj = $crm;
        $util = new UtilitiesCtrl();
        $sjdata = SJHead::selectRaw("DISTINCT(fin_tbl_sjhead.uid) as uid, contno, contdate, instamt, prevcp, prevcn, fin_tbl_sjlot.areaid, fin_tbl_sjlot.areaname, transtype, fin_tbl_areagpr.brcode, bookcode, epi")
            ->leftJoin("fin_tbl_sjlot", "fin_tbl_sjhead.uid", "=", "fin_tbl_sjlot.headuid")
            ->join("fin_tbl_areagpr", "fin_tbl_sjlot.areaid", "=", "fin_tbl_areagpr.areaid")
            ->where("bookcode", $brcode)->whereBetween("contdate", [$date_from, $date_to])
            ->orderBy("contno")
            ->get();

        if (count($sjdata) <= 0) return $sj;
        foreach ($sjdata as $data) {
            $initial_data = [
                "BrCode" => trim($data->brcode),
                "BookCode" => trim($data->bookcode),
                "ContNumber" => trim($data->contno),
                "ContDate" => Carbon::parse($data->contdate)->format("Y-m-d"),
                "Mi" => floatval($data->instamt),
                "AreaId" => trim($data->areaid),
                "AreaName" => trim($data->areaname),
                "ContYear" => Carbon::parse($data->contdate)->format("Y"),
            ];
            $transtype = trim($data->transtype);
            $prevcp = round(floatval($data->prevcp), 2);
            $slbody = DB::connection($brcode)
                ->table("tSlBody")
                ->select("RunBal", "RunBalTriv")
                ->where("ContractNumber", $data->prevcn)
                ->whereDate("RefDate", "<=", $date_to)
                ->orderByDesc("UniqueId");
            $lotquery = SJLot::selectRaw("SUM(amount+docfee-appraisal) As sj");

            if ($transtype == "") {
                $lot = (clone $lotquery)->where("headuid", $data->uid)->first();
                $plan = SJTriv::selectRaw("SUM(sales) AS trivsj")->where("headuid", $data->uid)->first();

                $contprice1 = $lot->sj ? round(floatval($lot->sj), 2) : 0;
                $contprice2 = $plan->trivsj ? round(floatval($plan->trivsj), 2) : 0;

                //-- EPI
                $contprice3 = 0;
                if (intval($data->epi) > 0) {
                    $contprice3 = $contprice1 - $prevcp;
                    $contprice2 = $contprice1 = $prevcp = 0;
                }

                $sj1 = $contprice1 - $prevcp;
                $sj2 = $contprice2;
                $sj3 = $contprice3;

                array_push($sj, array_merge($this->templateData(), [...$initial_data, "SJ" => $sj1, "TrivSJ" => $sj2, "EpiSJ" => $sj3, "ContStatus" => ""]));
            }
            if ($transtype == "REINSTATED" || $transtype == "REINSTATEMENT") {
                $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Reinstate%")->first();

                if ($slquery) array_push($sj, array_merge($this->templateData(), [...$initial_data, "PayMode" => $crm[0]->PayMode, "ContStatus" => "Reinstated from " .  $data->prevcn]));
            }
            if ($transtype == "RESTRUCTURE" || $transtype == "RESTRUCTURED") {
                $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%RESTRUCTURE%")->first();
                if ($slquery) array_push($sj, array_merge($this->templateData(), [...$initial_data, "PayMode" => $crm[0]->PayMode, "ContStatus" => "Restructed from " .  $data->prevcn]));
            }
            if ($transtype == "TRANSFER" || $transtype == "TRANSFERRED") {
                $RunBal = $RunBalTriv = 0;
                foreach ($sj as $sjdata) {
                    if ($sjdata->ContNumber == $data->prevcn) {
                        $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Transfer%")->first();
                        if ($slquery) {
                            $RunBal = $slquery->RunBal ? floatval($slquery->RunBal) : 0;
                            $RunBalTriv = $slquery->RunBalTriv ? floatval($slquery->RunBalTriv) : 0;
                        }
                        $sjdata->ContStatus = "Transferred to " . $data->ContNumber;
                        break;
                    }
                }

                array_push($sj, array_merge($this->templateData(), [...$initial_data, "TrBegBal" => $RunBal, "TrivCaBegBal" => $RunBalTriv, "ContStatus" => "Restructured from " . $data->prevcn]));
            }
            if ($transtype == "DOWNGRADE" || $transtype == "DOWNGRADED") {
                foreach ($sj as $sjdata) {
                    if ($sjdata->ContNumber == $data->prevcn) {
                        $sjdata->ContStatus = "Downgraded to " . $data->ContNumber;
                        break;
                    }
                }
                array_push($sj, array_merge($this->templateData(), [...$initial_data, "ContStatus" => "Downgraded from " . $data->prevcn]));
            }
            if ($transtype == "UPGRADE" || $transtype == "UPGRADED") {
                foreach ($sj as $sjdata) {
                    if ($sjdata->ContNumber == $data->prevcn) {
                        $sjdata->ContStatus = "Upgraded to " . $data->ContNumber;
                        break;
                    }
                }
                $lot = (clone $lotquery)->whereIN("headuid", SJHead::where('contno', $data->ContNumber))->first();
                $contprice = $lot->sj ? round(floatval($lot->sj), 2) : 0;
                $contprice -= $prevcp;

                if ($contprice != 0) array_push($sj, array_merge($this->templateData(), [...$initial_data, "ContStatus" => "Upgraded from " . $data->prevcn]));
                if ($util->hasValue($sj, "ContNumber", $data->prevcn) && $data->prevcn != "") {
                    $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Reinstate%")->first();

                    if ($slquery) array_push($sj, array_merge($this->templateData(), [...$initial_data, "PayMode" => $crm->PayMode, "ContStatus" => "Reinstated from " .  $data->prevcn]));
                }
            }
        }
        return $sj;
    }

    public function getCRM($brcode, $dates)
    {
        try {
            ["date_from" => $date_from, "date_to" => $date_to, "last_month" => $last_month] = $dates;

            $crm = [];
            $initial_crm = CRM::where('BookCode', $brcode);
            $prevmonth = (clone $initial_crm)->selectRaw("RTRIM(brcode) as BrCode, RTRIM(bookcode) as BookCode, RTRIM(contnumber) as ContNumber, CAST(contdate as DATE) as ContDate, COALESCE(CAST(mi as float), 0) as MI, RTRIM(PayMode) as PayMode, COALESCE(CAST(endbal as float), 0) as BegBal, COALESCE(CAST(trivendbal as float), 0) as TrivBegBal, COALESCE(CAST(EpiEndBal as float), 0) as EpiBegBal, RTRIM(areaid) as areaid, RTRIM(AreaName) as AreaName, others, DevCost")->whereDate("datefrom", '=', $last_month)->where(function ($query) {
                $query->whereNot("EndBal", 0)->orWhereNot("TrivEndBal", 0)->orWhereNot("EpiEndBal", 0);
            })->orderBy("contnumber")->get();


            if ($brcode != '002' && $last_month > '2020-02-01') {
                $check = $this->checkPrevMonth($brcode, $date_from);
                if ($check == 1 || count($prevmonth) <= 0) return response()->json(["message" => "Previous month not yet posted!", "crm" => []], 400);
            }

            $prevsave = (clone $initial_crm)->whereDate("datefrom", $date_from)->whereDate("dateto", $date_to)->where("Posted", 1)->first();
            if ($prevsave) return response()->json(["message" => "Record previously posted!", "crm" => []], 400);
            if (count($prevmonth) <= 0) return response()->json($crm);

            // ContractRecord::where('brcode', $brcode)->whereDate('cutoffdate', '>=', $date_from)->delete();
            // (clone $initial_crm)->whereDate('DateFrom', '>=', $date_from)->delete();

            foreach ($prevmonth as $data) {
                $areaid = trim($data->AreaId);
                $areaname = trim($data->AreaName);

                if ($areaid == "ORIG") {
                    $sl = DB::connection($brcode)->table("tSlLots")->select("areaid", "areaname")
                        ->leftJoin("tfinance.dbo.fin_tbl_areagpr", "tSlLots.LotArea", "=", "fin_tbl_areagpr.areaname")
                        ->where("fin_tbl_areagpr.brcode", $brcode)
                        ->where("tSlLots.ContractNumber", $data->contractnumber)
                        ->first();

                    $areaid = $sl ? $sl->areaid : $areaid;
                    $areaname = $sl ? $sl->areaname : $areaname;
                }

                array_push($crm, [
                    "BrCode" => trim($data->BrCode),
                    "BookCode" => trim($data->BookCode),
                    "ContNumber" => trim($data->ContNumber),
                    "ContDate" => Carbon::parse($data->ContDate)->format("Y-m-d"),
                    "Mi" => floatval($data->MI),
                    "PayMode" => trim($data->PayMode),
                    "BegBal" => floatval($data->BegBal),
                    "TrivBegBal" => floatval($data->TrivBegBal),
                    "EpiBegBal" => floatval($data->EpiBegBal),
                    "AreaId" => trim($areaid),
                    "AreaName" => trim($areaname),
                    "ContYear" => trim($data->Others),
                ]);
            }
            return response()->json(["message" => "continue", "crm" => $crm]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getSJHead($brcode, $from, $to, $brcode1, $arrayData)
    {
        $filledData = [];
        $tempArray = $arrayData;
        // $arrayData = collect($arrayData);
        //-- Gather data from SJ
        $sjHead = SJHead::query()
            ->selectRaw("DISTINCT(fin_tbl_sjhead.uid) as uid, contno, contdate, instamt, prevcp, prevcn, fin_tbl_sjlot.areaid, fin_tbl_sjlot.areaname, transtype, agpr.brcode,bookcode, epi")
            ->leftJoin('fin_tbl_sjlot', 'fin_tbl_sjhead.uid', '=', 'fin_tbl_sjlot.headuid')
            ->join(DB::raw('TFINANCE.dbo.fin_tbl_areagpr as agpr'), function ($join) {
                $join->on('fin_tbl_sjlot.areaid', '=', 'agpr.areaid');
            })
            ->where('bookcode', $brcode)
            ->whereBetween('contdate', [$from, $to])
            ->orderBy('contno')
            ->get();

        if (count($sjHead) > 0) {
            foreach ($sjHead as $data) {

                $headuid = intval($data->uid);
                $brcode = trim($data->brcode);
                $bookcode = trim($data->bookcode);
                $contno = trim($data->contno);
                $prevcontno = $this->trimData($data->prevcn);
                $contdate = date("Y-m-d", strtotime($data->contdate));
                $areaid = is_null($data->areaid) ? "" : trim($data->areaid);
                $areaname = $this->trimData($data->areaname);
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

                    $contprice1 = $sumAmount->sj ? round(floatval($sumAmount->sj), 2) : 0;

                    //-- Plan
                    $sales = SJTriv::query()
                        ->selectRaw("SUM(sales) AS trivsj")
                        ->where('headuid', $headuid)
                        ->first();
                    $contprice2 = $sales->trivsj ? round(floatval($data->trivsj), 2) : 0;

                    //-- EPI
                    $contprice3 = 0;
                    if ($epi > 0) {
                        $contprice3 = $contprice1 - $prevcp;
                        $contprice2 = $contprice1 = $prevcp = 0;
                    }

                    $sj1 = $contprice1 - $prevcp;
                    $sj2 = $contprice2;
                    $sj3 = $contprice3;



                    $record =  [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "SJ" => $sj1,
                        "TrivSJ" => $sj2,
                        "EpiSJ" => $sj3,
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                    ];
                    $filledData[] = $record;
                    $tempArray[] =  $record;
                    // $tempArray  = array_merge($this->templateData(), $filledData);


                    // array_push($arrayData, $mergedData);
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

                        $record =  [
                            "BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $mi,
                            // "PayMode" => $PayMode,
                            "PayMode" => '',
                            "TrivCaBegBal" => $TrivReBegBal,
                            "EpiCaBegBal" => $EpiReBegBal,
                            "ReBegBal" => $ReBegBal,
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "DevCost" => "0",
                            "ContStatus" => "Reinstate from " . $prevcontno
                        ];
                        $filledData[] = $record;
                        $tempArray[] =  $record;
                    }
                }

                if ($trans == "TRANSFER" || $trans == "TRANSFERRED") {
                    $forwardbal = $RunBal = $RunBalTriv = 0;

                    foreach ($tempArray as &$chk) {
                        if (trim($chk['ContNumber']) == $prevcontno) {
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

                            $contyear = $chk["ContYear"];
                            $chk["ContStatus"] = "Transferred to " . $contno;
                            break;
                        }
                    }
                    unset($chk);

                    $record =  [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "TrivCaBegBal" => $RunBalTriv,
                        "TrBegBal" => $RunBal,
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "ContStatus" => "Transferred From " . $prevcontno
                    ];
                    $filledData[] = $record;
                    $tempArray[] =  $record;
                }

                if ($trans == "DOWNGRADE" || $trans == "DOWNGRADED") {
                    $forwardbal = $RunBal = $RunBalTriv = 0;
                    foreach ($tempArray as &$chk) {
                        if (trim($chk['ContNumber']) == $prevcontno) {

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
                    }
                    unset($chk);

                    $record =  [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "ContStatus" => "Downgraded From " . $prevcontno
                    ];
                    $filledData[] = $record;
                    $tempArray[] =  $record;

                    // $mergedData  = array_merge($this->templateData(), $filledData);
                    // array_push($arrayData, $mergedData);
                }

                if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                    $forwardbal = 0;

                    foreach ($tempArray as &$chk) {
                        if (trim($chk['ContNumber']) == $prevcontno) {
                            //Removed na daw kasi nakasama na sa SJ yung previous balance
                            $chk["ContStatus"] = "Upgraded to " . $contno;
                            break;
                        }
                    }
                    unset($chk);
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


                            $record =  [
                                "BrCode" => $brcode,
                                "BookCode" => $bookcode,
                                "ContNumber" => $contno,
                                "ContDate" => $contdate,
                                "Mi" => $mi,
                                "UpBegBal" => $forwardbal,
                                "AreaId" => $areaid,
                                "AreaName" => $areaname,
                                "ContYear" => $contyear,
                                "DevCost" => "0",
                                "ContStatus" => "Upgraded From " . $prevcontno
                            ];
                            $filledData[] = $record;
                            $tempArray[] =  $record;
                        }
                    }
                }

                //-- Double Checking Reinstated Contracts
                $recordFound = 'no';
                foreach ($arrayData as &$chk) {
                    if (trim($chk['ContNumber']) == $prevcontno) {
                        $recordFound = 'yes';
                        break;
                    }
                }
                unset($chk);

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


                        $record =  [
                            "BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $mi,
                            // "PayMode" => $PayMode,
                            "PayMode" => '',
                            "TrivCaBegBal" => $TrivReBegBal,
                            "ReBegBal" => $ReBegBal,
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "ContStatus" => "Reinstate from " . $prevcontno
                        ];
                        $filledData[] = $record;
                        $tempArray[] =  $record;
                    }
                }
            }
        } else {
            return response()->json([]);
        }

        return $filledData;
    }

    public function getCRJ($brcode, $dates, $arrayData)
    {
        //-- Gather data from CRJ
        $util = new UtilitiesCtrl();
        $tempArray = $arrayData;
        ["date_from" => $date_from, "date_to" => $date_to, "last_month" => $last_month] = $dates;

        $crj = CRJHead::select(DB::raw('DISTINCT fin_tbl_crjhead.contractnumber, fin_tbl_crjhead.brcode'))
            ->join(DB::raw('TFINANCE.dbo.fin_tbl_areagpr as agpr'), function ($join) {
                $join->on('fin_tbl_crjhead.areaid', '=', 'agpr.areaid');
            })
            ->where('agpr.bookcode', $brcode)
            ->where('fin_tbl_crjhead.contractnumber', '!=', '')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date_from, $date_to])
            ->where('fin_tbl_crjhead.orstatus', 'GOOD')
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();


        if (count($crj) > 0) {
            foreach ($crj as $data1) {

                $discontno = trim($data1['contractnumber']);

                //-- Checking Recalled Contracts
                $BegBal = 0;
                $TrivBegBal = 0;
                $recordFound = $util->hasValue($arrayData, "ContNumber", $discontno) ? "yes" : 'no';


                if ($recordFound == 'no') {

                    //NOTE: Recall kapag 1 month(within 30 days or previous month) palang na cancel ang contract at walang appraisal

                    $recall = CRM::where('BookCode', $brcode)
                        ->whereDate('DateFrom', $last_month)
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
                        $AreaName = (trim($recall->AreaName));
                        $ContYear = intval($recall->Others);

                        if ($AreaId == "ORIG") {

                            $area = DB::connection($brcode)
                                ->table("dbo.tSlLots")
                                ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr', function ($join) use ($brcode) {
                                    $join->on('tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                        ->where('fin_tbl_areagpr.brcode', '=', $brcode);
                                })
                                ->where('tSlLots.ContractNumber', $ContNumber)
                                ->select('fin_tbl_areagpr.areaid', 'fin_tbl_areagpr.areaname')
                                ->orderBy('fin_tbl_areagpr.areaid')
                                ->first();

                            if ($area) {
                                $AreaId = trim($area->areaid);
                                $AreaName = (trim($area->areaname));
                            } else {
                                $AreaId = "";
                                $AreaName = "";
                            }
                        }

                        $record = [
                            "BrCode" => $BrCode,
                            "BookCode" => $BookCode,
                            "ContNumber" => $ContNumber,
                            "ContDate" => $ContDate,
                            "Mi" => $Mi,
                            "PayMode" => $PayMode,
                            "CaBegBal" => $BegBal,
                            "TrivCaBegBal" => $TrivBegBal,
                            "EpiCaBegBal" => $EpiBegBal,
                            "AreaId" => $AreaId,
                            "AreaName" => $AreaName,
                            "ContYear" => $ContYear,
                            "ContStatus" => "Recall",
                        ];
                        $record = array_merge($this->templateData(), $record);

                        $tempArray[] =  $record;
                    } else {
                        //NOTE: Special Cases Recall with letter
                        $recall = RecallContract::where('BrCode', $brcode)
                            ->where('ContNumber', $discontno)
                            ->whereBetween('RecallDate', [$date_from, $date_to])
                            ->first();

                        if ($recall) {

                            $BegBal = 0;

                            $crm = CRM::where('BookCode', $brcode)
                                ->where('ContNumber', $discontno)
                                ->whereDate('DateFrom', '<', $last_month)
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
                                $AreaName = (trim($crm->AreaNamee));
                                $ContYear = intval($crm->Otherse);
                                $DevCost = intval($crm->DevCost);

                                if ($AreaId == "ORIG") {
                                    $orig = DB::connection($brcode)
                                        ->table("tSlLots")
                                        ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                        ->where('fin_tbl_areagpr.brcode', $brcode)
                                        ->where('tSlLots.ContractNumber', $ContNumber)
                                        ->select('areaid', 'areaname')
                                        ->orderBy('areaid')
                                        ->first();

                                    if ($orig) {
                                        $AreaId = trim($orig->areaid);
                                        $AreaName = (trim($orig->areaname));
                                    } else {
                                        $AreaId = "";
                                        $AreaName = "";
                                    }


                                    $record = [
                                        "BrCode" => $BrCode,
                                        "BookCode" => $BookCode,
                                        "ContNumber" => $ContNumber,
                                        "ContDate" => $ContDate,
                                        "Mi" => $Mi,
                                        "PayMode" => $PayMode,
                                        "CaBegBal" => $BegBal,
                                        "TrivCaBegBal" => $TrivBegBal,
                                        "EpiCaBegBal" => $EpiBegBal,
                                        "AreaId" => $AreaId,
                                        "AreaName" => $AreaName,
                                        "ContYear" => $ContYear,

                                    ];
                                    $record = array_merge($this->templateData(), $record);

                                    $tempArray[] =  $record;
                                }
                            } else if ($BegBal != 0 && $recordFound == 'no') {
                                //- INSERT CRJ ZERO ENDING BALANCE FROM PREVIOUS LOT
                                $crjhead = CRJHead::join('TFINANCE.dbo.fin_tbl_areagpr', 'TFINANCE.dbo.fin_tbl_areagpr.areaid', '=', 'fin_tbl_crjhead.areaid')
                                    ->where('contractnumber', $discontno)
                                    ->where('bookcode', $brcode)
                                    ->whereBetween('ordate', [$date_from, $date_to])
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
                                            ->whereDate('DateFrom', '<', $date_from)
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
                                            $AreaName = (trim($crm->AreaName));
                                            $ContYear = intval($crm->Others);
                                            $DevCost = intval($crm->DevCost);

                                            if ($AreaId == "ORIG") {
                                                $area = DB::conenction($brcode)
                                                    ->table("tSlLots")
                                                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'TFINANCE.dbo.fin_tbl_areagpr.areaname')
                                                    ->where('TFINANCE.dbo.fin_tbl_areagpr.brcode', $brcode)
                                                    ->where('tSlLots.ContractNumber', $ContNumber)
                                                    ->select('TFINANCE.dbo.fin_tbl_areagpr.areaid', 'TFINANCE.dbo.fin_tbl_areagpr.areaname')
                                                    ->orderBy('TFINANCE.dbo.fin_tbl_areagpr.areaid')
                                                    ->first();
                                                $AreaId = ($area->areaid) ? "" : trim($area->areaid);
                                                $AreaName = ($area->areaid) ? "" : (trim($area->areaid));
                                            }


                                            $record = [
                                                "BrCode" => $BrCode,
                                                "BookCode" => $BookCode,
                                                "ContNumber" => $ContNumber,
                                                "ContDate" => $ContDate,
                                                "Mi" => $Mi,
                                                "PayMode" => $PayMode,
                                                "BegBal" => $BegBal,
                                                "TrivBegBal" => $TrivBegBal,
                                                "EpiBegBal" => $EpiBegBal,
                                                "AreaId" => $AreaId,
                                                "AreaName" => $AreaName,
                                                "ContYear" => $ContYear,
                                            ];
                                            $record = array_merge($this->templateData(), $record);
                                            $tempArray[] =  $record;
                                        }
                                    }
                                }
                            }
                        }
                        //sss
                    }
                }

                //-- Payments (lot/epi)
                //checked ^
                $lots = CRJLot::select('paytype', DB::raw('SUM(principal) as principal'))
                    ->whereIn('headuid', function ($query) use ($discontno, $date_from, $date_to, $brcode) {
                        $query->select('fin_tbl_crjhead.uid')
                            ->from('fin_tbl_crjhead')
                            ->join('TFINANCE.dbo.fin_tbl_areagpr', function ($join) {
                                $join->on('fin_tbl_crjhead.areaid', '=', 'TFINANCE.dbo.fin_tbl_areagpr.areaid')
                                    ->orOn('fin_tbl_crjhead.brcode', '=', 'TFINANCE.dbo.fin_tbl_areagpr.bookcode');
                            })
                            ->where('contractnumber', $discontno)
                            ->whereBetween('ordate', [$date_from, $date_to])
                            ->where('bookcode', $brcode)
                            ->where('orstatus', 'GOOD');
                    })
                    ->groupBy('paytype')
                    ->get();



                if (count($lots) > 0) {

                    foreach ($lots as $lot) {

                        $sjhead = SJHead::where('contno', '=', $discontno)
                            ->first();

                        $epitag = $sjhead ? intval($sjhead->epi) : 0;
                        $paytype = is_null($lot->paytype) ? "" : trim(strtolower(($lot->paytype)));
                        $prin = is_null($lot->principal) ? 0 : round(floatval($lot->principal), 2);

                        if ($discontno != "" && $prin != 0) {
                            foreach ($tempArray as &$data2) {

                                $contno1 = trim($data2['ContNumber']);
                                if ($contno1 == $discontno) {

                                    $crjcs   = $this->roundOffFloat($data2["CrjCs"]);
                                    $crjdp   = $this->roundOffFloat($data2["CrjDp"]);
                                    $crjfp   = $this->roundOffFloat($data2["CrjFp"]);
                                    $crjinst = $this->roundOffFloat($data2["CrjInst"]);

                                    if ($epitag == 0) {
                                        //-- LOT
                                        if ($paytype == "cash") {
                                            $data2["CrjCs"] = $this->roundSum($crjcs, $prin);
                                        } else if ($paytype == "dp") {
                                            $data2["CrjDp"] = $this->roundSum($crjdp, $prin);
                                        } else if ($paytype == "fp") {
                                            $data2["CrjFp"] = $this->roundSum($crjfp, $prin);
                                        } else {
                                            // Covers both "installment" and any other fallback
                                            $data2["CrjInst"] = $this->roundSum($crjinst, $prin);
                                        }
                                    } else if ($epitag == 1) {
                                        //-- EPI
                                        $data2["CrjCs"] = 0;
                                        $data2["CrjDp"] = 0;
                                        $data2["CrjFp"] = 0;
                                        $data2["CrjInst"] = 0;

                                        if ($paytype == "cash") {
                                            $data2["EpiCs"] = $this->roundSum($crjcs, $prin);
                                        } else if ($paytype == "dp") {
                                            $data2["EpiDp"] = $this->roundSum($crjdp, $prin);
                                        } else if ($paytype == "fp") {
                                            $data2["EpiFp"] = $this->roundSum($crjfp, $prin);
                                        } else {
                                            // Covers "installment" and anything else
                                            $data2["EpiInst"] = $this->roundSum($crjinst, $prin);
                                        }
                                    }
                                    break;
                                }
                            }
                            unset($data2);
                        }
                    }
                }

                //-- Payments (plan)
                $payments = CRJSundries::selectRaw('credit - debit AS payment, headuid')
                    ->whereIn('headuid', function ($query) use ($brcode, $discontno, $date_from, $date_to) {
                        $query->select('fin_tbl_crjhead.uid')
                            ->from('fin_tbl_crjhead')
                            ->join('TFINANCE.dbo.fin_tbl_areagpr', function ($join) {
                                $join->on('fin_tbl_crjhead.areaid', '=', 'TFINANCE.dbo.fin_tbl_areagpr.areaid')
                                    ->orWhere('fin_tbl_crjhead.brcode', '=', 'TFINANCE.dbo.fin_tbl_areagpr.bookcode');
                            })
                            ->where('TFINANCE.dbo.fin_tbl_areagpr.bookcode', $brcode)
                            ->where('fin_tbl_crjhead.contractnumber', $discontno)
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date_from, $date_to])
                            ->where('fin_tbl_crjhead.orstatus', 'GOOD');
                    })
                    ->whereIn('acctcode', ['100 200-02', '100 200-03', '100 200-06'])
                    ->get();



                if (count($payments) > 0) {
                    foreach ($payments as $data3) {
                        $prin = is_null($data3->payment) ? 0 : round(floatval($data3->payment), 2);
                        $muid = trim($data3->headuid);
                        $paytype = "fp";

                        if ($muid > 0) {
                            $type = CRJLot::select('paytype')
                                ->where('headuid', '=', $muid)
                                ->first();

                            $paytype = is_null($type->paytype) ? "installment" : trim(strtolower(($type->paytype)));
                        }

                        if ($discontno != "" && $prin != 0) {
                            foreach ($tempArray as &$data4) {
                                $contno1 = trim($data4["ContNumber"]);
                                if ($contno1 == $discontno) {
                                    $TrivCaBegBal = is_null($data4["TrivSJ"]) ? 0 : round(floatval($data4["TrivCaBegBal"]), 2);
                                    $crjcs1 = is_null($data4["TrivCs"]) || empty($data4["TrivCs"]) ? 0 : round(floatval($data4["TrivCs"]), 2);
                                    $crjdp1 = is_null($data4["TrivDp"]) || empty($data4["TrivDp"]) ? 0 : round(floatval($data4["TrivDp"]), 2);
                                    $crjfp1 = is_null($data4["TrivFp"]) || empty($data4["trivfp"]) ? 0 : round(floatval($data4["TrivFp"]), 2);
                                    $crjinst1 = is_null($data4["TrivInst"]) || empty($data4["TrivInst"]) ? 0 : round(floatval($data4["TrivInst"]), 2);

                                    if ($paytype == "cash") {
                                        $data4["TrivCs"] = round($crjcs1 + $prin, 2);
                                    } else if ($paytype == "dp") {
                                        $data4["TrivDp"] = round($crjdp1 + $prin, 2);
                                    } else if ($paytype == "fp") {
                                        $data4["TrivFp"] = round($crjfp1 + $prin, 2);
                                    } else if ($paytype == "installment") {
                                        $data4["TrivInst"] = round($crjinst1 + $prin, 2);
                                    } else {
                                        // Default case when paytype doesn't match any condition
                                        $data4["TrivInst"] = round($crjinst1 + $prin, 2);
                                    }

                                    break;
                                }
                            }
                            unset($data4);
                        }
                    }
                }
            }
        } else {
            return response()->json([
                'message' => 'No CRJ data found.',
            ], 404);
        }
        return $tempArray;
    }

    public function extractContract(Request $request)
    {
        try {
            set_time_limit(0);
            DB::connection("tfinance")->beginTransaction();
            $datehelper = new DateHelperCtrl();
            $dates = $datehelper->getDates($request->date_from, $request->date_to);

            $checkcrm = $this->getCRM($request->brcode, $dates);
            if ($checkcrm->getStatusCode() == 400) return response()->json($checkcrm->getData(), 400);
            $crm = $checkcrm->getData();

            $allarray = $this->mergeData($crm->crm);
            $allarray = $this->getSJ($request->brcode, $dates, $allarray);
            $allarray = $this->getCRJ($request->brcode, $dates, $allarray);

            $allarray = $this->getAdjustmentLot($request->brcode, $dates, $allarray);
            $allarray = $this->getAdjusmentPlan($request->brcode, $dates, $allarray);
            $allarray = $this->checkOtherAdjustment($request->brcode, $dates, $allarray);
            $allarray = $this->checkDM($request->brcode, $dates, $allarray);

            // TO DO:
            // Checking pa ng Adjustments
            // Final checking ng data
            // Save CRM
            return $allarray;

            DB::connection("tfinance")->commit();
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    // public function

    public function checkDM($brcode, $dates, $array)
    {
        ["date_from" => $date_from, "date_to" => $date_to] = $dates;
        $newarry = $array;
        $dm = DMLot::selectRaw("RTRIM(contractnumber) as contractnumber, RTRIM(dmnumber) as dmnumber, COALESCE(CAST(lot as float), 0) as lot, COALESCE(CAST(trivplan as float), 0) as trivplan")
            ->where("bookcode", $brcode)
            ->where(function ($query) {
                $query->whereNot("lot", 0)
                    ->orWhereNot("trivplan", 0);
            })
            ->where(function ($query) {
                $query->whereNot("contractnumber", "")
                    ->orWhereNotNull("contractnumber");
            })
            ->whereBetween("dmdate", [$date_from, $date_to])
            ->orderBy("contractnumber")
            ->get();

        if (count($dm) <= 0) return $newarry;

        foreach ($dm as $obj) {
            $contractnumber = $obj->contractnumber;
            $dmnumber = $obj->dmnumber ?? "";
            $lotadj = $obj->lot;
            $trivplanadj = $obj->trivplan;

            foreach ($newarry as $arr) {
                if ($arr["ContNumber"] != $contractnumber) continue;
                $adj1 =  round(floatval($arr["AdjEntry"]), 2);
                $adj2 = round(floatval($arr["TrivAdj"]), 2);

                $$arr["ContStatus"] = trim($arr["ContStatus"] . " DM#" . $dmnumber);
                $arr["AdjEntry"] = round(floatval($adj1 + $lotadj), 2);
                $arr["TrivAdj"] = round(floatval($adj2 + $trivplanadj), 2);
                break;
            }
        }
        return $newarry;
    }

    public function checkOtherAdjustment($brcode, $dates, $array)
    {
        ["date_from" => $date_from, "date_to" => $date_to, "yearmonth" => $yearmonth] = $dates;
        $newarray = $array;
        $connection = $brcode == "018" ? "IARS" : "IARS_" . $brcode;

        $recall = RecallContract::select("ContNumber")->where("BrCode", $brcode)->whereBetween("RecallDate", [$date_from, $date_to]);

        $cancel = CancelContract::select("contractnumber")->whereBetween("cancelDate", [$date_from, $date_to]);

        $dmlot = DMLot::select("contractnumber")->where("BrCode", $brcode)->whereBetween("dmdate", [$date_from, $date_to]);

        $slbody = DB::table("$connection.dbo.tSlBody")->select("RefNumber")
            ->whereBetween("RefDate", [$date_from, $date_to]);

        $jvdvar = JVDvAr::selectRaw("RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) as jv, RTRIM(acctcode) as acctcode, COALESCE(CAST(credit-debit as float), 0) as adjamount")
            ->where("brcode", $brcode)
            ->where(DB::raw("left(jvnumber, 7)"), $yearmonth)
            ->where(function ($query) {
                $query->whereNot("contractnumber")
                    ->orWhereNotNull("contractnumber");
            })
            ->whereNotIN("jvnumber", $slbody)
            ->whereNotIN("contractnumber", $recall)
            ->whereNotIN("contractnumber", $cancel)
            ->whereNotIN("contractnumber", $dmlot)
            ->get();

        if (count($jvdvar) <= 0) return $array;

        foreach ($jvdvar as $dv) {
            $contractnumber = $dv->contractnumber;
            $jvnumber = $dv->jv ?? "";
            $acctcode = $dv->acctcode ?? "";
            $adjamount = $dv->adjamount;
            $xadjamount = $adjamount;

            foreach ($newarray as $obj) {
                if ($obj["ContNumber"] != $contractnumber) continue;

                $RecallBegBal = round(floatval($obj["CaBegBal"]), 2);
                $RecallTrivBegBal = round(floatval($obj["TrivCaBegBal"]), 2);
                $RecallEpiBegBal = round(floatval($obj["EpiCaBegBal"]), 2);
                $adj1 = round(floatval($obj["JV"]), 2);
                $adj2 = round(floatval($obj["TrivJV"]), 2);
                $adj3 = round(floatval($obj["EpiJV"]), 2);
                $adj1a = round(floatval($obj["AdjEntry"]), 2);
                $adj2a = round(floatval($obj["TrivAdj"]), 2);
                $adj3a = round(floatval($obj["EpiAdj"]), 2);

                $obj["ContStatus"] = $obj["ContStatus"] . " JV#" . $jvnumber;

                if ($acctcode == '100 200-01' || $acctcode == '100 200-04' || $acctcode == '100 200-05') {
                    if ($RecallBegBal > 0) {
                        $xadjamount = $adjamount < 0 ? $xadjamount *= -1 : $xadjamount;
                        $adjamount = $RecallBegBal == $xadjamount ? 0 : $adjamount;
                    }

                    if ($adjamount < 0) {
                        $xadjamount *= -1;
                        $obj["JV"] = round(floatval($adj1 + $xadjamount), 2);
                    } elseif ($adjamount > 0) {
                        $obj["AdjEntry"] = round(floatval($adj1a + $xadjamount), 2);
                    }
                    break;
                }
                if ($acctcode == '100 200-02' || $acctcode == '100 200-03' || $acctcode == '100 200-06') {

                    if ($RecallTrivBegBal > 0) {
                        $xadjamount = $adjamount < 0 ? $xadjamount *= -1 : $xadjamount;
                        $adjamount = $RecallTrivBegBal == $xadjamount ? 0 : $adjamount;
                    }

                    if ($adjamount < 0) {
                        $xadjamount *= -1;
                        $obj["TrivJV"] = round(floatval($adj2 + $xadjamount), 2);
                    } elseif ($adjamount > 0) {
                        $obj["TrivAdj"] = round(floatval($adj2a + $xadjamount), 2);
                    }
                    break;
                }
                if ($acctcode == '100 200-07') {

                    if ($RecallEpiBegBal > 0) {
                        $xadjamount = $adjamount < 0 ? $xadjamount *= -1 : $xadjamount;
                        $adjamount = $RecallEpiBegBal == $xadjamount ? 0 : $adjamount;
                    }

                    if ($adjamount < 0) {
                        $xadjamount *= -1;
                        $obj["EpiJV"] = round(floatval($adj3 + $xadjamount), 2);
                    } elseif ($adjamount > 0) {
                        $obj["EpiAdj"] = round(floatval($adj3a + $xadjamount), 2);
                    }
                    break;
                }

                break;
            }
        }
        return $newarray;
    }

    public function getAdjusmentPlan($brcode, $dates, $array)
    {
        try {
            DB::connection("tfinance")->beginTransaction();
            $newarray = $array;
            ["date_from" => $date_from, "date_to" => $date_to] = $dates;

            $adjquery = JVSundries::whereBetween("bookdate", [$date_from, $date_to]);

            // For delete comment muna
            // $adjustments = (clone $adjquery)->selectRaw("brcode, RTRIM(contractnumber) as contractnumber, RTRIM(jvnumber) as jvnumber, RTRIM(acctcode) as acctcode, COALESCE(CAST(debit as float), 0) as debit, COALESCE(CAST(credit as float), 0) as credit, COUNT(*)")
            //     ->where("brcode", $brcode)
            //     ->groupBy("brcode", "contractnumber", "jvnumber", "acctcode", "debit", "credit")
            //     ->havingRaw("(COUNT(*) > 1)")
            //     ->get();

            // if (count($adjustments) > 0) {
            //     foreach ($adjustments as $adjustment) {
            //         $initial_query = JVSundries::where("brcode", $brcode)
            //             ->where("contractnumber", $adjustment->contractnumber)
            //             ->where("jvnumber", $adjustment->jvnumber)
            //             ->where("acctcode", $adjustment->acctcode)
            //             ->where("principal", $adjustment->principal)
            //             ->where("interest", $adjustment->interest);

            //         $adj = (clone $initial_query)->select("uid")->orderBy("uid")->first();
            //         if (!$adj) (clone $initial_query)->whereNot("uid", $adj->uid)->delete();
            //     }
            // }
            // unset($adjustments);

            $adjustments = (clone $adjquery)
                ->selectRaw("RTRIM(brcode) as brcode, RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) AS jv, COALESCE(CAST(credit as float), 0) as credit, COALESCE(CAST(debit as float), 0) as debit")
                ->whereIN("acctcode", ["100 200-02", "100 200-03", "100 200-06"])
                ->orderBy("contractnumber")
                ->get();

            foreach ($adjustments as $adjustment) {
                $disbrcode = $adjustment->brcode;
                $contractnumber = $adjustment->contractnumber ?? "";
                $jvnumber = $adjustment->jvnumber ?? "";
                $credit = $adjustment->credit;
                $debit = $credit != 0 ? $adjustment->credit : $adjustment->debit;

                if ($contractnumber == "" && $debit == "") continue;
                foreach ($newarray as $arr) {
                    if ($arr["ContNumber"] != $contractnumber) continue;
                    $trivadj = $arr["TrivAdj"] == 0 ? round(floatval($arr["TrivAdj"])) : 0;
                    $arr["TrivAdj"] = round(floatval($trivadj + $debit), 2);
                    break 2; // -- stop whole loop
                }

                $crm = CRM::selectRaw("RTRIM(BookCode) as BookCode, CAST(ContDate as Date) as ContDate, COALESCE(CAST(Mi as float), 0) as Mi, RTRIM(PayMode) as PayMode, RTRIM(AreaId) as AreaId, RTRIM(AreaName) as AreaName, CAST(Others as int) as Others, CAST(DevCost as int) as DevCost, COALESCE(CAST(TrivEndBal as float), 0) as TrivEndBal")->where("bookcode", $disbrcode)->where("ContNumber", $contractnumber)->where("bookcode", $brcode)->whereDate("datefrom", "<", $date_from)->orderByDesc("datefrom")->first();

                if (!$crm) break;

                array_push($newarray, [
                    "BrCode" => $disbrcode,
                    "BookCode" => $crm->BookCode,
                    "ContNumber" => $contractnumber,
                    "ContDate" => $crm->ContDate,
                    "Mi" => $crm->Mi,
                    "PayMode" => $crm->PayMode,
                    "TrivCaBegBal" => $crm->TrivEndBal,
                    "TrivAdj" => $debit,
                    "AreaId" => $crm->AreaId,
                    "AreaName" => $crm->AreaName,
                    "ContYear" => $crm->Others,
                    "ContStatus" => "JV#" . $jvnumber
                ]);
            }

            DB::connection("tfinance")->commit();
            return $newarray;
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            throw $e;
        }
    }

    public function getAdjustmentLot($brcode, $dates, $array)
    {
        try {
            DB::connection("tfinance")->beginTransaction();
            $newarray = $array;
            ["date_from" => $date_from, "date_to" => $date_to] = $dates;
            $adjquery = JVLot::where("brcode", $brcode)->whereBetween("bookdate", [$date_from, $date_to]);

            // For delete comment muna
            // $adjustments = (clone $adjquery)->selectRaw("brcode, RTRIM(contractnumber) as contractnumber, RTRIM(jvnumber) as jvnumber, COALESCE(CAST(principal as float), 0) as principal, COALESCE(CAST(interest as float), 0) as interest, COUNT(*)")
            //     ->groupBy("brcode", "contractnumber", "jvnumber", "principal", "interest")
            //     ->havingRaw("(COUNT(*) > 1)")
            //     ->get();

            // if (count($adjustments) > 0) {
            //     foreach ($adjustments as $adjustment) {
            //         $initial_query = JVLot::where("brcode", $brcode)
            //             ->where("contractnumber", $adjustment->contractnumber)
            //             ->where("jvnumber", $adjustment->jvnumber)
            //             ->where("principal", $adjustment->principal)
            //             ->where("interest", $adjustment->interest);

            //         $adj = (clone $initial_query)->select("uid")->orderBy("uid")->first();
            //         if (!$adj) (clone $initial_query)->whereNot("uid", $adj->uid)->delete();
            //     }
            // }
            // unset($adjustments);

            $adjustments = (clone $adjquery)
                ->selectRaw("RTRIM(brcode) as brcode, RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) AS jv, RTRIM(principal) as principal")
                ->whereNot("principal", 0)
                ->orderBy("contractnumber")
                ->get();

            foreach ($adjustments as $adjustment) {
                $disbrcode = $adjustment->brcode ?? "";
                $contractnumber = $adjustment->contractnumber ?? "";
                $jvnumber = $adjustment->jvnumber ?? "";
                $principal = $adjustment->principal ?? "";

                if ($contractnumber == "" && $principal == "") continue;
                foreach ($newarray as $arr) {
                    if ($arr["ContNumber"] != $contractnumber) continue;
                    $adjentry = $arr["AdjEntry"] == 0 ? round(floatval($arr["AdjEntry"])) : 0;
                    $arr["AdjEntry"] = round(floatval($adjentry + $principal), 2);
                    continue 2; // -- stop inner loop and continue to outer loop
                }

                if ($disbrcode == "") continue;
                $crm = CRM::selectRaw("RTRIM(BookCode) as BookCode, CAST(ContDate as Date) as ContDate, COALESCE(CAST(Mi as float), 0) as Mi, RTRIM(PayMode) as PayMode, RTRIM(AreaId) as AreaId, RTRIM(AreaName) as AreaName, CAST(Others as int) as Others, CAST(DevCost as int) as DevCost, COALESCE(CAST(EndBal as float), 0) as EndBal")->where("bookcode", $disbrcode)->where("ContNumber", $contractnumber)->whereDate("datefrom", "<", $date_from)->orderByDesc("datefrom")->first();

                if (!$crm) continue;

                $AreaId = $crm->AreaId;
                $AreaName = $crm->AreaName;

                if ($AreaId == "ORIG") {
                    $sllots = DB::connection($brcode)
                        ->table("tSlLots")
                        ->select("areaid", "areaname")
                        ->leftJoin("fin_tbl_areagpr", "tSlLots.LotArea", "=", "fin_tbl_areagpr.areaname")
                        ->where("fin_tbl_areagpr.brcode", $brcode)
                        ->where("tSlLots.ContractNumber", $contractnumber)
                        ->first();

                    $AreaId = $sllots ? trim($sllots->areaid) : $AreaId;
                    $AreaName = $sllots ? trim($sllots->areaname) : $AreaName;
                }
                array_push($newarray, [
                    "BrCode" => $disbrcode,
                    "BookCode" => $crm->BookCode,
                    "ContNumber" => $contractnumber,
                    "ContDate" => $crm->ContDate,
                    "Mi" => $crm->Mi,
                    "PayMode" => $crm->PayMode,
                    "CaBegBal" => $crm->EndBal,
                    "AdjEntry" => $principal,
                    "AreaId" => $AreaId,
                    "AreaName" => $AreaName,
                    "ContYear" => $crm->Others,
                    "ContStatus" => "JV#" . $jvnumber
                ]);
            }
            DB::connection("tfinance")->commit();
            return $newarray;
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            throw $e;
        }
    }


    public function extractCRM(Request $request)
    {
        set_time_limit(0);
        $dates = new DateHelperCtrl();
        ["date_from" => $from, "date_to" => $to] = $dates->getDates($request->date_from, $request->date_from);
        $datex = date("m/Y", strtotime($from));
        $datey = date("m/Y", strtotime($to));
        $brcode = $request->brcode;
        $previousdate1 = date('Y-m-d', strtotime('-1 month', strtotime($from)));
        $date3 = date("Y", strtotime($to)) . '-' . date("m", strtotime($to));
        // if ($datex != $datey) {
        //     return response()->json(['message' => "Invalid date range!"], 400);
        // }


        $arrayData = [];
        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }



        //fetching crm data
        $filledData = $this->getCRM($brcode, $from, $to, $previousdate1, $brcode1);

        return $filledData;
        $arrayData = array_merge($arrayData, $this->mergeData($filledData));
        // return count($arrayData);
        //fetching sj data
        $filledData = $this->getSJHead($brcode, $from, $to, $brcode1, $arrayData);


        if (count($filledData) == 0) {
            return response(['message' => 'No SJ data found!'], 400);
        }
        $arrayData = array_merge($arrayData, $this->mergeData($filledData));

        //inside the CRJ function I merged the previous $arrayData values then returned the updated version from CRJ
        $arrayData = $this->getCRJ($brcode, $from, $to, $brcode1, $previousdate1, $arrayData);

        // return $arrayData;



        //-- Adjustments (lot)
        $adjustment = JVLot::select('brcode', 'contractnumber', 'jvnumber', 'principal', 'interest', 'paytype', DB::raw('COUNT(*) AS doble'))
            ->where('brcode', $brcode)
            ->whereBetween('bookdate', [$from, $to])
            ->groupBy('brcode', 'contractnumber', 'jvnumber', 'principal', 'interest', 'paytype')
            ->havingRaw('COUNT(*) > 1')  // Use COUNT(*) directly in the havingRaw clause
            ->get();


        if (count($adjustment) > 0) {
            foreach ($adjustment as $data5) {
                $cn = trim($data5->contractnumber);
                $jv = trim($data5->jvnumber);
                $principal = floatval($data5->principal);
                $interest = floatval($data5->interest);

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


        if (count($results) > 0) {
            foreach ($results as $data6) {
                $found = 'no';

                $disbrcode = is_null($data6->brcode) ? "" : trim($data6->brcode);
                $contno = is_null($data6->contractnumber) ? "" : trim($data6->contractnumber);
                $jvnumber = is_null($data6->jv) ? "" : trim($data6->jv);
                $prin = is_null($data6->principal) ? 0 : round(floatval($data6->principal), 2);

                if ($contno != "" && $prin != 0) {
                    foreach ($arrayData as &$array1) {
                        $contno1 = trim($array1["ContNumber"]);
                        if ($contno1 == $contno) {
                            $found = 'yes';
                            $adj1 = is_null($array1["AdjEntry"]) || empty($array1["AdjEntry"]) ? 0 : round(floatval($array1["AdjEntry"]), 2);
                            $newadjentry = round(floatval($adj1 + $prin), 2);

                            $array1["AdjEntry"] = $newadjentry;
                            break;
                        }
                    }

                    if ($found == 'no' && $disbrcode != '') {
                        //-- JV Not in previous month of CRM
                        $crm = CRM::where('BookCode', $disbrcode)
                            ->where('ContNumber', $contno)
                            ->whereDate('DateFrom', '<', $from)
                            ->orderBy('DateFrom', 'DESC')
                            ->first();

                        if ($crm) {
                            $BookCode = is_null($crm->BookCode) ? "" : trim($crm->BookCode);
                            $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                            $Mi = floatval($crm->Mi);
                            $PayMode = trim($crm->PayMode);
                            $AreaId = trim($crm->AreaId);
                            $AreaName = (trim($crm->AreaName));
                            $ContYear = intval($crm->Others);
                            $DevCost = intval($crm->DevCost);
                            $PrevBal = is_null($crm->EndBal) ? 0 : round(floatval($crm->EndBal), 2);

                            if ($AreaId == "ORIG") {
                                $area = DB::table("$brcode1.dbo.tSlLots")
                                    ->select('areaid', 'areaname')
                                    ->leftJoin('TFINANCE.dbo.fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname') // Directly using the TFINANCE.dbo schema
                                    ->where('fin_tbl_areagpr.brcode', $brcode)
                                    ->where('tSlLots.ContractNumber', $crm->ContNumber)
                                    ->orderBy('fin_tbl_areagpr.areaname')
                                    ->first();

                                $AreaId = (!$area) ? "" : trim($area->areaid);
                                $AreaName = (!$area) ? "" : (trim($area->areaname));
                            }

                            $filledData = [
                                "BrCode" => $disbrcode,
                                "BookCode" => $BookCode,
                                "ContNumber" => $contno,
                                "ContDate" => $ContDate,
                                "Mi" => $Mi,
                                "PayMode" => $PayMode,
                                "CaBegBal" => $PrevBal,
                                "AdjEntry" => $prin,
                                "AreaId" => $AreaId,
                                "AreaName" => $AreaName,
                                "ContYear" => $ContYear,
                                "ContStatus" => "JV#" . $jvnumber,
                            ];

                            $mergedData  = array_merge($this->templateData(), $filledData);
                            array_push($arrayData, $mergedData);
                        }
                    }
                }
            }
        }

        //-- Adjustments (plan)
        $adjustment = JVSundries::select('brcode', 'contractnumber', 'jvnumber', 'acctcode', 'debit', 'credit', DB::raw('COUNT(*) AS doble'))
            ->where('brcode', $brcode)
            ->whereBetween('bookdate', [$from, $to])
            ->groupBy('brcode', 'contractnumber', 'jvnumber', 'acctcode', 'debit', 'credit')
            ->havingRaw('COUNT(*) > 1')
            ->get();


        if (count($adjustment) > 0) {
            foreach ($adjustment as $data7) {
                $cn = trim($data7->contractnumber);
                $jv = trim($data7->jvnumber);
                $acctcode = trim($data7->acctcode);
                $debit = floatval($data7->debit);
                $credit = floatval($data7->credit);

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
            foreach ($jv as $data8) {
                $found = 'no';
                $disbrcode = $this->trimData($data8->brcode);
                $contno =  $this->trimData($data8->contractnumber);
                $jvnumber =  $this->trimData($data8->jv);
                $lncredit =  $this->roundOffFloat($data8->credit);
                $lndebit =  $this->roundOffFloat($data8->debit);
                $prin = $lndebit;

                if ($lncredit != 0) {
                    $prin = $lncredit;
                }


                if ($contno != "" && $prin != 0) {
                    foreach ($arrayData as &$rec) {
                        $contno1 = trim($rec["ContNumber"]);

                        if ($contno1 == $contno) {
                            $found = 'yes';
                            $adj2 = is_null($rec["TrivAdj"]) || empty($rec["TrivAdj"]) ? 0 : round(floatval($rec["TrivAdj"]), 2);
                            $newadjentry = round(floatval($adj2 + $prin), 2);
                            $rec["TrivAdj"] = $newadjentry;

                            break;
                        }
                    }
                    unset($rec);

                    if ($found == 'no') {


                        //-- JV Not in previous month of CRM
                        $crm = CRM::where('BookCode', $brcode)
                            ->whereDate('DateFrom', '<', $from)
                            ->where('ContNumber', $contno)
                            ->orderBy('DateFrom', 'DESC')
                            ->first();

                        if ($crm) {
                            $BookCode = is_null($crm->BookCode) ? "" : trim($crm->BookCode);
                            $ContDate = date("Y-m-d", strtotime($crm->ContDate));
                            $Mi = floatval($crm->Mi);
                            $PayMode = trim($crm->PayMode);
                            $AreaId = trim($crm->AreaId);
                            $AreaName = (trim($crm->AreaName));
                            $ContYear = intval($crm->Others);
                            $DevCost = intval($crm->DevCost);
                            $PrevBal = is_null($crm->TrivEndBal) ? 0 : round(floatval($crm->TrivEndBal), 2);

                            $filledData = [
                                "BrCode" => $disbrcode,
                                "BookCode" => $BookCode,
                                "ContNumber" => $contno,
                                "ContDate" => $ContDate,
                                "Mi" => $Mi,
                                "PayMode" => $PayMode,
                                "TrivCaBegBal" => $PrevBal,
                                "AreaId" => $AreaId,
                                "AreaName" => $AreaName,
                                "ContYear" => $ContYear,
                                "ContStatus" => "JV#" . $jvnumber,
                            ];

                            $mergedData  = array_merge($this->templateData(), $filledData);
                            array_push($arrayData, $mergedData);
                        }
                    }
                }
            }
        }
        //checked ^
        //-- Adjustments Not in SL/DM/Recall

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

            foreach ($jv as $data9) {
                $contno = is_null($data9->contractnumber) ? "" : trim($data9->contractnumber);
                $jvnumber = is_null($data9->jv) ? "" : trim($data9->jv);
                $acctcode = is_null($data9->acctcode) ? "" : trim($data9->acctcode);
                $adjamount = is_null($data9->adjamount) ? 0 : round(floatval($data9->adjamount), 2);
                $xadjamount = $adjamount;

                if ($contno != "") {
                    foreach ($arrayData as &$array) {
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
                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                }
                                if ($RecallBegBal == $xadjamount) {
                                    $adjamount = 0;
                                }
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
                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                }
                                if ($RecallTrivBegBal == $xadjamount) {
                                    $adjamount = 0;
                                }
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
                                if ($adjamount < 0) {
                                    $xadjamount *= -1;
                                }
                                if ($RecallEpiBegBal == $xadjamount) {
                                    $adjamount = 0;
                                }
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
                    unset($array);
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
            foreach ($dmlot as $data10) {
                $contno = is_null($data10->contractnumber) ? "" : trim($data10->contractnumber);
                $dmnumber = is_null($data10->dmnumber) ? "" : intval($data10->dmnumber);
                $lotadj = is_null($data10->lot) ? 0 : round(floatval($data10->lot), 2);
                $trivplanadj = is_null($data10->trivplan) ? 0 : round(floatval($data10->trivplan), 2);

                if ($contno != "") {
                    foreach ($arrayData as &$array) {
                        $contno1 = trim($array["ContNumber"]);

                        if ($contno1 == $contno) {
                            $adj1 = is_null($array["AdjEntry"]) || empty($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                            $adj2 = is_null($array["TrivAdj"]) || empty($array["TrivAdj"]) ? 0 : round(floatval($array["TrivAdj"]), 2);
                            $contstat = is_null($array["ContStatus"]) || empty($array["ContStatus"]) ? "DM#" . $dmnumber : trim($array["ContStatus"] . " DM#" . $dmnumber);

                            $newadjentry =  $this->roundSum($adj1, $lotadj);
                            $newtrivadj = $this->roundSum($adj2, $trivplanadj);
                            $array["AdjEntry"] = $newadjentry;
                            $array["TrivAdj"] = $newtrivadj;
                            $array["ContStatus"] = $contstat;
                            break;
                        }
                    }
                    unset($array);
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

            foreach ($sum as $data11) {


                $found = 'no';
                $contno = $this->trimData($data11->contractnumber);
                $acctcode = $this->trimData($data11->acctcode);
                $adjamount = $this->roundOffFloat($data11->adjamount);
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

                    foreach ($arrayData as &$data11) {
                        $contno1 = trim($data11["ContNumber"]);

                        if ($contno1 == $contno) {
                            $found = 'yes';
                            $RecallBegBal = !isset($data11["CaBegBal"]) ? 0 : round(floatval($data11["CaBegBal"]), 2);
                            $RecallTrivBegBal = !isset($data11["TrivCaBegBal"]) ? 0 : round(floatval($data11["TrivCaBegBal"]), 2);
                            $RecallEpiBegBal = !isset($data11["EpiCaBegBal"]) ? 0 : round(floatval($data11["EpiCaBegBal"]), 2);
                            $adj1 = !isset($data11["JV"]) ? 0 : round(floatval($data11["JV"]), 2);
                            $adj2 = !isset($data11["TrivJV"]) ? 0 : round(floatval($data11["TrivJV"]), 2);
                            $adj3 = !isset($data11["EpiJV"]) ? 0 : round(floatval($data11["EpiJV"]), 2);
                            $adj1a = !isset($data11["AdjEntry"]) ? 0 : round(floatval($data11["AdjEntry"]), 2);
                            $adj2a = !isset($data11["TrivAdj"]) ? 0 : round(floatval($data11["TrivAdj"]), 2);
                            $adj3a = !isset($data11["EpiAdj"]) ? 0 : round(floatval($data11["EpiAdj"]), 2);
                            $contstat = !isset($data11["ContStatus"]) ? $jvnumber : trim($data11["ContStatus"] . " " . $jvnumber);

                            if ($acctcode == '100 200-01' || $acctcode == '100 200-04' || $acctcode == '100 200-05') {
                                if ($RecallBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {
                                        $xadjamount *= -1;
                                    }
                                    if ($RecallBegBal == $xadjamount) {
                                        $adjamount = 0;
                                    }

                                    $newadjentry1 = $this->roundSum($adj1, $adjamount);
                                    if ($adj1 == 0) {
                                        $data11["AdjEntry"] = $newadjentry1;
                                    } elseif ($adj1 !== $adjamount) {
                                        $data11["AdjEntry"] = $adjamount;
                                    }
                                }
                            } else if ($acctcode == '100 200-02' || $acctcode == '100 200-03' || $acctcode == '100 200-06') {
                                if ($RecallTrivBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {
                                        $xadjamount *= -1;
                                    }
                                    if ($RecallTrivBegBal == $xadjamount) {
                                        $adjamount = 0;
                                    }
                                }

                                $newadjentry2 =       $this->roundSum($adj2, $adjamount);
                                if ($adj2 == 0) {
                                    $data11["TrivAdj"] = $newadjentry2;
                                } elseif ($adj2 !== $adjamount) {
                                    $data11["TrivAdj"] = $adjamount;
                                }
                            } else if ($acctcode == '100 200-07') {
                                if ($RecallEpiBegBal > 0) {
                                    //-- Empty adjustment if same value in recall
                                    if ($adjamount < 0) {
                                        $xadjamount *= -1;
                                    }
                                    if ($RecallEpiBegBal == $xadjamount) {
                                        $adjamount = 0;
                                    }
                                }

                                $newadjentry3 = round(floatval($adj3 + $adjamount), 2);
                                if ($adj3 == 0) {
                                    $data11["EpiAdj"] = $newadjentry3;
                                } elseif ($adj3 !== $adjamount) {
                                    $data11["EpiAdj"] = $adjamount;
                                }
                            }

                            $data11["ContStatus"] = $contstat;

                            break;
                        }
                    }
                    unset($data11);

                    if ($found == 'no') {
                        $crm = CRM::where('BookCode', $brcode)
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
                            $AreaName = (trim($crm->AreaName));
                            $ContYear = intval($crm->Others);
                            $DevCost = intval($crm->DevCoste);
                            $PrevBal = is_null($crm->EndBal) ? 0 : round(floatval($crm->EndBal), 2);
                            $PrevBalTriv = is_null($crm->TrivEndBal) ? 0 : round(floatval($crm->TrivEndBal), 2);
                            $PrevBalEpi = is_null($crm->EpiEndBal) ? 0 : round(floatval($crm->EpiEndBal), 2);
                            $AdjEntry = $TrivAdj = $EpiAdj = 0;

                            if ($acctcode == '100 200-01') {
                                $AdjEntry = $adjamount;
                            } else if ($acctcode == '100 200-07') {
                                $EpiAdj = $adjamount;
                            } else {
                                $TrivAdj = $adjamount;
                            }

                            if ($AreaId == "ORIG") {
                                $results = DB::table("$brcode1.dbo.tSlLots")
                                    ->select('areaid', 'areaname')
                                    ->leftJoin('fin_tbl_areagpr', 'tSlLots.LotArea', '=', 'fin_tbl_areagpr.areaname')
                                    ->where('fin_tbl_areagpr.brcode', $brcode)
                                    ->where('tSlLots.ContractNumber', $ContNumber)
                                    ->first();

                                if ($results) {
                                    $AreaId = trim($results->areaid);
                                    $AreaName = (trim($results->areaname));
                                } else {
                                    $AreaId = "";
                                    $AreaName = "";
                                }
                            }

                            $filledData = [
                                "BrCode" => $brcode,
                                "BookCode" => $BookCode,
                                "ContNumber" => $contno,
                                "ContDate" => $ContDate,
                                "Mi" => $Mi,
                                "PayMode" => $PayMode,
                                "CaBegBal" => $PrevBal,
                                "TrivCaBegBal" => $PrevBalTriv,
                                "EpiCaBegBal" => $PrevBalEpi,
                                "AdjEntry" => $AdjEntry,
                                "TrivAdj" => $TrivAdj,
                                "EpiAdj" => $EpiAdj,
                                "AreaId" => $AreaId,
                                "AreaName" => $AreaName,
                                "ContYear" => $ContYear,
                                "ContStatus" => $jvnumber,
                            ];

                            $mergedData  = array_merge($this->templateData(), $filledData);
                            array_push($arrayData, $mergedData);
                        }
                    }
                }
            }
        }

        //Gather cancelled contract

        $cancel = CancelContract::select('contractnumber', 'ContractDate', 'ContractYear', 'lot_bal', 'triv_bal')
            ->whereBetween('canceldate', [$from, $to])
            ->get();

        if (count($cancel) > 0) {

            foreach ($cancel as $data12) {
                $contno = trim($data12->contractnumber);
                $RunBal = round(floatval($data12->lot_bal), 2);
                $RunBalTriv = round(floatval($data12->triv_bal), 2);
                $contDate = date("Y-m-d", strtotime($data12->ContractDate));
                $contyear = intval($data12->ContractYear);

                if ($RunBal >= 0 || $RunBalTriv >= 0) {
                    foreach ($arrayData as $array) {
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
        foreach ($arrayData as &$array) {
            $cContNumber = $array["ContNumber"];
            $statusData = $array["ContStatus"];
            $cContStatus = $this->getTrimmedSubstr($statusData, 9);
            $ContStatus = $this->getTrimmedSubstr($statusData, 13);
            $rContStatus = $this->getTrimmedSubstr($statusData, 14);
            $uContStatus = $this->getTrimmedSubstr($statusData, 11);

            if ($rContStatus == 'Reinstate from') {
                $xAdjEntry = is_null($array["AdjEntry"]) || empty($array["AdjEntry"]) ? 0 : round(floatval($array["AdjEntry"]), 2);
                if ($xAdjEntry <= 0) {
                    $xAdjEntry *= -1;
                }
                $array["ReBegBal"] = $xAdjEntry;
                $array["AdjEntry"] = 0;

                $disCont = trim(substr($array["ContStatus"], 15, 11));

                foreach ($arrayData as &$data13) {
                    if (trim($data13["ContNumber"]) == $disCont) {


                        $xValues =  $this->arrayAmountCheker($data13);

                        // Calculation using the associative array
                        $xCaBalAmt = round(floatval(($xValues['xBegBal'] + $xValues['xCaBegBal'] + $xValues['xReBegBal'] + $xValues['xTrBegBal'] +
                            $xValues['xUpBegBal'] + $xValues['xDwBegBal'] + $xValues['xSJ']) -
                            ($xValues['xCrjCs'] + $xValues['xCrjDp'] + $xValues['xCrjFp'] + $xValues['xCrjInst'] + $xValues['xAdjEntry'])), 2);

                        $xTrivCaBalAmt = round(floatval(($xValues['xTrivBegBal'] + $xValues['xTrivCaBegBal'] + $xValues['xTrivSJ']) -
                            ($xValues['xTrivCs'] + $xValues['xTrivDp'] + $xValues['xTrivFp'] + $xValues['xTrivInst'] + $xValues['xTrivAdj'])), 2);

                        $xContStatus = "Reinstate to " . $cContNumber;
                        $data13["CaBalAmt"] = $xCaBalAmt;
                        $data13["TrivCaBalAmt"] = $xTrivCaBalAmt;
                        $data13["ContStatus"] = $xContStatus;

                        break;
                    }
                }
                unset($data13);
            }

            if ($ContStatus == 'Transferred t') {
                $disCont = trim(substr($array["ContStatus"], 15, 11));

                foreach ($arrayData as $data14) {
                    if (trim($data14["ContNumber"]) == $cContNumber) {

                        $xValues = $this->arrayAmountCheker($data14);

                        $xBegBal = $xValues['xBegBal'];
                        $xCaBegBal = $xValues['xCaBegBal'];
                        $xReBegBal = $xValues['xReBegBal'];
                        $xTrBegBal = $xValues['xTrBegBal'];
                        $xUpBegBal = $xValues['xUpBegBal'];
                        $xDwBegBal = $xValues['xDwBegBal'];
                        $xTrivBegBal = $xValues['xTrivBegBal'];
                        $xTrivCaBegBal = $xValues['xTrivCaBegBal'];
                        $xSJ = $xValues['xSJ'];
                        $xTrivSJ = $xValues['xTrivSJ'];
                        $xCrjCs = $xValues['xCrjCs'];
                        $xTrivCs = $xValues['xTrivCs'];
                        $xCrjDp = $xValues['xCrjDp'];
                        $xTrivDp = $xValues['xTrivDp'];
                        $xCrjFp = $xValues['xCrjFp'];
                        $xTrivFp = $xValues['xTrivFp'];
                        $xCrjInst = $xValues['xCrjInst'];
                        $xTrivInst = $xValues['xTrivInst'];
                        $xAdjEntry = $xValues['xAdjEntry'];
                        $xTrivAdj = $xValues['xTrivAdj'];


                        $xCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                        $xTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                        $data14["CaBalAmt"] = $xCaBalAmt;
                        $data14["TrivCaBalAmt"] = $xTrivCaBalAmt;

                        if (($xCaBalAmt + $xTrivCaBalAmt) > 0) {
                            foreach ($arrayData as &$rectransfer) {
                                if (trim($rectransfer["ContNumber"]) == $disCont) {
                                    $rectransfer["TrBegBal"] = $xCaBalAmt + $xTrivCaBalAmt;
                                    break;
                                }
                            }
                            unset($rectransfer);
                        }

                        break;
                    }
                }
                unset($data14);
            }

            if ($uContStatus == 'Upgraded to') {
                $disCont = trim(substr($array["ContStatus"], 12, 11));
                foreach ($arrayData as &$data15) {
                    if (trim($data15["ContNumber"]) == $cContNumber) {
                        $xValues = $this->arrayAmountCheker($data15);

                        $xBegBal = $xValues['xBegBal'];
                        $xCaBegBal = $xValues['xCaBegBal'];
                        $xReBegBal = $xValues['xReBegBal'];
                        $xTrBegBal = $xValues['xTrBegBal'];
                        $xUpBegBal = $xValues['xUpBegBal'];
                        $xDwBegBal = $xValues['xDwBegBal'];
                        $xTrivBegBal = $xValues['xTrivBegBal'];
                        $xTrivCaBegBal = $xValues['xTrivCaBegBal'];
                        $xSJ = $xValues['xSJ'];
                        $xTrivSJ = $xValues['xTrivSJ'];
                        $xCrjCs = $xValues['xCrjCs'];
                        $xTrivCs = $xValues['xTrivCs'];
                        $xCrjDp = $xValues['xCrjDp'];
                        $xTrivDp = $xValues['xTrivDp'];
                        $xCrjFp = $xValues['xCrjFp'];
                        $xTrivFp = $xValues['xTrivFp'];
                        $xCrjInst = $xValues['xCrjInst'];
                        $xTrivInst = $xValues['xTrivInst'];
                        $xAdjEntry = $xValues['xAdjEntry'];
                        $xTrivAdj = $xValues['xTrivAdj'];

                        $xCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                        $xTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                        $data15["CaBalAmt"] = $xCaBalAmt;
                        $data15["TrivCaBalAmt"] = $xTrivCaBalAmt;

                        if (($xCaBalAmt + $xTrivCaBalAmt) > 0) {
                            foreach ($arrayData as &$recupgrade) {
                                if (trim($recupgrade["ContNumber"]) == $disCont) {
                                    $recupgrade["UpBegBal"] = $xCaBalAmt + $xTrivCaBalAmt;
                                    break;
                                }
                            }
                            unset($datrecupgradea15);
                        }

                        break;
                    }
                }
                unset($data15);
            }

            if ($cContStatus == 'Cancelled') {
                foreach ($arrayData as &$data16) {
                    if (trim($data16["ContNumber"]) == $cContNumber) {
                        $xBegBal = $this->amountChecker($data16["BegBal"]);
                        $xTrivBegBal = $this->amountChecker($data16["TrivBegBal"]);
                        $xEpiBegBal = $this->amountChecker($data16["EpiBegBal"]);
                        $xCaBegBal = $this->amountChecker($data16["CaBegBal"]);
                        $xTrivCaBegBal = $this->amountChecker($data16["TrivCaBegBal"]);
                        $xEpiCaBegBal = $this->amountChecker($data16["EpiCaBegBal"]);
                        $xReBegBal = $this->amountChecker($data16["ReBegBal"]);
                        $xTrBegBal = $this->amountChecker($data16["TrBegBal"]);
                        $xUpBegBal = $this->amountChecker($data16["UpBegBal"]);
                        $xDwBegBal = $this->amountChecker($data16["DwBegBal"]);
                        $xSJ = $this->amountChecker($data16["SJ"]);
                        $xTrivSJ = $this->amountChecker($data16["TrivSJ"]);
                        $xEpiSJ = $this->amountChecker($data16["EpiSJ"]);
                        $xCrjCs = $this->amountChecker($data16["CrjCs"]);
                        $xTrivCs = $this->amountChecker($data16["TrivCs"]);
                        $xEpiCs = $this->amountChecker($data16["EpiCs"]);
                        $xCrjDp = $this->amountChecker($data16["CrjDp"]);
                        $xTrivDp = $this->amountChecker($data16["TrivDp"]);
                        $xEpiDp = $this->amountChecker($data16["EpiDp"]);
                        $xCrjFp = $this->amountChecker($data16["CrjFp"]);
                        $xTrivFp = $this->amountChecker($data16["TrivFp"]);
                        $xEpiFp = $this->amountChecker($data16["EpiFp"]);
                        $xCrjInst = $this->amountChecker($data16["CrjInst"]);
                        $xTrivInst = $this->amountChecker($data16["TrivInst"]);
                        $xEpiInst = $this->amountChecker($data16["EpiInst"]);
                        $xAdjEntry = $this->amountChecker($data16["AdjEntry"]);
                        $xTrivAdj = $this->amountChecker($data16["TrivAdj"]);
                        $xEpiAdj = $this->amountChecker($data16["EpiAdj"]);
                        $xCaBalAmt = $this->amountChecker($data16["CaBalAmt"]);
                        $xTrivCaBalAmt = $this->amountChecker($data16["TrivCaBalAmt"]);
                        $xEpiCaBalAmt = $this->amountChecker($data16["EpiCaBalAmt"]);

                        $nCaBalAmt = round(floatval(($xBegBal + $xCaBegBal + $xReBegBal + $xTrBegBal + $xUpBegBal + $xDwBegBal + $xSJ) - ($xCrjCs + $xCrjDp + $xCrjFp + $xCrjInst + $xAdjEntry)), 2);
                        $nTrivCaBalAmt = round(floatval(($xTrivBegBal + $xTrivCaBegBal + $xTrivSJ) - ($xTrivCs + $xTrivDp + $xTrivFp + $xTrivInst + $xTrivAdj)), 2);
                        $nEpiCaBalAmt = round(floatval(($xEpiBegBal + $xEpiCaBegBal + $xEpiSJ) - ($xEpiCs + $xEpiDp + $xEpiFp + $xEpiInst + $xEpiAdj)), 2);

                        if ($nCaBalAmt == 0) {
                            $nCaBalAmt = $xCaBalAmt;
                        }
                        if ($nTrivCaBalAmt == 0) {
                            $nTrivCaBalAmt = $xTrivCaBalAmt;
                        }
                        if ($nCaBalAmt == $xAdjEntry) {
                            $data16["AdjEntry"] = 0;
                            $nCaBalAmt = $xAdjEntry;
                        }
                        if ($nTrivCaBalAmt == $xTrivAdj) {
                            $data16["TrivAdj"] = 0;
                            $nTrivCaBalAmt = $xTrivAdj;
                        }
                        if ($nEpiCaBalAmt == $xEpiCaBalAmt) {
                            $data16["EpiAdj"] = 0;
                            $nEpiCaBalAmt = $xEpiCaBalAmt;
                        }
                        $data16["CaBalAmt"] = $nCaBalAmt;
                        $data16["TrivCaBalAmt"] = $nTrivCaBalAmt;
                        $data16["EpiCaBalAmt"] = $nEpiCaBalAmt;

                        break;
                    }
                }
                unset($data16);
            }
        }
        unset($array);


        // return count($arrayData);
        //-- Saving Extracted Record
        foreach ($arrayData as $row) {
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
            $xAreaName = str_replace("Ñ", "N", ($row["AreaName"]));
            $xContYear = $row["ContYear"];
            $xDevCost = $row["DevCost"];
            $xContStatus = $row["ContStatus"];

            //Updating Ending Balances
            $xEndBal = round(floatval(
                ($this->convertToFloat($xBegBal) +
                    $this->convertToFloat($xCaBegBal) +
                    $this->convertToFloat($xReBegBal) +
                    $this->convertToFloat($xTrBegBal) +
                    $this->convertToFloat($xUpBegBal) +
                    $this->convertToFloat($xDwBegBal) +
                    $this->convertToFloat($xSJ))
                    -
                    ($this->convertToFloat($xCrjCs) +
                        $this->convertToFloat($xCrjDp) +
                        $this->convertToFloat($xCrjFp) +
                        $this->convertToFloat($xCrjInst) +
                        $this->convertToFloat($xAdjEntry) +
                        $this->convertToFloat($xCaBalAmt))
            ), 2);

            $xTrivEndBal = round(floatval(
                ($this->convertToFloat($xTrivBegBal) +
                    $this->convertToFloat($xTrivCaBegBal) +
                    $this->convertToFloat($xTrivSJ))
                    -
                    ($this->convertToFloat($xTrivCs) +
                        $this->convertToFloat($xTrivDp) +
                        $this->convertToFloat($xTrivFp) +
                        $this->convertToFloat($xTrivInst) +
                        $this->convertToFloat($xTrivAdj) +
                        $this->convertToFloat($xTrivCaBalAmt))
            ), 2);

            $xEpiEndBal = round(floatval(
                ($this->convertToFloat($xEpiBegBal) +
                    $this->convertToFloat($xEpiCaBegBal) +
                    $this->convertToFloat($xEpiSJ))
                    -
                    ($this->convertToFloat($xEpiCs) +
                        $this->convertToFloat($xEpiDp) +
                        $this->convertToFloat($xEpiFp) +
                        $this->convertToFloat($xEpiInst) +
                        $this->convertToFloat($xEpiAdj) +
                        $this->convertToFloat($xEpiCaBalAmt))
            ), 2);


            //INSERT NEW DATA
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
        // });

        return response()->json(['message' => 'Extraction Success!', 'result' => $arrayData]);
        // } catch (\Exception $e) {
        //     return response()->json(['message' => $e->getMessage()], 400);
        // }
    }




    public function recallContract(Request $request)
    {
        $from = $request->date_from;
        $to = $request->date_to;
        $brcode = $request->branch_code;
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
        $brcode = $request->branch_code;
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
        $brcode = $request->branch_code;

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
        $brcode = $request->branch_code;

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
        $brcode = $request->branch_code;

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
            ->where('brcode', $request->branch_code)
            ->where('BookCode', '!=', $request->branch_code)
            ->whereDate('DateFrom', '>=', $request->date_from)
            ->whereDate('DateTo', '<=', $request->date_to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();

        return response()->json($areaname);

        $branch = LBBranch::select('BusName')
            ->where('brcode', '=', $request->branch_code)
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
        $brcode = $request->branch_code;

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

        $branch = LBBranch::select('brcode', 'brloc')
            ->whereIn('company', ['EGMPC'])
            // ->where('brcode', $brcode)
            ->get();
        return checker($branch);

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

    public function getAreas($brcode, $from, $to)
    {

        $areaarray = [];     // Initialize array to prevent undefined variable issues
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$from, $to]) // More efficient date filtering
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc')
            ->orderBy('Others', 'asc')
            ->get();


        if ($areas->isNotEmpty()) { // Use isNotEmpty() for better readability
            foreach ($areas as $area) {
                $disarr = trim(mb_convert_encoding(str_replace("Ñ", "N", $area->AreaName), "UTF-8", "ISO-8859-1"))
                    . '^' . intval($area->Others)
                    . '^' . floatval($area->DevCost); // Corrected: Use DevCost instead of SomeFloatValue

                $areaarray[] = ["disarr" => $disarr, 'disContractYear' => trim($area->Others), 'DevCost' => $area->DevCost,]; // Simplified array push
            }
        }
        return $areaarray;
    }
    public function balanceChecker($amount)
    {
        $amount = round((float) $amount, 2);
        return $amount == 0 ? '' : $amount;
    }
    function formatSum($total, $value)
    {
        return (float) $total + (float) $value;
    }
    public function printCRMLot($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        $pdfile = "CRM_LOT_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $myarray = [];
        $foundrecord = false;
        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $header['pdf_name'] = "CRM_LOT_" . date("MY", strtotime($from)) . ".pdf";
        $header['title'] = 'CONTRACT RECEIVABLE MONITORING - LOT';
        $header['period_covered'] = 'As of : ' . date('F d, Y', strtotime($date_from)) . ' — ' . date('F d, Y', strtotime($date_to));

        //-- Branch Location
        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        //-- Gather Per AreaName
        $recordHead = [];
        $totals = [];

        $DEFAULT_TOTALS = [
            "BegBal"     => 0,
            "CaBegBal"   => 0,
            "ReBegBal"   => 0,
            "TrBegBal"   => 0,
            "UpBegBal"   => 0,
            "DwBegBal"   => 0,
            "SJ"         => 0,
            "CrjCs"      => 0,
            "CrjFp"      => 0,
            "CrjDp"      => 0,
            "CrjInst"    => 0,
            "AdjEntry"   => 0,
            "CaBalAmt"   => 0,
            "EndBal"     => 0,
        ];

        $groupTotal = $DEFAULT_TOTALS;
        $grandTotal = $DEFAULT_TOTALS;

        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$from, $to]) // More efficient date filtering
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc')
            ->orderBy('Others', 'asc')
            ->get();


        foreach ($areas as $area) {
            $totals = $DEFAULT_TOTALS;

            $areaName = trim($area->AreaName);
            $contYear = trim($area->Others);
            $crm = CRM::select('AreaName', 'ContNumber', 'ContDate', 'BegBal', 'CaBegBal', 'ReBegBal', 'TrBegBal', 'UpBegBal', 'DwBegBal', 'SJ', 'CrjCs', 'CrjFp', 'CrjDp', 'CrjInst', 'AdjEntry', 'CaBalAmt', 'EndBal', 'ContStatus', 'Posted',)
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', '=', $areaName)
                ->where('Others', '=', $area->Others)
                ->orderBy('ContNumber')
                ->get();

            if (count($crm) > 0) {

                // Apply balanceChecker to all values in $crm
                $crm = $crm->map(function ($data1) use (&$totals,) {

                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $BegBal = $this->balanceChecker($data1->BegBal);
                    $CaBegBal = $this->balanceChecker($data1->CaBegBal);
                    $ReBegBal = $this->balanceChecker($data1->ReBegBal);
                    $TrBegBal = $this->balanceChecker($data1->TrBegBal);
                    $UpBegBal = $this->balanceChecker($data1->UpBegBal);
                    $DwBegBal = $this->balanceChecker($data1->DwBegBal);
                    $SJ = $this->balanceChecker($data1->SJ);
                    $CrjCs = $this->balanceChecker($data1->CrjCs);
                    $CrjFp = $this->balanceChecker($data1->CrjFp);
                    $CrjDp = $this->balanceChecker($data1->CrjDp);
                    $CrjInst = $this->balanceChecker($data1->CrjInst);
                    $AdjEntry = $this->balanceChecker($data1->AdjEntry);
                    $CaBalAmt = $this->balanceChecker($data1->CaBalAmt);
                    $EndBal = $this->balanceChecker($data1->EndBal);
                    $ContStatus = trim($data1->ContStatus);
                    $cContStatus = substr($ContStatus, 0, 11);
                    $Posted = intval($data1->Posted);

                    $values = [
                        $BegBal,
                        $CaBegBal,
                        $ReBegBal,
                        $TrBegBal,
                        $UpBegBal,
                        $DwBegBal,
                        $SJ,
                        $CrjCs,
                        $CrjFp,
                        $CrjDp,
                        $CrjInst,
                        $AdjEntry,
                        $CaBalAmt,
                        $EndBal
                    ];


                    if (array_sum($values) != 0 || ($cContStatus == 'Transferred')) {
                        // $totals['areaName'] = $areaName;
                        $totals["BegBal"]     = $this->formatSum($totals["BegBal"], $BegBal);
                        $totals["CaBegBal"]   = $this->formatSum($totals["CaBegBal"], $CaBegBal);
                        $totals["ReBegBal"]   = $this->formatSum($totals["ReBegBal"], $ReBegBal);
                        $totals["TrBegBal"]   = $this->formatSum($totals["TrBegBal"], $TrBegBal);
                        $totals["UpBegBal"]   = $this->formatSum($totals["UpBegBal"], $UpBegBal);
                        $totals["DwBegBal"]   = $this->formatSum($totals["DwBegBal"], $DwBegBal);
                        $totals["SJ"]         = $this->formatSum($totals["SJ"], $SJ);
                        $totals["CrjCs"]      = $this->formatSum($totals["CrjCs"], $CrjCs);
                        $totals["CrjFp"]      = $this->formatSum($totals["CrjFp"], $CrjFp);
                        $totals["CrjDp"]      = $this->formatSum($totals["CrjDp"], $CrjDp);
                        $totals["CrjInst"]    = $this->formatSum($totals["CrjInst"], $CrjInst);
                        $totals["AdjEntry"]   = $this->formatSum($totals["AdjEntry"], $AdjEntry);
                        $totals["CaBalAmt"]   = $this->formatSum($totals["CaBalAmt"], $CaBalAmt);
                        $totals["EndBal"]     = $this->formatSum($totals["EndBal"], $EndBal);

                        return [
                            // 'AreaName'  => trim($data1->AreaName),
                            'ContNumber' => trim($ContNumber),
                            'ContDate'   => $ContDate,
                            'BegBal'     => $BegBal ? number_format($BegBal, 2) : "",
                            'CaBegBal'   => $CaBegBal ? number_format($CaBegBal, 2) : "",
                            'ReBegBal'   => $ReBegBal ? number_format($ReBegBal, 2) : "",
                            'TrBegBal'   => $TrBegBal ? number_format($TrBegBal, 2) : "",
                            'UpBegBal'   => $UpBegBal ? number_format($UpBegBal, 2) : "",
                            'DwBegBal'   => $DwBegBal ? number_format($DwBegBal, 2) : "",
                            'SJ'         => $SJ ? number_format($SJ, 2) : "",
                            'CrjCs'      => $CrjCs ? number_format($CrjCs, 2) : "",
                            'CrjFp'      => $CrjFp ? number_format($CrjFp, 2) : "",
                            'CrjDp'      => $CrjDp ? number_format($CrjDp, 2) : "",
                            'CrjInst'    => $CrjInst ? number_format($CrjInst, 2) : "",
                            'AdjEntry'   => $AdjEntry ? number_format($AdjEntry, 2) : "",
                            'CaBalAmt'   => $CaBalAmt ? number_format($CaBalAmt, 2) : "",
                            'EndBal'     => $EndBal ? number_format($EndBal, 2) : "",
                            'ContStatus' => substr($data1->ContStatus, 0, 11),
                            'Posted'     => $Posted,
                        ];
                    }
                });

                $devCost = number_format($area->DevCost, 2, '.', ',');

                $myarray[$areaName]['Contract Year ' . $contYear . ' DEVELOPMENT COST: ' . $devCost] = [
                    'data' => $crm,
                    'subtotal' => ['contYear' => $contYear, 'totals' => $totals, 'area' => $areaName],
                ];

                foreach ($totals as $key => $value) {

                    $grandTotal[$key] = $this->formatSum($grandTotal[$key], $value);
                }
            }
        }

        $groupTotal = [];

        foreach ($myarray as $key => $value) {
            foreach ($value as $data) {
                if (isset($data['subtotal'])) {
                    $subtotalDetails = $data['subtotal'];
                    $areaName = $subtotalDetails['area']; // Extract the area name

                    if (!isset($groupTotal[$areaName])) {
                        // Initialize groupTotal array
                        $groupTotal[$areaName] = ["groupTotal" => []];
                    }

                    // Iterate over totals and sum values correctly
                    foreach ($subtotalDetails['totals'] as $field => $amount) {
                        // Ensure numeric conversion before adding and round to 2 decimal places
                        $sum = round(($groupTotal[$areaName]["groupTotal"][$field] ?? '0.00') + (float) $amount, 2);

                        // Always format with two decimal places
                        $groupTotal[$areaName]["groupTotal"][$field] = number_format($sum, 2, '.', '');
                    }
                }
            }
        }


        $myarray["GROUP AREA TOTAL"] = $groupTotal;
        $myarray["GRAND TOTAL"] = $grandTotal;

        // return $myarray;
        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;
        $header['footer_details']['print_name'] = 'CONTRACT RECEIVABLE MONITORING - LOT';
        $header['footer_details']['covered_period'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        // return ['header' => $header, 'myarray' => $myarray];
        // return $myarray;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint1.crm-print-1',
            ['header' => $header, 'myarray' => $myarray,]
        )->setPaper('folio', 'landscape');
        return $pdf->stream($pdfile);

        // OLD QUERY YUNG NASA BABA NETONG COMMENT
        return [];
        foreach ($areaarray as $data) {
            $xdisarr = $data['disarr'];
            $arr = explode("^", $xdisarr);
            $disAreaName = $arr[0];
            $disContractYear = $arr[1];
            $disDevCost = $arr[2];


            $crm = CRM::select('AreaName', 'ContNumber', 'ContDate', 'BegBal', 'CaBegBal', 'ReBegBal', 'TrBegBal', 'UpBegBal', 'DwBegBal', 'SJ', 'CrjCs', 'CrjFp', 'CrjDp', 'CrjInst', 'AdjEntry', 'CaBalAmt', 'EndBal', 'ContStatus', 'Posted',)
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', '=', $disAreaName)
                ->where('Others', '=', $disContractYear)
                ->orderBy('ContNumber')
                ->get();

            // Initialize sum variables
            $totals = [
                "BegBal"     => 0,
                "CaBegBal"   => 0,
                "ReBegBal"   => 0,
                "TrBegBal"   => 0,
                "UpBegBal"   => 0,
                "DwBegBal"   => 0,
                "SJ"         => 0,
                "CrjCs"      => 0,
                "CrjFp"      => 0,
                "CrjDp"      => 0,
                "CrjInst"    => 0,
                "AdjEntry"   => 0,
                "CaBalAmt"   => 0,
                "EndBal"     => 0,
            ];
            $sumBegBal = 0;
            if (count($crm) > 0) {
                $foundrecord = true;
                foreach ($crm as $data1) {

                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $BegBal = $this->balanceChecker($data1->BegBal);
                    $CaBegBal = $this->balanceChecker($data1->CaBegBal);
                    $ReBegBal = $this->balanceChecker($data1->ReBegBal);
                    $TrBegBal = $this->balanceChecker($data1->TrBegBal);
                    $UpBegBal = $this->balanceChecker($data1->UpBegBal);
                    $DwBegBal = $this->balanceChecker($data1->DwBegBal);
                    $SJ = $this->balanceChecker($data1->SJ);
                    $CrjCs = $this->balanceChecker($data1->CrjCs);
                    $CrjFp = $this->balanceChecker($data1->CrjFp);
                    $CrjDp = $this->balanceChecker($data1->CrjDp);
                    $CrjInst = $this->balanceChecker($data1->CrjInst);
                    $AdjEntry = $this->balanceChecker($data1->AdjEntry);
                    $CaBalAmt = $this->balanceChecker($data1->CaBalAmt);
                    $EndBal = $this->balanceChecker($data1->EndBal);
                    $ContStatus = trim($data1->ContStatus);
                    $cContStatus = substr($ContStatus, 0, 11);
                    $Posted = intval($data1->Posted);
                    $recfound = 'no';

                    $values = [
                        $BegBal,
                        $CaBegBal,
                        $ReBegBal,
                        $TrBegBal,
                        $UpBegBal,
                        $DwBegBal,
                        $SJ,
                        $CrjCs,
                        $CrjFp,
                        $CrjDp,
                        $CrjInst,
                        $AdjEntry,
                        $CaBalAmt,
                        $EndBal
                    ];


                    if (array_sum($values) != 0 || ($cContStatus == 'Transferred' && $recfound == 'no')) {
                        // Accumulate sums
                        $totals["BegBal"]     = $this->formatSum($totals["BegBal"], $BegBal);
                        $totals["CaBegBal"]   = $this->formatSum($totals["CaBegBal"], $CaBegBal);
                        $totals["ReBegBal"]   = $this->formatSum($totals["ReBegBal"], $ReBegBal);
                        $totals["TrBegBal"]   = $this->formatSum($totals["TrBegBal"], $TrBegBal);
                        $totals["UpBegBal"]   = $this->formatSum($totals["UpBegBal"], $UpBegBal);
                        $totals["DwBegBal"]   = $this->formatSum($totals["DwBegBal"], $DwBegBal);
                        $totals["SJ"]         = $this->formatSum($totals["SJ"], $SJ);
                        $totals["CrjCs"]      = $this->formatSum($totals["CrjCs"], $CrjCs);
                        $totals["CrjFp"]      = $this->formatSum($totals["CrjFp"], $CrjFp);
                        $totals["CrjDp"]      = $this->formatSum($totals["CrjDp"], $CrjDp);
                        $totals["CrjInst"]    = $this->formatSum($totals["CrjInst"], $CrjInst);
                        $totals["AdjEntry"]   = $this->formatSum($totals["AdjEntry"], $AdjEntry);
                        $totals["CaBalAmt"]   = $this->formatSum($totals["CaBalAmt"], $CaBalAmt);
                        $totals["EndBal"]     = $this->formatSum($totals["EndBal"], $EndBal);


                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                // $myarray[$disAreaName][$disContractYear]
                                $recordHead[] = ['Contract Year ' . $disContractYear . ' DEVELOPMENT COST: ' . $disDevCost];
                                $myarray[$disAreaName]['Contract Year ' . $disContractYear . ' DEVELOPMENT COST: ' . $disDevCost][] = [
                                    "AreaName"   => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate"   => $ContDate,
                                    "BegBal"     => $BegBal,
                                    "CaBegBal"   => $CaBegBal,
                                    "ReBegBal"   => $ReBegBal,
                                    "TrBegBal"   => $TrBegBal,
                                    "UpBegBal"   => $UpBegBal,
                                    "DwBegBal"   => $DwBegBal,
                                    "SJ"         => $SJ,
                                    "CrjCs"      => $CrjCs,
                                    "CrjFp"      => $CrjFp,
                                    "CrjDp"      => $CrjDp,
                                    "CrjInst"    => $CrjInst,
                                    "AdjEntry"   => $AdjEntry,
                                    "CaBalAmt"   => $CaBalAmt,
                                    "EndBal"     => $EndBal,
                                    "ContStatus" => $ContStatus,
                                ];
                                // Add a separate "Total" key
                                // $myarray[$disAreaName]['SUBTOTAL']["SUBTOTAL ($disContractYear)"] = []; // Clear previous data
                                // $myarray[$disAreaName]["SUBTOTAL ($disContractYear)"] = $totals;

                                break; // Exit loop once a match is found

                            }
                        }
                    }
                }
            }
            if ($Posted > 0) {
                $draft = '';
                $footerremarks = 'Run Date:';
            }
        }

        //PRINT DATA
        if (!$foundrecord) {
            return response()->json(['message' => 'No record found!'], 400);
        }



        // foreach ($myarray as $data) {
        //     return $data;
        // }

        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;
        $header['footer_details']['print_name'] = 'CONTRACT RECEIVABLE MONITORING - LOT';
        $header['footer_details']['covered_period'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));


        // return ['areaarray' => $areaarray, 'myarray' => $myarray];
        // // data to be printed
        // return ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint1.crm-print-1',
            ['header' => $header, 'myarray' => $myarray, 'areaarray' => $areaarray]
        )->setPaper('folio', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function computeCRMYear($brcode, $from, $to)
    {
        $myarr2 = array();
        $addme = 0;
        $year = CRM::select("Others")->where('BookCode', $brcode)->whereDate('DateFrom', '<=', $from)
            ->whereDate('DateTo', '>=', $to)
            ->groupBy('Others', "Posted")->orderBy('Others')->distinct()
            ->get();

        foreach ($year as $crm) {
            $conyear = $crm->Others;

            $bal = CRM::selectRaw("sum(BegBal) as begbal, sum(CaBegBal) as cabegbal, sum(ReBegBal) as rebegbal, sum(TrBegBal) as trbegbal, sum(UpBegBal) as upbegbal, sum(DwBegBal) as dwbegbal, sum(SJ) as sj, sum(CrjCs) as crjcs, sum(CrjFp) as crjfp, sum(CrjDp) as crjdp, sum(CrjInst) as crjinst, sum(AdjEntry) as adjentry, sum(CaBalAmt) as cabalamt, sum(EndBal) as endbal")
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where("Others", $conyear)
                ->first();

            if ($bal) {
                $myarr2[$conyear][] = array(
                    "Type" => "LOT",
                    "BegBal" => (float) $bal->begbal ?? 0.00,
                    "CaBegBal" => (float) $bal->cabegbal ?? 0.00,
                    "ReBegBal" => (float) $bal->rebegbal ?? 0.00,
                    "TrBegBal" => (float) $bal->trbegbal ?? 0.00,
                    "UpBegBal" => (float) $bal->upbegbal ?? 0.00,
                    "DwBegBal" => (float) $bal->dwbegbal ?? 0.00,
                    "SJ" => (float) $bal->sj ?? 0.00,
                    "CrjCs" => (float) $bal->crjcs ?? 0.00,
                    "CrjFp" => (float) $bal->crjfp ?? 0.00,
                    "CrjDp" => (float) $bal->crjdp ?? 0.00,
                    "CrjInst" => (float) $bal->crjinst ?? 0.00,
                    "AdjEntry" => (float) $bal->adjentry ?? 0.00,
                    "CaBalAmt" => (float) $bal->cabalamt ?? 0.00,
                    "EndBal" => (float) $bal->endbal ?? 0.00,
                );
            }

            $triv = CRM::selectRaw("sum(TrivBegBal) as trivbegbal, sum(TrivCaBegBal) as trivcabegbal, sum(TrivSJ) as trivsj, sum(TrivCs) as trivcs, sum(TrivFp) as trivfp, sum(TrivDp) as trivdp, sum(TrivInst) as trivinst, sum(TrivAdj) as trivadj, sum(TrivCaBalAmt) as trivcabalamt, sum(TrivEndBal) as trivendbal")
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where("Others", $conyear)
                ->first();

            $addme = $triv->trivbegbal + $triv->trivcabegbal + $triv->trivsj + $triv->trivcs + $triv->trivfp + $triv->trivdp + $triv->trivinst + $triv->trivadj + $triv->trivcabalamt + $triv->trivendbal;

            if ($addme > 0) {
                $myarr2[$conyear][] = array(
                    "Type" => "PLAN",
                    "BegBal" => (float) $triv->trivbegbal ?? 0.00,
                    "CaBegBal" => (float) $triv->trivcabegbal ?? 0.00,
                    "ReBegBal" => "",
                    "TrBegBal" => "",
                    "UpBegBal" => "",
                    "DwBegBal" => "",
                    "SJ" => (float) $triv->trivsj ?? 0.00,
                    "CrjCs" => (float) $triv->trivcs ?? 0.00,
                    "CrjFp" => (float) $triv->trivfp ?? 0.00,
                    "CrjDp" => (float) $triv->trivdp ?? 0.00,
                    "CrjInst" => (float) $triv->trivinst ?? 0.00,
                    "AdjEntry" => (float) $triv->trivadj ?? 0.00,
                    "CaBalAmt" => (float) $triv->trivcabalamt ?? 0.00,
                    "EndBal" => (float) $triv->trivendbal ?? 0.00,
                );
            }

            $epi = CRM::selectRaw("sum(EpiBegBal) as epibegbal, sum(EpiCaBegBal) as epicabegbal, sum(EpiSJ) as episj, sum(EpiCs) as epics, sum(EpiFp) as epifp, sum(EpiDp) as epidp, sum(EpiInst) as epiinst, sum(EpiAdj) as epiadj, sum(EpiCaBalAmt) as epicabalamt, sum(EpiEndBal) as epiendbal")
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where("Others", $conyear)
                ->first();

            $addme = $epi->epibegbal + $epi->epicabegbal + $epi->episj + $epi->epics + $epi->epifp + $epi->epidp + $epi->epiinst + $epi->epiadj + $epi->epicabalamt + $epi->epiendbal;

            if ($addme > 0) {
                $myarr2[$conyear][] = array(
                    "Type" => "EPI",
                    "BegBal" => (float) $epi->epibegbal ?? 0.00,
                    "CaBegBal" => (float) $epi->epicabegbal ?? 0.00,
                    "ReBegBal" => "",
                    "TrBegBal" => "",
                    "UpBegBal" => "",
                    "DwBegBal" => "",
                    "SJ" => (float) $epi->episj ?? 0.00,
                    "CrjCs" => (float) $epi->epics ?? 0.00,
                    "CrjFp" => (float) $epi->epifp ?? 0.00,
                    "CrjDp" => (float) $epi->epidp ?? 0.00,
                    "CrjInst" => (float) $epi->epiinst ?? 0.00,
                    "AdjEntry" => (float) $epi->epiadj ?? 0.00,
                    "CaBalAmt" => (float) $epi->epicabalamt ?? 0.00,
                    "EndBal" => (float) $epi->epiendbal ?? 0.00,
                );
            }
        }

        return ["myarray2" => $myarr2, "yeararray" => $year];
    }

    public function printCRMSummary($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to, "empid" => $empid] = $request;
        $header = array();

        $libraries = new LibrariesCtrl();

        $header['branch_details'] = $libraries->getBranchDetails($brcode)->BrLoc;
        //-- Prepared by
        $header['employee_details'] = $libraries->getEmployee($empid)->getData();
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);

        $areaarray = [];
        $combinearray = [];
        $myarray1 = array();
        $myarray3 = array();
        $foundrecord = 0;

        $pdfile = "CRM_SUMMARY_" . date("MY", strtotime($date_from)) . ".pdf";
        $header['pdf_name'] = $pdfile;
        $header['print_name'] = "CONTRACT RECEIVABLE MONITORING - SUMMARY";
        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        //-- Get Per AreaName
        $areas = CRM::select('AreaName as arname')
            ->where('BookCode', $brcode)->whereDate('DateFrom', '<=', $from)
            ->whereDate('DateTo', '>=', $to)
            ->groupBy('AreaName')->orderBy('AreaName')
            ->distinct()->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $Posted = intval($area->Posted);
            }

            if ($Posted > 0) {
                $draft = '';
                $footerremarks = 'Run Date:';
            }
        }

        $header['title'] = "CONTRACT RECEIVABLE MONITORING - SUMMARY";
        $header['draft'] = $draft;
        $header['footer_remarks'] = $footerremarks;

        //-- Get Per Year and Area
        $contyear = CRM::select('Others', 'AreaName')->where('BookCode', $brcode)
            ->whereDate('DateFrom', '<=', $from)->whereDate('DateTo', '>=', $to)
            ->groupBy('AreaName', 'Others')->orderBy('Others', 'asc')
            ->orderBy('AreaName', 'asc')->get();

        if (count($contyear) > 0) {
            foreach ($contyear as $data) {
                $disarr = intval($data->Others) . '^' . trim(utf8_encode(str_replace("Ñ", "N", ($data->AreaName))));
                $combinearray[] = array("disarr" => $disarr);
            }
        }

        $areaarray = CRM::select("AreaName")->where("BookCode", $brcode)->where('BookCode', $brcode)
            ->whereDate('DateFrom', '<=', $from)->whereDate('DateTo', '>=', $to)->orderBy("AreaName")->distinct("AreaName")->get();

        //-- Gather Per AreaName
        foreach ($areaarray as $data1) {
            $AreaName = $data1['AreaName'];
            $addme = 0;

            $total = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($total) {
                $foundrecord++;
                $BegBal = (float) $total->begbal;
                $CaBegBal = (float) $total->cabegbal;
                $ReBegBal = (float) $total->rebegbal;
                $TrBegBal = (float) $total->trbegbal;
                $UpBegBal = (float) $total->upbegbal;
                $DwBegBal = (float) $total->dwbegbal;
                $SJ = (float) $total->sj;
                $CrjCs = (float) $total->crjcs;
                $CrjFp = (float) $total->crjfp;
                $CrjDp = (float) $total->crjdp;
                $CrjInst = (float) $total->crjinst;
                $AdjEntry = (float) $total->adjentry;
                $CaBalAmt = (float) $total->cabalamt;
                $EndBal = (float) $total->endbal;

                $myarray1[$AreaName][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $sum = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($sum) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $sum->trivbegbal;
                $addme += $TrivCaBegBal = (float) $sum->trivcabegbal;
                $addme += $TrivSJ = (float) $sum->trivsj;
                $addme += $TrivCs = (float) $sum->trivcs;
                $addme += $TrivFp = (float) $sum->trivfp;
                $addme += $TrivDp = (float) $sum->trivdp;
                $addme += $TrivInst = (float) $sum->trivinst;
                $addme += $TrivAdj = (float) $sum->trivadj;
                $addme += $TrivCaBalAmt = (float) $sum->trivcabalamt;
                $addme += $TrivEndBal = (float) $sum->trivendbal;

                if ($addme > 0) {
                    $myarray1[$AreaName][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result = CRM::selectRaw('SUM(EpiBegBal) as epibegbal')
                ->selectRaw('SUM(EpiCaBegBal) as epicabegbal')
                ->selectRaw('SUM(EpiSJ) as episj')
                ->selectRaw('SUM(EpiCs) as epics')
                ->selectRaw('SUM(EpiFp) as epifp')
                ->selectRaw('SUM(EpiDp) as epidp')
                ->selectRaw('SUM(EpiInst) as epiinst')
                ->selectRaw('SUM(EpiAdj) as epiadj')
                ->selectRaw('SUM(EpiCaBalAmt) as epicabalamt')
                ->selectRaw('SUM(EpiEndBal) as epiendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($result) {
                // Reset before increment
                $addme = 0;
                $foundrecord++;
                $addme += $EpiBegBal = (float) $result->epibegbal;
                $addme += $EpiCaBegBal = (float) $result->epicabegbal;
                $addme += $EpiSJ = (float) $result->episj;
                $addme += $EpiCs = (float) $result->epics;
                $addme += $EpiFp = (float) $result->epifp;
                $addme += $EpiDp = (float) $result->epidp;
                $addme += $EpiInst = (float) $result->epiinst;
                $addme += $EpiAdj = (float) $result->epiadj;
                $addme += $EpiCaBalAmt = (float) $result->epicabalamt;
                $addme += $EpiEndBal = (float) $result->epiendbal;

                if ($addme > 0) {
                    $myarray1[$AreaName][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }

        //-- Gather Per AreaName And Year
        foreach ($combinearray as $year) {
            $xdisarr = $year['disarr'];

            $arr = explode("^", $xdisarr);
            $disContractYear = $arr[0];
            $disAreaName = $arr[1];
            $addme = 0;

            $result1 = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result1) {
                $foundrecord++;
                $BegBal = (float) $result1->begbal;
                $CaBegBal = (float) $result1->cabegbal;
                $ReBegBal = (float) $result1->rebegbal;
                $TrBegBal = (float) $result1->trbegbal;
                $UpBegBal = (float) $result1->upbegbal;
                $DwBegBal = (float) $result1->dwbegbal;
                $SJ = (float) $result1->sj;
                $CrjCs = (float) $result1->crjcs;
                $CrjFp = (float) $result1->crjfp;
                $CrjDp = (float) $result1->crjdp;
                $CrjInst = (float) $result1->crjinst;
                $AdjEntry = (float) $result1->adjentry;
                $CaBalAmt = (float) $result1->cabalamt;
                $EndBal = (float) $result1->endbal;

                $myarray3[$xdisarr][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $result2 = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result2) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $result2->trivbegbal;
                $addme += $TrivCaBegBal = (float) $result2->trivcabegbal;
                $addme += $TrivSJ = (float) $result2->trivsj;
                $addme += $TrivCs = (float) $result2->trivcs;
                $addme += $TrivFp = (float) $result2->trivfp;
                $addme += $TrivDp = (float) $result2->trivdp;
                $addme += $TrivInst = (float) $result2->trivinst;
                $addme += $TrivAdj = (float) $result2->trivadj;
                $addme += $TrivCaBalAmt = (float) $result2->trivcabalamt;
                $addme += $TrivEndBal = (float) $result2->trivendbal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result3 = CRM::selectRaw('SUM(EpiBegBal) as epibegbal')
                ->selectRaw('SUM(EpiCaBegBal) as epicabegbal')
                ->selectRaw('SUM(EpiSJ) as episj')
                ->selectRaw('SUM(EpiCs) as epics')
                ->selectRaw('SUM(EpiFp) as epifp')
                ->selectRaw('SUM(EpiDp) as epidp')
                ->selectRaw('SUM(EpiInst) as epiinst')
                ->selectRaw('SUM(EpiAdj) as epiadj')
                ->selectRaw('SUM(EpiCaBalAmt) as epicabalamt')
                ->selectRaw('SUM(EpiEndBal) as epiendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '<=', $from)
                ->whereDate('DateTo', '>=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result3) {
                $foundrecord++;
                // Reset before increment
                $addme = 0;
                $addme += $EpiBegBal = (float) $result3->epibegbal;
                $addme += $EpiCaBegBal = (float) $result3->epicabegbal;
                $addme += $EpiSJ = (float) $result3->episj;
                $addme += $EpiCs = (float) $result3->epics;
                $addme += $EpiFp = (float) $result3->epifp;
                $addme += $EpiDp = (float) $result3->epidp;
                $addme += $EpiInst = (float) $result3->epiinst;
                $addme += $EpiAdj = (float) $result3->epiadj;
                $addme += $EpiCaBalAmt = (float) $result3->epicabalamt;
                $addme += $EpiEndBal = (float) $result3->epiendbal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }

        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }


        $header['covered_period'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint3.crm-print-3',
            [
                'header' => $header,
                'areaarray' => $areaarray,
                'combinearray' => $combinearray,
                'myarray1' => $myarray1,
                'myarray3' => $myarray3,

            ] + $this->computeCRMYear($brcode, $date_from, $date_to)
        )->setPaper('folio', 'landscape');

        return $pdf->stream($pdfile);
    }

    public function printCRMExpansion($request)
    {
        $libraries = new LibrariesCtrl();
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);

        $pdfile = "CRM_EXPANSION_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $myarray = array();
        $foundrecord = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';

        //-- Branch Location
        $branch = $libraries->getBranchDetails($brcode);

        $header['branch_details'] = $branch;
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));
        $header['pdf_name'] = $pdfile;

        //-- Gather Per AreaName
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('brcode', $brcode)
            ->where('BookCode', '<>', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();


        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $disarr = trim(utf8_encode(str_replace("Ñ", "N", $area->AreaName))) . '^' . intval($area->Others) . '^' . floatval($area->DevCost);
                $areaarray[] = array("disarr" => $disarr);
            }
        }
        $Posted = 0;
        //-- Gather Per Contract
        foreach ($areaarray as $data) {
            $xdisarr = $data['disarr'];

            $arr = explode("^", $xdisarr);
            $disAreaName = $arr[0];
            $disContractYear = $arr[1];

            $crm = CRM::select('ContNumber', 'ContDate', 'BegBal', 'CaBegBal', 'ReBegBal', 'TrBegBal', 'UpBegBal', 'DwBegBal', 'SJ', 'CrjCs', 'CrjFp', 'CrjDp', 'CrjInst', 'AdjEntry', 'CaBalAmt', 'EndBal', 'ContStatus', 'Posted')
                ->where('brcode', $brcode)
                ->where('BookCode', '<>', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $disAreaName)
                ->where('Others', $disContractYear)
                ->orderBy('ContNumber')
                ->get();

            if (count($crm) > 0) {
                foreach ($crm as $data1) {
                    $foundrecord++;
                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $BegBal = $this->balanceChecker($data1->BegBal);
                    $CaBegBal = $this->balanceChecker($data1->CaBegBal);
                    $ReBegBal = $this->balanceChecker($data1->ReBegBal);
                    $TrBegBal = $this->balanceChecker($data1->TrBegBal);
                    $UpBegBal = $this->balanceChecker($data1->UpBegBal);
                    $DwBegBal = $this->balanceChecker($data1->DwBegBal);
                    $SJ = $this->balanceChecker($data1->SJ);
                    $CrjCs = $this->balanceChecker($data1->CrjCs);
                    $CrjFp = $this->balanceChecker($data1->CrjFp);
                    $CrjDp = ((float) $data1->CrjDp <= 0) ? '' : (float) $data1->CrjDp; // Special condition for CrjDp
                    $CrjInst = $this->balanceChecker($data1->CrjInst);
                    $AdjEntry = $this->balanceChecker($data1->AdjEntry);
                    $CaBalAmt = $this->balanceChecker($data1->CaBalAmt);
                    $EndBal = $this->balanceChecker($data1->EndBal);
                    $ContStatus = trim($data1->ContStatus);
                    $cContStatus = substr($ContStatus, 0, 11);
                    $Posted = intval($data1->Posted);
                    $recfound = 'no';

                    $values = [
                        $BegBal,
                        $CaBegBal,
                        $ReBegBal,
                        $TrBegBal,
                        $UpBegBal,
                        $DwBegBal,
                        $SJ,
                        $CrjCs,
                        $CrjFp,
                        $CrjDp,
                        $CrjInst,
                        $AdjEntry,
                        $CaBalAmt,
                        $EndBal,

                    ];

                    if (array_sum($values) != 0) {
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $recfound = 'yes';
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "BegBal" => $BegBal,
                                    "CaBegBal" => $CaBegBal,
                                    "ReBegBal" => $ReBegBal,
                                    "TrBegBal" => $TrBegBal,
                                    "UpBegBal" => $UpBegBal,
                                    "DwBegBal" => $DwBegBal,
                                    "SJ" => $SJ,
                                    "CrjCs" => $CrjCs,
                                    "CrjFp" => $CrjFp,
                                    "CrjDp" => $CrjDp,
                                    "CrjInst" => $CrjInst,
                                    "AdjEntry" => $AdjEntry,
                                    "CaBalAmt" => $CaBalAmt,
                                    "EndBal" => $EndBal,
                                    "ContStatus" => $ContStatus,
                                );
                                break;
                            }
                        }
                    }

                    if ($cContStatus == 'Transferred' && $recfound == 'no') {
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "BegBal" => $BegBal,
                                    "CaBegBal" => $CaBegBal,
                                    "ReBegBal" => $ReBegBal,
                                    "TrBegBal" => $TrBegBal,
                                    "UpBegBal" => $UpBegBal,
                                    "DwBegBal" => $DwBegBal,
                                    "SJ" => $SJ,
                                    "CrjCs" => $CrjCs,
                                    "CrjFp" => $CrjFp,
                                    "CrjDp" => $CrjDp,
                                    "CrjInst" => $CrjInst,
                                    "AdjEntry" => $AdjEntry,
                                    "CaBalAmt" => $CaBalAmt,
                                    "EndBal" => $EndBal,
                                    "ContStatus" => $ContStatus,
                                );
                                break;
                            }
                        }
                    }
                }
            }
        }
        if ($Posted > 0) {
            $draft = '';
            $footerremarks = 'Run Date:';
        }

        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }
        $header['title'] = 'CONTRACT RECEIVABLE MONITORING - EXPANSION';
        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;
        $footer_details['draft'] = $footerremarks;
        $footer_details['print_name'] = 'CONTRACT RECEIVABLE MONITORING - EXPANSION';
        $footer_details['covered_period'] = '';

        // return ['areaarray' => $areaarray, 'myarray' => $myarray];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMExpn.crm-expn',
            ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray, 'footer_details' => $footer_details]
        )->setPaper('folio', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function useDates($request)
    {
        $from = Carbon::parse($request->date_from);
        $to = Carbon::parse($request->date_to);

        return [
            "from" => (clone $from)->format("m/d/Y"),
            "to" => (clone $to)->format("m/d/Y"),
            "year" => (clone $from)->format("Y"),
            "month" => (clone $from)->format("m"),
            "monthyear" => (clone $from)->format("MY"),
            "from_format" => (clone $from)->format("F j, Y"),
            "to_format" => (clone $to)->format("F j, Y")
        ];
    }

    public function compareCrmCrj($brcode, $dates)
    {
        $crj = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$dates["from"], $dates["to"]])
            ->where('fin_tbl_crjhead.orstatus', 'good');

        if ((clone $crj)->count() == 0) return [];

        $cash = (clone $crj)->where('fin_tbl_crjlot.paytype', 'cash')->sum("fin_tbl_crjlot.principal");
        $fp = (clone $crj)->where('fin_tbl_crjlot.paytype', 'fp')->sum("fin_tbl_crjlot.principal");
        $dp = (clone $crj)->where('fin_tbl_crjlot.paytype', 'dp')->sum("fin_tbl_crjlot.principal");
        $installment = (clone $crj)->where('fin_tbl_crjlot.paytype', 'installment')->sum("fin_tbl_crjlot.principal");

        $tcrm = CRM::where("BookCode", $brcode)->whereBetween('DateFrom', [$dates["from"], $dates["to"]])->sum(DB::raw("CrjCs+CrjDp+CrjFp+CrjInst"));

        $tcrj = $cash + $fp + $dp + $installment;
        if ($tcrm == $tcrj) return [];

        $subquery = CRM::select("ContNumber")->where("brcode", $brcode)
            ->whereBetween("DateFrom", [$dates["from"], $dates["to"]]);

        return CRJHead::select(DB::raw("DISTINCT contractnumber"))
            ->where("brcode", $brcode)
            ->whereNot("contractnumber", "")
            ->whereBetween("ordate", [$dates["from"], $dates["to"]])
            ->where("orstatus", "good")
            ->whereIN("contractnumber", $subquery)->get();
    }

    public function getCrmChecker($crjcrm, $brcode, $dates, $computations)
    {
        [$tEndBal, $tTrivEndBal, $tRunBal, $tRunBalTriv, $tdifflot, $tdiffplan] = $computations;

        if (count($crjcrm) <= 0) return [];
        $arr = [];

        foreach ($crjcrm as $data) {
            $sl = DB::connection($brcode)
                ->table("tSlBody")
                ->select("RunBal", "RunBalTriv")
                ->where("ContractNumber", $data->contractnumber)
                ->whereBetween('RefDate', [$dates["from"], $dates["to"]])
                ->orderByDesc("UniqueId")
                ->first();

            $pnpa = DB::connection($brcode)
                ->table("tPNPA")
                ->select("contractnumber")
                ->where("contractnumber", $data->contractnumber)
                ->where("Cancelled", ">", 0)
                ->count();

            $endbal = round(floatval($data->EndBal), 2) + round(floatval($data->EpiEndBal), 2);
            $trivendbal = round(floatval($data->TrivEndBal), 2);
            $runbal = $sl ? round(floatval($sl->RunBal), 2) : 0;
            $runbaltriv = $sl ? round(floatval($sl->RunBalTriv), 2) : 0;

            $tcrm = round(floatval($endbal + $trivendbal), 2);
            $tsl = $pnpa == 0 ? 0 : round(floatval($runbal + $runbaltriv), 2);

            if ($tsl == $tcrm) continue;

            $difflot = round(floatval($runbal - $endbal), 2);
            $diffplan = round(floatval($runbaltriv - $trivendbal), 2);

            if ($difflot == 0 && $diffplan == 0) continue;

            $tEndBal += $endbal;
            $tTrivEndBal += $trivendbal;
            $tRunBal += $runbal;
            $tRunBalTriv += $runbaltriv;

            $tdifflot += $difflot;
            $tdiffplan += $diffplan;
            array_push($arr, ["contno" => $data->contractnumber, "RunBal" => $runbal, "RunBalTriv" => $runbaltriv, "EndBal" => $endbal, "TrivEndBal" => $trivendbal, "difflot" => $difflot, "diffplan" => $diffplan]);
        }

        return $arr;
    }

    public function printCRMChecker($request)
    {
        $dates = $this->useDates($request);
        ["from" => $from, "to" => $to, "year" => $year, "month" => $month] = $dates;

        if ($year < 2020) return response()->json(['message' => 'Please select year above 2019!'], 400);

        $brcode = $request->brcode;
        $tEndBal = $tTrivEndBal = $tRunBal = $tRunBalTriv = $tdifflot = $tdiffplan = 0;

        $crj = CRJHead::select('fin_tbl_crjhead.contractnumber', 'tcrm.EndBal', 'tcrm.TrivEndBal', 'tcrm.EpiEndBal', 'tcrm.BrCode')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('tcrm', 'fin_tbl_crjhead.contractnumber', '=', 'tcrm.contnumber')
            ->whereNull('tcrm.contnumber')
            ->whereIn('fin_tbl_crjlot_detail.paytype', ['cash', 'fp', 'dp', 'installment'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('tcrm.bookcode', $brcode)
            ->where('tcrm.DateFrom', $from)
            ->groupBy('fin_tbl_crjhead.contractnumber', 'EndBal', 'TrivEndBal', 'EpiEndBal', 'tcrm.BrCode')
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();

        $crm = CRM::select("ContNumber as contractnumber", "EndBal", "TrivEndBal", "EpiEndBal", "BrCode")
            ->where("bookcode", $brcode)
            ->whereBetween('DateFrom', [$from, $to])
            ->whereNot("ContStatus", "Cancelled")
            ->groupBy("ContNumber", "EndBal", "TrivEndBal", "EpiEndBal", "BrCode")
            ->orderBy("ContNumber")
            ->get();

        $arrcrj = $this->getCrmChecker($crj, $brcode, $dates, [$tEndBal, $tTrivEndBal, $tRunBal, $tRunBalTriv, $tdifflot, $tdiffplan]);
        $arrcrm = $this->getCrmChecker($crm, $brcode, $dates, [$tEndBal, $tTrivEndBal, $tRunBal, $tRunBalTriv, $tdifflot, $tdiffplan]);

        $comparison = $this->compareCrmCrj($brcode, $dates);

        if (count($arrcrj) > 0 && count($arrcrm) > 0) $data = array_merge($arrcrj, $arrcrm);
        else if (count($arrcrj) > 0) $data = $arrcrj;
        else if (count($arrcrm) > 0) $data = $arrcrm;
        else return response()->json(["message" => "No data found!"], 400);

        $libraries = new LibrariesCtrl();
        $branch = $libraries->getBranchDetails($brcode)->BrLoc;

        $header['branch_details'] = $branch;
        $header['title'] = 'CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER';
        $header['period_covered'] = 'Period from ' . $dates["from_format"] . " to " . $dates["to_format"];
        $footer_details['draft'] = "";
        $footer_details['print_name'] = 'CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER';
        $footer_details['covered_period'] = 'Period from ' . $dates["from_format"] . " to " . $dates["to_format"];

        return Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint4.crm-print-4',
            ['header' => $header, 'arrsl' => $data, 'footer_details' => $footer_details, "comparison" => $comparison]
        )->setPaper('letter', 'landscape')->stream("crm-checker.pdf");
    }

    public function crmChecker($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();

        $disbody = "";
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);

        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }
        $disyear = intval(date("Y", strtotime($from)));
        $pdfile = "CRM_CHECKER_" . date("MY", strtotime($from)) . ".pdf";
        $arrsl = array();
        $arrcrj = array();
        $foundrecord = 0;
        $crjchkExist = false;

        if ($disyear < 2020) {
            return response()->json(['message' => 'Please selecct year above 2019!'], 400);
        }

        //-- Branch Location
        $branch = $libraries->getBranchDetails($brcode)->BrLoc;
        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;
        $header['branch_details'] = $branch;
        $header['pdf_name'] = 'CRM_BALANCE_CHECKER_' . date("MY", strtotime($from));
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        $crj = CRJHead::select('fin_tbl_crjhead.contractnumber as cn', 'tcrm.EndBal', 'tcrm.TrivEndBal', 'Etcrm.piEndBal', 'tcrm.BrCode')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('tcrm', 'fin_tbl_crjhead.contractnumber', '=', 'tcrm.contnumber')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereIn('fin_tbl_crjlot_detail.paytype', ['cash', 'fp', 'dp', 'installment'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->whereNull('tcrm.contnumber')
            ->where('tcrm.bookcode', $brcode)
            ->where('tcrm.DateFrom', $from)
            ->groupBy('EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();


        if (count($crj) > 0) {

            $tEndBal = $tTrivEndBal = $tRunBal = $tRunBalTriv = $tdifflot = $tdiffplan = 0;
            foreach ($crj as $result) {
                $contno = trim($result->cn);

                $EndBal = round(floatval($result->EndBal), 2) + round(floatval($result->EpiEndBal), 2);
                $TrivEndBal = round(floatval($result->TrivEndBal), 2);
                $tcrm = round(floatval($EndBal + $TrivEndBal), 2);
                $BrCode = trim($result->BrCode);
                if ($BrCode == '018') {
                    $brcode1 = "IARS";
                } else {
                    $brcode1 = "IARS_" . $BrCode;
                }

                $query = "SELECT TOP(1) RunBal, RunBalTriv FROM " . $brcode1 . ".dbo.tSlBody WHERE ContractNumber=? AND cast(RefDate as date)<=? ORDER BY UniqueId DESC";
                $rssl = DB::connection($brcode)->select($query, [$contno, $to]);


                $RunBal = (empty($rssl)) ? 0 : round(floatval($rssl[0]->RunBal), 2);
                $RunBalTriv = (empty($rssl)) ? 0 : round(floatval($rssl[0]->RunBalTriv), 2);
                $tsl = round(floatval($RunBal + $RunBalTriv), 2);

                $query = "SELECT Cancelled FROM " . $brcode1 . ".dbo.tPNPA WHERE contractnumber=? AND Cancelled>0";
                $results = DB::connection($brcode)->select($query, [$contno]);
                $tsl = (empty($results)) ? $tsl : 0;

                if ($tsl != $tcrm) {

                    $difflot = round(floatval($RunBal - $EndBal), 2);
                    $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                    if ($difflot != 0 || $diffplan != 0) {

                        $tEndBal += $EndBal;
                        $tTrivEndBal += $TrivEndBal;
                        $tRunBal += $RunBal;
                        $tRunBalTriv += $RunBalTriv;

                        $tdifflot += $difflot;
                        $tdiffplan += $diffplan;

                        $foundrecord++;
                        $arrsl[] = array("contno" => $contno, "RunBal" => $RunBal, "RunBalTriv" => $RunBalTriv, "EndBal" => $EndBal, "TrivEndBal" => $TrivEndBal, "difflot" => $difflot, "diffplan" => $diffplan);
                    }
                }
            }
        }

        $crm = CRM::select('ContNumber as cn', 'EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
            ->distinct()
            ->where('BookCode', $brcode)
            // ->where('BrCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->where('ContStatus', '!=', 'Cancelled')
            ->orderBy('ContNumber')
            ->get();

        if (count($crm) > 0) {
            $tEndBal = $tTrivEndBal = $tRunBal = $tRunBalTriv = $tdifflot = $tdiffplan = 0;

            foreach ($crm as $data) {

                $contno = trim($data->cn);
                $EndBal = round(floatval($data->EndBal), 2) + round(floatval($data->EpiEndBal), 2);
                $TrivEndBal = round(floatval($data->TrivEndBal), 2);

                $tcrm = round(floatval($EndBal + $TrivEndBal), 2);
                $BrCode = trim($data->BrCode);

                if ($BrCode == '018') {
                    $brcode1 = "IARS";
                } else {
                    $brcode1 = "IARS_" . $BrCode;
                }

                $rssl = DB::connection($brcode)
                    ->table('tSlBody')
                    ->select('RunBal', 'RunBalTriv')
                    ->where('ContractNumber', $contno)
                    ->whereDate('RefDate', '<=', $to)
                    ->orderByDesc('UniqueId', 'DESC')
                    ->first();

                $RunBal = $rssl ? round(floatval($rssl->RunBal), 2) : 0;
                $RunBalTriv = $rssl ? round(floatval($rssl->RunBalTriv), 2) : 0;

                $tsl = round(floatval($RunBal + $RunBalTriv), 2);

                $cancel = DB::connection($brcode)
                    ->table('tPNPA')
                    ->select('Cancelled')
                    ->where('ContractNumber', $contno)
                    ->where('Cancelled', '>', 0)
                    ->orderByDesc('UniqueId')
                    ->first();


                $tsl = ($cancel) ? 0 : $tsl;

                if ($tsl != $tcrm) {

                    $difflot = round(floatval($RunBal - $EndBal), 2);
                    $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                    if ($difflot != 0 || $diffplan != 0) {
                        $tEndBal += $EndBal ? $EndBal : 0;
                        $tTrivEndBal += $TrivEndBal ? $TrivEndBal : 0;
                        $tRunBal += $RunBal ? $RunBal : 0;
                        $tRunBalTriv += $RunBalTriv ? $RunBalTriv : 0;

                        $tdifflot += $difflot;
                        $tdiffplan += $diffplan;

                        $foundrecord++;
                        $arrsl[] = array("contno" => $contno, "RunBal" => $RunBal, "RunBalTriv" => $RunBalTriv, "EndBal" => $EndBal, "TrivEndBal" => $TrivEndBal, "difflot" => $difflot, "diffplan" => $diffplan);
                    }
                }
            }
        } else {
            return response()->json(['message' => 'No Record Found!'], 400);
        }
        if (($tdifflot + $tdiffplan) == 0) {
            $foundrecord = 0;
        }

        //- COMPARING OF CRM AND CRJ
        $cashTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'cash')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as cash')
            ->first();
        $tcrj = ($cashTotal) ? round(floatval($cashTotal->cash), 2) : 0;

        $fpTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'fp')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as fp')
            ->first();

        $tcrj += ($fpTotal) ? round(floatval($fpTotal->cash), 2) : 0;

        $dpTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'dp')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as dp')
            ->first();

        $tcrj += ($dpTotal) ? round(floatval($dpTotal->dp), 2) : 0;

        $installmentTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'installment')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as inst')
            ->first();

        $tcrj += ($installmentTotal) ? round(floatval($installmentTotal->inst), 2) : 0;

        $totalCrj = CRM::where('BookCode', $brcode)
            ->where('DateFrom', $from)
            ->where('DateTo', $to)
            ->selectRaw('SUM(CrjCs + CrjDp + CrjFp + CrjInst) as totalcrj')
            ->first();
        $tcrj1 = ($totalCrj) ? round(floatval($totalCrj->totalcrj), 2) : 0;

        $crjchk = "";
        $ctr = 0;

        if ($tcrj != $tcrj1) {

            $contractNumbers = CRJHead::select('contractnumber')
                ->where('brcode', '=', $brcode)
                ->where('contractnumber', '<>', '')
                ->whereBetween('ordate', [$from, $to])
                ->where('orstatus', '=', 'good')
                ->whereNotIn('contractnumber', function ($query) use ($brcode, $from, $to) {
                    $query->select('ContNumber')
                        ->from('tcrm')
                        ->where('brcode', '=', $brcode)
                        ->whereDate('DateFrom', '>=', $from)
                        ->whereDate('DateTo', '<=', $to);
                })
                ->orderBy('contractnumber')
                ->distinct()
                ->get();

            if (count($contractNumbers) > 0) {
                foreach ($contractNumbers as $contractNumber) {
                    $arrcrj[] = array("contno" => trim($contractNumber->contractnumber));
                }
            }

            if (count($arrcrj) > 0) {
                foreach ($arrcrj as $row) {
                    if ($ctr > 0) {
                        $contno .= ", " . $row["contno"];
                    } else {
                        $contno = $row["contno"];
                    }
                    $ctr++;
                }

                //show this on prinint @kerbs
                $crjchk .= "NOTICE! You may also review the following contract number(s) that are not included in CRM but have a record from the CRJ source:" . $contno;
            }
        }


        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        // return $arrsl;

        $header['draft'] = $draft;
        $header['title'] = 'CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER';
        $header['footer_details']['draft'] = $footerremarks;
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));
        $footer_details['print_name'] = 'CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER';
        $footer_details['covered_period'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));
        $footer_details['draft'] = $footerremarks;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint4.crm-print-4',
            ['header' => $header, 'crjchk' => $crjchk, 'arrsl' => $arrsl, 'footer_details' => $footer_details]
        )->setPaper('letter', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function crmprint2($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();

        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        $myarray = [];
        $foundrecord = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $pdfile = "CRM_PLAN_" . date("MY", strtotime($from)) . ".pdf";

        //-- Branch Location
        $header['branch_details'] = $libraries->getBranchDetails($brcode)->BrLoc;

        //-- Gather Per AreaName
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc')
            ->orderBy('Others', 'asc')
            ->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $disarr = trim(utf8_encode(str_replace("Ñ", "N", $area->AreaName))) . '^' . intval($area->Others) . '^' . floatval($area->DevCost);
                $areaarray[] = array("disarr" => $disarr);
            }

            //-- Gather Per Contract
            foreach ($areaarray as $data) {
                $xdisarr = $data['disarr'];

                $arr = explode("^", $xdisarr);
                $disAreaName = $arr[0];
                $disContractYear = $arr[1];

                $crm = CRM::selectRaw('ContNumber, ContDate, TrivBegBal, TrivCaBegBal, TrivSJ, TrivCs, TrivFp, TrivDp, TrivInst, TrivAdj, TrivCaBalAmt, TrivEndBal, ContStatus, Posted, DevCost')
                    ->where('BookCode', $brcode)
                    ->whereDate('DateFrom', '>=', $from)
                    ->whereDate('DateTo', '<=', $to)
                    ->where('AreaName', $disAreaName)
                    ->where('Others', $disContractYear)
                    ->where(function ($query) {
                        $query->whereNot('TrivBegBal', 0)
                            ->orWhereNot('TrivCaBegBal', 0)
                            ->orWhereNot('TrivSJ', 0)
                            ->orWhereNot('TrivCs', 0)
                            ->orWhereNot('TrivFp', 0)
                            ->orWhereNot('TrivDp', 0)
                            ->orWhereNot('TrivInst', 0)
                            ->orWhereNot('TrivAdj', 0)
                            ->orWhereNot('TrivCaBalAmt', 0)
                            ->orWhereNot('TrivEndBal', 0);
                    })
                    ->orderBy('ContNumber')
                    ->get();

                if (count($crm) <= 0) continue;

                foreach ($crm as $data1) {
                    $ContNumber = trim($data1['ContNumber']);
                    $ContDate = date("Y-m-d", strtotime($data1['ContDate']));
                    $TrivBegBal = (float) $data1->TrivBegBal;
                    $TrivCaBegBal = (float) $data1->TrivCaBegBal;
                    $TrivSJ = (float) $data1->TrivSJ;
                    $TrivCs = (float) $data1->TrivCs;
                    $TrivFp = (float) $data1->TrivFp;
                    $TrivDp = (float) $data1->TrivDp;
                    $TrivInst = (float) $data1->TrivInst;
                    $TrivAdj = (float) $data1->TrivAdj;
                    $TrivCaBalAmt = (float) $data1->TrivCaBalAmt;
                    $TrivEndBal = (float) $data1->TrivEndBal;
                    $ContStatus = trim($data1->ContStatus);
                    $Posted = intval($data1->Posted);
                    $DevCost = (float) $data1->DevCost;

                    $foundrecord++;

                    foreach ($areaarray as $rec) {
                        if ($rec["disarr"] == $xdisarr) {
                            $myarray[$xdisarr][] = array(
                                "AreaName" => $disAreaName,
                                "ContNumber" => $ContNumber,
                                "ContDate" => $ContDate,
                                "TrivBegBal" => $TrivBegBal,
                                "TrivCaBegBal" => $TrivCaBegBal,
                                "TrivSJ" => $TrivSJ,
                                "TrivCs" => $TrivCs,
                                "TrivFp" => $TrivFp,
                                "TrivDp" => $TrivDp,
                                "TrivInst" => $TrivInst,
                                "TrivAdj" => $TrivAdj,
                                "TrivCaBalAmt" => $TrivCaBalAmt,
                                "TrivEndBal" => $TrivEndBal,
                                "ContStatus" => $ContStatus,
                                "DevCost" => $DevCost,
                            );
                            break;
                        }
                    }
                }
                if ($Posted > 0) {
                    $draft = '';
                    $footerremarks = 'Run Date:';
                }
            }

            if ($foundrecord <= 0) {
                return response()->json(['message' => 'No record found!'], 400);
            }

            $header['draft'] = $draft;
            $header['footer_remarks'] = $footerremarks;
            $header['title'] = "CONTRACT RECEIVABLE MONITORING - PLAN";
            $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.CRM.CRMPrint2.crm-print-2',
                ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray]
            )->setPaper('folio', 'landscape');
            return $pdf->stream($pdfile);
        }
    }

    public function crmprint5($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();

        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }
        $previousdate1 = date('m/d/Y', strtotime('-1 month', strtotime($from)));
        $previousdate2 = date('m/d/Y', strtotime('-1 month', strtotime($to)));
        $selectedyear = date("Y", strtotime($to));
        $pdfile = "CRM_LOT_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $myarray = [];
        $discontyear = $tempContNumber = $tempAreaid = "";
        $foundrecord = $contyearcnt = $sjcnt = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';

        $header['pdf_name'] = "CRM_LOT_" . date("MY", strtotime($from)) . ".pdf";
        $header['period_covered'] = 'As of : ' . date('F d, Y', strtotime($date_from)) . ' — ' . date('F d, Y', strtotime($date_to));

        //-- Branch Location
        $header['branch_details'] = $libraries->getBranchDetails($brcode);

        //-- Gather Per AreaName
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BrCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc') // Specify 'asc' for the direction of 'AreaName'
            ->orderBy('Others', 'asc') // Specify 'asc' for the direction of 'Others'
            ->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $disarr = trim(utf8_encode(str_replace("Ñ", "N", $area->AreaName))) . '^' . intval($area->Others) . '^' . floatval($area->DevCost);
                $areaarray[] = array("disarr" => $disarr);
            }
        }

        //-- Gather Per Contract
        foreach ($areaarray as $data) {
            $xdisarr = $data['disarr'];

            $arr = explode("^", $xdisarr);
            $disAreaName = $arr[0];
            $disContractYear = $arr[1];

            $crm = CRM::select('ContNumber', 'ContDate', 'BegBal', 'CaBegBal', 'ReBegBal', 'TrBegBal', 'UpBegBal', 'DwBegBal', 'SJ', 'CrjCs', 'CrjFp', 'CrjDp', 'CrjInst', 'AdjEntry', 'CaBalAmt', 'EndBal', 'ContStatus', 'Posted')
                ->where('BookCode', '<>', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $disAreaName)
                ->where('Others', $disContractYear)
                ->orderBy('ContNumber')
                ->get();
            if (count($crm) > 0) {
                foreach ($crm as $data1) {
                    $foundrecord++;

                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $BegBal = (float) $data1->BegBal;
                    if ($BegBal == 0) {
                        $BegBal = '';
                    }
                    $CaBegBal = (float) $data1->CaBegBal;
                    if ($CaBegBal == 0) {
                        $CaBegBal = '';
                    }
                    $ReBegBal = (float) $data1->ReBegBal;
                    if ($ReBegBal == 0) {
                        $ReBegBal = '';
                    }
                    $TrBegBal = (float) $data1->TrBegBal;
                    if ($TrBegBal == 0) {
                        $TrBegBal = '';
                    }
                    $UpBegBal = (float) $data1->UpBegBal;
                    if ($UpBegBal == 0) {
                        $UpBegBal = '';
                    }
                    $DwBegBal = (float) $data1->DwBegBal;
                    if ($DwBegBal == 0) {
                        $DwBegBal = '';
                    }
                    $SJ = (float) $data1->SJ;
                    if ($SJ == 0) {
                        $SJ = '';
                    }
                    $CrjCs = (float) $data1->CrjCs;
                    if ($CrjCs == 0) {
                        $CrjCs = '';
                    }
                    $CrjFp = (float) $data1->CrjFp;
                    if ($CrjFp == 0) {
                        $CrjFp = '';
                    }
                    $CrjDp = (float) $data1->CrjDp;
                    if ($CrjDp <= 0) {
                        $CrjDp = '';
                    }
                    $CrjInst = (float) $data1->CrjInst;
                    if ($CrjInst == 0) {
                        $CrjInst = '';
                    }
                    $AdjEntry = (float) $data1->AdjEntry;
                    if ($AdjEntry == 0) {
                        $AdjEntry = '';
                    }
                    $CaBalAmt = (float) $data1->CaBalAmt;
                    if ($CaBalAmt == 0) {
                        $CaBalAmt = '';
                    }
                    $EndBal = (float) $data1->EndBal;
                    if ($EndBal == 0) {
                        $EndBal = '';
                    }
                    $ContStatus = trim($data1->ContStatus);
                    $cContStatus = substr($ContStatus, 0, 11);
                    $Posted = intval($data1->Posted);

                    $recfound = 'no';

                    if ($BegBal != 0 || $CaBegBal != 0 || $ReBegBal != 0 || $TrBegBal != 0 || $UpBegBal != 0 || $DwBegBal != 0 || $SJ != 0 || $CrjCs != 0 || $CrjFp != 0 || $CrjDp != 0 || $CrjInst != 0 || $AdjEntry != 0 || $CaBalAmt != 0 || $EndBal != 0) {
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $recfound = 'yes';
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "BegBal" => $BegBal,
                                    "CaBegBal" => $CaBegBal,
                                    "ReBegBal" => $ReBegBal,
                                    "TrBegBal" => $TrBegBal,
                                    "UpBegBal" => $UpBegBal,
                                    "DwBegBal" => $DwBegBal,
                                    "SJ" => $SJ,
                                    "CrjCs" => $CrjCs,
                                    "CrjFp" => $CrjFp,
                                    "CrjDp" => $CrjDp,
                                    "CrjInst" => $CrjInst,
                                    "AdjEntry" => $AdjEntry,
                                    "CaBalAmt" => $CaBalAmt,
                                    "EndBal" => $EndBal,
                                    "ContStatus" => $ContStatus,
                                );
                                break;
                            }
                        }
                    }

                    if ($cContStatus == 'Transferred' && $recfound == 'no') {
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "BegBal" => $BegBal,
                                    "CaBegBal" => $CaBegBal,
                                    "ReBegBal" => $ReBegBal,
                                    "TrBegBal" => $TrBegBal,
                                    "UpBegBal" => $UpBegBal,
                                    "DwBegBal" => $DwBegBal,
                                    "SJ" => $SJ,
                                    "CrjCs" => $CrjCs,
                                    "CrjFp" => $CrjFp,
                                    "CrjDp" => $CrjDp,
                                    "CrjInst" => $CrjInst,
                                    "AdjEntry" => $AdjEntry,
                                    "CaBalAmt" => $CaBalAmt,
                                    "EndBal" => $EndBal,
                                    "ContStatus" => $ContStatus,
                                );
                                break;
                            }
                        }
                    }
                }
                if ($Posted > 0) {
                    $draft = '';
                    $footerremarks = 'Run Date:';
                }
            }
        }
        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }



        //-- To be printed
        // use crmprint5 as reference
        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;

        // data to be printed
        return ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray];

        // $pdf = Pdf::loadView(
        //     'Finance.Gardens.PrintingForms.CRM.CRMPrint1.crm-print-1',
        //     ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray]
        // )->setPaper('folio', 'landscape');
        // return $pdf->stream($pdfile);
    }

    public function crmprint6($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();
        $disbody = "";

        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }
        $previousdate1 = date('m/d/Y', strtotime('-1 month', strtotime($from)));
        $previousdate2 = date('m/d/Y', strtotime('-1 month', strtotime($to)));
        $selectedyear = date("Y", strtotime($to));
        $pdfile = "CRM_PLAN_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $myarray = [];
        $discontyear = $tempContNumber = $tempAreaid = "";
        $foundrecord = $contyearcnt = $sjcnt = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';

        //-- Branch Location
        $branch = $libraries->getBranchDetails($brcode);

        $header['branch_details'] = $branch;
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));
        $header['pdf_name'] = $pdfile;

        //-- Gather Per AreaName
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BrCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc') // Specify 'asc' for the direction of 'AreaName'
            ->orderBy('Others', 'asc') // Specify 'asc' for the direction of 'Others'
            ->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $disarr = trim(utf8_encode(str_replace("Ñ", "N", $area->AreaName))) . '^' . intval($area->Others) . '^' . floatval($area->DevCost);
                $areaarray[] = array("disarr" => $disarr);
            }
        }

        //-- Gather Per Contract
        foreach ($areaarray as $data) {
            $xdisarr = $data['disarr'];

            $arr = explode("^", $xdisarr);
            $disAreaName = $arr[0];
            $disContractYear = $arr[1];

            $crm = CRM::select('ContNumber', 'ContDate', 'BegBal', 'CaBegBal', 'ReBegBal', 'TrBegBal', 'UpBegBal', 'DwBegBal', 'SJ', 'CrjCs', 'CrjFp', 'CrjDp', 'CrjInst', 'AdjEntry', 'CaBalAmt', 'EndBal', 'ContStatus', 'Posted', 'DevCost')
                ->where('BrCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $disAreaName)
                ->where('Others', $disContractYear)
                ->orderBy('ContNumber')
                ->get();

            if (count($crm) > 0) {
                foreach ($crm as $data1) {
                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $TrivBegBal = (float) $data1->TrivBegBal;
                    if ($TrivBegBal == 0) {
                        $TrivBegBal = '';
                    }
                    $TrivCaBegBal = (float) $data1->TrivCaBegBal;
                    if ($TrivCaBegBal == 0) {
                        $TrivCaBegBal = '';
                    }
                    $TrivSJ = (float) $data1->TrivSJ;
                    if ($TrivSJ == 0) {
                        $TrivSJ = '';
                    }
                    $TrivCs = (float) $data1->TrivCs;
                    if ($TrivCs == 0) {
                        $TrivCs = '';
                    }
                    $TrivFp = (float) $data1->TrivFp;
                    if ($TrivFp == 0) {
                        $TrivFp = '';
                    }
                    $TrivDp = (float) $data1->TrivDp;
                    if ($TrivDp <= 0) {
                        $TrivDp = '';
                    }
                    $TrivInst = (float) $data1->TrivInst;
                    if ($TrivInst == 0) {
                        $TrivInst = '';
                    }
                    $TrivAdj = (float) $data1->TrivAdj;
                    if ($TrivAdj == 0) {
                        $TrivAdj = '';
                    }
                    $TrivCaBalAmt = (float) $data1->TrivCaBalAmt;
                    if ($TrivCaBalAmt == 0) {
                        $TrivCaBalAmt = '';
                    }
                    $TrivEndBal = (float) $data1->TrivEndBal;
                    if ($TrivEndBal == 0) {
                        $TrivEndBal = '';
                    }
                    $ContStatus = trim($data1->ContStatus);
                    $Posted = intval($data1->Posted);
                    $DevCost = (float) $data1->DevCost;
                    if ($DevCost == 0) {
                        $DevCost = '';
                    }
                    //-- Add Contract Group Per Area
                    if ($TrivBegBal != 0 || $TrivCaBegBal != 0 || $TrivSJ != 0 || $TrivCs != 0 || $TrivFp != 0 || $TrivDp != 0 || $TrivInst != 0 || $TrivAdj != 0 || $TrivCaBalAmt != 0 || $TrivEndBal != 0) {
                        $foundrecord++;
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "TrivBegBal" => $TrivBegBal,
                                    "TrivCaBegBal" => $TrivCaBegBal,
                                    "TrivSJ" => $TrivSJ,
                                    "TrivCs" => $TrivCs,
                                    "TrivFp" => $TrivFp,
                                    "TrivDp" => $TrivDp,
                                    "TrivInst" => $TrivInst,
                                    "TrivAdj" => $TrivAdj,
                                    "TrivCaBalAmt" => $TrivCaBalAmt,
                                    "TrivEndBal" => $TrivEndBal,
                                    "ContStatus" => $ContStatus,
                                    "DevCost" => $DevCost,
                                );
                                break;
                            }
                        }
                    }
                }
                if ($Posted > 0) {
                    $draft = '';
                    $footerremarks = 'Run Date:';
                }
            }
        }
        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }
        //-- To be printed

        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;

        // data to be printed
        // return ['header' => $head, 'areaarray' => $areaarray, 'myarray' => $myarray];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint2.crm-print-2',
            ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray]
        )->setPaper('folio', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function crmprint7($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to, "empid" => $empid] = $request;
        $libraries = new LibrariesCtrl();

        $disbody1 = $disbody2 = $disbody3 = "";

        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);

        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }

        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        //-- Prepared by
        $header['employee_details'] = $libraries->getEmployee($empid)->getData();

        $previousdate1 = date('m/d/Y', strtotime('-1 month', strtotime($from)));
        $previousdate2 = date('m/d/Y', strtotime('-1 month', strtotime($to)));
        $selectedyear = date("Y", strtotime($to));
        $pdfile = "CRM_PLAN_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $yeararray = [];
        $combinearray = [];
        $myarray1 = array();
        $myarray2 = array();
        $myarray3 = array();
        $discontyear = $tempContNumber = $tempAreaid = "";
        $foundrecord = $contyearcnt = $sjcnt = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';

        $pdfile = "CRM_SUMMARY_" . date("MY", strtotime($date_from)) . ".pdf";
        $header['pdf_name'] = $pdfile;
        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        //-- Get Per AreaName
        $areas = CRM::select('AreaName as arname')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName')
            ->orderBy('AreaName')
            ->distinct()
            ->get();

        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $contYear = intval($area->contYear);
                $Posted = intval($area->Posted);

                $yeararray[] = array("contYear" => $contYear);
            }
            if ($Posted > 0) {
                $draft = '';
                $footerremarks = 'Run Date:';
            }
        }

        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;

        //-- Get Per Year and Area
        $contyear = CRM::select('Others', 'AreaName')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others')
            ->orderBy('Others', 'asc')
            ->orderBy('AreaName', 'asc')
            ->get();

        if (count($contyear) > 0) {
            foreach ($contyear as $data) {
                $disarr = intval($data->Others) . '^' . trim(utf8_encode(str_replace("Ñ", "N", ($data->AreaName))));
                $combinearray[] = array("disarr" => $disarr);
            }
        }

        //-- Gather Per AreaName
        foreach ($areaarray as $data1) {
            $AreaName = $data1['AreaName'];
            $addme = 0;

            $total = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($total) {
                $foundrecord++;
                $BegBal = (float) $total->begbal;
                $CaBegBal = (float) $total->cabegbal;
                $ReBegBal = (float) $total->rebegbal;
                $TrBegBal = (float) $total->trbegbal;
                $UpBegBal = (float) $total->upbegbal;
                $DwBegBal = (float) $total->dwbegbal;
                $SJ = (float) $total->sj;
                if ($SJ == 0) {
                    $SJ = '';
                }
                $CrjCs = (float) $total->crjcs;
                $CrjFp = (float) $total->crjfp;
                $CrjDp = (float) $total->crjdp;
                $CrjInst = (float) $total->crjinst;
                $AdjEntry = (float) $total->adjentry;
                $CaBalAmt = (float) $total->cabalamt;
                $EndBal = (float) $total->endbal;

                $myarray1[$AreaName][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $sum = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $AreaName)
                ->first();

            if ($sum) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $sum->trivbegbal;
                $addme += $TrivCaBegBal = (float) $sum->trivcabegbal;
                $addme += $TrivSJ = (float) $sum->trivsj;
                $addme += $TrivCs = (float) $sum->trivcs;
                $addme += $TrivFp = (float) $sum->trivfp;
                $addme += $TrivDp = (float) $sum->trivdp;
                $addme += $TrivInst = (float) $sum->trivinst;
                $addme += $TrivAdj = (float) $sum->trivadj;
                $addme += $TrivCaBalAmt = (float) $sum->trivcabalamt;
                $addme += $TrivEndBal = (float) $sum->trivendbal;

                if ($addme > 0) {
                    $myarray1[$AreaName][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }
        }
        //-- Gather Per Year
        foreach ($yeararray as $getrec) {
            $contYear = $getrec['contYear'];
            $addme = 0;

            $result = CRM::selectRaw('
                SUM(BegBal) as begbal,
                SUM(CaBegBal) as cabegbal,
                SUM(ReBegBal) as rebegbal,
                SUM(TrBegBal) as trbegbal,
                SUM(UpBegBal) as upbegbal,
                SUM(DwBegBal) as dwbegbal,
                SUM(SJ) as sj,
                SUM(CrjCs) as crjcs,
                SUM(CrjFp) as crjfp,
                SUM(CrjDp) as crjdp,
                SUM(CrjInst) as crjinst,
                SUM(AdjEntry) as adjentry,
                SUM(CaBalAmt) as cabalamt,
                SUM(EndBal) as endbal
            ')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $contYear)
                ->first();

            if ($result) {
                $foundrecord++;
                $BegBal = (float) $result->begbal;
                $CaBegBal = (float) $result->cabegbal;
                $ReBegBal = (float) $result->rebegbal;
                $TrBegBal = (float) $result->trbegbal;
                $UpBegBal = (float) $result->upbegbal;
                $DwBegBal = (float) $result->dwbegbal;
                $SJ = (float) $result->sj;
                if ($SJ == 0) {
                    $SJ = '';
                }
                $CrjCs = (float) $result->crjcs;
                $CrjFp = (float) $result->crjfp;
                $CrjDp = (float) $result->crjdp;
                $CrjInst = (float) $result->crjinst;
                $AdjEntry = (float) $result->adjentry;
                $CaBalAmt = (float) $result->cabalamt;
                $EndBal = (float) $result->endbal;

                $myarray2[$contYear][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $result1 = CRM::selectRaw('
                    SUM(TrivBegBal) as trivbegbal,
                    SUM(TrivCaBegBal) as trivcabegbal,
                    SUM(TrivSJ) as trivsj,
                    SUM(TrivCs) as trivcs,
                    SUM(TrivFp) as trivfp,
                    SUM(TrivDp) as trivdp,
                    SUM(TrivInst) as trivinst,
                    SUM(TrivAdj) as trivadj,
                    SUM(TrivCaBalAmt) as trivcabalamt,
                    SUM(TrivEndBal) as trivendbal
                ')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $contYear)
                ->first();

            if ($result1) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $result1->trivbegbal;
                $addme += $TrivCaBegBal = (float) $result1->trivcabegbal;
                $addme += $TrivSJ = (float) $result1->trivsj;
                $addme += $TrivCs = (float) $result1->trivcs;
                $addme += $TrivFp = (float) $result1->trivfp;
                $addme += $TrivDp = (float) $result1->trivdp;
                $addme += $TrivInst = (float) $result1->trivinst;
                $addme += $TrivAdj = (float) $result1->trivadj;
                $addme += $TrivCaBalAmt = (float) $result1->trivcabalamt;
                $addme += $TrivEndBal = (float) $result1->trivendbal;

                if ($addme > 0) {
                    $myarray2[$contYear][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result2 = CRM::selectRaw('
                    SUM(EpiBegBal) as epibegbal,
                    SUM(EpiCaBegBal) as epicabegbal,
                    SUM(EpiSJ) as episj,
                    SUM(EpiCs) as epics,
                    SUM(EpiFp) as epifp,
                    SUM(EpiDp) as epidp,
                    SUM(EpiInst) as epiinst,
                    SUM(EpiAdj) as epiadj,
                    SUM(EpiCaBalAmt) as epicabalamt,
                    SUM(EpiEndBal) as epiendbal
                ')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $contYear)
                ->first();

            if ($result2) {
                $foundrecord++;
                $addme += $EpiBegBal = (float) $result2->epibegbal;
                $addme += $EpiCaBegBal = (float) $result2->epicabegbal;
                $addme += $EpiSJ = (float) $result2->episj;
                $addme += $EpiCs = (float) $result2->epics;
                $addme += $EpiFp = (float) $result2->epifp;
                $addme += $EpiDp = (float) $result2->epidp;
                $addme += $EpiInst = (float) $result2->epiinst;
                $addme += $EpiAdj = (float) $result2->epiadj;
                $addme += $EpiCaBalAmt = (float) $result2->epicabalamt;
                $addme += $EpiEndBal = (float) $result2->epiendbal;

                if ($addme > 0) {
                    $myarray2[$contYear][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }

        //-- Gather Per AreaName And Year
        foreach ($combinearray as $year) {
            $xdisarr = $year['disarr'];

            $arr = explode("^", $xdisarr);
            $disContractYear = $arr[0];
            $disAreaName = $arr[1];
            $addme = 0;

            $result1 = CRM::selectRaw('SUM(BegBal) as begbal')
                ->selectRaw('SUM(CaBegBal) as cabegbal')
                ->selectRaw('SUM(ReBegBal) as rebegbal')
                ->selectRaw('SUM(TrBegBal) as trbegbal')
                ->selectRaw('SUM(UpBegBal) as upbegbal')
                ->selectRaw('SUM(DwBegBal) as dwbegbal')
                ->selectRaw('SUM(SJ) as sj')
                ->selectRaw('SUM(CrjCs) as crjcs')
                ->selectRaw('SUM(CrjFp) as crjfp')
                ->selectRaw('SUM(CrjDp) as crjdp')
                ->selectRaw('SUM(CrjInst) as crjinst')
                ->selectRaw('SUM(AdjEntry) as adjentry')
                ->selectRaw('SUM(CaBalAmt) as cabalamt')
                ->selectRaw('SUM(EndBal) as endbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result1) {
                $foundrecord++;
                $BegBal = (float) $result1->begbal;
                $CaBegBal = (float) $result1->cabegbal;
                $ReBegBal = (float) $result1->rebegbal;
                $TrBegBal = (float) $result1->trbegbal;
                $UpBegBal = (float) $result1->upbegbal;
                $DwBegBal = (float) $result1->dwbegbal;
                $SJ = (float) $result1->sj;
                if ($SJ == 0) {
                    $SJ = '';
                }
                $CrjCs = (float) $result1->crjcs;
                $CrjFp = (float) $result1->crjfp;
                $CrjDp = (float) $result1->crjdp;
                $CrjInst = (float) $result1->crjinst;
                $AdjEntry = (float) $result1->adjentry;
                $CaBalAmt = (float) $result1->cabalamt;
                $EndBal = (float) $result1->endbal;

                $myarray3[$xdisarr][] = array(
                    "Type" => "LOT",
                    "BegBal" => $BegBal,
                    "CaBegBal" => $CaBegBal,
                    "ReBegBal" => $ReBegBal,
                    "TrBegBal" => $TrBegBal,
                    "UpBegBal" => $UpBegBal,
                    "DwBegBal" => $DwBegBal,
                    "SJ" => $SJ,
                    "CrjCs" => $CrjCs,
                    "CrjFp" => $CrjFp,
                    "CrjDp" => $CrjDp,
                    "CrjInst" => $CrjInst,
                    "AdjEntry" => $AdjEntry,
                    "CaBalAmt" => $CaBalAmt,
                    "EndBal" => $EndBal,
                );
            }

            $result2 = CRM::selectRaw('SUM(TrivBegBal) as trivbegbal')
                ->selectRaw('SUM(TrivCaBegBal) as trivcabegbal')
                ->selectRaw('SUM(TrivSJ) as trivsj')
                ->selectRaw('SUM(TrivCs) as trivcs')
                ->selectRaw('SUM(TrivFp) as trivfp')
                ->selectRaw('SUM(TrivDp) as trivdp')
                ->selectRaw('SUM(TrivInst) as trivinst')
                ->selectRaw('SUM(TrivAdj) as trivadj')
                ->selectRaw('SUM(TrivCaBalAmt) as trivcabalamt')
                ->selectRaw('SUM(TrivEndBal) as trivendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result2) {
                $foundrecord++;
                $addme += $TrivBegBal = (float) $result2->trivbegbal;
                $addme += $TrivCaBegBal = (float) $result2->trivcabegbal;
                $addme += $TrivSJ = (float) $result2->trivsj;
                $addme += $TrivCs = (float) $result2->trivcs;
                $addme += $TrivFp = (float) $result2->trivfp;
                $addme += $TrivDp = (float) $result2->trivdp;
                $addme += $TrivInst = (float) $result2->trivinst;
                $addme += $TrivAdj = (float) $result2->trivadj;
                $addme += $TrivCaBalAmt = (float) $result2->trivcabalamt;
                $addme += $TrivEndBal = (float) $result2->trivendbal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "PLAN",
                        "BegBal" => $TrivBegBal,
                        "CaBegBal" => $TrivCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $TrivSJ,
                        "CrjCs" => $TrivCs,
                        "CrjFp" => $TrivFp,
                        "CrjDp" => $TrivDp,
                        "CrjInst" => $TrivInst,
                        "AdjEntry" => $TrivAdj,
                        "CaBalAmt" => $TrivCaBalAmt,
                        "EndBal" => $TrivEndBal,
                    );
                }
            }

            $result3 = CRM::selectRaw('SUM(EpiBegBal) as epibegbal')
                ->selectRaw('SUM(EpiCaBegBal) as epicabegbal')
                ->selectRaw('SUM(EpiSJ) as episj')
                ->selectRaw('SUM(EpiCs) as epics')
                ->selectRaw('SUM(EpiFp) as epifp')
                ->selectRaw('SUM(EpiDp) as epidp')
                ->selectRaw('SUM(EpiInst) as epiinst')
                ->selectRaw('SUM(EpiAdj) as epiadj')
                ->selectRaw('SUM(EpiCaBalAmt) as epicabalamt')
                ->selectRaw('SUM(EpiEndBal) as epiendbal')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('Others', $disContractYear)
                ->where('AreaName', $disAreaName)
                ->first();

            if ($result3) {
                $foundrecord++;
                $addme += $EpiBegBal = (float) $result3->epibegbal;
                $addme += $EpiCaBegBal = (float) $result3->epicabegbal;
                $addme += $EpiSJ = (float) $result3->episj;
                $addme += $EpiCs = (float) $result3->epics;
                $addme += $EpiFp = (float) $result3->epifp;
                $addme += $EpiDp = (float) $result3->epidp;
                $addme += $EpiInst = (float) $result3->epiinst;
                $addme += $EpiAdj = (float) $result3->epiadj;
                $addme += $EpiCaBalAmt = (float) $result3->epicabalamt;
                $addme += $EpiEndBal = (float) $result3->epiendbal;

                if ($addme > 0) {
                    $myarray3[$xdisarr][] = array(
                        "Type" => "EPI",
                        "BegBal" => $EpiBegBal,
                        "CaBegBal" => $EpiCaBegBal,
                        "ReBegBal" => '',
                        "TrBegBal" => '',
                        "UpBegBal" => '',
                        "DwBegBal" => '',
                        "SJ" => $EpiSJ,
                        "CrjCs" => $EpiCs,
                        "CrjFp" => $EpiFp,
                        "CrjDp" => $EpiDp,
                        "CrjInst" => $EpiInst,
                        "AdjEntry" => $EpiAdj,
                        "CaBalAmt" => $EpiCaBalAmt,
                        "EndBal" => $EpiEndBal,
                    );
                }
            }
        }
        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        // return [
        //     'header' => $header,
        //     'areaarray' => $areaarray, 'yeararray' => $yeararray, 'combinearray' => $combinearray,
        //     'myarray1' => $myarray1, 'myarray2' => $myarray2, 'myarray3' => $myarray3
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint3.crm-print-3',
            [
                'header' => $header,
                'areaarray' => $areaarray,
                'yeararray' => $yeararray,
                'combinearray' => $combinearray,
                'myarray1' => $myarray1,
                'myarray2' => $myarray2,
                'myarray3' => $myarray3,
            ]
        )->setPaper('folio', 'landscape');

        return $pdf->stream($pdfile);
    }

    public function crmprintepi($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();
        $footer_details = [];
        $disbody = "";
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }
        $previousdate1 = date('m/d/Y', strtotime('-1 month', strtotime($from)));
        $previousdate2 = date('m/d/Y', strtotime('-1 month', strtotime($to)));
        $selectedyear = date("Y", strtotime($to));
        $pdfile = "CRM_EPI_" . date("MY", strtotime($from)) . ".pdf";
        $areaarray = [];
        $myarray = [];
        $discontyear = $tempContNumber = $tempAreaid = "";
        $foundrecord = $contyearcnt = $sjcnt = 0;

        $draft = 'DRAFT ONLY';
        $footerremarks = 'Draft Date:';

        //-- Branch Location
        $branch = $libraries->getBranchDetails($brcode);
        $header['pdf_name'] = $pdfile;
        $header['branch_details'] = $branch;
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        //-- Gather Per AreaName
        $areas = CRM::select('AreaName', 'Others', 'DevCost')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName', 'asc')
            ->orderBy('Others', 'asc')
            ->get();



        if (count($areas) > 0) {
            foreach ($areas as $area) {
                $disarr = trim(utf8_encode(str_replace("Ñ", "N", $area->AreaName))) . '^' . intval($area->Others) . '^' . floatval($area->DevCost);
                $areaarray[] = array("disarr" => $disarr);
            }
        }

        //-- Gather Per Contract
        foreach ($areaarray as $data) {
            $xdisarr = $data['disarr'];
            $arr = explode("^", $xdisarr);
            $disAreaName = $arr[0];
            $disContractYear = $arr[1];


            $crm = CRM::select('ContNumber', 'ContDate', 'EpiBegBal', 'EpiCaBegBal', 'EpiSJ', 'EpiCs', 'EpiFp', 'EpiDp', 'EpiInst', 'EpiAdj', 'EpiCaBalAmt', 'EpiEndBal', 'ContStatus', 'Posted', 'DevCost')
                ->where('BookCode', $brcode)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->where('AreaName', $disAreaName)
                ->where('Others', $disContractYear)
                ->orderBy('ContNumber')
                ->get();


            if (count($crm) > 0) {
                foreach ($crm as $data1) {
                    $ContNumber = trim($data1->ContNumber);
                    $ContDate = date("Y-m-d", strtotime($data1->ContDate));
                    $EpiBegBal = $this->balanceChecker($data1->EpiBegBal);
                    $EpiCaBegBal = $this->balanceChecker($data1->EpiCaBegBal);
                    $EpiSJ = $this->balanceChecker($data1->EpiSJ);
                    $EpiCs = $this->balanceChecker($data1->EpiCs);
                    $EpiFp = $this->balanceChecker($data1->EpiFp);
                    $EpiDp = $this->balanceChecker($data1->EpiDp);
                    $EpiInst = $this->balanceChecker($data1->EpiInst);
                    $EpiAdj = $this->balanceChecker($data1->EpiAdj);
                    $EpiCaBalAmt = $this->balanceChecker($data1->EpiCaBalAmt);
                    $EpiEndBal = $this->balanceChecker($data1->EpiEndBal);
                    $ContStatus = trim($data1->ContStatus);
                    $Posted = intval($data1->Posted);
                    $DevCost = (float) $data1->DevCost;
                    if ($DevCost == 0) {
                        $DevCost = '';
                    }

                    $values = [
                        $EpiBegBal,
                        $EpiCaBegBal,
                        $EpiSJ,
                        $EpiCs,
                        $EpiFp,
                        $EpiDp,
                        $EpiInst,
                        $EpiAdj,
                        $EpiCaBalAmt,
                        $EpiEndBal
                    ];
                    if (array_sum($values) > 0) {
                        $foundrecord++;
                        foreach ($areaarray as $rec) {
                            if ($rec["disarr"] == $xdisarr) {
                                $myarray[$xdisarr][] = array(
                                    "AreaName" => $disAreaName,
                                    "ContNumber" => $ContNumber,
                                    "ContDate" => $ContDate,
                                    "EpiBegBal" => $EpiBegBal,
                                    "EpiCaBegBal" => $EpiCaBegBal,
                                    "EpiSJ" => $EpiSJ,
                                    "EpiCs" => $EpiCs,
                                    "EpiFp" => $EpiFp,
                                    "EpiDp" => $EpiDp,
                                    "EpiInst" => $EpiInst,
                                    "EpiAdj" => $EpiAdj,
                                    "EpiCaBalAmt" => $EpiCaBalAmt,
                                    "EpiEndBal" => $EpiEndBal,
                                    "ContStatus" => $ContStatus,
                                    "DevCost" => $DevCost,
                                );
                                break;
                            }
                        }
                    }
                }
                if ($Posted > 0) {
                    $draft = '';
                    $footerremarks = 'Run Date:';
                }
            }
        }

        if ($foundrecord <= 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        $header['draft'] = $draft;
        $header['title'] = 'CONTRACT RECEIVABLE MONITORING - EPI';
        $header['draft'] = $draft;
        $header['footer_details']['draft'] = $footerremarks;
        $header['footer_details']['print_name'] = 'CONTRACT RECEIVABLE MONITORING - EPI';
        $header['footer_details']['covered_period'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        $footer_details['draft'] = $footerremarks;
        $footer_details['print_name'] = '';
        $footer_details['covered_period'] = '';

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMEPI.crm-epi',
            ['header' => $header, 'areaarray' => $areaarray, 'myarray' => $myarray, 'footer_details' => $footer_details]
        )->setPaper('folio', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function crmprint8($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();

        $disbody = "";
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        $disyear = intval(date("Y", strtotime($from)));
        $pdfile = "CRM_CHECKER_" . date("MY", strtotime($from)) . ".pdf";
        $myarray = array();
        $foundrecord = 0;

        if ($disyear < 2020) {
            return response()->json(['message' => 'Please select year above 2019!'], 400);
        }

        //-- Branch Location
        $branch = $libraries->getBranchDetails($brcode);

        $header['branch_details'] = $branch;
        $header['pdf_name'] = 'CRM_BALANCE_CHECKER_' . date("MY", strtotime($from));
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        $crj = CRJHead::select('fin_tbl_crjhead.contractnumber as cn')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereIn('fin_tbl_crjlot_detail.paytype', ['cash', 'fp', 'dp', 'installment'])
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->whereNotIn('fin_tbl_crjhead.contractnumber', function ($query) use ($brcode, $from) {
                $query->select('contnumber')
                    ->from('tcrm')
                    ->where('bookcode', $brcode)
                    ->where('DateFrom', $from);
            })
            ->distinct()
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();

        if (count($crj) > 0) {
            $tEndBal = $tTrivEndBal = $tRunBal = $tRunBalTriv = $tdifflot = $tdiffplan = 0;
            foreach ($crj as $data) {
                $contno = trim($data->cn);

                $result = CRM::select('EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
                    // ->where('BookCode', $brcode)
                    ->where('BrCode', $brcode)

                    ->where('ContNumber', $contno)
                    ->whereDate('DateFrom', '>=', $from)
                    ->whereDate('DateTo', '<=', $to)
                    ->orderBy('UniqueId', 'DESC')
                    ->first();

                if ($result) {
                    $EndBal = round(floatval($result->EndBal), 2) + round(floatval($result->EpiEndBal), 2);
                    $TrivEndBal = round(floatval($result->TrivEndBal), 2);
                    $tcrm = round(floatval($EndBal + $TrivEndBal), 2);
                    $BrCode = trim($result->BrCode);
                    if ($BrCode == '018') {
                        $brcode1 = "IARS";
                    } else {
                        $brcode1 = "IARS_" . $BrCode;
                    }

                    $query = "SELECT TOP(1) RunBal, RunBalTriv FROM " . $brcode1 . ".dbo.tSlBody WHERE ContractNumber=? AND cast(RefDate as date)<=? ORDER BY UniqueId DESC";
                    $rssl = DB::connection($brcode)->select($query, [$contno, $to]);

                    $RunBal = (empty($rssl)) ? 0 : round(floatval($rssl[0]->RunBal), 2);
                    $RunBalTriv = (empty($rssl)) ? 0 : round(floatval($rssl[0]->RunBalTriv), 2);
                    $tsl = round(floatval($RunBal + $RunBalTriv), 2);

                    $query = "SELECT Cancelled FROM " . $brcode1 . ".dbo.tPNPA WHERE contractnumber=? AND Cancelled>0";
                    $results = DB::connection($brcode)->select($query, [$contno]);
                    $tsl = (empty($results)) ? $tsl : 0;

                    if ($tsl != $tcrm) {

                        $difflot = round(floatval($RunBal - $EndBal), 2);
                        $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                        if ($difflot != 0 || $diffplan != 0) {

                            $tEndBal += $EndBal;
                            $tTrivEndBal += $TrivEndBal;
                            $tRunBal += $RunBal;
                            $tRunBalTriv += $RunBalTriv;

                            $tdifflot += $difflot;
                            $tdiffplan += $diffplan;

                            $foundrecord++;
                            $myarray[] = array("contno" => $contno, "RunBal" => $RunBal, "RunBalTriv" => $RunBalTriv, "EndBal" => $EndBal, "TrivEndBal" => $TrivEndBal, "difflot" => $difflot, "diffplan" => $diffplan);
                        }
                    }
                }
            }
        }
        $crm = CRM::select('ContNumber as cn', 'EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
            ->distinct()
            ->where('BookCode', $brcode)
            // ->where('BrCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->where('ContStatus', '!=', 'Cancelled')
            ->orderBy('ContNumber')
            ->get();
        if (count($crm) > 0) {
            $tEndBal = $tTrivEndBal = $tRunBal = $tRunBalTriv = $tdifflot = $tdiffplan = 0;

            foreach ($crm as $data) {
                $contno = trim($data->cn);
                $EndBal = round(floatval($data->EndBal), 2) + round(floatval($data->EpiEndBal), 2);
                $TrivEndBal = round(floatval($data->TrivEndBal), 2);

                $tcrm = round(floatval($EndBal + $TrivEndBal), 2);
                $BrCode = trim($data->BrCode);

                if ($BrCode == '018') {
                    $brcode1 = "IARS";
                } else {
                    $brcode1 = "IARS_" . $BrCode;
                }

                $rssl = DB::connection($brcode)
                    ->table('tSlBody')
                    ->select('RunBal', 'RunBalTriv')
                    ->where('ContractNumber', $contno)
                    ->whereDate('RefDate', '<=', $to)
                    ->orderByDesc('UniqueId', 'DESC')
                    ->first();

                $RunBal = $rssl ? round(floatval($rssl->RunBal), 2) : 0;
                $RunBalTriv = $rssl ? round(floatval($rssl->RunBalTriv), 2) : 0;
                $tsl = round(floatval($RunBal + $RunBalTriv), 2);

                $cancel = DB::connection($brcode)
                    ->table('tPNPA')
                    ->select('Cancelled')
                    ->where('ContractNumber', $contno)
                    ->where('Cancelled', '>', 0)
                    ->orderByDesc('UniqueId')
                    ->first();

                $tsl = ($cancel) ? 0 : $tsl;

                if ($tsl != $tcrm) {

                    $difflot = round(floatval($RunBal - $EndBal), 2);
                    $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                    if ($difflot != 0 || $diffplan != 0) {
                        $tEndBal += $EndBal ? $EndBal : 0;
                        $tTrivEndBal += $TrivEndBal ? $TrivEndBal : 0;
                        $tRunBal += $RunBal ? $RunBal : 0;
                        $tRunBalTriv += $RunBalTriv ? $RunBalTriv : 0;

                        $tdifflot += $difflot;
                        $tdiffplan += $diffplan;

                        $foundrecord++;
                        $myarray[] = array("contno" => $contno, "RunBal" => $RunBal, "RunBalTriv" => $RunBalTriv, "EndBal" => $EndBal, "TrivEndBal" => $TrivEndBal, "difflot" => $difflot, "diffplan" => $diffplan);
                    }
                }
            }
        } else {
            return response()->json(['message' => 'No Record Found!'], 400);
        }

        if (($tdifflot + $tdiffplan) == 0) {
            $foundrecord = 0;
        }

        //- COMPARING OF CRM AND CRJ
        $cashTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'cash')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as cash')
            ->first();
        $tcrj = ($cashTotal) ? round(floatval($cashTotal->cash), 2) : 0;

        $fpTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'fp')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as fp')
            ->first();

        $tcrj += ($fpTotal) ? round(floatval($fpTotal->cash), 2) : 0;

        $dpTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'dp')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as dp')
            ->first();

        $tcrj += ($dpTotal) ? round(floatval($dpTotal->dp), 2) : 0;

        $installmentTotal = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->where('fin_tbl_crjlot.paytype', 'installment')
            ->whereBetween('fin_tbl_crjhead.ordate', [$from, $to])
            ->where('fin_tbl_crjhead.orstatus', 'good')
            ->selectRaw('SUM(fin_tbl_crjlot.principal) as inst')
            ->first();

        $tcrj += ($installmentTotal) ? round(floatval($installmentTotal->inst), 2) : 0;

        $totalCrj = CRM::where('BookCode', $brcode)
            ->where('DateFrom', $from)
            ->where('DateTo', $to)
            ->selectRaw('SUM(CrjCs + CrjDp + CrjFp + CrjInst) as totalcrj')
            ->first();
        $tcrj1 = ($totalCrj) ? round(floatval($totalCrj->totalcrj), 2) : 0;

        $crjchk = "";
        $ctr = 0;

        if ($tcrj != $tcrj1) {

            $contractNumbers = CRJHead::select('contractnumber')
                ->where('brcode', '=', $brcode)
                ->where('contractnumber', '<>', '')
                ->whereBetween('ordate', [$from, $to])
                ->where('orstatus', '=', 'good')
                ->whereNotIn('contractnumber', function ($query) use ($brcode, $from, $to) {
                    $query->select('ContNumber')
                        ->from('tcrm')
                        ->where('brcode', '=', $brcode)
                        ->whereDate('DateFrom', '>=', $from)
                        ->whereDate('DateTo', '<=', $to);
                })
                ->orderBy('contractnumber')
                ->distinct()
                ->get();

            if (count($contractNumbers) > 0) {
                foreach ($contractNumbers as $contractNumber) {
                    $arrcrj[] = array("contno" => trim($contractNumber->contractnumber));
                }
            }

            if (count($arrcrj) > 0) {
                foreach ($arrcrj as $row) {
                    if ($ctr > 0) {
                        $contno .= ", " . $row["contno"];
                    } else {
                        $contno = $row["contno"];
                    }
                    $ctr++;
                }

                //show this on prinint @kerbs
                $crjchk .= "NOTICE! You may also review the following contract number(s) that are not included in CRM but have a record from the CRJ source:" . $contno;
            }
        }

        if ($foundrecord <= 0) {
            if ($tcrj == $tcrj1) {
                $crjchkExist = true;
            }
        } else {
            //show this on prinint @kerbs
            $crjchkExist = true;
        }

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMPrint4.crm-print-4',
            ['header' => $header, 'crjchk' => $crjchkExist == true ? $crjchk : '', 'arrsl' => $myarray]
        )->setPaper('letter', 'landscape');
        return $pdf->stream($pdfile);
    }

    public function otherContract($brcode, $date_from, $date_to)
    {
        $myarray = array();
        set_time_limit(0);
        $libraries = new LibrariesCtrl();

        $disbody = "";
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
        $pdfile = "CRM_OTHER_CONTRACT_" . date("MY", strtotime($from)) . ".pdf";

        // GET BRANCH
        $branch = $libraries->getBranchDetails($brcode);

        $header['branch_details'] = $branch;
        $header['pdf_name'] = 'CRM_BALANCE_CHECKER_' . date("MY", strtotime($from));
        $header['period_covered'] = 'Period from ' . date('F j, Y', strtotime($date_from)) . " to " . date('F j, Y', strtotime($date_to));

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.CRM.CRMOtherContract.crm-other-contract',
            ['header' => $header, 'myarray' => $myarray]
        )->setPaper('a4', 'portrait');
        return $pdf->stream($pdfile);
    }



    public function getDataPrevMonth($brcode, $date)
    {
        $crm = CRM::selectRaw("brcode, bookcode, contnumber, contdate, mi, PayMode, endbal, trivendbal, EpiEndBal, areaid, AreaName, others, DevCost")
            ->where("bookcode", $brcode)
            ->whereDate("datefrom", $date)
            ->where(function ($query) {
                $query->whereNot("EndBal", 0)
                    ->whereNot("TrivEndBal", 0)
                    ->whereNot("EpiEndBal", 0);
            })->get();

        if (count($crm) <= 0) return [];
    }
}
