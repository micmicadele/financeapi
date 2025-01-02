<?php

namespace App\Http\Controllers\FinancialPosition;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\Contrec;
use App\Models\Finance\DVBody;
use App\Models\Finance\FinGlBackoverdraft;
use App\Models\Finance\tFin_Cummulative_Sharing;
use App\Models\Finance\tFin_GlTrans;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class BalanceSheetLiabilitiesCtrl extends Controller
{

    public function checkAccountCode($acctcode, $brcode, $date_details, &$compareugp, &$compareugp1, &$mtotal, &$mtotal1)
    {
        $xmtotal1 = 0;
        $prefix_acctcode = substr($acctcode, 0, 3);

        if ($prefix_acctcode == '200' && $acctcode != '200 400') {
            $gl_total = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->whereDate('cutoffdate', $date_details['nextcutoffdate'])
                ->first();

            $mtotal = empty($gl_total->total_bal) ? 0 : floatval($gl_total->total_bal);

            $gl_total1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->whereDate('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($gl_total1) ? 0 : floatval($gl_total1->total_bal);
        } else if ($acctcode == '200 400') {
            $gl_total = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->whereDate('cutoffdate', $date_details['nextcutoffdate'])
                ->first();

            $mtotal = empty($gl_total->total_bal) ? 0 : floatval($gl_total->total_bal);

            $gl_total1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->whereDate('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($gl_total1) ? 0 : floatval($gl_total1->total_bal);

            $tugp_cutoff = TFINGeneralLedger::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as tugp'))
                ->where('brcode', $brcode)
                ->whereDate('cutoffdate', $date_details['cutoffdate'])
                ->first();

            $compareugp = empty($tugp_cutoff) ? 0 : floatval($tugp_cutoff->tugp);

            $tugp_current =  TFINGeneralLedger::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as tugp'))
                ->where('brcode', $brcode)
                ->whereDate('cutoffdate', $date_details['comparative'])
                ->first();

            $compareugp1 = empty($tugp_current) ? 0 : floatval($tugp_current->tugp);
        } else if ($acctcode == '200 1000' || $acctcode == '200 900') {
            if ($brcode == "003" || $brcode == "020") {
                $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                    ->where('cutoffdate', $date_details['nextcutoffdate'])
                    ->first();
            } else {
                $query = TFINGeneralLedger::select(DB::raw('SUM(credit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->where(function ($query) {
                        $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                            ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900')
                            ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900');
                    })
                    ->where('cutoffdate', $date_details['nextcutoffdate'])
                    ->first();
            }

            $mtotal = empty($query) ? 0 : floatval($query->total_bal);

            $query1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(function ($query) {
                    $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                        ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900');
                })
                ->where('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($query1) ? 0 : floatval($query1->total_bal);

            if (($brcode == "011" || $brcode == "004")) {
                $jvlocal = $date_details['previousyear'] . '-12-204';

                $additional = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_comm'))
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                    ->where('jvnumber', $jvlocal)
                    ->first();

                $deductfromtotal = empty($additional) ? 0 : floatval($additional->total_comm);
                $mtotal1 += $deductfromtotal;
            }

            if ($date_details['currentyear'] <= 2017) {
                $query = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                    ->where('debit', '>', 0)
                    ->where('cutoffdate', $date_details['comparativedate'])
                    ->first();

                $mtotal1 += empty($query) ? 0 : floatval($query->total_bal);

                $query1 = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                    ->where('cutoffdate', $date_details['comparativedate'])
                    ->first();

                $xmtotal1 += empty($query1) ? 0 : floatval($query1->total_bal);
                $ymtotal1 = floatval(str_replace('-', '', $xmtotal1));
                $mtotal1 += $ymtotal1;
            }
        } else {

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                ->where('cutoffdate', $date_details['nextcutoffdate'])
                ->first();

            $mtotal = empty($query) ? 0 : floatval($query->total_bal);

            $query1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                ->where('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($query1) ? 0 : floatval($query1->total_bal);
        }
    }

    public function generateBalanceSheetLiabilites($brcode, $start_period, $end_period)
    {
        $currentmonth = date('m', strtotime($start_period));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($end_period)));
        $date_display2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $draft = "";
        $disbody = "";
        $coaarray1 =
            $coaarray2 =
            $coaarray3 =
            $disarray1 =
            $disarray2 =
            $disarray3 =
            $disarray4 =
            $disarray5 = array();

        $brach_details = $this->getBranchDetails($brcode);

        $general_ledger = tFin_GlTrans::select('posted')
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $start_period)
            ->orderBy('id', 'desc')
            ->first();

        if (empty($general_ledger->posted)) {
            return response()->json(['message' => 'Transactions must first be posted to GL!', 'data' => null], 404);
        }

        if (intval($general_ledger->posted) == 0) {
            $draft = '(DRAFT ONLY)';
        }

        for ($i = 100; $i < 3000; $i++) {
            $xacctcode = '200 ' . $i;
            $coa_query1 = LBCoa::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query)) {
                $xacctname = trim($coa_query->acctname);

                array_push($coaarray1, [
                    "acctcode" => $xacctcode,
                    "acctname" => $xacctname
                ]);
            }
        }

        for ($i = 100; $i <= 3000; $i++) {
            $xacctcode = '300 ' . $i;
            $coa_query1 = lbCoA::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query1)) {
                $xacctname = (trim($coa_query1->acctname));

                if ($xacctcode == '300 700') {
                    array_push($coaarray3, [
                        "acctcode" => $xacctcode,
                        "acctname" => $xacctname
                    ]);
                } else {
                    array_push($coaarray2, [
                        "acctcode" => $xacctcode,
                        "acctname" => $xacctname
                    ]);
                }
            }
        }

        if (count($coaarray1) <= 0) {
            return response()->json(['message' => 'No record found.', 'data' => null], 404);
        }

        $tnoncurrent = 0;
        $tempcode = "";
        $advgtotal = 0;

        $back_over_draft = FinGlBackoverdraft::where('brcode', $brcode)
            ->first();

        if (!empty($back_over_draft)) {
            $acctname = empty($back_over_draft->particulars) ? '' : trim($back_over_draft->particulars);

            $cutoff_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $brcode)
                ->first();

            if (!empty($cutoff_bod)) {
                $mtotal = empty($cutoff_bod->amount) ? 0 : floatval($cutoff_bod->amount);
            }

            $current_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $brcode)
                ->first();

            if (!empty($current_bod)) {
                $mtotal1 = empty($current_bod->amount) ? 0 : floatval($current_bod->amount);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray1, [
                    "acctcode" => "",
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $mtotal,
                    "total1" => $mtotal1,
                    "total2" => $mtotal2
                ]);
            }
        }

        foreach ($coaarray1 as $row1) {

            $acctcode = trim($row1["acctcode"]);
            $acctname = trim($row1["acctname"]);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            $date_details = [
                'cutoffdate' => $start_period,
                'nextcutoffdate' => $end_period,
                'comparativedate' => $comparativedate,
                'comparative' => $comparative,
                'currentyear' => $currentyear,
                'previousyear' => $previousyear
            ];

            // CONDITION OF ACCOUNT CODES FOR UGP AND MTOTAL
            $this->checkAccountCode($acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1);

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {

                if ($acctcode == '200 100' || $acctcode == '200 200' || $acctcode == '200 300' || $acctcode == '200 500' || $acctcode == '200 600') {
                    array_push($disarray1, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                } else if ($acctcode == '200 400') {
                    $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                    $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                    if (floatval($compareugp) != floatval($mtotal)) {
                        $add_jv_ugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                            ->where('brcode', $brcode)
                            ->where('acctcode', '200 400-01')
                            ->whereIn('jvnumber', $jvugpadj)
                            ->first();

                        $compareugp += empty($add_jv_ugp) ? 0 : floatval($add_jv_ugp->total_ajd);
                    }

                    $tcurrent1 = 0;

                    if (floatval($compareugp) == floatval($mtotal)) {

                        $contract = Contrec::select(
                            DB::raw('areaid as ai'),
                            DB::raw('areaname as an'),
                            DB::raw('contyr as yr'),
                            DB::raw('SUM(v_current) as c'),
                            DB::raw('SUM(non_current) as nc'),
                            DB::raw('SUM(v_current + non_current) as total_bal')
                        )
                            ->where('brcode', $brcode)
                            ->where('cutoffdate', $start_period)
                            ->groupBy('contyr', 'areaid', 'areaname')
                            ->orderBy('areaname')
                            ->orderBy('contyr')
                            ->get();

                        if (count($contract) > 0) {
                            // RESEVED FOR ADJUSTMENT OF UGP JV#CURRENT_YR-12-197
                            $query = Contrec::select(DB::raw('count(contyr) as ugpyr'))
                                ->where('brcode', $brcode)
                                ->where('contyr', $previousyear)
                                ->where('cutoffdate', $comparative)
                                ->first();

                            $ugpadjcnt1 = empty($query) ? 0 : $query->ugpyr;

                            $jv_body = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                ->where('brcode', $brcode)
                                ->where('acctcode', '200 400-01')
                                ->whereIn('jvnumber', $jvugpadj1)
                                ->first();

                            $total_ajd1 = empty($jv_body) ? 0 : floatval($jv_body->total_ajd);
                            $addugp1 = $total_ajd1 / $ugpadjcnt1;

                            foreach ($jv_body as $val) {
                                $areaid = trim($val['ai']);
                                $areaname = trim($val['an']);
                                $yr = trim($val['yr']);
                                $xmtotal1 = floatval($val['c']);

                                // UGP TOTAL
                                $ugp_contrec = Contrec::select(
                                    DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                                    'gpr'
                                )
                                    ->where('brcode', $brcode)
                                    ->where('areaid', $areaid)
                                    ->where('contyr', $yr)
                                    ->where('cutoffdate', $comparative)
                                    ->first();

                                $mtotal2 = empty($rsugp) ? 0 : floatval($rsugp->ugp);
                                $gpr1 = empty($rsugp) ? 0 : floatval($rsugp->gpr);

                                // UGP GPR
                                if ($gpr1 == 0) {
                                    $area_gpr = areaGPR::where('areaid', $areaid)
                                        ->where('nyear', '>=', $yr)
                                        ->orderBy('nyear')
                                        ->first();

                                    $gpr = empty($area_gpr) ? 0 : floatval($area_gpr->gpr);
                                }

                                if ($previousyear == $yr && $ugpadjcnt1 > 0 && $total_ajd1 != 0) {
                                    $mtotal2 += $addugp1;
                                }

                                if ($mtotal2 > 0) {
                                    $chkcurrent1 = floatval($xmtotal1 * 0.90 * $gpr1);
                                    $xchkcurrent1 = floatval($mtotal2 - $chkcurrent1);
                                    if ($xchkcurrent1 < 100) {
                                        $chkcurrent1 += $xchkcurrent1;
                                    }
                                    $tcurrent1 += $chkcurrent1;
                                }
                            }

                            //CURRENT
                            $mtotal1 = $tcurrent1;
                            //NON-CURRENT
                            $tnoncurrent1 = floatval($compareugp1 - $mtotal1);
                        }

                        //FINAL OUTPUT
                        $tnoncurrent2 = floatval($tnoncurrent - $tnoncurrent1);
                        $mtotal2 = floatval($mtotal - $mtotal1);

                        array_push($disarray2, [
                            "acctcode" => $acctcode,
                            "acctname" => $acctname,
                            "subacctname" => $acctname,
                            "total" => $tnoncurrent,
                            "total1" => $tnoncurrent1,
                            "total2" => $tnoncurrent2
                        ]);
                    }

                    array_push($disarray1, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                } else {
                    array_push($disarray2, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                }
            }
        }

        foreach ($coaarray2 as $row2) {
            $acctcode = trim($row2["acctcode"]);
            $acctname = trim($row2["acctname"]);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $end_period)
                ->first();

            $xtotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            $xtotal2 = floatval($xtotal - $xtotal1);

            if ($xtotal != 0 || $xtotal1 != 0 || $xtotal2 != 0) {
                array_push($disarray3, [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $xtotal,
                    "total1" => $xtotal1,
                    "total2" => $xtotal2
                ]);
            }
        }

        foreach ($coaarray3 as $row3) {
            $acctcode = trim($row3["acctcode"]);
            $acctname = trim($row3["acctname"]);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $end_period)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $ytotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            if ($currentyear > 2017) {
                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $currentyear)
                    ->where('cutoffdate', '<=', $start_period)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal = empty($query) ? 0 : floatval($query->total_bal);

                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $previousyear)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal1 = empty($query) ? 0 : floatval($query->total_bal);

                if ($xcetotal1 != 0) {
                    // if($brcode == '011') { $xtotal1 -= $xcetotal1; }
                    if ($brcode == '011' && $brcode == '018' && $brcode == '019') {
                        $xtotal1 += $xcetotal1;
                    }
                }

                $xcetotal2 = floatval($xcetotal - $xcetotal1);

                array_push($disarray5, [
                    "acctcode" => $acctcode,
                    "acctname" => "NET INCOME / LOSS",
                    "subacctname" => "NET INCOME / LOSS",
                    "total" => $xcetotal,
                    "total1" => $xcetotal1,
                    "total2" => $xcetotal2
                ]);
            }

            if ($currentmonth == '01' && ($brcode == '002' || $brcode == '018' || $brcode == '019')) {
                $xtotal = $xtotal1; // original value for defined brcode = $ytotal;
            } else {
                if ($brcode == '002' || $brcode == '018' || $brcode == '019') {
                    $xtotal = $xtotal1;
                } else {
                    $xtotal = floatval($xtotal1 + $xcetotal1);
                }
            }

            $xtotal2 = floatval($xtotal - $xtotal1);

            // original code
            // as per sir ely mother branches should retain the deductibles from previous year
            // if ($currentmonth == '01' && ($brcode == "011" || $brcode == "004")) {

            if (($brcode == "011" || $brcode == "004")) {

                $jvlocal = $previousyear . '-12-204';

                $query =  tJvDvBody::where('brcode', $brcode)
                    ->where('acctcode', '300 700')
                    ->where('jvnumber', $jvlocal)
                    ->selectRaw('SUM(credit - debit) as total_comm')
                    ->first();

                $deductfromtotal = empty($query) ? 0 : floatval($query->total_comm);

                $xtotal += $deductfromtotal;
                $xtotal1 += $deductfromtotal;
                $xtotal2 = floatval($xtotal - $xtotal1);
            }

            $acctname = $acctname . ' - BEGINNING';

            array_push($disarray4, [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "subacctname" => $acctname,
                "total" => $xtotal,
                "total1" => $xtotal1,
                "total2" => $xtotal2
            ]);

            // if ($currentmonth == '01') {
            //     $lcbookmonth = date("Y-m", strtotime($start_period));
            //     $query = "SELECT sum(credit-debit) as cumu FROM tjvdvbody WHERE brcode='$brcode' AND left(jvnumber,7)='$lcbookmonth' and acctcode='300 700'";
            // } else {
            //     $lcbookmonth = date("Y", strtotime($start_period));
            //     $lcbeforemonth = date("Y-m", strtotime($start_period));

            //     $query = "SELECT sum(credit-debit) as cumu FROM tjvdvbody WHERE brcode='$brcode' AND left(jvnumber,4)='$lcbookmonth' and acctcode='300 700' and left(jvnumber,7)<'$lcbeforemonth'";
            // }

            $lcbookyear = date("Y", strtotime($start_period));
            $lnbookyear = intval(date("Y", strtotime($start_period)));
            $lcbeforemonth = date("Y-m", strtotime($start_period));

            $query = tJvDvBody::where('brcode', $brcode)
                ->where(DB::raw('LEFT(jvnumber, 4)'), $lcbookyear)
                ->where('acctcode', '300 700')
                ->where(DB::raw('LEFT(jvnumber, 7)'), '<=', $lcbeforemonth)
                ->selectRaw('SUM(credit - debit) as cumu')
                ->first();

            $prio = empty($query) ? 0 : floatval($query->cumu);

            $query1 = DVBody::leftJoin('tdvhead', function ($join) {
                $join->on('tdvhead.dvnumber', '=', 'tdvbody.dvnumber')
                    ->on('tdvhead.brcode', '=', 'tdvbody.brcode');
            })
                ->where('tdvhead.brcode', $brcode)
                ->whereYear('tdvhead.dvdate', $lnbookyear)
                ->where('tdvbody.acctcode', '300 700')
                ->where('tdvhead.dvdate', '<=', $end_period)
                ->selectRaw('SUM(tdvbody.credit - tdvbody.debit) as cumu2')
                ->first();

            $prio2 = empty($rs4) ? 0 : floatval($rs4->cumu2);
            $prioall = floatval($prio + $prio2);

            if ($prioall <> 0) {
                $acctname = 'PRIOR PERIOD ADJUSTMENTS';
                $jvtotal = $prioall;
                $jvtotal1 = 0;
                $jvtotal2 = $prioall;

                array_push($disarray4, [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $jvtotal,
                    "total1" => $jvtotal1,
                    "total2" => $jvtotal2
                ]);
            }

            /// ORIGINAL CODE GEOFF COMMENTED
            // if ($xtotal != $ytotal) {
            //     $acctname = 'PRIOR PERIOD ADJUSTMENTS';
            //     $jvtotal = floatval($ytotal - $xtotal);
            //     $jvtotal1 = 0;
            //     $jvtotal2 = floatval($jvtotal - $jvtotal1);

            //     array_push($disarray4, [
            //         "acctcode" => $acctcode,
            //         "acctname" => $acctname,
            //         "subacctname" => $acctname,
            //         "total" => $jvtotal,
            //         "total1" => $jvtotal1,
            //         "total2" => $jvtotal2
            //     ]);
            // }
        }

        $header = [
            'date_display1' => $date_display1,
            'date_display2' => $date_display2,
            'BusName' => $brach_details->BusName,
            'draft' => $draft
        ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.FinancialStatement.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('Balance_Sheet_Liabilities_' . $start_period . ".pdf");
    }

    public function generateBalanceSheetLiabilitesBeforeClosing()
    {

        $myid = trim($_SESSION['wc_empid']);
        $brcode = trim($_GET['brcode']);
        $start_period = date("Y-m-d", strtotime(date("Y", strtotime($_GET['cutoffdate'])) . "-" . date("m", strtotime($_GET['cutoffdate'])) . "-1"));
        $end_period = date('Y-m-d', strtotime('+1 month', strtotime($start_period)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($end_period)));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $previousyearce = date('Y', strtotime('-2 year', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativece = date('Y-m-d', strtotime(date($previousyearce . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_display2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-201', '" . $currentyear . "-12-202', '" . $currentyear . "-12-203', '" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";

        $draft = "";
        $disbody = "";
        $coaarray1 =
            $coaarray2 =
            $coaarray3 =
            $disarray1 =
            $disarray2 =
            $disarray3 =
            $disarray4 =
            $disarray5 = array();

        $tcurrent = $tcurrent1 = 0;

        $brach_details = $this->getBranchDetails($brcode);

        $general_ledger = tFin_GlTrans::select('posted')
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $start_period)
            ->orderBy('id', 'desc')
            ->first();

        if (empty($general_ledger->posted)) {
            return response()->json(['message' => 'Transactions must first be posted to GL!', 'data' => null], 404);
        }

        if (intval($general_ledger->posted) == 0) {
            $draft = '(DRAFT ONLY)';
        }

        for ($i = 100; $i < 3000; $i++) {
            $xacctcode = '200 ' . $i;
            $coa_query1 = LBCoa::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query)) {
                $xacctname = trim($coa_query->acctname);

                array_push($coaarray1, [
                    "acctcode" => $xacctcode,
                    "acctname" => $xacctname
                ]);
            }
        }

        for ($i = 100; $i <= 3000; $i++) {
            $xacctcode = '300 ' . $i;
            $coa_query1 = lbCoA::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query1)) {
                $xacctname = (trim($coa_query1->acctname));

                if ($xacctcode == '300 700') {
                    array_push($coaarray3, [
                        "acctcode" => $xacctcode,
                        "acctname" => $xacctname
                    ]);
                } else {
                    array_push($coaarray2, [
                        "acctcode" => $xacctcode,
                        "acctname" => $xacctname
                    ]);
                }
            }
        }

        if (count($coaarray1) <= 0) {
            return response()->json(['message' => 'No record found.', 'data' => null], 404);
        }


        $tempcode = "";
        $advgtotal = 0;

        $back_over_draft = FinGlBackoverdraft::where('brcode', $brcode)
            ->first();

        if (!empty($back_over_draft)) {
            $acctname = empty($back_over_draft->particulars) ? '' : trim($back_over_draft->particulars);

            $cutoff_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $brcode)
                ->first();

            if (!empty($cutoff_bod)) {
                $mtotal = empty($cutoff_bod->amount) ? 0 : floatval($cutoff_bod->amount);
            }

            $current_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $brcode)
                ->first();

            if (!empty($current_bod)) {
                $mtotal1 = empty($current_bod->amount) ? 0 : floatval($current_bod->amount);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray1, [
                    "acctcode" => "",
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $mtotal,
                    "total1" => $mtotal1,
                    "total2" => $mtotal2
                ]);
            }
        }


        foreach ($coaarray1 as $row1) {

            $acctcode = trim($row1["acctcode"]);
            $acctname = trim($row1["acctname"]);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            $date_details = [
                'cutoffdate' => $start_period,
                'nextcutoffdate' => $end_period,
                'comparativedate' => $comparativedate,
                'comparative' => $comparative,
                'currentyear' => $currentyear,
                'previousyear' => $previousyear
            ];

            // CONDITION OF ACCOUNT CODES FOR UGP AND MTOTAL
            $this->checkAccountCode($acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1);

            if ($brcode == '019') {
                $JvDvBodyDetail = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', $jvnumcurrent)
                    ->first();

                $jvtotal1 = empty($JvDvBodyDetail) ? 0 : floatval($JvDvBodyDetail->total_bal);

                if ($jvtotal1 == 0) {
                    $JvBody = tJvDvBody::select(DB::raw('SUM(credit) as total_bal'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', $jvnumcurrent)
                        ->first();

                    $jvtotal1 = empty($JvBody) ? 0 : floatval($JvBody->total_bal);
                }

                if ($jvtotal1 > 0) {
                    if ($currentyear <= 2019) $mtotal -= $jvtotal1;
                }

                $JvDvBodyDetail2 = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_bal'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', $jvnumprevious)
                    ->first();

                $jvtotal2 = empty($JvDvBodyDetail2) ? 0 : floatval($JvDvBodyDetail2->total_bal);

                if ($jvtotal2 == 0) {
                    $JvBody = tJvDvBody::select(DB::raw('SUM(credit) as total_bal'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', $jvnumprevious)
                        ->first();

                    $jvtotal2 = empty($JvBody) ? 0 : floatval($JvBody->total_bal);
                }

                if ($jvtotal2 > 0) {
                    $mtotal1 -= $jvtotal2;
                }
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                if ($acctcode == '200 100' || $acctcode == '200 200' || $acctcode == '200 300' || $acctcode == '200 500' || $acctcode == '200 600') {

                    array_push($disarray1, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                } else if ($acctcode == '200 400') {
                    // CURRENT / NON-CURRENT SEPARATOR
                    // if (round(floatval($comparemtotal+$non_current)) == round(floatval($mtotal))) {
                    // $mtotal = $comparemtotal;
                    $xmtotal1 = $mtotal1;
                    $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                    $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                    if (floatval($compareugp) != floatval($mtotal)) {
                        $JvDvBody = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                            ->where('brcode', $brcode)
                            ->where('acctcode', '200 400-01')
                            ->whereIn('jvnumber', $jvugpadj)
                            ->where('brcode', $brcode)
                            ->first();

                        $compareugp += empty($JvDvBody) ? 0 : floatval($JvDvBody->total_ajd);
                    }

                    if (floatval($compareugp) == floatval($mtotal)) {
                        // CURRENT YEAR
                        $Contrec = Contrec::select(
                            'areaid as ai',
                            'areaname as an',
                            'contyr as yr',
                            DB::raw('sum(v_current) as c'),
                            DB::raw('sum(non_current) as nc'),
                            DB::raw('sum(v_current + non_current) as total_bal')
                        )
                            ->where('brcode', $brcode)
                            ->where('cutoffdate', $start_period)
                            ->groupBy('contyr', 'areaid', 'areaname')
                            ->orderBy('areaname')
                            ->orderBy('contyr')
                            ->get();

                        if (count($Contrec) > 0) {
                            // RESERVED FOR ADJUSTMENT OF UGP JV#CURRENT_YR-12-197
                            $ugpyr = Contrec::where('brcode', $brcode)
                                ->where('contyr', $currentyear)
                                ->where('cutoffdate', $start_period)
                                ->get();

                            $ugpadjcnt = empty($rsugpadj) ? 0 : $rsugpadj->ugpyr;

                            $rsjvugp = tJvDvBody::select(DB::raw('sum(credit - debit) as total_ajd'))
                                ->where('brcode', $brcode)
                                ->where('acctcode', '200 400-01')
                                ->whereIn('jvnumber', $jvugpadj)
                                ->first();

                            $total_ajd = empty($rsjvugp) ? 0 : floatval($rsjvugp->total_ajd);
                            $addugp = floatval($total_ajd / $ugpadjcnt);

                            foreach ($Contrec as $rscrm) {
                                $areaid = trim($rscrm->ai);
                                $areaname = trim($rscrm->an);
                                $yr = trim($rscrm->yr);
                                $xmtotal = floatval($rscrm->c);

                                // UGP TOTAL
                                $rsugp = Contrec::whereAnyselect(
                                    DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                                    'gpr'
                                )
                                    ->where('brcode', $brcode)
                                    ->where('areaid', $areaid)
                                    ->where('contyr', $yr)
                                    ->where('cutoffdate', $start_period)
                                    ->first();

                                $mtotal2 = empty($rsugp) ? 0 : floatval($rsugp->ugp);
                                $gpr = empty($rsugp) ? 0 : floatval($rsugp->gpr);

                                // UGP GPR
                                if ($gpr == 0) {
                                    $rsgpr = areaGPR::select('gpr')
                                        ->where('areaid', $areaid)
                                        ->where('nyear', '>=', $yr)
                                        ->orderBy('nyear')
                                        ->first();

                                    $gpr = empty($rsgpr) ? 0 : floatval($rsgpr->gpr);
                                }

                                if ($currentyear == $yr && $ugpadjcnt > 0 && $total_ajd != 0) {
                                    $mtotal2 += $addugp;
                                }

                                if ($mtotal2 > 0) {
                                    $chkcurrent = round(floatval($xmtotal * 0.90 * $gpr), 2);
                                    $xchkcurrent = round(floatval($mtotal2 - $chkcurrent), 2);
                                    if ($xchkcurrent < 100) {
                                        $chkcurrent += $xchkcurrent;
                                    }
                                    $tcurrent += $chkcurrent;
                                }
                            }
                        }

                        // CURRENT
                        $mtotal = $tcurrent;
                        // NON-CURRENT
                        $tnoncurrent = floatval($compareugp - $mtotal);

                        // PREVIOUS YEAR
                        if ($previousyear <= 2018) {
                            $xmtotal1 = $mtotal1;
                            $mtotal1 = floatval($xmtotal1 * 0.65);
                            $tnoncurrent1 = floatval($xmtotal1 * 0.35);
                        } else {
                            // CURRENT / NON-CURRENT SEPARATOR
                            if (round(floatval($compareugp1)) != round(floatval($mtotal1))) {
                                $rsaddjvugp = tJvDvBody::select(DB::raw('sum(credit - debit) as total_ajd'))
                                    ->where('brcode', $brcode)
                                    ->where('acctcode', '200 400-01')
                                    ->whereIn('jvnumber', $jvugpadj1)
                                    ->first();

                                $compareugp1 += empty($rsaddjvugp) ? 0 : floatval($rsaddjvugp->Fields['total_ajd']->value);
                            }

                            if (round(floatval($compareugp1)) == round(floatval($mtotal1))) {
                                $rscrm = Contrec::select(
                                    'areaid as ai',
                                    'areaname as an',
                                    'contyr as yr',
                                    DB::raw('sum(v_current) as c'),
                                    DB::raw('sum(non_current) as nc'),
                                    DB::raw('sum(v_current + non_current) as total_bal')
                                )
                                    ->where('brcode', $brcode)
                                    ->where('cutoffdate', $comparative)
                                    ->groupBy('contyr', 'areaid', 'areaname')
                                    ->orderBy('areaname')
                                    ->orderBy('contyr')
                                    ->get();

                                if (!empty($rscrm)) {
                                    // RESERVED FOR ADJUSTMENT OF UGP JV#PREVIOUS_YR-12-197
                                    $rsugpadj = Contrec::select(DB::raw('count(contyr'))
                                        ->where('brcode', $brcode)
                                        ->where('contyr', $previousyear)
                                        ->where('cutoffdate', $comparative)
                                        ->first();

                                    $ugpadjcnt1 = empty($rsugpadj) ? 0 : $rsugpadj->ugpyr;

                                    $rsjvugp = Contrec::select(DB::raw('sum(credit - debit) as total_ajd'))
                                        ->where('brcode', $brcode)
                                        ->where('acctcode', '200 400-01')
                                        ->whereIn('jvnumber', $jvugpadj1)
                                        ->first();

                                    $total_ajd1 = empty($rsjvugp) ? 0 : floatval($rsjvugp->total_ajd);
                                    $addugp1 = $total_ajd1 / $ugpadjcnt1;

                                    while (!$rscrm) {
                                        $areaid = trim($rscrm->Fields['ai']->value);
                                        $areaname = trim($rscrm->Fields['an']->value);
                                        $yr = trim($rscrm->Fields['yr']->value);
                                        $xmtotal1 = floatval($rscrm->Fields['c']->value);

                                        // UGP TOTAL
                                        $rsugp = Contrec::select(
                                            DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                                            'gpr'
                                        )
                                            ->where('brcode', $brcode)
                                            ->where('areaid', $areaid)
                                            ->where('contyr', $yr)
                                            ->where('cutoffdate', $comparative)
                                            ->first();

                                        $gpr1 = empty($rsugp) ? 0 : floatval($rsugp->gpr);

                                        // UGP GPR
                                        if ($gpr1 == 0) {
                                            $rsgpr = areaGPR::where('areaid', $areaid)
                                                ->where('nyear', '>=', $yr)
                                                ->orderBy('nyear')
                                                ->first();

                                            $gpr1 = empty($rsgpr) ? 0 : floatval($rsgpr->gpr);
                                        }

                                        if ($previousyear == $yr && $ugpadjcnt1 > 0 && $total_ajd1 != 0) {
                                            $mtotal2 += $addugp1;
                                        }

                                        if ($mtotal2 > 0) {
                                            $chkcurrent1 = round(floatval($xmtotal1 * 0.90 * $gpr1), 2);
                                            $xchkcurrent1 = round(floatval($mtotal2 - $chkcurrent1), 2);
                                            if ($xchkcurrent1 < 100) {
                                                $chkcurrent1 += $xchkcurrent1;
                                            }
                                            $tcurrent1 += $chkcurrent1;
                                        }
                                    }

                                    // CURRENT
                                    $mtotal1 = $tcurrent1;
                                    // NON-CURRENT
                                    $tnoncurrent1 = floatval($compareugp1 - $mtotal1);
                                }
                            }
                        }

                        //FINAL OUTPUT
                        $tnoncurrent2 = floatval($tnoncurrent - $tnoncurrent1);
                        $mtotal2 = floatval($mtotal - $mtotal1);

                        array_push($disarray2, [
                            "acctcode" => $acctcode,
                            "acctname" => $acctname,
                            "subacctname" => $acctname,
                            "total" => $tnoncurrent,
                            "total1" => $tnoncurrent1,
                            "total2" => $tnoncurrent2
                        ]);
                    }
                    array_push($disarray1, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                } else {
                    array_push($disarray2, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
                }
            }
        }

        foreach ($coaarray2 as $row2) {
            $acctcode = trim($row2['acctcode']);
            $acctname = trim($row2['acctname']);

            $acctcode = trim($row2["acctcode"]);
            $acctname = trim($row2["acctname"]);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $end_period)
                ->first();

            $xtotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            $xtotal2 = floatval($xtotal - $xtotal1);

            if ($xtotal != 0 || $xtotal1 != 0 || $xtotal2 != 0) {
                array_push($disarray3, [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $xtotal,
                    "total1" => $xtotal1,
                    "total2" => $xtotal2
                ]);
            }
        }

        foreach ($coaarray3 as $row3) {
            $acctcode = trim($row3["acctcode"]);
            $acctname = trim($row3["acctname"]);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $end_period)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $ytotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            if ($currentyear > 2017) {
                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $currentyear)
                    ->where('cutoffdate', '<=', $start_period)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal = empty($query) ? 0 : floatval($query->total_bal);

                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $previousyear)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal1 = empty($query) ? 0 : floatval($query->total_bal);

                if ($xcetotal1 != 0) {
                    if ($brcode == '011' && $brcode == '018' && $brcode == '019') {
                        $xtotal1 += $xcetotal1;
                    }
                }

                $xcetotal2 = floatval($xcetotal - $xcetotal1);

                array_push($disarray5, [
                    "acctcode" => $acctcode,
                    "acctname" => "NET INCOME / LOSS",
                    "subacctname" => "NET INCOME / LOSS",
                    "total" => $xcetotal,
                    "total1" => $xcetotal1,
                    "total2" => $xcetotal2
                ]);
            }

            $xtotal2 = floatval($xtotal - $xtotal1);
            $acctname = $acctname . ' - BEGINNING';

            array_push($disarray4, [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "subacctname" => $acctname,
                "total" => $xtotal,
                "total1" => $xtotal1,
                "total2" => $xtotal2
            ]);

            if ($xtotal != $ytotal) {
                $acctname = 'PRIOR PERIOD ADJUSTMENTS';
                $jvtotal = floatval($ytotal - $xtotal);
                $jvtotal1 = 0;
                $jvtotal2 = floatval($jvtotal - $jvtotal1);

                array_push($disarray4, [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "subacctname" => $acctname,
                    "total" => $jvtotal,
                    "total1" => $jvtotal1,
                    "total2" => $jvtotal2
                ]);
            }
        }

        $header = [
            'date_display1' => $date_display1,
            'date_display2' => $date_display2,
            'BusName' => $brach_details->BusName,
            'draft' => $draft
        ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.FinancialStatement.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('Balance_Sheet_Liabilities_Closing_' . $start_period . ".pdf");
    }
}
