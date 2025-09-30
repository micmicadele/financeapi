<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\DBConfigCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CancelContract;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CashReceiptsJournalCtrl extends Controller
{
    private DBConfigCtrl $db_conn;
    private CashReceiptsJournalHelpers $helpers;

    public function __construct()
    {
        $this->helpers = new CashReceiptsJournalHelpers();
        $this->db_conn = new DBConfigCtrl();
    }

    //-- Check if previous data are posted
    private function checkIfPosted($details)
    {
        $selectedDate = new DateHelperCtrl();

        // COMMENT BECAUSE CRJ CAN BE EXTRACTED BY SPECIFIC DAY
        // $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $crjhead = CRJHead::where('brcode', $details->brcode)
            ->whereBetween('ordate', [$details->prevdate1, $details->prevdate2])
            ->where('posted', 0)
            ->first();

        if ($crjhead) {
            return response()->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
        }

        $is_posted = CRJHead::where('brcode', $details->brcode)
            ->whereBetween('ordate', [$details->start_period, $details->end_period])
            ->where('posted', 0)
            ->first();

        if ($is_posted) {
            return response()->json(['message' => "NOTICE: Record already posted"], 400);
        }
    }

    //-- gathering of data
    public function getAllData($brcode, $start_period, $end_period)
    {
        // TODO: CHANGE GET TO POST METHOD LATER
        set_time_limit(0);

        $selectedDate = new DateHelperCtrl();

        // COMMENT FOR THE REASON OF CRJ COULD SELECT SPECIFIC DAY
        // $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $date1 = date("m/d/Y H:i", strtotime($start_period . " 0:00"));
        $date2 = date("m/d/Y H:i", strtotime($end_period . " 23:59"));

        $date11 = $start_period;
        $date21 = $end_period;

        $prevdate1 = date("Y-m-d", strtotime(date("Y", strtotime($date1)) . "-" . date("m", strtotime($date1)) . "-1"));
        $prevdate1 = date('Y-m-d', strtotime('-1 month', strtotime($prevdate1)));
        $prevdate2 = date('Y-m-t', strtotime('-1 month', strtotime($prevdate1)));

        // $brcode = $request->brcode;

        $ordate1 = [$date1, $date2];
        $ordate2 = [$date11, $date21];

        $arr = [];

        $details = (object) [
            'brcode' => $brcode,
            'start_period' => $start_period,
            'end_period' => $end_period,
            'prevdate1' => $prevdate1,
            'prevdate2' => $prevdate2,
        ];

        //-- Check if previous data are posted
        $this->checkIfPosted($details);

        //-- Begin
        $db = "IARS";
        if ($brcode == "001") {
            return response()->json(['message' => "ERROR: Head Office?"], 400);
        }
        if ($brcode != "018") $db = "IARS_" . $brcode;

        // TEMP
        $crj_head = [];
        $crj_lots = [];
        $crj_sundries = [];
        $crj_lots_details = [];
        $cancel_contracts = [];

        try {

            DB::beginTransaction();

            // ! Review Delete everything?
            //-- Remove everything
            $rsdel = CRJHead::where('brcode', $brcode)
                ->whereBetween('ordate', $ordate2)
                ->get();

            foreach ($rsdel as $del) {
                $del_orsrc = $del["orsource"];
                $del_ornum = $del["ornumber"];
                $del_uid = intval($del["uid"]);

                CRJHead::where('brcode', $brcode)->where('uid', $del_uid)->delete();
                CRJLot::where('brcode', $brcode)->where('headuid', $del_uid)->delete();
                CRJLotDetail::where('brcode', $brcode)->where('headuid', $del_uid)->delete();
                CRJSundries::where('brcode', $brcode)->where('headuid', $del_uid)->delete();
            }

            //-- Cash accounts
            $rsca = DB::table($db . '.dbo.tCashAccounts')
                ->whereRaw("LEFT(acctcode, 7) = '100 100'")
                ->where('brcode', $brcode)
                ->select('acctcode')
                ->orderBy('acctcode')
                ->get();

            //$sql = "SELECT * FROM tormast WHERE brcode='$brcode' AND ordate BETWEEN '$date1' AND '$date2' AND posted=0 AND cancelled=0";
            $rs = DB::table($db . '.dbo.tOrMast')
                ->leftJoin($db . '.dbo.tOrDetail', 'tOrMast.UniqueId', '=', 'tOrDetail.headuid')
                ->where('tOrMast.brcode', $brcode)
                ->whereBetween('tOrMast.ordate', $ordate1)
                ->where('tOrMast.posted', 0)
                ->where('tOrMast.cancelled', 0)
                ->get();

            if (count($rs) > 0) {
                return response()->json(['message' => "NOTICE: There are unposted ORs!"], 400);
            }

            $rs = DB::table($db . '.dbo.tOrMast')
                ->select('uniqueid', 'recfromname', 'orsource', 'ornumber', 'ordate', 'refdoc', 'refnumber', 'checknumber', 'bankname', 'amount', 'chkamount', 'cardamount')
                ->selectRaw('COALESCE(cancelled, 0) AS cancelled, vat')
                ->where('brcode', $brcode)
                ->whereBetween('ordate', $ordate1)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->orderBy('ordate')
                ->get();

            foreach ($rs as $row) {
                $unikid = intval($row->uniqueid);
                $payee = str_replace("'", "`", ($row->recfromname));
                $orsource = trim($row->orsource);
                $ornumber = trim($row->ornumber);
                $ordate = $row->ordate;
                $refdoc = intval($row->refdoc);
                $refnum = strtoupper(trim($row->refnumber));
                $cash1 = round(floatval($row->amount), 2);
                $checkamt = round(floatval($row->chkamount), 2);
                $cardamt = round(floatval($row->cardamount), 2);
                $cancel = intval($row->cancelled);
                $vatrate = floatval($row->vat);
                $vatable = 0;
                $netvat = 0;
                $vatincome = 0;
                $vatamt = 0;
                $totalamt = $cash1 + $checkamt + $cardamt;
                $contnum = "";
                $contyear = 1976;
                $trivtype = "";
                $totalcr = 0;

                if ($vatrate >= 1) $vatrate = 0.12;
                if ($cancel == 1) $orstatus = "CANCELLED";
                else $orstatus = "GOOD";
                $arrfoundCashAccount = [];

                //-- Cash
                $rscash = DB::table($db . '.dbo.tOrDetail')
                    ->select('glcode', 'glname', 'debit')
                    ->where('headuid', $unikid)
                    ->get();

                foreach ($rscash as $cash) {
                    $glcode = trim($cash->glcode);
                    $glname = strtoupper(str_replace("Ñ", "N", trim($cash->glname)));
                    $gldebit = round(floatval($cash->debit), 2);

                    foreach ($rsca as $ca) {

                        if (substr(trim($ca->acctcode), 0, 8) == "100 1000") continue;

                        if (strtoupper(trim($ca->acctcode)) == $glcode) {
                            $arrfoundCashAccount[] = [
                                "cashcode"  => $glcode,
                                "cashname"  => $glname,
                                "cashamt"   => $gldebit
                            ];
                            break;
                        }
                    }
                }

                //-- Total credit
                $rstotal = DB::table($db . '.dbo.tOrDetail')
                    ->selectRaw('SUM(credit) As totalcr')
                    ->where('headuid', $unikid)
                    ->first();

                $totalcr = is_null($rstotal->totalcr) ? 0 :
                    round(floatval($rstotal->totalcr), 2);

                $comprefnum = "";

                if ($refdoc == 3) $comprefnum = 'tPNPA.OPNumber';
                if ($refdoc == 4)  $comprefnum = 'tPNPA.ContractNumber';

                if ($comprefnum != "") {
                    $rs1 = DB::table($db . '.dbo.tPNPA')
                        ->leftJoin($db . '.dbo.tTrivPlan', 'tPNPA.ContractNumber', '=', 'tTrivPlan.ContractNumber')
                        ->where('tPNPA.BrCode', $brcode)
                        ->where($comprefnum, $refnum)
                        ->first();

                    if ($rs1) {
                        $contnum = strtoupper(trim($rs1->ContractNumber));
                        $contyear = intval($rs1->ContractYear);
                        $trivtype = is_null($rs1->TrivType) ? "" : strtoupper(trim($rs1->TrivType));
                    }
                }

                //---update 01312019
                $crjheadareaid = "";
                $uidcontnum = "";

                if ($refdoc == 4) {
                    $uidcontnum = $refnum;

                    // orig code
                    // $sql = "SELECT TOP 1 areaid FROM lbBranchLotArea LEFT JOIN tSlLots ON AreaName=LotArea WHERE ContractNumber='$uidcontnum'";
                    $rsareaidhead = DB::table($db . '.dbo.tLots')
                        ->where('ContractNumber', $uidcontnum)
                        ->select('areaid')
                        ->first();

                    $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';

                    if ($crjheadareaid == "") {
                        $rsareaidhead = DB::table($db . '.dbo.tLots')
                            ->where('ContractNumber', $uidcontnum)
                            ->select('areaid')
                            ->first();

                        $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';
                    }
                } else if ($refdoc == 1) {
                    $uidcontnum = $refnum;

                    $rsareaidhead = DB::table($db . '.dbo.tLots')
                        ->leftJoin($db . '.dbo.tLotResBody', 'tLots.lotid', '=', 'tLotResBody.lotid')
                        ->where('tLotResBody.reservecode', $uidcontnum)
                        ->select('tLots.areaid')
                        ->first();

                    $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';
                } else if ($refdoc == 3) {
                    $uidcontnum = $contnum;

                    $rsareaidhead = DB::table($db . '.dbo.tLots')
                        ->where('ContractNumber', $uidcontnum)
                        ->select('areaid')
                        ->first();

                    $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';

                    if ($crjheadareaid == "") {
                        $rsareaidhead = DB::table($db . '.dbo.tLots')
                            ->where('ContractNumber', $uidcontnum)
                            ->select('areaid')
                            ->first();

                        $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';
                    }
                } else if ($refdoc == 7 && strlen(trim($refnum)) > 10) {
                    $uidcontnum = $refnum;

                    $rsareaidhead = DB::table($db . '.dbo.tLots')
                        ->where('ContractNumber', $uidcontnum)
                        ->select('areaid')
                        ->first();

                    $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';

                    if ($crjheadareaid == "") {
                        $rsareaidhead = DB::table($db . '.dbo.tLots')
                            ->where('ContractNumber', $uidcontnum)
                            ->select('areaid')
                            ->first();

                        $crjheadareaid = $rsareaidhead && isset($rsareaidhead->areaid) ? trim($rsareaidhead->areaid) : '';
                    }
                }

                //-- CRJ Head
                if ($brcode == '021') {
                    //-- Move all collectors collection to office collection
                    if ($orsource == "806") $tmporsource = "021";
                    else if ($orsource == "807") $tmporsource = "021";
                    else if ($orsource == "808") $tmporsource = "021";
                    else if ($orsource == "809") $tmporsource = "021";
                    else if ($orsource == "810") $tmporsource = "021";
                    else if ($orsource == "811") $tmporsource = "021";
                    else if ($orsource == "021-1") $tmporsource = "021";
                    else $tmporsource = $orsource;
                } else $tmporsource = $orsource;

                $data = (array) [
                    'brcode' => $brcode,
                    'orsource' => $tmporsource,
                    'ornumber' => $ornumber,
                    'ordate' => $ordate,
                    'contractnumber' => $contnum,
                    'payee' => trim($payee),
                    'amount' => $totalamt,
                    'cash' => $cash1,
                    'card' => $cardamt,
                    'chk' => $checkamt,
                    'orstatus' => $orstatus,
                    'netvat' => 0,
                    'vat' => 0,
                    'vatincome' => 0,
                    'vatrate' => 0,
                    'origsource' => $orsource,
                    'areaid' => $crjheadareaid
                ];

                array_push($crj_head, $data);
                CRJHead::create($data);

                if ($cancel == 1) continue;

                $myuid = 0;

                $oruid = CRJHead::select('uid')
                    ->whereBetween('ordate', [$date1, $date2])
                    ->where('orsource', $tmporsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->orderByDesc('uid')
                    ->first();

                if ($oruid) $myuid = $oruid->uid;

                if ($contnum != "") {
                    //-- Gather data from ledger
                    //-- Lots under this account
                    $rslots = DB::table("$db.dbo.tSlLots")
                        ->select(
                            'tab1.areaid',
                            'tab1.areaname',
                            'tab1.lotid',
                            'tab1.lotprice',
                            'tab1.totalprice'
                        )
                        ->leftJoin(
                            DB::raw("(
                                SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice
                                FROM {$db}.dbo.tPNPA
                                LEFT JOIN (
                                    SELECT tLotBuyBody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice
                                    FROM {$db}.dbo.tLotBuyBody
                                    LEFT JOIN (
                                        SELECT tLots.*, areaname
                                        FROM {$db}.dbo.tLots
                                        LEFT JOIN {$db}.dbo.lbBranchLotArea ON tLots.areaid = lbBranchLotArea.areaid
                                    ) AS tbl2 ON tLotBuyBody.lotid = tbl2.lotid
                                ) AS tbl1 ON tPNPA.buyerscode = tbl1.buyerscode
                                WHERE contractnumber = '{$contnum}'
                            ) AS tab1"),
                            'tSlLots.contractnumber',
                            '=',
                            'tab1.contractnumber'
                        )
                        ->where('tSlLots.contractnumber', $contnum)
                        ->where('tSlLots.brcode', $brcode)
                        ->distinct()
                        ->get();

                    if ($rslots[0]->lotprice == 0) {
                        // old code - krbs
                        // $sql = "SELECT DISTINCT tab1.areaid, tab1.areaname, tab1.lotid, tab1.contractprice as lotprice, tab1.contractprice as totalprice FROM tsllots LEFT JOIN (SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice, contractprice FROM tpnpa LEFT JOIN (SELECT tlotbuybody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice FROM tlotbuybody LEFT JOIN (SELECT tlots.*, areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tbl2 ON tlotbuybody.lotid=tbl2.lotid) As tbl1 ON tpnpa.buyerscode=tbl1.buyerscode WHERE contractnumber='$contnum') As tab1 ON tsllots.contractnumber=tab1.contractnumber WHERE tsllots.brcode='$brcode' AND tsllots.contractnumber='$contnum'";

                        //-- 04072025 revise query; error index corruption
                        $rslots = DB::table("{$db}.dbo.tSlLots")
                            ->select(
                                'tLots.areaid',
                                'lbBranchLotArea.areaname',
                                'tLotBuyBody.lotid',
                                DB::raw('MAX(tPNPA.contractprice) as lotprice'),
                                DB::raw('MAX(tPNPA.contractprice) as totalprice')
                            )
                            ->join("{$db}.dbo.tPNPA", 'tSlLots.contractnumber', '=', 'tPNPA.contractnumber')
                            ->join("{$db}.dbo.tLotBuyBody", 'tPNPA.buyerscode', '=', 'tLotBuyBody.buyerscode')
                            ->join("{$db}.dbo.tLots", 'tLotBuyBody.lotid', '=', 'tLots.lotid')
                            ->join("{$db}.dbo.lbBranchLotArea", 'lbBranchiLotArea.AreaId', '=', 'tLots.AreaId')
                            ->where('tSlLots.contractnumber', $contnum)
                            ->where('tSlLots.brcode', $brcode)
                            ->groupBy(
                                'tLots.areaid',
                                'lbBranchLotArea.areaname',
                                'tLotBuyBody.lotid'
                            )
                            ->distinct()
                            ->get();
                    }

                    //-- Ledger details
                    $rs1 = DB::table($db . '.dbo.tSlBody')
                        ->select('cashinbank', 'mimonth', 'contreclot', 'contrecplan', 'intinclot', 'intincplan', 'acctcode', 'debit', 'credit', 'insuranceprem')
                        ->whereIn('refdoc', ['OR', 'SM', 'BC', 'CSBI', 'BOC'])
                        ->where('contractnumber', '=', $contnum)
                        ->where('refnumber', '=', $ornumber)
                        ->where('brcode', '=', $brcode)
                        ->first();

                    if ($rs1) {
                        $cib = 0;
                        $insurance = 0;
                        $plan1 = 0;
                        $plan2 = 0;
                        $debit = 0;
                        $credit = 0;

                        $dp1 = 0;
                        $dp2 = 0;
                        $fp1 = 0;
                        $fp2 = 0;
                        $ins1 = 0;
                        $ins2 = 0;
                        $cash1 = 0;
                        $cash2 = 0;

                        $arr_cib = explode("\r", $rs1->cashinbank); //-- dr
                        $arr_month = explode("\r", $rs1->mimonth); //-- cr
                        $arr_principal = explode("\r", $rs1->contreclot); //-- cr
                        $arr_interest = explode("\r", $rs1->intinclot); //-- cr
                        $arr_plan1 =  explode("\r", $rs1->contrecplan); //-- cr
                        $arr_plan2 =  explode("\r", $rs1->intincplan); //-- cr
                        $arr_acctcode =  explode("\r", $rs1->acctcode);
                        $arr_debit =  explode("\r", $rs1->debit);
                        $arr_credit =  explode("\r", $rs1->credit);
                        $arr_insurance =  explode("\r", $rs1->insuranceprem); //-- cr

                        foreach ($arr_cib as $item) $cib += round(floatval(str_replace(",", "", $item)), 2);
                        foreach ($arr_insurance as $item) $insurance += round(floatval(str_replace(",", "", $item)), 2);
                        foreach ($arr_plan1 as $item) $plan1 += round(floatval(str_replace(",", "", $item)), 2);
                        foreach ($arr_plan2 as $item) $plan2 += round(floatval(str_replace(",", "", $item)), 2);

                        if (trim($rs1->mimonth) != "") {
                            for ($i = 0; $i < count($arr_month); $i++) {
                                $type = strtoupper(trim(str_replace("[", "", str_replace("]", "", $arr_month[$i]))));
                                if ($type == "FP" || $type == "FULLPAYMENT") {
                                    $fp1 += round(floatval(str_replace(",", "", (!isset($arr_principal[$i]) ? 0 : $arr_principal[$i]))), 2);
                                    $fp2 += round(floatval(str_replace(",", "", (!isset($arr_interest[$i]) ? 0 : $arr_interest[$i]))), 2);
                                } else if ($type == "AT NEED" || $type == "AT-NEED") {
                                    $cash1 += round(floatval(str_replace(",", "", (!isset($arr_principal[$i]) ? 0 : $arr_principal[$i]))), 2);
                                    $cash2 += round(floatval(str_replace(",", "", (!isset($arr_interest[$i]) ? 0 : $arr_interest[$i]))), 2);
                                } else if ($type == "DP" || $type == "DOWNPAYMENT") {
                                    $dp1 += round(floatval(str_replace(",", "", (!isset($arr_principal[$i]) ? 0 : $arr_principal[$i]))), 2);
                                    $dp2 += round(floatval(str_replace(",", "", (!isset($arr_interest[$i]) ? 0 : $arr_interest[$i]))), 2);
                                } else if ($type == "CASH") {
                                    $cash1 += round(floatval(str_replace(",", "", (!isset($arr_principal[$i]) ? 0 : $arr_principal[$i]))), 2);
                                    $cash2 += round(floatval(str_replace(",", "", (!isset($arr_interest[$i]) ? 0 : $arr_interest[$i]))), 2);
                                } else {
                                    $lef3 = substr($type, 0, 3);
                                    if ($lef3 == "JAN" || $lef3 == "FEB" || $lef3 == "MAR" || $lef3 == "APR" || $lef3 == "MAY" || $lef3 == "JUN" || $lef3 == "JUL" || $lef3 == "AUG" || $lef3 == "SEP" || $lef3 == "OCT" || $lef3 == "NOV" || $lef3 == "DEC") {
                                        $ins1 += round(floatval(str_replace(",", "", (!isset($arr_principal[$i]) ? 0 : $arr_principal[$i]))), 2);
                                        $ins2 += round(floatval(str_replace(",", "", (!isset($arr_interest[$i]) ? 0 : $arr_interest[$i]))), 2);
                                    }
                                }
                            }

                            //-- CRJ Lot
                            if ($fp1 != 0 || $fp2 != 0) {
                                $lotcount = 0;
                                $contractprice = 0;
                                $breakdown1 = $fp1;
                                $breakdown2 = $fp2;
                                $charfp = "fp";
                                $disopno = "";

                                //-- Cash ?
                                $rschkme = DB::table($db . '.dbo.tPNPA')
                                    ->select('saleid', 'tPNPA.OPNumber')
                                    ->leftJoin($db . '.dbo.tOrderPayment', 'tPNPA.OPNumber', '=', 'tOrderPayment.OPNumber')
                                    ->where('tPNPA.brcode', $brcode)
                                    ->where('tPNPA.contractnumber', $contnum)
                                    ->get();

                                if (intval($rschkme->saleid) == 1) {
                                    $charfp = "cash";
                                    $disopno = $rschkme->OPNumber;
                                }

                                if ($disopno != "") {
                                    $rschkme = DB::table($db . '.dbo.tCashSales')
                                        ->where('brcode', $brcode)
                                        ->where('OPNumber', $disopno)
                                        ->first();

                                    if ($rschkme->count() > 0) $charfp = "cash";

                                    $rschkme = DB::table($db . '.dbo.tATNeed')
                                        ->where('brcode', $brcode)
                                        ->where('OPNumber', $disopno)
                                        ->first();

                                    if ($rschkme->count() > 0) $charfp = "cash";
                                }

                                $vatable += $fp1 + $fp2;

                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'paytype' => $charfp,
                                    'principal' => $fp1,
                                    'interest' => $fp2,
                                    'headuid' => $myuid,
                                ];

                                array_push($crj_lots, $data);
                                CRJLot::create($data);

                                //-- CRJ Lot detail
                                foreach ($rslots as $lot) {
                                    $lotcount++;
                                    // TODO: ISSUE #2
                                    $contractprice += round(floatval($lot["totalprice"]), 2);
                                }

                                foreach ($rslots as $lot) {
                                    $lotid = $lot["lotid"];
                                    $areaid = $lot["areaid"];
                                    $areaname = ($lot["areaname"]);
                                    $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                    $lotprice = round(floatval($lot["lotprice"]), 2);
                                    // TODO: ISSUE #2
                                    $totallotprice = round(floatval($lot["totalprice"]), 2);

                                    $rate = round($totallotprice / $contractprice, 4);
                                    $share1 = round($fp1 * $rate, 2);
                                    $share2 = round($fp2 * $rate, 2);

                                    if ($totallotprice == 0) {
                                        $share1 = round($fp1 / $lotcount, 2);
                                        $share2 = round($fp2 / $lotcount, 2);
                                    }

                                    $breakdown1 -= $share1;
                                    $breakdown2 -= $share2;

                                    if ($breakdown1 <= 100) {
                                        $share1 += $breakdown1;
                                        $breakdown1 = 0;
                                    }
                                    if ($breakdown2 <= 100) {
                                        $share2 += $breakdown2;
                                        $breakdown2 = 0;
                                    }
                                    return " cn1";
                                    if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr[] = "CN " . $contnum;
                                    if (is_nan($share1) == 1) $share1 = 0;
                                    if (is_nan($share2) == 1) $share2 = 0;

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $lotid,
                                        'areaid' => $areaid,
                                        'areaname' => $areaname,
                                        'lotprice' => $lotprice,
                                        'totalprice' => $totallotprice,
                                        'paytype' => $charfp,
                                        'principal' => $share1,
                                        'interest' => $share2,
                                        'contractnumber' => $contnum,
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                    ];

                                    array_push($crj_lots_, $data);
                                    CRJLotDetail::create($data);
                                }
                            }

                            if ($dp1 != 0 || $dp2 != 0) {
                                $lotcount = 0;
                                $contractprice = 0;
                                $breakdown1 = $dp1;
                                $breakdown2 = $dp2;
                                //-- CRJ Lot
                                $vatable += $dp1 + $dp2;

                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'paytype' => 'dp',
                                    'principal' => $dp1,
                                    'interest' => $dp2,
                                    'headuid' => $myuid,
                                ];

                                array_push($crj_lots, $data);
                                CRJLot::create($data);

                                //-- CRJ Lot detail
                                foreach ($rslots as $lot) {
                                    $lotcount++;
                                    $contractprice += round(floatval($lot["totalprice"]), 2);
                                }

                                foreach ($rslots as $lot) {
                                    $lotid = $lot["lotid"];
                                    $areaid = $lot["areaid"];
                                    $areaname = ($lot["areaname"]);
                                    $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                    $lotprice = round(floatval($lot["lotprice"]), 2);
                                    $totallotprice = round(floatval($lot["totalprice"]), 2);
                                    $rate = round($totallotprice / $contractprice, 4);
                                    $share1 = round($dp1 * $rate, 2);
                                    $share2 = round($dp2 * $rate, 2);

                                    if ($totallotprice == 0) {
                                        $share1 = round($dp1 / $lotcount, 2);
                                        $share2 = round($dp2 / $lotcount, 2);
                                    }

                                    $breakdown1 -= $share1;
                                    $breakdown2 -= $share2;

                                    if ($breakdown1 <= 100) {
                                        $share1 += $breakdown1;
                                        $breakdown1 = 0;
                                    }
                                    if ($breakdown2 <= 100) {
                                        $share2 += $breakdown2;
                                        $breakdown2 = 0;
                                    }
                                    return " cn2";

                                    if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr[] = "CN " . $contnum;
                                    if (is_nan($share1) == 1) $share1 = 0;
                                    if (is_nan($share2) == 1) $share2 = 0;

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $lotid,
                                        'areaid' => $areaid,
                                        'areaname' => $areaname,
                                        'lotprice' => $lotprice,
                                        'totalprice' => $totallotprice,
                                        'paytype' => 'dp',
                                        'principal' => $share1,
                                        'interest' => $share2,
                                        'contractnumber' => $contnum,
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                    ];

                                    array_push($crj_lots_details, $data);
                                    CRJLotDetail::create($data);
                                }
                            }

                            if ($cash1 != 0 || $cash2 != 0) {
                                $lotcount = 0;
                                $contractprice = 0;
                                $breakdown1 = $cash1;
                                $breakdown2 = $cash2;
                                //-- CRJ Lot
                                $vatable += $cash1 + $cash2;

                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'paytype' => 'cash',
                                    'principal' => $cash1,
                                    'interest' => $cash2,
                                    'headuid' => $myuid,
                                ];

                                array_push($crj_lots, $data);
                                CRJLot::create($data);

                                //-- CRJ Lot detail
                                foreach ($rslots as $lot) {
                                    $lotcount++;
                                    $contractprice += round(floatval($lot["totalprice"]), 2);
                                }

                                foreach ($rslots as $lot) {
                                    $lotid = $lot["lotid"];
                                    $areaid = $lot["areaid"];
                                    $areaname = ($lot["areaname"]);
                                    $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                    $lotprice = round(floatval($lot["lotprice"]), 2);
                                    $totallotprice = round(floatval($lot["totalprice"]), 2);
                                    $rate = round($totallotprice / $contractprice, 4);
                                    $share1 = round($cash1 * $rate, 2);
                                    $share2 = round($cash2 * $rate, 2);

                                    if ($totallotprice == 0) {
                                        $share1 = round($cash1 / $lotcount, 2);
                                        $share2 = round($cash2 / $lotcount, 2);
                                    }

                                    $breakdown1 -= $share1;
                                    $breakdown2 -= $share2;

                                    if ($breakdown1 <= 100) {
                                        $share1 += $breakdown1;
                                        $breakdown1 = 0;
                                    }
                                    if ($breakdown2 <= 100) {
                                        $share2 += $breakdown2;
                                        $breakdown2 = 0;
                                    }
                                    return " cn3";
                                    if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr[] = "CN " . $contnum;
                                    if (is_nan($share1) == 1) $share1 = 0;
                                    if (is_nan($share2) == 1) $share2 = 0;

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $lotid,
                                        'areaid' => $areaid,
                                        'areaname' => $areaname,
                                        'lotprice' => $lotprice,
                                        'totalprice' => $totallotprice,
                                        'paytype' => 'cash',
                                        'principal' => $share1,
                                        'interest' => $share2,
                                        'contractnumber' => $contnum,
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid
                                    ];

                                    array_push($crj_lots_details, $data);
                                    CRJLotDetail::create($data);
                                }
                            }

                            if ($ins1 != 0 || $ins2 != 0) {
                                $lotcount = 0;
                                $contractprice = 0;
                                $breakdown1 = $ins1;
                                $breakdown2 = $ins2;

                                $disvat = $ins2 - round($ins2 / 1.12, 2);
                                //-- CRJ Lot
                                $vatable += $ins1 + $ins2;

                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'principal' => $ins1,
                                    'interest' => $ins2,
                                    'headuid' => $myuid,
                                    'vat' => $disvat
                                ];

                                array_push($crj_lots, $data);
                                CRJLot::create($data);

                                //-- CRJ Lot detail
                                foreach ($rslots as $lot) {
                                    $lotcount++;
                                    $contractprice += round(floatval($lot["totalprice"]), 2);
                                }

                                foreach ($rslots as $lot) {
                                    $lotid = $lot["lotid"];
                                    $areaid = $lot["areaid"];
                                    $areaname = ($lot["areaname"]);
                                    $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                    $lotprice = round(floatval($lot["lotprice"]), 2);
                                    $totallotprice = round(floatval($lot["totalprice"]), 2);
                                    $rate = round($totallotprice / $contractprice, 4);
                                    $share1 = round($ins1 * $rate, 2);
                                    $share2 = round($ins2 * $rate, 2);

                                    if ($totallotprice == 0) {
                                        $share1 = round($ins1 / $lotcount, 2);
                                        $share2 = round($ins2 / $lotcount, 2);
                                    }

                                    $breakdown1 -= $share1;
                                    $breakdown2 -= $share2;

                                    if ($breakdown1 <= 100) {
                                        $share1 += $breakdown1;
                                        $breakdown1 = 0;
                                    }
                                    if ($breakdown2 <= 100) {
                                        $share2 += $breakdown2;
                                        $breakdown2 = 0;
                                    }
                                    return " cn4";
                                    if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr[] = "CN " . $contnum;
                                    if (is_nan($share1) == 1) $share1 = 0;
                                    if (is_nan($share2) == 1) $share2 = 0;

                                    if ($lotcount == 1) {
                                        $share1 = $ins1;
                                        $share2 = $ins2;
                                    }

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $lotid,
                                        'areaid' => $areaid,
                                        'areaname' => $areaname,
                                        'lotprice' => $lotprice,
                                        'totalprice' => $totallotprice,
                                        'principal' => $share1,
                                        'interest' => $share2,
                                        'contractnumber' => $contnum,
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                        'vat' => $disvat,
                                    ];

                                    array_push($crj_lots_details, $data);
                                    CRJLotDetail::create($data);
                                }
                            }
                        } else {
                            foreach ($arr_principal as $item) $ins1 += round(floatval(str_replace(",", "", $item)), 2);
                            foreach ($arr_interest as $item) $ins2 += round(floatval(str_replace(",", "", $item)), 2);

                            if ($ins1 != 0 || $ins2 != 0) {
                                $lotcount = 0;
                                $contractprice = 0;
                                $breakdown1 = $ins1;
                                $breakdown2 = $ins2;

                                $disvat = $ins2 - round($ins2 / 1.12, 2);
                                //-- CRJ Lot
                                $vatable += $ins1 + $ins2;

                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'principal' => $ins1,
                                    'interest' => $ins2,
                                    'headuid' => $myuid,
                                    'vat' => $disvat
                                ];

                                array_push($crj_lots, $data);
                                CRJLot::create($data);

                                //-- CRJ Lot detail
                                foreach ($rslots as $lot) {
                                    $lotcount++;
                                    $contractprice += round(floatval($lot["totalprice"]), 2);
                                }

                                foreach ($rslots as $lot) {
                                    $lotid = $lot["lotid"];
                                    $areaid = $lot["areaid"];
                                    $areaname = ($lot["areaname"]);
                                    $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                    $lotprice = round(floatval($lot["lotprice"]), 2);
                                    $totallotprice = round(floatval($lot["totalprice"]), 2);
                                    $rate = round($totallotprice / $contractprice, 4);
                                    $share1 = round($ins1 * $rate, 2);
                                    $share2 = round($ins2 * $rate, 2);

                                    $breakdown1 -= $share1;
                                    $breakdown2 -= $share2;

                                    if ($breakdown1 <= 100) {
                                        $share1 += $breakdown1;
                                        $breakdown1 = 0;
                                    }
                                    if ($breakdown2 <= 100) {
                                        $share2 += $breakdown2;
                                        $breakdown2 = 0;
                                    }

                                    return " cn5";
                                    if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr[] = "CN " . $contnum;
                                    if (is_nan($share1) == 1) $share1 = 0;
                                    if (is_nan($share2) == 1) $share2 = 0;

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $lotid,
                                        'areaid' => $areaid,
                                        'areaname' => $areaname,
                                        'lotprice' => $lotprice,
                                        'totalprice' => $totallotprice,
                                        'principal' => $share1,
                                        'interest' => $share2,
                                        'contractnumber' => $contnum,
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                        'vat' => $disvat
                                    ];

                                    array_push($crj_lots_details, $data);
                                    CRJLotDetail::create($data);
                                }
                            }
                        }

                        //-- CRJ Sundries
                        //-- Cash in bank
                        if ($cib != 0) {
                            $cashcode = '';

                            if (count($arrfoundCashAccount) > 0) {
                                foreach ($arrfoundCashAccount as $rec) {
                                    $cashcode = $rec["cashcode"];
                                    $cashname = $rec["cashname"];
                                    $cashamt = $rec["cashamt"];

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'acctcode' => $cashcode,
                                        'debit' => $cashamt,
                                        'credit' => 0,
                                        'remarks' => '',
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                    ];

                                    array_push($crj_sundries, $data);
                                    CRJSundries::create($data);
                                }
                            } else {
                                if (substr(trim($cashcode), 0, 3) != "100") {
                                    $cashcode = "100 900-01";
                                    $cashname = "ADVANCES TO EGMPC MAIN";

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'acctcode' => $cashcode,
                                        'debit' => $cib,
                                        'credit' => 0,
                                        'remarks' => '',
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                    ];

                                    array_push($crj_sundries, $data);
                                    CRJSundries::create($data);
                                }
                            }
                        }

                        //-- EPI - Principal
                        if ($plan1 != 0) {

                            $data = [];
                            if ($trivtype == "TRIVANTAGE GOLD") {
                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'acctcode' => '100 200-06',
                                    'debit' => 0,
                                    'credit' => $plan1,
                                    'remarks' => $trivtype,
                                    'contractyear' => $contyear,
                                    'headuid' => $myuid
                                ];
                            } elseif ($trivtype == "TRIVANTAGE PLUS") {
                                if ($vatrate > 0) $vatable += $plan1;
                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'acctcode' => '100 200-03',
                                    'debit' => 0,
                                    'credit' => $plan1,
                                    'remarks' => $trivtype,
                                    'contractyear' => $contyear,
                                    'headuid' => $myuid
                                ];
                            } else {
                                if ($vatrate > 0) $vatable += $plan1;
                                // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES ('$brcode', '$tmporsource', '$ornumber', '100 200-02', 0, $plan1, '$trivtype', $contyear, $myuid)";
                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'acctcode' => '100 200-02',
                                    'debit' => 0,
                                    'credit' => $plan1,
                                    'remarks' => $trivtype,
                                    'contractyear' => $contyear,
                                    'headuid' => $myuid
                                ];
                            }

                            array_push($crj_sundries, $data);
                            CRJSundries::create($data);
                        }

                        //-- EPI - Interest
                        if ($plan2 != 0) {
                            $data = [];
                            if ($trivtype == "TRIVANTAGE GOLD") {
                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'acctcode' => '400 200-05',
                                    'debit' => '0',
                                    'credit' => $plan2,
                                    'remarks' => $trivtype,
                                    'contractyear' => $contyear,
                                    'headuid' => $myuid,
                                ];
                            } else {
                                if ($vatrate == 0) $disvat = 0;
                                else {
                                    $vatable += $plan2;
                                    $newcr = round($plan2 / 1.12, 2);
                                    $disvat = ($plan2 - $newcr);
                                }
                                $vatincome += $disvat;
                                $data = (array) [
                                    'brcode' => $brcode,
                                    'orsource' => $tmporsource,
                                    'ornumber' => $ornumber,
                                    'acctcode' => '400 200-03',
                                    'debit' => 0,
                                    'credit' => $plan2,
                                    'remarks' => $trivtype,
                                    'contractyear' => $contyear,
                                    'headuid' => $myuid,
                                    'vat' => $disvat,
                                ];
                            }

                            array_push($crj_sundries, $data);
                            CRJSundries::create($data);
                        }

                        //-- EPI - Insurance
                        if ($insurance != 0) {
                            if ($vatrate == 0) $disvat = 0;
                            else {
                                $vatable += $insurance;

                                $newcr = round($insurance / 1.12, 2);
                                $disvat = ($insurance - $newcr);
                                $vatincome += $disvat;
                            }

                            $vatincome += $insurance;

                            $data = (array) [
                                'brcode' => $brcode,
                                'orsource' => $tmporsource,
                                'ornumber' => $ornumber,
                                'acctcode' => '400 400-27',
                                'debit' => 0,
                                'credit' => $insurance,
                                'remarks' => '',
                                'contractyear' => $contyear,
                                'headuid' => $myuid,
                                'vat' => $disvat,
                            ];

                            array_push($crj_sundries, $data);
                            CRJSundries::create($data);
                        }

                        if (trim($rs1->acctcode) != "") {
                            for ($i = 0; $i < count($arr_acctcode); $i++) {
                                $acde = trim($arr_acctcode[$i]);
                                $arr_acde = explode(" ", $acde);
                                $acdr = round(floatval(str_replace(",", "", (!isset($arr_debit[$i]) ? 0 : $arr_debit[$i]))), 2);
                                $accr = round(floatval(str_replace(",", "", (!isset($arr_credit[$i]) ? 0 : $arr_credit[$i]))), 2);
                                $debit += $acdr;
                                $credit += $accr;
                                $newcr = $accr;
                                $newdr = $acdr;
                                $disvat = 0;
                                if ($acde != "") {
                                    if (intval($arr_acde[0]) >= 400 && intval($arr_acde[0]) <= 499) {
                                        if ($vatrate == 0) $disvat = 0;
                                        else {
                                            if ($acde != "400 300-02") { //--Added 11292018 for VAT (Kapag 2 ang entry ng INCOME)
                                                $vatable += ($accr - $acdr);
                                                $newcr = round(($accr - $acdr) / 1.12, 2);
                                                $disvat = ($accr - $acdr - $newcr);
                                            }
                                        }
                                        $vatincome += $disvat;
                                    }
                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'acctcode' => $acde,
                                        'debit' => $acdr,
                                        'credit' => $accr,
                                        'remarks' => '',
                                        'contractyear' => $contyear,
                                        'headuid' => $myuid,
                                        'vat' => $disvat
                                    ];

                                    array_push($crj_sundries, $data);
                                    CRJSundries::create($data);

                                    if ($acde == "502 210") {
                                        // $sql = "SELECT * FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$tmporsource' AND ornumber='$ornumber'";
                                        $rschkmenow = DB::table('fin_tbl_crjlot_detail')
                                            ->where('brcode', $brcode)
                                            ->where('orsource', $tmporsource)
                                            ->where('ornumber', $ornumber)
                                            ->first();

                                        if (!$rschkmenow) {
                                            foreach ($rslots as $lot) {
                                                $lotid = $lot["lotid"];
                                                $areaid = $lot["areaid"];
                                                $areaname = ($lot["areaname"]);
                                                $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                                $lotprice = round(floatval($lot["lotprice"]), 2);
                                                $totallotprice = round(floatval($lot["totalprice"]), 2);

                                                $data = (array) [
                                                    'brcode' => $brcode,
                                                    'orsource' => $tmporsource,
                                                    'ornumber' => $ornumber,
                                                    'lotid' => $lotid,
                                                    'areaid' => $areaid,
                                                    'areaname' => $areaname,
                                                    'lotprice' => $lotprice,
                                                    'totalprice' => $totallotprice,
                                                    'paytype' => 'dp',
                                                    'principal' => 0,
                                                    'interest' => 0,
                                                    'contractnumber' => $contnum,
                                                    'contractyear' => $contyear,
                                                    'headuid' => $myuid,
                                                ];

                                                array_push($crj_lots_details, $data);
                                                CRJLotDetail::create($data);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    //-- Check if total credit = ledger credit
                    $ledger_cr = round($credit + $insurance + $plan1 + $plan2 + $dp1 + $dp2 + $fp1 + $fp2 + $ins1 + $ins2 + $cash1 + $cash2, 2);
                    $ledger_dr = round($cib + $debit, 2);

                    if ($ledger_cr != $ledger_dr) {
                        //-- Remove everything
                        $rsdel = CRJHead::where('brcode', $brcode)
                            ->whereBetween('ordate', $ordate1)
                            ->get();

                        foreach ($rsdel as $del) {
                            $del_orsrc = $del["orsource"];
                            $del_ornum = $del["ornumber"];

                            CRJHead::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            CRJLot::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            CRJLotDetail::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            CRJSundries::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                        }

                        return response()->json(['message' => "NOTICE: Please check Contract #$contnum -> OR #$ornumber -> dr=$ledger_dr -> cr=$ledger_cr"], 400);
                    }
                } else {
                    $rsbody = DB::table($db . '.dbo.tOrDetail')
                        ->select('tOrDetail.glcode', 'tOrDetail.debit', 'tOrDetail.credit', 'tOrMast.vat')
                        ->leftJoin($db . '.dbo.tOrMast', 'tOrDetail.headuid', '=', 'tOrMast.uniqueid')
                        ->where('tOrDetail.headuid', $unikid)
                        ->get();

                    foreach ($rsbody as $item) {
                        $acde = trim($item->glcode);
                        $arr_acde = explode(" ", $acde);
                        $acdr = round(floatval($item->debit), 2);
                        $accr = round(floatval($item->credit), 2);
                        $newcr = $accr;
                        $newdr = $acdr;
                        $disvat = 0;
                        $myvatrate = round(floatval($item->vat), 2);
                        if ($myvatrate >= 1) $myvatrate = 0.12;
                        $myvatrate += 1;

                        if (intval($arr_acde[0]) >= 400 && intval($arr_acde[0]) <= 499) {

                            if ($acde != "400 300-02") { //--Added 11292018 for VAT (Kapag 2 ang entry ng INCOME)
                                $vatable += ($accr - $acdr);
                                $newcr = round(($accr - $acdr) / $myvatrate, 2);
                                $disvat = ($accr - $acdr - $newcr);
                                $vatincome += $disvat;
                            }
                        }

                        if ($acde == "200 600-25" && $accr > 0) { //-- Customer's deposits
                            //-- CRJ Lot
                            $data = (array) [
                                'brcode'    => $brcode,
                                'orsource'  => $tmporsource,
                                'ornumber'  => $ornumber,
                                'paytype'   => 'reserve',
                                'principal' => $accr,
                                'interest'  => $acdr,
                                'headuid'   => $myuid,
                            ];

                            array_push($crj_lots, $data);
                            CRJLot::create($data);

                            $rsdeplot = DB::table($db . '.dbo.tLotResBody')
                                ->select('tab1.lotid', 'tab1.areaid', 'tab1.areaname', 'tLotResBody.lotprice', 'tLotResBody.totalprice')
                                ->leftJoin(
                                    DB::raw("(
                                        SELECT tLots.*, lbBranchLotArea.areaname
                                        FROM {$db}.dbo.tLots
                                        LEFT JOIN {$db}.dbo.lbBranchLotArea ON tLots.areaid = lbBranchLotArea.areaid
                                    ) AS tab1"),
                                    'tLotResBody.lotid',
                                    '=',
                                    'tab1.lotid'
                                )
                                ->where('tLotResBody.brcode', $brcode)
                                ->where('tLotResBody.reservecode', $refnum)
                                ->get();

                            if ($rsdeplot->count() <= 0) {
                                $rsdel = CRJHead::where('brcode', $brcode)
                                    ->whereBetween('ordate', $ordate2)
                                    ->get();

                                foreach ($rsdel as $del) {
                                    $del_orsrc = $del["orsource"];
                                    $del_ornum = $del["ornumber"];

                                    CRJHead::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    CRJLot::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    DB::table('fin_tbl_crjlot_detail')->where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    CRJSundries::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                }

                                return response()->json(['message' => "NOTICE: Invalid reference document and number for O.R.#$ornumber -> $refnum"], 400);
                            }

                            if ($rsdeplot->count() > 0) {
                                $totaldeplots = 0;
                                $totaldeplotshare = 0;
                                foreach ($rsdeplot as $mydep) {
                                    $totaldeplots += round(floatval($mydep["totalprice"]), 2);
                                }
                                foreach ($rsdeplot as $mydep) {
                                    $deplotid = $mydep["lotid"];
                                    $deplotareaid = $mydep["areaid"];
                                    $deplotareaname = $mydep["areaname"];
                                    $deplotprice = $mydep["lotprice"];
                                    $deplottotalprice = $mydep["totalprice"];
                                    $deplot = round(floatval($mydep["totalprice"]), 2);
                                    $share = round($accr * ($deplot / $totaldeplots), 2);
                                    $totaldeplotshare += $share;
                                    if ($totaldeplotshare > $accr) $share -= $totaldeplotshare - $accr;

                                    $data = (array) [
                                        'brcode' => $brcode,
                                        'orsource' => $tmporsource,
                                        'ornumber' => $ornumber,
                                        'lotid' => $deplotid,
                                        'areaid' => $deplotareaid,
                                        'areaname' => $deplotareaname,
                                        'lotprice' => $deplotprice,
                                        'totalprice' => $deplottotalprice,
                                        'paytype' => 'reserve',
                                        'principal' => $share,
                                        'interest' => 0,
                                        'contractnumber' => '',
                                        'contractyear' => 0,
                                        'headuid' => $myuid,
                                    ];

                                    array_push($crj_lots_details, $data);
                                    CRJLotDetail::create($data);
                                }
                            }
                        }

                        $data = (array) [
                            'brcode' => $brcode,
                            'orsource' => $tmporsource,
                            'ornumber' => $ornumber,
                            'acctcode' => $acde,
                            'debit' => $acdr,
                            'credit' => $accr,
                            'remarks' => '',
                            'contractyear' => $contyear,
                            'headuid' => $myuid,
                            'vat' => $disvat,
                        ];

                        array_push($crj_sundries, $data);
                        CRJSundries::create($data);
                    }
                }

                if ($vatrate > 0 && $vatable > 0) {
                    $vatamt = round($vatable / (1 + $vatrate), 2);
                    $vat = $vatable - $vatamt;

                    array_push($crj_head, [
                        'netvat' => $netvat,
                        'vatrate' => $vatrate,
                        'vat' => $vat,
                        'vatincome' => $vatincome,
                    ]);
                    //-- CRJ Head
                    CRJHead::where('brcode', $brcode)
                        ->where('orsource', $tmporsource)
                        ->where('ornumber', $ornumber)
                        ->update([
                            'netvat' => $netvat,
                            'vatrate' => $vatrate,
                            'vat' => $vat,
                            'vatincome' => $vatincome,
                        ]);
                }
            }

            //Gather cancelled contract
            if ($brcode == "018") $db1 = "IARS";
            else $db1 = "IARS_" . $brcode;

            $rs_cancel = DB::table($db1 . '.dbo.tPNPA')
                ->select('ContractNumber', 'ContractDate', 'ContractYear', 'CancelDate')
                ->where('Cancelled', 1)
                ->whereDate('CancelDate', '<=', $date2)
                ->whereNotIn('ContractNumber', function ($query) use ($date2, $db1) {
                    $query->select('ContractNumber')
                        ->from('TFINANCE.dbo.fin_tbl_cancelContract')
                        ->whereDate('CancelDate', '<=', $date2);
                })
                ->orderBy('ContractNumber')
                ->get();

            if (count($rs_cancel) > 0) {
                foreach ($rs_cancel as $rowc) {
                    $contno = trim($rowc->ContractNumber);
                    $ContractDate = date("Y-m-d", strtotime($rowc->ContractDate));
                    $ContractYear = intval($rowc->ContractYear);
                    $CancelDate = date("Y-m-d", strtotime($rowc->CancelDate));

                    $rs_runbal = DB::table($db1 . '.dbo.tSlBody')
                        ->select('RunBal', 'RunBalTriv')
                        ->where('ContractNumber', $contno)
                        ->whereDate('RefDate', '<=', $CancelDate)
                        ->orderByDesc('UniqueId')
                        ->first();

                    $RunBal = empty($rs_runbal) ? '0' : round(floatval($rs_runbal->RunBal), 2);
                    $RunBalTriv = empty($rs_runbal) ? '0' : round(floatval($rs_runbal->RunBalTriv), 2);

                    if (($RunBal + $RunBalTriv) > 0) {
                        $rs_chk = CancelContract::select('contractnumber', 'cancelDate')
                            ->where('contractnumber', $contno)
                            ->whereDate('cancelDate', $CancelDate)
                            ->first();

                        if (empty($rs_chk)) {

                            $data = [
                                'brcode' => $brcode,
                                'cancelDate' => $CancelDate,
                                'contractnumber' => $contno,
                                'ContractDate' => $ContractDate,
                                'ContractYear' => $ContractYear,
                                'lot_bal' => $RunBal,
                                'triv_bal' => $RunBalTriv,
                            ];

                            array_push($cancel_contracts, $data);
                            CancelContract::create($data);
                        }
                    }
                }
            }

            // Check if O
            // $query = "SELECT DISTINCT p.ContractNumber FROM tPNPA AS p LEFT OUTER JOIN fin_tbl_crjhead AS crj ON p.ContractNumber = crj.contractnumber LEFT OUTER JOIN tOrMast AS O ON O.RefNumber = crj.contractnumber
            // WHERE crj.ordate BETWEEN '$date1' AND '$date2' AND crj.brcode ='$brcode' AND p.Cancelled = 1";

            //-- For binan only
            if ($brcode == "002") { //-- Replace old acct codes
                $data = [
                    '100 100-02-14' => '01000',
                    '100 100-02-14' => '100 900-01',
                    '200 600-28' => '02158',
                    '400 300' => '04300',
                    '400 300-01' => '04301',
                    '400 300-02' => '04301-01',
                    '400 300-04' => '04303',
                    '400 400-04' => '04411',
                    '400 400-07' => '04415',
                    '400 400-07' => '04802-03',
                    '400 400-09' => '04803-01',
                    '400 400-10' => '04803-02',
                    '400 400-04' => '04803-03',
                    '400 400-11' => '04803-05',
                    '400 400-21' => '04804-11',
                    '503 380' => '07156',
                    '503 370' => '07164',
                    '503 370' => '503 410',
                    '400 400-13' => '04422',
                    '400 400' => '04800',
                    '400 400-28' => '04804',
                    '400 400-23' => '04804-13',
                    '501 120' => '501210',
                    '400 300-03' => '04302'
                ];

                foreach ($data as $new => $old) {
                    CRJSundries::where('brcode', $brcode)
                        ->where('acctcode', $old)
                        ->update('acctcode', $new);
                    array_push($crj_sundries, ["Replace $old to $new"]);
                }
            }
            // DB::rollback();
            // return response()->json("rollback", 400);

            DB::commit();

            return response()->json([
                'res' => $arr,
                'crj_head' => $crj_head,
                'crj_lots' => $crj_lots,
                'crj_lots_details' => $crj_lots_details,
                'crj_sundries' => $crj_sundries,
                'cancel_contracts' => $cancel_contracts,
            ], 200);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function postedCRJ(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $myarr = [];
        $brcode = trim($request->brcode);

        $startdate = Carbon::parse($date_periods->start_period);
        $enddate = Carbon::parse($date_periods->end_period);
        $days = $startdate->diffInDays($enddate);

        for ($i = 0; $i <= $days; $i++) {
            $disdate = date('m/d/Y', strtotime($startdate . ' + ' . $i . ' days'));

            $rs = CRJHead::where('brcode', $brcode)
                ->where('ordate', $disdate)
                ->get();

            if ($rs->count() <= 0) {
                $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - no data");
            } else {
                if (intval($rs->posted) != 1) {
                    $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - not posted");
                } else {
                    $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - POSTED");
                }
            }
        }
        return response()->json($myarr, 400);
    }

    public function postCrj(Request $request)
    {
        $selectedDate = new DateHelperCtrl();
        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode = $request->brcode;
        $date1 = $date_periods->start_period;
        $date2 = $date_periods->ende_period;
        $ordate1 = [$date1, $date2];
        $postedby = $request->wc_empid . " [" . date("mdYHi") . "]";
        $jvno1 = date("Y-m", strtotime($date1)) . "-01";
        $jvno2 = date("Y-m", strtotime($date2)) . "-03";
        $today = date("m/d/Y");
        $monthof = date("F Y", strtotime($_POST["date1"]));
        $encoded = $request->wc_empid . " [" . date("mdYHi") . "]";

        $rschk = tJvDvHead::where('brcode', $brcode)
            ->where('jvnumber', [$jvno1, $jvno2])
            ->get();
        if (!$rschk) {
            return response()->json([
                'message' => "ERROR: Either JV # $jvno1 OR $jvno2 exists!"
            ], 200);
        }

        try {

            DB::beginTransaction();

            $data = [
                'posted' => 1,
                'postedBy' => $postedby
            ];

            CRJHead::where('brcode', $brcode)
                ->whereBetween('ordate', $ordate1)
                ->update($data);


            // Creation of JV
            $sign1 = "";
            $sign2 = "";
            $sign3 = "";

            $rssign = tJvDvHead::select('preparedby', 'checkedby', 'approvedby')
                ->where('brcode', $brcode)
                ->orderByDesc('jvdate')
                ->first();

            if ($rssign) {
                $sign1 = trim(strtoupper($rssign->preparedby));
                $sign2 = trim(strtoupper($rssign->checkedby));
                $sign3 = trim(strtoupper($rssign->approvedby));
            }

            //-- JV -> 01
            $finTblCrjJventry = DB::table('fin_tbl_crj_jventry')
                ->where('bookcode', $brcode)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->where('jvno', $jvno1);

            if ($finTblCrjJventry->count() > 0) {
                //-- Head
                $data = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvno1,
                    'bookdate' => $date2,
                    'jvdate' => $today,
                    'particulars' => "Realization of gross profit for the month of $monthof",
                    'dvnumber' => '',
                    'dmnumber' => 0,
                    'dvamount' => 0,
                    'cancelled' => 0,
                    'posted' => 0,
                    'bank' => '',
                    'acctno' => '',
                    'checkno' => '',
                    'preparedby' => $sign1,
                    'checkedby' => $sign2,
                    'approvedby' => $sign3,
                    'encoded' => $encoded,
                    'edited' => '',
                    'remarks' => '',
                    'dvbrcode' => '',
                    'transtype' => '',
                    'canceldv' => '',
                ];

                tJvDvHead::create($data);

                //-- Body
                $arr = [];
                foreach ($finTblCrjJventry as $row) {
                    $found = "no";
                    $acctcode = trim($row["acctcode"]);
                    $acctname = trim(str_replace("'", "`", $row["acctname"]));
                    $debit = round(floatval($row["debit"]), 2);
                    $credit = round(floatval($row["credit"]), 2);
                    foreach ($arr as &$rec) {
                        if (trim($rec["acctcode"]) == $acctcode) {
                            $rec["debit"] = round(floatval($rec["debit"])) + $debit;
                            $rec["credit"] = round(floatval($rec["credit"])) + $credit;
                            $found = "yes";
                        }
                    }
                    if ($found == "no") {
                        $arr[] = [
                            "acctcode" => $acctcode,
                            "acctname" => $acctname,
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                }

                foreach ($arr as $row) {
                    $acctcode = trim($row["acctcode"]);
                    $acctname = trim($row["acctname"]);
                    $debit = $row["debit"];
                    $credit = $row["credit"];

                    $data = [
                        'brcode' => $brcode,
                        'jvnumber' => $jvno1,
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $debit,
                        'credit' => $credit,
                        'remarks' => $encoded,
                    ];

                    tJvDvBody::create($data);

                    //-- BodyAr
                    $data = [
                        'brcode' => $brcode,
                        'jvnumber' => $jvno1,
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $debit,
                        'credit' => $credit,
                    ];

                    JVDvAr::create($data);
                }
            }

            //-- JV -> 03
            $finTblCrjJventry = DB::table('fin_tbl_crj_jventry')
                ->where('bookcode', $brcode)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->where('jvno', $jvno2)
                ->get();

            if ($finTblCrjJventry->count() > 0) {
                //-- Head
                $data = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvno1,
                    'bookdate' => $date2,
                    'jvdate' => $today,
                    'particulars' => "Realization of gross profit for the month of $monthof",
                    'dvnumber' => '',
                    'dmnumber' => 0,
                    'dvamount' => 0,
                    'cancelled' => 0,
                    'posted' => 0,
                    'bank' => '',
                    'acctno' => '',
                    'checkno' => '',
                    'preparedBy' => $sign1,
                    'checkedby' => $sign2,
                    'approvedby' => $sign3,
                    'encoded' => $encoded,
                    'edited' => '',
                    'remarks' => '',
                    'dvbrcode' => '',
                    'transtype' => '',
                    'canceldv' => '',
                ];

                tJvDvHead::create($data);

                //-- Body
                $arr = [];
                foreach ($finTblCrjJventry as $row) {
                    $found = "no";
                    $acctcode = trim($row["acctcode"]);
                    $acctname = trim(str_replace("'", "`", $row["acctname"]));
                    $debit = round(floatval($row["debit"]), 2);
                    $credit = round(floatval($row["credit"]), 2);
                    foreach ($arr as &$rec) {
                        if (trim($rec["acctcode"]) == $acctcode) {
                            $rec["debit"] = round(floatval($rec["debit"])) + $debit;
                            $rec["credit"] = round(floatval($rec["credit"])) + $credit;
                            $found = "yes";
                        }
                    }
                    if ($found == "no") {
                        $arr[] = [
                            "acctcode" => $acctcode,
                            "acctname" => $acctname,
                            "debit" => $debit,
                            "credit" => $credit,
                        ];
                    }
                }
                foreach ($arr as $row) {
                    $acctcode = trim($row["acctcode"]);
                    $acctname = trim($row["acctname"]);
                    $debit = $row["debit"];
                    $credit = $row["credit"];

                    $data = [
                        'brcode' => $brcode,
                        'jvnumber' => $jvno2,
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $debit,
                        'credit' => $credit,
                        'remarks' => $encoded,
                    ];

                    tJvDvBody::create($data);

                    $data = [
                        'brcode' => $brcode,
                        'jvnumber' => $jvno2,
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $debit,
                        'credit' => $credit,
                    ];

                    JVDvAr::create($data);
                }
            }

            //-- Update areaid if empty
            $rsupdate = CRJHead::leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.contractnumber', '=', 'fin_tbl_crjlot_detail.contractnumber')
                ->select(
                    DB::raw('DISTINCT(fin_tbl_crjhead.contractnumber) as contno'),
                    'fin_tbl_crjhead.brcode',
                    'fin_tbl_crjhead.contractnumber',
                    'fin_tbl_crjlot_detail.areaid',
                    'fin_tbl_crjhead.ornumber'
                )
                ->whereBetween('ordate', $ordate1)
                ->where('fin_tbl_crjhead.contractnumber', '<>', '')
                ->where('fin_tbl_crjlot_detail.areaid', '<>', '')
                ->where(function ($query) {
                    $query->whereNull('fin_tbl_crjhead.areaid')
                        ->orWhere('fin_tbl_crjhead.areaid', '=', '');
                })
                ->orderBy('fin_tbl_crjhead.contractnumber')
                ->get();

            if ($rsupdate->count() > 0) {
                foreach ($rsupdate as $recarea) {
                    $xbrcode = trim($recarea["brcode"]);
                    $xcontno = trim($recarea["contno"]);
                    $xareaid = trim($recarea["areaid"]);
                    $xornumber = trim($recarea["ornumber"]);

                    CRJHead::where('brcode', $xbrcode)
                        ->where('contractnumber', $xcontno)
                        ->where('ornumber', $xornumber)
                        ->update(['areaid' => $xareaid]);
                }
            }

            DB::commit();

            return response()->json(['message' => "Please print JV No. $jvno1 and $jvno2"], 400);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    public function unpostCrj(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode = $request->brcode;
        $date1 = $date_periods->start_period;
        $date2 = $date_periods->end_period;
        $postedby = $request->wc_empid . " [" . date("mdYHi") . "]";
        $jvno1 = date("Y-m", strtotime($date1)) . "-01";
        $jvno2 = date("Y-m", strtotime($date1)) . "-03";

        try {
            DB::beginTransaction();

            tJvDvHead::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBody::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBodyDetail::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvAr::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();

            $data = [
                'posted' => 0,
                'remarks' => $postedby,
            ];

            CRJHead::where('brcode', $brcode)
                ->whereBetween('ordate', [$date1, $date2])
                ->update($data);

            DB::commit();

            return response()->json(['message' => "CRJ Successfully unposted with JV # $jvno1 and $jvno2"], 400);
        } catch (\Exception $e) {
            // Something went wrong with the query
            DB::rollBack();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    // TODO: Check if this function is still needed
    public function checkDatas($company_code, $brcode, $start_period, $end_period)
    {
        $otherbrcode = [];

        // LAHAT MERON NETO SA PRINTING
        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (count($coa) <= 0) {
            return response()->json(['message' => 'Sorry, we could not retrieve any account records.'], 400);
        }

        if ($brcode == "002" || $brcode == "004" || $brcode == "011") {
            if ($brcode == "001") {
                return response()->json(['message' => 'Head Office?'], 400);
            }

            $ctrbr = 0;
            $bookcode_area_gpr = areaGPR::where('brcode', '<>', $brcode)
                ->where('bookcode', $brcode)
                ->select('brcode', 'areaid', 'areaname')
                ->groupBy('brcode', 'areaid', 'areaname')
                ->get();

            foreach ($bookcode_area_gpr as $gpr) {
                if ($ctrbr == 0) array_push($otherbrcode, trim($gpr["brcode"]));
                else array_push($otherbrcode, trim($gpr["brcode"]));
                $ctrbr++;
            }

            // CRJ DATA
            $crj_details = CRJHead::whereIn('brcode', $otherbrcode)
                ->whereNotIn('uid', function ($query) use ($otherbrcode, $brcode) {
                    $query->select('headuid')
                        ->distinct()
                        ->from('fin_tbl_crjlot_detail')
                        ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                        ->whereIn('fin_tbl_crjlot_detail.brcode', $otherbrcode)
                        ->where(function ($query) use ($brcode) {
                            $query->where('fin_tbl_areagpr.bookcode', $brcode)
                                ->orWhere('fin_tbl_areagpr.expansion', 1);
                        });
                })
                ->whereBetween('ordate', [$start_period, $end_period])
                ->orderBy('fin_tbl_crjhead.orsource')
                ->orderBy('fin_tbl_crjhead.ornumber')
                ->get();

            if (count($crj_details) <= 0) {
                return response()->json(['message' => 'Sorry, we could not retrieve any CRJ records.'], 400);
            }
        } else {
            // validate data for crjprint1_pdf and CRJPrinting2
            $crj_details = CRJHead::select('uid')
                ->where('brcode', $brcode)
                ->whereNotIn('uid', function ($query) use ($brcode) {
                    $query->select('fin_tbl_crjhead_1.uid')
                        ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                        ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                        ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                        ->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                        ->orWhere(function ($query) use ($brcode) {
                            $query->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                                ->where('fin_tbl_areagpr.expansion', '=', 1);
                        });
                })
                ->whereBetween('ordate', [$start_period, $end_period])
                ->orderBy('fin_tbl_crjhead.orsource')
                ->orderBy('fin_tbl_crjhead.ornumber')
                ->get();

            if (count($crj_details) <= 0) {
                return response()->json(['message' => 'Sorry, we could not retrieve any CRJ records.'], 400);
            }

            // validate data for crjprint1_pdf
            $lot_area_gpr = areaGPR::select('bookcode', 'areaid', 'areaname')
                ->where('brcode', $brcode)
                // ->where('bookcode', '<>', $brcode)
                ->where('areaid', '<>', '')
                ->where('areaname', '<>', '')
                ->where('expansion', '1')
                ->orderBy('areaid')
                ->distinct()
                ->get();

            if (count($lot_area_gpr) <= 0) {
                return response()->json(['message' => 'Sorry, we could not retrieve any Area GPR records for CRJ Lot.'], 400);
            }

            // validate data for CRJPrinting2
            $exp_area_gpr = areaGPR::select('areaid', 'areaname', 'bookcode')
                ->where('brcode', '=', $brcode)
                ->where('expansion', '=', 1)
                ->distinct()
                ->get();

            if (count($exp_area_gpr) <= 0) {
                return response()->json(['message' => 'Sorry, we could not retrieve any Area GPR records for CRJ Expand.'], 400);
            }

            // validate data for CRJPrinting11_09182018
            $orsource = CRJHead::select('orsource')
                ->where('brcode', $brcode)
                ->whereBetween('ordate', [$start_period, $end_period])
                ->orderBy('orsource')
                ->distinct()
                ->get();

            if (count($orsource) <= 0) {
                return response()->json(['message' => 'Sorry, we could not retrieve any OR Source records.'], 400);
            }
        }

        return response()->json(['message' => 'Loading... Please wait...'], 200);
    }

    public function CRJPrinting1(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $company_code = $request->company_code;
        $brcode = $request->brcode;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserId = $request->UserId;


        $mybr = trim($company_code);
        $brcode = trim($brcode);
        $brname = "";
        $braddr = "";
        $otherbrname = "";
        $date1 = $start_period;
        $date2 = $end_period;
        $crjdata = [];
        $newcoa = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));
        $repyear = date("Y", strtotime($date2));
        $curyear = date("Y");

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $rs = CRJHead::where('brcode', $brcode)
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead.uid')
                    ->from('fin_tbl_crjhead')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->where('fin_tbl_crjhead.brcode', '=', $brcode);
                    })
                    ->orWhere(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_crjhead.brcode', '=', $brcode)
                            ->where('fin_tbl_areagpr.expansion', '=', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (!$rs) {
            return response()->json(['message' => 'No records found'], 400);
        }

        // Account Codes
        $rscoa = CRJSundries::leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->orderBy('acctcode')
            ->distinct()
            ->pluck('acctcode');

        foreach ($rscoa as $acctcode) {
            $acctname = "";
            $rsan = LBCoa::where('acctcode', $acctcode)->first();

            $acctname = is_null($rsan->acctname) ? "" : trim(str_replace("Ñ", "N", $rsan->acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0];
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // start here
        $rsiba = areaGPR::select('bookcode', 'areaid', 'areaname')
            ->where('bookcode', '<>', $brcode)
            ->where('areaname', '<>', '')
            ->where('areaid', '<>', '')
            ->where('brcode', $brcode)
            ->orderBy('areaid')
            ->distinct()
            ->get();

        if ($rsiba->isEmpty()) {
            return response()->json(['message' => 'No AREA GPR records found'], 400);
        }

        $bookcode = $rsiba[0]->bookcode;

        //-- Branch
        $branch = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();
        $brname = str_replace("Ñ", "N", $branch->brloc);
        $braddr = str_replace("Ñ", "N", $branch->braddress);

        //-- Other branch
        $otherBranch = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $bookcode)
            ->first();
        $otherbrname = str_replace("Ñ", "N", strtoupper($otherBranch->brloc));
        $otherbraddr = str_replace("Ñ", "N", strtoupper($otherBranch->braddress));
        $othrbrname = str_replace("Ñ", "N", $otherBranch->brloc);

        $db = "IARS_" . $brcode;

        foreach ($rsiba as $rec) {
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = [];

            $rs = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            //-- Loop through CRJ Data
            foreach ($rs as $row) {
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $crjHead = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->first();

                $ordate = substr($crjHead->ordate, 0, 10);
                $contnumber = trim($crjHead->contractnumber);
                $amount = number_format(round(floatval($crjHead->amount), 2), 2);

                //-- Check if contract is epi
                $rsepi = SJHead::select('epi')
                    ->where('contno', $contnumber)
                    ->where('brcode', $brcode)
                    ->where('epi', 1)
                    ->first();

                if ($rsepi) {
                    // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                    $rsepi = DB::table("$db.dbo.tLots")
                        ->where('ContractNumber', trim($contnumber))
                        ->where('BrCode', $brcode)
                        ->where('epiTag', 1)
                        ->select('epiTag')
                        ->first();
                }
                $cntype = !empty($rsepi) ? "epi" : "";

                $coltype = [];
                $principal = [];
                $interest = [];
                $intvat = [];
                $acctcode = [];
                $debit = [];
                $credit = [];
                $sunvat = [];

                $rs1 = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderByDesc('ordate')
                    ->get();

                if (!empty($rs1)) {
                    $rs2 = CRJLot::where('brcode', $brcode)
                        ->where('paytype', '<>', 'reserve')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (!empty($rs2)) {
                        foreach ($rs2 as $row2) {
                            array_push($coltype, $row2['paytype']);
                            if (floatval($row2['principal']) == 0) $p1 = "";
                            else $p1 = floatval($row2['principal']);
                            if (floatval($row2['interest']) == 0) $p2 = "";
                            else $p2 = floatval($row2['interest']);
                            if (floatval($row2['vat']) == 0) $p3 = "";
                            else $p3 = floatval($row2['vat']);

                            $detailpri += floatval($row2['principal']);
                            $detailint += floatval($row2['interest']);

                            array_push($principal, $p1);
                            array_push($interest, $p2);
                            array_push($intvat, $p3);
                        }
                    }

                    $rs3 = CRJSundries::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (!empty($rs3)) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            array_push($acctcode, $row3['acctcode']);

                            if (floatval($row3['debit']) == 0) $p1 = "";
                            else $p1 = floatval($row3['debit']);
                            if (floatval($row3['credit']) == 0) $p2 = "";
                            else $p2 = floatval($row3['credit']);
                            if (floatval($row3['vat']) == 0) $p3 = "";
                            else $p3 = floatval($row3['vat']);

                            array_push($debit, $p1);
                            array_push($credit, $p2);
                            array_push($sunvat, $p3);

                            for ($i = 0; $i < count($newcoa); $i++) {
                                $comp_acde = trim($newcoa[$i]["acctcode"]);
                                if ($comp_acde == $dis_acde) {
                                    $newdr = round(floatval(str_replace(",", "", $newcoa[$i]["debit"])), 2) + $dis_debit;
                                    $newcr = round(floatval(str_replace(",", "", $newcoa[$i]["credit"])), 2) + $dis_credit;
                                    break;
                                }
                            }
                        }
                    }
                }

                $crjdata[] = [
                    "brcode" => $brcode,
                    "orsrc" => $orsource,
                    "ordate" => $ordate,
                    "ornum" => $ornumber,
                    "contnum" => $contnumber,
                    "payee" => $payee,
                    "amount" => $amount,
                    "paytype" => $coltype,
                    "principal" => $principal,
                    "interest" => $interest,
                    "acctcode" => $acctcode,
                    "debit" => $debit,
                    "credit" => $credit,
                    // "uid" => $uid, TODO: SAN GALING TO?
                    "orstatus" => $orstatus,
                    "intvat" => $intvat,
                    "sunvat" => $sunvat,
                    "cntype" => $cntype
                ];
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();
                if ($srcname) $dis_srcname = is_null($srcname->sourcename) ? "" : strtoupper(trim($srcname->sourcename));

                //-- Details
                $detailpri = 0;
                $detailint = 0;
                $detaildr = 0;
                $detailcr = 0;
                $granddr = 0;
                $grandcr = 0;
                $grandevat = 0;
                $rowcounter = 0;
                $totalprincipal = 0;
                $totalinterest = 0;

                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {
                        $rowcounter++;
                        $dis_evat = 0;
                        $dis_acde = $row["acctcode"];

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        foreach ($row["intvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["sunvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        if ($dis_evat == 0) $myevat = 0;
                        else $myevat = round($dis_evat, 2);

                        $data[] = [
                            'ordate' => $row["ordate"],
                            'ornum' => $row["ornum"],
                            'contnumprint' => $contnumprint,
                            'payee' => $row["payee"],
                            'paytype' => $row["paytype"],
                            'principal' => $row["principal"],
                            'interest' => $row["interest"],
                            'acctcode' => $row["acctcode"],
                            'debit' => $row["debit"],
                            'credit' => $row["credit"],
                            'myevat' => $myevat
                        ];

                        foreach ($row['principal'] as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['interest'] as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['debit'] as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row['credit'] as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }

                $grandcr += $totalprincipal + $totalinterest;

                foreach ($newcoa as &$discoa) {
                    $discoa["debit"] = 0;
                    $discoa["credit"] = 0;
                }

                $sumtotalprin = 0;
                $sumtotalcrypt = 0;
                $sumtotalinte = 0;
                $sumtotalintecrypt = 0;
                $sumtotalvat = 0;
                $sumtotaldr = 0;
                $sumtotalcr = 0;

                foreach ($crjdata as $suma) {
                    if (trim($suma["orsrc"]) == $dis_source) {

                        $cntype = $suma["cntype"];

                        foreach ($suma["principal"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["interest"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["intvat"] as $x1) {
                            if ($cntype == "epi") {
                                $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        for ($h = 0; $h < count($suma["acctcode"]); $h++) {
                            $suma_acde = trim($suma["acctcode"][$h]);
                            $suma_dr =  round(floatval(str_replace(",", "", $suma["debit"][$h])), 2);
                            $suma_cr =  round(floatval(str_replace(",", "", $suma["credit"][$h])), 2);
                            $suma_vat = round(floatval(str_replace(",", "", $suma["sunvat"][$h])), 2);
                            $sumtotalcr += $suma_cr;
                            $sumtotaldr += $suma_dr;

                            $suma_cr -= $suma_vat;
                            $sumtotalvat += $suma_vat;

                            foreach ($newcoa as &$nc) {
                                $comp_acde = trim($nc["acctcode"]);
                                if ($comp_acde == $suma_acde) {
                                    $newdr = round(floatval(str_replace(",", "", $nc["debit"])), 2) + $suma_dr;
                                    $newcr = round(floatval(str_replace(",", "", $nc["credit"])), 2) + $suma_cr;
                                    $nc["debit"] = $newdr;
                                    $nc["credit"] = $newcr;
                                    break;
                                }
                            }
                        }
                    }
                }

                foreach ($newcoa as &$nc) {
                    $comp_acde = trim($nc["acctcode"]);
                    if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                    if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                    if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotalcrypt;
                    if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
                    if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotalintecrypt;
                }

                $acde = array();

                foreach ($newcoa as $key => $row) {
                    $acde[$key] = $row["acctcode"];
                }

                array_multisort($acde, SORT_ASC, $newcoa);

                foreach ($newcoa as $row) {
                    $acctcode = $row["acctcode"];
                    $acctname = $row["acctname"];
                    $debit = round(floatval($row["debit"]), 2);
                    $credit = round(floatval($row["credit"]), 2);

                    if ($debit == 0) $pdr = "";
                    else $pdr = number_format($debit, 2);
                    if ($credit == 0) $pcr = "";
                    else $pcr = number_format($credit, 2);

                    if ($pdr != "" || $pcr != "") {
                        $acct[] = ["acctcode" => $acctcode, "acctname" => $acctname, "pdr" => $pdr, "pcr" => $pcr];
                    }
                }

                if ($mybr != "xxx") {
                    //-- Gross profit computation - LOT
                    $rs = CRJLotDetail::select(
                        'fin_tbl_crjlot_detail.orsource',
                        'fin_tbl_crjlot_detail.areaid',
                        'fin_tbl_crjlot_detail.areaname',
                        'fin_tbl_crjlot_detail.contractyear'
                    )
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                        ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                        ->orderBy('fin_tbl_crjlot_detail.contractyear')
                        ->orderBy('fin_tbl_crjlot_detail.orsource')
                        ->orderBy('fin_tbl_crjlot_detail.areaname')
                        ->distinct()
                        ->get();

                    $prevorsrc = "";
                    $prevareaid = "";
                    $header = 0;
                    $gcol11 = 0;
                    $gcol21 = 0;
                    $gcol31 = 0;
                    $gcol41 = 0;
                    $gcol51 = 0;
                    $gcol61 = 0;
                    $gcol71 = 0;
                    $gcol81 = 0;
                    $gcol91 = 0;
                    $gcol101 = 0;
                    $gcolx1 = 0;

                    $col11 = 0;
                    $col21 = 0;
                    $col31 = 0;
                    $col41 = 0;
                    $col51 = 0;
                    $col61 = 0;
                    $col71 = 0;
                    $col81 = 0;
                    $col91 = 0;
                    $col101 = 0;
                    $colx1 = 0;

                    $plan_body1 = [];
                    $subtotal = [];
                    $total = [];
                    $data = [];

                    foreach ($rs as $row) {
                        $orsrc = trim($row["orsource"]);
                        if ($orsrc == $dis_source) {
                            $areaid = trim($row["areaid"]);
                            $areaname = trim($row["areaname"]);
                            $contyear = $row["contractyear"];
                            $gpr = 0.5;
                            $devcost = 3000;
                            $disc = 0;
                            $cashlot = 0;
                            $cash = 0;
                            $fp = 0;
                            $dp = 0;
                            $inst = 0;

                            if ($header > 0) {
                                if ($prevareaid != $areaid) {
                                    $subtotal[] = [
                                        "col11" => $col11,
                                        "col21" => $col21,
                                        "col31" => $col31,
                                        "col41" => $col41,
                                        "col51" => $col51,
                                        "col61" => $col61,
                                        "col71" => $col71,
                                        "col81" => $col81,
                                        "col91" => $col91,
                                        "col101" => $col101,
                                        "colx1" => $colx1
                                    ];

                                    $col11 = 0;
                                    $col21 = 0;
                                    $col31 = 0;
                                    $col41 = 0;
                                    $col51 = 0;
                                    $col61 = 0;
                                    $col71 = 0;
                                    $col81 = 0;
                                    $col91 = 0;
                                    $col101 = 0;
                                    $colx1 = 0;
                                }
                            }

                            if ($prevareaid != $areaid) {
                                $prevareaid = $areaid;
                                if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                                $data[] = ['area' => $orsrc . " - " . $areaname];
                            }

                            //-- GPR and DevCost
                            $rsgpr = areaGPR::where('brcode', $brcode)
                                ->where('nyear', $contyear)
                                ->where('areaid', $areaid)
                                ->first();

                            if ($rsgpr) {
                                $gpr = round(floatval($rsgpr->gpr), 4);
                                $devcost = round(floatval($rsgpr->devcost), 2);
                            }

                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;

                                    $rsgpr = areaGPR::where('brcode', $brcode)
                                        ->where('nyear', $myprevyear)
                                        ->where('areaid', $areaid)
                                        ->first();

                                    if ($rsgpr) {
                                        $gpr = round(floatval($rsgpr->gpr), 4);
                                        $devcost = round(floatval($rsgpr->devcost), 2);
                                    }
                                }
                            }

                            //-- Cash
                            $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";

                            // Laravel equivalent:
                            $rstotal = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->sum('principal');

                            $cash = is_null($rstotal) ? 0 : round(floatval($rstotal), 2);


                            $rscount = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->get();

                            $cashlot = 0;

                            foreach ($rscount as $rslote) {
                                $dis_lotid = explode("-", $rslote["lotid"]);
                                if (count($dis_lotid) > 3) {
                                    $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                                    $perlot50 = round(floatval($rslote["lotprice"]) * 0.775, 2);
                                    $perdisc = round(floatval($rslote["principal"]) / $pernolots, 2);
                                    $perprin = round(floatval($rslote["principal"]), 2);

                                    if ($perdisc < $perlot50) { //-- butal
                                        $perlot1 = round(floatval($rslote["lotprice"]), 2) - 15000;
                                        for ($i = 1; $i <= $pernolots; $i++) {
                                            $est1 = $perlot1 * $i;
                                            $est2 = round(floatval($rslote["lotprice"]), 2) * $i;
                                            if ($perprin >= $est1 && $perprin <= $est2) {
                                                $cashlot += $i;
                                                break;
                                            }
                                        }
                                    } else $cashlot += $pernolots;
                                } else $cashlot++;
                            }

                            $rstotal = CRJLotDetail::selectRaw('SUM(addlot) as total1, SUM(dedlot) as total2, SUM(newpcf) as total3')
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('brcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->first();

                            $cashlot1 = is_null($rstotal->total1) ? 0 : intval($rstotal->total1);
                            $cashlot2 = is_null($rstotal->total2) ? 0 : intval($rstotal->total2);
                            $cashlot3 = is_null($rstotal->total3) ? 0 : intval($rstotal->total3);

                            $cash_pcf = round($cash * 0.1, 2);
                            if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                            $cash_vat = $cash - round($cash / 1.12, 2);
                            $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                            $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                            $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                            //-- Discount
                            $discyear1 = 0;
                            $discyear2 = 0;
                            $disc = 0;

                            $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->where('brcode', $brcode)
                                ->get();

                            if ($rsornya->count() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya["orsource"];
                                    $disgrp_ornum = $rownya["ornumber"];
                                    $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                    $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                    $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                                        ->where('orsource', $disgrp_orsrc)
                                        ->where('ornumber', $disgrp_ornum)
                                        ->first();

                                    if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                }
                            }

                            //-- FP
                            $fp = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'fp')
                                ->where('contractyear', $contyear)
                                ->sum('principal');

                            $fp = is_null($fp) ? 0 : round(floatval($fp), 2);

                            //-- DP
                            $dp = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'dp')
                                ->sum('principal');
                            $dp = is_null($dp) ? 0 : round(floatval($dp), 2);

                            //-- Installment
                            $inst = CRJLotDetail::where('brcode', $brcode)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->where('contractyear', $contyear)
                                ->where('paytype', 'installment')
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->sum('principal');
                            $inst = is_null($inst) ? 0 : round(floatval($inst), 2);

                            $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                            $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                            $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                            $col1 = $cash == 0 ? "-" : number_format($cash, 2);
                            $col2 = ($cash_pcf + $cash_vat) == 0 ? "-" : number_format($cash_pcf + $cash_vat, 2);
                            $col3 = $cash_dev == 0 ? "-" : number_format($cash_dev, 2);
                            $col4 = $cash_grossprofit == 0 ? "-" : number_format($cash_grossprofit, 2);
                            $col5 = $dp == 0 ? "-" : number_format($dp, 2);
                            $col6 = $fp == 0 ? "-" : number_format($fp, 2);
                            $col7 = $inst == 0 ? "-" : number_format($inst, 2);
                            $col8 = ($inst_pcf + $inst_vat) == 0 ? "-" : number_format($inst_pcf + $inst_vat, 2);
                            $col9a = ($dp + $fp + $inst) == 0 ? "-" : number_format($dp + $fp + $inst, 2);
                            $coldisc = $disc == 0 ? "-" : number_format($disc, 4);
                            $col9 = $gpr == 0 ? "-" : number_format($gpr, 4);
                            $col10 = $inst_grossprofit == 0 ? "-" : number_format($inst_grossprofit, 2);

                            $col11 += $cash;
                            $col21 += ($cash_pcf + $cash_vat);
                            $col31 += $cash_dev;
                            $col41 += $cash_grossprofit;
                            $col51 += $dp;
                            $col61 += $fp;
                            $col71 += $inst;
                            $col81 += ($inst_pcf + $inst_vat);
                            $col101 += $inst_grossprofit;
                            $col91 += $dp + $fp + $inst;
                            $colx1 += $disc;

                            $gcol11 += $cash;
                            $gcol21 += ($cash_pcf + $cash_vat);
                            $gcol31 += $cash_dev;
                            $gcol41 += $cash_grossprofit;
                            $gcol51 += $dp;
                            $gcol61 += $fp;
                            $gcol71 += $inst;
                            $gcol81 += ($inst_pcf + $inst_vat);
                            $gcol101 += $inst_grossprofit;
                            $gcol91 += $dp + $fp + $inst;
                            $gcolx1 += $disc;

                            //-- Realization
                            $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($contyear >= 1976) {
                                $plan_body1[] = [
                                    'contyear' => $contyear,
                                    'col1' => $col1,
                                    'col2' => $col2,
                                    'col3' => $col3,
                                    'col4' => $col4,
                                    'col5' => $col5,
                                    'col6' => $col6,
                                    'col7' => $col7,
                                    'col9a' => $col9a,
                                    'coldisc' => $coldisc,
                                    'col8' => $col8,
                                    'col9' => $col9,
                                    'col10' => $col10
                                ];
                            }
                            $header++;
                        }
                    }

                    $subtotal[] = [
                        "col11" => $col11,
                        "col21" => $col21,
                        "col31" => $col31,
                        "col41" => $col41,
                        "col51" => $col51,
                        "col61" => $col61,
                        "col71" => $col71,
                        "col81" => $col81,
                        "col91" => $col91,
                        "col101" => $col101,
                        "colx1" => $colx1
                    ];

                    $total[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101,
                        "gcolx1" => $gcolx1
                    ];


                    //-- Gross profit computation - PLAN
                    $planbody1 = "";
                    $planfooter1 = "";
                    $disyr = date("Y");
                    $gcol11 = 0;
                    $gcol21 = 0;
                    $gcol31 = 0;
                    $gcol41 = 0;
                    $gcol51 = 0;
                    $gcol61 = 0;
                    $gcol71 = 0;
                    $gcol81 = 0;
                    $gcol91 = 0;
                    $gcol101 = 0;

                    $col11 = 0;
                    $col21 = 0;
                    $col31 = 0;
                    $col41 = 0;
                    $col51 = 0;
                    $col61 = 0;
                    $col71 = 0;
                    $col81 = 0;
                    $col91 = 0;
                    $col101 = 0;

                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_triv = 0.5;
                        $devcost_triv = 3000;

                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE')
                            ->where('nyear', $yr)
                            ->first();

                        if ($rsgpr) {
                            $gpr_triv = round(floatval($rsgpr->gpr), 4);
                            $devcost_triv = round(floatval($rsgpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;

                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE')
                                    ->where('nyear', $myprevyear)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr_triv = round(floatval($rsgpr->gpr), 4);
                                    $devcost_triv = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        //-- Cash
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }

                        //-- DP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }

                        //-- FP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }

                        //-- MI
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            $total_vat_plan += $cash_vat;

                            $col1 = ($totalcr1 - $totaldr1) == 0 ? "-" : number_format($totalcr1 - $totaldr1, 2);
                            $col2 = $cash_vat == 0 ? "-" : number_format($cash_vat, 2);
                            if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? "-" : number_format($cash_cost, 2);
                            else $col3 = "-";
                            if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? "-" : number_format($cash_profit, 2);
                            else $col4 = "-";

                            $col5 = ($totalcr2 - $totaldr2) == 0 ? "-" : number_format($totalcr2 - $totaldr2, 2);
                            $col6 = ($totalcr3 - $totaldr3) == 0 ? "-" : number_format($totalcr3 - $totaldr3, 2);
                            $col7 = ($totalcr4 - $totaldr4) == 0 ? "-" : number_format($totalcr4 - $totaldr4, 2);

                            $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                            $col7a = $col7a1 == 0 ? "-" : number_format($col7a1, 2);

                            $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                            $inst_gpr = $gpr_triv;
                            $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                            $col8 = $inst_vat == 0 ? "-" : number_format($inst_vat, 2);
                            $col9 = $inst_gpr == 0 ? "-" : number_format($inst_gpr, 4);
                            $col10 = $inst_profit == 0 ? "-" : number_format($inst_profit, 2);

                            $col11 += ($totalcr1 - $totaldr1);
                            $col21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $col31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $col41 += $cash_profit;
                            $col51 += ($totalcr2 - $totaldr2);
                            $col61 += ($totalcr3 - $totaldr3);
                            $col71 += ($totalcr4 - $totaldr4);
                            $col81 += $col7a1;
                            $col91 += $inst_vat;
                            $col101 += $inst_profit;

                            $gcol11 += ($totalcr1 - $totaldr1);
                            $gcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $gcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $gcol41 += $cash_profit;
                            $gcol51 += ($totalcr2 - $totaldr2);
                            $gcol61 += ($totalcr3 - $totaldr3);
                            $gcol71 += ($totalcr4 - $totaldr4);
                            $gcol81 += $col7a1;
                            $gcol91 += $inst_vat;
                            $gcol101 += $inst_profit;
                            $total_vat_plan += $inst_vat;

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($yr >= 1976) {
                                $plan_body1[] = [
                                    'yr' => $yr,
                                    'col1' => $col1,
                                    'col2' => $col2,
                                    'col3' => $col3,
                                    'col4' => $col4,
                                    'col5' => $col5,
                                    'col6' => $col6,
                                    'col7' => $col7,
                                    'col7a' => $col7a,
                                    'col8' => $col8,
                                    'col9' => $col9,
                                    'col10' => $col10
                                ];
                            }
                        }
                    }

                    $plan_total1[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101
                    ];

                    //-- Plus
                    $disyr = date("Y");
                    $plan_body2 = [];
                    $col11 = 0;
                    $col21 = 0;
                    $col31 = 0;
                    $col41 = 0;
                    $col51 = 0;
                    $col61 = 0;
                    $col71 = 0;
                    $col81 = 0;
                    $col91 = 0;
                    $col101 = 0;

                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_plus = 0.5;
                        $devcost_plus = 3000;
                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE PLUS')
                            ->where('nyear', $yr)
                            ->first();
                        if ($rsgpr) {
                            $gpr_plus = round(floatval($rsgpr->gpr), 4);
                            $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;

                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE PLUS')
                                    ->where('nyear', $myprevyear)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr_plus = round(floatval($rsgpr->gpr), 4);
                                    $devcost_plus = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        //-- Cash
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }

                        //-- DP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }

                        //-- FP
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }

                        //-- MI
                        $rstotal = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
                            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.orsource', $dis_source)
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.remarks', '<>', '')
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->whereNotNull('fin_tbl_crjsundries.remarks')
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;

                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {

                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            $total_vat_plan += $cash_vat;

                            $col1 = ($totalcr1 - $totaldr1) == 0 ? "-" : number_format($totalcr1 - $totaldr1, 2);
                            $col2 = $cash_vat == 0 ? "-" : number_format($cash_vat, 2);
                            if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? "-" : number_format($cash_cost, 2);
                            else $col3 = "-";
                            if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? "-" : number_format($cash_profit, 2);
                            else $col4 = "-";

                            $col5 = ($totalcr2 - $totaldr2) == 0 ? "-" : number_format($totalcr2 - $totaldr2, 2);
                            $col6 = ($totalcr3 - $totaldr3) == 0 ? "-" : number_format($totalcr3 - $totaldr3, 2);
                            $col7 = ($totalcr4 - $totaldr4) == 0 ? "-" : number_format($totalcr4 - $totaldr4, 2);

                            $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                            $col7a = $col7a1 == 0 ? "-" : number_format($col7a1, 2);

                            $inst_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                            $inst_gpr = $gpr_plus;
                            $inst_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $inst_vat) * $inst_gpr, 2);

                            $col8 = $inst_vat == 0 ? "-" : number_format($inst_vat, 2);
                            $col9 = $inst_gpr == 0 ? "-" : number_format($inst_gpr, 4);
                            $col10 = $inst_profit == 0 ? "-" : number_format($inst_profit, 2);

                            $col11 += ($totalcr1 - $totaldr1);
                            $col21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $col31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $col41 += $cash_profit;
                            $col51 += ($totalcr2 - $totaldr2);
                            $col61 += ($totalcr3 - $totaldr3);
                            $col71 += ($totalcr4 - $totaldr4);
                            $col81 += $col7a1;
                            $col91 += $inst_vat;
                            $col101 += $inst_profit;

                            $gcol11 += ($totalcr1 - $totaldr1);
                            $gcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $gcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $gcol41 += $cash_profit;
                            $gcol51 += ($totalcr2 - $totaldr2);
                            $gcol61 += ($totalcr3 - $totaldr3);
                            $gcol71 += ($totalcr4 - $totaldr4);
                            $gcol81 += $col7a1;
                            $gcol91 += $inst_vat;
                            $gcol101 += $inst_profit;
                            $total_vat_plan += $inst_vat;

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            $totaloutput += $cash_vat + $inst_vat;

                            if ($yr >= 1976) {
                                $plan_body2[] = [
                                    'yr' => $yr,
                                    'col1' => $col1,
                                    'col2' => $col2,
                                    'col3' => $col3,
                                    'col4' => $col4,
                                    'col5' => $col5,
                                    'col6' => $col6,
                                    'col7' => $col7,
                                    'col7a' => $col7a,
                                    'col8' => $col8,
                                    'col9' => $col9,
                                    'col10' => $col10
                                ];
                            }
                        }
                    }

                    $plan_body_total2[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51,
                        "gcol61" => $gcol61,
                        "gcol71" => $gcol71,
                        "gcol81" => $gcol81,
                        "gcol91" => $gcol91,
                        "gcol101" => $gcol101
                    ];


                    if (count($plan_body1) > 0 || $plan_body2 != "") {
                        $plan_body_total2[] = [
                            "gcol11" => $gcol11,
                            "gcol21" => $gcol21,
                            "gcol31" => $gcol31,
                            "gcol41" => $gcol41,
                            "gcol51" => $gcol51,
                            "gcol61" => $gcol61,
                            "gcol71" => $gcol71,
                            "gcol81" => $gcol81,
                            "gcol91" => $gcol91,
                            "gcol101" => $gcol101
                        ];
                    }
                }

                //-- DISCOUNTS
                $rs = CRJLotDetail::select(
                    'fin_tbl_crjlot_detail.orsource',
                    'fin_tbl_crjlot_detail.areaid',
                    'fin_tbl_crjlot_detail.areaname',
                    'fin_tbl_crjlot_detail.contractyear'
                )
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->whereRaw("bookcode <> ?", [$brcode]);
                    })
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                    ->where('fin_tbl_crjhead.brcode', $brcode)
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->distinct()
                    ->get();

                $prevorsrc = "";
                $prevareaid = "";
                $header = 0;
                $printba = "no";
                $gcol11 = 0;
                $gcol21 = 0;
                $gcol31 = 0;
                $gcol41 = 0;
                $gcol51 = 0;
                $col11 = 0;
                $col21 = 0;
                $col31 = 0;
                $col41 = 0;
                $col51 = 0;

                foreach ($rs as $row) {
                    $orsrc = trim($row["orsource"]);

                    if ($orsrc == $dis_source) {
                        $areaid = trim($row["areaid"]);
                        $areaname = trim($row["areaname"]);
                        $contyear = $row["contractyear"];
                        $gpr = 0.5;
                        $devcost = 3000;
                        $cashlot = 0;
                        $cash = 0;
                        $fp = 0;
                        $dp = 0;
                        $inst = 0;

                        if ($header > 0) {
                            if ($prevareaid != $areaid) {
                                $dicount_subtotal[] = [
                                    "col11" => $col11,
                                    "col21" => $col21,
                                    "col31" => $col31,
                                    "col41" => $col41,
                                    "col51" => $col51
                                ];

                                $col11 = 0;
                                $col21 = 0;
                                $col31 = 0;
                                $col41 = 0;
                                $col51 = 0;
                            }
                        }

                        if ($prevareaid != $areaid) {
                            $prevareaid = $areaid;
                            if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                            $data[] = ['area' => $areaid . " - " . $areaname];
                        }

                        /*
                        502 210 - rebates
                        503 370 - interment
                        503 380 - senior
                        600 480 - employee
                        */

                        //-- GPR and DevCost
                        $rsgpr = areaGPR::where('brcode', $brcode)
                            ->where('nyear', $contyear)
                            ->where('areaid', $areaid)
                            ->first();

                        if ($rsgpr) {
                            $gpr = round(floatval($rsgpr->gpr), 4);
                            $devcost = round(floatval($rsgpr->devcost), 2);
                        }

                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $rsgpr = areaGPR::where('brcode', $brcode)
                                    ->where('nyear', $myprevyear)
                                    ->where('areaid', $areaid)
                                    ->first();

                                if ($rsgpr) {
                                    $gpr = round(floatval($rsgpr->gpr), 4);
                                    $devcost = round(floatval($rsgpr->devcost), 2);
                                }
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;

                        $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                            ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->where('acctcode', '502 210')
                            ->where('orsource', $orsrc)
                            ->where('brcode', $brcode)
                            ->get();

                        if ($rsornya) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $rstotalnya = CRJLotDetail::select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->first();

                                if ($rstotalnya && trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                                    $discyear += $discyear1 - $discyear2;
                                }
                            }
                        }

                        if ($discyear != 0) {
                            $printba = "yes";
                            $disc_pcf = round($discyear * 0.1, 2);
                            $disc_vat = $discyear - round($discyear / 1.12, 2);
                            $disc_netofpcfvat = $discyear - ($disc_pcf + $disc_vat);
                            $disc_gpr = round($disc_netofpcfvat * $gpr, 2);
                            $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                            $total_vat_disc += $disc_vat;
                            $totaldiscount += $disc_gpr;

                            $col1 = $discyear == 0 ? "-" : number_format($discyear, 2);
                            $col2 = ($disc_pcf + $disc_vat) == 0 ? "-" : number_format($disc_pcf + $disc_vat, 2);
                            $col3 = $disc_netofpcfvat == 0 ? "-" : number_format($disc_netofpcfvat, 2);
                            $col4 = $gpr == 0 ? "-" : number_format($gpr, 4);
                            $col5 = $disc_gpr == 0 ? "-" : number_format($disc_gpr, 2);
                            $col6 = $disc_netdisc == 0 ? "-" : number_format($disc_netdisc, 2);

                            $col11 += $discyear;
                            $col21 += ($disc_pcf + $disc_vat);
                            $col31 += $disc_netofpcfvat;
                            $col41 += $disc_gpr;
                            $col51 += $disc_netdisc;

                            $gcol11 += $discyear;
                            $gcol21 += ($disc_pcf + $disc_vat);
                            $gcol31 += $disc_netofpcfvat;
                            $gcol41 += $disc_gpr;
                            $gcol51 += $disc_netdisc;

                            $dicount[] = [
                                'contyear' => $contyear,
                                'col1' => $col1,
                                'col2' => $col2,
                                'col3' => $col3,
                                'col4' => $col4,
                                'col5' => $col5,
                                'col6' => $col6
                            ];


                            $header++;
                        }
                    }
                }

                if ($printba != "no") {
                    $dicount_subtotal[] = [
                        "col11" => $col11,
                        "col21" => $col21,
                        "col31" => $col31,
                        "col41" => $col41,
                        "col51" => $col51
                    ];

                    $dicount_gtotal[] = [
                        "gcol11" => $gcol11,
                        "gcol21" => $gcol21,
                        "gcol31" => $gcol31,
                        "gcol41" => $gcol41,
                        "gcol51" => $gcol51
                    ];
                }
            }
        }

        // return [
        //     'data' => $data,
        //     'plan' => $plan_body1,
        //     'plan_total' => $plan_total1,
        //     'plan2' => $plan_body2,
        //     'plan2_total' => $plan_body_total2,
        //     'dicount' => $dicount,
        //     'dicount_subtotal' => $dicount_subtotal,
        //     'dicount_gtotal' => $dicount_gtotal,
        //     'total_vat_plan' => $total_vat_plan,
        //     'total_vat_disc' => $total_vat_disc,
        //     'totaloutput' => $totaloutput,
        //     'totaldiscount' => $totaldiscount,
        //     'totalgprplan' => $totalgprplan
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.crj-lot',
            ['header' => $header, 'data' => $data]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('crj_' . $end_period . ".pdf");
    }

    public function CRJPrinting2(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $company_code = $request->company_code;
        $brcode = $request->brcode;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserId = $request->UserId;


        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $totaldiscount = 0;
        $totalgprlot = 0;

        $jvno = date("Y-m", strtotime($start_period));

        $repyear = date("Y", strtotime($end_period));

        // CRJ DATA
        $crjdata = array();

        $crj_details = CRJHead::select(
            'uid',
            'orsource',
            'ornumber',
            'orstatus',
            'payee'
        )
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                    ->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                    ->orWhere(function ($query) use ($brcode) {
                        $query->where('fin_tbl_crjhead_1.brcode', '=', $brcode)
                            ->where('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if (count($crj_details) <= 0) {
            return response('Cash Receipt Journal is not found.', 404);
        }

        // ACCOUNT CODES
        $newcoa = array();

        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (count($coa) <= 0) {
            return response('Account Codes is not found.', 404);
        }

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = $row['acctname'];

            $acctname = is_null($acctname) ? "" : trim(str_replace("Ñ", "N", $acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // START HERE
        $gpr = areaGPR::select('areaid', 'areaname', 'bookcode')
            ->where('brcode', '=', $brcode)
            ->where('expansion', '=', 1)
            ->distinct()
            ->get();

        if (count($gpr) <= 0) {
            return response('Area Gross Profit is not found.', 404);
        }

        $bookcode = $gpr[0]->bookcode;

        // GET BRANCH
        $branch_details = $this->getBranch($brcode);
        $orsrcs = array();
        $dbase = "IARS_" . $brcode;

        foreach ($gpr as $data) {
            $areaid = trim($data["areaid"]);

            $crj_details = CRJHead::select(
                'uid',
                'orsource',
                'ornumber',
                'orstatus',
                'payee',
            )
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            // LOOP THROUGH CRJ DATA
            foreach ($crj_details as $details) {
                $orsource = $details["orsource"];
                $ornumber = $details["ornumber"];
                $payee = str_replace("`", "'", ucwords(trim($details["payee"])));
                $headuid = $details["uid"];
                $orstatus = $details["orstatus"];

                $or_details = CRJHead::select('contractnumber', 'ordate', 'amount')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('areaid', $areaid)
                    ->where('brcode', $brcode)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $contnumber = trim($or_details?->contractnumber);
                $ordate = !empty($or_details->ordate) ? date('Y-m-d', strtotime($or_details->ordate)) : "";
                $amount =  !empty($or_details->amount) ? round(floatval($or_details->amount), 2) : 0;

                // CHECK IF CONTRACT IS EPI
                $epi = SJHead::select('epi')
                    ->where('contno', $contnumber)
                    ->where('brcode', $brcode)
                    ->where('epi', 1)
                    ->first();

                if (empty($epi)) {
                    // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                    $epi = DB::table("$dbase.dbo.tLots")
                        ->where('ContractNumber', trim($contnumber))
                        ->where('BrCode', $brcode)
                        ->where('epiTag', 1)
                        ->first();
                }

                $cntype = !empty($epi) ? "epi" : "";
                $coltype =
                    $principal =
                    $interest =
                    $intvat =
                    $acctcode =
                    $debit =
                    $credit =
                    $sunvat = array();

                if ($or_details) {

                    $crj_lot_details = CRJLot::select('uid', 'paytype')
                        ->where('paytype', '<>', 'reserve')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('brcode', $brcode)
                        ->get();

                    if ($crj_lot_details) {

                        foreach ($crj_lot_details as $row2) {
                            array_push($coltype, $row2["paytype"]);

                            if (floatval($row2["principal"]) == 0) $p1 = 0;
                            else $p1 = (float) $row2["principal"];
                            if (floatval($row2["interest"]) == 0) $p2 = 0;
                            else $p2 = (float) $row2["interest"];
                            if (floatval($row2["vat"]) == 0) $p3 = 0;
                            else $p3 = (float) $row2["vat"];

                            $detailpri += floatval($row2["principal"]);
                            $detailint += floatval($row2["interest"]);

                            array_push($principal, $p1);
                            array_push($interest, $p2);
                            array_push($intvat, $p3);
                        }
                    }

                    $sundries = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('brcode', $brcode)
                        ->get();

                    if (count($sundries) > 0) {
                        foreach ($sundries as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            array_push($acctcode, $row3["acctcode"]);
                            if (floatval($row3["debit"]) == 0) $p1 = 0;
                            else $p1 = (float) $row3["debit"];
                            if (floatval($row3["credit"]) == 0) $p2 = 0;
                            else $p2 = (float) $row3["credit"];
                            if (floatval($row3["vat"]) == 0) $p3 = 0;
                            else $p3 = (float) $row3["vat"];

                            array_push($debit, $p1);
                            array_push($credit, $p2);
                            array_push($sunvat, $p3);

                            for ($i = 0; $i < count($newcoa); $i++) {
                                $comp_acde = trim($newcoa[$i]["acctcode"]);
                                if ($comp_acde == $dis_acde) {
                                    $newdr = round(floatval(str_replace(",", "", $newcoa[$i]["debit"])), 2) + $dis_debit;
                                    $newcr = round(floatval(str_replace(",", "", $newcoa[$i]["credit"])), 2) + $dis_credit;
                                    break;
                                }
                            }
                        }
                    }
                }

                $data = [
                    "brcode"    => $brcode,
                    "orsrc"     => $orsource,
                    "ordate"    => $ordate,
                    "ornum"     => $ornumber,
                    "contnum"   => $contnumber,
                    "payee"     => $payee,
                    "amount"    => $amount,
                    "paytype"   => $coltype,
                    "principal" => $principal,
                    "interest"  => $interest,
                    "acctcode"  => $acctcode,
                    "debit"     => $debit,
                    "credit"    => $credit,
                    "uid"       => $headuid,
                    "orstatus"  => $orstatus,
                    "intvat"    => $intvat,
                    "sunvat"    => $sunvat,
                    "cntype"    => $cntype
                ];

                array_push($crjdata, $data);

                if (!in_array($orsource, $orsrcs)) {
                    array_push($orsrcs, $orsource);
                }
            }
        }

        // START PRINTING
        $lot_data = $plan_data = $plus_data = $discount_data = array();
        $orsource_data = $or_source_data = array();

        foreach ($orsrcs as $orsc) {
            $dis_source = trim($orsc);
            $dis_srcname = "";

            $source_name = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->first();

            if (!empty($source_name)) {
                $dis_srcname = is_null($source_name->sourcename) ? "" :
                    strtoupper(trim($source_name->sourcename));
            }

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;
            $granddr = 0;
            $grandcr = 0;
            $grandevat = 0;
            $totalprincipal = 0;
            $totalinterest = 0;

            foreach ($crjdata as $data) {
                if (trim($orsc) == $dis_source) {
                    $dis_evat = 0;

                    foreach ($data['acctcode'] as $acctcode) {
                        $acctcode = trim($acctcode);
                    }
                    foreach ($data["intvat"] as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($data["sunvat"] as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                    }

                    if (trim($data["orstatus"]) == "CANCELLED") $contnumprint = $data["orstatus"];
                    else $contnumprint = $data["contnum"];

                    if ($dis_evat == 0) $myevat = 0;
                    else $myevat = round($dis_evat, 2);

                    array_push($or_source_data, [
                        'ordate' => $data['ordate'],
                        'ornum' => $data['ornum'],
                        'contnum' => $contnumprint,
                        'payee' => $data['payee'],
                        'paytype' => $data['paytype'],
                        'principal' => $data['principal'],
                        'interest' => $data['interest'],
                        'acctcode' => $data['acctcode'],
                        'debit' => $data['debit'],
                        'credit' => $data['credit'],
                        'evat' => $myevat,
                    ]);

                    foreach ($data['principal'] as $x1) {
                        $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                        $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($data['interest'] as $x1) {
                        $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                        $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($data['debit'] as $x1) {
                        $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                        $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($data['credit'] as $x1) {
                        $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                }
            }

            $summary_orsource = [
                'principal' => (float) $totalprincipal,
                'interest' => (float) $totalinterest,
                'debit' => (float) $detaildr,
                'credit' => (float) $detailcr,
                'evat' => (float) $grandevat,
            ];

            $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

            $grandcr += $totalprincipal + $totalinterest;

            // BOOK ENTRIES
            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotalprin = 0;
            $sumtotalcrypt = 0;
            $sumtotalinte = 0;
            $sumtotalintecrypt = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($crjdata as $suma) {
                if (trim($suma["orsrc"]) == $dis_source) {

                    $cntype = $suma["cntype"];

                    foreach ($suma["principal"] as $x1) {
                        $x1 = round(floatval(str_replace(",", "", $x1)), 2);
                        if ($cntype == "epi") {
                            $sumtotalcrypt += $x1;
                        } else {
                            $sumtotalprin += $x1;
                        }
                        $sumtotalcr += $x1;
                    }
                    foreach ($suma["interest"] as $x1) {
                        $x1 = round(floatval(str_replace(",", "", $x1)), 2);
                        if ($cntype == "epi") {
                            $sumtotalintecrypt += $x1;
                        } else {
                            $sumtotalinte += $x1;
                        }
                        $sumtotalcr += $x1;
                    }
                    foreach ($suma["intvat"] as $x1) {
                        $x1 = round(floatval(str_replace(",", "", $x1)), 2);
                        if ($cntype == "epi") {
                            $sumtotalintecrypt -= $x1;
                        } else {
                            $sumtotalinte -= $x1;
                        }
                        $sumtotalvat += $x1;
                    }
                    for ($h = 0; $h < count($suma["acctcode"]); $h++) {
                        $suma_acde = trim($suma["acctcode"][$h]);
                        $suma_dr =  round(floatval(str_replace(",", "", $suma["debit"][$h])), 2);
                        $suma_cr =  round(floatval(str_replace(",", "", $suma["credit"][$h])), 2);
                        $suma_vat = round(floatval(str_replace(",", "", $suma["sunvat"][$h])), 2);
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);
                            if ($comp_acde == $suma_acde) {
                                $newdr = round(floatval(str_replace(",", "", $nc["debit"])), 2) + $suma_dr;
                                $newcr = round(floatval(str_replace(",", "", $nc["credit"])), 2) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }
            }

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotalcrypt;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
                if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotalintecrypt;
            }

            $acde = array();
            $accounts = array();

            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }

            array_multisort($acde, SORT_ASC, $newcoa);

            $accounts_data = $summary_accounts = array();

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = round(floatval($row["debit"]), 2);
                $credit = round(floatval($row["credit"]), 2);

                if ($debit == 0) $pdr = 0;
                else $pdr = round($debit, 2);
                if ($credit == 0) $pcr = 0;
                else $pcr = round($credit, 2);

                if ($pdr != 0 || $pcr != 0) {
                    array_push($accounts_data, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr
                    ]);
                }
            }

            // ACCOUNTS SUMMARY
            if (count($accounts_data) > 0) {
                $summary_accounts = [
                    'debit' => (float) $sumtotaldr,
                    'credit' => (float) $sumtotalcr
                ];

                $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
            }

            // SUMMARY HERE
            $totaldr1 = $totalcr1 = $totaldr2 = $totalcr2 = $totaldr3 = $totalcr3 = $totaldr4 = $totalcr4 = 0;
            $contyear = date("Y");
            $gpc = $jv1_info = $jv3_info = array();
            $totaloutput = $totalgprplan = 0;
            $header = 0;
            $total_vat_disc = 0;
            $total_vat_plan = 0;

            if ($company_code != "xxx") {
                // GROSS PROFIT COMPUTATION - LOT
                $this->grossProfitComputationLot($brcode, $areaid, $start_period, $end_period, $dis_source, $repyear, $lot_data, $totalgprlot, $totaloutput);
                // GROSS PROFIT COMPUTATION - PLAN
                $this->grossProfitComputationPlan($brcode, $repyear, $contyear, $start_period, $end_period, $areaid, $dis_source, $plan_data, $totaloutput, $totalgprplan, $total_vat_plan);
                // GROSS PROFIT COMPUTATION - PLUS
                $this->groosProfitComputationPlus($brcode, $areaid, $repyear, $contyear, $dis_source, $start_period, $end_period, $plus_data, $plan_data);
                // DISCOUNT
                $this->getDiscount($brcode, $areaid, $start_period, $end_period, $repyear, $contyear, $total_vat_disc, $totaldiscount, $dis_source, $discount_data);

                $gpc = [
                    'lots' => $lot_data
                ];
                if (count($plan_data['data']) > 0) array_push($gpc, ['plan' => $plan_data]);
                if (count($plus_data['data']) > 0) array_push($gpc, ['plus' => $plus_data]);

                $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
                $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
                $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;

                $total_data = (object) [
                    'totalgprlot' => $totalgprlot,
                    'totalgprplan' =>  $totalgprplan,
                    'totaloutput' =>  $totaloutput,
                    'totaldiscount' =>  $totaldiscount,
                    'total_vat_disc' => $total_vat_disc,
                    'total_vat_plan' => $total_vat_plan,
                ];

                // CREATE JV
                $this->createJV($brcode, $bookcode, $start_period, $end_period, $total_data, $jvno, $jv1_info, $jv3_info);
            }
        }

        $jv_info[$jvno . '-1'] = $jv1_info;
        $jv_info[$jvno . '-3'] = $jv3_info;

        $header = [
            'draft' => '',
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => 'CASH RECEIPT JOURNAL',
            'branch_details' => $branch_details['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
        ];

        // return $orsource_data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function CRJPrinting11_09182018(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $company_code = $request->company_code;
        $brcode = $request->brcode;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserId = $request->UserId;

        $crj_data = array();
        $newcoa = array();
        $jv1_details = array();
        $jv3_details = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($start_period));

        $repyear = date("Y", strtotime($end_period));
        $curyear = date("Y", strtotime($start_period));

        $total_gpr_lot = 0;
        $total_gpr_plan = 0;
        $total_output = 0;
        $total_discount = 0;

        $remarks = trim($UserId) . " [" . date("mdYHi") . "]";

        // GET BRANCH DETAILS
        $branch_details = $this->getBranch($brcode);

        // GET CHART OF ACCOUNTS
        $newcoa = $this->getAccountCodes($brcode, $start_period, $end_period);

        // CRJ DATA
        $crj_data = array();

        $this->getCRJData($brcode, $start_period, $end_period, $newcoa, $crj_data);

        // OR SOURCES
        $orsource = CRJHead::select('orsource')
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('orsource')
            ->distinct()
            ->get();

        // if (count($orsource) <= 0) return;

        $orsource_data = $or_source_data = array();

        foreach ($orsource as $row) {
            $dis_source = trim($row["orsource"]);
            $dis_srcname = "";

            $orsource_details = ORSource::select('sourcename')
                ->where('sourcecode', $dis_source)
                ->first();

            if (!empty($orsource_details))
                $dis_srcname = is_null($orsource_details->sourcename) ? "" :
                    strtoupper(trim($orsource_details->sourcename));

            // DETAILS
            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;
            $granddr = 0;
            $grandcr = 0;
            $grand_evat = 0;
            $totalprincipal = 0;
            $totalinterest = 0;

            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            foreach ($crj_data as $row) {
                if (trim($row["orsrc"]) == $dis_source) {
                    foreach ($row['acctcode'] as $acctcode) {
                        $acctcode = trim($acctcode);
                    }
                    $dis_evat = 0;

                    if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                    else $contnumprint = $row["contnum"];

                    foreach ($row["intvat"] as $x1) {
                        $dis_evat += floatval(str_replace(",", "", $x1));
                        $grand_evat += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom - 4/15/25
                        $sumtotalinte -= floatval(str_replace(",", "", $x1));
                        $sumtotalvat += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["sunvat"] as $x1) {
                        $dis_evat += floatval(str_replace(",", "", $x1));
                        $grand_evat += floatval(str_replace(",", "", $x1));
                    }

                    if ($dis_evat == 0) $myevat = 0;
                    else $myevat = round($dis_evat, 2);

                    $data = [
                        'ordate'    => $row['ordate'],
                        'ornum'     => $row['ornum'],
                        'contnum'   => $contnumprint,
                        'payee'     => $row['payee'],
                        'paytype'   => $row['paytype'],
                        'principal' => $row['principal'],
                        'interest'  => $row['interest'],
                        'acctcode'  => $row['acctcode'],
                        'debit'     => $row['debit'],
                        'credit'    => $row['credit'],
                        'evat'      => $myevat,
                    ];

                    array_push($or_source_data, $data);

                    foreach ($row["principal"] as $x1) {
                        $totalprincipal += floatval(str_replace(",", "", $x1));
                        $detailpri += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom 4/15/25
                        $sumtotalprin += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["interest"] as $x1) {
                        $totalinterest += floatval(str_replace(",", "", $x1));
                        $detailint += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));

                        // dag dag ito from bottom 4/15/25
                        $sumtotalinte += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["debit"] as $x1) {
                        $detaildr += floatval(str_replace(",", "", $x1));
                        $granddr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row["credit"] as $x1) {
                        $detailcr += floatval(str_replace(",", "", $x1));
                        $grandcr += floatval(str_replace(",", "", $x1));
                    }

                    for ($h = 0; $h < count($row['acctcode']); $h++) {
                        $suma_acde = trim($row['acctcode'][$h]);
                        $suma_dr = floatval(str_replace(",", "", $row['debit'][$h]));
                        $suma_cr = floatval(str_replace(",", "", $row['credit'][$h]));
                        $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        //added evat sundries entry to total evat summary
                        if ($suma_acde == '200 500-01') {
                            $sumtotalvat += $suma_cr;
                        }

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);
                            if ($comp_acde == $suma_acde) {
                                $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
                                $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }
            }

            $summary_orsource = [
                'principal'     => (float) $detailpri,
                'interest'      => (float) $detailint,
                'debit'         => (float) $detaildr,
                'credit'        => (float) $detailcr,
                'evat'          => (float) $grand_evat,
            ];

            $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

            $grandcr += $totalprincipal + $totalinterest;

            $accounts_data = $summary_accounts = array();
            if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;

                $acctcode = $nc["acctcode"];
                $acctname = $nc["acctname"];
                $debit = floatval($nc["debit"]);
                $credit = floatval($nc["credit"]);

                if ($debit == 0) $pdr = 0;
                else $pdr = (float) $debit;
                if ($credit == 0) $pcr = 0;
                else $pcr = (float) $credit;

                if ($pdr != 0 || $pcr != 0) {
                    array_push($accounts_data, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ]);
                }
            }

            unset($nc);

            array_multisort(array_column($newcoa, 'acctcode'), SORT_ASC, $newcoa);

            if (count($accounts_data) > 0) {
                $summary_accounts = [
                    'debit'     => (float) $sumtotaldr,
                    'credit'    => (float) $sumtotalcr
                ];

                $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
            }

            // STARTS
            $gpc = array();
            $lot_details = $plan_details = $plus_details = $discount_details = array();

            if ($company_code != "xxx") {

                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = $this->getGrossProfitComputationLot($brcode, $start_period, $end_period, $dis_source, $repyear, $jv1_details, $total_output, $total_gpr_lot);
                $total_output += $lot_details['total_output'];
                $total_gpr_lot += $lot_details['total_gpr_lot'];

                // GROSS PROFIT COMPUTATION - PLAN
                $plan_details = $this->getGrossProfitComputationPlan($brcode, $lot_details['contyear'], $repyear, $dis_source, $start_period, $end_period, $total_vat_plan, $total_gpr_plan, $total_output, $jv1_details);
                $total_vat_plan += $plan_details['total_vat_plan'];
                $total_gpr_plan += $plan_details['total_gpr_plan'];
                $total_output += $plan_details['total_output'];

                // GROSS PROFIT COMPUTATION - PLUS
                $plus_details = $this->getGrossProfitComputationPlus($brcode, $start_period, $end_period, $lot_details['contyear'], $dis_source, $repyear, $total_output, $total_gpr_plan, $total_vat_plan, $jv1_details);
                $total_output += $plus_details['total_output'];
                $total_gpr_plan += $plus_details['total_gpr_plan'];
                $total_vat_plan += $plus_details['total_vat_plan'];

                if ($plan_details || $plus_details) {

                    $plus_grandtotal = [
                        'gcol11' => $plan_details['plan_grandtotal']['gcol11'] + $plus_details['plus_grandtotal']['gcol11'],
                        'gcol21' => $plan_details['plan_grandtotal']['gcol21'] + $plus_details['plus_grandtotal']['gcol21'],
                        'gcol31' => $plan_details['plan_grandtotal']['gcol31'] + $plus_details['plus_grandtotal']['gcol31'],
                        'gcol41' => $plan_details['plan_grandtotal']['gcol41'] + $plus_details['plus_grandtotal']['gcol41'],
                        'gcol51' => $plan_details['plan_grandtotal']['gcol51'] + $plus_details['plus_grandtotal']['gcol51'],
                        'gcol61' => $plan_details['plan_grandtotal']['gcol61'] + $plus_details['plus_grandtotal']['gcol61'],
                        'gcol71' => $plan_details['plan_grandtotal']['gcol71'] + $plus_details['plus_grandtotal']['gcol71'],
                        'gcol81' => $plan_details['plan_grandtotal']['gcol81'] + $plus_details['plus_grandtotal']['gcol81'],
                        'gcol91' => $plan_details['plan_grandtotal']['gcol91'] + $plus_details['plus_grandtotal']['gcol91'],
                        'gcol101' => $plan_details['plan_grandtotal']['gcol101'] + $plus_details['plus_grandtotal']['gcol101'],
                    ];
                }

                // GROSS PROFIT COMPUTATION - DISCOUNTS
                $discount_details = $this->getGrossProfitComputationDiscount($brcode, $start_period, $end_period, $dis_source, $repyear, $total_discount, $total_vat_disc);
                $total_discount += $discount_details['total_discount'];
                $total_vat_disc += $discount_details['total_vat_disc'];

                $gpc = [
                    'lots' => $lot_details['lot_gpr_data'],
                    'plan' => $plan_details['plan_gpr_data'],
                    'plus' => $plus_details['plus_gpr_data']
                ];
            }

            $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
            $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
            $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;
        }

        $jv1_info = $jv3_info = array();
        $jv_info[$jvno . '-1'] = $jv_info[$jvno . '-3'] = array();

        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_output > 0 || $total_discount > 0) {

            $jv1_data = $jv3_data = array();

            // JV #1 REALIZATION OF GPR
            if ($total_gpr_lot > 0) {
                $data = [
                    'acctcode'  => '200 400-01',
                    'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                    'debit'     => floatval($total_gpr_lot),
                    'credit'    => 0,
                ];

                array_push($jv1_data, $data);
            }


            if ($total_gpr_plan > 0) {
                $data = [
                    'acctcode'  => '200 400-02',
                    'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit'     => floatval($total_gpr_plan),
                    'credit'    => 0,
                ];

                array_push($jv1_data, $data);
            }

            if ($total_gpr_lot > 0 || $total_gpr_plan > 0) {
                if ($total_gpr_lot > 0) {
                    $data = [
                        'acctcode'  => '400 100-09',
                        'acctname'  => 'REALIZED GROSS PROFIT - LOT',
                        'debit'     => 0,
                        'credit'    => floatval($total_gpr_lot),
                    ];

                    array_push($jv1_data, $data);
                }

                if ($total_gpr_plan > 0) {
                    $data = [
                        'acctcode'  => '400 100-11',
                        'acctname'  => 'REALIZED GROSS PROFIT - PLAN',
                        'debit'     => 0,
                        'credit'    => floatval($total_gpr_plan),
                    ];

                    array_push($jv1_data, $data);
                }

                $jv1_summary = [
                    'debit'     => floatval($total_gpr_lot + $total_gpr_plan),
                    'credit'    => floatval($total_gpr_lot + $total_gpr_plan),
                ];

                $jv1_info = [
                    'data'      => $jv1_data,
                    'summary'   => $jv1_summary
                ];
            }

            // JV#3 ADJUSTMENT ON REBATES AND DISCOUNTS
            if ($total_output > 0 || $total_discount > 0) {
                $total_ugp_lot = $total_discount + $total_vat_disc + $total_output - $total_vat_plan;
                $total_ugp_plan = $total_vat_plan;

                if ($total_ugp_lot > 0) {
                    $data = [
                        'acctcode'  => '200 400-01',
                        'acctname'  => 'UNREALIZED GROSS PROFIT LOT',
                        'debit'     => floatval($total_ugp_lot),
                        'credit'    => 0,
                    ];

                    array_push($jv3_data, $data);
                }

                if ($total_ugp_plan > 0) {
                    $data = [
                        'acctcode'  => '200 400-02',
                        'acctname'  => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit'     => floatval($total_ugp_plan),
                        'credit'    => 0,
                    ];

                    array_push($jv3_data, $data);
                }
            }

            if ($total_discount > 0) {
                $data = [
                    'acctcode'  => '502 210',
                    'acctname'  => 'REBATES AND DISCOUNTS',
                    'debit'     => 0,
                    'credit'    => floatval($total_discount + $total_vat_disc),
                ];

                array_push($jv3_data, $data);
            }

            if ($total_output > 0) {
                $data = [
                    'acctcode'  => '200 500-01',
                    'acctname'  => 'EVAT - OUTPUT TAX',
                    'debit'     => 0,
                    'credit'    => floatval($total_output),
                ];

                array_push($jv3_data, $data);
            }

            if ($total_output > 0 || $total_discount > 0) {
                $jv3_summary = [
                    'debit'     => floatval($total_discount + $total_vat_disc + $total_output),
                    'credit'    => floatval($total_discount + $total_vat_disc + $total_output),
                ];

                $jv3_info = [
                    'data'      => $jv3_data,
                    'summary'   => $jv3_summary
                ];
            }
        }

        $jvno1 = $jvno . "-01";
        $jvno3 = $jvno . "-03";

        // JV#1 REALIZATION OF GPR
        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_output > 0 || $total_discount > 0) {

            // JV #1 = REALIZATION OF GPR
            $gpr_details = (object) [
                'lot'      => $total_gpr_lot,
                'plan'     => $total_gpr_plan,
                'output'   => $total_output,
            ];

            $jv_summary = [
                'total_debit'   => $total_gpr_lot + $total_gpr_plan,
                'total_credit'  => $total_gpr_lot + $total_gpr_plan,
            ];

            // JV #3 = ADJUSTMENT ON REBATES AND DISCOUNTS
            if ($total_discount > 0) {
                $total_discount = floatval($total_discount + $total_vat_disc);
            }

            if ($total_output > 0 || $total_discount > 0) {
                $total_ugp_lot = $total_discount + $total_vat_disc + $total_output - $total_vat_plan;
                $total_ugp_plan = $total_vat_plan;
            }

            $ugp_details = (object) ['lot' => $total_ugp_lot, 'plan' => $total_ugp_plan];
            $summary_details = (object) ['discount' => $total_discount + $total_vat_disc, 'output' => $total_output];

            $jv3_total = [
                'total_debit'   => floatval($total_discount + $total_vat_disc + $total_output),
                'total_credit'  => floatval($total_discount + $total_vat_disc + $total_output)
            ];

            // FOR TESTING - JV DATA LAYOUT AND CREATION
            $this->createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $gpr_details, $ugp_details, $summary_details, $total_vat_disc);
        }

        $jv_info[$jvno . '-1'] = $jv1_info;
        $jv_info[$jvno . '-3'] = $jv3_info;

        //  JV 1 AND JV 2 FOR TESTING - BREAKDOWN LAYOUT DATA
        if (count($jv1_details) > 0 || count($jv3_details) > 0) {
            sort($jv1_details);
            sort($jv3_details);

            // JV 1 DETAILS
            $txonlot = $txonplan = $txonplanplus = 0;

            foreach ($jv1_details as $row) {
                $xcontyear = $row["contyear"];
                $xonlot = $row["onlot"];
                $xonplan = $row["onplan"];
                $xonplanplus = $row["onplanplus"];
                $txonlot += $xonlot;
                $txonplan += $xonplan;
                $txonplanplus += $xonplanplus;

                if ($xonlot <= 0) $xonlot = '-';
                if ($xonplan <= 0) $xonplan = '-';
                if ($xonplanplus <= 0) $xonplanplus = '-';

                $data = [
                    'xcontyear'     => $xcontyear,
                    'xonlot'        => $xonlot,
                    'xonplan'       => $xonplan,
                    'xonplanplus'   => $xonplanplus,
                ];

                array_push($jv1_data, $data);
            }

            $jv1_summary = [
                'txonlot'       => $txonlot,
                'txonplan'      => $txonplan,
                'txonplanplus'  => $txonplanplus,
            ];

            // JV 3 DETAILS
            $txonlot = $txonplan = 0;

            foreach ($jv3_details as $row) {
                $xcontyear = $row["contyear"];
                //$xarea = $row["area"];
                $xgpr = $row["gpr"];
                $xlot = $row["onlot"];
                $xevatplan1 = $row["onplan"];
                $xonlotdisc = $row["onlotdisc"];
                $xevatplan2 = $row["onplandisc"];

                $evat1 = ($xlot - $xonlotdisc) * 12 / 112;
                $evat2 = $xonlotdisc * 12 / 112;
                $add_evat1evat2 = $evat1 + $evat2;
                $discount_net_of_pcf_and_vat = ($xonlotdisc * 0.9) - $evat2;
                $xonlot = $add_evat1evat2 + ($discount_net_of_pcf_and_vat * $xgpr);

                $xonplan = 0; //$xevatplan1 + ($xevatplan2 * 12 / 112);

                $txonlot += $xonlot;
                $txonplan += $xonplan;

                if ($xonlot <= 0) $xonlot = '-';
                if ($xonplan <= 0) $xonplan = '-';

                $data = [
                    'xcontyear' => $xcontyear,
                    'xonlot'    => $xonlot,
                    'xonplan'   => $xonplan,
                ];

                array_push($jv3_data, $data);
            }

            $jv3_summary = ['txonlot' => $txonlot, 'txonplan' => $txonplan,];
        }

        $header = [
            'title'             => 'CASH RECEIPT JOURNAL - LOTS',
            'branch_details'    => $branch_details['branch_name'],
            'start_period'      => $start_period,
            'end_period'        => $end_period,
            'print_name'        => "CASH RECEIPT JOURNAL - LOTS",
            'period_covered'    => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period'    => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft'             => '',
        ];

        ksort($jv_info);

        // return $orsource_data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function CRJPrinting11(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $company_code = $request->company_code;
        $brcode = $request->brcode;
        $start_period = $request->start_period;
        $end_period = $request->end_period;
        $UserId = $request->UserId;

        $branch_name = "";
        $branch_address = "";
        $crj_data = array();
        $newcoa = array();
        $jv1_details = array();
        $jv3_details = array();
        $grand_debit = 0;
        $grand_credit = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $database = "tFinance";
        $database1 = "IARS";

        if ($brcode == "001") {
            return response()->json(['message' => 'Error: Head Office?'], 400);
        }

        if ($brcode != "018") $database1 = "IARS_" . $brcode;

        // CRYPTS AND ENTOMBMENTS 09192018
        $lot_types = DB::connection($database1)
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->select('AreaId', 'LotType')
            ->table('tLots')
            ->distinct()
            ->get();

        $jvno = date("Y-m", strtotime($start_period));
        $year = date("Y", strtotime($end_period));

        $total_gpr_lot = 0;
        $total_gpr_plan = 0;
        $total_output = 0;
        $total_discount = 0;
        $total_gpr_crypt = 0;
        $total_gpr_entombment = 0; // 09192018
        $total_discount_crypt = 0;
        $total_discount_entombment = 0; // 09192018
        $total_evat_crypt = 0;
        $total_evat_entombment = 0; // 09192018
        $total_evat_plan = 0; // 09192018

        $remarks = trim($UserId) . " [" . date("mdYHi") . "]";

        // CRJ DATA
        $crj_details = CRJHead::select(
            'uid',
            'orsource',
            'ornumber',
            'ordate',
            'contractnumber',
            'payee',
            'amount',
            'orstatus'
        )
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->get();

        if (count($crj_details) <= 0) {
            return response('Cash Receipt Journal is not found.', 404);
        }

        // ACCOUNT CODES
        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '!=', '100 200-01')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (!$coa) {
            return response()->json(['message' => 'Error: No account codes found.'], 400);
        }

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = $row['acctname'];

            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        // $newcoa[] = array("acctcode"=>"100 200-05", "acctname"=>"CONTRACTS RECEIVABLE ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        // $newcoa[] = array("acctcode"=>"400 200-04", "acctname"=>"INTEREST INCOME - ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        $detail_principal = 0;
        $detail_interest = 0;
        $detail_debit = 0;
        $detail_credit = 0;

        // LOOP THROUGH CRJ DATA
        foreach ($crj_details as $row) {
            $uid = $row['uid'];
            $orsource = $row['orsource'];
            $ornumber = $row['ornumber'];
            $ordate = substr($row['ordate'], 0, 10);
            $contnumber = trim($row['contractnumber']);
            $payee = ucwords(strtolower($row['payee']));
            $amount = floatval($row['amount']);
            $orstatus = trim($row['orstatus']);

            // RESET
            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            // CHECK IF CONTRACT IS EPI
            $epi = SJHead::select('epi')
                ->where('contno', $contnumber)
                ->where('brcode', $brcode)
                ->where('epi', 1)
                ->first();

            if (empty($epi)) {
                // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                $epi = DB::table("$database1.dbo.tLots")
                    ->where('ContractNumber', trim($contnumber))
                    ->where('BrCode', $brcode)
                    ->where('epiTag', 1)
                    ->select('epiTag')
                    ->first();
            }

            $lot_type = (!empty($epi)) ? "epi" : "";

            // CHECK IF LOT OR ANYTHING ELSE 09192018
            if ($lot_type != "epi") {

                $lot_detail = CRJLotDetail::select('areaid')
                    ->where('headuid', $uid)
                    ->first();

                if (!empty($lot_detail)) {
                    $my_areaid = trim($lot_detail->AreaId);

                    foreach ($lot_types as $val) {
                        $comp_areaid = trim($val->AreaId);
                        $comp_type = strtolower(trim($val->LotType));

                        if ($comp_areaid == $my_areaid) {
                            $lot_type = $comp_type;
                            break;
                        }
                    }
                }
            }

            $check_crj_head = CRJHead::select('uid')
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('brcode', $brcode)
                ->where('uid', $uid)
                ->first();

            if (!empty($check_crj_head)) {

                $crl_lot = CRJLot::select('paytype', 'principal', 'interest', 'vat')
                    ->where('paytype', '<>', 'reserve')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crl_lot) > 0) {

                    foreach ($crl_lot as $row2) {
                        array_push($coltype, $row2['paytype']);
                        if (floatval($row2['principal']) == 0) $p1 = "";
                        else $p1 = floatval($row2['principal']);
                        if (floatval($row2['interest']) == 0) $p2 = "";
                        else $p2 = floatval($row2['interest']);
                        if (floatval($row2['vat']) == 0) $p3 = "";
                        else $p3 = floatval($row2['vat']);

                        $detail_principal += floatval($row2['principal']);
                        $detail_interest += floatval($row2['interest']);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $crj_sundries = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crj_sundries) > 0) {
                    foreach ($crj_sundries as $row3) {
                        $dis_acde = trim($row3['acctcode']);
                        $dis_debit = floatval($row3['debit']);
                        $dis_credit = floatval($row3['credit']);
                        $grand_debit += $dis_debit;
                        $grand_credit += $dis_credit;
                        $detail_debit += $dis_debit;
                        $detail_credit += $dis_credit;

                        array_push($acctcode, $row3['acctcode']);

                        if (floatval($row3['debit']) == 0) $p1 = "";
                        else $p1 = floatval($row3['debit']);
                        if (floatval($row3['credit']) == 0) $p2 = "";
                        else $p2 = floatval($row3['credit']);
                        if (floatval($row3['vat']) == 0) $p3 = "";
                        else $p3 = floatval($row3['vat']);

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

                        for ($i = 0; $i < count($newcoa); $i++) {
                            $comp_acde = trim($newcoa[$i]['acctcode']);
                            if ($comp_acde == $dis_acde) {
                                $newdr = floatval(str_replace(",", "", $newcoa[$i]['debit'])) + $dis_debit;
                                $newcr = floatval(str_replace(",", "", $newcoa[$i]['credit'])) + $dis_credit;
                                break;
                            }
                        }
                    }
                }
            }

            // 09192018
            $data = [
                'brcode' => $brcode,
                'orsource' => $orsource,
                'ordate' => $ordate,
                'ornum' => $ornumber,
                'contnum' => $contnumber,
                'payee' => trim($payee),
                'amount' => (float) $amount,
                'paytype' => $coltype,
                'principal' => $principal,
                'interest' => $interest,
                'acctcode' => $acctcode,
                'debit' => $debit,
                'credit' => $credit,
                'uid' => $uid,
                'orstatus' => $orstatus,
                'intvat' => $intvat,
                'sunvat' => $sunvat,
                'ltype' => $lot_type
            ];

            array_push($crj_data, $data);
        }

        // BRANCH
        $branch_details = $this->getBranch($brcode);

        $or_source_data = array();
        $orsource_data = array();

        // OR SOURCES
        $or_sources = CRJHead::select('orsource')
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
            ->orderBy('orsource')
            ->distinct()
            ->get();

        foreach ($or_sources as $val) {
            $or_code = trim($val->orsource);
            $or_name = "";

            $get_source_name = ORSource::select('sourcename')
                ->where('sourcecode', $or_code)
                ->first();

            if (!empty($get_source_name)) {
                $or_name = is_null($get_source_name->sourcename) ? ""
                    : strtoupper(trim($get_source_name->sourcename));
            }

            // if (!isset($orsource_data[$or_code . '^' . $or_name]))
            //     $orsource_data[$or_code . '^' . $or_name]['orsource'] =
            //         $orsource_data[$or_code . '^' . $or_name]['accounts'] =
            //         $orsource_data[$or_code . '^' . $or_name]['gpc'] = array();

            // DETAILS
            $detail_principal = $detail_interest = $detail_debit = $detail_credit = 0;
            $grand_debit = $grand_credit = $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;
            $summary_orsource = array();

            $sumtotal_crypt = 0;
            $sumtotal_epi_crypt = 0;
            $sumtotal_entomb = 0;
            $sumtotal_icrypt = 0;
            $sumtotal_epi_icrypt = 0;
            $sumtotal_ientomb = 0;
            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;


            // ORIGINAL LOTS STARTS
            foreach ($crj_data as $row) {

                if (trim($row['orsource']) == $or_code) {
                    $dis_acde = $row['acctcode'];
                    $dis_evat = 0;

                    if (trim($row['orstatus']) == "CANCELLED") $contnumprint = $row['orstatus'];
                    else $contnumprint = $row['contnum'];

                    // TODO: FROM BOTTOM TO HERE, SAME LOOP NAMAN - krbs
                    $dis_ltype = trim($row["ltype"]); // 09192018

                    foreach ($row['principal'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalprin += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalprin += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row['interest'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row['intvat'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte -= floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte -= floatval(str_replace(",", "", $x1));
                        $sumtotalvat += floatval(str_replace(",", "", $x1));
                    }
                    for ($h = 0; $h < count($row['acctcode']); $h++) {
                        $suma_acde = trim($row['acctcode'][$h]);
                        $suma_dr =  floatval(str_replace(",", "", $row['debit'][$h]));
                        $suma_cr =  floatval(str_replace(",", "", $row['credit'][$h]));
                        $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);

                            if ($comp_acde == $suma_acde) {
                                $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
                                $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }

                foreach ($row['intvat'] as $x1) {
                    $dis_evat += floatval($x1);
                    $grand_evat += floatval($x1);
                }
                foreach ($row['sunvat'] as $x1) {
                    $dis_evat += floatval($x1);
                    $grand_evat += floatval($x1);
                }

                if ($dis_evat == 0) $myevat = 0;
                else $myevat = $dis_evat;

                $data = [
                    'ordate' => $row['ordate'],
                    'ornum' => $row['ornum'],
                    'contnum' => $contnumprint,
                    'payee' => $row['payee'],
                    'paytype' => $row['paytype'],
                    'principal' => $row['principal'],
                    'interest' => $row['interest'],
                    'acctcode' => $row['acctcode'],
                    'debit' => $row['debit'],
                    'credit' => $row['credit'],
                    'evat' => $myevat,
                ];

                array_push($or_source_data, $data);

                foreach ($row['principal'] as $x1) {
                    $total_principal += floatval(str_replace(",", "", $x1));
                    $detail_principal += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['interest'] as $x1) {
                    $total_interest += floatval(str_replace(",", "", $x1));
                    $detail_interest += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['debit'] as $x1) {
                    $detail_debit += floatval(str_replace(",", "", $x1));
                    $grand_debit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['credit'] as $x1) {
                    $detail_credit += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
            }

            $summary_orsource = [
                'principal' => $detail_principal,
                'interest' => $detail_interest,
                'debit' => $detail_debit,
                'credit' => $detail_credit,
                'evat' => $grand_evat
            ];

            $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

            $grand_credit += $total_principal + $total_interest;

            // BOOK ENTRIES --------------------------------------------------------
            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotal_crypt = 0;
            $sumtotal_epi_crypt = 0;
            $sumtotal_entomb = 0;
            $sumtotal_icrypt = 0;
            $sumtotal_epi_icrypt = 0;
            $sumtotal_ientomb = 0;
            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            // foreach ($crj_data as $row) {

            //     if (trim($row["orsource"]) == $or_code) {
            //         $dis_ltype = trim($row["ltype"]); // 09192018

            //         foreach ($row['principal'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalprin += floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_crypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_crypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalprin += floatval(str_replace(",", "", $x1));
            //             $sumtotalcr += floatval(str_replace(",", "", $x1));
            //         }
            //         foreach ($row['interest'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalinte += floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_icrypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_icrypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalinte += floatval(str_replace(",", "", $x1));
            //             $sumtotalcr += floatval(str_replace(",", "", $x1));
            //         }
            //         foreach ($row['intvat'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalinte -= floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_icrypt -= floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalinte -= floatval(str_replace(",", "", $x1));
            //             $sumtotalvat += floatval(str_replace(",", "", $x1));
            //         }
            //         for ($h = 0; $h < count($row['acctcode']); $h++) {
            //             $suma_acde = trim($row['acctcode'][$h]);
            //             $suma_dr =  floatval(str_replace(",", "", $row['debit'][$h]));
            //             $suma_cr =  floatval(str_replace(",", "", $row['credit'][$h]));
            //             $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
            //             $sumtotalcr += $suma_cr;
            //             $sumtotaldr += $suma_dr;

            //             $suma_cr -= $suma_vat;
            //             $sumtotalvat += $suma_vat;

            //             foreach ($newcoa as &$nc) {
            //                 $comp_acde = trim($nc["acctcode"]);

            //                 if ($comp_acde == $suma_acde) {
            //                     $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
            //                     $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
            //                     $nc["debit"] = $newdr;
            //                     $nc["credit"] = $newcr;
            //                     break;
            //                 }
            //             }
            //         }
            //     }
            // }

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin + $sumtotal_entomb;
                if ($comp_acde == "100 200-04") $nc["credit"] = $sumtotal_crypt; // 09192018
                if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotal_epi_crypt;
                // if ($comp_acde=="100 200-05") $nc["credit"] = $sumtotal_entomb;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte + $sumtotal_ientomb;
                if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotal_icrypt + $sumtotal_epi_icrypt;
                // if ($comp_acde=="400 200-04") $nc["credit"] = $sumtotal_ientomb;
            }

            $acde = array();

            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }

            array_multisort($acde, SORT_ASC, $newcoa);

            $accounts = $accounts_data = $summary_accounts = array();

            if (!isset($accounts_data)) $accounts_data[$or_name] = array();

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = floatval($row["debit"]);
                $credit = floatval($row["credit"]);

                if ($debit == 0) $pdr = 0;
                else $pdr = $debit;
                if ($credit == 0) $pcr = 0;
                else $pcr = $credit;

                if ($pdr != 0 || $pcr != 0) {
                    array_push($accounts_data, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ]);
                }
            }

            if (count($accounts_data) > 0) {
                $summary_accounts = [
                    'debit' => (float) $sumtotaldr,
                    'credit' => (float) $sumtotalcr
                ];

                $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
            }

            // STARTS
            $gpc = array();
            $lot_details = $plan_details = $plus_details = $discount_details = array();
            $lots = $plan = $plus = array();

            if ($company_code != "xxx") {

                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = $this->lotGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types, $jv1_details);
                $total_gpr_crypt += $lot_details['total_gpr_crypt'];
                $total_output += $lot_details['total_output'];
                $total_gpr_lot += $lot_details['total_gpr_lot'];
                $total_evat_crypt += $lot_details['total_evat_crypt'];

                // GROSS PROFIT COMPUTATION - PLAN
                $plan_details = $this->planGrossProfitComputation($brcode, $lot_details['contyear'], $year, $start_period, $end_period, $or_code, $jv1_details);
                $total_evat_plan += $plan_details['total_evat_plan'];
                $total_gpr_plan += $plan_details['total_gpr_plan'];

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $plus_details = $this->plusGrossProfitComputation($brcode, $lot_details['contyear'], $year, $start_period, $end_period, $or_code, $jv1_details);
                $total_gpr_plan += $plus_details['total_gpr_plan'];
                $total_evat_plan += $plus_details['total_evat_plan'];

                if ($plan_details['plan_grandtotal'] != [] || $plus_details['plus_grandtotal'] != []) {
                    $grand_total = [
                        'gcol11' => $plan_details['plan_grandtotal']['gcol11'] + $plus_details['plus_grandtotal']['gcol11'],
                        'gcol21' => $plan_details['plan_grandtotal']['gcol21'] + $plus_details['plus_grandtotal']['gcol21'],
                        'gcol31' => $plan_details['plan_grandtotal']['gcol31'] + $plus_details['plus_grandtotal']['gcol31'],
                        'gcol41' => $plan_details['plan_grandtotal']['gcol41'] + $plus_details['plus_grandtotal']['gcol41'],
                        'gcol51' => $plan_details['plan_grandtotal']['gcol51'] + $plus_details['plus_grandtotal']['gcol51'],
                        'gcol61' => $plan_details['plan_grandtotal']['gcol61'] + $plus_details['plus_grandtotal']['gcol61'],
                        'gcol71' => $plan_details['plan_grandtotal']['gcol71'] + $plus_details['plus_grandtotal']['gcol71'],
                        'gcol81' => $plan_details['plan_grandtotal']['gcol81'] + $plus_details['plus_grandtotal']['gcol81'],
                        'gcol91' => $plan_details['plan_grandtotal']['gcol91'] + $plus_details['plus_grandtotal']['gcol91'],
                        'gcol101' => $plan_details['plan_grandtotal']['gcol101'] + $plus_details['plus_grandtotal']['gcol101'],
                    ];
                }

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $discount_details = $this->discountGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types);
                $total_discount += $discount_details['total_discount'];
                $total_vat_disc1 += $discount_details['total_vat_disc1'];
                $total_vat_disc += $discount_details['total_vat_disc'];
                $total_discount_crypt += $discount_details['total_discount_crypt'];

                $jv1_details = array_merge($lot_details['jv1_details'], $plan_details['jv1_details'], $plus_details['jv1_details']);

                $gpc = [
                    'lots' => $lot_details['lot_gpr_data'] ?? [],
                    'plan' => $plan_details['plan_gpr_data'] ?? [],
                    'plus' => $plus_details['plus_gpr_data'] ?? [],
                ];
            }

            $orsource_data[$or_code . '^' . $or_name]['orsource'] = $orsourcee;
            $orsource_data[$or_code . '^' . $or_name]['accounts'] = $accounts;
            $orsource_data[$or_code . '^' . $or_name]['gpc'] = $gpc;
        }

        $ugp_accounts =  array();
        $jv1_info = $jv2_info = array();
        $jv_info[$jvno . '-1'] = $jv_info[$jvno . '-3'] = array();

        // JV DATA LAYOUT AND CREATION
        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0 || $total_gpr_entombment > 0 || $total_output > 0 || $total_discount > 0) {

            $grp_details = (object) [
                'lot' => $total_gpr_lot,
                'crypt' => $total_gpr_crypt,
                'entombment' => $total_gpr_entombment,
                'plan' => $total_gpr_plan,
                'output' => $total_output,
            ];

            $ugp_details = (object) [
                'ugp_crypt' => 0,
                'ugp_entomb' => 0,
                'ugp_lot' => 0,
                'ugp_plan' => 0,
            ];

            if ($total_gpr_lot > 0) {
                $gpr_lot = floatval($total_gpr_lot + $total_gpr_entombment);

                $ugp_lot_data = [
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $gpr_lot,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_lot_data);
            }

            if ($total_gpr_crypt > 0) {
                $ugp_crypt_data = [
                    'acctcode' => '200 400-04',
                    'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                    'debit' => (float) $total_gpr_crypt,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_crypt_data);
            }

            if ($total_gpr_plan > 0) {
                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => (float) $total_gpr_plan,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }


            if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0) {

                if ($total_gpr_lot > 0) {
                    $gpr_lot = floatval($total_gpr_lot + $total_gpr_entombment);

                    $ugp_lot_data = [
                        'acctcode' => '400 100-09',
                        'acctname' => 'REALIZED GROSS PROFIT - LOT',
                        'debit' => 0,
                        'credit' => $gpr_lot,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_gpr_crypt > 0) {
                    $ugp_crypt_data = [
                        'acctcode' => '400 100-10',
                        'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                        'debit' => 0,
                        'credit' => (float) $total_gpr_crypt,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_gpr_plan > 0) {
                    $ugp_plan_data = [
                        'acctcode' => '400 100-11',
                        'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                        'debit' => 0,
                        'credit' => (float) $total_gpr_plan,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }

                $gpr_total_debit = floatval($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan);
                $gpr_total_credit = floatval($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan);

                $jv1_summary = ['debit' => $gpr_total_debit, 'credit' =>  $gpr_total_credit];
            }

            $jv1_info = ['data' => $ugp_accounts, 'summary' => $jv1_summary];

            // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
            if ($total_output > 0 || $total_discount > 0 || $total_discount_crypt > 0 || $total_evat_crypt > 0) {
                $ugp_accounts = array();

                $total_ugp_crypt = floatval($total_discount_crypt + $total_vat_disc1 + $total_evat_crypt);
                $total_ugp_entomb = floatval($total_discount_entombment + $total_vat_disc2 + $total_evat_entombment);
                $total_ugp_lot = floatval($total_discount + $total_vat_disc + $total_output + $total_ugp_entomb);
                $total_ugp_plan = floatval($total_evat_plan);

                $ugp_details = (object) [
                    'ugp_crypt' => $total_ugp_crypt,
                    'ugp_entomb' => $total_ugp_entomb,
                    'ugp_lot' => $total_ugp_lot,
                    'ugp_plan' => $total_ugp_plan,
                ];

                if ($total_ugp_lot > 0) {
                    $ugp_lot_data = [
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $total_ugp_lot,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_ugp_crypt > 0) {
                    $ugp_crypt_data = [
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $total_ugp_crypt,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_ugp_plan > 0) {
                    $ugp_plan_data = [
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' => $total_ugp_plan,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }
            }

            if ($total_discount > 0) {
                $total_rebates_discount = floatval($total_discount + $total_vat_disc + $total_vat_disc1);

                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'REBATES AND DISCOUNTS',
                    'debit' => 0,
                    'credit' => $total_rebates_discount,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }

            if ($total_output > 0) {
                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'EVAT - OUTPUT TAX',
                    'debit' => 0,
                    'credit' => $total_output,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }

            $jv2_total_debit = floatval($total_discount + $total_vat_disc1 + $total_vat_disc + $total_output);
            $jv2_total_credit = floatval($total_discount + $total_vat_disc + $total_vat_disc1 + $total_output);

            $jv2_summary = ['debit' => $jv2_total_debit, 'credit' => $jv2_total_credit];

            $jv2_info = ['data' => $ugp_accounts, 'summary' => $jv2_summary];

            $summ_discount = floatval($total_discount + $total_discount_crypt + $total_discount_entombment);
            $summ_output = floatval($total_output + $total_evat_crypt + $total_evat_entombment + $total_evat_plan);

            $summary_details = (object) ['discount' => $summ_discount, 'output' => $summ_output];

            $vat_details = (object) ['disc' => $total_vat_disc, 'disc1' => $total_vat_disc1];

            // CREATION OF JOURNAL VOUCHER
            $this->createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $grp_details, $ugp_details, $vat_details, $summary_details);
        }

        $jv_info[$jvno . '-1'] = $jv1_info;
        $jv_info[$jvno . '-3'] = $jv2_info;

        // FOR TESTING - BREAKDOWN LAYOUT DATA
        if (count($jv1_details) > 0) {
            $journal_voucher = array();
            $txonlot = $txonplan = 0;

            foreach ($jv1_details as $row) {
                $xcontyear = $row["contyear"];
                $xonlot = $row["onlot"];
                $xonplan = $row["onplan"];
                $txonlot += $xonlot;
                $txonplan += $xonplan;

                if ($xonlot <= 0) $xonlot = 0;
                if ($xonplan <= 0) $xonplan = 0;

                $data = [
                    'xcontyear' => $xcontyear,
                    'xonlot' => (float) $xonlot,
                    'xonplan' => (float) $xonplan,
                ];

                array_push($journal_voucher, $data);
            }

            $summary_jv = ['txonlot' => (float) $txonlot, 'txonplan' => (float) $txonplan];
        }

        $header = [
            'draft' => '',
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => "CASH RECEIPT JOURNAL - LOTS",
            'branch_details' => $branch_details['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period' => 'Covered Period ' . date('F Y', strtotime($start_period)),
        ];


        ksort($jv_info);

        // return $orsource_data;
        // return $jv_info;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info,]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function CRJPrintingExpand(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $company_code = $request->company_code;
        $brcode = $request->brcode;
        $start_period = $request->start_period;
        $end_period = $request->end_period;

        $crjdata = array();
        $newcoa = array();
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($start_period));
        $repyear = date("Y", strtotime($end_period));
        $curyear = date("Y");

        $totalgprlot = 0;
        $totalgprcrypt = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;
        $totalgprcrypt = 0;
        $totalgprentomb = 0;
        $totaldisc_crypt = 0;
        $totaldisc_entomb = 0;
        $totalevat_crypt = 0;
        $totalevat_entomb = 0;
        $totalevat_plan = 0;

        // START HERE
        $area_gpr = areaGPR::select('brcode', 'areaid', 'areaname')
            ->groupBy('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->get();

        if (count($area_gpr) <= 0) {
            return response('No data found.', 404);
        }

        $ctrbr = 0;
        $otherbrcode = array();

        foreach ($area_gpr as $gpr) {
            if ($ctrbr == 0) array_push($otherbrcode, trim($gpr["brcode"]));
            else array_push($otherbrcode, trim($gpr["brcode"]));
            $ctrbr++;
        }

        // CRJ DATA
        $crj_data = CRJHead::select('uid')
            ->whereNotIn('uid', function ($query) use ($otherbrcode, $brcode) {
                $query->select('headuid')
                    ->distinct()
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->whereIn('fin_tbl_crjlot_detail.brcode', $otherbrcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->whereIn('brcode', $otherbrcode)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->first();

        // MEANS NOT EXTRACTED YET..
        if (empty($crj_data)) {
            return "NO DATA FOUND!";
        }

        // ACCOUNT CODES
        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->whereIn('fin_tbl_crjsundries.brcode', $otherbrcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        foreach ($coa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = $row["acctname"];

            $acctname = is_null($acctname) ? "" :
                trim(str_replace("Ñ", "N", $acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            array_push($newcoa, [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "debit" => 0,
                "credit" => 0
            ]);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        // BRANCH DETAILS
        $branch_details = $this->getBranch($brcode);

        foreach ($area_gpr as $rec) {
            $otherbrcode = trim($rec["brcode"]);
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = array();

            // Other branch
            $other_branch_details = $this->getBranch($otherbrcode);

            $or_source = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$start_period, $end_period])
                ->where('brcode', $otherbrcode)
                ->where('areaid', $areaid)
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            // LOOP THROUGH CRJ DATA
            foreach ($or_source as $row) {
                $uid = $row["uid"];
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                // $payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
                $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $or_detail = CRJHead::select('ordate', 'contractnumber', 'amount')
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                $ordate = substr($or_detail->ordate, 0, 10);
                $contnumber = trim($or_detail->contractnumber);
                $amount = number_format(round(floatval($or_detail->amount), 2), 2);

                // CHECK IF CONTRACT IS EPI
                $contract_epi = SJHead::select('epi')
                    ->leftJoin("IARS_{$brcode}.dbo.tLots", 'tLots.contno', '=', 'fin_tbl_sjhead.contno')
                    ->where('fin_tbl_sjhead.contno', $contnumber)
                    ->where('fin_tbl_sjhead.brcode', $brcode)
                    ->where('tLots.epiTag', 1)
                    ->first();

                $lottype = (!empty($contract_epi)) ? "epi" : "lot";

                if ($lottype != "epi") {
                    $db1 = "IARS";

                    if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                    $ltype = DB::connection($db1)
                        ->table('tLots')
                        ->select('AreaId', 'LotType')
                        ->whereIn('LotType', ['entombment', 'crypt'])
                        ->where('AreaId', $areaid)
                        ->distinct()
                        ->get();

                    $lottype = (count($ltype) > 0) ? trim($ltype->LotType) : $lottype;
                }

                $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

                $crj = CRJHead::select('uid')
                    ->where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'desc')
                    ->first();

                if (!empty($crj)) {

                    $crj_lot = CRJLot::select('principal', 'interest', 'vat', 'paytype')
                        ->where('paytype', '<>', 'reserve')
                        ->where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if (count($crj_lot) > 0) {
                        foreach ($crj_lot as $lot_detail) {
                            array_push($coltype, $lot_detail["paytype"]);

                            if (floatval($lot_detail["principal"]) == 0) $p1 = 0;
                            else $p1 = (float) $lot_detail["principal"];
                            if (floatval($lot_detail["interest"]) == 0) $p2 = 0;
                            else $p2 = (float) $lot_detail["interest"];
                            if (floatval($lot_detail["vat"]) == 0) $p3 = 0;
                            else $p3 = (float) $lot_detail["vat"];

                            $detailpri += floatval($lot_detail["principal"]);
                            $detailint += floatval($lot_detail["interest"]);

                            array_push($principal, $p1);
                            array_push($interest, $p2);
                            array_push($intvat, $p3);
                        }
                    }

                    $crj_sundries = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                        ->where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if ($crj_sundries) {
                        foreach ($crj_sundries as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = floatval($row3["debit"]);
                            $dis_credit = floatval($row3["credit"]);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            array_push($acctcode, $row3["acctcode"]);
                            if (floatval($row3["debit"]) == 0) $p1 = 0;
                            else $p1 = (float) $row3["debit"];
                            if (floatval($row3["credit"]) == 0) $p2 = 0;
                            else $p2 = (float) $row3["credit"];
                            if (floatval($row3["vat"]) == 0) $p3 = 0;
                            else $p3 = (float) $row3["vat"];

                            array_push($debit, $p1);
                            array_push($credit, $p2);
                            array_push($sunvat, $p3);

                            for ($i = 0; $i < count($newcoa); $i++) {
                                $comp_acde = trim($newcoa[$i]["acctcode"]);
                                if ($comp_acde == $dis_acde) {
                                    $newdr = floatval(str_replace(",", "", $newcoa[$i]["debit"])) + $dis_debit;
                                    $newcr = floatval(str_replace(",", "", $newcoa[$i]["credit"])) + $dis_credit;
                                    break;
                                }
                            }
                        }
                    }
                }

                array_push($crjdata, [
                    "brcode" => $otherbrcode,
                    "orsrc" => $orsource,
                    "ordate" => $ordate,
                    "ornum" => $ornumber,
                    "contnum" => $contnumber,
                    "payee" => $payee,
                    "amount" => $amount,
                    "paytype" => $coltype,
                    "principal" => $principal,
                    "interest" => $interest,
                    "acctcode" => $acctcode,
                    "debit" => $debit,
                    "credit" => $credit,
                    "uid" => $uid,
                    "orstatus" => $orstatus,
                    "intvat" => $intvat,
                    "sunvat" => $sunvat,
                    "lottype" => $lottype
                ]);
            }

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));

            $or_source_data = array();

            // CUT HERE
            foreach ($orsrcs as $rsrow) {
                $dis_srcname = "";
                $dis_source = trim($rsrow);

                $srcname = ORSource::select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->first();

                if (!empty($srcname)) $dis_srcname = is_null($srcname->sourcename) ? "" :
                    strtoupper(trim($srcname->sourcename));

                // DETAILS
                $detailpri = 0;
                $detailint = 0;
                $detaildr = 0;
                $detailcr = 0;
                $granddr = 0;
                $grandcr = 0;
                $grandevat = 0;
                $totalprincipal = 0;
                $totalinterest = 0;

                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {

                        $dis_evat = 0;
                        // $dis_acde = trim($row["acctcode"]);

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        foreach ($row["intvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        foreach ($row["sunvat"] as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        if ($dis_evat == 0) $myevat = "-";
                        else $myevat = number_format($dis_evat, 2);

                        $data = [
                            'ordate' => $row['ordate'],
                            'ornum' => $row['ornum'],
                            'contnumprint' => $contnumprint,
                            'payee' => $row['payee'],
                            'paytype' => $row['paytype'],
                            'principal' => $row['principal'],
                            'interest' => $row['interest'],
                            'acctcode' => $row['acctcode'],
                            'debit' => $row['debit'],
                            'credit' => $row['credit'],
                            'myevat' => $myevat,
                        ];

                        array_push($or_source_data, $data);

                        foreach ($row["principal"] as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["interest"] as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["debit"] as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($row["credit"] as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }

                $summary_orsource = [
                    'principal' => (float) $totalprincipal,
                    'interest' => (float) $detailint,
                    'debit' => (float) $detaildr,
                    'credit' => (float) $detailcr,
                    'evat' => (float) $grandevat,
                ];

                $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

                // GRAND TOTAL HERE
                $grandcr += $totalprincipal + $totalinterest;

                // NEW PAGE
                // BOOK ENTRIES
                foreach ($newcoa as &$discoa) {
                    $discoa["debit"] = 0;
                    $discoa["credit"] = 0;
                }

                $sumtotalprin = 0;
                $sumtotalcrypt = 0;
                $sumtotalinte = 0;
                $sumtotalintecrypt = 0;
                $sumtotalvat = 0;
                $sumtotaldr = 0;
                $sumtotalcr = 0;

                $accounts_data = $summary_accounts = array();

                if (!isset($accounts_data)) $accounts_data[$dis_srcname] = array();

                foreach ($crjdata as $suma) {
                    if (trim($suma["orsrc"]) == $dis_source) {
                        $lottype = $suma["lottype"];

                        foreach ($suma["principal"] as $x1) {
                            if ($lottype == "epi")  $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["interest"] as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($suma["intvat"] as $x1) {
                            if ($lottype == "epi") $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            else $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        for ($h = 0; $h < count($suma["acctcode"]); $h++) {
                            $suma_acde = trim($suma["acctcode"][$h]);
                            $suma_dr =  round(floatval(str_replace(",", "", $suma["debit"][$h])), 2);
                            $suma_cr =  round(floatval(str_replace(",", "", $suma["credit"][$h])), 2);
                            $suma_vat = round(floatval(str_replace(",", "", $suma["sunvat"][$h])), 2);
                            $sumtotalcr += $suma_cr;
                            $sumtotaldr += $suma_dr;

                            $suma_cr -= $suma_vat;
                            $sumtotalvat += $suma_vat;

                            foreach ($newcoa as &$nc) {
                                $comp_acde = trim($nc["acctcode"]);
                                if ($comp_acde == $suma_acde) {
                                    $newdr = round(floatval(str_replace(",", "", $nc["debit"])), 2) + $suma_dr;
                                    $newcr = round(floatval(str_replace(",", "", $nc["credit"])), 2) + $suma_cr;
                                    $nc["debit"] = $newdr;
                                    $nc["credit"] = $newcr;
                                    break;
                                }
                            }
                        }
                    }
                }

                foreach ($newcoa as &$nc) {
                    $comp_acde = trim($nc["acctcode"]);
                    if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                    if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin;
                    if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotalcrypt;
                    if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
                    if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotalintecrypt;
                }

                $acde = array();
                foreach ($newcoa as $key => $row) {
                    $acde[$key] = $row["acctcode"];
                }

                array_multisort($acde, SORT_ASC, $newcoa);

                foreach ($newcoa as $row) {
                    $acctcode = $row["acctcode"];
                    $acctname = $row["acctname"];
                    $debit = round(floatval($row["debit"]), 2);
                    $credit = round(floatval($row["credit"]), 2);

                    if ($debit == 0) $pdr = 0;
                    else $pdr = (float) $debit;
                    if ($credit == 0) $pcr = 0;
                    else $pcr = (float) $credit;

                    if ($pdr != 0 || $pcr != 0) {
                        array_push($accounts_data, [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'pdr' => $pdr,
                            'pcr' => $pcr,
                        ]);
                    }
                }

                if (count($accounts_data) > 0) {
                    $summary_accounts = [
                        'debit' => (float) $sumtotaldr,
                        'credit' => (float) $sumtotalcr
                    ];

                    $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
                }

                $details = (object) [
                    'brcode' => $brcode,
                    'otherbrcode' => $otherbrcode,
                    'dis_source' => $dis_source,
                    'lottype' => $lottype,
                    'areaid' => $areaid,
                    'date1' => $start_period,
                    'date2' => $end_period,
                    'repyear' => $repyear,
                ];

                $contyear = 0;
                $gpc = array();

                if ($company_code != "xxx") {
                    // GROSS PROFIT COMPUTATION - LOT
                    $lot_data = $this->lotGrossProfitComputation($details, $totalgprcrypt, $totalevat_crypt, $totaloutput, $totalgprlot, $contyear);
                    // GROSS PROFIT COMPUTATION - PLAN
                    $plan_data = $this->planGrossProfitComputation($details, $total_vat_plan, $totaloutput, $totalgprplan, $contyear);
                    // GROSS PROFIT COMPUTATION - PLUS
                    $plus_data = $this->plusGrossProfitComputation($details, $totaloutput, $total_vat_plan, $totalgprplan, $contyear);
                }

                $orsource_data[$dis_source . '^' . $dis_srcname]['orsource'] = $orsourcee;
                $orsource_data[$dis_source . '^' . $dis_srcname]['accounts'] = $accounts;
                $orsource_data[$dis_source . '^' . $dis_srcname]['gpc'] = $gpc;
            }

            if ($company_code == "001") {
                // GROSS PROFIT COMPUTATION - DISCOUNT
                $discount_data = $this->discountGrossProfitComputation($details, $totaldiscount, $total_vat_disc, $totaldisc_crypt, $total_vat_disc1);
            }
        }

        $header = (object) [
            'branch_name' => $branch_details->branch_name,
            'branch_address' => $branch_details->branch_address,
            'start_period' => $start_period,
            'end_period' => $end_period,
            'print_name' => "CASH RECEIPT JOURNAL - EXPANSION",
            'covered_period' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'draft' => '',
        ];

        // return $orsource_data;
        // return $data;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Expand.crj-expand',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => [], 'gpc' => []]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }
}
