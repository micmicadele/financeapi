<?php

namespace App\Services\Finance\AccountsReceivable\CRM;

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\CancelContract;
use App\Models\Finance\CRM;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\DMLot;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JVLot;
use App\Models\Finance\JVSundries;
use App\Models\Finance\RecallContract;
use App\Models\Finance\SJHead;
use App\Models\Finance\SJLot;
use App\Models\Finance\SJTriv;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CRMExtractionService
{
    /**
     * Orchestrates the full extraction pipeline.
     * Throws \RuntimeException with a user-facing message on validation failures.
     */
    public function extractContract(array $params): array
    {
        set_time_limit(0);
        DB::connection("tfinance")->beginTransaction();

        try {
            $datehelper = new DateHelperCtrl();
            $dates = $datehelper->getDates($params['brcode'] ?? $params['date_from'], $params['date_to']);

            $brcode = $params['brcode'];
            $crm = $this->getCRM($brcode, $dates);

            $allarray = CRMHelper::mergeData($crm);
            $allarray = $this->getSJ($brcode, $dates, $allarray);
            $allarray = $this->getCRJ($brcode, $dates, $allarray);
            $allarray = $this->getAdjustmentLot($brcode, $dates, $allarray);
            $allarray = $this->getAdjustmentPlan($brcode, $dates, $allarray);
            $allarray = $this->checkOtherAdjustment($brcode, $dates, $allarray);
            $allarray = $this->checkDM($brcode, $dates, $allarray);

            DB::connection("tfinance")->commit();
            return $allarray;
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            throw $e;
        }
    }

    /**
     * Fetches previous-month CRM balances as the starting array.
     * Throws \RuntimeException on business-rule failures.
     */
    public function getCRM(string $brcode, array $dates): array
    {
        ["date_from" => $date_from, "date_to" => $date_to, "last_month" => $last_month] = $dates;

        $crm = [];
        $initial_crm = CRM::where('BookCode', $brcode);

        $prevmonth = (clone $initial_crm)
            ->selectRaw("RTRIM(brcode) as BrCode, RTRIM(bookcode) as BookCode, RTRIM(contnumber) as ContNumber, CAST(contdate as DATE) as ContDate, COALESCE(CAST(mi as float), 0) as MI, RTRIM(PayMode) as PayMode, COALESCE(CAST(endbal as float), 0) as BegBal, COALESCE(CAST(trivendbal as float), 0) as TrivBegBal, COALESCE(CAST(EpiEndBal as float), 0) as EpiBegBal, RTRIM(areaid) as areaid, RTRIM(AreaName) as AreaName, others, DevCost")
            ->whereDate("datefrom", '=', $last_month)
            ->where(function ($query) {
                $query->whereNot("EndBal", 0)->orWhereNot("TrivEndBal", 0)->orWhereNot("EpiEndBal", 0);
            })
            ->orderBy("contnumber")
            ->get();

        if ($brcode != '002' && $last_month > '2020-02-01') {
            $check = $this->checkPrevMonth($brcode, $date_from);
            if ($check == 1 || count($prevmonth) <= 0) {
                throw new \RuntimeException("Previous month not yet posted!");
            }
        }

        $prevsave = (clone $initial_crm)->whereDate("datefrom", $date_from)->whereDate("dateto", $date_to)->where("Posted", 1)->first();
        if ($prevsave) {
            throw new \RuntimeException("Record previously posted!");
        }

        if (count($prevmonth) <= 0) return $crm;

        foreach ($prevmonth as $data) {
            $areaid   = trim($data->AreaId);
            $areaname = trim($data->AreaName);

            if ($areaid == "ORIG") {
                $area     = CRMHelper::resolveArea($brcode, trim($data->ContNumber));
                $areaid   = $area['areaid'];
                $areaname = $area['areaname'];
            }

            $crm[] = [
                "BrCode"     => trim($data->BrCode),
                "BookCode"   => trim($data->BookCode),
                "ContNumber" => trim($data->ContNumber),
                "ContDate"   => Carbon::parse($data->ContDate)->format("Y-m-d"),
                "Mi"         => floatval($data->MI),
                "PayMode"    => trim($data->PayMode),
                "BegBal"     => floatval($data->BegBal),
                "TrivBegBal" => floatval($data->TrivBegBal),
                "EpiBegBal"  => floatval($data->EpiBegBal),
                "AreaId"     => trim($areaid),
                "AreaName"   => trim($areaname),
                "ContYear"   => trim($data->Others),
            ];
        }

        return $crm;
    }

    public function checkPrevMonth(string $brcode, string $prevmonth): int
    {
        $initial_crm = CRM::where('BookCode', $brcode);
        if ((clone $initial_crm)->whereDate("datefrom", $prevmonth)->where("Posted", 1)->first()) return 1;
        if ((clone $initial_crm)->count() <= 0) return 1;
        return 0;
    }

    public function getDataPrevMonth(string $brcode, string $date): array|\Illuminate\Database\Eloquent\Collection
    {
        $crm = CRM::selectRaw("brcode, bookcode, contnumber, contdate, mi, PayMode, endbal, trivendbal, EpiEndBal, areaid, AreaName, others, DevCost")
            ->where("bookcode", $brcode)
            ->whereDate("datefrom", $date)
            ->where(function ($query) {
                $query->whereNot("EndBal", 0)
                    ->orWhereNot("TrivEndBal", 0)
                    ->orWhereNot("EpiEndBal", 0);
            })->get();

        if (count($crm) <= 0) return [];
        return $crm;
    }

    public function getSJ(string $brcode, array $dates, array $crm): array
    {
        ["date_from" => $date_from, "date_to" => $date_to] = $dates;
        $sj   = $crm;
        $util = new UtilitiesCtrl();

        $sjdata = SJHead::selectRaw("DISTINCT(fin_tbl_sjhead.uid) as uid, contno, contdate, instamt, prevcp, prevcn, fin_tbl_sjlot.areaid, fin_tbl_sjlot.areaname, transtype, fin_tbl_areagpr.brcode, bookcode, epi")
            ->leftJoin("fin_tbl_sjlot", "fin_tbl_sjhead.uid", "=", "fin_tbl_sjlot.headuid")
            ->join("fin_tbl_areagpr", "fin_tbl_sjlot.areaid", "=", "fin_tbl_areagpr.areaid")
            ->where("bookcode", $brcode)
            ->whereBetween("contdate", [$date_from, $date_to])
            ->orderBy("contno")
            ->get();

        if (count($sjdata) <= 0) return $sj;

        foreach ($sjdata as $data) {
            $initial_data = [
                "BrCode"     => trim($data->brcode),
                "BookCode"   => trim($data->bookcode),
                "ContNumber" => trim($data->contno),
                "ContDate"   => Carbon::parse($data->contdate)->format("Y-m-d"),
                "Mi"         => floatval($data->instamt),
                "AreaId"     => trim($data->areaid),
                "AreaName"   => trim($data->areaname),
                "ContYear"   => Carbon::parse($data->contdate)->format("Y"),
            ];
            $transtype = trim($data->transtype);
            $prevcp    = round(floatval($data->prevcp), 2);

            $slbody   = DB::connection($brcode)->table("tSlBody")->select("RunBal", "RunBalTriv")
                ->where("ContractNumber", $data->prevcn)->whereDate("RefDate", "<=", $date_to)->orderByDesc("UniqueId");
            $lotquery = SJLot::selectRaw("SUM(amount+docfee-appraisal) As sj");

            if ($transtype == "") {
                $lot  = (clone $lotquery)->where("headuid", $data->uid)->first();
                $plan = SJTriv::selectRaw("SUM(sales) AS trivsj")->where("headuid", $data->uid)->first();

                $contprice1 = $lot->sj  ? round(floatval($lot->sj), 2) : 0;
                $contprice2 = $plan->trivsj ? round(floatval($plan->trivsj), 2) : 0;
                $contprice3 = 0;

                if (intval($data->epi) > 0) {
                    $contprice3 = $contprice1 - $prevcp;
                    $contprice2 = $contprice1 = $prevcp = 0;
                }

                array_push($sj, array_merge(CRMHelper::templateData(), [
                    ...$initial_data,
                    "SJ" => $contprice1 - $prevcp,
                    "TrivSJ" => $contprice2,
                    "EpiSJ" => $contprice3,
                    "ContStatus" => "",
                ]));
            }

            if ($transtype == "REINSTATED" || $transtype == "REINSTATEMENT") {
                $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Reinstate%")->first();
                if ($slquery) {
                    array_push($sj, array_merge(CRMHelper::templateData(), [
                        ...$initial_data,
                        "PayMode" => $crm[0]['PayMode'] ?? '',
                        "ContStatus" => CRM::PREFIX_REINSTATED_FROM . $data->prevcn,
                    ]));
                }
            }

            if ($transtype == "RESTRUCTURE" || $transtype == "RESTRUCTURED") {
                $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%RESTRUCTURE%")->first();
                if ($slquery) {
                    array_push($sj, array_merge(CRMHelper::templateData(), [
                        ...$initial_data,
                        "PayMode" => $crm[0]['PayMode'] ?? '',
                        "ContStatus" => CRM::PREFIX_RESTRUCTURED_FROM . $data->prevcn,
                    ]));
                }
            }

            if ($transtype == "TRANSFER" || $transtype == "TRANSFERRED") {
                $RunBal = $RunBalTriv = 0;
                foreach ($sj as &$sjdata) {
                    if ($sjdata['ContNumber'] == $data->prevcn) {
                        $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Transfer%")->first();
                        if ($slquery) {
                            $RunBal     = $slquery->RunBal     ? floatval($slquery->RunBal) : 0;
                            $RunBalTriv = $slquery->RunBalTriv ? floatval($slquery->RunBalTriv) : 0;
                        }
                        $sjdata['ContStatus'] = CRM::PREFIX_TRANSFERRED_TO . $data->contno;
                        break;
                    }
                }
                unset($sjdata);
                array_push($sj, array_merge(CRMHelper::templateData(), [
                    ...$initial_data,
                    "TrBegBal" => $RunBal,
                    "TrivCaBegBal" => $RunBalTriv,
                    "ContStatus" => CRM::PREFIX_RESTRUCTURED_FROM . $data->prevcn,
                ]));
            }

            if ($transtype == "DOWNGRADE" || $transtype == "DOWNGRADED") {
                foreach ($sj as &$sjdata) {
                    if ($sjdata['ContNumber'] == $data->prevcn) {
                        $sjdata['ContStatus'] = CRM::PREFIX_DOWNGRADED_TO . $data->contno;
                        break;
                    }
                }
                unset($sjdata);
                array_push($sj, array_merge(CRMHelper::templateData(), [
                    ...$initial_data,
                    "ContStatus" => CRM::PREFIX_DOWNGRADED_FROM . $data->prevcn,
                ]));
            }

            if ($transtype == "UPGRADE" || $transtype == "UPGRADED") {
                foreach ($sj as &$sjdata) {
                    if ($sjdata['ContNumber'] == $data->prevcn) {
                        $sjdata['ContStatus'] = CRM::PREFIX_UPGRADED_TO . $data->contno;
                        break;
                    }
                }
                unset($sjdata);
                $lot       = (clone $lotquery)->whereIN("headuid", SJHead::where('contno', $data->contno))->first();
                $contprice = $lot->sj ? round(floatval($lot->sj), 2) : 0;
                $contprice -= $prevcp;

                if ($contprice != 0) {
                    array_push($sj, array_merge(CRMHelper::templateData(), [
                        ...$initial_data,
                        "ContStatus" => CRM::PREFIX_UPGRADED_FROM . $data->prevcn,
                    ]));
                }

                if ($util->hasValue($sj, "ContNumber", $data->prevcn) && $data->prevcn != "") {
                    $slquery = (clone $slbody)->whereNot("RefNumber", "like", "%Reinstate%")->first();
                    if ($slquery) {
                        array_push($sj, array_merge(CRMHelper::templateData(), [
                            ...$initial_data,
                            "PayMode" => '',
                            "ContStatus" => CRM::PREFIX_REINSTATED_FROM . $data->prevcn,
                        ]));
                    }
                }
            }
        }

        return $sj;
    }

    public function getSJHead(string $brcode, string $from, string $to, string $brcode1, array $arrayData): array
    {
        $filledData = [];
        $tempArray  = $arrayData;

        $sjHead = SJHead::query()
            ->selectRaw("DISTINCT(fin_tbl_sjhead.uid) as uid, contno, contdate, instamt, prevcp, prevcn, fin_tbl_sjlot.areaid, fin_tbl_sjlot.areaname, transtype, agpr.brcode, bookcode, epi")
            ->leftJoin('fin_tbl_sjlot', 'fin_tbl_sjhead.uid', '=', 'fin_tbl_sjlot.headuid')
            ->join(DB::raw('TFINANCE.dbo.fin_tbl_areagpr as agpr'), function ($join) {
                $join->on('fin_tbl_sjlot.areaid', '=', 'agpr.areaid');
            })
            ->where('bookcode', $brcode)
            ->whereBetween('contdate', [$from, $to])
            ->orderBy('contno')
            ->get();

        if (count($sjHead) <= 0) return [];

        foreach ($sjHead as $data) {
            $headuid    = intval($data->uid);
            $brcode     = trim($data->brcode);
            $bookcode   = trim($data->bookcode);
            $contno     = trim($data->contno);
            $prevcontno = CRMHelper::trimData($data->prevcn);
            $contdate   = date("Y-m-d", strtotime($data->contdate));
            $areaid     = is_null($data->areaid) ? "" : trim($data->areaid);
            $areaname   = CRMHelper::trimData($data->areaname);
            $trans      = is_null($data->transtype) || empty($data->transtype) ? "" : trim(strtoupper($data->transtype));
            $contyear   = intval(date("Y", strtotime($contdate)));
            $epi        = intval($data->epi);
            $mi         = round(floatval($data->instamt), 2);
            $prevcp     = round(floatval($data->prevcp), 2);

            if ($trans == "") {
                $sumAmount  = SJLot::query()->selectRaw("SUM(amount + docfee - appraisal) AS sj")->where('headuid', $headuid)->first();
                $contprice1 = $sumAmount->sj ? round(floatval($sumAmount->sj), 2) : 0;

                $sales      = SJTriv::query()->selectRaw("SUM(sales) AS trivsj")->where('headuid', $headuid)->first();
                $contprice2 = $sales->trivsj ? round(floatval($sales->trivsj), 2) : 0;

                $contprice3 = 0;
                if ($epi > 0) {
                    $contprice3 = $contprice1 - $prevcp;
                    $contprice2 = $contprice1 = $prevcp = 0;
                }

                $record = [
                    "BrCode" => $brcode,
                    "BookCode" => $bookcode,
                    "ContNumber" => $contno,
                    "ContDate" => $contdate,
                    "Mi" => $mi,
                    "SJ" => $contprice1 - $prevcp,
                    "TrivSJ" => $contprice2,
                    "EpiSJ" => $contprice3,
                    "AreaId" => $areaid,
                    "AreaName" => $areaname,
                    "ContYear" => $contyear,
                ];
                $filledData[] = $record;
                $tempArray[]  = $record;
            }

            if ($trans == "REINSTATED" || $trans == "REINSTATEMENT") {
                $restruc = DB::table("$brcode1.dbo.tSlBody")
                    ->where('ContractNumber', $prevcontno)->whereDate('RefDate', '<=', $to)
                    ->where('RefNumber', 'NOT LIKE', '%Reinstate%')->orderByDesc('UniqueId')
                    ->select('RunBal', 'RunBalTriv')->first();

                if ($restruc) {
                    $record = [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "PayMode" => '',
                        "TrivCaBegBal" => 0,
                        "EpiCaBegBal" => 0,
                        "ReBegBal" => 0,
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "DevCost" => "0",
                        "ContStatus" => CRM::PREFIX_REINSTATED_FROM . $prevcontno,
                    ];
                    $filledData[] = $record;
                    $tempArray[]  = $record;
                }
            }

            if ($trans == "TRANSFER" || $trans == "TRANSFERRED") {
                $RunBal = $RunBalTriv = 0;
                foreach ($tempArray as &$chk) {
                    if (trim($chk['ContNumber']) == $prevcontno) {
                        $total = DB::table("$brcode1.dbo.tSlBody")
                            ->where('ContractNumber', $prevcontno)->whereDate('RefDate', '<=', $to)
                            ->where('RefNumber', 'NOT LIKE', '%Transfer%')->orderByDesc('UniqueId')
                            ->select('RunBal', 'RunBalTriv', DB::raw('(RunBal + RunBalTriv) as total_bal'))->first();

                        if ($total) {
                            $RunBal     = floatval($total->RunBal);
                            $RunBalTriv = floatval($total->RunBalTriv);
                        }
                        $contyear           = $chk["ContYear"];
                        $chk["ContStatus"]  = CRM::PREFIX_TRANSFERRED_TO . $contno;
                        break;
                    }
                }
                unset($chk);

                $record = [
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
                    "ContStatus" => CRM::PREFIX_TRANSFERRED_FROM . $prevcontno,
                ];
                $filledData[] = $record;
                $tempArray[]  = $record;
            }

            if ($trans == "DOWNGRADE" || $trans == "DOWNGRADED") {
                foreach ($tempArray as &$chk) {
                    if (trim($chk['ContNumber']) == $prevcontno) {
                        $total = DB::table("$brcode1.dbo.tSlBody")
                            ->where('ContractNumber', $prevcontno)->whereDate('RefDate', '<=', $to)
                            ->where('RefNumber', 'NOT LIKE', '%Downgrade%')->orderByDesc('UniqueId')
                            ->select('RunBal', 'RunBalTriv', DB::raw('(RunBal + RunBalTriv) as total_bal'))->first();

                        $RunBal     = $total ? floatval($total->RunBal) : "";
                        $RunBalTriv = $total ? floatval($total->RunBalTriv) : "";
                        $chk["ContStatus"] = CRM::PREFIX_DOWNGRADED_TO . $contno;
                        break;
                    }
                }
                unset($chk);

                $record = [
                    "BrCode" => $brcode,
                    "BookCode" => $bookcode,
                    "ContNumber" => $contno,
                    "ContDate" => $contdate,
                    "Mi" => $mi,
                    "AreaId" => $areaid,
                    "AreaName" => $areaname,
                    "ContYear" => $contyear,
                    "ContStatus" => CRM::PREFIX_DOWNGRADED_FROM . $prevcontno,
                ];
                $filledData[] = $record;
                $tempArray[]  = $record;
            }

            if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                foreach ($tempArray as &$chk) {
                    if (trim($chk['ContNumber']) == $prevcontno) {
                        $chk["ContStatus"] = CRM::PREFIX_UPGRADED_TO . $contno;
                        break;
                    }
                }
                unset($chk);

                $result = SJLot::where('ContractNumber', $prevcontno)->whereDate('RefDate', '<=', $to)
                    ->where('RefNumber', 'NOT LIKE', '%Downgrade%')->orderByDesc('UniqueId')
                    ->select('RunBal', 'RunBalTriv')->selectRaw('(RunBal + RunBalTriv) as total_bal')->first();

                if ($result) {
                    $sj = is_null($result->sj) ? 0 : round(floatval($result->sj), 2);
                    $sj -= $prevcp;
                    if ($sj != 0) {
                        $record = [
                            "BrCode" => $brcode,
                            "BookCode" => $bookcode,
                            "ContNumber" => $contno,
                            "ContDate" => $contdate,
                            "Mi" => $mi,
                            "UpBegBal" => 0,
                            "AreaId" => $areaid,
                            "AreaName" => $areaname,
                            "ContYear" => $contyear,
                            "DevCost" => "0",
                            "ContStatus" => CRM::PREFIX_UPGRADED_FROM . $prevcontno,
                        ];
                        $filledData[] = $record;
                        $tempArray[]  = $record;
                    }
                }
            }

            $recordFound = 'no';
            foreach ($arrayData as &$chk) {
                if (trim($chk['ContNumber']) == $prevcontno) {
                    $recordFound = 'yes';
                    break;
                }
            }
            unset($chk);

            if ($recordFound == 'no' && $prevcontno != '') {
                $restruc = DB::table("$brcode1.dbo.tSlBody")
                    ->where('ContractNumber', $prevcontno)->where('RefDate', '<=', $to)
                    ->where('RefNumber', 'NOT LIKE', '%Reinstate%')->orderByDesc('UniqueId')
                    ->select('RunBal')->first();

                if ($restruc) {
                    $record = [
                        "BrCode" => $brcode,
                        "BookCode" => $bookcode,
                        "ContNumber" => $contno,
                        "ContDate" => $contdate,
                        "Mi" => $mi,
                        "PayMode" => '',
                        "TrivCaBegBal" => 0,
                        "ReBegBal" => 0,
                        "AreaId" => $areaid,
                        "AreaName" => $areaname,
                        "ContYear" => $contyear,
                        "ContStatus" => CRM::PREFIX_REINSTATED_FROM . $prevcontno,
                    ];
                    $filledData[] = $record;
                    $tempArray[]  = $record;
                }
            }
        }

        return $filledData;
    }

    public function getCRJ(string $brcode, array $dates, array $arrayData): array
    {
        $util      = new UtilitiesCtrl();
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

        if (count($crj) <= 0) return $tempArray;

        foreach ($crj as $data1) {
            $discontno = trim($data1['contractnumber']);
            $BegBal = $TrivBegBal = 0;
            $recordFound = $util->hasValue($arrayData, "ContNumber", $discontno) ? "yes" : 'no';

            if ($recordFound == 'no') {
                $recall = CRM::where('BookCode', $brcode)
                    ->whereDate('DateFrom', $last_month)->where('CaBalAmt', '>', 0)->first();

                if ($recall) {
                    $recordFound = 'yes';
                    $AreaId   = trim($recall->AreaId);
                    $AreaName = trim($recall->AreaName);

                    if ($AreaId == "ORIG") {
                        $area     = CRMHelper::resolveArea($brcode, trim($recall->ContNumber));
                        $AreaId   = $area['areaid'];
                        $AreaName = $area['areaname'];
                    }

                    $record = array_merge(CRMHelper::templateData(), [
                        "BrCode"       => trim($recall->BrCode),
                        "BookCode"     => trim($recall->BookCode),
                        "ContNumber"   => trim($recall->ContNumber),
                        "ContDate"     => date("Y-m-d", strtotime($recall->ContDate)),
                        "Mi"           => floatval($recall->Mi),
                        "PayMode"      => trim($recall->PayMode),
                        "CaBegBal"     => floatval($recall->CaBalAmt),
                        "TrivCaBegBal" => floatval($recall->TrivCaBalAmt),
                        "EpiCaBegBal"  => floatval($recall->EpiCaBegBal),
                        "AreaId"       => $AreaId,
                        "AreaName"     => $AreaName,
                        "ContYear"     => intval($recall->Others),
                        "ContStatus"   => CRM::STATUS_RECALL,
                    ]);
                    $tempArray[] = $record;
                } else {
                    $recall = RecallContract::where('BrCode', $brcode)->where('ContNumber', $discontno)
                        ->whereBetween('RecallDate', [$date_from, $date_to])->first();

                    if ($recall) {
                        $crm = CRM::where('BookCode', $brcode)->where('ContNumber', $discontno)
                            ->whereDate('DateFrom', '<', $last_month)->where('CaBalAmt', '>', 0)
                            ->orderBy('DateFrom', 'DESC')->first();

                        if ($crm) {
                            $recordFound = 'yes';
                            $AreaId   = trim($crm->AreaId);
                            $AreaName = trim($crm->AreaName);

                            if ($AreaId == "ORIG") {
                                $orig     = CRMHelper::resolveArea($brcode, trim($crm->ContNumber));
                                $AreaId   = $orig['areaid'];
                                $AreaName = $orig['areaname'];
                            }

                            $record = array_merge(CRMHelper::templateData(), [
                                "BrCode"       => trim($crm->BrCode),
                                "BookCode"     => trim($crm->BookCode),
                                "ContNumber"   => trim($crm->ContNumber),
                                "ContDate"     => date("Y-m-d", strtotime($crm->ContDate)),
                                "Mi"           => floatval($crm->Mi),
                                "PayMode"      => trim($crm->PayMode),
                                "CaBegBal"     => floatval($crm->CaBalAmt),
                                "TrivCaBegBal" => floatval($crm->TrivCaBalAmt),
                                "EpiCaBegBal"  => floatval($crm->EpiCaBegBal),
                                "AreaId"       => $AreaId,
                                "AreaName"     => $AreaName,
                                "ContYear"     => intval($crm->Others),
                            ]);
                            $tempArray[] = $record;
                        }
                    } elseif ($BegBal != 0 && $recordFound == 'no') {
                        $crjhead = CRJHead::join('TFINANCE.dbo.fin_tbl_areagpr', 'TFINANCE.dbo.fin_tbl_areagpr.areaid', '=', 'fin_tbl_crjhead.areaid')
                            ->where('contractnumber', $discontno)->where('bookcode', $brcode)
                            ->whereBetween('ordate', [$date_from, $date_to])->where('orstatus', 'GOOD')
                            ->select('fin_tbl_crjhead.uid')->orderBy('fin_tbl_crjhead.uid')->first();

                        if ($crjhead) {
                            $crjlot = CRJLot::where('headuid', '=', $crjhead->uid)->first();
                            if ($crjlot) {
                                $recordFound = 'yes';
                                $crm = CRM::where('BookCode', $brcode)->where('ContNumber', '=', $discontno)
                                    ->whereDate('DateFrom', '<', $date_from)->orderBy('DateFrom', 'DESC')->first();

                                if ($crm) {
                                    $AreaId   = trim($crm->AreaId);
                                    $AreaName = trim($crm->AreaName);

                                    if ($AreaId == "ORIG") {
                                        $area     = CRMHelper::resolveArea($brcode, trim($crm->ContNumber));
                                        $AreaId   = $area['areaid'];
                                        $AreaName = $area['areaname'];
                                    }

                                    $record = array_merge(CRMHelper::templateData(), [
                                        "BrCode"     => trim($crm->BrCode),
                                        "BookCode"   => trim($crm->BookCode),
                                        "ContNumber" => trim($crm->ContNumber),
                                        "ContDate"   => date("Y-m-d", strtotime($crm->ContDate)),
                                        "Mi"         => floatval($crm->Mi),
                                        "PayMode"    => trim($crm->PayMode),
                                        "BegBal"     => floatval($crm->EndBal),
                                        "TrivBegBal" => floatval($crm->TrivEndBal),
                                        "EpiBegBal"  => floatval($crm->EpiEndBal),
                                        "AreaId"     => $AreaId,
                                        "AreaName"   => $AreaName,
                                        "ContYear"   => intval($crm->Others),
                                    ]);
                                    $tempArray[] = $record;
                                }
                            }
                        }
                    }
                }
            }

            // Payments (lot/epi)
            $lots = CRJLot::select('paytype', DB::raw('SUM(principal) as principal'))
                ->whereIn('headuid', function ($query) use ($discontno, $date_from, $date_to, $brcode) {
                    $query->select('fin_tbl_crjhead.uid')->from('fin_tbl_crjhead')
                        ->join('TFINANCE.dbo.fin_tbl_areagpr', function ($join) {
                            $join->on('fin_tbl_crjhead.areaid', '=', 'TFINANCE.dbo.fin_tbl_areagpr.areaid')
                                ->orOn('fin_tbl_crjhead.brcode', '=', 'TFINANCE.dbo.fin_tbl_areagpr.bookcode');
                        })
                        ->where('contractnumber', $discontno)->whereBetween('ordate', [$date_from, $date_to])
                        ->where('bookcode', $brcode)->where('orstatus', 'GOOD');
                })->groupBy('paytype')->get();

            if (count($lots) > 0) {
                foreach ($lots as $lot) {
                    $sjhead  = SJHead::where('contno', '=', $discontno)->first();
                    $epitag  = $sjhead ? intval($sjhead->epi) : 0;
                    $paytype = is_null($lot->paytype) ? "" : trim(strtolower($lot->paytype));
                    $prin    = is_null($lot->principal) ? 0 : round(floatval($lot->principal), 2);

                    if ($discontno != "" && $prin != 0) {
                        foreach ($tempArray as &$data2) {
                            if (trim($data2['ContNumber']) != $discontno) continue;

                            $crjcs   = CRMHelper::roundOffFloat($data2["CrjCs"]);
                            $crjdp   = CRMHelper::roundOffFloat($data2["CrjDp"]);
                            $crjfp   = CRMHelper::roundOffFloat($data2["CrjFp"]);
                            $crjinst = CRMHelper::roundOffFloat($data2["CrjInst"]);

                            if ($epitag == 0) {
                                if ($paytype == "cash")         $data2["CrjCs"]   = CRMHelper::roundSum($crjcs, $prin);
                                elseif ($paytype == "dp")       $data2["CrjDp"]   = CRMHelper::roundSum($crjdp, $prin);
                                elseif ($paytype == "fp")       $data2["CrjFp"]   = CRMHelper::roundSum($crjfp, $prin);
                                else                            $data2["CrjInst"] = CRMHelper::roundSum($crjinst, $prin);
                            } elseif ($epitag == 1) {
                                $data2["CrjCs"] = $data2["CrjDp"] = $data2["CrjFp"] = $data2["CrjInst"] = 0;
                                if ($paytype == "cash")         $data2["EpiCs"]   = CRMHelper::roundSum($crjcs, $prin);
                                elseif ($paytype == "dp")       $data2["EpiDp"]   = CRMHelper::roundSum($crjdp, $prin);
                                elseif ($paytype == "fp")       $data2["EpiFp"]   = CRMHelper::roundSum($crjfp, $prin);
                                else                            $data2["EpiInst"] = CRMHelper::roundSum($crjinst, $prin);
                            }
                            break;
                        }
                        unset($data2);
                    }
                }
            }

            // Payments (plan)
            $payments = CRJSundries::selectRaw('credit - debit AS payment, headuid')
                ->whereIn('headuid', function ($query) use ($brcode, $discontno, $date_from, $date_to) {
                    $query->select('fin_tbl_crjhead.uid')->from('fin_tbl_crjhead')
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
                    $prin    = is_null($data3->payment) ? 0 : round(floatval($data3->payment), 2);
                    $muid    = trim($data3->headuid);
                    $paytype = "fp";

                    if ($muid > 0) {
                        $type    = CRJLot::select('paytype')->where('headuid', '=', $muid)->first();
                        $paytype = is_null($type->paytype) ? "installment" : trim(strtolower($type->paytype));
                    }

                    if ($discontno != "" && $prin != 0) {
                        foreach ($tempArray as &$data4) {
                            if (trim($data4["ContNumber"]) != $discontno) continue;

                            $crjcs1   = CRMHelper::amountChecker($data4["TrivCs"] ?? null);
                            $crjdp1   = CRMHelper::amountChecker($data4["TrivDp"] ?? null);
                            $crjfp1   = CRMHelper::amountChecker($data4["TrivFp"] ?? null);
                            $crjinst1 = CRMHelper::amountChecker($data4["TrivInst"] ?? null);

                            if ($paytype == "cash")             $data4["TrivCs"]   = round($crjcs1 + $prin, 2);
                            elseif ($paytype == "dp")           $data4["TrivDp"]   = round($crjdp1 + $prin, 2);
                            elseif ($paytype == "fp")           $data4["TrivFp"]   = round($crjfp1 + $prin, 2);
                            else                                $data4["TrivInst"] = round($crjinst1 + $prin, 2);
                            break;
                        }
                        unset($data4);
                    }
                }
            }
        }

        return $tempArray;
    }

    public function checkDM(string $brcode, array $dates, array $array): array
    {
        ["date_from" => $date_from, "date_to" => $date_to] = $dates;
        $newarry = $array;

        $dm = DMLot::selectRaw("RTRIM(contractnumber) as contractnumber, RTRIM(dmnumber) as dmnumber, COALESCE(CAST(lot as float), 0) as lot, COALESCE(CAST(trivplan as float), 0) as trivplan")
            ->where("bookcode", $brcode)
            ->where(function ($query) {
                $query->whereNot("lot", 0)->orWhereNot("trivplan", 0);
            })
            ->where(function ($query) {
                $query->whereNot("contractnumber", "")->orWhereNotNull("contractnumber");
            })
            ->whereBetween("dmdate", [$date_from, $date_to])
            ->orderBy("contractnumber")
            ->get();

        if (count($dm) <= 0) return $newarry;

        foreach ($dm as $obj) {
            $contractnumber = $obj->contractnumber;
            $dmnumber       = $obj->dmnumber ?? "";
            $lotadj         = $obj->lot;
            $trivplanadj    = $obj->trivplan;

            foreach ($newarry as &$arr) {
                if ($arr["ContNumber"] != $contractnumber) continue;
                $adj1 = round(floatval($arr["AdjEntry"]), 2);
                $adj2 = round(floatval($arr["TrivAdj"]), 2);

                $arr["ContStatus"] = trim($arr["ContStatus"] . CRM::SUFFIX_DM . $dmnumber);
                $arr["AdjEntry"]   = round(floatval($adj1 + $lotadj), 2);
                $arr["TrivAdj"]    = round(floatval($adj2 + $trivplanadj), 2);
                break;
            }
            unset($arr);
        }

        return $newarry;
    }

    public function checkOtherAdjustment(string $brcode, array $dates, array $array): array
    {
        ["date_from" => $date_from, "date_to" => $date_to, "yearmonth" => $yearmonth] = $dates;
        $newarray   = $array;
        $connection = $brcode == "018" ? "IARS" : "IARS_" . $brcode;

        $recall  = RecallContract::select("ContNumber")->where("BrCode", $brcode)->whereBetween("RecallDate", [$date_from, $date_to]);
        $cancel  = CancelContract::select("contractnumber")->whereBetween("cancelDate", [$date_from, $date_to]);
        $dmlot   = DMLot::select("contractnumber")->where("BrCode", $brcode)->whereBetween("dmdate", [$date_from, $date_to]);
        $slbody  = DB::table("$connection.dbo.tSlBody")->select("RefNumber")->whereBetween("RefDate", [$date_from, $date_to]);

        $jvdvar = JVDvAr::selectRaw("RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) as jv, RTRIM(acctcode) as acctcode, COALESCE(CAST(credit-debit as float), 0) as adjamount")
            ->where("brcode", $brcode)
            ->where(DB::raw("left(jvnumber, 7)"), $yearmonth)
            ->where(function ($query) {
                $query->whereNot("contractnumber", "")->orWhereNotNull("contractnumber");
            })
            ->whereNotIN("jvnumber", $slbody)
            ->whereNotIN("contractnumber", $recall)
            ->whereNotIN("contractnumber", $cancel)
            ->whereNotIN("contractnumber", $dmlot)
            ->get();

        if (count($jvdvar) <= 0) return $array;

        foreach ($jvdvar as $dv) {
            $contractnumber = $dv->contractnumber;
            $jvnumber       = $dv->jv ?? "";
            $acctcode       = $dv->acctcode ?? "";
            $adjamount      = $dv->adjamount;
            $xadjamount     = $adjamount;

            foreach ($newarray as &$obj) {
                if ($obj["ContNumber"] != $contractnumber) continue;

                $RecallBegBal     = round(floatval($obj["CaBegBal"]), 2);
                $RecallTrivBegBal = round(floatval($obj["TrivCaBegBal"]), 2);
                $RecallEpiBegBal  = round(floatval($obj["EpiCaBegBal"]), 2);
                $adj1  = round(floatval($obj["JV"]), 2);
                $adj2  = round(floatval($obj["TrivJV"]), 2);
                $adj3  = round(floatval($obj["EpiJV"]), 2);
                $adj1a = round(floatval($obj["AdjEntry"]), 2);
                $adj2a = round(floatval($obj["TrivAdj"]), 2);
                $adj3a = round(floatval($obj["EpiAdj"]), 2);

                $obj["ContStatus"] = $obj["ContStatus"] . CRM::SUFFIX_JV . $jvnumber;

                if ($acctcode == '100 200-01' || $acctcode == '100 200-04' || $acctcode == '100 200-05') {
                    if ($RecallBegBal > 0) {
                        $xadjamount = $adjamount < 0 ? $xadjamount *= -1 : $xadjamount;
                        $adjamount  = $RecallBegBal == $xadjamount ? 0 : $adjamount;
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
                        $adjamount  = $RecallTrivBegBal == $xadjamount ? 0 : $adjamount;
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
                        $adjamount  = $RecallEpiBegBal == $xadjamount ? 0 : $adjamount;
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
            unset($obj);
        }

        return $newarray;
    }

    public function getAdjustmentPlan(string $brcode, array $dates, array $array): array
    {
        DB::connection("tfinance")->beginTransaction();
        try {
            $newarray = $array;
            ["date_from" => $date_from, "date_to" => $date_to] = $dates;

            $adjustments = JVSundries::whereBetween("bookdate", [$date_from, $date_to])
                ->selectRaw("RTRIM(brcode) as brcode, RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) AS jv, COALESCE(CAST(credit as float), 0) as credit, COALESCE(CAST(debit as float), 0) as debit")
                ->whereIN("acctcode", ["100 200-02", "100 200-03", "100 200-06"])
                ->orderBy("contractnumber")
                ->get();

            foreach ($adjustments as $adjustment) {
                $disbrcode      = $adjustment->brcode;
                $contractnumber = $adjustment->contractnumber ?? "";
                $jvnumber       = $adjustment->jvnumber ?? "";
                $credit         = $adjustment->credit;
                $debit          = $credit != 0 ? $adjustment->credit : $adjustment->debit;

                if ($contractnumber == "" && $debit == "") continue;

                $found = false;
                foreach ($newarray as &$arr) {
                    if ($arr["ContNumber"] != $contractnumber) continue;
                    $trivadj         = $arr["TrivAdj"] == 0 ? round(floatval($arr["TrivAdj"])) : 0;
                    $arr["TrivAdj"]  = round(floatval($trivadj + $debit), 2);
                    $found           = true;
                    break;
                }
                unset($arr);
                if ($found) continue;

                $crm = CRMHelper::findPreviousCRM($brcode, $contractnumber, $date_from);
                if (!$crm) break;

                $newarray[] = [
                    "BrCode"       => $disbrcode,
                    "BookCode"     => $crm->BookCode,
                    "ContNumber"   => $contractnumber,
                    "ContDate"     => $crm->ContDate,
                    "Mi"           => $crm->Mi,
                    "PayMode"      => $crm->PayMode,
                    "TrivCaBegBal" => $crm->TrivEndBal,
                    "TrivAdj"      => $debit,
                    "AreaId"       => $crm->AreaId,
                    "AreaName"     => $crm->AreaName,
                    "ContYear"     => $crm->Others,
                    "ContStatus"   => CRM::SUFFIX_JV_STANDALONE . $jvnumber,
                ];
            }

            DB::connection("tfinance")->commit();
            return $newarray;
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            throw $e;
        }
    }

    public function getAdjustmentLot(string $brcode, array $dates, array $array): array
    {
        DB::connection("tfinance")->beginTransaction();
        try {
            $newarray = $array;
            ["date_from" => $date_from, "date_to" => $date_to] = $dates;

            $adjustments = JVLot::where("brcode", $brcode)->whereBetween("bookdate", [$date_from, $date_to])
                ->selectRaw("RTRIM(brcode) as brcode, RTRIM(contractnumber) as contractnumber, SUBSTRING(jvnumber, 9, 4) AS jv, RTRIM(principal) as principal")
                ->whereNot("principal", 0)
                ->orderBy("contractnumber")
                ->get();

            foreach ($adjustments as $adjustment) {
                $disbrcode      = $adjustment->brcode ?? "";
                $contractnumber = $adjustment->contractnumber ?? "";
                $jvnumber       = $adjustment->jvnumber ?? "";
                $principal      = $adjustment->principal ?? "";

                if ($contractnumber == "" && $principal == "") continue;

                $found = false;
                foreach ($newarray as &$arr) {
                    if ($arr["ContNumber"] != $contractnumber) continue;
                    $adjentry       = $arr["AdjEntry"] == 0 ? round(floatval($arr["AdjEntry"])) : 0;
                    $arr["AdjEntry"] = round(floatval($adjentry + $principal), 2);
                    $found          = true;
                    break;
                }
                unset($arr);
                if ($found) continue;
                if ($disbrcode == "") continue;

                $crm = CRMHelper::findPreviousCRM($disbrcode, $contractnumber, $date_from);
                if (!$crm) continue;

                $AreaId   = $crm->AreaId;
                $AreaName = $crm->AreaName;

                if ($AreaId == "ORIG") {
                    $sllots   = CRMHelper::resolveArea($brcode, $contractnumber);
                    $AreaId   = $sllots['areaid']   ?: $AreaId;
                    $AreaName = $sllots['areaname'] ?: $AreaName;
                }

                $newarray[] = [
                    "BrCode"     => $disbrcode,
                    "BookCode"   => $crm->BookCode,
                    "ContNumber" => $contractnumber,
                    "ContDate"   => $crm->ContDate,
                    "Mi"         => $crm->Mi,
                    "PayMode"    => $crm->PayMode,
                    "CaBegBal"   => $crm->EndBal,
                    "AdjEntry"   => $principal,
                    "AreaId"     => $AreaId,
                    "AreaName"   => $AreaName,
                    "ContYear"   => $crm->Others,
                    "ContStatus" => CRM::SUFFIX_JV_STANDALONE . $jvnumber,
                ];
            }

            DB::connection("tfinance")->commit();
            return $newarray;
        } catch (\Exception $e) {
            DB::connection("tfinance")->rollBack();
            throw $e;
        }
    }

    public function compareCrmCrj(string $brcode, array $dates): array|\Illuminate\Database\Eloquent\Collection
    {
        $crj = CRJHead::leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', '=', 'fin_tbl_crjlot.headuid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$dates["from"], $dates["to"]])
            ->where('fin_tbl_crjhead.orstatus', 'good');

        if ((clone $crj)->count() == 0) return [];

        $cash        = (clone $crj)->where('fin_tbl_crjlot.paytype', 'cash')->sum("fin_tbl_crjlot.principal");
        $fp          = (clone $crj)->where('fin_tbl_crjlot.paytype', 'fp')->sum("fin_tbl_crjlot.principal");
        $dp          = (clone $crj)->where('fin_tbl_crjlot.paytype', 'dp')->sum("fin_tbl_crjlot.principal");
        $installment = (clone $crj)->where('fin_tbl_crjlot.paytype', 'installment')->sum("fin_tbl_crjlot.principal");

        $tcrm = CRM::where("BookCode", $brcode)->whereBetween('DateFrom', [$dates["from"], $dates["to"]])->sum(DB::raw("CrjCs+CrjDp+CrjFp+CrjInst"));
        $tcrj = $cash + $fp + $dp + $installment;

        if ($tcrm == $tcrj) return [];

        $subquery = CRM::select("ContNumber")->where("brcode", $brcode)->whereBetween("DateFrom", [$dates["from"], $dates["to"]]);

        return CRJHead::select(DB::raw("DISTINCT contractnumber"))
            ->where("brcode", $brcode)->whereNot("contractnumber", "")
            ->whereBetween("ordate", [$dates["from"], $dates["to"]])->where("orstatus", "good")
            ->whereIN("contractnumber", $subquery)->get();
    }
}
