<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\lbBranchLotArea;
use App\Models\Finance\SJHead;
use App\Models\Finance\tAtNeed;
use App\Models\Finance\tCashSales;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tLots;
use App\Models\Finance\tPNPA;
use App\Models\Finance\tSlBody;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailables\Content;

class CashReceiptsJournalCtrl extends Controller
{
    //-- Check if previous data are posted
    public function checkIfPosted(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $crjhead = CRJHead::where('brcode', $request->brcode)
            ->whereBetween('ordate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', 0)
            ->first();

        if (!$crjhead) {

            $crjheadBrcode = CRJHead::where('brcode', '=', $request->brcode)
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

                        if (empty($rsdeplot)) {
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

                        if (!empty($rsdeplot)) {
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

    public function test(Request $request)
    {
        // return response()->json(['message' => 'jokoy']);
        $result = CRJHead::select('uid', 'brcode', 'orsource', 'ornumber', 'ordate', 'contractnumber', 'payee', 'amount', 'posted', 'postedby', 'cash', 'card', 'chk', 'orstatus', 'remarks', 'netvat', 'vat', 'vatincome', 'vatrate', 'origsource', 'areaid')
            ->get();

        return $result;
    }

    public function print(Request $request)
    {
        // return response()->json(['message' => 'hello']);
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        if ($request->input('brcode') == '002' || $request->input('brcode') == '004' || $request->input('brcode') == '011') {

            return response()->json(['message' => 'hello']);

            // -- crjprint11 --> LOTS
            $myid = trim(session('wc_empid'));
            $mybr = trim(session('wc_brcode'));
            $brcode = trim($request->input('brcode'));
            $brname = '';
            $braddr = '';
            $date1 = $request->input('date1');
            $date2 = $request->input('date2');
            $crjdata = [];
            $newcoa = [];
            $jv1arrdetails = [];
            $jv3arrdetails = [];
            $granddr = 0;
            $grandcr = 0;
            $total_vat_disc = 0;
            $total_vat_disc1 = 0;
            $total_vat_disc2 = 0;
            $total_vat_plan = 0;

            if ($brcode == "001") {
                echo "errorHead Office?";
                exit();
            }
            // * Commented
            // if ($brcode != "018") $db1 = "IARS_" . $brcode;
            // require_once("../../dbscript2.php");

            //-- crypts and entombments 09192018
            $rsltype = tLots::select('AreaId', 'LotType')
                ->whereIn('LotType', ['entombment', 'crypt'])
                ->get();

            $jvno = Carbon::parse($date1)->format('Y-m');
            $repyear = Carbon::parse($date2)->format('Y');
            $today = CRJHead::selectRaw('CURDATE() as today')->first()->today;
            $curyear = Carbon::parse($today)->year;

            $totalgprlot = 0;
            $totalgprplan = 0;
            $totaloutput = 0;
            $totaldiscount = 0;
            $totalgprcrypt = 0;
            $totalgprentomb = 0; //-- 09192018
            $totaldisc_crypt = 0;
            $totaldisc_entomb = 0; //-- 09192018
            $totalevat_crypt = 0;
            $totalevat_entomb = 0; //-- 09192018
            $totalevat_plan = 0; //-- 09192018

            $rem = trim(session("wc_empid")) . " [" . Carbon::now()->format("mdYHi") . "]";

            //-- CRJ Data
            // $sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND uid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND ordate BETWEEN '$date1' AND '$date2' ORDER BY orsource, ornumber"; //02232021
            $rs = CRJHead::where('brcode', $brcode)
                ->whereNotIn('uid', function ($query) use ($brcode) {
                    $query->select('fin_tbl_crjhead_1.uid')
                        ->from('fin_tbl_crjhead AS fin_tbl_crjhead_1')
                        ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                        ->where('fin_tbl_crjhead_1.brcode', $brcode)
                        ->where(function ($query) use ($brcode) {
                            $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                ->orWhere('fin_tbl_areagpr.expansion', 1);
                        })
                        ->orderBy('fin_tbl_crjhead_1.uid')
                        ->limit(PHP_INT_MAX); // Simulating TOP 100 PERCENT
                })
                ->whereBetween('ordate', [$date1, $date2])
                ->orderBy('orsource')
                ->orderBy('ornumber')
                ->get();

            if ($rs->count() <= 0) {
                echo "<script>
                window.close();
                </script>";
                exit();
            }

            //-- Account codes
            $rscoa = CRJSundries::select('acctcode')
                ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                ->where('fin_tbl_crjhead.brcode', $brcode)
                ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                ->where('acctcode', '!=', '100 200-01')
                ->distinct()
                ->orderBy('acctcode')
                ->get();

            foreach ($rscoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = "";
                $rsan = LBCoa::select('acctname')
                    ->where('acctcode', $acctcode)
                    ->first();
                $acctname = $rsan ? trim(str_replace("Ñ", "N", $rsan->fields["acctname"])) : "";
                $acctname = str_replace(["'", "/"], ["`", "|"], $acctname);
                $rsan = null;

                $newcoa[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "debit" => 0,
                    "credit" => 0
                ];
            }

            $newcoa[] = [
                "acctcode" => "100 200-01",
                "acctname" => "CONTRACTS RECEIVABLE LOT",
                "debit" => 0,
                "credit" => 0
            ];

            $newcoa[] = [
                "acctcode" => "100 200-04",
                "acctname" => "CONTRACTS RECEIVABLE CRYPT",
                "debit" => 0,
                "credit" => 0
            ];

            $newcoa[] = [
                "acctcode" => "100 200-07",
                "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT",
                "debit" => 0,
                "credit" => 0
            ];

            $newcoa[] = [
                "acctcode" => "400 200-01",
                "acctname" => "INTEREST INCOME - LOT",
                "debit" => 0,
                "credit" => 0
            ];

            $newcoa[] = [
                "acctcode" => "400 200-02",
                "acctname" => "INTEREST INCOME - CRYPT",
                "debit" => 0,
                "credit" => 0
            ];

            $newcoa[] = [
                "acctcode" => "200 500-01",
                "acctname" => "EVAT - OUTPUT TAX",
                "debit" => 0,
                "credit" => 0
            ];

            $detailpri = 0;
            $detailint = 0;
            $detaildr = 0;
            $detailcr = 0;

            //-- Loop through CRJ Data
            foreach ($rs as $row) {
                $uid = $row["uid"];
                $orsource = $row["orsource"];
                $ornumber = $row["ornumber"];
                $ordate = substr($row["ordate"], 0, 10);
                $contnumber = trim($row["contractnumber"]);
                $payee = ucwords(strtolower($row["payee"]));
                $amount = number_format(round(floatval($row["amount"]), 2), 2);
                $orstatus = trim($row["orstatus"]);

                $coltype = "";
                $principal = "";
                $interest = "";
                $intvat = "";
                $acctcode = "";
                $debit = "";
                $credit = "";
                $sunvat = "";

                //-- Check if contract is epi
                $rsepi = SJHead::select('epi')
                    ->where('brcode', $brcode)
                    ->where('contno', $contnumber)
                    ->where('epi', 1)
                    ->first();
                $lot_type = ($rsepi->count() > 0) ? "epi" : "";

                //-- Check if lot or anything else 09192018
                if ($lot_type != "epi") {
                    $rs_lot_type = DB::table('fin_tbl_crjlot_detail')
                        ->select('areaid')
                        ->where('headuid', $uid)
                        ->first();
                    if ($rs_lot_type->RecordCount() > 0) {
                        $my_areaid = trim($rs_lot_type->first()["areaid"]);

                        foreach ($rsltype as $reco) {
                            $comp_areaid = trim($reco["areaid"]);
                            $comp_type = strtolower(trim($reco["lottype"]));
                            if ($comp_areaid == $my_areaid) {
                                $lot_type = $comp_type;
                                break;
                            }
                        }
                    }
                }

                $rs_lot_type = null;

                $rs1 = CRJHead::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $uid)
                    ->get();
                if ($rs1->count() > 0) {
                    $rs2 = CRJLot::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $uid)
                        ->where('paytype', '<>', 'reserve')
                        ->get();
                    if ($rs2->count() > 0) {
                        foreach ($rs2 as $row2) {
                            $coltype .= $row2["paytype"] . "<br>";
                            $p1 = floatval($row2["principal"]) == 0 ? "" : number_format(floatval($row2["principal"]), 2);
                            $p2 = floatval($row2["interest"]) == 0 ? "" : number_format(floatval($row2["interest"]), 2);
                            $p3 = floatval($row2["vat"]) == 0 ? "" : number_format(floatval($row2["vat"]), 2);

                            $detailpri += round(floatval($row2["principal"]), 2);
                            $detailint += round(floatval($row2["interest"]), 2);

                            $principal .= $p1 . "<br>";
                            $interest .= $p2 . "<br>";
                            $intvat .= $p3 . "<br>";
                        }
                    }
                    $rs2 = null;

                    $rs3 = CRJSundries::where('brcode', $brcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $uid)
                        ->get();
                    if ($rs3->count() > 0) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            $acctcode .= $row3["acctcode"] . "<br>";
                            if (floatval($row3["debit"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row3["debit"]), 2);
                            if (floatval($row3["credit"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row3["credit"]), 2);
                            if (floatval($row3["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row3["vat"]), 2);

                            $debit .= $p1 . "<br>";
                            $credit .= $p2 . "<br>";
                            $sunvat .= $p3 . "<br>";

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
                    $rs3 = null;
                }
                $rs1 = null;

                $crjdata[] = array("brcode" => $brcode, "orsrc" => $orsource, "ordate" => $ordate, "ornum" => $ornumber, "contnum" => $contnumber, "payee" => $payee, "amount" => $amount, "paytype" => $coltype, "principal" => $principal, "interest" => $interest, "acctcode" => $acctcode, "debit" => $debit, "credit" => $credit, "uid" => $uid, "orstatus" => $orstatus, "intvat" => $intvat, "sunvat" => $sunvat, "ltype" => $lot_type); //09192018
            }
            $rs = null;

            //-- Branch
            $rsbr = LBBranch::select('brloc', 'braddress')
                ->where('brcode', $brcode)
                ->get();
            $brname = str_replace("Ñ", "N", $rsbr->fields["brloc"]);
            $braddr = str_replace("Ñ", "N", $rsbr->fields["braddress"]);
            $rsbr = null;

            //-- OR SOURCES
            $orsrcs = CRJHead::select('orsource')
                ->where('brcode', $brcode)
                ->whereBetween('ordate', [$date1, $date2])
                ->orderBy('orsource')
                ->distinct()
                ->get();

            $content = [];
            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow["orsource"]);
                $dis_srcname = "";

                $srcname = DB::table('fin_tbl_orsource')->select('rourcename')
                    ->where('sourcecode', $dis_source)
                    ->get();
                if ($srcname->count() > 0) $dis_srcname = is_null($srcname->sourcename) ? "" : strtoupper(trim($srcname->sourcename));
                $srcname = null;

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
                $content['header'] = [
                    'brname' => $brname,
                    'braddr' => $braddr,
                    'dateFrom' => date('m/d/Y', strtotime($date1)),
                    'dateTo' => date('m/d/Y', strtotime($date2)),
                    'dis_srcname' => $dis_srcname,
                    'dis_source' => $dis_source,
                ];

                $crjdata_tr = [];
                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {
                        $rowcounter++;
                        $dis_acde = trim($row["acctcode"]);
                        $dis_evat = 0;

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        $arr_intvat = explode("<br>", $row["intvat"]);
                        $arr_sunvat = explode("<br>", $row["sunvat"]);
                        foreach ($arr_intvat as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($arr_sunvat as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        if ($dis_evat == 0) $myevat = "-";
                        else $myevat = number_format($dis_evat, 2);

                        $crjdata_tr[] = [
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
                            'myevat' => $myevat,
                        ];

                        $disprin = explode("<br>", $row["principal"]);
                        $disinte = explode("<br>", $row["interest"]);
                        $disdr1 = explode("<br>", $row["debit"]);
                        $discr1 = explode("<br>", $row["credit"]);

                        foreach ($disprin as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disdr1 as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($discr1 as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }

                $content['original_lots_data'] = $crjdata_tr;

                $content['total'] = [
                    'detailpri' => number_format($detailpri, 2),
                    'detailint' => number_format($detailint, 2),
                    'detaildr' => number_format($detaildr, 2),
                    'detailcr' => number_format($detailcr, 2),
                    'grandevat' => number_format($grandevat, 2),
                ];

                $grandcr += $totalprincipal + $totalinterest;

                $content['book_entries'] = [
                    'brname' => $brname,
                    'braddr' => $braddr,
                    'dateFrom' => date('m/d/Y', strtotime($date1)),
                    'dateTo' => date('m/d/Y', strtotime($date2)),
                    'dis_srcname' => $dis_srcname,
                    'dis_source' => $dis_source,
                ];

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
                foreach ($crjdata as $suma) {
                    if (trim($suma["orsrc"]) == $dis_source) {
                        $dis_ltype = trim($suma["ltype"]); //09192018
                        $disprin = explode("<br>", $suma["principal"]);
                        $disinte = explode("<br>", $suma["interest"]);
                        $disac1 = explode("<br>", $suma["acctcode"]);
                        $disdr1 = explode("<br>", $suma["debit"]);
                        $discr1 = explode("<br>", $suma["credit"]);

                        $disintvat = explode("<br>", $suma["intvat"]);
                        $dissunvat = explode("<br>", $suma["sunvat"]);

                        foreach ($disprin as $x1) {
                            if ($dis_ltype == "lot") $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2); //09192018
                            if ($dis_ltype == "crypt") $sumtotal_crypt += round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "epi") $sumtotal_epi_crypt += round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "entombment") $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            if ($dis_ltype == "lot") $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2); //09192018
                            if ($dis_ltype == "crypt") $sumtotal_icrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "epi") $sumtotal_epi_icrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "entombment") $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disintvat as $x1) {
                            if ($dis_ltype == "lot") $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2); //09192018
                            if ($dis_ltype == "crypt") $sumtotal_icrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            if ($dis_ltype == "entombment") $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                            $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        for ($h = 0; $h < count($disac1); $h++) {
                            $suma_acde = trim($disac1[$h]);
                            $suma_dr =  round(floatval(str_replace(",", "", $disdr1[$h])), 2);
                            $suma_cr =  round(floatval(str_replace(",", "", $discr1[$h])), 2);
                            $suma_vat = round(floatval(str_replace(",", "", $dissunvat[$h])), 2);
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
                    if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin + $sumtotal_entomb;
                    if ($comp_acde == "100 200-04") $nc["credit"] = $sumtotal_crypt; //09192018
                    if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotal_epi_crypt;
                    if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte + $sumtotal_ientomb;
                    if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotal_icrypt + $sumtotal_epi_icrypt;
                }
                $acde = array();
                foreach ($newcoa as $key => $row) {
                    $acde[$key] = $row["acctcode"];
                }
                array_multisort($acde, SORT_ASC, $newcoa);

                $data = [];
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

                        $data[] = [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            '$pdr' => $pdr,
                            '$pcr' => $pcr,
                        ];
                    }
                }
                $content['data'] = $data;

                $content['total'] = [
                    'sumtotaldr' => number_format($sumtotaldr, 2),
                    'sumtotalcr' => number_format($sumtotalcr, 2),
                ];

                $gpclot = [];
                if ($mybr != "xxx") {
                    //-- Gross profit computation - LOT
                    $gpclot['header1'] = [
                        'brname' => $brname,
                        'braddr' => $braddr,
                        'dateFrom' => date('m/d/Y', strtotime($date1)),
                        'dateTo' => date('m/d/Y', strtotime($date2)),
                        'dis_srcname' => $dis_srcname,
                        'dis_source' => $dis_source,
                    ];

                    $rs = CRJlot::select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                        ->distinct()
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', function ($join) use ($brcode) {
                                    $join->on('fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                        ->where(function ($query) use ($brcode) {
                                            $query->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                                                ->where(function ($query) use ($brcode) {
                                                    $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                                        ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                                                });
                                        });
                                });
                        })
                        ->where('fin_tbl_crjhead.brcode', '=', $brcode)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->where('fin_tbl_crjlot_detail.areaid', '<>', '0029')
                        ->orderBy('fin_tbl_crjlot_detail.orsource')
                        ->orderBy('fin_tbl_crjlot_detail.areaname')
                        ->orderBy('fin_tbl_crjlot_detail.contractyear')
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
                            $dis_ltype = "lot";
                            //-- 09192018
                            foreach ($rsltype as $reco) {
                                $comp_areaid = trim($reco["areaid"]);
                                $comp_type = strtolower(trim($reco["lottype"]));
                                if ($comp_areaid == $areaid) {
                                    $dis_ltype = $comp_type;
                                    break;
                                }
                            }

                            if ($header > 0) {
                                if ($prevareaid != $areaid) {
                                    $data = [
                                        'col11' => number_format($col11, 2),
                                        'col21' => number_format($col21, 2),
                                        'col31' => number_format($col31, 2),
                                        'col41' => number_format($col41, 2),
                                        'col51' => number_format($col51, 2),
                                        'col61' => number_format($col61, 2),
                                        'col71' => number_format($col71, 2),
                                        'col91' => number_format($col91, 2),
                                        'colx1' => number_format($colx1, 2),
                                        'col81' => number_format($col81, 2),
                                        'col101' => number_format($col101, 2),
                                    ];

                                    $table_data[] = $data;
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
                                $gpclot['area_name'] = [
                                    'areaid' => $areaid,
                                    'areaname' => $areaname,
                                ];
                            }

                            //-- GPR and DevCost
                            $rsgpr = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('nyear', $contyear)
                                ->get();
                            if ($rsgpr->count() > 0) {
                                $gpr = round(floatval($rsgpr->gpr), 4);
                                $devcost = round(floatval($rsgpr->devcost), 2);
                            }
                            $rsgpr = null;
                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;
                                    $rsgpr = areaGPR::select('gpr', 'devcost')
                                        ->where('brcode', $brcode)
                                        ->where('areaid', $areaid)
                                        ->where('nyear', $myprevyear)
                                        ->get();
                                    if ($rsgpr->count() > 0) {
                                        $gpr = round(floatval($rsgpr->gpr), 4);
                                        $devcost = round(floatval($rsgpr->devcost), 2);
                                    }
                                    $rsgpr = null;
                                }
                            }

                            //-- Cash
                            $rstotal = CRJLot::selectRaw('SUM(principal) AS total')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();

                            $cash = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);
                            $rstotal = null;

