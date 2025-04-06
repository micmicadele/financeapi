<?php

namespace App\Http\Controllers\Finance\FinancialPosition;

use App\Http\Controllers\Controller;
use App\Models\Finance\Advances;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Finance\areaGPR;
use App\Models\Finance\Contrec;
use App\Models\Finance\DVHead;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BalanceSheetScheduledCtrl1 extends Controller
{
    public function generateBalanceSheetSchedule($brcode, $cutoff, $disacctcode)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $start_period = date('Y-m-1', strtotime($cutoff));
        $end_period = date('Y-m-t', strtotime($cutoff));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_print1 = strtoupper(date('F Y', strtotime($end_period)));
        $date_print2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-201', '" . $currentyear . "-12-202', '" . $currentyear . "-12-203', '" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";

        $is_posted = null;
        $query = array();
        $draft = "";
        $title = $schedTitle =  "";
        $coaarray =
            $disarray =
            $disarray1 =
            $disarray2 =
            $disarray3 = array();

        $date_details = [
            'start_period' => $start_period,
            'end_period' => $end_period,
            'nextcutoffdate' => $nextcutoffdate,
            'prev_year' => $previousyear,
            'comparative' => $comparative,
            'comparativedate' => $comparativedate,
            'comparativeenddate' => $comparativeenddate,
            'jvnumcurrent' => $jvnumcurrent,
            'jvnumprevious' => $jvnumprevious,
        ];

        $branch_details = $this->getBranchDetails($brcode);

        // CHECK GENERAL LEDGER IF POSTED
        $this->checkGeneralLedger($brcode, $start_period, $is_posted, $draft);

        if (empty($is_posted)) {
            return response()->json(['message' => 'Transactions must first be posted to GL! Redirecting, please wait...', 'data' => null], 404);
        }

        // CHECK ACCOUNT CODE IF EXIST
        $this->getAccountCodeDetails($disacctcode, $title, $schedTitle, $query);

        if (empty($query)) {
            return response()->json(['message' => 'Invalid Account Code.', 'data' => null], 404);
        }

        $header  = [
            'title' => 'STATEMENT OF FINANCIAL POSITION SCHEDULE - ' . $title . ' ' . $draft,
            'date_print1' => $date_print1,
            'date_print2' => $date_print2,
            'covered_period' => $date_print1 . ' to ' . $date_print2,
            'branch_details' => $branch_details['BrLoc'],
            'comparativeenddate' => $comparativeenddate,
            'period_covered' => $date_print1 . ' - ' . $date_print2,
            'pdf_name' => 'STATEMENT OF FINANCIAL POSITION SCHEDULE - ' . $title . ' ' . $draft,
            'print_name' => 'FINANCIAL POSITION',
            'schedTitle' => $schedTitle,
            'draft' => $draft,
        ];

        foreach ($query as $data) {
            $xacctcode = trim($data['acctcode']);
            $subcode = trim(substr($xacctcode, 0, 10));
            $xacctname = trim($data['acctname']);

            array_push($coaarray, ["subcode" => $subcode, "acctcode" => $xacctcode, "acctname" => $xacctname]);
        }

        switch ($disacctcode) {
            case "100 100":
                $this->cashOnHandInBank($brcode, $date_details,  $coaarray, $disarray1, $disarray2, $disarray3);
                break;
            case "100 200":
                $this->contractReceivables($brcode, $date_details, $disarray);
                break;
            case "100 300":
                $this->advancesToOfficersAndEmployees($brcode, $date_details, $disarray);
                break;
            case "100 500":
                $this->otherCurrentAsset($brcode, $date_details, $coaarray, $disarray);
                break;
            case "100 900":
                $this->advancesToHOAndBranches($brcode, $date_details, $coaarray, $disarray);
                break;
            case "200 100":
                $this->vouchersPayable($brcode, $date_details, $disarray);
                break;
            case "200 400":
                $this->unrealizedGrossProfit($brcode, $date_details, $disarray);
                break;
            case "200 1000":
                $this->advancesToHOAndBranches1($brcode, $date_details, $coaarray, $disarray);
                break;
            default:
                // 100 400 || 100 600 || 100 700 || 100 800 || 100 1000 || 100 1100
                // 200 300 || 200 500 || 200 600 || 200 1100
                $this->similarProcess($brcode, $date_details, $coaarray, $disarray);
                break;
        }

        // return [
        //     'header' => $header,
        //     'acctcode' => $disacctcode,
        //     'disarray' => $disarray,
        //     'disarray1' => $disarray1,
        //     'disarray2' => $disarray2,
        //     'disarray3' => $disarray3
        // ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.FinancialStatement.FinancialPosition.balsheet-schedule',
            ['header' => $header, 'disacctcode' => $disacctcode, 'disarray' => $disarray, 'disarray1' => $disarray1, 'disarray2' => $disarray2, 'disarray3' => $disarray3]
        )->setPaper('letter', 'portrait');

        // TODO: CHANGE DATE
        return $pdf->stream('forwarded-balance_' . date('Y-m-d') . ".pdf");
    }


    public function getBranchDetails($brcode)
    {
        $branch_details = LBBranch::where('brcode', $brcode)->first();
        $branch_details->BusName = strtoupper(trim($branch_details->BusName));
        return $branch_details;
    }

    public function checkGeneralLedger($brcode, $start_period, &$is_posted, &$draft)
    {
        $is_posted =  TFINGLTrans::select('posted')
            ->whereDate('cutoffdate', $start_period)
            ->where('brcode', $brcode)
            ->first();

        if (intval($is_posted->posted) == 0) {
            // TODO: UNCOMMENT THIS
            // Advances::where('brcode', $brcode)
            //     ->whereDate('cutoffdate', $date_details['start_period'])
            //     ->delete();

            // FinVpSched::where('brcode', $BrCode)
            //     ->whereDate('cutoffdate', $date_details['start_period'])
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

    public function computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1)
    {
        $general_ledger_cutoff = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as balance'))
            ->whereDate('cutoffdate', $end_period)
            ->where('acctcode', $acctcode)
            ->where('brcode', $brcode)
            ->first();

        $general_ledger_comparative = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as balance'))
            ->whereDate('cutoffdate', $comparativedate)
            ->where('acctcode', $acctcode)
            ->where('brcode', $brcode)
            ->first();

        $mtotal = empty($general_ledger_cutoff) ? 0 : floatval($general_ledger_cutoff->balance);
        $mtotal1 = empty($general_ledger_comparative) ? 0 : floatval($general_ledger_comparative->balance);
    }

    public function computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, &$mtotal, &$mtotal1)
    {
        $current_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as balance'))
            ->whereIn('jvnumber', [$jvnumcurrent])
            ->where('acctcode', $acctcode)
            ->where('brcode', $brcode)
            ->first();

        $previous_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as balance'))
            ->whereIn('jvnumber', [$jvnumprevious])
            ->where('acctcode', $acctcode)
            ->where('brcode', $brcode)
            ->first();

        $jvtotal1 = empty($current_jv) ? 0 : floatval($current_jv->balance);
        $balance = empty($previous_jv) ? 0 : floatval($previous_jv->balance);

        $mtotal -= $jvtotal1;
        $mtotal1 -= $balance;
    }


    // 100 100 -- DIFF FROM BALSCHEDCTRL
    public function cashOnHandInBank($brcode, $date_details, $coaarray, &$disarray1, &$disarray2, &$disarray3)
    {
        foreach ($coaarray as $val) {
            $acctcode = trim($val['acctcode']);
            $subcode = trim($val['subcode']);
            $acctname = trim($val['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['end_period'], $date_details['comparativedate'], $mtotal, $mtotal1);

            $this->computeJvBody($brcode, $acctcode, $date_details['jvnumcurrent'], $date_details['jvnumprevious'], $mtotal, $mtotal1);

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

    // 100 200 -- DIFF FROM BALSCHEDCTRL
    public function contractReceivables($brcode, $date_details, &$disarray)
    {
        $get_contrec = Contrec::where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->get();

        if (count($get_contrec) > 0) {
            foreach ($get_contrec as $detail) {
                $areaid = trim($detail->areaid);
                $areaname = trim($detail->areaname);
                $yr = trim($detail->contyr);
                $mtotal = floatval($detail->v_current);
                $mtotal1 = floatval($detail->non_current);
                $mtotal2 = floatval($mtotal + $mtotal1);

                if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                    array_push($disarray, ["areaid" => $areaid, "areaname" => $areaname, "contyr" => $yr, "subacctname" => "acctname", "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                }
            }
        }
    }

    // 100 300
    public function advancesToOfficersAndEmployees($brcode, $date_details, &$disarray)
    {
        $employees = array();

        $check_advances = Advances::where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->first();

        if (!$check_advances) {
            $check_advance_ledger = AdvancesLedgerHead::leftJoin('tAdvLedgerbody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerbody.myuid')
                ->where('tAdvLedgerHead.brcode', $brcode)
                ->where('tAdvLedgerHead.cutoffdate', $date_details['end_period'])
                ->first();

            if (empty($check_advance_ledger)) {
                return response()->json(['message' => 'Current Record Empty! Please check bank recon working paper...'], 404);
            }

            $employee_advances = AdvancesLedgerHead::select(
                DB::raw('DISTINCT(tAdvLedgerHead.empid) as empid'),
                'tAdvLedgerNameList.disname',
                'tAdvLedgerHead.tin',
            )
                ->leftJoin('tAdvLedgerNameList', function ($join) {
                    $join->on('tAdvLedgerHead.empid', '=', 'tAdvLedgerNameList.empid')
                        ->on('tAdvLedgerHead.tin', '=', 'tAdvLedgerNameList.tin');
                })
                ->where('tAdvLedgerHead.BrCode', $brcode)
                ->whereDate('refdate', '<=', $date_details['end_period'])
                ->orderBy('disname')
                ->get();

            if (count($employee_advances) > 0) {
                // GET EMPLOYEE
                foreach ($employee_advances as $detail) {
                    $arrempid = trim($detail->empid);
                    $arrtin = trim($detail->tin);
                    $arrempname = trim(strtoupper($detail->disname));

                    array_push($employees, ["empid" => $arrempid, "tin" => $arrtin, "empname" => $arrempname]);
                }

                // GET DETAILS
                foreach ($employees as $detail) {
                    $empname = trim($detail->empname);
                    $empid = $detail->empid;
                    $tin = $detail->tin;

                    if ($empid != '') {
                        // CURRENT MONTH
                        $mtotal = $xbegbal = $xdvamount = $xoramount = $xjvamount = 0;
                        $tempuid = '';

                        $get_advances_ledger = AdvancesLedgerHead::select(
                            'tAdvLedgerHead.uid',
                            'tAdvLedgerHead.particulars',
                            'tAdvLedgerHead.refdate',
                            'tAdvLedgerHead.refno',
                        )
                            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                            ->whereDate('tAdvLedgerHead.refdate', '<=', $date_details['end_period'])
                            ->whereDate('tAdvLedgerBody.cutoffdate', $date_details['end_period'])
                            ->where('tAdvLedgerHead.brcode', $brcode)
                            ->where('tAdvLedgerHead.empid', $empid)
                            ->where('tAdvLedgerHead.posted', '<=', 1)
                            ->where('tAdvLedgerHead.acctcode', '100 300')
                            ->orderBy('tAdvLedgerHead.refdate')
                            ->get();

                        if (count($get_advances_ledger) > 0) {

                            foreach ($get_advances_ledger as $detail) {
                                $uid = $detail->uid;
                                $refno = trim($detail->refno);
                                $particulars = trim($detail->particulars);

                                $get_adv_begbal = AdvancesLedgerBody::where('myuid', $uid)
                                    ->whereDate('cutoffdate', $date_details['end_period'])
                                    ->where('begbal', '<>', 0)
                                    ->orderBy('uid', 'desc')
                                    ->first();
                                $xbegbal = empty($get_adv_begbal) ? 0 : floatval($get_adv_begbal->begbal);

                                $get_dv_adv = AdvancesLedgerHead::select(DB::raw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as amount'))
                                    ->leftJoin('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                    ->whereDate('tAdvLedgerBody.cutoffdate', $date_details['end_period'])
                                    ->where('tAdvLedgerBody.refnos', 'LIKE', 'DV#%')
                                    ->where('tAdvLedgerBody.myuid', $uid)
                                    ->first();
                                $xdvamount = empty($get_dv_adv) ? 0 : floatval($get_dv_adv->amount);

                                $get_or_adv = AdvancesLedgerBody::select(DB::raw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as amount'))
                                    ->leftJoin('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                    ->whereDate('tAdvLedgerBody.cutoffdate', $date_details['end_period'])
                                    ->where('tAdvLedgerBody.refnos', 'LIKE', 'OR#%')
                                    ->where('tAdvLedgerBody.myuid', $uid)
                                    ->first();
                                $xoramount = empty($get_or_adv) ? 0 : floatval($get_or_adv->amount);

                                $get_jv_adv = AdvancesLedgerBody::select(DB::raw('SUM(tAdvLedgerBody.debit - tAdvLedgerBody.credit) as amount'))
                                    ->leftJoin('tAdvLedgerHead', 'tAdvLedgerHead.uid', '=', 'tAdvLedgerBody.myuid')
                                    ->whereDate('tAdvLedgerBody.cutoffdate', $date_details['end_period'])
                                    ->where('tAdvLedgerBody.refnos', 'LIKE', 'JV#%')
                                    ->where('tAdvLedgerBody.myuid', $uid)
                                    ->first();
                                $xjvamount = empty($get_jv_adv) ? 0 : floatval($get_jv_adv->amount);

                                $mtotal = floatval($xbegbal + $xdvamount + $xoramount + $xjvamount);

                                if ($tempuid != $uid && $mtotal != 0) {
                                    // TODO: UNCOMMENT THIS
                                    // Advances::create([
                                    //     'myuid' => $uid,
                                    //     'brcode' => $brcode,
                                    //     'empid' => $empid,
                                    //     'empname' => $empname,
                                    //     'refno' => $refno,
                                    //     'particulars' => $particulars,
                                    //     'current_month' => $mtotal,
                                    //     'comparative' => 0,
                                    //     'cutoffdate' => $date_details['start_period']
                                    // ]);
                                }

                                $tempuid = $uid;
                            }
                        }

                        // COMPARATIVE
                        $mtotal1 = $ybegbal = $ydvamount = $yoramount = $yjvamount = 0;
                        $tempuid = '';

                        $advances_details = Advances::select('myuid', 'brcode', 'refno', 'particulars', 'current_month', 'comparative')
                            ->whereDate('cutoffdate', $date_details['comparative'])
                            ->where('brcode', $brcode)
                            ->where('empid', $empid)
                            ->orderBy('myuid')
                            ->get();

                        if (count($advances_details) > 0) {
                            foreach ($advances_details as $detail) {
                                $myuid = $detail->myuid;
                                $refno = trim($detail->refno);
                                $particulars = trim($detail->particulars);
                                $mtotal1 = floatval($detail->current_month);

                                if ($tempuid != $myuid && $mtotal1 != 0) {
                                    $check_advances = Advances::where('brcode', $brcode)
                                        ->whereDate('cutoffdate', $date_details['start_period'])
                                        ->where('empid', $empid)
                                        ->where('refno', $refno)
                                        ->where('myuid', $myuid)
                                        ->first();

                                    if ($check_advances) {
                                        // TODO: UNCOMMENT THIS
                                        // $check_advances->update(['comparative' => $mtotal1]);
                                    } else {
                                        // TODO: UNCOMMENT THIS
                                        // Advances::create([
                                        //     'myuid' => $myuid,
                                        //     'brcode' => $brcode,
                                        //     'empid' => $empid,
                                        //     'empname' => $empname,
                                        //     'refno' => $refno,
                                        //     'particulars' => $particulars,
                                        //     'current_month' => 0,
                                        //     'comparative' => $mtotal1,
                                        //     'cutoffdate' => $date_details['start_period']
                                        // ]);
                                    }
                                }

                                $tempuid = $myuid;
                            }
                        }
                    }
                }
            }
        }

        $employee_advances = Advances::select(
            DB::raw('SUM(current_month) as total'),
            DB::raw('SUM(comparative) as total1'),
            'particulars',
            'empname',
            'myuid'
        )
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->groupBy('empname', 'particulars', 'myuid')
            ->orderBy('empname')
            ->get();

        if (count($employee_advances) > 0) {
            foreach ($employee_advances as $detail) {
                $empname = trim($detail->empname);
                $particulars = trim($detail->particulars);
                $total = floatval($detail->total);
                $total1 = floatval($detail->total1);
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
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 500 -- DIFF FROM BALSCHEDCTRL
    public function otherCurrentAsset($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']); // 100 500-13 LOT INVENTORIES NOT INCLUDED
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $general_ledger_cutoff = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as balance'))
                ->whereDate('cutoffdate', $date_details['nextcutoffdate'])
                ->where('acctcode', '!=', '100 500-13')
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->first();
            $mtotal = empty($general_ledger_cutoff) ? 0 : floatval($general_ledger_cutoff->balance);

            $general_ledger_comparative = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as balance'))
                ->whereDate('cutoffdate', $date_details['comparativedate'])
                ->where('acctcode', '!=', '100 500-13')
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->first();
            $mtotal1 = empty($general_ledger_comparative) ? 0 : floatval($general_ledger_comparative->balance);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $date_details['jvnumcurrent'], $date_details['jvnumprevious'], $mtotal, $mtotal1);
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
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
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
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 800
    public function propertyEquipment($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['end_period'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $date_details['jvnumcurrent'], $date_details['jvnumprevious'], $mtotal, $mtotal1D);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 100 900 -- DIFF FROM BALSCHEDCTRL
    public function advancesToHOAndBranches($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['end_period'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '018') {
                $previous_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as balance'))
                    ->whereIn('jvnumber', [$date_details['jvnumprevious']])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->first();
                $balance = empty($previous_jv) ? 0 : floatval($previous_jv->balance);
                $mtotal1 -= $balance;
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

            $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);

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
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // LIABILITIES
    // 200 100 -- DIFF FROM BALSHEETCTRL
    public function vouchersPayable($brcode, $date_details, &$disarray)
    {
        $gatherarray = array();

        $vp_sched = FinVpSched::select(
            DB::raw('sum(current_month) as total'),
            DB::raw('sum(comparative) as total1'),
            'dvnumber',
            'dvdate',
            'payee',
        )
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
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

                array_push($disarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit1, "credit2" => $credit2]);
            }
        } else {
            // PENDING DV FOR CHECK PREPARATION (YUNG IBA NAKALIMUTANG I-TAG KUNG CANCELLED ANG DV OR YUNG CHECK)
            $pending_dv = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee', 'credit', 'jvnumber', 'posted')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })
                ->whereBetween('dvdate', [$date_details['start_period'], $date_details['end_period']])
                ->where('tDvHead.brcode', $brcode)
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

            if (count($pending_dv) > 0) {
                foreach ($pending_dv as $detail) {
                    $dvnumber = trim($detail->dvnumber);
                    $dvdate = date('Y-m-d', strtotime($detail->dvdate));
                    $payee = trim($detail->payee);
                    $credit = floatval($detail->credit);
                    $jvnumber = trim($detail->jvnumber);
                    $posted = intval($detail->posted);

                    if ($posted > 0 && $jvnumber != "") {
                        $query = tJvDvHead::select('dvnumber')
                            ->where('bookdate', '>', $date_details['end_period'])
                            ->where('jvnumber', $jvnumber)
                            ->where('brcode', $brcode)
                            ->first();

                        if ($query) {
                            array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit, "credit2" => ""]);
                        }
                    }

                    if ($posted == 0 && $jvnumber == "") {
                        array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit, "credit2" => ""]);
                    }
                }
            }
            // PRINTED CHECKS FOR SELECTED MONTH AND YEAR
            $vourchers_payables = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee', 'credit')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })
                ->whereBetween('dvdate', [$date_details['start_period'], $date_details['end_period']])
                ->where('tDvHead.brcode', $brcode)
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

            if (count($vourchers_payables) > 0) {
                foreach ($vourchers_payables as $detail) {
                    $dvdate = date('Y-m-d', strtotime($detail->dvdate));
                    $dvnumber = trim($detail->dvnumber);
                    $credit = floatval($detail->credit);
                    $payee = trim($detail->payee);

                    $get_check_amt = DVCheckData::select(DB::raw('SUM(checkamount) as chk_amt'))
                        ->where('checkstatus', '<=', 2)
                        ->where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->first();
                    $chk_amt = empty($get_check_amt) ? 0 : floatval($get_check_amt->chk_amt);

                    $get_cancelled_amt = DVCheckData::select(DB::raw('SUM(checkamount) as cancel_amt'))
                        ->where('checkstatus', '=', 4)
                        ->where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->first();
                    $cancel_amt = empty($get_cancelled_amt) ? 0 : floatval($get_cancelled_amt->cancel_amt);

                    $get_post_amount = DVCheckData::select(DB::raw('SUM(checkamount) as post_amt'))
                        ->where('checkdate', '>', $date_details['end_period'])
                        ->where('checkstatus', '<=', 1)
                        ->where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->first();
                    $post_amt = empty($get_post_amount) ? 0 : floatval($get_post_amount->post_amt);

                    $chk_amt -= $post_amt;

                    $get_later_cancelled = DVCheckData::select(DB::raw('SUM(checkamount) as later_amt'))
                        ->whereDate(DB::raw('CAST(cancelledon as date)'), '>', $date_details['end_period'])
                        ->where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->where('checkstatus', 4)
                        ->first();
                    $cancel_amt -= empty($get_later_cancelled) ? 0 : floatval($get_later_cancelled->later_amt);

                    if ($chk_amt > 0) {
                        $credit -= floatval($chk_amt - $cancel_amt);
                    } else {
                        $credit -= $cancel_amt;
                    }

                    if ($credit > 0) {
                        array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit, "credit2" => ""]);
                    }
                }

                // PREVIOUS DV (POST DATED CHECKS)
                $previous_dv = DVCheckData::select('dvnumber as dvno')
                    ->where('checkdate', '>', $date_details['end_period'])
                    ->where('checkstatus', '<=', 2)
                    ->where('brcode', $brcode)
                    ->orderBy('dvnumber')
                    ->distinct()
                    ->get();

                if (count($previous_dv) > 0) {

                    foreach ($previous_dv as $detail) {
                        $dvnumber = trim($detail->dvno);

                        $dvhead = DVHead::select('tDvHead.dvnumber', 'dvdate', 'payee')
                            ->leftJoin('tDvBody', function ($join) {
                                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                            })
                            ->where('tDvHead.brcode', $brcode)
                            ->where('acctcode', '200 100')
                            ->where('tDvHead.dvnumber', $dvnumber)
                            ->where('dvdate', '<', $date_details['start_period'])
                            ->orderBy('payee')
                            ->first();

                        if ($dvhead) {
                            $payee = trim($dvhead->payee);
                            $dvdate = date('Y-m-d', strtotime($dvhead->dvdate));

                            $check_amount = DVCheckData::select(DB::raw('SUM(checkamount) as chk_amt'))
                                ->where('checkdate', '>', $date_details['end_period'])
                                ->where('checkstatus', '<=', 2)
                                ->where('dvnumber', $dvnumber)
                                ->where('brcode', $brcode)
                                ->first();
                            $credit = empty($check_amount) ? 0 : floatval($check_amount->chk_amt);

                            if ($credit > 0) {
                                array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit, "credit2" => ""]);
                            }
                        }
                    }
                }

                // COMPARATIVE VP
                $vpsched_details = FinVpSched::select(
                    DB::raw('SUM(current_month) as total'),
                    'dvdate',
                    'dvnumber',
                    'payee',
                )
                    ->where('brcode', $brcode)
                    ->where('current_month', '!=', 0)
                    ->whereDate('cutoffdate', $date_details['comparative'])
                    ->groupBy('dvdate', 'dvnumber', 'payee')
                    ->get();

                if (count($vpsched_details) > 0) {
                    foreach ($vpsched_details as $detail) {
                        $dvnumber = trim($detail->dvnumber);
                        $dvdate = date('Y-m-d', strtotime($detail->dvdate));
                        $payee = trim($detail->payee);
                        $credit = floatval($detail->Fitotalelds);

                        array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => 0, "credit2" => $credit]);
                    }
                }

                foreach ($gatherarray as $row) {
                    $dvnumber = trim($row['dvnumber']);
                    $dvdate = date('Y-m-d', strtotime($row['dvdate']));
                    $payee = trim($row['payee']);
                    $total = floatval($row['credit1']);
                    $total1 = floatval($row['credit2']);

                    // TODO: UNCOMMENT THIS
                    // FinVpSched::create([
                    //     'brcode' => $brcode,
                    //     'dvdate' => $dvdate,
                    //     'dvnumber' => $dvnumber,
                    //     'payee' => $payee,
                    //     'current_month' => $total,
                    //     'comparative' => $total1,
                    //     'cutoffdate' => $date_details['start_period'],
                    // ]);
                }

                $get_vpsched = FinVpSched::select(
                    DB::raw('SUM(current_month) as total'),
                    DB::raw('SUM(comparative) as total1'),
                    'dvdate',
                    'dvnumber',
                    'payee',
                )
                    ->whereDate('cutoffdate', $date_details['start_period'])
                    ->groupBy('dvdate', 'dvnumber', 'payee')
                    ->where('brcode', $brcode)
                    ->orderBy('dvnumber')
                    ->get();

                foreach ($get_vpsched as $data) {
                    $dvnumber = trim($data->dvnumber);
                    $dvdate = date('Y-m-d', strtotime($data->dvdate));
                    $payee = trim($data->payee);
                    $credit1 = floatval($data->total);
                    $credit2 = floatval($data->total1);

                    array_push($disarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => $credit1, "credit2" => $credit2]);
                }
            }
        }
    }

    // 200 300 -- DIFF FROM BALSCHEDCTRL
    public function dueToEternalPlansTrivantage($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 200 400
    public function unrealizedGrossProfit($brcode, $date_details, &$disarray)
    {
        $addugp = 0;

        $get_general_ledger = TFINGeneralLedger::select(DB::raw('sum(credit - debit) as balance'))
            ->where('brcode', $brcode)
            ->where('acctcode', 'like', '200 400%')
            ->where('cutoffdate', $date_details['nextcutoffdate'])
            ->first();
        $xmtotal = empty($get_general_ledger) ? 0 : floatval($get_general_ledger->balance);

        $get_contrec = Contrec::select(
            'areaid as ai',
            'areaname as an',
            'contyr as yr',
            DB::raw('SUM(v_current) as c'),
            DB::raw('SUM(non_current) as nc'),
            DB::raw('SUM(v_current + non_current) as balance'),
            DB::raw('SUM((cn_lot + cn_plan + cn_plan_plus) - cn_gold) as tcrm')
        )
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->groupBy('contyr', 'areaid', 'areaname')
            ->orderBy('areaname')
            ->orderBy('contyr')
            ->get();

        if (count($get_contrec) <= 0) {
            return response()->json(['message' => 'Current Record Empty! Please Print UGP Analysis... Redirecting, please wait...'], 404);
        }

        // UGP AND GPR TOTAL
        $contrec_ugp = Contrec::select(DB::raw('sum(ugp_lot + ugp_plan + ugp_plan_plus) as total_ugp'))
            ->where('brcode', $brcode)
            ->where('cutoffdate', $date_details['start_period'])
            ->first();
        $compare_ugp = empty($contrec_ugp) ? 0 : floatval($contrec_ugp->total_ugp);

        if (round(floatval($xmtotal)) != round(floatval($compare_ugp))) {
            $contrec_ugpyr = Contrec::select(DB::raw('COUNT(contyr) as ugpyr'))
                ->where('brcode', $brcode)
                ->where('contyr', $date_details['currentyear'])
                ->where('cutoffdate', $date_details['start_period'])
                ->first();
            $ugp_adj_count = empty($contrec_ugpyr) ? 0 : $contrec_ugpyr->ugpyr;

            $jv_ugp_adj = "'" . $date_details['currentyear'] . "-12-197" . "'";

            $jv_adjustment = tJvDvBody::select(DB::raw('sum(credit - debit) as adjustment'))
                ->where('acctcode', '200 400-01')
                ->whereIn('jvnumber', $jv_ugp_adj)
                ->where('brcode', $brcode)
                ->first();
            $adjustment = empty($jv_adjustment) ? 0 : floatval($jv_adjustment->adjustment);
            $addugp = $adjustment / $ugp_adj_count;
        }

        // RESEVED FOR ADJUSTMENT OF UGP JV#CURRENT_YR-12-197
        foreach ($get_contrec as $detail) {
            $areaid = trim($detail->ai);
            $areaname = trim($detail->an);
            $yr = trim($detail->yr);
            $xmtotal = floatval($detail->c);

            // UGP AND GPR TOTAL
            $get_contrec = Contrec::select(DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'), 'gpr')
                ->whereDate('cutoffdate', $date_details['start_period'])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->where('contyr', $yr)
                ->first();
            $mtotal2 = empty($get_contrec) ? 0 : floatval($get_contrec->ugp);
            $gpr = empty($get_contrec) ? 0 : floatval($get_contrec->gpr);

            if ($gpr == 0) {
                $area_details = areaGPR::where('areaid', $areaid)
                    ->where('nyear', '>=', $yr)
                    ->orderBy('nyear')
                    ->first();
                $gpr = empty($area_details) ? 0 : floatval($area_details->gpr);
            }

            if ($date_details['currentyear'] == $yr && $ugp_adj_count > 0 && $adjustment != 0) {
                $mtotal2 += $addugp;
            }

            if ($mtotal2 > 0) {
                // CURRENT
                $mtotal = round(floatval($xmtotal * 0.90 * $gpr), 2);
                // NON-CURRENT
                $mtotal1 = floatval($mtotal2 - $mtotal);
                if ($mtotal1 < 100) {
                    $mtotal = $mtotal2;
                    $mtotal1 = 0;
                }
            } else {
                $mtotal = $mtotal1 = 0;
            }

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, [
                    "areaid" => $areaid,
                    "areaname" => $areaname,
                    "contyr" => $yr,
                    "subacctname" => `acctname`, // TODO: SAN TO GALING???
                    "total" => $mtotal,
                    "total1" => $mtotal1,
                    "total2" => $mtotal2
                ]);
            }
        }
    }

    // 200 500 SAME
    public function taxesPayable($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 200 600 SAME
    public function otherCurrentLiabilities($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 200 1000 -- DIFF FROM BALSHEETCTRL
    public function advancesToHOAndBranches1($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['end_period'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '019') {

                $jvdv_details = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_comm'))
                    ->where('jvnumber', $date_details['jvnumprevious'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->first();
                $balance = empty($jvdv_details) ? 0 : floatval($jvdv_details->total_comm);
                $mtotal1 += $balance;
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // 200 1100 SAME
    public function advancesToAffiliateCompanies1($coaarray, $brcode, $acctcode, $end_period, $comparativedate, &$mtotal, &$mtotal1, $jvnumcurrent, $jvnumprevious)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $end_period, $comparativedate, $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // PARE-PAREHAS
    public function similarProcess($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row) {
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['end_period'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '018' || $brcode == '019') {
                $this->computeJvBody($brcode, $acctcode, $date_details['jvnumcurrent'], $date_details['jvnumprevious'], $mtotal, $mtotal1);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }
}
