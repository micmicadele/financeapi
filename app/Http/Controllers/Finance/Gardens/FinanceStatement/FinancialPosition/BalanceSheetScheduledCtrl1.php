<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition;

use App\Models\Finance\Advances;
use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Finance\areaGPR;
use App\Models\Finance\Contrec;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Treasury\DVCheckData;
use App\Models\Finance\DVHead;
use Illuminate\Support\Facades\DB;

class BalanceSheetScheduledCtrl1 extends BalanceSheetScheduledBase
{
    protected function getJvNumbers(string $currentyear, string $previousyear): array
    {
        return [
            'current' => [
                $currentyear . '-12-201',
                $currentyear . '-12-202',
                $currentyear . '-12-203',
                $currentyear . '-12-204',
            ],
            'previous' => [
                $previousyear . '-12-201',
                $previousyear . '-12-202',
                $previousyear . '-12-203',
                $previousyear . '-12-204',
            ],
        ];
    }

    protected function getGlModel(): string
    {
        return TFINGeneralLedger::class;
    }

    protected function shouldDeleteOnUnposted(): bool
    {
        return true;
    }

    protected function shouldApplyJvToAllBranches(): bool
    {
        return true;
    }

    protected function shouldExcludeLotInventories(): bool
    {
        return false;
    }

    // 200 300 routes to similarProcess for Before Closing (not dedicated handler)
    protected function dispatchByAcctcode($disacctcode, $brcode, $date_details, $coaarray, &$disarray, &$disarray1, &$disarray2, &$disarray3)
    {
        if ($disacctcode === '200 300') {
            $this->similarProcess($brcode, $date_details, $coaarray, $disarray, true);
            return;
        }
        parent::dispatchByAcctcode($disacctcode, $brcode, $date_details, $coaarray, $disarray, $disarray1, $disarray2, $disarray3);
    }

    // Simple contractReceivables: just v_current + non_current, no complex tplan calc
    public function contractReceivables($brcode, $date_details, &$disarray)
    {
        $get_contrec = Contrec::where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->get();

        if (count($get_contrec) <= 0) return;

        foreach ($get_contrec as $detail) {
            $areaid = trim($detail->areaid);
            $areaname = trim($detail->areaname);
            $yr = trim($detail->contyr);
            $mtotal = floatval($detail->v_current);
            $mtotal1 = floatval($detail->non_current);
            $mtotal2 = floatval($mtotal + $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["areaid" => $areaid, "areaname" => $areaname, "contyr" => $yr, "subacctname" => $areaname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // Before Closing: checks Advances table first, then recalculates from ledger
    public function advancesToOfficersAndEmployees($brcode, $date_details, &$disarray)
    {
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

            $employees = [];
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
                foreach ($employee_advances as $detail) {
                    array_push($employees, [
                        "empid" => trim($detail->empid),
                        "tin" => trim($detail->tin),
                        "empname" => trim(strtoupper($detail->disname))
                    ]);
                }

                foreach ($employees as $detail) {
                    $empname = trim($detail['empname']);
                    $empid = $detail['empid'];

                    if ($empid == '') continue;

                    $this->processEmployeeCurrentMonth($brcode, $date_details, $empid, $empname);
                    $this->processEmployeeComparative($brcode, $date_details, $empid, $empname);
                }
            }
        }

        $this->buildAdvancesDisarray($brcode, $date_details, $disarray);
    }

    // Before Closing: brcode 018 prev JV only for 100 900
    public function advancesToHOAndBranches($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['nextcutoffdate'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '018') {
                $previous_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
                    ->whereIn('jvnumber', $date_details['jvnumprevious'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $balance = empty($previous_jv) ? 0 : floatval($previous_jv->total_bal);
                $mtotal1 -= $balance;
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // Before Closing: full VP calc like Regular but with different dvdate filter range
    public function vouchersPayable($brcode, $date_details, &$disarray)
    {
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
            return;
        }

        $gatherarray = [];
        $this->vouchersPayableFallbackCtrl1($brcode, $date_details, $gatherarray, $disarray);
    }

    protected function vouchersPayableFallbackCtrl1($brcode, $date_details, &$gatherarray, &$disarray)
    {
        // Pending DV — uses whereBetween on dvdate (vs Ctrl which uses '<=')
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
                        ->where('cancelled', 0)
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
                    $credit = floatval($detail->total);

                    array_push($gatherarray, ["dvnumber" => $dvnumber, "dvdate" => $dvdate, "payee" => $payee, "credit1" => 0, "credit2" => $credit]);
                }
            }

            foreach ($gatherarray as $row) {
                FinVpSched::create([
                    'brcode' => $brcode,
                    'dvdate' => date('Y-m-d', strtotime($row['dvdate'])),
                    'dvnumber' => trim($row['dvnumber']),
                    'payee' => trim($row['payee']),
                    'current_month' => floatval($row['credit1']),
                    'comparative' => floatval($row['credit2']),
                    'cutoffdate' => $date_details['start_period'],
                ]);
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
                array_push($disarray, [
                    "dvnumber" => trim($data->dvnumber),
                    "dvdate" => date('Y-m-d', strtotime($data->dvdate)),
                    "payee" => trim($data->payee),
                    "credit1" => floatval($data->total),
                    "credit2" => floatval($data->total1)
                ]);
            }
        }
    }

    // Before Closing: complex UGP with GL comparison + JV UGP adjustment
    public function unrealizedGrossProfit($brcode, $date_details, &$disarray)
    {
        $addugp = 0;
        $adjustment = 0;
        $ugp_adj_count = 0;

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

            $jv_ugp_adj = [$date_details['currentyear'] . '-12-197'];

            $jv_adjustment = tJvDvBody::select(DB::raw('sum(credit - debit) as adjustment'))
                ->where('acctcode', '200 400-01')
                ->whereIn('jvnumber', $jv_ugp_adj)
                ->where('brcode', $brcode)
                ->where('cancelled', 0)
                ->first();
            $adjustment = empty($jv_adjustment) ? 0 : floatval($jv_adjustment->adjustment);
            $addugp = $ugp_adj_count > 0 ? $adjustment / $ugp_adj_count : 0;
        }

        foreach ($get_contrec as $detail) {
            $areaid = trim($detail->ai);
            $areaname = trim($detail->an);
            $yr = trim($detail->yr);
            $xmtotal = floatval($detail->c);

            $get_contrec_ugp = Contrec::select(DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'), 'gpr')
                ->whereDate('cutoffdate', $date_details['start_period'])
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->where('contyr', $yr)
                ->first();
            $mtotal2 = empty($get_contrec_ugp) ? 0 : floatval($get_contrec_ugp->ugp);
            $gpr = empty($get_contrec_ugp) ? 0 : floatval($get_contrec_ugp->gpr);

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
                $mtotal = round(floatval($xmtotal * 0.90 * $gpr), 2);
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
                    "subacctname" => $areaname,
                    "total" => $mtotal,
                    "total1" => $mtotal1,
                    "total2" => $mtotal2
                ]);
            }
        }
    }

    // Before Closing: brcode 019 special for 200 1000
    public function advancesToHOAndBranches1($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['nextcutoffdate'], $date_details['comparativedate'], $mtotal, $mtotal1, true);

            if ($brcode == '019') {
                $jvdv_details = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_comm'))
                    ->whereIn('jvnumber', $date_details['jvnumprevious'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $balance = empty($jvdv_details) ? 0 : floatval($jvdv_details->total_comm);
                $mtotal1 -= $balance;
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }
}