                            $rscount = CRJLot::where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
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
                            $rscount = null;

                            $rscount = CRJLot::selectRaw('SUM(addlot) AS total1, SUM(dedlot) AS total2, SUM(newpcf) AS total3')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();

                            $cashlot1 = is_null($rscount->total1) ? 0 : intval($rscount->total1);
                            $cashlot2 = is_null($rscount->total2) ? 0 : intval($rscount->total2);
                            $cashlot3 = is_null($rscount->total3) ? 0 : intval($rscount->total3);
                            $rscount = null;

                            //-- Gather PCF amount from SJ
                            /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                            $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$date1' AND '$date2')";
                            $rssj = $dbcon->execute($sql);
                            $cash_pcf = is_null($rssj->fields["tpcf"])?0:round(floatval($rssj->fields["tpcf"]),2);
                            $rssj = null;
                             **/

                            $cash_pcf = round($cash * 0.1, 2);
                            /**uncomment, 03-23-2022**/
                            if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                            /**uncomment, 03-23-2022**/
                            $cash_vat = $cash - round($cash / 1.12, 2);
                            $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                            $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                            $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                            //-- Discount
                            $discyear1 = 0;
                            $discyear2 = 0;
                            $disc = 0;
                            $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                                ->where('brcode', $brcode)
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->where('headuid',  function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orscr', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                });

                            if ($rsornya->count() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya->orsource;
                                    $disgrp_ornum = $rownya->ornumber;
                                    $discyear1 = is_null($rownya->debit) ? 0 : round(floatval($rownya->debit), 2);
                                    $discyear2 = is_null($rownya->credit) ? 0 : round(floatval($rownya->credit), 2);

                                    $rstotalnya = CRJLot::select('areaid', 'contractyear')
                                        ->where('orsource', $disgrp_orsrc)
                                        ->where('ornumber', $disgrp_ornum)
                                        ->first();

                                    if (trim($rstotalnya->areaid) == trim($areaid) && intval($rstotalnya->contractyear) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                }
                            }
                            $rsornya = null;

                            //-- FP
                            $rstotal = CRJLot::selectRaw('SUM(principal) AS total')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'fp')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $fp = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);
                            $rstotal = null;

                            //-- DP
                            $rstotal = CRJLot::selectRaw('SUM(principal) As total')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'dp')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $dp = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);
                            $rstotal = null;

                            //-- Installment
                            $rstotal = CRJLot::selectRaw('SUM(principal) As total')
                                ->where('brcode', $brcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'installment')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $inst = is_null($rstotal->total) ? 0 : round(floatval($rstotal->total), 2);
                            $rstotal = null;

                            $inst_pcf = round(($dp + $fp + $inst - $disc) * 0.1, 2);
                            $inst_vat = ($dp + $fp + $inst - $disc) - round(($dp + $fp + $inst - $disc) / 1.12, 2);
                            $inst_grossprofit = round((($dp + $fp + $inst - $disc) - ($inst_pcf + $inst_vat)) * $gpr, 2);

                            $col1 = $cash == 0 ? "-" : number_format($cash, 2);
                            $col2 = ($cash_pcf + $cash_vat) <= 0 ? "-" : number_format($cash_pcf + $cash_vat, 2);
                            $col3 = $cash_dev == 0 ? "-" : number_format($cash_dev, 2);
                            $col4 = $cash_grossprofit == 0 ? "-" : number_format($cash_grossprofit, 2);
                            $col5 = $dp == 0 ? "-" : number_format($dp, 2);
                            $col6 = $fp == 0 ? "-" : number_format($fp, 2);
                            $col7 = $inst == 0 ? "-" : number_format($inst, 2);
                            $col8 = ($inst_pcf + $inst_vat) == 0 ? "-" : number_format($inst_pcf + $inst_vat, 2);
                            $col9a = ($dp + $fp + $inst) == 0 ? "-" : number_format($dp + $fp + $inst, 2);
                            $coldisc = $disc == 0 ? "-" : number_format($disc, 2);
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
                            if ($dis_ltype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit; // 09192018
                            if ($dis_ltype == "crypt") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                            if ($dis_ltype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            //-- Output Tax
                            if ($dis_ltype == "lot") $totaloutput += $cash_vat + $inst_vat; // 09192018
                            if ($dis_ltype == "crypt") $totalevat_crypt += $cash_vat + $inst_vat; // 09192018
                            if ($dis_ltype == "entombment") $totaloutput += $cash_vat + $inst_vat; // 09192018

                            if ($contyear >= 1976) {
                                if (count($jv1arrdetails) == 0) {
                                    $jv1arrdetails[] = [
                                        "contyear" => $contyear,
                                        "onlot" => $cash_grossprofit + $inst_grossprofit,
                                        "onplan" => 0
                                    ];
                                } else {
                                    $foundjv1 = "no";
                                    foreach ($jv1arrdetails as &$chk) {
                                        if (trim($chk["contyear"]) == $contyear) {
                                            $jv1gpr = $chk["onlot"] + ($cash_grossprofit + $inst_grossprofit);
                                            $chk["onlot"] = $jv1gpr;
                                            $foundjv1 = "yes";
                                        }
                                    }
                                    if ($foundjv1 == "no") {
                                        $jv1arrdetails[] = [
                                            "contyear" => $contyear,
                                            "onlot" => $cash_grossprofit + $inst_grossprofit,
                                            "onplan" => 0
                                        ];
                                    }
                                }

                                // TODO review
                                $content['ddeade'][] = [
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
                                    'col10' => $col10,
                                ];
                            }
                            $header++;
                        }
                    }

                    $content[] = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col91' => number_format($col91, 2),
                        'colx1' => number_format($colx1, 2),
                        'col81' => number_format($col81, 2),
                        'col101' => number_format($col101, 2),
                    ];

                    //-- Grand Total
                    $content[] = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col91' => number_format($col91, 2),
                        'colx1' => number_format($colx1, 2),
                        'col81' => number_format($col81, 2),
                        'col101' => number_format($col101, 2),
                    ];

                    //-- Gross profit computation - PLAN
                    $planbody1 = [];
                    $planfooter1 = [];
                    $disyr = date("Y");

                    $ggcol11 = 0;
                    $ggcol21 = 0;
                    $ggcol31 = 0;
                    $ggcol41 = 0;
                    $ggcol51 = 0;
                    $ggcol61 = 0;
                    $ggcol71 = 0;
                    $ggcol81 = 0;
                    $ggcol91 = 0;
                    $ggcol101 = 0;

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
                        $rsgpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE')
                            ->where('nyear', $yr)
                            ->get();
                        if ($rsgpr->count() > 0) {
                            $gpr_triv = round(floatval($rsgpr->gpr), 4);
                            $devcost_triv = round(floatval($rsgpr->devcost), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $rsgpr = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE')
                                    ->where('nyear', $myprevyear)
                                    ->get();
                                if ($rsgpr->count() > 0) {
                                    $gpr_triv = round(floatval($rsgpr->gpr), 4);
                                    $devcost_triv = round(floatval($rsgpr->devcost), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- DP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- FP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- MI
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            // $total_vat_plan += $cash_vat;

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

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            // $totaloutput += $cash_vat + $inst_vat;
                            $totalevat_plan += $cash_vat + $inst_vat; //09192018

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

                            $ggcol11 += ($totalcr1 - $totaldr1);
                            $ggcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                            $ggcol51 += ($totalcr2 - $totaldr2);
                            $ggcol61 += ($totalcr3 - $totaldr3);
                            $ggcol71 += ($totalcr4 - $totaldr4);
                            $ggcol81 += $col7a1;
                            $ggcol91 += $inst_vat;
                            $ggcol101 += $inst_profit;
                            // $total_vat_plan += $inst_vat;

                            if ($yr >= 1976) {

                                if (count($jv1arrdetails) == 0) {
                                    $jv1arrdetails[] = [
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => $inst_profit
                                    ];
                                } else {
                                    $foundjv1 = "no";
                                    foreach ($jv1arrdetails as &$chk) {
                                        if (trim($chk["contyear"]) == $yr) {
                                            $jv1gpr = $chk["onplan"] + $inst_profit;
                                            $chk["onplan"] = $jv1gpr;
                                            $foundjv1 = "yes";
                                        }
                                    }
                                    if ($foundjv1 == "no") {
                                        $jv1arrdetails[] = [
                                            "contyear" => $yr,
                                            "onlot" => 0,
                                            "onplan" => $inst_profit
                                        ];
                                    }
                                }

                                // plan body1 tr(td)
                                $planbody1[] = [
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
                                    'col10' => $col10,
                                ];
                            }
                        }
                    }

                    $planfooter1[] = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col81' => number_format($col81, 2),
                        'col91' => number_format($col91, 2),
                        'col101' => number_format($col101, 2),
                        'gcol11' => number_format($gcol11, 2),
                        'gcol21' => number_format($gcol21, 2),
                        'gcol31' => number_format($gcol31, 2),
                        'gcol41' => number_format($gcol41, 2),
                        'gcol51' => number_format($gcol51, 2),
                        'gcol61' => number_format($gcol61, 2),
                        'gcol71' => number_format($gcol71, 2),
                        'gcol81' => number_format($gcol81, 2),
                        'gcol91' => number_format($gcol91, 2),
                        'gcol101' => number_format($gcol101, 2),
                    ];

                    if ($planbody1 != []) {
                        array_push($content, $planbody1);
                        array_push($content, $planfooter1);
                    }

                    //-- Plus
                    // removed planheader2

                    $planbody2 = [];
                    $planfooter2 = [];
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
                        $gpr_plus = 0.5;
                        $devcost_plus = 3000;
                        $rsgpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaname', 'TRIVANTAGE PLUS')
                            ->where('nyear', $yr)
                            ->get();
                        if ($rsgpr->count() > 0) {
                            $gpr_plus = round(floatval($rsgpr->gpr), 4);
                            $devcost_plus = round(floatval($rsgpr->devcost), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $rsgpr = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE PLUS')
                                    ->where('nyear', $myprevyear)
                                    ->get();
                                if ($rsgpr->count() > 0) {
                                    $gpr_plus = round(floatval($rsgpr->gpr), 4);
                                    $devcost_plus = round(floatval($rsgpr->devcost), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->where('remarks', '<>', 'trivantage gold')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- DP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->where('remarks', '<>', 'trivantage gold')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- FP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('uid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->where('remarks', '<>', 'trivantage gold')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;
                        //-- MI
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->distinct()
                            ->leftJoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->whereNotIn('headuid', function ($query) use ($brcode) {
                                $query->select('headuid')
                                    ->distinct()
                                    ->from('fin_tbl_crjlot_detail')
                                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                                    ->where(function ($subquery) use ($brcode) {
                                        $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                                    });
                            })
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->where('remarks', '<>', 'trivantage gold')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $brcode)
                            ->get();
                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr4 += round(floatval($my1["debit"]), 2);
                            $totalcr4 += round(floatval($my1["credit"]), 2);
                        }
                        $rstotal = null;

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {

                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            // $total_vat_plan += $cash_vat;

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

                            //-- Realization
                            if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                            else  $totalgprplan += $inst_profit;
                            //-- Output Tax
                            // $totaloutput += $cash_vat + $inst_vat;
                            $totalevat_plan += $cash_vat + $inst_vat;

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

                            $ggcol11 += ($totalcr1 - $totaldr1);
                            $ggcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                            $ggcol51 += ($totalcr2 - $totaldr2);
                            $ggcol61 += ($totalcr3 - $totaldr3);
                            $ggcol71 += ($totalcr4 - $totaldr4);
                            $ggcol81 += $col7a1;
                            $ggcol91 += $inst_vat;
                            $ggcol101 += $inst_profit;
                            // $total_vat_plan += $inst_vat;

                            if ($yr >= 1976) {

                                if (count($jv1arrdetails) == 0) {
                                    $jv1arrdetails[] = [
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => $inst_profit
                                    ];
                                } else {
                                    $foundjv1 = "no";
                                    foreach ($jv1arrdetails as &$chk) {
                                        if (trim($chk["contyear"]) == $yr) {
                                            $jv1gpr = $chk["onplan"] + $inst_profit;
                                            $chk["onplan"] = $jv1gpr;
                                            $foundjv1 = "yes";
                                        }
                                    }
                                    if ($foundjv1 == "no") {
                                        $jv1arrdetails[] = [
                                            "contyear" => $yr,
                                            "onlot" => 0,
                                            "onplan" => $inst_profit
                                        ];
                                    }
                                }

                                $planbody2[] = [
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
                                    'col10' => $col10,
                                ];
                            }
                        }
                    }

                    $planfooter2['subtotal'] = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col81' => number_format($col81, 2),
                        'col91' => number_format($col91, 2),
                        'col101' => number_format($col101, 2),
                    ];
                    $planfooter2['total'] = [
                        'gcol11' => number_format($gcol11, 2),
                        'gcol21' => number_format($gcol21, 2),
                        'gcol31' => number_format($gcol31, 2),
                        'gcol41' => number_format($gcol41, 2),
                        'gcol51' => number_format($gcol51, 2),
                        'gcol61' => number_format($gcol61, 2),
                        'gcol71' => number_format($gcol71, 2),
                        'gcol81' => number_format($gcol81, 2),
                        'gcol91' => number_format($gcol91, 2),
                        'gcol101' => number_format($gcol101, 2),
                    ];

                    // TODO review
                    if ($planbody2 != []) {
                        if ($planbody1 == []) {
                            $content['planbody2'] = $planbody2;
                            $content['planfooter2'] = $planfooter2;
                        } else {
                            $content['planbody2'] = $planbody2;
                            $content['planfooter2'] = $planfooter2;
                        }
                    }

                    if ($planbody1 != [] || $planbody2 != []) {
                        $content['plan total'] = [
                            'ggcol11' => number_format($ggcol11, 2),
                            'ggcol21' => number_format($ggcol21, 2),
                            'ggcol31' => number_format($ggcol31, 2),
                            'ggcol41' => number_format($ggcol41, 2),
                            'ggcol51' => number_format($ggcol51, 2),
                            'ggcol61' => number_format($ggcol61, 2),
                            'ggcol71' => number_format($ggcol71, 2),
                            'ggcol81' => number_format($ggcol81, 2),
                            'ggcol91' => number_format($ggcol91, 2),
                            'ggcol101' => number_format($ggcol101, 2),
                        ];
                    }
                    //-- DISCOUNTS
                    $mydiscprint = "";
                    $mydiscprint = [];
                    $header1 = [
                        $brname,
                        $braddr,
                        date('m/d/Y', strtotime($date1)),
                        date('m/d/Y', strtotime($date2)),
                        $dis_srcname,
                        $dis_source,
                    ];
                    $mydiscprint['header1'] = $header1;

                    $rs = CRJLot::select('orsource', 'areaid', 'areaname', 'contractyear')
                        ->distinct()
                        ->leftJoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                        ->whereNotIn('headuid', function ($query) use ($brcode) {
                            $query->select('headuid')
                                ->distinct()
                                ->from('fin_tbl_crjlot_detail')
                                ->leftJoin('fin_tbl_areagpr', function ($join) use ($brcode) {
                                    $join->on('areaid', '=', 'fin_tbl_areagpr.areaid')
                                        ->where(function ($subquery) use ($brcode) {
                                            $subquery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                                                ->orWhere('fin_tbl_areagpr.expansion', 1);
                                        });
                                })
                                ->where('brcode', $brcode);
                        })
                        ->where('fin_tbl_crjhead.brcode', $brcode)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->orderBy('orsource')
                        ->orderBy('areaname')
                        ->orderBy('contractyear')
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
                            $dis_ltype = "lot";
                            //-- 09192018
                            foreach ($rsltype as $reco) {
                                $comp_areaid = trim($reco["areaid"]);
                                $comp_type = strtolower(trim($reco["lottype"]));
                                if ($comp_areaid == $areaid) {
                                    $dis_ltype = $comp_type;
                                    break;
                                }
                            }

                            if ($header > 0) {
                                if ($prevareaid != $areaid) {
                                    $mydiscprint['subtotal'] = [
                                        'col11' => number_format($col11, 2),
                                        'col21' => number_format($col21, 2),
                                        'col31' => number_format($col31, 2),
                                        'col41' => number_format($col41, 2),
                                        'col51' => number_format($col51, 2),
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
                                $mydiscprint['area-name'] = [
                                    'areaid' => $areaid,
                                    'areaname' => $areaname,
                                ];
                            }

                            /*
                            502 210 - rebates
                            503 370 - interment
                            503 380 - senior
                            600 480 - employee
                            */

                            //-- GPR and DevCost
                            $rsgpr = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('nyear', $contyear)
                                ->get();
                            if ($rsgpr->count() > 0) {
                                $gpr = round(floatval($rsgpr->gpr), 4);
                                $devcost = round(floatval($rsgpr->devcost), 2);
                            }
                            $rsgpr = null;
                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;
                                    $rsgpr = areaGPR::select('gpr', 'devcost')
                                        ->where('brcode', $brcode)
                                        ->where('areaid', $areaid)
                                        ->where('nyear', $myprevyear)
                                        ->get();
                                    if ($rsgpr->RecordCount() > 0) {
                                        $gpr = round(floatval($rsgpr->gpr), 4);
                                        $devcost = round(floatval($rsgpr->devcost), 2);
                                    }
                                    $rsgpr = null;
                                }
                            }

                            $discyear1 = 0;
                            $discyear2 = 0;
                            $discyear = 0;
                            $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                                ->where('brcode', $brcode)
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $brcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->get();
                            if ($rsornya->count() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya["orsource"];
                                    $disgrp_ornum = $rownya["ornumber"];
                                    $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                    $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                    $rstotalnya = DB::table('fin_tbl_crjlot_detail')
                                        ->select('areaid', 'contractyear')
                                        ->where('orsource', $disgrp_orsrc)
                                        ->where('ornumber', $disgrp_ornum)
                                        ->get();
                                    if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                        $discyear += $discyear1 - $discyear2;
                                    }
                                    $rstotalnya = null;
                                }
                            }
                            $rsornya = null;
                            if ($discyear != 0) {
                                $printba = "yes";
                                $disc_pcf = round($discyear * 0.1, 2);
                                $disc_vat = $discyear - round($discyear / 1.12, 2);
                                $disc_netofpcfvat = $discyear - ($disc_pcf + $disc_vat);
                                $disc_gpr = round($disc_netofpcfvat * $gpr, 2);
                                $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                                if ($dis_ltype == "lot") $total_vat_disc += $disc_vat;
                                if ($dis_ltype == "crypt") $total_vat_disc1 += $disc_vat;
                                if ($dis_ltype == "entombment") $total_vat_disc += $disc_vat;

                                if ($dis_ltype == "lot") $totaldiscount += $disc_gpr;
                                if ($dis_ltype == "crypt") $totaldisc_crypt += $disc_gpr;
                                if ($dis_ltype == "entombment") $totaldiscount += $disc_gpr;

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

                                // TODO review
                                $mydiscprint['data'] = [
                                    $contyear,
                                    $col1,
                                    $col2,
                                    $col3,
                                    $col4,
                                    $col5,
                                    $col6,
                                ];

                                $header++;
                            }
                        }
                    }
                    if ($printba != "no") {

                        $mydiscprint['subtotal'] = [
                            number_format($col11, 2),
                            number_format($col21, 2),
                            number_format($col31, 2),
                            number_format($col41, 2),
                            number_format($col51, 2),
                        ];

                        //-- Grand Total
                        $mydiscprint['total'] = [
                            number_format($gcol11, 2),
                            number_format($gcol21, 2),
                            number_format($gcol31, 2),
                            number_format($gcol41, 2),
                            number_format($gcol51, 2),
                        ];

                        $content['mydiscprint'] = $mydiscprint;
                    }
                }
            }

            // TODO continue
            $header1 = [
                $brname,
                $braddr,
                date('m/d/Y', strtotime($date1)),
                date('m/d/Y', strtotime($date2)),
            ];

            // * add header into content

            if ($totalgprlot > 0 || $totalgprplan > 0 || $totalgprcrypt > 0 || $totalgprentomb > 0 || $totaloutput > 0 || $totaldiscount > 0) {
                $jvno1 = $jvno . "-01";
                $jvno2 = $jvno . "-03";

                //-- JV #1 = Realization of GPR
                // ! delete from db
                $dbcon = DB::table('fin_tbl_crj_jventry')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 0)
                    ->where('date1', $date1)
                    ->where('date2', $date2)
                    ->delete();

                // * add jv number into content
                $content[] = [
                    'jv_number' => $jvno1,
                ];

                if ($totalgprlot > 0) {
                    $content['unrealized_gross_profit_lot'] = [
                        number_format($totalgprlot + $totalgprentomb, 2)
                    ];

                    $db_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'date1' => $date1,
                        'date2' => $date2,
                        'jvno' => $jvno1,
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $totalgprlot + $totalgprentomb,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $rem,
                    ];

                    $dbcon = DB::table('fin_tbl_crj_jventry')
                        ->create($db_data);
                }
                if ($totalgprcrypt > 0) {
                    $content['unrealized_gross_profit_crypt'] = [
                        number_format($totalgprcrypt, 2)
                    ];

                    $db_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'date1' => $date1,
                        'date2' => $date2,
                        'jvno' => $jvno1,
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $totalgprcrypt,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $rem,
                    ];

                    $dbcon = DB::table('fin_tbl_crj_jventry')
                        ->create($db_data);
                }
                if ($totalgprplan > 0) {
                    $content['unrealized_gross_profit_plan'] = [
                        number_format($totalgprplan, 2)
                    ];

                    $db_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'date1' => $date1,
                        'date2' => $date2,
                        'jvno' => $jvno1,
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' => $totalgprplan,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $rem,
                    ];

                    $dbcon = DB::table('fin_tbl_crj_jventry')
                        ->create($db_data);
                }
                if ($totalgprlot > 0 || $totalgprplan > 0 || $totalgprcrypt > 0) {
                    if ($totalgprlot > 0) {
                        $content['unrealized_gross_profit_lot'] = [
                            number_format($totalgprlot + $totalgprentomb, 2)
                        ];

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-09',
                            'acctname' => 'REALIZED GROSS PROFIT - LOT',
                            'debit' => 0,
                            'credit' => $totalgprlot + $totalgprentomb,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }
                    if ($totalgprcrypt > 0) {
                        $content['unrealized_gross_profit_crypt'] = [
                            number_format($totalgprcrypt, 2)
                        ];

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-10',
                            'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                            'debit' => 0,
                            'credit' => $totalgprcrypt,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }
                    if ($totalgprplan > 0) {
                        $content['unrealized_gross_profit_plan'] = [
                            number_format($totalgprplan, 2)
                        ];

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno1,
                            'acctcode' => '400 100-11',
                            'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                            'debit' => 0,
                            'credit' => $totalgprplan,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }

                    $content['total'] = [
                        'debit' => number_format($totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan, 2),
                        'credit' => number_format($totalgprlot + $totalgprcrypt + $totalgprentomb + $totalgprplan, 2),
                    ];
                }

                //-- JV #3 = Adjustment on rebates and discounts
                // * add jv number into content
                $content[] = [
                    'jv_number' => $jvno2,
                ];

                if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0 || $totalevat_crypt > 0) {
                    $total_ugp_crypt = $totaldisc_crypt + $total_vat_disc1 + $totalevat_crypt;
                    $total_ugp_entomb = $totaldisc_entomb + $total_vat_disc2 + $totalevat_entomb;
                    $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput + $total_ugp_entomb;
                    $total_ugp_plan = $totalevat_plan;

                    if ($total_ugp_lot > 0) {
                        $row = [
                            '200 400-01',
                            'UNREALIZED GROSS PROFIT LOT',
                            number_format($total_ugp_lot, 2)
                        ];

                        $content[] = $row;

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-01',
                            'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                            'debit' => $total_ugp_lot,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }
                    if ($total_ugp_crypt > 0) {
                        $row = [
                            '200 400-04',
                            'UNREALIZED GROSS PROFIT CRYPT',
                            number_format($total_ugp_crypt, 2)
                        ];

                        $content[] = $row;

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-04',
                            'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                            'debit' => $total_ugp_crypt,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }
                    if ($total_ugp_plan > 0) {
                        $row = [
                            '200 400-02',
                            'UNREALIZED GROSS PROFIT PLAN',
                            number_format($total_ugp_plan, 2),
                            ''
                        ];

                        $content[] = $row;

                        $db_data = [
                            'brcode' => $brcode,
                            'bookcode' => $brcode,
                            'date1' => $date1,
                            'date2' => $date2,
                            'jvno' => $jvno2,
                            'acctcode' => '200 400-02',
                            'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                            'debit' => $total_ugp_plan,
                            'credit' => 0,
                            'expansion' => 0,
                            'remarks' => $rem,
                        ];

                        $dbcon = DB::table('fin_tbl_crj_jventry')
                            ->create($db_data);
                    }
                }
                $dis_totaldiscount = $totaldiscount + $totaldisc_crypt + $totaldisc_entomb;
                if ($dis_totaldiscount > 0) {
                    $row = [
                        '502 210',
                        'REBATES AND DISCOUNTS',
                        '',
                        number_format($dis_totaldiscount + $total_vat_disc + $total_vat_disc1, 2)
                    ];

                    $content[] = $row;

                    $db_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'date1' => $date1,
                        'date2' => $date2,
                        'jvno' => $jvno2,
                        'acctcode' => '502 210',
                        'acctname' => 'REBATES AND DISCOUNTS',
                        'debit' => 0,
                        'credit' => $dis_totaldiscount + $total_vat_disc1 + $total_vat_disc,
                        'expansion' => 0,
                        'remarks' => $rem,
                    ];

                    $dbcon = DB::table('fin_tbl_crj_jventry')
                        ->create($db_data);
                }
                $dis_totaloutput = $totaloutput + $totalevat_crypt + $totalevat_entomb + $totalevat_plan;
                if ($dis_totaloutput > 0) {
                    $row = [
                        '200 500-01',
                        'EVAT - OUTPUT TAX',
                        '',
                        number_format($dis_totaloutput, 2)
                    ];

                    $content[] = $row;

                    $db_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'date1' => $date1,
                        'date2' => $date2,
                        'jvno' => $jvno2,
                        'acctcode' => '200 500-01',
                        'acctname' => 'EVAT - OUTPUT TAX',
                        'debit' => 0,
                        'credit' => $dis_totaloutput,
                        'expansion' => 0,
                        'remarks' => $rem,
                    ];

                    $dbcon = DB::table('fin_tbl_crj_jventry')
                        ->create($db_data);
                }
                if ($totaloutput > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0) {
                    $content['total'] = [
                        'debit' => number_format($dis_totaldiscount + $total_vat_disc1 + $total_vat_disc + $dis_totaloutput, 2),
                        'credit' => number_format($dis_totaldiscount + $total_vat_disc + $total_vat_disc1 + $dis_totaloutput, 2),
                    ];
                }
                // $content .= "</table><br /><br /><br />";
            }
            // $content .= "</page>";

            if (count($jv1arrdetails) > 0) {
                sort($jv1arrdetails);
                $header2 = [
                    'branch_code' => $brname,
                    'branch_address' => $braddr,
                    'date_from' => date('m/d/Y', strtotime($date1)),
                    'date_to' => date('m/d/Y', strtotime($date2)),
                    'date_run' => date('j-F Y h:i a'),
                ];

                $content['header2'] = $header2;

                $jvno1 = $jvno . "-01";

                $content['body'] = [
                    'jv_number' =>  $jvno1,
                ];

                $txonlot = 0;
                $txonplan = 0;

                $content['body']['table_data'] = [];
                foreach ($jv1arrdetails as $row) {
                    $xcontyear = $row["contyear"];
                    $xonlot = $row["onlot"];
                    $xonplan = $row["onplan"];
                    $txonlot += $xonlot;
                    $txonplan += $xonplan;

                    if ($xonlot <= 0) $xonlot = '-';
                    if ($xonplan <= 0) $xonplan = '-';

                    $table_data = [
                        $xcontyear,
                        number_format($xonlot, 2),
                        number_format($xonplan, 2)
                    ];

                    $content['table_data'][] = $table_data;
                }

                $content['body']['total'] = [
                    'lot' => number_format($txonlot, 2),
                    'plan' => number_format($txonplan, 2)
                ];
            }

            //-- html2pdf
            return $content;

            // -- crjprint1_expand --> EXPANSION




        } else {
            // -- crjprint11_09182018 --> LOTS

            // -- crjprint1 --> EXPANSION

            // -- crjprint2 --> EXPANSION

        }
    }

    private function crj_expansion()
    {
        //-- Different book code
        $myid = trim(session('wc_empid'));
        $mybr = trim(session('wc_brcode'));
        $brcode = trim(request()->input('brcode'));
        $date1 = request()->input('date1');
        $date2 = request()->input('date2');

        // Initialize variables
        $brname = '';
        $braddr = '';
        $$otherbrcode = [];
        $crjdata = [];
        $newcoa = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));

        // TODO continue

        $repyear = date("Y", strtotime($date2));
        $rs = CRJHead::select(DB::raw('getdate() as today'))
            ->first();
        $curyear = date("Y", strtotime($rs->fields["today"]));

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

        //-- Start here
        $rsiba = areaGPR::select('brcode', 'areaid', 'areaname')
            ->where('brcode', '<>', $brcode)
            ->where('bookcode', $brcode)
            ->distinct()
            ->get();

        if ($rsiba->count() <= 0) {
            return [];
        }

        foreach ($rsiba as $recbr) {
            $otherbrcode[] = trim($recbr["brcode"]);
        }

        //-- CRJ Data
        $sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode IN ($otherbrcode) AND uid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode IN ($otherbrcode) AND (fin_tbl_areagpr.bookcode='$brcode' OR fin_tbl_areagpr.expansion=1)) AND ordate BETWEEN '$date1' AND '$date2' ORDER BY orsource, ornumber";
        $rs = $dbcon->execute($sql);
        $rs = CRJHead::whereIn("brcode", $otherbrcode)
            ->whereNotIn('uid', function ($query) use ($otherbrcode, $brcode, $date1, $date2) {
                $query->select('headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->whereIn("fin_tbl_crjlot_detail.brcode", $otherbrcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', '=', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();
        if ($rs->count() <= 0) {
            return [];
        }

        // TODO continue
        //-- Account codes
        $rscoa = CRJSundries::select('acctcode')
            ->distinct()
            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereIn('brcode', $otherbrcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('acctcode')
            ->get();
        foreach ($rscoa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = "";
            $rsan = LBCoa::select('acctname')
                ->where('acctcode', $acctcode)
                ->first();
            $acctname = is_null($rsan->fields["acctname"]) ? "" : trim(str_replace("Ñ", "N", $rsan->fields["acctname"]));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);
            $rsan = null;

            $newcoa[] = [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "debit" => 0,
                "credit" => 0,
            ];
        }

        $newcoa[] = ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0];
        $newcoa[] = ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0];
        $newcoa[] = ["acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0];
        $newcoa[] = ["acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0];
        $newcoa[] = ["acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0];
        $newcoa[] = ["acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0];

        //-- Branch
        $rsbr = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();
        $brname = str_replace("Ñ", "N", $rsbr->fields["brloc"]);
        $braddr = str_replace("Ñ", "N", $rsbr->fields["braddress"]);

        // TODO continue
        $content = [];
        foreach ($rsiba as $rec) {
            $otherbrcode = trim($rec["brcode"]);
            $areaid = trim($rec["areaid"]);
            $areaname = trim($rec["areaname"]);

            $crjdata = [];

            //-- Other branch
            $rsbr = lbBranch::select('brloc', 'braddress')
                ->where('brcode', $otherbrcode)
                ->get();

            $otherbrname = str_replace("Ñ", "N", strtoupper($rsbr->fields["brloc"]));
            $otherbraddr = str_replace("Ñ", "N", strtoupper($rsbr->fields["braddress"]));
            $othrbrname = str_replace("Ñ", "N", $rsbr->fields["brloc"]);
            $rsbr = null;

            $rs = CRJHead::select('orsource', 'ornumber', 'uid', 'orstatus', 'payee')
                ->whereBetween('ordate', [$date1, $date2])
                ->where('brcode', $otherbrcode)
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
                $payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
                // ! Review htmlconv function
                // $payee = str_replace("`", "'", ucwords(htmlconv(strtolower($row["payee"]))));
                $headuid = $row["uid"];
                $orstatus = $row["orstatus"];

                $rsordetail = CRJHead::where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'DESC')
                    ->first();
                $ordate = substr($rsordetail->fields["ordate"], 0, 10);
                $contnumber = trim($rsordetail->fields["contractnumber"]);
                $amount = number_format(round(floatval($rsordetail->fields["amount"]), 2), 2);
                $rsordetail = null;

                //-- Check if contract is epi
                $rsepi = SJHead::select('epi')
                    ->where('brcode', $otherbrcode)
                    ->where('contno', $contnumber)
                    ->where('epi', 1)
                    ->first();
                $lottype = ($rsepi->count() > 0) ? "epi" : "lot";

                if ($lottype != "epi") {
                    $db1 = "IARS";
                    if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                    $rsltype = DB::connections($db1)
                        ->table('tLots')
                        ->select('AreaId', 'LotType')
                        ->distinct()
                        ->whereIn('LotType', ['entombment', 'crypt'])
                        ->where('AreaId', $areaid)
                        ->get();
                    $lottype = ($rsltype->count() > 0) ? trim($rsltype->fields["LotType"]) : $lottype;
                }

                $coltype = "";
                $principal = "";
                $interest = "";
                $intvat = "";
                $acctcode = "";
                $debit = "";
                $credit = "";
                $sunvat = "";

                // TODO continue
                $rs1 = CRJHead::where('brcode', $otherbrcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('uid', $headuid)
                    ->orderBy('ordate', 'DESC')
                    ->first();

                if ($rs1->count() > 0) {
                    $rs2 = CRJLot::where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->where('paytype', '<>', 'reserve')
                        ->get();

                    if ($rs2->count() > 0) {
                        foreach ($rs2 as $row2) {
                            $coltype .= $row2["paytype"] . "<br>";
                            if (floatval($row2["principal"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row2["principal"]), 2);
                            if (floatval($row2["interest"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row2["interest"]), 2);
                            if (floatval($row2["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row2["vat"]), 2);

                            $detailpri += round(floatval($row2["principal"]), 2);
                            $detailint += round(floatval($row2["interest"]), 2);

                            $principal .= $p1 . "<br>";
                            $interest .= $p2 . "<br>";
                            $intvat .= $p3 . "<br>";
                        }
                    }
                    $rs = null;

                    $rs3 = CRJSundries::where('brcode', $otherbrcode)
                        ->where('orsource', $orsource)
                        ->where('ornumber', $ornumber)
                        ->where('headuid', $headuid)
                        ->get();

                    if ($rs3->count() > 0) {
                        foreach ($rs3 as $row3) {
                            $dis_acde = trim($row3["acctcode"]);
                            $dis_debit = round(floatval($row3["debit"]), 2);
                            $dis_credit = round(floatval($row3["credit"]), 2);
                            $granddr += $dis_debit;
                            $grandcr += $dis_credit;
                            $detaildr += $dis_debit;
                            $detailcr += $dis_credit;

                            $acctcode .= $row3["acctcode"] . "<br>";
                            if (floatval($row3["debit"]) == 0) $p1 = "";
                            else $p1 = number_format(floatval($row3["debit"]), 2);
                            if (floatval($row3["credit"]) == 0) $p2 = "";
                            else $p2 = number_format(floatval($row3["credit"]), 2);
                            if (floatval($row3["vat"]) == 0) $p3 = "";
                            else $p3 = number_format(floatval($row3["vat"]), 2);

                            $debit .= $p1 . "<br>";
                            $credit .= $p2 . "<br>";
                            $sunvat .= $p3 . "<br>";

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
                    $rs3 = null;
                }
                $rs1 = null;

                $crjdata[] = [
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
                ];
            }
            $rs = null;

            $orsrcs = array_unique(array_map(function ($i) {
                return $i["orsrc"];
            }, $crjdata));
            foreach ($orsrcs as $rsrow) {
                $dis_source = trim($rsrow);
                $dis_srcname = "";

                $srcname = DB::table('fin_tbl_orsource')
                    ->select('sourcename')
                    ->where('sourcecode', $dis_source)
                    ->get();
                if ($srcname->count() > 0) $dis_srcname = is_null($srcname->fields["sourcename"]) ? "" : strtoupper(trim($srcname->fields["sourcename"]));
                $srcname = null;

                // TODO continue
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

                $header = [
                    "branch_name" => $brname,
                    "branch_address" => $braddr,
                    "date_from" => date('m/d/Y', strtotime($date1)),
                    "date_to" => date('m/d/Y', strtotime($date2)),
                    "area_name" => $areaname,
                    "book" => $brname,
                    "or_source" => $dis_srcname,
                    'col_title' => [
                        'OR Date',
                        'OR No.',
                        'Contract No.',
                        'Payee',
                        'Pay For',
                        'Principal',
                        'Interest',
                        'Acct Code',
                        'Debit',
                        'Credit',
                        'EVAT',
                    ]
                ];

                $content['main'] = [
                    'header' => $header,
                ];

                $table_data = [];
                foreach ($crjdata as $row) {
                    if (trim($row["orsrc"]) == $dis_source) {
                        $rowcounter++;
                        $dis_acde = trim($row["acctcode"]);
                        $dis_evat = 0;

                        if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                        else $contnumprint = $row["contnum"];

                        // $modulo = $rowcounter % 2;
                        // if ($modulo == 0) {
                        //     $content .= "<tr style='background-color:#ddd;'>";
                        // } else {
                        //     $content .= "<tr style='background-color:#fff;'>";
                        // }

                        $arr_intvat = explode("<br>", $row["intvat"]);
                        $arr_sunvat = explode("<br>", $row["sunvat"]);
                        foreach ($arr_intvat as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($arr_sunvat as $x1) {
                            $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                        }

                        if ($dis_evat == 0) $myevat = "-";
                        else $myevat = number_format($dis_evat, 2);

                        $data = [
                            'or_date' => $row["ordate"],
                            'or_number' => $row["ornum"],
                            'cont_number' => $contnumprint,
                            'payee' => $row["payee"],
                            'pay_for' => $row["paytype"],
                            'principal' => $row["principal"],
                            'interest' => $row["interest"],
                            'acct_code' => $row["acctcode"],
                            'debit' => $row["debit"],
                            'credit' => $row["credit"],
                            'evat' => $myevat,
                        ];

                        $table_data[] = $data;

                        $disprin = explode("<br>", $row["principal"]);
                        $disinte = explode("<br>", $row["interest"]);
                        $disdr1 = explode("<br>", $row["debit"]);
                        $discr1 = explode("<br>", $row["credit"]);

                        foreach ($disprin as $x1) {
                            $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                            $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disdr1 as $x1) {
                            $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                            $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($discr1 as $x1) {
                            $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                            $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                    }
                }
                $table_total = [
                    'total_principal' => number_format($detailpri, 2),
                    'total_interest' => number_format($detailint, 2),
                    'total_debit' => number_format($detaildr, 2),
                    'total_credit' => number_format($detailcr, 2),
                    'total_evat' => number_format($grandevat, 2),
                ];

                $content['main'][] = [
                    'table_data' => $table_data,
                    'table_total' => $table_total,
                ];

                // TODO continue
                $grandcr += $totalprincipal + $totalinterest;

                $header = [
                    "branch_name" => $brname,
                    "branch_address" => $braddr,
                    "date_from" => date('m/d/Y', strtotime($date1)),
                    "date_to" => date('m/d/Y', strtotime($date2)),
                    "area_name" => $areaname,
                    "book" => $brname,
                    "or_source" => $dis_srcname,
                    'col_title' => [
                        'ACCOUNT CODE',
                        'ACCOUNT TITLE',
                        'DEBIT',
                        'CREDIT'
                    ]
                ];

                $content['book_entries'] = [
                    'header' => $header,
                ];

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
                        $disprin = explode("<br>", $suma["principal"]);
                        $disinte = explode("<br>", $suma["interest"]);
                        $disac1 = explode("<br>", $suma["acctcode"]);
                        $disdr1 = explode("<br>", $suma["debit"]);
                        $discr1 = explode("<br>", $suma["credit"]);

                        $disintvat = explode("<br>", $suma["intvat"]);
                        $dissunvat = explode("<br>", $suma["sunvat"]);

                        $lottype = $suma["lottype"];

                        foreach ($disprin as $x1) {
                            if ($lottype == "epi") {
                                $sumtotalcrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disinte as $x1) {
                            if ($lottype == "epi") {
                                $sumtotalintecrypt += round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        foreach ($disintvat as $x1) {
                            if ($lottype == "epi") {
                                $sumtotalintecrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                            } else {
                                $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                            }
                            $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                        }
                        for ($h = 0; $h < count($disac1); $h++) {
                            $suma_acde = trim($disac1[$h]);
                            $suma_dr =  round(floatval(str_replace(",", "", $disdr1[$h])), 2);
                            $suma_cr =  round(floatval(str_replace(",", "", $discr1[$h])), 2);
                            $suma_vat = round(floatval(str_replace(",", "", $dissunvat[$h])), 2);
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

                $table_data = [];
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
                        $table_data[] = [
                            "account_code" => $acctcode,
                            "account_name" => $acctname,
                        ];
                    }
                }

                $table_total = [
                    'total_debit' => number_format($sumtotaldr, 2),
                    'total_credit' => number_format($sumtotalcr, 2),
                ];

                $content['book_entries'][] = [
                    'table_data' => $table_data,
                    'table_total' => $total_credit,
                ];

                $gpc_lot = [];
                if ($mybr != "xxx") {
                    //-- Gross profit computation - LOT
                    $header = [
                        "branch_name" => $brname,
                        "branch_address" => $braddr,
                        "date_from" => date('m/d/Y', strtotime($date1)),
                        "date_to" => date('m/d/Y', strtotime($date2)),
                        "area_name" => $areaname,
                        "book" => $brname,
                        "or_source" => $dis_srcname,
                        'col_title' => [
                            'YEAR',
                            'CASH SALES',
                            'PCF / VAT',
                            'DEV COST',
                            'GROSS PROFIT',
                            'DP',
                            'FP',
                            'MI',
                            'TOTAL',
                            'DISC',
                            'PCF / VAT',
                            'GPR',
                            'GROSS PROFIT',
                        ]
                    ];

                    $gpc_lot['header'] = $header;

                    $rs = DB::table('fin_tbl_crjlot_detail')
                        ->select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->where('fin_tbl_crjlot_detail.brcode', $otherbrcode)
                        ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->distinct()
                        ->orderBy('fin_tbl_crjlot_detail.orsource')
                        ->orderBy('fin_tbl_crjlot_detail.areaname')
                        ->orderBy('fin_tbl_crjlot_detail.contractyear')
                        ->get();

                    // TODO continue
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

                    $table_data = [];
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
                                    // * Subtotal
                                    $data = [
                                        'col11' => number_format($col11, 2),
                                        'col21' => number_format($col21, 2),
                                        'col31' => number_format($col31, 2),
                                        'col41' => number_format($col41, 2),
                                        'col51' => number_format($col51, 2),
                                        'col61' => number_format($col61, 2),
                                        'col71' => number_format($col71, 2),
                                        'col91' => number_format($col91, 2),
                                        'colx1' => number_format($colx1, 2),
                                        'col81' => number_format($col81, 2),
                                        'col101' => number_format($col101, 2)
                                    ];
                                    $table_data[] = $data;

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

                            // TODO fix
                            // if ($prevareaid != $areaid) {
                            //     $prevareaid = $areaid;
                            //     if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                            //     $content .= "<tr><td colspan=13><br />$orsrc - $areaname</td></tr>";
                            // }

                            //-- GPR and DevCost
                            $rsgpr = areaGPR::select('gpr', 'devcost')
                                ->where('brcode', $otherbrcode)
                                ->where('bookcode', $brcode)
                                ->where('areaid', $areaid)
                                ->where('nyear', $contyear)
                                ->get();

                            if ($rsgpr->count() > 0) {
                                $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                            }
                            $rsgpr = null;
                            if ($repyear >= 2017) {
                                if ($contyear == $repyear) {
                                    $myprevyear = $contyear - 1;
                                    $rsgpr = areaGPR::select('gpr', 'devcost')
                                        ->where('brcode', $otherbrcode)
                                        ->where('bookcode', $brcode)
                                        ->where('areaid', $areaid)
                                        ->where('nyear', $myprevyear)
                                        ->get();
                                    if ($rsgpr->count() > 0) {
                                        $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                        $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                    }
                                    $rsgpr = null;
                                }
                            }

                            //-- Cash
                            $rstotal = DB::table('fin_tbl_crjlot_detail')
                                ->selectRaw('SUM(principal) AS total')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->get();
                            $cash = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            $rstotal = null;
                            $rscount = DB::table('fin_tbl_crjlot_detail')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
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
                            $rscount = null;

                            $sql = "SELECT SUM(addlot) As total1, SUM(dedlot) As total2, SUM(newpcf) As total3 FROM fin_tbl_crjlot_detail WHERE brcode='$otherbrcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$otherbrcode' AND orsource='$orsrc' AND areaid='$areaid' AND ordate BETWEEN '$date1' AND '$date2')";
                            $rscount = $dbcon->execute($sql);
                            $rscount = DB::table('fin_tbl_crjlot_detail')
                                ->selectRaw('SUM(addlot) As total1, SUM(dedlot) As total2, SUM(newpcf) As total3')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'cash')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2, $areaid) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->where('areaid', $areaid)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->get();

                            $cashlot1 = is_null($rscount->fields["total1"]) ? 0 : intval($rscount->fields["total1"]);
                            $cashlot2 = is_null($rscount->fields["total2"]) ? 0 : intval($rscount->fields["total2"]);
                            $cashlot3 = is_null($rscount->fields["total3"]) ? 0 : intval($rscount->fields["total3"]);
                            $rscount = null;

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
                                ->where('brcode', $otherbrcode)
                                ->where('acctcode', '502 210')
                                ->where('orsource', $orsrc)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2, $areaid) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->where('areaid', $areaid)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->get();

                            if ($rsornya->count() > 0) {
                                foreach ($rsornya as $rownya) {
                                    $disgrp_orsrc = $rownya["orsource"];
                                    $disgrp_ornum = $rownya["ornumber"];
                                    $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                    $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                    $rstotalnya = DB::table('fin_tbl_crjlot_detail')
                                        ->select('areaid', 'contractyear')
                                        ->where('orsource', $disgrp_orsrc)
                                        ->where('ornumber', $disgrp_ornum)
                                        ->get();
                                    if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                        $disc += $discyear1 - $discyear2;
                                    }
                                    $rstotalnya = null;
                                }
                            }
                            $rsornya = null;
                            // TODO continue
                            //-- FP
                            $rstotal = DB::table('fin_tbl_crjlot_detail')
                                ->selectRaw('SUM(principal) As total')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'fp')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->where('areaid', $areaid)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $fp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            //-- DP
                            $rstotal = DB::table('fin_tbl_crjlot_detail')
                                ->selectRaw('SUM(principal) As total')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'dp')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->where('areaid', $areaid)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $dp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                            //-- Installment
                            $rstotal = DB::table('fin_tbl_crjlot_detail')
                                ->selectRaw('SUM(principal) As total')
                                ->where('brcode', $otherbrcode)
                                ->where('orsource', $orsrc)
                                ->where('areaid', $areaid)
                                ->where('paytype', 'installment')
                                ->where('contractyear', $contyear)
                                ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $areaid, $date1, $date2) {
                                    $query->select('uid')
                                        ->from('fin_tbl_crjhead')
                                        ->where('brcode', $otherbrcode)
                                        ->where('orsource', $orsrc)
                                        ->where('areaid', $areaid)
                                        ->whereBetween('ordate', [$date1, $date2]);
                                })
                                ->first();
                            $inst = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);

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
                            if ($lottype == "lot") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            if ($lottype == "crypt" || $lottype == "epi") $totalgprcrypt += $cash_grossprofit + $inst_grossprofit;
                            if ($lottype == "entombment") $totalgprlot += $cash_grossprofit + $inst_grossprofit;
                            //-- Output Tax
                            if ($lottype == "lot") $totaloutput += $cash_vat + $inst_vat;
                            if ($lottype == "crypt" || $lottype == "epi") $totalevat_crypt += $cash_vat + $inst_vat;
                            if ($lottype == "entombment") $totaloutput += $cash_vat + $inst_vat;

                            if ($contyear >= 1976) {

                                $data = [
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
                                    'col10' => $col10,
                                ];

                                $table_data[] = $data;
                            }
                            $header++;
                        }
                    }
                    $data = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col91' => number_format($col91, 2),
                        'colx1' => number_format($colx1, 2),
                        'col81' => number_format($col81, 2),
                        'col101' => number_format($col101, 2),
                    ];

                    $table_data[] = $data;

                    $gpc_lot['table_data'] = $table_data;

                    $total = [
                        'gcol11' => number_format($gcol11, 2),
                        'gcol21' => number_format($gcol21, 2),
                        'gcol31' => number_format($gcol31, 2),
                        'gcol41' => number_format($gcol41, 2),
                        'gcol51' => number_format($gcol51, 2),
                        'gcol61' => number_format($gcol61, 2),
                        'gcol71' => number_format($gcol71, 2),
                        'gcol91' => number_format($gcol91, 2),
                        'gcolx1' => number_format($gcolx1, 2),
                        'gcol81' => number_format($gcol81, 2),
                        'gcol101' => number_format($gcol101, 2)
                    ];

                    $gpc_lot['total'] = $total;

                    $content['gpc_lot'] = $gpc_lot;

                    //-- Gross profit computation - PLAN
                    $gpc_plan = [];
                    $header1 = [
                        "branch_name" => $brname,
                        "branch_address" => $braddr,
                        "date_from" => date('m/d/Y', strtotime($date1)),
                        "date_to" => date('m/d/Y', strtotime($date2)),
                    ];

                    $body = [
                        "table" => [
                            "area_name" => $areaname,
                            "book" => $brname,
                            "or_source" => $dis_srcname,
                            "title" => 'GROSS PROFIT COMPUTATION - TRIVANTAGE',
                            "columns" => [
                                'YEAR',
                                'CASH',
                                'VAT',
                                'COST',
                                'GROSS PROFIT',
                                'DP',
                                'FP',
                                'MI',
                                'TOTAL',
                                'VAT',
                                'GPR',
                                'GROSS PROFIT',
                            ],
                        ],
                    ];

                    $gpc_plan['header'] = $header1;
                    $gpc_plan['body'] = $body;

                    $planbody1 = [];
                    $planfooter1 = [];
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

                    $table_data = [];
                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_triv = 0.5;
                        $devcost_triv = 3000;
                        $rsgpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $otherbrcode)
                            ->where('areaname', 'TRIVANTAGE')
                            ->where('nyear', $yr)
                            ->get();
                        if ($rsgpr->count() > 0) {
                            $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $rsgpr = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $otherbrcode)
                                    ->where('areaname', 'TRIVANTAGE')
                                    ->where('nyear', $myprevyear)
                                    ->get();
                                if ($rsgpr->count() > 0) {
                                    $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        //-- DP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        //-- FP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        //-- MI
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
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
                                $data = [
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
                                    'col10' => $col10,
                                ];

                                $planbody1[] = $data;
                            }
                        }
                    }
                    $total = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col81' => number_format($col81, 2),
                        'col91' => number_format($col91, 2),
                        'col101' => number_format($col101, 2),
                    ];

                    $gpc_plan['body']['table']['data'] = $table_data;
                    $gpc_plan['body']['table']['total'] = $total;

                    // TODO continue
                    if ($planbody1 != []) {
                        $content .= $plan_table . $planheader1 . $planbody1 . $planfooter1;
                    }

                    //-- Plus
                    $table1 = [
                        "area_name" => $areaname,
                        "book" => $brname,
                        "or_source" => $dis_srcname,
                        "title" => 'GROSS PROFIT COMPUTATION - TRIVANTAGE PLUS',
                        "columns" => [
                            'YEAR',
                            'CASH',
                            'VAT',
                            'COST',
                            'GROSS PROFIT',
                            'DP',
                            'FP',
                            'MI',
                            'TOTAL',
                            'VAT',
                            'GPR',
                            'GROSS PROFIT',
                        ],
                    ];

                    $gpc_plan['body']['table1'] = $table1;

                    $planbody2 = "";
                    $planfooter2 = "";
                    $disyr = date("Y");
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

                    $table_data = [];
                    for ($yr = 1990; $yr <= $disyr; $yr++) {
                        $gpr_plus = 0.5;
                        $devcost_plus = 3000;
                        $rsgpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $otherbrcode)
                            ->where('areaname', 'TRIVANTAGE PLUS')
                            ->where('nyear', $yr)
                            ->get();
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $yr - 1;
                                $rsgpr = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $otherbrcode)
                                    ->where('bookcode', $brcode)
                                    ->where('areaname', 'TRIVANTAGE PLUS')
                                    ->where('nyear', $myprevyear)
                                    ->get();
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }
                        //-- Cash
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr1 = 0;
                        $totalcr1 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr1 += round(floatval($my1["debit"]), 2);
                            $totalcr1 += round(floatval($my1["credit"]), 2);
                        }
                        //-- DP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr2 += round(floatval($my1["debit"]), 2);
                            $totalcr2 += round(floatval($my1["credit"]), 2);
                        }
                        //-- FP
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
                            ->get();
                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($rstotal as $my1) {
                            $totaldr3 += round(floatval($my1["debit"]), 2);
                            $totalcr3 += round(floatval($my1["credit"]), 2);
                        }
                        //-- MI
                        $rstotal = CRJSundries::select('uid', 'debit', 'credit')
                            ->leftjoin('fin_tbl_crjlot_detail', 'headuid', '=', 'fin_tbl_crjlot_detail.headuid')
                            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
                            ->distinct()
                            ->where('fin_tbl_crjlot_detail.areaid', $areaid)
                            ->where('orsource', $dis_source)
                            ->where('contractyear', $yr)
                            ->where('acctcode', '100 200-02')
                            ->where('remarks', '<>', 'trivantage')
                            ->whereNotNull('remarks')
                            ->where('remarks', '<>', '')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('brcode', $otherbrcode)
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
                                $data = [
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
                                    'col10' => $col10,
                                ];

                                $table_data[] = $data;
                            }
                        }
                    }
                    $planfooter2 = [
                        'col11' => number_format($col11, 2),
                        'col21' => number_format($col21, 2),
                        'col31' => number_format($col31, 2),
                        'col41' => number_format($col41, 2),
                        'col51' => number_format($col51, 2),
                        'col61' => number_format($col61, 2),
                        'col71' => number_format($col71, 2),
                        'col81' => number_format($col81, 2),
                        'col91' => number_format($col91, 2),
                        'col101' => number_format($col101, 2),
                    ];

                    // TODO fix logic
                    if ($planbody2 != []) {
                        if ($planbody1 == "") $content .= $plan_table . $planheader2 . $planbody2 . $planfooter2;
                        else $content .= $planheader2 . $planbody2 . $planfooter2;
                    }

                    if ($planbody1 != "" || $planbody2 != "") {
                        $planfooter2[] = [
                            'gcol11' => number_format($gcol11, 2),
                            'gcol21' => number_format($gcol21, 2),
                            'gcol31' => number_format($gcol31, 2),
                            'gcol41' => number_format($gcol41, 2),
                            'gcol51' => number_format($gcol51, 2),
                            'gcol61' => number_format($gcol61, 2),
                            'gcol71' => number_format($gcol71, 2),
                            'gcol81' => number_format($gcol81, 2),
                            'gcol91' => number_format($gcol91, 2),
                            'gcol101' => number_format($gcol101, 2),
                        ];

                        $content .= "</page>";
                    }
                }
            }

            if ($mybr == "001") {
                //-- DISCOUNTS
                $mydiscprint = [];
                $header1 = [
                    "branch_name" => $brname,
                    "branch_address" => $braddr,
                    "date_from" => date('m/d/Y', strtotime($date1)),
                    "date_to" => date('m/d/Y', strtotime($date2)),
                    "area_name" => $areaname,
                    "book" => $brname,
                    "or_source" => $dis_srcname,
                    "source" => $dis_source,
                    'col_title' => [
                        'YEAR',
                        'GROSS DISCOUNT',
                        'PCF / VAT',
                        'NET OF PCF/VAT',
                        'GPR',
                        'UNREALIZED GP',
                        'NET DISCOUNT',
                    ]
                ];

                $mydiscprint['header'] = $header;

                $rs = DB::table('fin_tbl_crjlot_detail')
                    ->select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
                    ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
                    ->distinct()
                    ->where('fin_tbl_crjhead.brcode', $otherbrcode)
                    ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                    ->where('fin_tbl_crjhead.areaid', $areaid)
                    ->whereIn('fin_tbl_crjlot_detail.areaid', function ($query) use ($otherbrcode, $brcode) {
                        $query->select('areaid')
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $otherbrcode)
                            ->where('bookcode', $brcode);
                    })
                    ->orderBy('fin_tbl_crjlot_detail.orsource')
                    ->orderBy('fin_tbl_crjlot_detail.areaname')
                    ->orderBy('fin_tbl_crjlot_detail.contractyear')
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

                $mydiscbody = [];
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

                        $db1 = "IARS";
                        if ($otherbrcode != "018") $db1 = "IARS_" . $otherbrcode;

                        $rsltype = DB::connections($db1)
                            ->table('tLots')
                            ->select('AreaId', 'LotType')
                            ->distinct()
                            ->whereIn('LotType', ['entombment', 'crypt'])
                            ->where('AreaId', $areaid)
                            ->get();
                        $lottype = ($rsltype->count() > 0) ? trim($rsltype->fields["LotType"]) : "lot";
                        $rsltype = null;

                        if ($header > 0) {
                            if ($prevareaid != $areaid) {
                                $data = [
                                    'SUB-TOTAL',
                                    number_format($col11, 2),
                                    number_format($col21, 2),
                                    number_format($col31, 2),
                                    '',
                                    number_format($col41, 2),
                                    number_format($col51, 2),
                                ];
                                $col11 = 0;
                                $col21 = 0;
                                $col31 = 0;
                                $col41 = 0;
                                $col51 = 0;
                            }
                        }

                        // TODO fix
                        if ($prevareaid != $areaid) {
                            $prevareaid = $areaid;
                            if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                            $mydiscprint .= "<tr><td colspan=7><br />$areaid - $areaname</td></tr>";
                        }

                        /*
                        502 210 - rebates
                        503 370 - interment
                        503 380 - senior
                        600 480 - employee
                        */

                        //-- GPR and DevCost
                        $rsgpr = areaGPR::select('gpr', 'devcost')
                            ->where('brcode', $otherbrcode)
                            ->where('bookcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $contyear)
                            ->get();
                        if ($rsgpr->count() > 0) {
                            $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $rsgpr = areaGPR::select('gpr', 'devcost')
                                    ->where('brcode', $otherbrcode)
                                    ->where('bookcode', $brcode)
                                    ->where('areaid', $areaid)
                                    ->where('nyear', $myprevyear)
                                    ->get();
                                if ($rsgpr->count() > 0) {
                                    $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;
                        $rsornya = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                            ->where('brcode', $otherbrcode)
                            ->where('acctcode', '502 210')
                            ->where('orsource', $orsrc)
                            ->whereIn('headuid', function ($query) use ($otherbrcode, $orsrc, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $otherbrcode)
                                    ->where('orsource', $orsrc)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->get();
                        if ($rsornya->count() > 0) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $rstotalnya = DB::table('fin_tbl_crjlot_detail')
                                    ->select('areaid', 'contractyear')
                                    ->where('orsource', $disgrp_orsrc)
                                    ->where('ornumber', $disgrp_ornum)
                                    ->get();
                                if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                    $discyear += $discyear1 - $discyear2;
                                }
                                $rstotalnya = null;
                            }
                        }
                        $rsornya = null;
                        if ($discyear != 0) {
                            $printba = "yes";
                            $disc_pcf = round($discyear * 0.1, 2);
                            $disc_vat = $discyear - round($discyear / 1.12, 2);
                            $disc_netofpcfvat = $discyear - ($disc_pcf + $disc_vat);
                            $disc_gpr = round($disc_netofpcfvat * $gpr, 2);
                            $disc_netdisc = $discyear - $disc_gpr - $disc_vat;

                            if ($lottype == "lot") {
                                $total_vat_disc += $disc_vat;
                                $totaldiscount += $disc_gpr;
                            }
                            if ($lottype == "crypt" || $lottype == "epi") {
                                $total_vat_disc1 += $disc_vat;
                                $totaldisc_crypt += $disc_gpr;
                            }
                            if ($lottype == "entombment") {
                                $total_vat_disc += $disc_vat;
                                $totaldiscount += $disc_gpr;
                            }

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

                            $data = [
                                'contyear' => $contyear,
                                'col1' => $col1,
                                'col2' => $col2,
                                'col3' => $col3,
                                'col4' => $col4,
                                'col5' => $col5,
                                'col6' => $col6,
                            ];

                            // ! add data into mydiscprint
                            $header++;
                        }
                    }
                }
                if ($printba != "no") {
                    $mydiscprint['subtotal'] = [
                        number_format($col11, 2),
                        number_format($col21, 2),
                        number_format($col31, 2),
                        number_format($col41, 2),
                        number_format($col51, 2),
                    ];

                    //-- Grand Total
                    $mydiscprint['total'] = [
                        number_format($gcol11, 2),
                        number_format($gcol21, 2),
                        number_format($gcol31, 2),
                        number_format($gcol41, 2),
                        number_format($gcol51, 2),
                    ];

                    $content['mydiscprint'] = $mydiscprint;
                }
            }
        }
        if ($content == "") {
            echo "<script>
            window.close();
            </script>";
            exit();
        }

        $header1 = [
            "branch_name" => $brname,
            "branch_address" => $braddr,
            "date_from" => date('m/d/Y', strtotime($date1)),
            "date_to" => date('m/d/Y', strtotime($date2)),
            "area_name" => $areaname,
            "book" => $brname,
            "or_source" => $dis_srcname,
            "source" => $dis_source,
            'col_title' => [
                'YEAR',
                'GROSS DISCOUNT',
                'PCF / VAT',
                'NET OF PCF/VAT',
                'GPR',
                'UNREALIZED GP',
                'NET DISCOUNT',
            ]
        ];

        if ($totalgprlot > 0 || $totalgprcrypt > 0 || $totalgprplan > 0 || $totalgprentomb > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $content .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
        }
        //-- JV #1 = Realization of GPR
        $jvno1 = "";
        if ($totalgprlot > 0 || $totalgprcrypt > 0 || $totalgprplan > 0) {
            $jvno1 = $jvno . "-01";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr><td colspan=4>JV # $jvno1</td></tr>
            <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
            <td width=100>ACCOUNT CODE</td>
            <td width=350>ACCOUNT NAME</td>
            <td width=120>DEBIT</td>
            <td width=120>CREDIT</td>
            </tr>";
        }
        if ($totalgprlot > 0) {
            $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($totalgprlot, 2) . "</td><td>&nbsp;</td></tr>";
        }
        if ($totalgprcrypt > 0) {
            $content .= "<tr><td>200 400-04</td><td>UNREALIZED GROSS PROFIT CRYPT</td><td align='right'>" . number_format($totalgprcrypt, 2) . "</td><td>&nbsp;</td></tr>";
        }
        if ($totalgprplan > 0) {
            $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($totalgprplan, 2) . "</td><td>&nbsp;</td></tr>";
        }
        if ($totalgprlot > 0 || $totalgprcrypt > 0 || $totalgprplan > 0) {
            if ($totalgprlot > 0) {
                $content .= "<tr><td>400 100-09</td><td>REALIZED GROSS PROFIT - LOT</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprlot, 2) . "</td></tr>";
            }
            if ($totalgprcrypt > 0) {
                $content .= "<tr><td>400 100-10</td><td>REALIZED GROSS PROFIT - CRYPT</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprcrypt, 2) . "</td></tr>";
            }
            if ($totalgprplan > 0) {
                $content .= "<tr><td>400 100-11</td><td>REALIZED GROSS PROFIT - PLAN</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprplan, 2) . "</td></tr>";
            }
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprcrypt + $totalgprplan, 2) . "</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprcrypt + $totalgprplan, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        //-- JV #3 = Adjustment on rebates and discounts
        if ($totaloutput > 0 || $totalevat_crypt || $totaldiscount > 0 || $totaldisc_crypt > 0) {
            $jvno1 = $jvno . "-03";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
            <tr><td colspan=4>JV # $jvno1</td></tr>
            <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
            <td width=100>ACCOUNT CODE</td>
            <td width=350>ACCOUNT NAME</td>
            <td width=120>DEBIT</td>
            <td width=120>CREDIT</td>
            </tr>";

            $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
            $total_ugp_crypt = $totaldisc_crypt + $total_vat_disc1 + $totalevat_crypt - $total_vat_plan;
            $total_ugp_plan = $total_vat_plan;

            if ($total_ugp_lot > 0) {
                $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($total_ugp_lot, 2) . "</td><td>&nbsp;</td></tr>";
            }
            if ($total_ugp_crypt > 0) {
                $content .= "<tr><td>200 400-04</td><td>UNREALIZED GROSS PROFIT CRYPT</td><td align='right'>" . number_format($total_ugp_crypt, 2) . "</td><td>&nbsp;</td></tr>";
            }
            if ($total_ugp_plan > 0) {
                $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($total_ugp_plan, 2) . "</td><td>&nbsp;</td></tr>";
            }
        }
        if ($totaldiscount > 0 || $total_vat_disc1 > 0) {
            $content .= "<tr><td>502 210</td><td>REBATES AND DISCOUNTS</td><td>&nbsp;</td><td align='right'>" . number_format($totaldiscount + $total_vat_disc + $total_vat_disc1, 2) . "</td></tr>";
        }
        if ($totaloutput > 0 || $totalevat_crypt > 0) {
            $content .= "<tr><td>200 500-01</td><td>EVAT - OUTPUT TAX</td><td>&nbsp;</td><td align='right'>" . number_format($totaloutput + $totalevat_crypt, 2) . "</td></tr>";
        }
        if ($totaloutput > 0 || $totalevat_crypt > 0 || $totaldiscount > 0) {
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput + $totalevat_crypt, 2) . "</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput + $totalevat_crypt, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totalevat_crypt > 0 || $totaldiscount > 0 || $totaldisc_crypt > 0) {
            $content .= "</page>";
        }

        return $content;
    }

    private function printCRJLot(Request $request)
    {
        // -- crjprint11_09182018 --> LOTS
        $db = "tFinance";

        $myid = trim(session("wc_empid"));
        $mybr = trim(session('wc_brcode'));
        $brcode = trim($request->input('brcode'));
        $brname = "";
        $braddr = "";
        $date1 = $request->input('date1');
        $date2 = $request->input('date2');
        $crjdata = [];
        $newcoa = [];
        $jv1arrdetails = [];
        $jv3arrdetails = [];
        $granddr = 0;
        $grandcr = 0;
        $total_vat_disc = 0;
        $total_vat_plan = 0;

        $jvno = date("Y-m", strtotime($date1));

        $repyear = date("Y", strtotime($date2));
        $rs = CRJHead::selectRaw('getdate() as today');
        $curyear = date("Y", strtotime($rs->fields["today"]));
        $rs = null;

        $totalgprlot = 0;
        $totalgprplan = 0;
        $totaloutput = 0;
        $totaldiscount = 0;

        $rem = trim(session("wc_empid")) . " [" . date("mdYHi") . "]";

        //-- CRJ Data
        //$sql = "SELECT * FROM fin_tbl_crjhead WHERE brcode='$brcode' AND uid NOT IN (SELECT DISTINCT fin_tbl_crjhead.uid  FROM  fin_tbl_crjhead LEFT OUTER JOIN fin_tbl_areagpr ON fin_tbl_crjhead.areaid = fin_tbl_areagpr.areaid WHERE  (fin_tbl_areagpr.bookcode <> '$brcode') AND (fin_tbl_crjhead.brcode = '$brcode') OR (fin_tbl_areagpr.expansion = 1) AND (fin_tbl_crjhead.brcode = '$brcode') ORDER BY fin_tbl_crjhead.uid)) AND ordate BETWEEN '$date1' AND '$date2' ORDER BY orsource, ornumber";
        $subquery = DB::table('fin_tbl_crjhead as fin_tbl_crjhead_1')
            ->select('fin_tbl_crjhead_1.uid')
            ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
            ->where(function ($query) use ($brcode) {
                $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                    ->orWhere('fin_tbl_crjhead_1.brcode', $brcode);
            })
            ->orWhere(function ($query) use ($brcode) {
                $query->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where('fin_tbl_areagpr.expansion', 1);
            })
            ->orderBy('fin_tbl_crjhead_1.uid')
            ->limit(100);

        $rs = Crjhead::select('uid', 'brcode', 'orsource', 'ornumber', 'ordate', 'contractnumber', 'payee', 'amount', 'posted', 'cash', 'card', 'chk', 'orstatus', 'remarks', 'netvat', 'vat', 'vatincome', 'vatrate', 'origsource', 'areaid')
            ->where('brcode', $brcode)
            ->whereNotIn('uid', $subquery)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->orderBy('ornumber')
            ->get();

        if ($rs->count() <= 0) {
            return [];
        }

        // TODO continue
        //-- Account codes
        $rscoa = CRJSundries::select('acctcode')
            ->leftjoin('fin_tbl_crjhead', 'headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->whereNotIn('acctcode', ['100 200-01', '400 200-01', '200 500-01'])
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($rscoa as $row) {
            $acctcode = $row["acctcode"];
            $acctname = "";
            $rsan = LBCoa::select('acctname')
                ->where('acctcode', $acctcode)
                ->get();
            $acctname = is_null($rsan->fields["acctname"]) ? "" : (trim($rsan->fields["acctname"]));
            $acctname = str_replace("/", "|", $acctname);
            $rsan = null;

            $newcoa[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0);
        }
        // TODO continue
        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);
        $detailpri = 0;
        $detailint = 0;
        $detaildr = 0;
        $detailcr = 0;
        //-- Loop through CRJ Data
        $table_data = [];
        foreach ($rs as $row) {
            $uid = $row["uid"];
            $orsource = $row["orsource"];
            $ornumber = $row["ornumber"];
            $ordate = substr($row["ordate"], 0, 10);
            $contnumber = $row["contractnumber"];
            //$payee = str_replace("`", "'", ucwords(strtolower($row["payee"])));
            $payee = str_replace("`", "'", ucwords((strtolower($row["payee"]))));
            $amount = number_format(round(floatval($row["amount"]), 2), 2);
            $orstatus = trim($row["orstatus"]);

            $coltype = "";
            $principal = "";
            $interest = "";
            $intvat = "";
            $acctcode = "";
            $debit = "";
            $credit = "";
            $sunvat = "";

            $rs1 = CRJHead::where('brcode', $brcode)
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('uid', $uid)
                ->get();
            if ($rs1->RecordCount() > 0) {
                $rs2 = CRJLot::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->where('paytype', '<>', 'reserve')
                    ->get();
                if ($rs2->count() > 0) {
                    foreach ($rs2 as $row2) {
                        $coltype .= $row2["paytype"] . "<br>";
                        if (floatval($row2["principal"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row2["principal"]), 2);
                        if (floatval($row2["interest"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row2["interest"]), 2);
                        if (floatval($row2["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row2["vat"]), 2);

                        $detailpri += round(floatval($row2["principal"]), 2);
                        $detailint += round(floatval($row2["interest"]), 2);

                        $principal .= $p1 . "<br>";
                        $interest .= $p2 . "<br>";
                        $intvat .= $p3 . "<br>";
                    }
                }
                $rs2 = null;

                $rs3 = CRJSundries::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->get();
                if ($rs3->count() > 0) {
                    foreach ($rs3 as $row3) {
                        $dis_acde = trim($row3["acctcode"]);
                        $dis_debit = round(floatval($row3["debit"]), 2);
                        $dis_credit = round(floatval($row3["credit"]), 2);
                        $granddr += $dis_debit;
                        $grandcr += $dis_credit;
                        $detaildr += $dis_debit;
                        $detailcr += $dis_credit;

                        $acctcode .= $row3["acctcode"] . "<br>";
                        if (floatval($row3["debit"]) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row3["debit"]), 2);
                        if (floatval($row3["credit"]) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row3["credit"]), 2);
                        if (floatval($row3["vat"]) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row3["vat"]), 2);

                        $debit .= $p1 . "<br>";
                        $credit .= $p2 . "<br>";
                        $sunvat .= $p3 . "<br>";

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
                $rs3 = null;
            }
            $rs1 = null;

            $crjdata[] = array("brcode" => $brcode, "orsrc" => $orsource, "ordate" => $ordate, "ornum" => $ornumber, "contnum" => $contnumber, "payee" => $payee, "amount" => $amount, "paytype" => $coltype, "principal" => $principal, "interest" => $interest, "acctcode" => $acctcode, "debit" => $debit, "credit" => $credit, "uid" => $uid, "orstatus" => $orstatus, "intvat" => $intvat, "sunvat" => $sunvat);
        }
        $rs = null;
        // TODO continue
        //-- Branch
        $rsbr = DB::table('PIS.dbo.lbbranch')
            ->select('brbloc', 'braddress')
            ->where('brcode', $brcode)
            ->get();
        $brname = trim($rsbr->fields["brloc"]);
        $braddr = trim($rsbr->fields["braddress"]);
        $rsbr = null;

        //-- OR SOURCES
        $orsrcs = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate',  [$date1, $date2])
            ->orderBy('orsource')
            ->distinct()
            ->get();

        $content = [];
        $orig_lot = [];
        foreach ($orsrcs as $rsrow) {
            $dis_source = trim($rsrow["orsource"]);
            $dis_srcname = "";

            $srcname = DB::table('fin_tbl_orsource')
                ->select('sourcename')
                ->where('sourcecode', $dis_source)
                ->get();
            if ($srcname->count() > 0) $dis_srcname = is_null($srcname->fields["sourcename"]) ? "" : strtoupper(trim($srcname->fields["sourcename"]));
            $srcname = null;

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
            $header = [
                "branch_name" => $brname,
                "branch_address" => $braddr,
                "date_from" => date('m/d/Y', strtotime($date1)),
                "date_to" => date('m/d/Y', strtotime($date2)),
                "or_source" => $dis_srcname,
            ];
            $table = [
                'header' => [
                    'OR Date',
                    'OR No.',
                    'Contract No.',
                    'Payee',
                    'Pay For',
                    'Principal',
                    'Interest',
                    '&nbsp;',
                    'Acct Code',
                    'Debit',
                    'Credit',
                    'EVAT',
                ]
            ];

            foreach ($crjdata as $row) {
                if (trim($row["orsrc"]) == $dis_source) {
                    $rowcounter++;
                    $dis_acde = trim($row["acctcode"]);
                    $dis_evat = 0;

                    if (trim($row["orstatus"]) == "CANCELLED") $contnumprint = $row["orstatus"];
                    else $contnumprint = $row["contnum"];

                    $modulo = $rowcounter % 2;
                    if ($modulo == 0) {
                        $content .= "<tr style='background-color:#ddd;'>";
                    } else {
                        $content .= "<tr style='background-color:#fff;'>";
                    }

                    $arr_intvat = explode("<br>", $row["intvat"]);
                    $arr_sunvat = explode("<br>", $row["sunvat"]);
                    foreach ($arr_intvat as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($arr_sunvat as $x1) {
                        $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandevat += round(floatval(str_replace(",", "", $x1)), 2);
                    }

                    if ($dis_evat == 0) $myevat = "-";
                    else $myevat = number_format($dis_evat, 2);

                    $data = [
                        $row["ordate"],
                        $row["ornum"],
                        $contnumprint,
                        $row["payee"],
                        $row["paytype"],
                        $row["principal"],
                        $row["interest"],
                        $row["acctcode"],
                        $row["debit"],
                        $row["credit"],
                        $myevat,
                    ];

                    $table_data[] = $data;

                    $disprin = explode("<br>", $row["principal"]);
                    $disinte = explode("<br>", $row["interest"]);
                    $disdr1 = explode("<br>", $row["debit"]);
                    $discr1 = explode("<br>", $row["credit"]);

                    foreach ($disprin as $x1) {
                        $totalprincipal += round(floatval(str_replace(",", "", $x1)), 2);
                        $detailpri += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disinte as $x1) {
                        $totalinterest += round(floatval(str_replace(",", "", $x1)), 2);
                        $detailint += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disdr1 as $x1) {
                        $detaildr += round(floatval(str_replace(",", "", $x1)), 2);
                        $granddr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($discr1 as $x1) {
                        $detailcr += round(floatval(str_replace(",", "", $x1)), 2);
                        $grandcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                }
            }
            $footer = [
                'principal' => number_format($detailpri, 2),
                'interest' => number_format($detailint, 2),
                'debit' => number_format($detaildr, 2),
                'credit' => number_format($detailcr, 2),
                'evat' => number_format($grandevat, 2),
            ];

            $table['footer'] = $footer;
            $orig_lot['table'] = $table;
            $content['orig_lot'] = $orig_lot;

            // TODO continue
            $grandcr += $totalprincipal + $totalinterest;

            $header = [
                "branch_name" => $brname,
                "branch_address" => $braddr,
                "date_from" => date('m/d/Y', strtotime($date1)),
                "date_to" => date('m/d/Y', strtotime($date2)),
                "book" => $brname,
                "or_source" => $dis_srcname,
                "dis_source" => $dis_source,
            ];

            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }
            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;
            foreach ($crjdata as $suma) {
                if (trim($suma["orsrc"]) == $dis_source) {
                    $disprin = explode("<br>", $suma["principal"]);
                    $disinte = explode("<br>", $suma["interest"]);
                    $disac1 = explode("<br>", $suma["acctcode"]);
                    $disdr1 = explode("<br>", $suma["debit"]);
                    $discr1 = explode("<br>", $suma["credit"]);

                    $disintvat = explode("<br>", $suma["intvat"]);
                    $dissunvat = explode("<br>", $suma["sunvat"]);

                    foreach ($disprin as $x1) {
                        $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disinte as $x1) {
                        $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($disintvat as $x1) {
                        $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    for ($h = 0; $h < count($disac1); $h++) {
                        $suma_acde = trim($disac1[$h]);
                        $suma_dr =  round(floatval(str_replace(",", "", $disdr1[$h])), 2);
                        $suma_cr =  round(floatval(str_replace(",", "", $discr1[$h])), 2);
                        $suma_vat = round(floatval(str_replace(",", "", $dissunvat[$h])), 2);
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
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte;
            }
            $acde = array();
            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }
            array_multisort($acde, SORT_ASC, $newcoa);

            $table = [];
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
                    $data = [
                        $acctcode,
                        $acctname,
                        $pdr,
                        $pcr
                    ];
                    $table['data'][] = $data;
                }
            }

            // TODO continue
            $footer = [
                number_format($sumtotaldr, 2),
                number_format($sumtotalcr, 2),
            ];
            $table['footer'] = $footer;

            if ($mybr != "xxx") {
                //-- Gross profit computation - LOT
                $header1 = "<page_header>
        <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
        <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src='../../images/eglogo.png' width=250 height=70 /></div>
        <br />
        <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$brname</b></div>
        <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$braddr</div>

        <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
        <div style='position:absolute; top:28mm;'>
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
        <tr>
        <td colspan=13><font style='font-size:10px;'><b>ORIGINAL LOTS</b></font></td>
        </tr>
        <tr>
        <td colspan=8><font style='font-size:15px;'><b>GROSS PROFIT COMPUTATION - LOT</b></font></td>
        <td colspan=5 align='right'><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font></td>
        </tr>
        <tr style='background-color:#00f; color:#fff; font-size:11px; font-weight:800; text-align:center;'>
        <td width=40>YEAR</td>
        <td width=62>CASH SALES</td>
        <td width=62>PCF / VAT</td>
        <td width=62>DEV COST</td>
        <td width=62>GROSS PROFIT</td>
        <td width=62>DP</td>
        <td width=62>FP</td>
        <td width=62>MI</td>
        <td width=62>TOTAL</td>
        <td width=40>DISC</td>
        <td width=62>PCF / VAT</td>
        <td width=40>GPR</td>
        <td width=62>GROSS PROFIT</td>
        </tr>
        </table></div>
        </page_header>
        <page_footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
            <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
        </table>
        </page_footer>";

                $content .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
                $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:9px; font-weight:600;'>";

                $sql = "SELECT DISTINCT fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaid, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear FROM fin_tbl_crjlot_detail LEFT OUTER JOIN fin_tbl_crjhead ON fin_tbl_crjlot_detail.headuid = fin_tbl_crjhead.uid WHERE fin_tbl_crjlot_detail.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND (fin_tbl_crjhead.brcode = '$brcode') AND (fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2') ORDER BY fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear";
                $rs = $dbcon->execute($sql);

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
                                $content .= "<tr><td colspan=13><hr /></td></tr>";
                                $content .= "<tr><td width=40><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>";
                                $content .= "<td width=40 align='right'><b>" . number_format($colx1, 2) . "</b></td>";
                                $content .= "<td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>";
                                $content .= "<td width=40>&nbsp;</td><td align='right' width=62><b>" . number_format($col101, 2) . "</b></td></tr>";
                                $content .= "<tr><td colspan=13><br /></td></tr>";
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
                            $content .= "<tr><td colspan=13><br />$areaid - $areaname</td></tr>";
                        }

                        //-- GPR and DevCost
                        $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$contyear";
                        $rsgpr = $dbcon->execute($sql);
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$myprevyear";
                                $rsgpr = $dbcon->execute($sql);
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }

                        //-- Cash
                        $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rstotal = $dbcon->execute($sql);
                        $cash = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                        $rstotal = null;

                        $sql = "SELECT * FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rscount = $dbcon->execute($sql);
                        $cashlot = 0;
                        //-- Number of lot Paid
                        $temp_lotid = "";
                        foreach ($rscount as $rslote) {
                            $dis_lotid = explode("-", $rslote["lotid"]);
                            if (count($dis_lotid) > 3) {
                                $pernolots = 1 + (intval($dis_lotid[3]) - intval($dis_lotid[2]));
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
                                } else {
                                    $cashlot += $pernolots;
                                }
                            } else {
                                $cashlot++;
                            }
                        }
                        $rscount = null;

                        $sql = "SELECT SUM(addlot) As total1, SUM(dedlot) As total2, SUM(newpcf) As total3 FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='cash' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rscount = $dbcon->execute($sql);
                        $cashlot1 = is_null($rscount->fields["total1"]) ? 0 : intval($rscount->fields["total1"]);
                        $cashlot2 = is_null($rscount->fields["total2"]) ? 0 : intval($rscount->fields["total2"]);
                        $cashlot3 = is_null($rscount->fields["total3"]) ? 0 : intval($rscount->fields["total3"]);
                        $rscount = null;

                        //-- Gather PCF amount from SJ
                        /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$date1' AND '$date2')";
                $rssj = $dbcon->execute($sql);
                $cash_pcf = is_null($rssj->fields["tpcf"])?0:round(floatval($rssj->fields["tpcf"]),2);
                $rssj = null;
                         **/

                        $cash_pcf = round($cash * 0.1, 2);
                        /**uncomment, 03-23-2022**/
                        if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                        /**uncomment, 03-23-2022**/
                        $cash_vat = $cash - round($cash / 1.12, 2);
                        $cash_dev = $devcost * ($cashlot + $cashlot1 - $cashlot2);
                        $cash_netofpcfvat = $cash - ($cash_pcf + $cash_vat);
                        $cash_grossprofit = $cash_netofpcfvat - $cash_dev;

                        //-- Discount
                        $discyear1 = 0;
                        $discyear2 = 0;
                        $disc = 0;
                        $sql = "SELECT orsource, ornumber, debit, credit FROM fin_tbl_crjsundries WHERE brcode='$brcode' AND acctcode='502 210' AND orsource='$orsrc' AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rsornya = $dbcon->execute($sql);
                        if ($rsornya->RecordCount() > 0) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $sql = "SELECT areaid, contractyear FROM fin_tbl_crjlot_detail WHERE orsource='$disgrp_orsrc' AND ornumber='$disgrp_ornum'";
                                $rstotalnya = $dbcon->execute($sql);
                                if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                    $disc += $discyear1 - $discyear2;
                                }
                                $rstotalnya = null;
                            }
                        }
                        $rsornya = null;
                        //-- FP
                        $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='fp' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rstotal = $dbcon->execute($sql);
                        $fp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                        $rstotal = null;
                        //-- DP
                        $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='dp' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rstotal = $dbcon->execute($sql);
                        $dp = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                        $rstotal = null;
                        //-- Installment
                        $sql = "SELECT SUM(principal) As total FROM fin_tbl_crjlot_detail WHERE brcode='$brcode' AND orsource='$orsrc' AND areaid='$areaid' AND paytype='installment' AND contractyear=$contyear AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rstotal = $dbcon->execute($sql);
                        $inst = is_null($rstotal->fields["total"]) ? 0 : round(floatval($rstotal->fields["total"]), 2);
                        $rstotal = null;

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
                        $coldisc = $disc == 0 ? "-" : number_format($disc, 2);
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

                            if (count($jv1arrdetails) == 0) {
                                $jv1arrdetails[] = array(
                                    "contyear" => $contyear,
                                    "onlot" => $cash_grossprofit + $inst_grossprofit,
                                    "onplan" => 0,
                                    "onplanplus" => 0
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1arrdetails as &$chk) {
                                    if (trim($chk["contyear"]) == $contyear) {
                                        $jv1gpr = $chk["onlot"] + ($cash_grossprofit + $inst_grossprofit);
                                        $chk["onlot"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1arrdetails[] = array(
                                        "contyear" => $contyear,
                                        "onlot" => $cash_grossprofit + $inst_grossprofit,
                                        "onplan" => 0,
                                        "onplanplus" => 0
                                    );
                                }
                            }


                            $col5 = $dp == 0 ? "-" : number_format($dp, 2);
                            $col6 = $fp == 0 ? "-" : number_format($fp, 2);
                            $col7 = $inst == 0 ? "-" : number_format($inst, 2);

                            if (count($jv3arrdetails) == 0) {
                                $jv3arrdetails[] = array(
                                    "contyear" => $contyear,
                                    "area" => $areaid,
                                    "gpr" => $gpr,
                                    "onlot" => ($cash + $dp + $fp + $inst),
                                    "onplan" => 0,
                                    "onplanplus" => 0,
                                    "onlotdisc" => $disc,
                                    "onplandisc" => 0
                                );
                            } else {
                                $foundjv3 = "no";
                                foreach ($jv3arrdetails as &$chk) {
                                    if (trim($chk["contyear"]) == $contyear) { //if (trim($chk["contyear"])==$contyear && trim($chk["area"])==$areaid) {
                                        $jv3onlot = $chk["onlot"] + ($cash + $dp + $fp + $inst);
                                        $jv3disc = $chk["onlotdisc"] + $disc;
                                        $jv3gpr = ($chk["gpr"] + $gpr) / 2;
                                        $chk["onlot"] = $jv3onlot;
                                        $chk["onlotdisc"] = $jv3disc;
                                        $chk["gpr"] = $jv3gpr;
                                        $foundjv3 = "yes";
                                    }
                                }
                                if ($foundjv3 == "no") {
                                    $jv3arrdetails[] = array(
                                        "contyear" => $contyear,
                                        "area" => $areaid,
                                        "gpr" => $gpr,
                                        "onlot" => ($cash + $dp + $fp + $inst),
                                        "onplan" => 0,
                                        "onlotdisc" => $disc,
                                        "onplandisc" => 0
                                    );
                                }
                            }

                            $content .= "<tr>
                    <td width=40 align='center'>$contyear</td>
                    <td width=62 align='right'>$col1</td>
                    <td width=62 align='right'>$col2</td>
                    <td width=62 align='right'>$col3</td>
                    <td width=62 align='right'>$col4</td>
                    <td width=62 align='right'>$col5</td>
                    <td width=62 align='right'>$col6</td>
                    <td width=62 align='right'>$col7</td>
                    <td width=62 align='right'>$col9a</td>
                    <td width=40 align='right'>$coldisc</td>
                    <td width=62 align='right'>$col8</td>
                    <td width=40 align='right'>$col9</td>
                    <td width=62 align='right'>$col10</td>
                    </tr>";
                        }
                        $header++;
                    }
                }
                $content .= "<tr><td colspan=13><hr /></td></tr>";
                $content .= "<tr><td width=40><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>";
                $content .= "<td width=40 align='right'><b>" . number_format($colx1, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>";
                $content .= "<td width=40>&nbsp;</td><td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td></tr>";
                $content .= "<tr><td colspan=13><br /></td></tr>";
                //-- Grand Total
                $content .= "<tr><td colspan=13><hr /></td></tr>";
                $content .= "<tr><td width=40><b>TOTAL</b></td><td width=62 align='right'><b>" . number_format($gcol11, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol21, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol31, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol41, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol51, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol61, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol71, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol91, 2) . "</b></td>";
                $content .= "<td width=40 align='right'><b>" . number_format($gcolx1, 2) . "</b></td>";
                $content .= "<td width=62 align='right'><b>" . number_format($gcol81, 2) . "</b></td>";
                $content .= "<td width=40>&nbsp;</td><td width=62 align='right'><b>" . number_format($gcol101, 2) . "</b></td></tr>";
                $content .= "<tr><td colspan=13>" . str_repeat("=", 150) . "</td></tr>";
                $content .= "<tr><td colspan=13><br /></td></tr>";
                $content .= "</table></page>";

                $planbody1 = "";
                $planfooter1 = "";

                //-- Gross profit computation - PLAN
                $header1 = "<page_header>
        <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
        <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src='../../images/eglogo.png' width=250 height=70 /></div>
        <br />
        <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$brname</b></div>
        <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$braddr</div>

        <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
        </page_header>
        <page_footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
            <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
        </table>
        </page_footer>";

                $plan_table = "<page backtop='40mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
                $planheader1 = "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
        <tr>
        <td colspan=12><font style='font-size:10px;'><b>ORIGINAL LOTS</b></font></td>
        </tr>
        <tr>
        <td colspan=8><font style='font-size:15px;'><b>GROSS PROFIT COMPUTATION - TRIVANTAGE</b></font></td>
        <td colspan=4 align='right'><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font></td>
        </tr>
        <tr style='background-color:#00f; color:#fff; font-size:12px; font-weight:800; text-align:center;'>
        <td width=40>YEAR</td>
        <td width=62>CASH</td>
        <td width=62>VAT</td>
        <td width=62>COST</td>
        <td width=62>GROSS PROFIT</td>
        <td width=62>DP</td>
        <td width=62>FP</td>
        <td width=62>MI</td>
        <td width=62>TOTAL</td>
        <td width=62>VAT</td>
        <td width=40>GPR</td>
        <td width=62>GROSS PROFIT</td>
        </tr>";

                $ggcol11 = 0;
                $ggcol21 = 0;
                $ggcol31 = 0;
                $ggcol41 = 0;
                $ggcol51 = 0;
                $ggcol61 = 0;
                $ggcol71 = 0;
                $ggcol81 = 0;
                $ggcol91 = 0;
                $ggcol101 = 0;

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
                    $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE' AND nyear=$yr";
                    $rsgpr = $dbcon->execute($sql);
                    if ($rsgpr->RecordCount() > 0) {
                        $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                        $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                    }
                    $rsgpr = null;
                    if ($repyear >= 2017) {
                        if ($contyear == $repyear) {
                            $myprevyear = $yr - 1;
                            $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE' AND nyear=$myprevyear";
                            $rsgpr = $dbcon->execute($sql);
                            if ($rsgpr->RecordCount() > 0) {
                                $gpr_triv = round(floatval($rsgpr->fields["gpr"]), 4);
                                $devcost_triv = round(floatval($rsgpr->fields["devcost"]), 2);
                            }
                            $rsgpr = null;
                        }
                    }
                    //-- Cash
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='cash' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr1 = 0;
                    $totalcr1 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr1 += round(floatval($my1["debit"]), 2);
                        $totalcr1 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- DP
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='dp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr2 = 0;
                    $totalcr2 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr2 += round(floatval($my1["debit"]), 2);
                        $totalcr2 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- FP
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='fp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr3 = 0;
                    $totalcr3 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr3 += round(floatval($my1["debit"]), 2);
                        $totalcr3 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- MI
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-02' AND fin_tbl_crjsundries.remarks='trivantage' AND fin_tbl_crjlot_detail.paytype='installment' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr4 = 0;
                    $totalcr4 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr4 += round(floatval($my1["debit"]), 2);
                        $totalcr4 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;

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

                        //-- Realization
                        if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                        else  $totalgprplan += $inst_profit;
                        //-- Output Tax
                        $totaloutput += $cash_vat + $inst_vat;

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

                        $ggcol11 += ($totalcr1 - $totaldr1);
                        $ggcol21 += $cash_vat;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                        $ggcol51 += ($totalcr2 - $totaldr2);
                        $ggcol61 += ($totalcr3 - $totaldr3);
                        $ggcol71 += ($totalcr4 - $totaldr4);
                        $ggcol81 += $col7a1;
                        $ggcol91 += $inst_vat;
                        $ggcol101 += $inst_profit;
                        $total_vat_plan += $inst_vat;

                        if ($yr >= 1976) {
                            if (count($jv1arrdetails) == 0) {
                                $jv1arrdetails[] = array(
                                    "contyear" => $yr,
                                    "onlot" => 0,
                                    "onplan" => $inst_profit,
                                    "onplanplus" => 0
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1arrdetails as &$chk) {
                                    if (trim($chk["contyear"]) == $yr) {
                                        $jv1gpr = $chk["onplan"] + $inst_profit;
                                        $chk["onplan"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1arrdetails[] = array(
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => $inst_profit,
                                        "onplanplus" => 0
                                    );
                                }
                            }

                            // if(count($jv3arrdetails)==0){
                            //     $jv3arrdetails[] = array(
                            //         "contyear"=>$yr,
                            //         "onlot"=>((($cash + $dp + $fp + $inst) - $disc) * 12 / 112),
                            //         "onplan"=>0,
                            //         "onlotdisc"=>$disc,
                            //         "onplandisc"=>0
                            //     );
                            // } else {
                            //     $foundjv3 = "no";
                            //     foreach ($jv3arrdetails as &$chk) {
                            //         if (trim($chk["contyear"])==$yr) {
                            //             $jv3gpr = $chk["onlot"]+((($cash + $dp + $fp + $inst) - $disc) * 12 / 112);
                            //             $jv3disc = $chk["onlotdisc"]+$disc;
                            //             $chk["onlot"] = $jv3gpr;
                            //             $chk["onlotdisc"] = $jv3disc;
                            //             $foundjv3 = "yes";
                            //         }
                            //     }
                            //     if($foundjv3 == "no"){
                            //         $jv3arrdetails[] = array(
                            //             "contyear"=>$yr,
                            //             "onlot"=>((($cash + $dp + $fp + $inst) - $disc) * 12 / 112),
                            //             "onplan"=>0,
                            //             "onlotdisc"=>$disc,
                            //             "onplandisc"=>0
                            //         );
                            //     }
                            // }

                            $planbody1 .= "<tr>
                    <td width=40 align='center'>$yr</td>
                    <td width=62 align='right'>$col1</td>
                    <td width=62 align='right'>$col2</td>
                    <td width=62 align='right'>$col3</td>
                    <td width=62 align='right'>$col4</td>
                    <td width=62 align='right'>$col5</td>
                    <td width=62 align='right'>$col6</td>
                    <td width=62 align='right'>$col7</td>
                    <td width=62 align='right'>$col7a</td>
                    <td width=62 align='right'>$col8</td>
                    <td width=40 align='right'>$col9</td>
                    <td width=62 align='right'>$col10</td>
                    </tr>";
                        }

                        $disyr = date("Y");
                    }
                }
                $planfooter1 .= "<tr><td colspan=12><hr /></td></tr>
        <tr>
        <td width=40 align='center'><b style='font-size:8px;'>SUB-TOTAL</b></td>
        <td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>
        <td width=40 align='right'>&nbsp;</td>
        <td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td>
        </tr>
        <tr><td colspan=12><br /><hr /></td></tr>
        <tr>
        <td width=40 align='center'><b>TOTAL</b></td>
        <td width=62 align='right'><b>" . number_format($gcol11, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol21, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol31, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol41, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol51, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol61, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol71, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol81, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol91, 2) . "</b></td>
        <td width=40 align='right'>&nbsp;</td>
        <td width=62 align='right'><b>" . number_format($gcol101, 2) . "</b></td>
        </tr>
        <tr><td colspan=12>" . str_repeat("=", 117) . "</td></tr>
        </table><br /><br />";

                if ($planbody1 != "") $content .= $plan_table . $planheader1 . $planbody1 . $planfooter1;

                //-- Plus
                $planheader2 = "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
        <tr>
        <td colspan=12><font style='font-size:10px;'><b>ORIGINAL LOTS</b></font></td>
        </tr>
        <tr>
        <td colspan=8><font style='font-size:15px;'><b>GROSS PROFIT COMPUTATION - TRIVANTAGE PLUS</b></font></td>
        <td colspan=4><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font></td>
        </tr>
        <tr style='background-color:#00f; color:#fff; font-size:12px; font-weight:800; text-align:center;'>
        <td width=40>YEAR</td>
        <td width=62>CASH</td>
        <td width=62>VAT</td>
        <td width=62>COST</td>
        <td width=62>GROSS PROFIT</td>
        <td width=62>DP</td>
        <td width=62>FP</td>
        <td width=62>MI</td>
        <td width=62>TOTAL</td>
        <td width=62>VAT</td>
        <td width=40>GPR</td>
        <td width=62>GROSS PROFIT</td>
        </tr>";

                $planbody2 = "";
                $planfooter2 = "";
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
                    $gpr_plus = 0.5;
                    $devcost_plus = 3000;
                    $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE PLUS' AND nyear=$yr";
                    $rsgpr = $dbcon->execute($sql);
                    if ($rsgpr->RecordCount() > 0) {
                        $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                        $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                    }
                    $rsgpr = null;
                    if ($repyear >= 2017) {
                        if ($contyear == $repyear) {
                            $myprevyear = $yr - 1;
                            $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaname='TRIVANTAGE PLUS' AND nyear=$myprevyear";
                            $rsgpr = $dbcon->execute($sql);
                            if ($rsgpr->RecordCount() > 0) {
                                $gpr_plus = round(floatval($rsgpr->fields["gpr"]), 4);
                                $devcost_plus = round(floatval($rsgpr->fields["devcost"]), 2);
                            }
                            $rsgpr = null;
                        }
                    }
                    //-- Cash
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-03' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks<>'trivantage gold' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='cash' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr1 = 0;
                    $totalcr1 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr1 += round(floatval($my1["debit"]), 2);
                        $totalcr1 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- DP
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-03' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks<>'trivantage gold' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='dp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr2 = 0;
                    $totalcr2 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr2 += round(floatval($my1["debit"]), 2);
                        $totalcr2 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- FP
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-03' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks<>'trivantage gold' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='fp' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr3 = 0;
                    $totalcr3 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr3 += round(floatval($my1["debit"]), 2);
                        $totalcr3 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;
                    //-- MI
                    $sql = "SELECT DISTINCT fin_tbl_crjsundries.uid, debit, credit FROM fin_tbl_crjsundries LEFT JOIN fin_tbl_crjlot_detail ON (fin_tbl_crjsundries.headuid=fin_tbl_crjlot_detail.headuid) LEFT JOIN fin_tbl_crjhead ON (fin_tbl_crjsundries.headuid=fin_tbl_crjhead.uid) WHERE fin_tbl_crjsundries.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND fin_tbl_crjsundries.orsource='$dis_source' AND fin_tbl_crjsundries.contractyear=$yr AND fin_tbl_crjsundries.acctcode='100 200-03' AND fin_tbl_crjsundries.remarks<>'trivantage' AND fin_tbl_crjsundries.remarks<>'trivantage gold' AND fin_tbl_crjsundries.remarks IS NOT NULL AND fin_tbl_crjsundries.remarks<>'' AND fin_tbl_crjlot_detail.paytype='installment' AND fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2' AND (fin_tbl_crjsundries.brcode = '$brcode')";
                    $rstotal = $dbcon->execute($sql);
                    $totaldr4 = 0;
                    $totalcr4 = 0;
                    foreach ($rstotal as $my1) {
                        $totaldr4 += round(floatval($my1["debit"]), 2);
                        $totalcr4 += round(floatval($my1["credit"]), 2);
                    }
                    $rstotal = null;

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

                        //-- Realization
                        if ($cash_profit >= 0) $totalgprplan += $cash_profit + $inst_profit;
                        else  $totalgprplan += $inst_profit;
                        //-- Output Tax
                        $totaloutput += $cash_vat + $inst_vat;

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

                        $ggcol11 += ($totalcr1 - $totaldr1);
                        $ggcol21 += $cash_vat;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                        if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                        $ggcol51 += ($totalcr2 - $totaldr2);
                        $ggcol61 += ($totalcr3 - $totaldr3);
                        $ggcol71 += ($totalcr4 - $totaldr4);
                        $ggcol81 += $col7a1;
                        $ggcol91 += $inst_vat;
                        $ggcol101 += $inst_profit;
                        $total_vat_plan += $inst_vat;

                        if ($yr >= 1976) {

                            if (count($jv1arrdetails) == 0) {
                                $jv1arrdetails[] = array(
                                    "contyear" => $yr,
                                    "onlot" => 0,
                                    "onplan" => 0,
                                    "onplanplus" => $inst_profit
                                );
                            } else {
                                $foundjv1 = "no";
                                foreach ($jv1arrdetails as &$chk) {
                                    if (trim($chk["contyear"]) == $yr) {
                                        $jv1gpr = $chk["onplanplus"] + $inst_profit;
                                        $chk["onplanplus"] = $jv1gpr;
                                        $foundjv1 = "yes";
                                    }
                                }
                                if ($foundjv1 == "no") {
                                    $jv1arrdetails[] = array(
                                        "contyear" => $yr,
                                        "onlot" => 0,
                                        "onplan" => 0,
                                        "onplanplus" => $inst_profit
                                    );
                                }
                            }

                            // if(count($jv3arrdetails)==0){
                            //     $jv3arrdetails[] = array(
                            //         "contyear"=>$yr,
                            //         "onlot"=>((($cash + $dp + $fp + $inst) - $disc) * 12 / 112),
                            //         "onplan"=>0,
                            //         "onlotdisc"=>$disc,
                            //         "onplandisc"=>0
                            //     );
                            // } else {
                            //     $foundjv3 = "no";
                            //     foreach ($jv3arrdetails as &$chk) {
                            //         if (trim($chk["contyear"])==$yr) {
                            //             $jv3gpr = $chk["onlot"]+((($cash + $dp + $fp + $inst) - $disc) * 12 / 112);
                            //             $jv3disc = $chk["onlotdisc"]+$disc;
                            //             $chk["onlot"] = $jv3gpr;
                            //             $chk["onlotdisc"] = $jv3disc;
                            //             $foundjv3 = "yes";
                            //         }
                            //     }
                            //     if($foundjv3 == "no"){
                            //         $jv3arrdetails[] = array(
                            //             "contyear"=>$yr,
                            //             "onlot"=>((($cash + $dp + $fp + $inst) - $disc) * 12 / 112),
                            //             "onplan"=>0,
                            //             "onlotdisc"=>$disc,
                            //             "onplandisc"=>0
                            //         );
                            //     }
                            // }

                            $planbody2 .= "<tr><td width=40>$yr</td>
                    <td width=62 align='right'>$col1</td>
                    <td width=62 align='right'>$col2</td>
                    <td width=62 align='right'>$col3</td>
                    <td width=62 align='right'>$col4</td>
                    <td width=62 align='right'>$col5</td>
                    <td width=62 align='right'>$col6</td>
                    <td width=62 align='right'>$col7</td>
                    <td width=62 align='right'>$col7a</td>
                    <td width=62 align='right'>$col8</td>
                    <td width=40 align='right'>$col9</td>
                    <td width=62 align='right'>$col10</td>
                    </tr>";
                        }
                    }
                }
                $planfooter2 .= "<tr><td colspan=12><hr /></td></tr>
        <tr>
        <td width=40 align='center'><b style='font-size:8px;'>SUB-TOTAL</b></td>
        <td width=62 align='right'><b>" . number_format($col11, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col21, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col31, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col41, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col51, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col61, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col71, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col81, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($col91, 2) . "</b></td>
        <td width=40 align='right'>&nbsp;</td>
        <td width=62 align='right'><b>" . number_format($col101, 2) . "</b></td>
        </tr>
        <tr><td colspan=12><hr /></td></tr>
        <tr>
        <td width=40 align='center'><b>TOTAL</b></td>
        <td width=62 align='right'><b>" . number_format($gcol11, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol21, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol31, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol41, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol51, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol61, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol71, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol81, 2) . "</b></td>
        <td width=62 align='right'><b>" . number_format($gcol91, 2) . "</b></td>
        <td width=40 align='right'>&nbsp;</td>
        <td width=62 align='right'><b>" . number_format($gcol101, 2) . "</b></td>
        </tr>
        <tr><td colspan=12>" . str_repeat("=", 117) . "</td></tr>
        </table>";

                if ($planbody2 != "") {
                    if ($planbody1 == "") $content .= $plan_table . $planheader2 . $planbody2 . $planfooter2;
                    else $content .= $planheader2 . $planbody2 . $planfooter2;
                }

                if ($planbody1 != "" || $planbody2 != "") {
                    $content .= "<table><tr><td colspan=12><hr /></td></tr>
            <tr>
            <td width=40 align='center'><b>PLAN TOTAL</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol11, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol21, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol31, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol41, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol51, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol61, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol71, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol81, 2) . "</b></td>
            <td width=62 align='right'><b>" . number_format($ggcol91, 2) . "</b></td>
            <td width=40 align='right'>&nbsp;</td>
            <td width=62 align='right'><b>" . number_format($ggcol101, 2) . "</b></td>
            </tr>
            <tr><td colspan=12>" . str_repeat("=", 117) . "</td></tr>
            </table>";
                    $content .= "</page>";
                }
                //-- DISCOUNTS
                $mydiscprint = "";
                $header1 = "<page_header>
        <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
        <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
        <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
        <img src='../../images/eglogo.png' width=250 height=70 /></div>
        <br />
        <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$brname</b></div>
        <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$braddr</div>

        <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
        <div style='position:absolute; top:28mm;'>
        <table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
        <tr>
        <td colspan=7><font style='font-size:10px;'><b>ORIGINAL LOTS</b></font></td>
        </tr>
        <tr>
        <td colspan=4><font style='font-size:15px;'><b>GPR - DISCOUNTS</b></font></td>
        <td colspan=3 align='right'><font style='font-size:10px;'><b>OR SOURCE: $dis_srcname [ $dis_source ]</b></font></td>
        </tr>
        <tr style='background-color:#00f; color:#fff; font-size:11px; font-weight:800; text-align:center;'>
        <td width=50>YEAR</td>
        <td width=100>GROSS DISCOUNT</td>
        <td width=100>PCF / VAT</td>
        <td width=100>NET OF PCF/VAT</td>
        <td width=50>GPR</td>
        <td width=100>UNREALIZED GP</td>
        <td width=100>NET DISCOUNT</td>
        </tr>
        </table>
        </div>
        </page_header>
        <page_footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
            <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
        </table>
        </page_footer>";

                $mydiscprint .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
                $mydiscprint .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>";

                $sql = "SELECT DISTINCT fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaid, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear FROM fin_tbl_crjlot_detail LEFT OUTER JOIN fin_tbl_crjhead ON fin_tbl_crjlot_detail.headuid = fin_tbl_crjhead.uid WHERE fin_tbl_crjlot_detail.headuid NOT IN (SELECT DISTINCT headuid FROM fin_tbl_crjlot_detail LEFT JOIN fin_tbl_areagpr ON (fin_tbl_crjlot_detail.areaid=fin_tbl_areagpr.areaid) WHERE fin_tbl_crjlot_detail.brcode='$brcode' AND (fin_tbl_areagpr.bookcode<>'$brcode' OR fin_tbl_areagpr.expansion=1)) AND (fin_tbl_crjhead.brcode = '$brcode') AND (fin_tbl_crjhead.ordate BETWEEN '$date1' AND '$date2') ORDER BY fin_tbl_crjlot_detail.orsource, fin_tbl_crjlot_detail.areaname, fin_tbl_crjlot_detail.contractyear";
                $rs = $dbcon->execute($sql);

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
                                $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                                $mydiscprint .= "<tr><td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                                $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                                $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                                $mydiscprint .= "</tr>";
                                $mydiscprint .= "<tr><td colspan=7><br /></td></tr>";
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
                            $mydiscprint .= "<tr><td colspan=7><br />$areaid - $areaname</td></tr>";
                        }

                        /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                        //-- GPR and DevCost
                        $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$contyear";
                        $rsgpr = $dbcon->execute($sql);
                        if ($rsgpr->RecordCount() > 0) {
                            $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                            $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                        }
                        $rsgpr = null;
                        if ($repyear >= 2017) {
                            if ($contyear == $repyear) {
                                $myprevyear = $contyear - 1;
                                $sql = "SELECT gpr, devcost FROM fin_tbl_areagpr WHERE brcode='$brcode' AND areaid='$areaid' AND nyear=$myprevyear";
                                $rsgpr = $dbcon->execute($sql);
                                if ($rsgpr->RecordCount() > 0) {
                                    $gpr = round(floatval($rsgpr->fields["gpr"]), 4);
                                    $devcost = round(floatval($rsgpr->fields["devcost"]), 2);
                                }
                                $rsgpr = null;
                            }
                        }

                        $discyear1 = 0;
                        $discyear2 = 0;
                        $discyear = 0;
                        $sql = "SELECT orsource, ornumber, debit, credit FROM fin_tbl_crjsundries WHERE brcode='$brcode' AND acctcode='502 210' AND orsource='$orsrc' AND headuid IN (SELECT uid FROM fin_tbl_crjhead WHERE brcode='$brcode' AND orsource='$orsrc' AND ordate BETWEEN '$date1' AND '$date2')";
                        $rsornya = $dbcon->execute($sql);
                        if ($rsornya->RecordCount() > 0) {
                            foreach ($rsornya as $rownya) {
                                $disgrp_orsrc = $rownya["orsource"];
                                $disgrp_ornum = $rownya["ornumber"];
                                $discyear1 = is_null($rownya["debit"]) ? 0 : round(floatval($rownya["debit"]), 2);
                                $discyear2 = is_null($rownya["credit"]) ? 0 : round(floatval($rownya["credit"]), 2);

                                $sql = "SELECT areaid, contractyear FROM fin_tbl_crjlot_detail WHERE orsource='$disgrp_orsrc' AND ornumber='$disgrp_ornum'";
                                $rstotalnya = $dbcon->execute($sql);
                                if (trim($rstotalnya->fields["areaid"]) == trim($areaid) && intval($rstotalnya->fields["contractyear"]) == $contyear) {
                                    $discyear += $discyear1 - $discyear2;
                                }
                                $rstotalnya = null;
                            }
                        }
                        $rsornya = null;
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

                            $mydiscprint .= "<tr>
                    <td width=50 align='center'>$contyear</td>
                    <td width=100 align='right'>$col1</td>
                    <td width=100 align='right'>$col2</td>
                    <td width=100 align='right'>$col3</td>
                    <td width=50 align='right'>$col4</td>
                    <td width=100 align='right'>$col5</td>
                    <td width=100 align='right'>$col6</td>
                    </tr>";

                            $header++;
                        }
                    }
                }
                if ($printba != "no") {
                    $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                    $mydiscprint .= "<tr><td width=50><b style='font-size:8px;'>SUB-TOTAL</b></td><td width=100 align='right'><b>" . number_format($col11, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col21, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col31, 2) . "</b></td>";
                    $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col41, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($col51, 2) . "</b></td>";
                    $mydiscprint .= "</tr>";
                    $mydiscprint .= "<tr><td colspan=7><br /></td></tr>";
                    //-- Grand Total
                    $mydiscprint .= "<tr><td colspan=7><hr /></td></tr>";
                    $mydiscprint .= "<tr><td width=50><b>TOTAL</b></td><td width=100 align='right'><b>" . number_format($gcol11, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol21, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol31, 2) . "</b></td>";
                    $mydiscprint .= "<td width=50 align='right'><b>&nbsp;</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol41, 2) . "</b></td>";
                    $mydiscprint .= "<td width=100 align='right'><b>" . number_format($gcol51, 2) . "</b></td>";
                    $mydiscprint .= "</tr>";
                    $mydiscprint .= "<tr><td colspan=7>" . str_repeat("=", 98) . "</td></tr>";
                    $mydiscprint .= "</table></page>";
                    $content .= $mydiscprint;
                }
            }
        }

        $header1 = "<page_header>
