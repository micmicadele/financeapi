<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Enterprise\PNPA;
use App\Models\Enterprise\SlBody;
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
use Illuminate\Support\Facades\Auth;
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


    private function getDefaultTotal($type)
    {
        if ($type == "CRM Lot") return ["BegBal" => 0, "CaBegBal" => 0, "ReBegBal" => 0, "TrBegBal" => 0, "UpBegBal" => 0, "DwBegBal" => 0, "SJ" => 0, "CrjCs" => 0, "CrjFp" => 0, "CrjDp" => 0, "CrjInst" => 0, "AdjEntry" => 0, "CaBalAmt" => 0, "EndBal" => 0];
        if ($type == "CRM Plan") return ["TrivBegBal" => 0, "TrivCaBegBal" => 0, "TrivSJ" => 0, "TrivCs" => 0, "TrivFp" => 0, "TrivDp" => 0, "TrivInst" => 0, "TrivAdj" => 0, "TrivCaBalAmt" => 0, "TrivEndBal" => 0];
        if ($type == "CRM EPI") return ["EpiBegBal" => 0, "EpiCaBegBal" => 0, "EpiSJ" => 0, "EpiCs" => 0, "EpiFp" => 0, "EpiDp" => 0, "EpiInst" => 0, "EpiAdj" => 0, "EpiCaBalAmt" => 0, "EpiEndBal" => 0];
    }

    private function getPrintHeader($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;
        $libraries = new LibrariesCtrl();
        $base_route = "Finance.Gardens.PrintingForms.CRM";
        $details = [
            "pdf_name" => "",
            "title" => "",
            "route" => "",
            "page_format" => ""
        ];

        $from = date("MY", strtotime($date_from));

        switch ($request->type) {
            case "crm-expn":
                $details = [
                    "pdf_name" => "CRM_SUMMARY_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - EXPANSION",
                    "route" => $base_route . ".CRMExpn.crm-expn",
                    "page_format" => "landscape"
                ];
                break;
            case "crm-epi":
                $details = [
                    "pdf_name" => "CRM_EPI_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - EPI",
                    "route" => $base_route . ".CRMEPI.crm-epi",
                    "page_format" => "landscape"
                ];
                break;
            case "crm-print-1":
            case "crm-print-5":
                $details = [
                    "pdf_name" => "CRM_LOT_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - LOT",
                    "route" => $base_route . ".CRMPrint1.crm-print-1",
                    "page_format" => "landscape"
                ];
                break;
            case "crm-print-2":
            case "crm-print-6":
                $details = [
                    "pdf_name" => "CRM_PLAN_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - PLAN",
                    "route" => $base_route . ".CRMPrint2.crm-print-2",
                    "page_format" => "landscape"
                ];
                break;
            case "crm-print-3":
            case "crm-print-7":
                $details = [
                    "pdf_name" => "CRM_SUMMARY_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - SUMMARY",
                    "route" => $base_route . ".CRMPrint3.crm-print-3",
                    "page_format" => "landscape"
                ];
                break;
            case "crm-print-4":
            case "crm-print-8":
                $details = [
                    "pdf_name" => "CRM_CHECKER_" . $from . ".pdf",
                    "title" => "CONTRACT RECEIVABLE MONITORING - BALANCE CHECKER",
                    "route" => $base_route . ".CRMPrint4.crm-print-4",
                    "page_format" => "portrait"
                ];
                break;
        }
        return array_merge([
            "branch_details" => $libraries->getBranchDetails($brcode),
            "period_covered" => "Period from " . date("F j, Y", strtotime($date_from)) . " to " . date("F j, Y", strtotime($date_to)),
            "employee_details" => $libraries->getEmployee($request->empid)->getData()
        ], $details);
    }

    private function getPrintData($request)
    {
        switch ($request->type) {
            case "crm-expn":
                return $this->getCRMExpansion($request);
            case "crm-epi":
                return $this->getCRMEpi($request);
            case "crm-print-1":
            case "crm-print-5":
                return $this->getCRMLot($request);
            case "crm-print-2":
            case "crm-print-6":
                return $this->getCRMPlan($request);
            case "crm-print-3":
            case "crm-print-7":
                return $this->getCRMSummary($request);
            case "crm-print-4":
            case "crm-print-8":
                return $this->getCRMChecker($request);
            default:
                return ["myarray" => []];
        }
    }

    public function printCRM(Request $request)
    {
        $header = $this->getPrintHeader($request);
        $data = $this->getPrintData($request);

        if (count($data["myarray"]) <= 0) return response(["message" => "No data found!"], 400);

        return PDF::loadView($header["route"], [...$data, "header" => $header, "footer_remarks" => ""])
            ->setPaper('folio', $header["page_format"])
            ->stream($header["pdf_name"]);
    }

    public function getCRMSummary($request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $initial_query = CRM::where('BookCode', $brcode)
            ->whereDate('DateFrom', '<=', $date_from)
            ->whereDate('DateTo', '>=', $date_to);

        $area = (clone $initial_query)->selectRaw("RTRIM(BrCode) as BrCode, Type='LOT', RTRIM(AreaName) as ContactGroup, SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "AreaName")
            ->orderBy("AreaName")
            ->get();

        $year = (clone $initial_query)->selectRaw("RTRIM(BrCode) as BrCode, RTRIM(Others) as ContactGroup, Type='LOT', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "Others")
            ->orderBy("Others")
            ->get();

        $combine = (clone $initial_query)->selectRaw("RTRIM(BrCode) as BrCode, RTRIM(AreaName) as ContactGroup, RTRIM(Others) as Others, Type='LOT', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal,SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ,SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry,SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->groupBy("BrCode", "AreaName", "Others")
            ->orderBy("Others")
            ->orderBy("AreaName")
            ->get();

        $total_query = (clone $initial_query)->groupBy("BrCode");
        $total_lot = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL LOT', Type='', SUM(BegBal) as BegBal,SUM(CaBegBal) as CaBegBal,SUM(ReBegBal) as ReBegBal, SUM(TrBegBal) as TrBegBal,SUM(UpBegBal) as UpBegBal,SUM(DwBegBal) as DwBegBal,SUM(SJ) as SJ, SUM(CrjCs) as CrjCs,SUM(CrjFp) as CrjFp,SUM(CrjDp) as CrjDp,SUM(CrjInst) as CrjInst,SUM(AdjEntry) as AdjEntry, SUM(CaBalAmt) as CaBalAmt,SUM(EndBal) as EndBal")
            ->first();
        $total_plan = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL PLAN', Type='', SUM(TrivBegBal) as BegBal, SUM(TrivCaBegBal) as CaBegBal, ReBegBal=0, TrBegBal=0, UpBegBal=0, DwBegBal=0,SUM(TrivSJ) as SJ, SUM(TrivCs) as CrjCs,SUM(TrivFp) as CrjFp,SUM(TrivDp) as CrjDp,SUM(TrivInst) as CrjInst,SUM(TrivAdj) as AdjEntry, SUM(TrivCaBalAmt) as CaBalAmt,SUM(TrivEndBal) as EndBal")
            ->first();
        $total_epi = (clone $total_query)->selectRaw("RTRIM(BrCode) as BrCode, ContactGroup='TOTAL EPI', Type='', SUM(EpiBegBal) as BegBal, SUM(EpiCaBegBal) as CaBegBal, ReBegBal=0, TrBegBal=0, UpBegBal=0, DwBegBal=0,SUM(EpiSJ) as SJ, SUM(EpiCs) as CrjCs,SUM(EpiFp) as CrjFp,SUM(EpiDp) as CrjDp,SUM(EpiInst) as CrjInst,SUM(EpiAdj) as AdjEntry, SUM(EpiCaBalAmt) as CaBalAmt,SUM(EpiEndBal) as EndBal")
            ->first();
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
        SUM(EndBal) + SUM(TrivEndBal) + SUM(EpiEndBal) as EndBal")
            ->first();

        $total = [$total_lot, $total_plan, $total_epi, $grand_total];

        return ["area" => $area, "myarray" => $combine, "year" => $year, "total" => $total];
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

    private function computeChecker($request)
    {
        ["info" => $info, "brcode" => $brcode, "from" => $from, "to" => $to, "list" => $list] = $request;

        foreach ($info as $data) {
            $contno = trim($data->cn);
            $EndBal = $TrivEndBal = $tcrm = 0;

            if (!isset($data->EndBal)) $data = CRM::select('EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
                ->where('BrCode', $brcode)
                ->where('ContNumber', $contno)
                ->whereDate('DateFrom', '>=', $from)
                ->whereDate('DateTo', '<=', $to)
                ->orderBy('UniqueId', 'DESC')
                ->first();
            if (empty($data) || !isset($data) || !$data) continue;

            $EndBal = round(floatval($data->EndBal), 2) + round(floatval($data->EpiEndBal), 2);
            $TrivEndBal = round(floatval($data->TrivEndBal), 2);
            $tcrm = round(floatval($EndBal + $TrivEndBal), 2);

            $sl = SlBody::on($brcode)
                ->selectRaw("CAST(COALESCE(RunBal, 0) as float) as RunBal, CAST(COALESCE(RunBalTriv, 0) as float) as RunBalTriv")
                ->where("ContractNumber", $contno)
                ->whereDate("RefDate", $to)
                ->orderByDesc("UniqueId")
                ->first();

            $RunBal = (empty($sl)) ? 0 : round(floatval($sl?->RunBal), 2);
            $RunBalTriv = (empty($sl)) ? 0 : round(floatval($sl?->RunBalTriv), 2);
            $tsl = round(floatval($RunBal + $RunBalTriv), 2);

            $cancel = PNPA::on($brcode)
                ->selectRaw("CAST(COALESCE(Cancelled, 0) as float) as Cancelled")
                ->where("ContractNumber", $contno)
                ->where("Cancelled", ">", 0)
                ->first();

            $tsl = (empty($cancel)) ? $tsl : 0;

            if ($tsl != $tcrm) {
                $difflot = round(floatval($RunBal - $EndBal), 2);
                $diffplan = round(floatval($RunBalTriv - $TrivEndBal), 2);

                if ($difflot != 0 || $diffplan != 0) {
                    $list[] = array("contno" => $contno, "RunBal" => $RunBal, "RunBalTriv" => $RunBalTriv, "EndBal" => $EndBal, "TrivEndBal" => $TrivEndBal, "difflot" => $difflot, "diffplan" => $diffplan);
                }
            }
        }

        return $list;
    }

    private function getCrjPayments($request)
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

    public function getCRMChecker(Request $request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $is_balance = true;
        $from = str_replace('-', '/', $date_from);
        $to = str_replace('-', '/', $date_to);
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
            ->distinct()
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();

        $list = [];
        if (count($contracts) > 0) $list = $this->computeChecker(["info" => $contracts, "list" => $list, "brcode" => $brcode, "from" => $from, "to" => $to]);

        $crm = CRM::select('ContNumber as cn', 'EndBal', 'TrivEndBal', 'EpiEndBal', 'BrCode')
            ->where('BookCode', $brcode)
            ->whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to)
            ->where('ContStatus', '!=', 'Cancelled')
            ->orderBy('ContNumber')
            ->distinct()
            ->get();

        if (count($crm) > 0) $list = $this->computeChecker(["info" => $crm, "list" => $list, "brcode" => $brcode, "from" => $from, "to" => $to]);

        if (count($list) <= 0) return ["myarray" => []];

        $runbal = collect($list)->sum('RunBal');
        $runbaltriv = collect($list)->sum('RunBalTriv');
        $endbal = collect($list)->sum('EndBal');
        $trivendbal = collect($list)->sum('TrivEndBal');
        $lot = collect($list)->sum('difflot');
        $plan = collect($list)->sum('diffplan');

        if (($lot + $plan) == 0) $is_balance = false;

        $totalcrj = 0;

        foreach ($paytypes as $paytype) {
            $totalcrj += $this->getCrjPayments(["brcode" => $brcode, "from" => $from, "to" => $to, "paytype" => $paytype]);
        }

        $initial_crm = CRM::whereDate('DateFrom', '>=', $from)
            ->whereDate('DateTo', '<=', $to);

        $result = (clone $initial_crm)
            ->where('BookCode', $brcode)
            ->selectRaw('SUM(CrjCs + CrjDp + CrjFp + CrjInst) as totalcrj')
            ->first();
        $totalcrj1 = ($result) ? round(floatval($result->totalcrj), 2) : 0;

        $contractnumbers = [];
        if ($totalcrj != $totalcrj1) {
            $crjs = CRJHead::select("contractnumber")
                ->where("brcode", $brcode)
                ->whereNotNull("contractnumber")
                ->whereNot("contractnumber", "")
                ->whereBetween("ordate", [$from, $to])
                ->where("orstatus", "good")
                ->whereNotIn("contractnumber", (clone $initial_crm)->select("ContNumber")->where('BrCode', $brcode))
                ->orderBy("contractnumber")
                ->distinct("contractnumber")
                ->get()
                ->toArray();

            if (count($crjs) > 0) $contractnumbers = array_map((fn($data) => $data["contractnumber"]), $crjs);
        }
        $totals = (object) ["runbal" => $runbal, "runbaltriv" => $runbaltriv, "endbal" => $endbal, "trivendbal" => $trivendbal, "lot" => $lot, "plan" => $plan];

        return ["myarray" => $list, "is_balance" => $is_balance, "contractnumbers" => $contractnumbers, "totals" => $totals];
    }

    private function getCRMColumm($type)
    {
        if ($type == "CRM Lot") return ["BegBal", "CaBegBal", "ReBegBal", "TrBegBal", "UpBegBal", "DwBegBal", "SJ", "CrjCs", "CrjFp", "CrjDp", "CrjInst", "AdjEntry", "CaBalAmt", "EndBal"];
        if ($type == "CRM EPI") return ["EpiBegBal", "EpiCaBegBal", "EpiSJ", "EpiCs", "EpiFp", "EpiDp", "EpiInst", "EpiCaBalAmt", "EpiEndBal"];
        if ($type == "CRM Plan") return ["TrivBegBal", "TrivCaBegBal", "TrivSJ", "TrivCs", "TrivFp", "TrivDp", "TrivInst", "TrivAdj", "TrivCaBalAmt", "TrivEndBal"];
    }

    private function getSelectQuery($columns)
    {
        return [
            "select_query" => implode(",", $columns),
            "sum_query" => implode(",", array_map(fn($column) => "SUM(" . $column . ") as " . $column, $columns)),
        ];
    }

    private function formatCRM($initial_query, $crm_type)
    {
        $myarray = [];
        $default_total = $this->getDefaultTotal($crm_type);
        $columns = $this->getCRMColumm($crm_type);
        ["select_query" => $select_query, "sum_query" => $sum_query] = $this->getSelectQuery($columns);

        $areas = (clone $initial_query)
            ->select('AreaName', 'Others', 'DevCost')
            ->groupBy('AreaName', 'Others', 'DevCost')
            ->orderBy('AreaName')
            ->orderBy('Others')
            ->get();

        $grand_total = (clone $initial_query)
            ->selectRaw($sum_query)
            ->first()
            ->toArray();

        if (count($areas) <= 0) return [];

        foreach ($areas as $area) {
            $totals = $default_total;
            $areaName = trim($area->AreaName);
            $contYear = trim($area->Others);

            $crm = (clone $initial_query)
                ->selectRaw('ContNumber, ContDate, ContStatus, Posted, DevCost,' . $select_query)
                ->where('AreaName', '=', $areaName)
                ->where('Others', '=', $contYear)
                ->orderBy('ContNumber')
                ->get();

            if (count($crm) <= 0) continue;

            $crm = $crm->map(function ($data) use (&$totals, &$default_total) {
                $ContNumber = $data->ContNumber;
                $ContDate = date("Y-m-d", strtotime($data->ContDate));

                $values = collect($default_total)
                    ->map(fn($value, $key) => $this->balanceChecker($data?->$key))
                    ->toArray();

                if (!collect($values)->contains(fn($v) => $v > 0)) return [];

                $totals = collect($totals)
                    ->map(fn($value, $key) => $this->formatSum($totals[$key], $values[$key]))
                    ->toArray();

                $format_values = collect($values)->map(fn($value) => $value ? number_format($value, 2) : "")->toArray();

                return ['ContNumber' => trim($ContNumber), 'ContDate' => $ContDate, ...$format_values];
            });

            $devCost = number_format($area->DevCost, 2, '.', ',');

            $myarray[$areaName]['Contract Year ' . $contYear . ' DEVELOPMENT COST: ' . $devCost] = [
                'data' => $crm,
                'subtotal' => ['contYear' => $contYear, 'totals' => $totals, 'area' => $areaName],
            ];
        }

        $myarray["GROUP AREA TOTAL"] = $this->getGroupAreaTotal($myarray);
        $myarray["GRAND TOTAL"] = $grand_total;

        return $myarray;
    }

    public function getCRMExpansion(Request $request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $columns = $this->getCRMColumm("CRM Lot");

        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->whereNot("ContStatus", "LIKE", "%Transfer%")
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, '!=', 0);
                }
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Lot")];
    }

    public function getCRMEpi(Request $request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $columns = $this->getCRMColumm("CRM EPI");

        //-- Gather Per AreaName
        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, '!=', 0);
                }
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM EPI")];
    }

    public function getCRMLot(Request $request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $columns = $this->getCRMColumm("CRM Lot");

        //-- Gather Per AreaName
        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, '!=', 0);
                }
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Lot")];
    }

    public function getCRMPlan(Request $request)
    {
        ["brcode" => $brcode, "date_from" => $date_from, "date_to" => $date_to] = $request;

        $columns = $this->getCRMColumm("CRM Plan");

        //-- Gather Per AreaName
        $initial_query = CRM::where('BrCode', $brcode)
            ->whereBetween('DateFrom', [$date_from, $date_to])
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, '!=', 0);
                }
            });

        return ["myarray" => $this->formatCRM($initial_query, "CRM Plan")];
    }

    private function getGroupAreaTotal($myarray)
    {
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
        return $groupTotal;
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
