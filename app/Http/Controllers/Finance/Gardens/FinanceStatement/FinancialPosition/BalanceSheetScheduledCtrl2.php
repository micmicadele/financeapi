<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition;

use App\Models\Finance\areaGPR;
use App\Models\Finance\Contrec;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use Illuminate\Support\Facades\DB;

class BalanceSheetScheduledCtrl2 extends BalanceSheetScheduledBase
{
    protected function getJvNumbers(string $currentyear, string $previousyear): array
    {
        return [
            'current' => [$currentyear . '-12-204'],
            'previous' => [$previousyear . '-12-204'],
        ];
    }

    protected function getGlModel(): string
    {
        return tFin_Gl::class;
    }

    protected function shouldDeleteOnUnposted(): bool
    {
        return false;
    }

    protected function shouldApplyJvToAllBranches(): bool
    {
        return false;
    }

    protected function shouldExcludeLotInventories(): bool
    {
        return false;
    }

    // After Closing: no dedicated 200 300 handler — route 200 300 to similarProcess
    protected function dispatchByAcctcode($disacctcode, $brcode, $date_details, $coaarray, &$disarray, &$disarray1, &$disarray2, &$disarray3)
    {
        if ($disacctcode === '200 300') {
            $this->similarProcess($brcode, $date_details, $coaarray, $disarray, true);
            return;
        }
        parent::dispatchByAcctcode($disacctcode, $brcode, $date_details, $coaarray, $disarray, $disarray1, $disarray2, $disarray3);
    }

