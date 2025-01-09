<?php

namespace App\Http\Controllers\Finance\FinancialPosition;

use App\Http\Controllers\Controller;
use App\Models\Finance\Advances;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Finance\Contrec;
use App\Models\Finance\DVHead;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BalanceSheetScheduledCtrl extends Controller
{
    public function getBranchDetails($brcode)
    {
        $branch_details = LBBranch::where('brcode', $brcode)->first();
        $branch_details->BusName = strtoupper(trim($branch_details->BusName));
        return $branch_details;
    }

    public function checkGeneralLedger($brcode, $start_period, &$is_posted, &$draft)
    {
        $is_posted =  TFINGLTrans::select('posted')
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $start_period)
            ->orderBy('id', 'desc')
            ->first();

        if (intval($is_posted->posted) == 0) {
            // TODO: UNCOMMENT THIS
            // Advances::where('brcode', $brcode)
            //     ->whereDate('cutoffdate', $start_period)
            //     ->delete();

            // FinVpSched::where('brcode', $BrCode)
            //     ->where('cutoffdate', $cutoffdate)
            //     ->delete();

            $draft = '(DRAFT ONLY)';
        }
    }

    public function getAccountCodeDetails($disacctcode, &$title, &$schedTitle, &$query)
    {
        $acctcode_length = strlen($disacctcode);

        if ($disacctcode == '100 100') {

            $title = 'CASH ON HAND AND IN BANKS';
            $schedTitle = 'Schedule 1';

            $query = LBCoa::select('acctcode', 'acctname')
                ->where(DB::raw('LEFT(acctcode, 5)'), '100 1')
                ->where(DB::raw('LEFT(acctcode, 8)'), '!=', '100 1000')
                ->where(DB::raw('LEFT(acctcode, 8)'), '!=', '100 1100')
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        } else {


            if ($acctcode_length == 7) {
                $query = LBCoa::select('acctcode', 'acctname')
                    ->where(DB::raw('LEFT(acctcode, 5)'), $disacctcode)
                    ->orderBy('acctcode')
                    ->distinct()
                    ->get();

                // ASSETS ACCTCODE
                if ($disacctcode == '100 100') {
                } else if ($disacctcode == '100 200') {
                    $title = 'CONTRACT RECEIVABLES';
                    $schedTitle = 'Schedule 2';
                } else if ($disacctcode == '100 300') {
                    $title = 'ADVANCES TO OFFICERS AND EMPLOYEES';
                    $schedTitle = 'Schedule 3';
                } else if ($disacctcode == '100 400') {
                    $title = 'MATERIALS AND SUPPLIES INVENTORY';
                    $schedTitle = 'Schedule 4';
                } else if ($disacctcode == '100 500') {
                    $title = 'OTHER CURRENT ASSETS';
                    $schedTitle = 'Schedule 5';
                } else if ($disacctcode == '100 600') {
                    $title = 'LAND AND DEVELOPMENT COSTS';
                    $schedTitle = 'Schedule 6';
                } else if ($disacctcode == '100 700') {
                    $title = 'INVESTMENTS';
                    $schedTitle = 'Schedule 7';
                } else if ($disacctcode == '100 800') {
                    $title = 'PROPERTY AND EQUIPMENT';
                    $schedTitle = 'Schedule 8';
                } else if ($disacctcode == '100 900') {
                    $title = 'ADVANCES TO HO/BRANCHES';
                    $schedTitle = 'Schedule 9';
                }

                // LIABILITIES ACCTCODE
                if ($disacctcode == '200 100') {
                    $title = 'VOUCHERS PAYABLE';
                    $schedTitle = 'Schedule 12';
                } else if ($disacctcode == '200 300') {
                    $title = 'DUE TO ETERNAL PLANS INC. - TRIVANTAGE';
                    $schedTitle = 'Schedule 13';
                } else if ($disacctcode == '200 400') {
                    $title = 'UNREALIZED GROSS PROFIT';
                    $schedTitle = 'Schedule 14';
                } else if ($disacctcode == '200 500') {
                    $title = 'TAXES PAYABLE';
                    $schedTitle = 'Schedule 15';
                } else if ($disacctcode == '200 600') {
                    $title = 'OTHER CURRENT LIABILITIES';
                    $schedTitle = 'Schedule 16';
                }
            } else {
                $query = LBCoa::select('acctcode', 'acctname')
                    ->where(DB::raw('LEFT(acctcode, 8)'), $disacctcode)
                    ->orderBy('acctcode')
                    ->distinct()
                    ->get();

                // ASSETS ACCTCODE
                if ($disacctcode == '100 1000') {
                    $title = 'ADVANCES TO AFFILIATED COMPANIES';
                    $schedTitle = 'Schedule 10';
                }
                if ($disacctcode == '100 1100') {
                    $title = 'OTHER NON CURRENT ASSETS';
                    $schedTitle = 'Schedule 11';
                }

                // LIABILITIES ACCTCODE
                if ($disacctcode == '200 1000') {
                    $title = 'ADVANCES FROM HO/BRANCHES';
                    $schedTitle = 'Schedule 17';
                }
                if ($disacctcode == '200 1100') {
                    $title = 'ADVANCES FROM AFFILIATED COMPANIES';
                    $schedTitle = 'Schedule 18';
                }
                if ($disacctcode == '200 1500') {
                    $title = 'RESERVE FOR DEVELOPMENT COST';
                    $schedTitle = 'Schedule 19';
                    $query = "SELECT distinct(acctcode) as acctcode, acctname FROM lbCoA WHERE left(acctcode,8)='200 1500' ORDER BY acctcode";
                }
                if ($disacctcode == '200 1600') {
                    $title = 'OTHER NON CURRENT LIABILITIES';
                    $schedTitle = 'Schedule 20';
                }
            }
        }
    }

    public function generateBalanceSheetSchedule($brcode, $start_period, $end_period, $disacctcode)
    {
        $currentmonth = date('m', strtotime($start_period));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($end_period)));
        $nextcutoffend = date('Y-m-d', strtotime('+1 month', strtotime($end_period)));
        $nextcutoffenddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffend)));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $nextyear = date('Y-m-d', strtotime('+1 year', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $comparativedate2 = date('Y-m-d', strtotime('+1 month', strtotime($comparativedate)));
        $comparativeenddate2 = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate2)));
        $date_print1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_print2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $is_posted = null;
        $draft = "";
        $disbody = "";
        $coaarray =
            $contrecarray =
            $gatherarray =
            $disarray =
            $disarray1 =
            $disarray2 =
            $disarray3 = array();

        $branch_details = $this->getBranchDetails($brcode);
        $this->checkGeneralLedger($brcode, $start_period, $is_posted, $draft);

        if (empty($is_posted)) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        $query = array();
        $title = $schedTitle =  "";

        $this->getAccountCodeDetails($disacctcode, $title, $schedTitle, $query);

        if (empty($query)) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        foreach ($query as $data) {
            $xacctcode = trim($data['acctcode']);
            $subcode = trim(substr($xacctcode, 0, 10));
            $xacctname = trim($data['acctname']);

            array_push($coaarray, [
                "subcode" => $subcode,
                "acctcode" => $xacctcode,
                "acctname" => $xacctname
            ]);
        }
    }

    public function computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1)
    {
        $next_cutoff = tFin_Gl::select(DB::raw('SUM(debit - credit) as total_bal'))
            ->where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->where('cutoffdate', $end_period)
            ->first();

        $comparative = tFin_Gl::select(DB::raw('SUM(debit - credit) as total_bal'))
            ->where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->where('cutoffdate', $comparativedate)
            ->first();

        $mtotal = empty($next_cutoff) ? 0 : floatval($next_cutoff->total_bal);
        $mtotal1 = empty($comparative) ? 0 : floatval($comparative->total_bal);
    }

    public function computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, &$mtotal, &$mtotal1, &$mtotal2)
    {
        $current_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
            ->where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->whereIn('jvnumber', $jvnumcurrent)
            ->first();

        $prev_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
            ->where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->whereIn('jvnumber', $jvnumprevious)
            ->first();

        $jvtotal1 = empty($current_jv) ? 0 : floatval($current_jv->total_bal);
        $jvtotal2 = empty($prev_jv) ? 0 : floatval($prev_jv->total_bal);

        $mtotal -= $jvtotal1;
        $mtotal1 -= $jvtotal2;
    }

    // 100 100
    public function cashOnHandInBank($brcode, $end_period, $comparativedate, $coaarray, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $val) {
            $acctcode = trim($val['acctcode']);
            $subcode = trim($val['subcode']);
            $acctname = trim($val['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);
            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }
            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                if ($subcode == '100 100-01' || $acctcode == '100 100' || $acctcode == '100 100-02-54') {
                    array_push($disarray1, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                }
            } else {
                if (strpos($acctname, 'CA') !== false) {
                    array_push($disarray3, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                } else {
                    array_push($disarray2, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                }
            }
        }
    }

    // 100 200
    public function contractReceivables($brcode, $start_period, $end_period)
    {
        $acctname = '';
        $disarray = array();

        $get_contrec = $Contrec = Contrec::select(
            'areaid',
            'areaname',
            'contyr',
            'v_current',
            'non_current',
            DB::raw('(cn_lot) AS tlot'),
            DB::raw('(cn_plan + cn_plan_plus + cn_gold + cn_epi) AS tplan')
        )
            ->where('brcode', $brcode)
            ->where('cutoffdate', $start_period)
            ->get();

        foreach ($get_contrec as $row) {

            $areaid = trim($row->areaid);
            $areaname = trim($row->areaname);
            $yr = trim($row->contyr);
            $mtotal = floatval($row->v_current);
            $mtotal1 = floatval($row->non_current);
            $tlot = floatval($row->tlot);
            $tplan = floatval($row->tplan);

            if ($tplan < 0) {
                // ADJUST CALCULATION OR HANDLE ACCORDINGLY
                $mtotal1 += floatval((($tlot + $tplan) - $mtotal1) - $mtotal);
            } else {
                // PROCEED WITH THE REGULAR CALCULATION
                $mtotal1 += floatval((($tlot + $tplan) - $mtotal1) - $mtotal);
            }
            $mtotal2 = $mtotal + $mtotal1;

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["areaid" => $areaid, "areaname" => $areaname, "contyr" => $yr, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 300
    public function advancesToOfficersAndEmployees($brcode, $start_period, $end_period, $previousyear)
    {
        $emparray = [];
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-01")));

        $advances = Advances::leftJoin('tAdvLedgerbody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerbody.myuid')
            ->where('tAdvLedgerHead.brcode', $brcode)
            ->where('tAdvLedgerHead.cutoffdate', $end_period)
            ->where('tAdvLedgerHead.posted', 0)
            ->orderBy('tAdvLedgerHead.uid', 'desc')
            ->first();

        if (empty($advances)) {
            // TODO: UNCOMMENT THIS
            // Advances::where('brcode', $brcode)
            //     ->whereDate('cutoffdate', $start_period)
            //     ->delete();
        }

        $is_posted = AdvancesLedgerHead::leftJoin('tAdvLedgerbody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerbody.myuid')
            ->where('tAdvLedgerHead.brcode', $brcode)
            ->where('tAdvLedgerHead.cutoffdate', $end_period)
            ->where('tAdvLedgerHead.posted', 1)
            ->orderBy('tAdvLedgerHead.uid', 'desc')
            ->first();

        if (!$is_posted) {
            return response()->json(['message' => 'Current Record Empty! Please check bank recon working paper...', 'data' => null], 404);
        }

        $advances_ledger = AdvancesLedgerHead::select(
            DB::raw('DISTINCT(tAdvLedgerHead.empid) as empid'),
            'tAdvLedgerHead.tin',
            'tAdvLedgerNameList.disname'
        )
            ->join('tAdvLedgerNameList', function ($join) {
                $join->on('tAdvLedgerHead.empid', '=', 'tAdvLedgerNameList.empid')
                    ->on('tAdvLedgerHead.tin', '=', 'tAdvLedgerNameList.tin');
            })
            ->where('tAdvLedgerHead.BrCode', $brcode)
            ->whereDate('refdate', '<=', $end_period)
            ->orderBy('disname')
            ->get();

        if (count($advances_ledger) > 0) {
            // GET EMPLOYEE
            foreach ($advances_ledger as $data) {
                $arrempid = trim($data->empid);
                $arrtin = trim($data->tin);
                $arrempname = trim(strtoupper(($data->disname)));

                array_push($emparray, ["empid" => $arrempid, "tin" => $arrtin, "empname" => $arrempname]);
            }

            // GET DETAILS
            foreach ($emparray as $row) {
                $empid = $row['empid'];
                $tin = $row['tin'];
                $empname = trim($row['empname']);

                if ($empid != '') {
                    // CURRENT MONTH
                    $mtotal = $xbegbal = $xdvamount = $xoramount = $xjvamount = 0;
                    $tempuid = '';

                    $ledger_details = AdvancesLedgerHead::select(
                        'tAdvLedgerHead.uid',
                        'refdate',
                        'refno',
                        'particulars'
                    )
                        ->join('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                        ->where('tAdvLedgerHead.brcode', $brcode)
                        ->where('tAdvLedgerHead.empid', $empid)
                        ->whereDate('refdate', '<=', $end_period)
                        ->whereDate('cutoffdate', $end_period)
                        ->where('acctcode', '100 300')
                        ->where('posted', '<=', 1)
                        ->orderBy('refdate')
                        ->get();

                    if ($ledger_details) {

                        foreach ($ledger_details as $row) {
                            $uid = $row->uid;
                            $refno = trim($row->refno);
                            $particulars = trim($row->particulars);

                            $get_begbal = AdvancesLedgerBody::where('myuid', $uid)
                                ->where('begbal', '<>', 0)
                                ->whereDate('cutoffdate', $end_period)
                                ->orderBy('uid', 'desc')
                                ->first();
                            $xbegbal = empty($get_begbal) ? 0 : floatval($get_begbal->begbal);

                            $dv_amount = AdvancesLedgerHead::join('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                ->where('tAdvLedgerBody.myuid', $uid)
                                ->where('tAdvLedgerBody.refnos', 'LIKE', 'DV#%')
                                ->whereDate('tAdvLedgerBody.cutoffdate', $end_period)
                                ->selectRaw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as dvamount')
                                ->first();
                            $xdvamount = empty($dv_amount) ? 0 : floatval($dv_amount->dvamount);

                            $or_amount = AdvancesLedgerBody::join('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                ->where('tAdvLedgerBody.myuid', $uid)
                                ->where('tAdvLedgerBody.refnos', 'LIKE', 'OR#%')
                                ->whereDate('tAdvLedgerBody.cutoffdate', $end_period)
                                ->selectRaw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as oramount')
                                ->first();
                            $xoramount = empty($or_amount) ? 0 : floatval($or_amount->oramount);

                            $jv_amount = AdvancesLedgerBody::join('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                ->where('tAdvLedgerBody.myuid', $uid)
                                ->where('tAdvLedgerBody.refnos', 'LIKE', 'JV#%')
                                ->whereDate('tAdvLedgerBody.cutoffdate', $end_period)
                                ->selectRaw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as jvamount')
                                ->first();
                            $xjvamount = empty($jv_amount) ? 0 : floatval($jv_amount->jvamount);

                            $mtotal = floatval($xbegbal + $xdvamount + $xoramount + $xjvamount);

                            if ($tempuid != $uid && $mtotal != 0) {
                                Advances::create([
                                    'myuid' => $uid,
                                    'brcode' => $brcode,
                                    'empid' => $empid,
                                    'empname' => $empname,
                                    'refno' => $refno,
                                    'particulars' => $particulars,
                                    'current_month' => $mtotal,
                                    'comparative' => 0,
                                    'cutoffdate' => $start_period
                                ]);
                            }

                            $tempuid = $uid;
                        }
                    }

                    // COMPARATIVE
                    $mtotal1 = $ybegbal = $ydvamount = $yoramount = $yjvamount = 0;
                    $tempuid = '';

                    $advances = Advances::select('myuid', 'brcode', 'refno', 'particulars', 'current_month', 'comparative')
                        ->where('brcode', $brcode)
                        ->where('empid', $empid)
                        ->where('cutoffdate', $comparative)
                        ->orderBy('myuid')
                        ->get();

                    if (count($advances) > 0) {
                        foreach ($advances as $row) {

                            $myuid = $row->myuid;
                            $refno = trim($row->refno);
                            $particulars = trim($row->particulars);
                            $mtotal1 = floatval($row->current_month);

                            if ($tempuid != $myuid && $mtotal1 != 0) {
                                $advances_uid = Advances::where('brcode', $brcode)
                                    ->where('empid', $empid)
                                    ->where('refno', $refno)
                                    ->where('cutoffdate', $start_period)
                                    ->where('myuid', $myuid)
                                    ->first();

                                if ($advances_uid) {
                                    Advances::where('uid', $advances_uid->uid)
                                        ->update(['comparative' => $mtotal1]);
                                } else {
                                    Advances::create([
                                        'myuid' => $myuid,
                                        'brcode' => $brcode,
                                        'empid' => $empid,
                                        'empname' => $empname,
                                        'refno' => $refno,
                                        'particulars' => $particulars,
                                        'current_month' => 0,
                                        'comparative' => $mtotal1,
                                        'cutoffdate' => $start_period
                                    ]);
                                }
                            }

                            $tempuid = $myuid;
                        }
                    }
                }
            }
        }

        $advances_details = Advances::select(
            'empname',
            'particulars',
            DB::raw('SUM(current_month) AS total'),
            DB::raw('SUM(comparative) AS total1'),
            'myuid'
        )
            ->where('brcode', $brcode)
            ->where('cutoffdate', $start_period)
            ->groupBy('empname', 'particulars', 'myuid')
            ->orderBy('empname')
            ->get();

        if ($advances_details) {
            foreach ($advances_details as $row) {
                $empname = trim($row->empname);
                $particulars = trim($row->particulars);
                $total = floatval($row->total);
                $total1 = floatval($row->total1);

                $total2 = floatval($total - $total1);

                array_push($disarray, ["empname" => $empname, "particulars" => $particulars, "total" => $total, "total1" => $total1, "total2" => $total2]);
            }
        }
    }

    // 100 400 SAME
    public function materialsAndSuppliesInventory($coaarray, $brcode, $start_period, $end_period, $comparativedate, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row) {
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 500
    public function otherCurrentAsset($coaarray, $brcode, $comparativedate, $nextcutoffdate, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']); // 100 500-13 LOT INVENTORIES NOT INCLUDED
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $next_cutoff = tFin_Gl::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('acctcode', '!=', '100 500-13')
                ->where('cutoffdate', $nextcutoffdate)
                ->selectRaw('SUM(debit - credit) as total_bal')
                ->first();

            $comparative = tFin_Gl::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('acctcode', '!=', '100 500-13')
                ->where('cutoffdate', $comparativedate)
                ->selectRaw('SUM(debit - credit) as total_bal')
                ->first();

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 600 SAME
    public function landAndDevelopmentCost($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {

        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 700 SAME
    public function investment($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 800
    public function propertyEquipment($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 900
    public function advancesToHOAndBranches($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $previousyear, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            if (($brcode == "011" || $brcode == "004")) {
                $jvlocal = $previousyear . '-12-204';

                $jvdv_sum = tJvDvBody::where('brcode', $brcode)
                    ->where('acctcode', $acctcode)
                    ->where('jvnumber', $jvlocal)
                    ->selectRaw('SUM(credit - debit) as total_comm')
                    ->first();

                $deductfromtotal = ($jvdv_sum) ? 0 : floatval($jvdv_sum->total_comm);
                $mtotal1 -= $deductfromtotal;
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 1000 SAME
    public function advancesToAffiliateCompanies($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 1100 SAME
    public function otherNonCurrentAsset($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }


    // LIABILITIES
    // 200 100
    public function vouchersPayable($brcode, $start_period, $end_period)
    {
        $vp_sched = FinVpSched::select(DB::raw('dvdate, dvnumber, payee, sum(current_month) as total, sum(comparative) as total1'))
            ->where('brcode', $brcode)
            ->where('cutoffdate', $start_period)
            ->groupBy('dvdate', 'dvnumber', 'payee')
            ->orderBy('dvnumber')
            ->get();

        if (count($vp_sched) > 0) {
            foreach ($vp_sched as $data) {
                $dvnumber = trim($data->dvnumber);
                $dvdate = date('Y-m-d', strtotime($data->dvdate));
                $payee = trim($data->payee);
                $credit1 = floatval($data->total);
                $credit2 = floatval($data->total1);

                array_push($disarray, [
                    "dvnumber" => $dvnumber,
                    "dvdate" => $dvdate,
                    "payee" => $payee,
                    "credit1" => $credit1,
                    "credit2" => $credit2
                ]);
            }
        } else {
            // pending DV for check preparation (yung iba nakakalimutang itag kung canceled ang DV or yung CHECK
            $dvhead = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee', 'credit', 'jvnumber', 'posted')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })
                ->where('tDvHead.brcode', $brcode)
                ->where('dvdate', '<=', $end_period)
                ->where('acctcode', '200 100')
                ->where('cancelled', 0)
                ->whereNotIn('tDvHead.dvnumber', function ($query) use ($brcode) {
                    $query->select('dvnumber')
                        ->from('tDvChkData')
                        ->where('brcode', $brcode)
                        ->where('checkstatus', '<', 4);
                })
                ->orderBy('payee')
                ->get();

            if (count($dvhead) > 0) {
                foreach ($dvhead as $data) {
                    $dvnumber = trim($data->dvnumber);
                    $dvdate = date('Y-m-d', strtotime($data->dvdate));
                    $payee = trim($data->payee);
                    $credit = floatval($data->credit);
                    $jvnumber = trim($data->jvnumber);
                    $posted = intval($data->posted);

                    if ($posted > 0 && $jvnumber != "") {
                        $query = tJvDvHead::select('dvnumber')
                            ->where('brcode', $brcode)
                            ->where('bookdate', '>', $end_period)
                            ->where('jvnumber', $jvnumber)
                            ->limit(1) // Retrieves only the first record
                            ->first();

                        if ($query) {
                            array_push($gatherarray, [
                                "dvnumber" => $dvnumber,
                                "dvdate" => $dvdate,
                                "payee" => $payee,
                                "credit1" => $credit,
                                "credit2" => ""
                            ]);
                        }
                    }
                    if ($posted == 0 && $jvnumber == "") {
                        array_push($gatherarray, [
                            "dvnumber" => $dvnumber,
                            "dvdate" => $dvdate,
                            "payee" => $payee,
                            "credit1" => $credit,
                            "credit2" => ""
                        ]);
                    }
                }
            }
            // printed checks for selected month and year
            $dvhead = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee', 'credit')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })
                ->where('tDvHead.brcode', $brcode)
                ->whereBetween('dvdate', [$start_period, $end_period])
                ->where('acctcode', '200 100')
                ->where('cancelled', 0)
                ->whereIn('tDvHead.dvnumber', function ($query) use ($brcode) {
                    $query->select('dvnumber')
                        ->from('tDvChkData')
                        ->where('brcode', $brcode);
                })
                ->orderBy('payee')
                ->distinct()
                ->get();

            if ($dvhead) {
                foreach ($dvhead as $data) {
                    $dvnumber = trim($data->dvnumber);
                    $dvdate = date('Y-m-d', strtotime($data->dvdate));
                    $payee = trim($data->payee);
                    $credit = floatval($data->credit);

                    $checkamount = DVCheckData::select(DB::raw('SUM(checkamount) as chk_amt'))
                        ->where('brcode', $brcode)
                        ->where('dvnumber', $dvnumber)
                        ->where('checkstatus', '<=', 2)
                        ->first();
                    $chk_amt = ($checkamount) ? '0.00' : floatval($checkamount->chk_amt);

                    $cancel_amt = DVCheckData::select(DB::raw('SUM(cancel_amt) as chk_amt'))
                        ->where('brcode', $brcode)
                        ->where('dvnumber', $dvnumber)
                        ->where('checkstatus', '=', 4)
                        ->first();
                    $cancel_amt = ($cancel_amt) ? '0.00' : floatval($cancel_amt->cancel_amt);

                    $post_amt = DVCheckData::select(DB::raw('SUM(cancel_amt) as chk_amt'))
                        ->where('brcode', $brcode)
                        ->where('dvnumber', $dvnumber)
                        ->where('checkdate', '>', $end_period)
                        ->where('checkstatus', '<=', 2)
                        ->first();
                    $post_amt = ($post_amt) ? '0.00' : floatval($post_amt->post_amt);

                    $chk_amt -= $post_amt;

                    $later_cancel_amt = DVCheckData::select(DB::raw('SUM(cancel_amt) as chk_amt'))
                        ->where('brcode', $brcode)
                        ->where('dvnumber', $dvnumber)
                        ->where('checkdate', '>', $end_period)
                        ->where('checkstatus', '<=', 2)
                        ->first();
                    $cancel_amt -= ($later_cancel_amt->EOF) ? '0.00' : floatval($later_cancel_amt->later_cancel_amt);

                    if ($chk_amt > 0) {
                        $credit -= floatval($chk_amt - $cancel_amt);
                    } else {
                        $credit -= $cancel_amt;
                    }

                    if ($credit > 0) {
                        array($gatherarray, [
                            "dvnumber" => $dvnumber,
                            "dvdate" => $dvdate,
                            "payee" => $payee,
                            "credit1" => $credit,
                            "credit2" => ""
                        ]);
                    }
                }

                // Previous DV (Post dated checks)
                $prev_dv = DVCheckData::select('dvnumber as dvno')  // Alias for 'dvnumber' as 'dvno'
                    ->where('brcode', $brcode)
                    ->where('checkdate', '>', $end_period)
                    ->where('checkstatus', '<=', 2)
                    ->orderBy('dvnumber')
                    ->distinct()
                    ->get();

                if ($prev_dv) {
                    foreach ($prev_dv as $data) {
                        $dvnumber = trim($data->dvno);

                        $dvhead = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee')
                            ->leftJoin('tDvBody', function ($join) {
                                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                            })
                            ->where('tDvHead.brcode', $brcode)
                            ->where('acctcode', '200 100')
                            ->where('tDvHead.dvnumber', $dvnumber)
                            ->where('dvdate', '<', $start_period)
                            ->orderBy('payee')
                            ->first();

                        if ($dvhead) {
                            $dvdate = date('Y-m-d', strtotime($dvhead->dvdate));
                            $payee = trim($dvhead->payee);

                            $check_amount = DVCheckData::select(DB::raw('SUM(checkamount) as chk_amt'))
                                ->where('brcode', $brcode)
                                ->where('dvnumber', $dvnumber)
                                ->where('checkdate', '>', $end_period)
                                ->where('checkstatus', '<=', 2)
                                ->first();
                            $credit = empty($check_amount) ? 0 : floatval($check_amount->chk_amt);

                            if ($credit > 0) {
                                array_push($gatherarray, [
                                    "dvnumber" => $dvnumber,
                                    "dvdate" => $dvdate,
                                    "payee" => $payee,
                                    "credit1" => $credit,
                                    "credit2" => ""
                                ]);
                            }
                        }
                    }
                }

                // COMPARATIVE VP

            }
        }
    }
    // 200 300
    public function dueToEternalPlansTrivantage($brcode, $start_period) {}
    // 200 400
    public function unrealizedGrossProfit($brcode, $start_period) {}
    // 200 500
    public function taxesPayable($brcode, $start_period) {}
    // 200 600
    public function otherCurrentLiabilities($brcode, $start_period) {}
    // 200 1000
    public function advancesToHOAndBranches1($brcode)
    {
        $acctcode = $jvlocal = null;

        $jvdv_sum = tJvDvBody::where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->where('jvnumber', $jvlocal)
            ->selectRaw('SUM(credit - debit) as total_comm')
            ->first();
    }

    // 200 1100
    public function advancesToAffiliateCompanies1($brcode) {}
}
