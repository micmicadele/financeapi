<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Global\LibrariesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl as HelpersLibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CancelContract;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\lbBranchLotArea;
use App\Models\Finance\SJHead;
use App\Models\Finance\tAtNeed;
use App\Models\Finance\tCashSales;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tLots;
use App\Models\Finance\tPNPA;
use App\Models\Finance\tSlBody;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Finance\ORSource;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailables\Content;

class CashReceiptsJournalCtrl extends Controller
{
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

    //--gathering of data
    public function getAllData($brcode, $start_period, $end_period)
    {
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

            try {
                CRJHead::where('brcode', $brcode)->where('uid', $del_uid)->delete();
                CRJLot::where('brcode', $brcode)->where('headuid', $del_uid)->delete();
                DB::table('fin_tbl_crjlot_detail')->where('brcode', $brcode)->where('headuid', $del_uid)->delete();
                CRJSundries::where('brcode', $brcode)->where('headuid', $del_uid)->delete();
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'message' => 'Error: ' . $e->getMessage()
                ], 400);
            }
        }

        //-- Cash accounts
        $rsca = DB::connections($db)
            ->table('tcashaccounts')
            ->select('acctcode')
            ->where('brcode', $brcode)
            ->whereRaw("LEFT(acctcode, 7) = '100 100'")
            ->orderBy('acctcode')
            ->get();

        //$sql = "SELECT * FROM tormast WHERE brcode='$brcode' AND ordate BETWEEN '$date1' AND '$date2' AND posted=0 AND cancelled=0";
        $rs = DB::connections($db)
            ->table('tormast')
            ->connections($db)
            ->leftJoin('tOrDetail', 'tOrMast.UniqueId', '=', 'tOrDetail.headuid')
            ->where('tOrMast.brcode', $brcode)
            ->whereBetween('tOrMast.ordate', $ordate1)
            ->where('tOrMast.posted', 0)
            ->where('tOrMast.cancelled', 0)
            ->get();

        if ($rs->count() > 0) {
            return response()->json(['message' => "NOTICE: There are unposted ORs!"], 400);
        }

        $rs = DB::connections($db)
            ->table('tormast')
            ->select('uniqueid', 'recfromname', 'orsource', 'ornumber', 'ordate', 'refdoc', 'refnumber', 'checknumber', 'bankname', 'amount', 'chkamount', 'cardamount')
            ->selectRaw('IFNULL(cancelled, 0) AS cancelled, vat')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', $ordate1)
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->orderBy('ordate')
            ->get();

        foreach ($rs as $row) {
            $unikid = intval($row["uniqueid"]);
            //$payee = str_replace("'", "`", $row["recfromname"]);
            $payee = (str_replace("'", "`", ($row["recfromname"])));
            $orsource = trim($row["orsource"]);
            $ornumber = trim($row["ornumber"]);
            $ordate = $row["ordate"];
            $refdoc = intval($row["refdoc"]);
            $refnum = strtoupper(trim($row["refnumber"]));
            $bank = $row["bankname"];
            $checknum = $row["checknumber"];
            $cash1 = round(floatval($row["amount"]), 2);
            $checkamt = round(floatval($row["chkamount"]), 2);
            $cardamt = round(floatval($row["cardamount"]), 2);
            $cancel = intval($row["cancelled"]);
            $vatrate = floatval($row["vat"]);
            if ($vatrate >= 1) $vatrate = 0.12;
            $vatable = 0;
            $netvat = 0;
            $vatincome = 0;
            $vatamt = 0;
            if ($cancel == 1) $orstatus = "CANCELLED";
            else $orstatus = "GOOD";
            $totalamt = $cash1 + $checkamt + $cardamt;
            $contnum = "";
            $contyear = 1976;
            $trivtype = "";
            $totalcr = 0;
            $resnum = "";
            //-- Cash

            $arrfoundCashAccount = [];

            $rscash = DB::connections($db)
                ->table('tordetail')
                ->select('glcode', 'glname', 'debit')
                ->where('headuid', $unikid)
                ->get();

            foreach ($rscash as $cash) {
                $glcode = trim($cash["glcode"]);
                $glname = strtoupper(str_replace("Ñ", "N", trim($cash["glname"])));
                $gldebit = round(floatval($cash["debit"]), 2);

                foreach ($rsca as $ca) {

                    if (substr(trim($ca["acctcode"]), 0, 8) == "100 1000") continue;

                    if (strtoupper(trim($ca["acctcode"])) == $glcode) {
                        $arrfoundCashAccount[] = array(
                            "cashcode" => $glcode,
                            "cashname" => $glname,
                            "cashamt" => $gldebit
                        );
                        break;
                    }
                }
            }

            //-- Total credit
            $rstotal = DB::connections($db)
                ->table('tordetail')
                ->selectRaw('SUM(credit) As totalcr')
                ->where('headuid', $unikid)
                ->get();

            $totalcr = is_null($rstotal["totalcr"]) ? 0 : round(floatval($rstotal["totalcr"]), 2);
            $rstotal = null;

            $comprefnum = "";
            if ($refdoc == 3) {
                $comprefnum = 'tpnpa.opnumber';
            }
            if ($refdoc == 4) {
                $comprefnum = 'tpnpa.contractnumber';
            }
            if ($comprefnum != "") {
                $rs1 = DB::connections($db)
                    ->table('tpnpa')
                    ->leftJoin('ttrivplan', 'tpnpa.contractnumber', '=', 'ttrivplan.contractnumber')
                    ->where('tpnpa.brcode', $brcode)
                    ->where($comprefnum, $refnum);

                if ($rs1->count() > 0) {
                    $contnum = strtoupper(trim($rs1["contractnumber"]));
                    $contyear = intval($rs1["contractyear"]);
                    $trivtype = is_null($rs1["trivtype"]) ? "" : strtoupper(trim($rs1["trivtype"]));
                }
            }

            //---update 01312019
            //---update 01312019
            $crjheadareaid = "";
            $uidcontnum = "";

            if ($refdoc == 4) {
                $uidcontnum = $refnum;
                //orig code
                //$sql = "SELECT TOP 1 areaid FROM lbBranchLotArea LEFT JOIN tSlLots ON AreaName=LotArea WHERE ContractNumber='$uidcontnum'";
                $rsareaidhead = DB::connections($db)
                    ->table('tLots')
                    ->select('areaid')
                    ->where('ContractNumber', $uidcontnum)
                    ->get();
                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);

                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::connections($db)
                        ->table('tlots')
                        ->select('areaid')
                        ->where('contractnumber', $uidcontnum)
                        ->get();
                    $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                }
            } else if ($refdoc == 1) {
                $uidcontnum = $refnum;

                $rsareaidhead = DB::connections($db)
                    ->table('tlots')
                    ->select('tlots.areaid')
                    ->leftJoin('tlotresbody', 'tlots.lotid', '=', 'tlotresbody.lotid')
                    ->where('tlotresbody.reservecode', $uidcontnum)
                    ->get();
                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
            } else if ($refdoc == 3) {
                $uidcontnum = $contnum;
                $rsareaidhead = DB::connections($db)
                    ->table('tLots')
                    ->select('areaid')
                    ->where('ContractNumber', $uidcontnum)
                    ->get();
                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::connections($db)
                        ->table('tlots')
                        ->select('areaid')
                        ->where('contractnumber', $uidcontnum)
                        ->get();
                    $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                }
            } else if ($refdoc == 7 && strlen(trim($refnum)) > 10) {
                $uidcontnum = $refnum;
                $rsareaidhead = DB::connections($db)
                    ->table('tLots')
                    ->select('areaid')
                    ->where('ContractNumber', $uidcontnum)
                    ->first();
                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                $rsareaidhead = null;
                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::connections($db)
                        ->table('tlots')
                        ->select('areaid')
                        ->where('contractnumber', $uidcontnum)
                        ->get();
                    $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                }
            }

            //-- CRJ Head
            if ($brcode == '021') { //-- Move all collectors collection to office collection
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

            try {
                CRJHead::create($data);
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'message' => 'Error: ' . $e->getMessage()
                ], 400);
            }
            if ($cancel == 1) continue;

            $myuid = 0;

            $oruid = CRJHead::select('uid')
                ->where('brcode', $brcode)
                ->where('orsource', $tmporsource)
                ->where('ornumber', $ornumber)
                ->first();

            if ($oruid->count() > 0) $myuid = $oruid->fields["uid"];

            if ($contnum != "") { //-- Gather data from ledger
                //-- Lots under this account
                $rslots = DB::connections($db)->raw("SELECT DISTINCT tab1.areaid, tab1.areaname, tab1.lotid, tab1.lotprice, tab1.totalprice FROM tsllots LEFT JOIN (SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice FROM tpnpa LEFT JOIN (SELECT tlotbuybody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice FROM tlotbuybody LEFT JOIN (SELECT tlots.*, areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tbl2 ON tlotbuybody.lotid=tbl2.lotid) As tbl1 ON tpnpa.buyerscode=tbl1.buyerscode WHERE contractnumber='$contnum') As tab1 ON tsllots.contractnumber=tab1.contractnumber WHERE tsllots.brcode='$brcode' AND tsllots.contractnumber='$contnum'");

                if ($rslots->fields["lotprice"] == 0) {
                    $rslots = DB::connections($db)->raw("SELECT DISTINCT tab1.areaid, tab1.areaname, tab1.lotid, tab1.contractprice as lotprice, tab1.contractprice as totalprice FROM tsllots LEFT JOIN (SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice, contractprice FROM tpnpa LEFT JOIN (SELECT tlotbuybody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice FROM tlotbuybody LEFT JOIN (SELECT tlots.*, areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tbl2 ON tlotbuybody.lotid=tbl2.lotid) As tbl1 ON tpnpa.buyerscode=tbl1.buyerscode WHERE contractnumber='$contnum') As tab1 ON tsllots.contractnumber=tab1.contractnumber WHERE tsllots.brcode='$brcode' AND tsllots.contractnumber='$contnum'");
                }

                //-- Ledger details
                $rs1 = DB::connections($db)
                    ->table('tslbody')
                    ->select('cashinbank', 'mimonth', 'contreclot', 'contrecplan', 'intinclot', 'intincplan', 'acctcode', 'debit', 'credit', 'insuranceprem')
                    ->where('brcode', '=', $brcode)
                    ->where('contractnumber', '=', $contnum)
                    ->whereIn('refdoc', ['OR', 'SM', 'BC', 'CSBI', 'BOC'])
                    ->where('refnumber', '=', $ornumber)
                    ->get();

                if ($rs1->count() > 0) {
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

                    $arr_cib = explode("\r", $rs1->fields["cashinbank"]); //-- dr
                    $arr_month = explode("\r", $rs1->fields["mimonth"]); //-- cr
                    $arr_principal = explode("\r", $rs1->fields["contreclot"]); //-- cr
                    $arr_interest = explode("\r", $rs1->fields["intinclot"]); //-- cr
                    $arr_plan1 =  explode("\r", $rs1->fields["contrecplan"]); //-- cr
                    $arr_plan2 =  explode("\r", $rs1->fields["intincplan"]); //-- cr
                    $arr_acctcode =  explode("\r", $rs1->fields["acctcode"]);
                    $arr_debit =  explode("\r", $rs1->fields["debit"]);
                    $arr_credit =  explode("\r", $rs1->fields["credit"]);
                    $arr_insurance =  explode("\r", $rs1->fields["insuranceprem"]); //-- cr

                    foreach ($arr_cib as $item) $cib += round(floatval(str_replace(",", "", $item)), 2);
                    foreach ($arr_insurance as $item) $insurance += round(floatval(str_replace(",", "", $item)), 2);
                    foreach ($arr_plan1 as $item) $plan1 += round(floatval(str_replace(",", "", $item)), 2);
                    foreach ($arr_plan2 as $item) $plan2 += round(floatval(str_replace(",", "", $item)), 2);

                    if (trim($rs1["mimonth"]) != "") {
                        for ($i = 0; $i < count($arr_month); $i++) {
                            $type = strtoupper(trim(str_replace("[", "", str_replace("]", "", $arr_month[$i]))));
                            if ($type == "FP" || $type == "FULLPAYMENT") {
                                $fp1 += round(floatval(str_replace(",", "", $arr_principal[$i])), 2);
                                $fp2 += round(floatval(str_replace(",", "", $arr_interest[$i])), 2);
                            } else if ($type == "AT NEED" || $type == "AT-NEED") {
                                $cash1 += round(floatval(str_replace(",", "", $arr_principal[$i])), 2);
                                $cash2 += round(floatval(str_replace(",", "", $arr_interest[$i])), 2);
                            } else if ($type == "DP" || $type == "DOWNPAYMENT") {
                                $dp1 += round(floatval(str_replace(",", "", $arr_principal[$i])), 2);
                                $dp2 += round(floatval(str_replace(",", "", $arr_interest[$i])), 2);
                            } else if ($type == "CASH") {
                                echo $cib;
                                exit();
                                $cash1 += round(floatval(str_replace(",", "", $arr_principal[$i])), 2);
                                $cash2 += round(floatval(str_replace(",", "", $arr_interest[$i])), 2);
                            } else {
                                $lef3 = substr($type, 0, 3);
                                if ($lef3 == "JAN" || $lef3 == "FEB" || $lef3 == "MAR" || $lef3 == "APR" || $lef3 == "MAY" || $lef3 == "JUN" || $lef3 == "JUL" || $lef3 == "AUG" || $lef3 == "SEP" || $lef3 == "OCT" || $lef3 == "NOV" || $lef3 == "DEC") {
                                    $ins1 += round(floatval(str_replace(",", "", $arr_principal[$i])), 2);
                                    $ins2 += round(floatval(str_replace(",", "", $arr_interest[$i])), 2);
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
                            $rschkme = DB::connections($db)
                                ->table('tpnpa')
                                ->select('saleid', 'tpnpa.opnumber')
                                ->jeftJoin('torderpayment', 'tpnpa.opnumber', '=', 'torderpayment.opnumber')
                                ->where('tpnpa.brcode', $brcode)
                                ->where('tpnpa.contractnumber', $contnum)
                                ->get();

                            if (intval($rschkme->fields["saleid"]) == 1) {
                                $charfp = "cash";
                                $disopno = $rschkme->fields["opnumber"];
                            }

                            if ($disopno != "") {
                                $rschkme = DB::connections($db)
                                    ->table('tcashsales')
                                    ->where('brcode', $brcode)
                                    ->where('opnumber', $disopno)
                                    ->first();

                                if ($rschkme->count() > 0) $charfp = "cash";

                                $rschkme = DB::connections($db)
                                    ->table('tatneed')
                                    ->where('brcode', $brcode)
                                    ->where('opnumber', $disopno)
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

                            try {
                                CRJLot::create($data);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'message' => 'Error: ' . $e->getMessage()
                                ], 400);
                            }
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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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
                                'brcode' => $tmporsource,
                                'brcode' => $ornumber,
                                'brcode' => 'dp',
                                'brcode' => $dp1,
                                'brcode' => $dp2,
                                'brcode' => $myuid,
                            ];

                            try {
                                CRJLot::create($data);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'message' => 'Error: ' . $e->getMessage()
                                ], 400);
                            }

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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                            try {
                                DB::table('fin_tbl_crjlot')->create($data);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'message' => 'Error: ' . $e->getMessage()
                                ], 400);
                            }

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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                            try {
                                CRJLot::create($data);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'message' => 'Error: ' . $e->getMessage()
                                ], 400);
                            }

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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                            try {
                                CRJLot::create($data);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'message' => 'Error: ' . $e->getMessage()
                                ], 400);
                            }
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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                                try {
                                    CRJSundries::create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                                try {
                                    CRJSundries::create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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
                        try {
                            CRJSundries::create($data);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }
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
                        try {
                            CRJSundries::create($data);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }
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

                        try {
                            CRJSundries::create($data);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }
                    }
                    if (trim($rs1->fields["acctcode"]) != "") {
                        for ($i = 0; $i < count($arr_acctcode); $i++) {
                            $acde = trim($arr_acctcode[$i]);
                            $arr_acde = explode(" ", $acde);
                            $acdr = round(floatval(str_replace(",", "", $arr_debit[$i])), 2);
                            $accr = round(floatval(str_replace(",", "", $arr_credit[$i])), 2);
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

                                try {
                                    CRJSundries::create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
                                if ($acde == "502 210") {
                                    // $sql = "SELECT * FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$tmporsource' AND ornumber='$ornumber'";
                                    $rschkmenow = DB::table('fin_tbl_crjlot_detail')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $tmporsource)
                                        ->where('ornumber', $ornumber)
                                        ->get();
                                    if ($rschkmenow->count() <= 0) {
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

                                            try {
                                                DB::table('fin_tbl_crjlot_detail')->create($data);
                                            } catch (QueryException $e) {
                                                // Something went wrong with the query
                                                DB::rollback();
                                                return response()->json([
                                                    'message' => 'Error: ' . $e->getMessage()
                                                ], 400);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $rs1 = null;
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

                        try {
                            CRJHead::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            CRJLot::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            DB::table('fin_tbl_crjlot_detail')->where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                            CRJSundries::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }
                    }
                    return response()->json(['message' => "NOTICE: Please check Contract #$contnum -> OR #$ornumber -> dr=$ledger_dr -> cr=$ledger_cr"], 400);
                }
            } else {
                $rsbody = DB::connections($db)
                    ->table('tordetail')
                    ->select('tordetail.glcode', 'tordetail.debit', 'tordetail.credit', 'tormast.vat')
                    ->leftJoin('tormast', 'tordetail.headuid', '=', 'tormast.uniqueid')
                    ->where('tordetail.headuid', $unikid)
                    ->get();

                foreach ($rsbody as $item) {
                    $acde = trim($item["glcode"]);
                    $arr_acde = explode(" ", $acde);
                    $acdr = round(floatval($item["debit"]), 2);
                    $accr = round(floatval($item["credit"]), 2);
                    $newcr = $accr;
                    $newdr = $acdr;
                    $disvat = 0;
                    $myvatrate = round(floatval($item["vat"]), 2);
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
                            'brcode' => $brcode,
                            'orsource' => $tmporsource,
                            'ornumber' => $ornumber,
                            'paytype' => 'reserve',
                            'principal' => $accr,
                            'interest' => $acdr,
                            'headuid' => $myuid,
                        ];

                        try {
                            CRJLot::create($data);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }

                        $rsdeplot = DB::connections($db)
                            ->table('tlotresbody')
                            ->select('tab1.lotid', 'tab1.areaid', 'tab1.areaname', 'tlotresbody.lotprice', 'tlotresbody.totalprice')
                            ->leftJoin(
                                DB::raw('(SELECT tlots.*, lbbranchlotarea.areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid = lbbranchlotarea.areaid) as tab1'),
                                'tlotresbody.lotid',
                                '=',
                                'tab1.lotid'
                            )
                            ->where('tlotresbody.brcode', $brcode)
                            ->where('tlotresbody.reservecode', $refnum)
                            ->get();

                        if ($rsdeplot->count() <= 0) {
                            $rsdel = CRJHead::where('brcode', $brcode)
                                ->whereBetween('ordate', $ordate2)
                                ->get();

                            foreach ($rsdel as $del) {
                                $del_orsrc = $del["orsource"];
                                $del_ornum = $del["ornumber"];

                                try {
                                    CRJHead::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    CRJLot::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    DB::table('fin_tbl_crjlot_detail')->where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                    CRJSundries::where('brcode', $brcode)->where('orsource', $del_orsrc)->where('ornumber', $del_ornum)->delete();
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                                try {
                                    DB::table('fin_tbl_crjlot_detail')->create($data);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'message' => 'Error: ' . $e->getMessage()
                                    ], 400);
                                }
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

                    try {
                        CRJSundries::create($data);
                    } catch (QueryException $e) {
                        // Something went wrong with the query
                        DB::rollback();
                        return response()->json([
                            'message' => 'Error: ' . $e->getMessage()
                        ], 400);
                    }
                }
            }
            if ($vatrate > 0 && $vatable > 0) {
                $vatamt = round($vatable / (1 + $vatrate), 2);
                $vat = $vatable - $vatamt;
                //-- CRJ Head
                try {
                    CRJHead::where('brcode', $brcode)
                        ->where('orsource', $tmporsource)
                        ->where('ornumber', $ornumber)
                        ->update([
                            'netvat' => $netvat,
                            'vatrate' => $vatrate,
                            'vat' => $vat,
                            'vatincome' => $vatincome,
                        ]);
                } catch (QueryException $e) {
                    // Something went wrong with the query
                    DB::rollback();
                    return response()->json([
                        'message' => 'Error: ' . $e->getMessage()
                    ], 400);
                }
            }
        }

        //Gather cancelled contract
        if ($brcode == "018") $db1 = "IARS";
        else $db1 = "IARS_" . $brcode;

        $rs_cancel = DB::connections($db1)
            ->table('tPNPA')
            ->select('ContractNumber', 'ContractDate', 'ContractYear', 'CancelDate')
            ->where('Cancelled', 1)
            ->whereDate('CancelDate', '<=', $date2)
            ->whereNotIn('ContractNumber', function ($query) use ($date2) {
                $query->select('ContractNumber')
                    ->from('fin_tbl_cancelContract')
                    ->whereDate('CancelDate', '<=', $date2);
            })
            ->orderBy('ContractNumber')
            ->get();

        if (!$rs_cancel->isEmpty()) {
            foreach ($rs_cancel as $rowc) {
                $contno = trim($rowc["ContractNumber"]);
                $ContractDate = date("Y-m-d", strtotime($rowc['ContractDate']));
                $ContractYear = intval($rowc['ContractYear']);
                $CancelDate = date("Y-m-d", strtotime($rowc['CancelDate']));

                $rs_runbal = DB::connections($db1)
                    ->table('tSlBody')
                    ->select('RunBal', 'RunBalTriv')
                    ->where('ContractNumber', $contno)
                    ->whereDate('RefDate', '<=', $CancelDate)
                    ->orderByDesc('UniqueId')
                    ->first();
                $RunBal = ($rs_runbal->isEmpty()) ? '0' : round(floatval($rs_runbal->fields["RunBal"]), 2);
                $RunBalTriv = ($rs_runbal->isEmpty()) ? '0' : round(floatval($rs_runbal->fields["RunBalTriv"]), 2);

                if (($RunBal + $RunBalTriv) > 0) {
                    $rs_chk = CancelContract::select('contractnumber', 'cancelDate')
                        ->where('contractnumber', $contno)
                        ->whereDate('cancelDate', $CancelDate)
                        ->get();
                    if ($rs_chk->EOF) {
                        $data = [
                            'brcode' => $brcode,
                            'cancelDate' => $CancelDate,
                            'contractnumber' => $contno,
                            'ContractDate' => $ContractDate,
                            'ContractYear' => $ContractYear,
                            'lot_bal' => $RunBal,
                            'triv_bal' => $RunBalTriv,
                        ];
                        try {
                            CancelContract::create($data);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'message' => 'Error: ' . $e->getMessage()
                            ], 400);
                        }
                    }
                }
            }
        }

        //Check if O
        //$query = "SELECT DISTINCT p.ContractNumber FROM tPNPA AS p LEFT OUTER JOIN fin_tbl_crjhead AS crj ON p.ContractNumber = crj.contractnumber LEFT OUTER JOIN tOrMast AS O ON O.RefNumber = crj.contractnumber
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
            }
        }

        DB::commit();
        return response()->json($arr);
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
                if (intval($rs->fields["posted"]) != 1) {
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

        DB::beginTransaction();

        $data = [
            'posted' => 1,
            'postedBy' => $postedby
        ];

        try {
            CRJHead::where('brcode', $brcode)
                ->whereBetween('ordate', $ordate1)
                ->update($data);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 200);
        }

        //Create JV
        $sign1 = "";
        $sign2 = "";
        $sign3 = "";

        $rssign = tJvDvHead::select('preparedby', 'checkedby', 'approvedby')
            ->where('brcode', $brcode)
            ->orderByDesc('jvdate')
            ->first();

        if ($rssign->count() > 0) {
            $sign1 = trim(strtoupper($rssign->fields["preparedby"]));
            $sign2 = trim(strtoupper($rssign->fields["checkedby"]));
            $sign3 = trim(strtoupper($rssign->fields["approvedby"]));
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
            try {
                tJvDvHead::create($data);
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'message' => 'Error: ' . $e->getMessage()
                ], 400);
            }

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
                try {
                    tJvDvBody::create($data);
                } catch (QueryException $e) {
                    // Something went wrong with the query
                    DB::rollback();
                    return response()->json([
                        'message' => 'Error: ' . $e->getMessage()
                    ], 400);
                }

                //-- BodyAr
                $data = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvno1,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
                try {
                    JVDvAr::create($data);
                } catch (QueryException $e) {
                    // Something went wrong with the query
                    DB::rollback();
                    return response()->json([
                        'message' => 'Error: ' . $e->getMessage()
                    ], 400);
                }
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
            try {
                tJvDvHead::create($data);
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'message' => 'Error: ' . $e->getMessage()
                ], 400);
            }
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
                try {
                    tJvDvBody::create($data);
                } catch (QueryException $e) {
                    // Something went wrong with the query
                    DB::rollback();
                    return response()->json([
                        'message' => 'Error: ' . $e->getMessage()
                    ], 400);
                }

                $data = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvno2,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
                try {
                    JVDvAr::create($data);
                } catch (QueryException $e) {
                    // Something went wrong with the query
                    DB::rollback();
                    return response()->json([
                        'message' => 'Error: ' . $e->getMessage()
                    ], 400);
                }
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

        DB::beginTransaction();
        try {
            tJvDvHead::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBody::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvBodyDetail::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            tJvDvAr::where('brcode', $brcode)->whereIn('jvnumber', [$jvno1, $jvno2])->delete();
            $data = [
                'posted' => 0,
                'remarks' => $postedby,
            ];
            CRJHead::where('brcode', $brcode)->whereBetween('ordate', [$date1, $date2])->update($data);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }

        DB::commit();
        return response()->json(['message' => "CRJ Successfully unposted with JV # $jvno1 and $jvno2"], 400);
    }

    public function test(Request $request)
    {
        // return response()->json(['message' => 'jokoy']);
        $result = CRJHead::select('uid', 'brcode', 'orsource', 'ornumber', 'ordate', 'contractnumber', 'payee', 'amount', 'posted', 'postedby', 'cash', 'card', 'chk', 'orstatus', 'remarks', 'netvat', 'vat', 'vatincome', 'vatrate', 'origsource', 'areaid')
            ->get();

        return $result;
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
                return response()->json(['message' => 'Sorry, we couldn not retrieve any CRJ records.'], 400);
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
                return response()->json(['message' => 'Sorry, we couldn not retrieve any Area GPR records for CRJ Lot.'], 400);
            }

            // validate data for CRJPrinting2
            $exp_area_gpr = areaGPR::select('areaid', 'areaname', 'bookcode')
                ->where('brcode', '=', $brcode)
                ->where('expansion', '=', 1)
                ->distinct()
                ->get();

            if (count($exp_area_gpr) <= 0) {
                return response()->json(['message' => 'Sorry, we couldn not retrieve any Area GPR records for CRJ Expand.'], 400);
            }

            // validate data for CRJPrinting11_09182018
            $orsource = CRJHead::select('orsource')
                ->where('brcode', $brcode)
                ->whereBetween('ordate', [$start_period, $end_period])
                ->orderBy('orsource')
                ->distinct()
                ->get();

            if (count($orsource) <= 0) {
                return response()->json(['message' => 'Sorry, we couldn not retrieve any OR Source records.'], 400);
            }
        }

        return response()->json(['message' => 'Loading... Please wait...'], 200);
    }
}