    // After Closing: simple contractReceivables (same as Ctrl1)
    public function contractReceivables($brcode, $date_details, &$disarray)
    {
        $get_contrec = Contrec::where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->get();

        foreach ($get_contrec as $row) {
            $areaid = trim($row->areaid);
            $areaname = trim($row->areaname);
            $yr = trim($row->contyr);
            $mtotal = floatval($row->v_current);
            $mtotal1 = floatval($row->non_current);
            $mtotal2 = floatval($mtotal + $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["areaid" => $areaid, "areaname" => $areaname, "contyr" => $yr, "subacctname" => $areaname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // After Closing: simple VP read only (no fallback calc, unlike Ctrl/Ctrl1)
    public function vouchersPayable($brcode, $date_details, &$disarray)
    {
        $vp_sched = FinVpSched::select(DB::raw('dvdate, dvnumber, payee, sum(current_month) as total, sum(comparative) as total1'))
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->groupBy('dvdate', 'dvnumber', 'payee')
            ->orderBy('dvnumber')
            ->get();

        if (!empty($vp_sched)) {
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
        }
    }

    // After Closing: 100 900 — brcode 019/011 current JV, brcode 019 prev JV
    public function advancesToHOAndBranches($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['nextcutoffdate'], $date_details['comparativedate'], $mtotal, $mtotal1);

            if ($brcode == '019' || $brcode == '011') {
                $current_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
                    ->whereIn('jvnumber', $date_details['jvnumcurrent'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $jvtotal1 = empty($current_jv) ? 0 : floatval($current_jv->total_bal);
                $mtotal -= $jvtotal1;
            }

            if ($brcode == '019') {
                $prev_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
                    ->whereIn('jvnumber', $date_details['jvnumprevious'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $jvtotal2 = empty($prev_jv) ? 0 : floatval($prev_jv->total_bal);
                $mtotal1 -= $jvtotal2;
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }

    // After Closing: UGP with GL comparison + nested loop (matches legacy Ctrl2)
    public function unrealizedGrossProfit($brcode, $date_details, &$disarray)
    {
        $addugp = 0;
        $ugpadjcnt = 0;
        $total_ajd = 0;

        $sum_gl = TFINGeneralLedger::where('brcode', $brcode)
            ->whereRaw('SUBSTRING(acctcode, 1, 7) = ?', ['200 400'])
            ->where('cutoffdate', $date_details['nextcutoffdate'])
            ->selectRaw('SUM(credit - debit) as total_bal')
            ->first();
        $xmtotal = empty($sum_gl) ? 0 : floatval($sum_gl->total_bal);

        $contrec_details = Contrec::select(
            'areaid as ai',
            'areaname as an',
            'contyr as yr',
            DB::raw('SUM(v_current) as c'),
            DB::raw('SUM(non_current) as nc'),
            DB::raw('SUM(v_current + non_current) as total_bal'),
            DB::raw('SUM((cn_lot + cn_plan + cn_plan_plus) - cn_gold) as tcrm')
        )
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $date_details['start_period'])
            ->groupBy('contyr', 'areaid', 'areaname')
            ->orderBy('areaname')
            ->orderBy('contyr')
            ->get();

        if (!$contrec_details) {
            return response()->json(['message' => 'Current Record Empty! Please Print UGP Analysis...'], 404);
        }

        foreach ($contrec_details as $detail) {
            $areaid = trim($detail->ai);
            $areaname = trim($detail->an);
            $yr = trim($detail->yr);
            $xmtotal = floatval($detail->c);

            $ugp_gpr = Contrec::select(
                DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                'gpr'
            )
                ->where('brcode', $brcode)
                ->where('areaid', $areaid)
                ->where('contyr', $yr)
                ->whereDate('cutoffdate', $date_details['start_period'])
                ->first();
            $compare_ugp = empty($ugp_gpr) ? 0 : floatval($ugp_gpr->ugp);

            if (round(floatval($xmtotal)) != round(floatval($compare_ugp))) {
                $rsugpadj = Contrec::select(DB::raw('COUNT(contyr) as ugpyr'))
                    ->where('brcode', $brcode)
                    ->where('contyr', $date_details['currentyear'])
                    ->where('cutoffdate', $date_details['start_period'])
                    ->first();
                $ugpadjcnt = empty($rsugpadj) ? 0 : $rsugpadj->ugpyr;

                $jvugpadj = [$date_details['currentyear'] . '-12-197'];

                $rsjvugp = tJvDvBody::where('brcode', $brcode)
                    ->where('acctcode', '200 400-01')
                    ->whereIn('jvnumber', $jvugpadj)
                    ->where('cancelled', 0)
                    ->selectRaw('SUM(credit - debit) as total_ajd')
                    ->first();
                $total_ajd = empty($rsjvugp) ? 0 : floatval($rsjvugp->total_ajd);
                $addugp = $ugpadjcnt > 0 ? $total_ajd / $ugpadjcnt : 0;
            }

            foreach ($contrec_details as $row) {
                $areaid = trim($row->ai);
                $areaname = trim($row->an);
                $yr = trim($row->yr);
                $xmtotal = floatval($row->c);

                $ugp_gpr = Contrec::select(
                    DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                    'gpr'
                )
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('contyr', $yr)
                    ->whereDate('cutoffdate', $date_details['start_period'])
                    ->first();
                $mtotal2 = empty($ugp_gpr) ? 0 : floatval($ugp_gpr->ugp);
                $gpr = empty($ugp_gpr) ? 0 : floatval($ugp_gpr->gpr);

                if ($gpr == 0) {
                    $area_details = areaGPR::where('areaid', $areaid)
                        ->where('nyear', '>=', $yr)
                        ->orderBy('nyear')
                        ->first();
                    $gpr = empty($area_details) ? 0 : floatval($area_details->gpr);
                }

                if ($date_details['currentyear'] == $yr && $ugpadjcnt > 0 && $total_ajd != 0) {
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
    }

    // After Closing: brcode 002/018/019 current JV, brcode 018/019 prev JV for 200 1000
    public function advancesToHOAndBranches1($brcode, $date_details, $coaarray, &$disarray)
    {
        foreach ($coaarray as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $mtotal = $mtotal1 = $mtotal2 = 0;

            $this->computeGeneralLedger($brcode, $acctcode, $date_details['nextcutoffdate'], $date_details['comparativedate'], $mtotal, $mtotal1, true);

            if ($brcode == '002' || $brcode == '018' || $brcode == '019') {
                $current_jv = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->whereIn('jvnumber', $date_details['jvnumcurrent'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $mtotal += empty($current_jv) ? 0 : floatval($current_jv->total_bal);
            }

            if ($brcode == '018' || $brcode == '019') {
                $prev_jv = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->whereIn('jvnumber', $date_details['jvnumprevious'])
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->where('cancelled', 0)
                    ->first();
                $mtotal1 -= empty($prev_jv) ? 0 : floatval($prev_jv->total_bal);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }
    }
}