<div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
<div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
<div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
<img src='../../images/eglogo.png' width=250 height=70 /></div>
<br />
<div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$brname</b></div>
<div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$braddr</div>

<div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
</page_header>
<page_footer>
<table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
    <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
    <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
</table>
</page_footer>";

        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $content .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header1";
        }
        //-- JV #1 = Realization of GPR
        $jvno1 = "";
        $sql = "DELETE FROM fin_tbl_crj_jventry WHERE brcode='$brcode' AND bookcode='$brcode' AND expansion=0 AND date1='$date1' AND date2='$date2'";
        $dbcon->execute($sql);
        if ($totalgprlot > 0 || $totalgprplan > 0) {
            $jvno1 = $jvno . "-01";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno1</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>ACCOUNT CODE</td>
    <td width=350>ACCOUNT NAME</td>
    <td width=120>DEBIT</td>
    <td width=120>CREDIT</td>
    </tr>";
        }
        if ($totalgprlot > 0) {
            $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($totalgprlot, 2) . "</td><td>&nbsp;</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $totalgprlot, 0, 0, '$rem')";
            $dbcon->execute($sql);
        }
        if ($totalgprplan > 0) {
            $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($totalgprplan, 2) . "</td><td>&nbsp;</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $totalgprplan, 0, 0, '$rem')";
            $dbcon->execute($sql);
        }
        if ($totalgprlot > 0 || $totalgprplan > 0) {
            if ($totalgprlot > 0) {
                $content .= "<tr><td>400 100-09</td><td>REALIZED GROSS PROFIT - LOT</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprlot, 2) . "</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '400 100-09', 'REALIZED GROSS PROFIT - LOT', 0, $totalgprlot, 0, '$rem')";
                $dbcon->execute($sql);
            }
            if ($totalgprplan > 0) {
                $content .= "<tr><td>400 100-11</td><td>REALIZED GROSS PROFIT - PLAN</td><td>&nbsp;</td><td align='right'>" . number_format($totalgprplan, 2) . "</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '400 100-11', 'REALIZED GROSS PROFIT - PLAN', 0, $totalgprplan, 0, '$rem')";
                $dbcon->execute($sql);
            }
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprplan, 2) . "</b></td><td align='right'><b>" . number_format($totalgprlot + $totalgprplan, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        //-- JV #3 = Adjustment on rebates and discounts
        if ($totaloutput > 0 || $totaldiscount > 0) {
            $jvno1 = $jvno . "-03";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno1</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>ACCOUNT CODE</td>
    <td width=350>ACCOUNT NAME</td>
    <td width=120>DEBIT</td>
    <td width=120>CREDIT</td>
    </tr>";

            $total_ugp_lot = $totaldiscount + $total_vat_disc + $totaloutput - $total_vat_plan;
            $total_ugp_plan = $total_vat_plan;

            if ($total_ugp_lot > 0) {
                $content .= "<tr><td>200 400-01</td><td>UNREALIZED GROSS PROFIT LOT</td><td align='right'>" . number_format($total_ugp_lot, 2) . "</td><td>&nbsp;</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-01', 'UNREALIZED GROSS PROFIT LOT', $total_ugp_lot, 0, 0, '$total_vat_disc')";
                $dbcon->execute($sql);
            }
            if ($total_ugp_plan > 0) {
                $content .= "<tr><td>200 400-02</td><td>UNREALIZED GROSS PROFIT PLAN</td><td align='right'>" . number_format($total_ugp_plan, 2) . "</td><td>&nbsp;</td></tr>";
                $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 400-02', 'UNREALIZED GROSS PROFIT PLAN', $total_ugp_plan, 0, 0, '$total_vat_disc')";
                $dbcon->execute($sql);
            }
        }
        if ($totaldiscount > 0) {
            $content .= "<tr><td>502 210</td><td>REBATES AND DISCOUNTS</td><td>&nbsp;</td><td align='right'>" . number_format($totaldiscount + $total_vat_disc, 2) . "</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '502 210', 'REBATES AND DISCOUNTS', 0, $totaldiscount+$total_vat_disc, 0, '$rem')";
            $dbcon->execute($sql);
        }
        if ($totaloutput > 0) {
            $content .= "<tr><td>200 500-01</td><td>EVAT - OUTPUT TAX</td><td>&nbsp;</td><td align='right'>" . number_format($totaloutput, 2) . "</td></tr>";
            $sql = "INSERT INTO fin_tbl_crj_jventry (brcode, bookcode, date1, date2, jvno, acctcode, acctname, debit, credit, expansion, remarks) VALUES ('$brcode', '$brcode', '$date1', '$date2', '$jvno1', '200 500-01', 'EVAT - OUTPUT TAX', 0, $totaloutput, 0, '$rem')";
            $dbcon->execute($sql);
        }
        if ($totaloutput > 0 || $totaldiscount > 0) {
            $content .= "<tr><td colspan=2>&nbsp;</td><td colspan=2><hr /></td></tr>";
            $content .= "<tr><td colspan=2 align='right'><b>TOTAL</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput, 2) . "</b></td><td align='right'><b>" . number_format($totaldiscount + $total_vat_disc + $totaloutput, 2) . "</b></td></tr>";
            $content .= "</table><br /><br /><br />";
        }
        if ($totalgprlot > 0 || $totalgprplan > 0 || $totaloutput > 0 || $totaldiscount > 0) {
            $content .= "</page>";
        }

        if (count($jv1arrdetails) > 0 || count($jv3arrdetails) > 0) {
            sort($jv1arrdetails);
            sort($jv3arrdetails);
            $header2 = "<page_header>
    <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;'></div>
    <div style='position:absolute; width:252mm; height:7mm; left:16mm; top:0mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:22px;'>&nbsp;&nbsp;&nbsp;<b>CASH RECEIPTS JOURNAL</b></div>
    <div style='position:absolute; width:80mm; height:12mm; left:2mm; top:5mm;'>
    <img src='../../images/eglogo.png' width=250 height=70 /></div>
    <br />
    <div style='position:absolute; width:80mm; height:5mm; left:200mm; top:11mm; font-size:11px;'><b>$brname</b></div>
    <div style='position:absolute; width:60mm; height:5mm; left:200mm; top:14mm; font-size:8px;'>$braddr</div>

    <div style='position:absolute; width:100mm; height:5mm; left:200mm; top:23mm; font-size:12px;'>For the period " . date('m/d/Y', strtotime($date1)) . " to " . date('m/d/Y', strtotime($date2)) . "</div>
    </page_header>
    <page_footer>
    <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
        <tr><td style='text-align: left; width: 50%; font-size:9px;'><b>Run date: " . date('j-F Y h:i a') . "</b></td>
        <td style='text-align: right; width: 50%; font-size:9px;'>Page: [[page_cu]] / [[page_nb]]</td></tr>
    </table>
    </page_footer>";

            $content .= "<page backtop='45mm' backbottom='5mm' backleft='0mm' backright='0mm'>$header2";
            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno-01 UNREALIZED GROSS PROFIT - BREAKDOWN PER YEAR</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>YEAR</td>
    <td width=120>LOT</td>
    <td width=120>PLAN</td>
    <td width=120>PLAN PLUS</td>
    </tr>";

            foreach ($jv1arrdetails as $row) {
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

                $content .= "<tr><td>$xcontyear</td><td align=right>" . number_format($xonlot, 2) . "</td><td align=right>" . number_format($xonplan, 2) . "</td><td align=right>" . number_format($xonplanplus, 2) . "</td></tr>";
            }

            $content .= "<tr><td colspan=4><hr /></td></tr><tr><b><td>TOTAL</td><td align=right>" . number_format($txonlot, 2) . "</td><td align=right>" . number_format($txonplan, 2) . "</td><td align=right>" . number_format($txonplanplus, 2) . "</td></b></tr>";
            $content .= "</table><br /><br /><br />";

            $content .= "<table border=0 cellspacing=0 cellpadding=0 style='font-size:11px; font-weight:600;'>
    <tr><td colspan=4>JV # $jvno-03 UNREALIZED GROSS PROFIT - BREAKDOWN PER YEAR</td></tr>
    <tr style='background-color:#00f; color:#fff; font-size:13px; font-weight:800; text-align:center;'>
    <td width=100>YEAR</td>
    <!-- <td width=100>AREA ID</td> -->
    <td width=120>LOT</td>
    <td width=120>PLAN</td>
    <td width=120>PLAN PLUS</td>
    </tr>";

            $txonlot = $txonplan = 0;

            foreach ($jv3arrdetails as $row) {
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

                //$content .= "<tr><td>$xcontyear</td><td>$xarea</td><td align=right>".number_format($xonlot,2)."</td><td align=right>".number_format($xonplan,2)."</td></tr>";
                $content .= "<tr><td>$xcontyear</td><td align=right>" . number_format($xonlot, 2) . "</td><td align=right>" . number_format($xonplan, 2) . "</td></tr>";
            }
            //$content .= "<tr><td colspan=5><hr /></td></tr><tr><b><td colspan=2>TOTAL</td><td align=right>".number_format($txonlot,2)."</td><td align=right>".number_format($txonplan,2)."</td></b></tr>";
            $content .= "<tr><td colspan=4><hr /></td></tr><tr><b><td>TOTAL</td><td align=right>" . number_format($txonlot, 2) . "</td><td align=right>" . number_format($txonplan, 2) . "</td><td>&nbsp;</td></b></tr>";
            $content .= "</table>";
            $content .= "</page>";
        }

        //-- html2pdf
        ob_get_clean();
        ob_start();
        require_once("../../html2pdf.class.php");
        try {
            //$html2pdf = new HTML2PDF('P','Letter','en');
            $html2pdf = new HTML2PDF('L', 'Letter', 'en');
            $html2pdf->setTestTdInOnePage(false);
            $html2pdf->writeHTML($content, isset($_GET['vuehtml']));
            $html2pdf->Output("crj.pdf");
        } catch (HTML2PDF_exception $e) {
            echo $e;
            exit;
        }
        $fin = null;
    }
}
