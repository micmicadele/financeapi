<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\CashReceiptsJournalHead;
use App\Models\Finance\tAtNeed;
use App\Models\Finance\tCashSales;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tPNPA;
use App\Models\Finance\tSlBody;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CashReceiptsJournalCtrl extends Controller
{
    //-- Check if previous data are posted
    public function checkIfPosted(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $crjhead = CashReceiptsJournalHead::where('brcode', $request->brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', 0)
            ->first();

        if (!$crjhead) {

            $crjheadBrcode = CashReceiptsJournalHead::where('brcode', '=', $request->brcode)
                ->orderBy('contdate')
                ->value('brcode');

            if (!$crjheadBrcode) {
                // Handle case when no record exists for the branch
            } else {
                return response()
                    ->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }
    }

    //--gathering of data
    public function getAllData(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);
        $currentMonth = date("n", strtotime($date_periods->start_period));
        $currentYear = date("Y", strtotime($date_periods->start_period));
        $date11 = date("m/d/Y", strtotime($date_periods->start_period)) . " 23:59";
        $date21 = date("m/d/Y", strtotime($date_periods->end_period)) . " 23:59";
        $brcode = $request->brcode;


        //-- Check if previous data are posted
        $finTblCrjhead = DB::table('fin_tbl_crjhead')
            ->where('brcode', $request->brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', 0)
            ->select()->first();

        if ($finTblCrjhead !== null) {

            $finTablCrjhead = DB::table('fin_tbl_crjhead')
                ->where('brcode', $request->brcode)
                ->select()->first();

            if (!$finTablCrjhead) {
            } else {
                return response()
                    ->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }

        $finTblCrjhead = DB::table('fin_tbl_crjhead')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', 1)
            ->select()->first();

        if ($finTblCrjhead !== null) {
            return response()
                ->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
        }

        //-- Begin
        $db = "IARS";
        if ($brcode == "001") {
            echo "errorHead Office?";
            exit();
        }
        if ($brcode != "018") $db = "IARS_" . $brcode;

        //-- Remove everything
        $sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND ordate BETWEEN '$date11' AND '$date21'";
        $rsdel = DB::table('fin_tbl_crjhead')
            ->where('brcode', '=', $brcode)
            ->whereBetween('ordate', [$date11, $date21])
            ->select();

        foreach ($rsdel as $del) {
            $del_orsrc = $del["orsource"];
            $del_ornum = $del["ornumber"];
            $del_uid = intval($del["uid"]);

            $sql = "DELETE FROM fin_tbl_crjhead WHERE brcode='$brcode' AND uid=$del_uid";

            DB::table('fin_tbl_crjhead')->where('brcode', $request->brcode)->where('uid', $del_uid)->delete();
            DB::table('fin_tbl_crjlot')->where('brcode', $request->brcode)->where('headuid', $del_uid)->delete();
            DB::table('fin_tbl_crjlot_detail')->where('brcode', $request->brcode)->where('headuid', $del_uid)->delete();
            DB::table('fin_tbl_crjsundries')->where('brcode', $request->brcode)->where('headuid', $del_uid)->delete();
        }

        //-- Cash accounts
        $rsca = DB::table('tcashaccounts')
            ->where('brcode', $request->brcode)
            ->whereRaw("LEFT(acctcode, 7) = '100'")
            ->get();

        //$sql = "SELECT * FROM tormast WHERE brcode='$brcode' AND ordate BETWEEN '$date1' AND '$date2' AND posted=0 AND cancelled=0";
        DB::table('tormast')
            ->leftJoin('tOrDetail', 'tOrMast.UniqueId', '=', 'tOrDetail.headuid')
            ->where('tOrMast.brcode', $request->brcode)
            ->whereBetween('tOrMast.ordate', [$date_periods->start_period, $date_periods->end_period])
            ->where('tOrMast.posted', 0)
            ->where('tOrMast.cancelled', 0)
            ->get();

        $rs = DB::table('tormast')
            ->select('uniqueid', 'recfromname', 'orsource', 'ornumber', 'ordate', 'refdoc', 'refnumber', 'checknumber', 'bankname', 'amount', 'chkamount', 'cardamount')
            ->where('brcode', $request->brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy(['orsource', 'ornumber', 'ordate'])
            ->get();


        foreach ($rs as $row) {
            $unikid = intval($row["uniqueid"]);
            //$payee = str_replace("'", "`", $row["recfromname"]);
            $payee = str_replace("'", "`", ($row["recfromname"]));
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

            $rscash = DB::table('tordetail')
                ->where('headuid', $unikid)
                ->select('glcode', 'glname', 'debit')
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
            $rscash = null;

            //-- Total credit
            $rstotal = DB::table('tordetail')
                ->where('headuid', $unikid)
                ->selectRaw('SUM(credit) As totalcr');

            $totalcr = is_null($rstotal["totalcr"]) ? 0 : round(floatval($rstotal["totalcr"]), 2);
            $rstotal = null;

            $sql = "";
            if ($refdoc == 3) {
                $rs1 = DB::table('tpnpa')
                    ->leftJoin('ttrivplan', 'tpnpa.contractnumber', '=', 'ttrivplan.contractnumber')
                    ->where('tpnpa.brcode', $brcode)
                    ->where('tpnpa.opnumber', $refnum);
            }
            if ($refdoc == 4) {
                $rs1 = DB::table('tpnpa')
                    ->leftJoin('ttrivplan', 'tpnpa.contractnumber', '=', 'ttrivplan.contractnumber')
                    ->where('tpnpa.brcode', $brcode)
                    ->where('tpnpa.contractnumber', $refnum);
            }
            if ($rs1 != "") {
                // $rs1 = $ar->execute($sql);
                if ($rs1 !== 0) {
                    $contnum = strtoupper(trim($rs1["contractnumber"]));
                    $contyear = intval($rs1["contractyear"]);
                    $trivtype = is_null($rs1["trivtype"]) ? "" : strtoupper(trim($rs1["trivtype"]));
                }
            }

            //---update 01312019
            $crjheadareaid = "";
            $uidcontnum = "";

            if ($refdoc == 4) {
                $uidcontnum = $refnum;
                //orig code
                //$sql = "SELECT TOP 1 areaid FROM lbBranchLotArea LEFT JOIN tSlLots ON AreaName=LotArea WHERE ContractNumber='$uidcontnum'";

                $rsareaidhead = DB::table('tLots')
                    ->where('ContractNumber', $uidcontnum)
                    ->select('areaid')
                    ->get();

                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                $rsareaidhead = null;

                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::table('tlots')->where('contractnumber', $uidcontnum);
                    $crjheadareaid = trim($rsareaidhead["areaid"]);
                    $rsareaidhead = null;
                }
            } else if ($refdoc == 1) {
                $uidcontnum = $refnum;

                $rsareaidhead = DB::table('tlots')
                    ->leftJoin('tlotresbody', 'tlots.lotid', '=', 'tlotresbody.lotid')
                    ->where('tlotresbody.reservecode', $uidcontnum)
                    ->select('tlots.areaid')
                    ->get();

                $crjheadareaid = trim($rsareaidhead["areaid"]);
            } else if ($refdoc == 3) {
                $uidcontnum = $contnum;
                $rsareaidhead = DB::table('tLots')
                    ->where('ContractNumber', $uidcontnum)
                    ->select('areaid')
                    ->get();

                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                $rsareaidhead = null;
                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::table('tlots')
                        ->where('contractnumber', $uidcontnum)
                        ->select('areaid')
                        ->get();

                    $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                    $rsareaidhead = null;
                }
            } else if ($refdoc == 7 && strlen(trim($refnum)) > 10) {
                $uidcontnum = $refnum;
                $rsareaidhead = DB::table('tLots')
                    ->where('ContractNumber', $uidcontnum)
                    ->select('areaid')
                    ->first()
                    ->get();

                $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                $rsareaidhead = null;
                if ($crjheadareaid == "") {
                    $rsareaidhead = DB::table('areaid')
                        ->where('contractnumber', $uidcontnum)
                        ->select('areaid')
                        ->get();

                    $crjheadareaid = trim($rsareaidhead->fields["areaid"]);
                    $rsareaidhead = null;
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
                'payee' => $payee,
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
                $fin = DB::table('fin_tbl_crjhead')->insert($data);

                DB::commit();
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]);
            }
            if ($cancel == 1) continue;

            $myuid = 0;

            $oruid = DB::table('fin_tbl_crjhead')
                ->where('brcode', $brcode)
                ->where('orsource', $tmporsource)
                ->where('ornumber', $ornumber)
                ->select('uid')
                ->first()
                ->get();

            if ($oruid !== null) $myuid = $oruid->fields["uid"];

            $oruid = null;

            if ($contnum != "") { //-- Gather data from ledger
                //-- Lots under this account
                $rslots = DB::raw("SELECT DISTINCT tab1.areaid, tab1.areaname, tab1.lotid, tab1.lotprice, tab1.totalprice FROM tsllots LEFT JOIN (SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice FROM tpnpa LEFT JOIN (SELECT tlotbuybody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice FROM tlotbuybody LEFT JOIN (SELECT tlots.*, areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tbl2 ON tlotbuybody.lotid=tbl2.lotid) As tbl1 ON tpnpa.buyerscode=tbl1.buyerscode WHERE contractnumber='$contnum') As tab1 ON tsllots.contractnumber=tab1.contractnumber WHERE tsllots.brcode='$brcode' AND tsllots.contractnumber='$contnum'");

                if ($rslots["lotprice"] == 0) {
                    $rslots = DB::raw("SELECT DISTINCT tab1.areaid, tab1.areaname, tab1.lotid, tab1.contractprice as lotprice, tab1.contractprice as totalprice FROM tsllots LEFT JOIN (SELECT contractnumber, lotid, areaid, areaname, lotprice, totalprice, contractprice FROM tpnpa LEFT JOIN (SELECT tlotbuybody.buyerscode, tbl2.areaid, tbl2.lotid, tbl2.areaname, lotprice, totalprice FROM tlotbuybody LEFT JOIN (SELECT tlots.*, areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tbl2 ON tlotbuybody.lotid=tbl2.lotid) As tbl1 ON tpnpa.buyerscode=tbl1.buyerscode WHERE contractnumber='$contnum') As tab1 ON tsllots.contractnumber=tab1.contractnumber WHERE tsllots.brcode='$brcode' AND tsllots.contractnumber='$contnum'");
                }

                //-- Ledger details
                $rs1 = tSlBody::select('cashinbank', 'mimonth', 'contreclot', 'contrecplan', 'intinclot', 'intincplan', 'acctcode', 'debit', 'credit', 'insuranceprem')
                    ->where('brcode', '=', $brcode)
                    ->where('contractnumber', '=', $contnum)
                    ->whereIn('refdoc', ['OR', 'SM', 'BC', 'CSBI', 'BOC'])
                    ->where('refnumber', '=', $ornumber)
                    ->get();

                if ($rs1 !== null) {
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
                            $rschkme = tPNPA::where('tpnpa.brcode[, ' - '', $brcode)
                                ->where('contractnumber', '=', $contnum)
                                ->select(['saleid', 'tpnpa.opnumber'])
                                ->get();

                            if (intval($rschkme->fields["saleid"]) == 1) {
                                $charfp = "cash";
                                $disopno = $rschkme->fields["opnumber"];
                            }
                            $rschkme = null;
                            if ($disopno != "") {
                                $rschkme = tCashSales::where('brcode', '=', $brcode)
                                    ->where('opnumber', '=', $disopno)
                                    ->first();

                                if ($rschkme !== null) $charfp = "cash";
                                $rschkme = null;

                                $rschkme = tAtNeed::where('brcode', '=', $brcode)
                                    ->where('opnumber', '=', $disopno)
                                    ->first();

                                if ($rschkme !== null) $charfp = "cash";
                                $rschkme = null;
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
                                $finTblCrjlot = DB::table('fin_tbl_crjlot')->insert($data);
                                DB::commit();
                                return response()->json(['message' => "Saving has been successful!"]);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Error: ' . $e->getMessage()
                                ]);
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
                                if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr .= "CN " . $contnum . "\n";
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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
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
                                $fin = DB::table('fin_tbl_crjlot')->insert($data);
                                DB::commit();
                                return response()->json(['message' => "Saving has been successful!"]);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Error: ' . $e->getMessage()
                                ]);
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
                                if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr .= "CN " . $contnum . "\n";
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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);

                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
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


                            // $sql = "INSERT ?INTO fin_tbl_crjlot (brcode, orsource, ornumber, paytype, principal, interest, headuid) VALUES
                            // ('$brcode', '$tmporsource', '$ornumber', 'cash', $cash1, $cash2, $myuid)";

                            $data = (array) [
                                'brcode' => $brcode,
                                'brcode' => $tmporsource,
                                'brcode' => $ornumber,
                                'brcode' => 'cash',
                                'brcode' => $cash1,
                                'brcode' => $cash2,
                                'brcode' => $myuid,
                            ];

                            try {
                                $fin = DB::table('fin_tbl_crjlot')->insert($data);
                                DB::commit();
                                return response()->json(['message' => "Saving has been successful!"]);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Error: ' . $e->getMessage()
                                ]);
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
                                if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr .= "CN " . $contnum . "\n";
                                if (is_nan($share1) == 1) $share1 = 0;
                                if (is_nan($share2) == 1) $share2 = 0;

                                // $sql = "INSERT INTO fin_tbl_crjlot_detail
                                // (brcode, orsource, ornumber, lotid, areaid, areaname, lotprice, totalprice, paytype, principal, interest, contractnumber, contractyear, headuid) VALUES
                                // ('$brcode', '$tmporsource', '$ornumber', '$lotid', '$areaid', '$areaname', $lotprice, $totallotprice, 'cash', $share1, $share2, '$contnum', $contyear, $myuid)";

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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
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
                            // $sql = "INSERT INTO fin_tbl_crjlot (brcode, orsource, ornumber, principal, interest, headuid, vat) VALUES
                            // ('$brcode', '$tmporsource', '$ornumber', $ins1, $ins2, $myuid, $disvat)";
                            $data = (array) [
                                'brcode' => $brcode,
                                'brcode' => $tmporsource,
                                'brcode' => $ornumber,
                                'brcode' => $ins1,
                                'brcode' => $ins2,
                                'brcode' => $myuid,
                                'brcode' => $disvat
                            ];

                            try {
                                $fin = DB::table('fin_tbl_crjlot')->insert($data);
                                DB::commit();
                                return response()->json(['message' => "Saving has been successful!"]);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Error: ' . $e->getMessage()
                                ]);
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
                                if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr .= "CN " . $contnum . "\n";
                                if (is_nan($share1) == 1) $share1 = 0;
                                if (is_nan($share2) == 1) $share2 = 0;

                                if ($lotcount == 1) {
                                    $share1 = $ins1;
                                    $share2 = $ins2;
                                }

                                // $sql = "INSERT INTO fin_tbl_crjlot_detail (
                                // brcode, orsource, ornumber, lotid, areaid, areaname, lotprice, totalprice, principal, interest, contractnumber, contractyear, headuid, vat) VALUES
                                // ('$brcode', '$tmporsource', '$ornumber', '$lotid', '$areaid', '$areaname', $lotprice, $totallotprice, $share1, $share2, '$contnum', $contyear, $myuid, $disvat)";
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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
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
                            // $sql = "INSERT INTO fin_tbl_crjlot
                            // (brcode, orsource, ornumber, principal, interest, headuid, vat) VALUES ('$brcode', '$tmporsource', '$ornumber', $ins1, $ins2, $myuid, $disvat)";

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
                                $fin = DB::table('fin_tbl_crjlot')->insert($data);
                                DB::commit();
                                return response()->json(['message' => "Saving has been successful!"]);
                            } catch (QueryException $e) {
                                // Something went wrong with the query
                                DB::rollback();
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Error: ' . $e->getMessage()
                                ]);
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
                                if (is_nan($share1) == 1 || is_nan($share2) == 1) $arr .= "CN " . $contnum . "\n";
                                if (is_nan($share1) == 1) $share1 = 0;
                                if (is_nan($share2) == 1) $share2 = 0;

                                // $sql = "INSERT INTO fin_tbl_crjlot_detail
                                // (brcode, orsource, ornumber, lotid, areaid, areaname, lotprice, totalprice, principal, interest, contractnumber, contractyear, headuid, vat) VALUES
                                // ('$brcode', '$tmporsource', '$ornumber', '$lotid', '$areaid', '$areaname', $lotprice, $totallotprice, $share1, $share2, '$contnum', $contyear, $myuid, $disvat)";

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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
                                }
                            }
                        }
                    }
                    //-- CRJ Sundries
                    //-- Cash in bank
                    if ($cib != 0) {

                        if (count($arrfoundCashAccount) > 0) {
                            foreach ($arrfoundCashAccount as $rec) {
                                $cashcode = $rec["cashcode"];
                                $cashname = $rec["cashname"];
                                $cashamt = $rec["cashamt"];

                                // $sql = "INSERT INTO fin_tbl_crjsundries
                                // (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES
                                // ('$brcode', '$tmporsource', '$ornumber', '$cashcode', $cashamt, 0, '', $contyear, $myuid)";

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
                                    $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
                                }
                            }
                        } else {
                            if (substr(trim($cashcode), 0, 3) != "100") {
                                $cashcode = "100 900-01";
                                $cashname = "ADVANCES TO EGMPC MAIN";

                                // $sql = "INSERT INTO fin_tbl_crjsundries
                                // (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES
                                // ('$brcode', '$tmporsource', '$ornumber', '$cashcode', $cib, 0, '', $contyear, $myuid)";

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
                                    $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
                                }
                            }
                        }
                    }
                    //-- EPI - Principal
                    if ($plan1 != 0) {
                        $data = (array)[];
                        if ($trivtype == "TRIVANTAGE GOLD") {
                            // $sql = "INSERT INTO fin_tbl_crjsundries
                            // (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES
                            // ('$brcode', '$tmporsource', '$ornumber', '100 200-06', 0, $plan1, '$trivtype', $contyear, $myuid)";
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
                            // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES ('$brcode', '$tmporsource', '$ornumber', '100 200-03', 0, $plan1, '$trivtype', $contyear, $myuid)";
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
                            $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                            DB::commit();
                            return response()->json(['message' => "Saving has been successful!"]);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'success' => false,
                                'message' => 'Error: ' . $e->getMessage()
                            ]);
                        }
                    }
                    //-- EPI - Interest
                    if ($plan2 != 0) {

                        $data = (array) [];
                        if ($trivtype == "TRIVANTAGE GOLD") {
                            // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid) VALUES
                            // ('$brcode', '$tmporsource', '$ornumber', '400 200-05', 0, $plan2, '$trivtype', $contyear, $myuid)";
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
                            // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid, vat) VALUES
                            // ('$brcode', '$tmporsource', '$ornumber', '400 200-03', 0, $plan2, '$trivtype', $contyear, $myuid, $disvat)";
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
                            $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                            DB::commit();
                            return response()->json(['message' => "Saving has been successful!"]);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'success' => false,
                                'message' => 'Error: ' . $e->getMessage()
                            ]);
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
                        // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid, vat) VALUES
                        // ('$brcode', '$tmporsource', '$ornumber', '400 400-27', 0, $insurance, '', $contyear, $myuid, $disvat)";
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
                            $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                            DB::commit();
                            return response()->json(['message' => "Saving has been successful!"]);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'success' => false,
                                'message' => 'Error: ' . $e->getMessage()
                            ]);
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
                                // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid, vat)
                                // VALUES ('$brcode', '$tmporsource', '$ornumber', '$acde', $acdr, $accr, '', $contyear, $myuid, $disvat)";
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
                                    $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
                                }
                                if ($acde == "502 210") {
                                    // $sql = "SELECT * FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$tmporsource' AND ornumber='$ornumber'";
                                    $rschkmenow = DB::table('fin_tbl_crjlot_detail')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $tmporsource)
                                        ->where('ornumber', $ornumber)
                                        ->select()->get();
                                    if ($rschkmenow->isEmpty()) {
                                        foreach ($rslots as $lot) {
                                            $lotid = $lot["lotid"];
                                            $areaid = $lot["areaid"];
                                            $areaname = ($lot["areaname"]);
                                            $areaname = str_replace("?", "N", str_replace("Ñ", "N", $areaname));
                                            $lotprice = round(floatval($lot["lotprice"]), 2);
                                            $totallotprice = round(floatval($lot["totalprice"]), 2);

                                            // $sql = "INSERT INTO fin_tbl_crjlot_detail
                                            // (brcode, orsource, ornumber, lotid, areaid, areaname, lotprice, totalprice, paytype, principal, interest, contractnumber, contractyear, headuid) VALUES
                                            //  ('$brcode', '$tmporsource', '$ornumber', '$lotid', '$areaid', '$areaname', $lotprice, $totallotprice, 'dp', 0, 0, '$contnum', $contyear, $myuid)";
                                            $data = (array) [
                                                'brcode' => $brcode,
                                                'brcode' => $tmporsource,
                                                'brcode' => $ornumber,
                                                'brcode' => $lotid,
                                                'brcode' => $areaid,
                                                'brcode' => $areaname,
                                                'brcode' => $lotprice,
                                                'brcode' => $totallotprice,
                                                'brcode' => 'dp',
                                                'brcode' => 0,
                                                'brcode' => 0,
                                                'brcode' => $contnum,
                                                'brcode' => $contyear,
                                                'brcode' => $myuid,
                                            ];

                                            try {
                                                $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                                DB::commit();
                                                return response()->json(['message' => "Saving has been successful!"]);
                                            } catch (QueryException $e) {
                                                // Something went wrong with the query
                                                DB::rollback();
                                                return response()->json([
                                                    'success' => false,
                                                    'message' => 'Error: ' . $e->getMessage()
                                                ]);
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
                    // $sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND ordate BETWEEN '$date1' AND '$date2'";
                    $rsdel = DB::table('fin_tbl_crjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
                        ->select()->get();

                    foreach ($rsdel as $del) {
                        $del_orsrc = $del["orsource"];
                        $del_ornum = $del["ornumber"];

                        DB::table('fin_tbl_crjhead')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                        DB::table('fin_tbl_crjlot')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                        DB::table('fin_tbl_crjlot_detail')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                        DB::table('fin_tbl_crjsundries')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                    }
                    return response()->json(['message' => "NOTICE: Please check Contract #$contnum -> OR #$ornumber -> dr=$ledger_dr -> cr=$ledger_cr"], 400);
                }
                $rslots = null;
            } else {
                $rsbody = DB::table('tordetail')
                    ->leftJoin('tormast', 'tordetail.headuid', '=', 'tormast.uniqueid')
                    ->where('tordetail.headuid', '=', $unikid)
                    ->select('tordetail.glcode', 'tordetail.debit', 'tordetail.credit', 'tormast.vat');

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
                        // $sql = "INSERT INTO fin_tbl_crjlot (brcode, orsource, ornumber, paytype, principal, interest, headuid) VALUES
                        //  ('$brcode', '$tmporsource', '$ornumber', 'reserve', $accr, $acdr, $myuid)";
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
                            $fin  = DB::table('fin_tbl_crjlot')->insert($data);
                            DB::commit();
                            return response()->json(['message' => "Saving has been successful!"]);
                        } catch (QueryException $e) {
                            // Something went wrong with the query
                            DB::rollback();
                            return response()->json([
                                'success' => false,
                                'message' => 'Error: ' . $e->getMessage()
                            ]);
                        }

                        $rsdeplot = DB::raw("SELECT tab1.lotid, tab1.areaid, tab1.areaname, tlotresbody.lotprice, tlotresbody.totalprice FROM tlotresbody LEFT JOIN (SELECT tlots.*, lbbranchlotarea.areaname FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) as tab1 ON (tlotresbody.lotid=tab1.lotid) WHERE tlotresbody.brcode='$brcode' AND tlotresbody.reservecode='$refnum'");

                        if ($rsdeplot->isEmpty()) {
                            $sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND ordate BETWEEN '$date11' AND '$date21'";
                            $rsdel = $fin->execute($sql);

                            $rsdel = DB::table('fin_tbl_crjhead')
                                ->where('brcode', '=', $brcode)
                                ->whereBetween('ordate', [$date11, $date21])
                                ->select();

                            foreach ($rsdel as $del) {
                                $del_orsrc = $del["orsource"];
                                $del_ornum = $del["ornumber"];

                                DB::table('fin_tbl_crjhead')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                                DB::table('fin_tbl_crjlot')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                                DB::table('fin_tbl_crjlot_detail')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                                DB::table('fin_tbl_crjsundries')->where('brcode', '=', $brcode)->where('orsource', '=', $del_orsrc)->where('ornumber', '=', $del_ornum)->delete();
                            }
                            $rsdel = null;
                            echo "NOTICE: Invalid reference document and number for O.R.#$ornumber -> $refnum";
                            exit();
                        }

                        if ($rsdeplot->isNotEmpty()) {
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
                                    $fin = DB::table('fin_tbl_crjlot_detail')->insert($data);
                                    DB::commit();
                                    return response()->json(['message' => "Saving has been successful!"]);
                                } catch (QueryException $e) {
                                    // Something went wrong with the query
                                    DB::rollback();
                                    return response()->json([
                                        'success' => false,
                                        'message' => 'Error: ' . $e->getMessage()
                                    ]);
                                }
                            }
                        }
                        $rsdeplot = null;
                    }
                    // $sql = "INSERT INTO fin_tbl_crjsundries (brcode, orsource, ornumber, acctcode, debit, credit, remarks, contractyear, headuid, vat) VALUES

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
                        $fin = DB::table('fin_tbl_crjsundries')->insert($data);
                        DB::commit();
                        return response()->json(['message' => "Saving has been successful!"]);
                    } catch (QueryException $e) {
                        // Something went wrong with the query
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ]);
                    }
                }
                $rsbody = null;
            }
            if ($vatrate > 0 && $vatable > 0) {
                $vatamt = round($vatable / (1 + $vatrate), 2);
                $vat = $vatable - $vatamt;
                //-- CRJ Head
                // $sql = "UPDATE fin_tbl_crjhead SET netvat=$vatamt, vatrate=$vatrate, vat=$vat, vatincome=$vatincome WHERE brcode='$brcode' AND orsource='$tmporsource' AND ornumber='$ornumber'";
                $sql = DB::table('fin_tbl_crjhead')
                    ->where('brcode', '=', $brcode)
                    ->where('orsource', '=', $tmporsource)
                    ->where('ornumber', '=', $ornumber)
                    ->update([
                        'netvat' => $netvat,
                        'vatrate' => $vatrate,
                        'vat' => $vat,
                        'vatincome' => $vatincome,
                    ]);
            }
        }
    }

    public function posted(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $myarr = [];
        $brcode = trim($request->brcode);
        $date1 = $date_periods->start_period;
        $date2 = $date_periods->end_period;
        $posted = trim($_POST["posted"]);

        $period1 = date("m", strtotime($date1));
        $period2 = date("Y", strtotime($date1));

        $startdate = date("m/d/Y", strtotime(date("m", strtotime($date1)) . "/1/" . date("Y", strtotime($date1))));
        $enddate = date("m/t/Y", strtotime($date1));
        $diff = abs(strtotime($enddate) - strtotime($startdate));
        $days = floor(($diff - $request->years * 365 * 60 * 60 * 24 - $request->months * 30 * 60 * 60 * 24) / (60 * 60 * 24));

        for ($i = 0; $i <= $days; $i++) {
            $disdate = date('m/d/Y', strtotime($startdate . ' + ' . $i . ' days'));

            $rs = DB::table('fin_tbl_crjhead')
                ->where('brcode', $brcode)
                ->where('ordate', $disdate)
                ->first();

            if ($rs->isEmpty()) {
                $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - no data");
            } else {
                if (intval($rs->fields["posted"]) != 1) {
                    $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - not posted");
                } else {
                    $myarr[] = array("brcode" => $brcode, "ordate" => $disdate . " - POSTED");
                }
            }
            $rs = null;
        }
        return response()->json($myarr, 400);
    }

    public function postCrj(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $curr_year = date("Y", strtotime($date_periods->start_period));
        $today = date("m/d/Y");
        $monthof = date("F Y", strtotime($date_periods->start_period));

        $postedby = $_SESSION['wc_empid'] . " [" . date("mdYHi") . "]";
        $jvno1 = date("Y-m", strtotime($date_periods->start_period)) . "-01";
        $jvno2 = date("Y-m", strtotime($date_periods->start_period)) . "-03";
        $encoded = $_SESSION["wc_empid"] . " [" . date("mdYHi") . "]";

        $rschk = DB::table('tjvdvhead')->where('brcode', $request->brcode)->where('jvnumber', [$jvno1, $jvno2])->select();
        if (!$rschk) {
            return response()->json(['message' => "ERROR: Either JV # $jvno1 OR $jvno2 exists!"], 200);
        }

        $rschk = null;

        DB::beginTransaction();

        try {
            DB::table('fin_tbl_crjhead')
                ->where('brcode', $request->brcode)
                ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
                ->update([
                    'posted' => 1,
                    'postedBy' => $postedby
                ]);

            DB::commit();
            return response()->json(['message' => "Saving has been successful!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }

        //Create JV
        $sign1 = "";
        $sign2 = "";
        $sign3 = "";

        $rssign = DB::table('tjvdvhead')
            ->where('brcode', $request->brcode)
            ->orderByDesc('jvdate')
            ->select(['preparedby', 'checkedby', 'approvedby'])
            ->first();

        if ($rssign !== null) {
            $sign1 = trim(strtoupper($rssign->fields["preparedby"]));
            $sign2 = trim(strtoupper($rssign->fields["checkedby"]));
            $sign3 = trim(strtoupper($rssign->fields["approvedby"]));
        }

        //-- JV -> 0
        $finTblCrjJventry = DB::table('fin_tbl_crj_jventry')
            ->where('bookcode', $request->brcode)
            ->where('date1', $date_periods->start_period)
            ->where('date2', $date_periods->end_period)
            ->where('jvno', $jvno1);

        if ($finTblCrjJventry !== null) {
            tJvDvHead::create([
                'brcode' => $request->brcode,
                'jvnumber' => $jvno1,
                'bookdate' => $date_periods->end_period,
                'jvdate' => $today,
                'particulars' => "Realization of gross profit for the month of $monthof",
                'preparedby' => $sign1,
                'checkedby' => $sign2,
                'approvedby' => $sign3,
                'encoded' => $encoded,
            ]);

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
                    $arr[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => $debit, "credit" => $credit);
                }
            }

            foreach ($arr as $row) {
                $acctcode = trim($row["acctcode"]);
                $acctname = trim($row["acctname"]);
                $debit = $row["debit"];
                $credit = $row["credit"];

                tJvDvBody::create([
                    'brcode' => $request->brcode,
                    'jvnumber' => $jvno1,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                    'remarks' => $encoded,
                ]);

                //-- BodyAr
                tJvDvAr::create([
                    'brcode' => $request->brcode,
                    'jvnumber' => $jvno1,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                ]);
            }
        }

        //-- JV -> 03
        $finTblCrjJventry = DB::table('fin_tbl_crj_jventry')
            ->where('bookcode', $request->brcode)
            ->where('date1', $date_periods->start_period)
            ->where('date2', $date_periods->end_period)
            ->where('jvno', $jvno2);

        if ($finTblCrjJventry !== null) {
            //-- Head
            tJvDvHead::create([
                'brcode' => $request->brcode,
                'jvnumber' => $jvno1,
                'bookdate' => $date_periods->end_period,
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
            ]);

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
                    $arr[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => $debit, "credit" => $credit);
                }
            }
            foreach ($arr as $row) {
                $acctcode = trim($row["acctcode"]);
                $acctname = trim($row["acctname"]);
                $debit = $row["debit"];
                $credit = $row["credit"];

                tJvDvBody::create([
                    'brcode' => $request->brcode,
                    'jvnumber' => $jvno2,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                    'remarks' => $encoded,
                ]);

                tJvDvAr::create([
                    'brcode' => $request->brcode,
                    'jvnumber' => $jvno2,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                ]);
            }
        }

        //-- Update areaid if empty
        $rsupdate = DB::table('fin_tbl_crjhead')
            ->select('fin_tbl_crjhead.contractnumber as cotno', 'fin_tbl_crjhead.brcode', 'fin_tbl_crjhead.contractnumber', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjhead.ornumber')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.contractnumber', '=', 'fin_tbl_crjlot_detail.contractnumber')
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->whereNotNull('fin_tbl_crjhead.contractnumber')
            ->whereNotNull('fin_tbl_crjlot_detail.areaid')
            ->orWhereNull('fin_tbl_crjhead.areaid')
            ->orderBy('fin_tbl_crjhead.contractnumber');

        if ($rsupdate !== null) {
            foreach ($rsupdate as $recarea) {
                $xbrcode = trim($recarea["brcode"]);
                $xcontno = trim($recarea["contno"]);
                $xareaid = trim($recarea["areaid"]);
                $xornumber = trim($recarea["ornumber"]);

                DB::table('fin_tbl_crjhead')
                    ->where('brcode', $xbrcode)
                    ->where('contractnumber', $xcontno)
                    ->where('ornumber', $xornumber)
                    ->update(['areaid' => $xareaid]);
            }
        }

        return response()->json(['message' => "Please print JV No. $jvno1 and $jvno2"], 400);
    }

    public function unpostCrj(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $postedby = $_SESSION['wc_empid'] . " [" . date("mdYHi") . "]";
        $jvno1 = date("Y-m", strtotime($date_periods->start_period)) . "-01";
        $jvno2 = date("Y-m", strtotime($date_periods->start_period)) . "-03";

        DB::table('tjvdvhead')->where('brcode', $request->brcode)->where('jvnumber', [$jvno1, $jvno2])->delete();
        DB::table('tjvdvbody')->where('brcode', $request->brcode)->where('jvnumber', [$jvno1, $jvno2])->delete();
        DB::table('tjvdvbodydetail')->where('brcode', $request->brcode)->where('jvnumber', [$jvno1, $jvno2])->delete();
        DB::table('tjvdvar')->where('brcode', $request->brcode)->where('jvnumber', [$jvno1, $jvno2])->delete();

        DB::table('fin_tbl_crjhead')->where('brcode', $request->brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->update([
                'posted' => 0,
                'remarks' => $postedby,
            ]);

        return response()->json(['message' => "CRJ Successfully unposted with JV # $jvno1 and $jvno2"], 400);
    }

    public function print(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        if ($request->brcode == '002' || $request->brcode == '004' || $request->brcode == '011') {
            // -- crjprint11 --> LOTS

            // -- crjprint1_expand --> EXPANSION

        } else {
            // -- crjprint11_09182018 --> LOTS

            // -- crjprint1 --> EXPANSION

            // -- crjprint2 --> EXPANSION

        }
    }
}
