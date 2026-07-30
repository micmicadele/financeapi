<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition;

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
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class BalanceSheetLiabilitiesCtrl extends Controller
{
    public function getBranchDetails($brcode)
    {
        $branch_details = LBBranch::where('brcode', $brcode)->first();
        $branch_details->BusName = strtoupper(trim($branch_details->BusName));
        return $branch_details;
    }

    // COMPUTE LIABILITIES FROM GENERAL LEDGER
    public function computeLiabilitiesFromGL($brcode, $acctcode, $date_details, $coaarray2, &$disarray3)
    {
        foreach ($coaarray2 as $row2) {
            $acctcode = trim($row2["acctcode"]);
            $acctname = trim($row2["acctname"]);

            $nextcutoff_gl = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where('cutoffdate', $date_details['nextcutoffdate'])
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->first();
            $nextcutoff_total = empty($nextcutoff_gl) ? 0 : floatval($nextcutoff_gl->total_balance);

            $comparative_gl = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where('cutoffdate', $date_details['comparativedate'])
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->first();
            $comparative_total = empty($comparative_gl) ? 0 : floatval($comparative_gl->total_balance);

            $total_liabilities = floatval($nextcutoff_total - $comparative_total);

            if ($nextcutoff_total != 0 || $comparative_total != 0 || $total_liabilities != 0) {
                array_push($disarray3, [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'subacctname' => $acctname,
                    'total' => $nextcutoff_total,
                    'total1' => $comparative_total,
                    'total2' => $total_liabilities
                ]);
            }
        }
    }

    // COMPUTE STOCKHOLDERS EQUITY FROM GENERAL LEDGER
    public function computeStockHoldersEquityFromGL($brcode, $acctcode, $date_details, $coaarray3, &$disarray4, &$disarray5)
    {
        foreach ($coaarray3 as $row3) {
            $acctcode = trim($row3["acctcode"]);
            $acctname = trim($row3["acctname"]);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $date_details['nextcutoffdate'])
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $ytotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::where('brcode', $brcode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $date_details['comparativedate'])
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            if ($date_details['currentyear'] > 2017) {
                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $date_details['currentyear'])
                    ->where('cutoffdate', '<=', $date_details['cutoffdate'])
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal = empty($query) ? 0 : floatval($query->total_bal);

                $query = tFin_Cummulative_Sharing::where('brcode', $brcode)
                    ->whereYear('cutoffdate', $date_details['previousyear'])
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal1 = empty($query) ? 0 : floatval($query->total_bal);

                if ($xcetotal1 != 0) {
                    // if($brcode == '011') { $xtotal1 -= $xcetotal1; }
                    // NOTE: reproduces legacy balsheet_liabities_print--.php:472 exactly, including
                    // its impossible condition (a brcode can't equal '011' and '018' and '019' at
                    // once), so this branch never fires -- matches truth for the "default" print,
                    // which is the only variant with this literal condition.
                    //
                    // This method is ALSO called from generateBalanceSheetLiabilitiesAfterClosing()
                    // and generateBalanceSheetLiabilitiesConsolidated(), whose own legacy truth
                    // (balsheet_liabities_print2--.php:464, print3--.php:422) uses a DIFFERENT,
                    // working condition instead: `($xcetotal1!=0) && ($BrCode=='018' || $BrCode=='019'))
                    //     { $xtotal1 += $xcetotal1; }`. Because this shared method reuses the
                    // default's dead condition for all three callers, AfterClosing and Consolidated
                    // are silently missing that 018/019 adjustment. Left undecided pending a call on
                    // whether to parameterize this method per print variant.
                    if ($brcode == '011' && $brcode == '018' && $brcode == '019') {
                        $xtotal1 += $xcetotal1;
                    }
                }

                $xcetotal2 = floatval($xcetotal - $xcetotal1);

                array_push($disarray5, [
                    'acctcode' => $acctcode,
                    'acctname' => "NET INCOME / LOSS",
                    'subacctname' => "NET INCOME / LOSS",
                    'total' => $xcetotal,
                    'total1' => $xcetotal1,
                    'total2' => $xcetotal2
                ]);
            }

            if ($date_details['currentmonth'] == '01' && ($brcode == '002' || $brcode == '018' || $brcode == '019')) {
                // ORIGINAL VALUE FOR DEFINED brcode = $ytotal;
                $xtotal = $xtotal1;
            } else {
                if ($brcode == '002' || $brcode == '018' || $brcode == '019') {
                    $xtotal = $xtotal1;
                } else {
                    $xtotal = floatval($xtotal1 + $xcetotal1);
                }
            }

            $xtotal2 = floatval($xtotal - $xtotal1);

            // ORIGINAL CODE
            // AS PER SIR ELY MOTHER BRANCHES SHOULD RETAIN THE DEDUCTIVBLES FROM PREVIOUS YEAR
            // if ($currentmonth == '01' && ($brcode == "011" || $brcode == "004")) {

            if (($brcode == "011" || $brcode == "004")) {

                $jvlocal = $date_details['previousyear'] . '-12-204';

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
                'acctcode' => $acctcode,
                'acctname' => $acctname,
                'subacctname' => $acctname,
                'total' => $xtotal,
                'total1' => $xtotal1,
                'total2' => $xtotal2
            ]);

            $lcbookyear = date("Y", strtotime($date_details['cutoffdate']));
            $lnbookyear = intval(date("Y", strtotime($date_details['cutoffdate'])));
            $lcbeforemonth = date("Y-m", strtotime($date_details['cutoffdate']));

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
                ->where('tdvhead.dvdate', '<=', $date_details['nextcutoffdate'])
                ->selectRaw('SUM(tdvbody.credit - tdvbody.debit) as cumu2')
                ->first();

            $prio2 = empty($query1) ? 0 : floatval($query1->cumu2);
            $prioall = floatval($prio + $prio2);

            if ($prioall <> 0) {
                $acctname = 'PRIOR PERIOD ADJUSTMENTS';
                $jvtotal = $prioall;
                $jvtotal1 = 0;
                $jvtotal2 = $prioall;

                array_push($disarray4, [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'subacctname' => $acctname,
                    'total' => $jvtotal,
                    'total1' => $jvtotal1,
                    'total2' => $jvtotal2
                ]);
            }
        }
    }

    // CONTREC COMPUTATION
    // NOTE: legacy (balsheet_liabities_print--.php) has two structurally distinct blocks for
    // this computation -- a "current year" pass keyed off $currentyear/$jvugpadj (~line 310)
    // and a separate "previous year" pass keyed off $previousyear/$jvugpadj1 (~line 390), each
    // with its own SQL. This method merges both into one shared implementation, but every call
    // site (both the "current" and "previous" passes) always passes the current-year $jvugpadj
    // and $comparative (a date) as $use_year -- never the previously-computed $jvugpadj1, and
    // never a bare year for $use_year. Concretely: the $use_year == $yr comparison at the
    // per-area adjustment below (comparing a date string like '2023-12-01' to a contyr like
    // '2023') can never be true, so that adjustment silently never applies, and the
    // previous-year JV adjustment ($jvugpadj1) is never wired in at all. Fixing this needs
    // either a second call variant or an extra parameter pair per pass, not a one-line change --
    // left undecided pending a call on how to extend this method.
    public function computeUGPTotal($brcode, $date_details,  $jvugpadj, $use_year, &$tcurrent, &$mtotal2)
    {
        $fetch_contrec = Contrec::select(
            DB::raw('areaid as ai'),
            DB::raw('areaname as an'),
            DB::raw('contyr as yr'),
            DB::raw('SUM(v_current) as c'),
            DB::raw('SUM(non_current) as nc'),
            DB::raw('SUM(v_current + non_current) as total_bal')
        )
            ->where('brcode', $brcode)
            ->where('cutoffdate', $date_details['cutoffdate'])
            ->groupBy('contyr', 'areaid', 'areaname')
            ->orderBy('areaname')
            ->orderBy('contyr')
            ->get();

        if ($fetch_contrec->isNotEmpty()) {
            // RESEVED FOR ADJUSTMENT OF UGP JV#CURRENT_YR-12-197
            $reserved_adj_ugp = Contrec::select(DB::raw('count(contyr) as ugpyr'))
                ->where('brcode', $brcode)
                ->where('contyr', $date_details['currentyear'])
                ->where('cutoffdate', $date_details['cutoffdate'])
                ->first();
            $ugp_adj_count = empty($reserved_adj_ugp->ugpyr) ? 0 : $reserved_adj_ugp->ugpyr;

            $reserve_ugp_adj = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_adjustment'))
                ->where('acctcode', '200 400-01')
                ->whereIn('jvnumber', [$jvugpadj])
                ->where('brcode', $brcode)
                ->first();
            $total_adjustment = empty($reserve_ugp_adj) ? 0 : floatval($reserve_ugp_adj->total_adjustment);

            $addugp = $ugp_adj_count > 0 ? $total_adjustment / $ugp_adj_count : 0;

            foreach ($fetch_contrec as $row) {
                $areaid = trim($row['ai']);
                $areaname = trim($row['an']);
                $yr = trim($row['yr']);
                $xmtotal = floatval($row['c']);

                // UGP TOTAL
                $ugp_contrec = Contrec::select(
                    DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                    'gpr'
                )
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('contyr', $yr)
                    ->where('cutoffdate', $date_details['comparative'])
                    ->first();

                $mtotal2 = empty($ugp_contrec) ? 0 : floatval($ugp_contrec->ugp);
                $gpr = empty($ugp_contrec) ? 0 : floatval($ugp_contrec->gpr);

                // UGP GPR
                if ($gpr == 0) {
                    $rsgpr = areaGPR::where('areaid', $areaid)
                        ->where('nyear', '>=', $yr)
                        ->orderBy('nyear')
                        ->first();

                    $gpr = empty($rsgpr) ? '0' : floatval($rsgpr->gpr);
                }

                if ($use_year == $yr && $ugp_adj_count > 0 && $total_adjustment != 0) {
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
    }

    public function computeJvDetails($fp_type, $brcode, $acctcode, $date_details, $jvnumcurrent, $jvnumprevious, &$mtotal, &$mtotal1, &$mtotal2)
    {
        if ($fp_type == "before") {
            if ($brcode == '019') {
                $current_jvdv = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumcurrent])
                    ->first();
                $jvtotal1 = empty($current_jvdv) ? 0 : floatval($current_jvdv->total_balance);

                if ($jvtotal1 == 0) {
                    $current_jvbody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumcurrent])
                        ->where('brcode', $brcode)
                        ->first();
                    $jvtotal1 = empty($current_jvbody) ? 0 : floatval($current_jvbody->total_balance);
                }

                if ($jvtotal1 > 0) {
                    if ($date_details['currentyear'] <= 2019) $mtotal -= $jvtotal1;
                }

                $previous_jvdv = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumprevious])
                    ->where('brcode', $brcode)
                    ->first();

                $jvtotal2 = empty($previous_jvdv) ? 0 : floatval($previous_jvdv->total_balance);

                if ($jvtotal2 == 0) {
                    $previous_jvbody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumprevious])
                        ->first();

                    $jvtotal2 = empty($previous_jvbody) ? 0 : floatval($previous_jvbody->total_balance);
                }

                if ($jvtotal2 > 0) {
                    $mtotal1 -= $jvtotal2;
                }
            }
        } else if ($fp_type == "after") {
            if ($brcode == '002' || $brcode == '018' || $brcode == '019') {
                $current_jvdv = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumcurrent])
                    ->first();

                $jvtotal1 = empty($current_jvdv) ? 0 : floatval($current_jvdv->total_balance);

                if ($jvtotal1 == 0) {
                    $current_jvbody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumcurrent])
                        ->where('brcode', $brcode)
                        ->first();

                    $jvtotal1 = empty($current_jvbody) ? 0 : floatval($current_jvbody->total_balance);
                }

                if ($date_details['currentyear'] > 2020 && $brcode != "019") {
                    $mtotal += $jvtotal1;
                }

                $previous_jvdv = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumprevious])
                    ->where('brcode', $brcode)
                    ->first();

                $jvtotal2 = empty($previous_jvdv) ? 0 : floatval($previous_jvdv->total_balance);

                if ($jvtotal2 == 0) {
                    $previous_jvbody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumprevious])
                        ->first();

                    $jvtotal2 = empty($previous_jvbody) ? 0 : floatval($previous_jvbody->total_balance);
                }

                if ($date_details['previousyear'] > 2019 && $brcode != "002") {
                    if ($jvtotal2 < 0) {
                        $jvtotal2 *= -1;
                        $mtotal1 += $jvtotal2;
                    } else {
                        $mtotal1 -= $jvtotal2;
                    }
                }
            }
        }

        $mtotal2 = floatval($mtotal - $mtotal1);
    }

    // ACCOUNT CODE 200
    public function getLiabilitiesCoa(&$coaarray1)
    {
        for ($i = 100; $i < 3000; $i++) {
            $xacctcode = '200 ' . $i;
            $coa = LBCoa::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa)) {
                $xacctname = trim($coa->acctname);

                array_push($coaarray1, [
                    'acctcode' => $xacctcode,
                    'acctname' => $xacctname
                ]);
            }
        }

        if (count($coaarray1) <= 0) {
            return response()->json(['message' => 'No record found.', 'data' => null], 400);
        }
    }

    // ACCOUNT CODE 300
    public function getShareholdersEquityCoa(&$coaarray2, &$coaarray3)
    {
        for ($i = 100; $i <= 3000; $i++) {
            $xacctcode = "300 " . $i;
            $coa_query1 = lbCoA::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query1)) {
                $xacctname = (trim($coa_query1->acctname));

                if ($xacctcode == "300 700") {
                    array_push($coaarray3, [
                        'acctcode' => $xacctcode,
                        'acctname' => $xacctname
                    ]);
                } else {
                    array_push($coaarray2, [
                        'acctcode' => $xacctcode,
                        'acctname' => $xacctname
                    ]);
                }
            }
        }
    }

    public function BankOverDraft($brcode, $date_details, &$disarray1)
    {
        $backover_draft = FinGlBackoverdraft::select('particulars')
            ->where('brcode', $brcode)
            ->first();

        if (!empty($backover_draft)) {
            $acctname = empty($backover_draft->particulars) ? '' : trim($backover_draft->particulars);

            $cutoff_bod = FinGlBackoverdraft::where('brcode', $brcode)
                ->whereDate('cutoffdate', $date_details['cutoffdate'])
                ->first();
            $cutoff_total = empty($cutoff_bod->amount) ? 0 : floatval($cutoff_bod->amount);

            $current_bod = FinGlBackoverdraft::where('brcode', $brcode)
                ->whereDate('cutoffdate', $date_details['comparative'])
                ->first();
            $current_total = empty($current_bod->amount) ? 0 : floatval($current_bod->amount);

            $total_amount = floatval($cutoff_total - $current_total);

            if ($cutoff_total != 0 || $current_total != 0 || $total_amount != 0) {
                array_push($disarray1, [
                    'acctcode' => "",
                    'acctname' => $acctname,
                    'subacctname' => $acctname,
                    'total' => $cutoff_total,
                    'total1' => $current_total,
                    'total2' => $total_amount
                ]);
            }
        }
    }

    public function checkGeneralLedger(&$draft, $brcode, $start_period)
    {
        // NOTE: legacy (balsheet_liabities_print--.php:52) uses `SELECT top(1) posted ...`
        // with no ORDER BY -- an undefined-order pick when a period has multiple GL trans rows.
        // Matching that exactly (no orderBy) rather than picking a specific row deterministically.
        $general_ledger = tFin_GlTrans::select('posted')
            ->whereDate('cutoffdate', $start_period)
            ->where('brcode', $brcode)
            ->first();

        if (empty($general_ledger)) {
            return response()->json(['message' => 'Transactions must first be posted to GL!'], 400);
        }

        if (intval($general_ledger->posted) == 0) {
            $draft = '(DRAFT ONLY)';
        }
    }

    public function computation($fp_type, $acctcode, $brcode, $date_details, &$cutoff_total_ugp, &$comparative_total_ugp, &$mtotal, &$mtotal1, &$mtotal2)
    {
        $xmtotal1 = 0;

        // NOTE: legacy (balsheet_liabities_print--.php:153) restricts this branch to an explicit
        // set of 7 codes, not "any 200-prefixed code except 400/900/1000". Using the broad
        // prefix test previously left 200 1100/1500/1600 unmatched by any branch (7-char vs
        // 8-char SUBSTRING mismatch below), so those accounts always summed to zero.
        if (in_array($acctcode, ["200 100", "200 200", "200 300", "200 500", "200 600", "200 700", "200 800"])) {
            $gl_nextcutoff = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->whereDate('cutoffdate', $date_details['nextcutoffdate'])
                ->where('brcode', $brcode)
                ->first();

            $mtotal = empty($gl_nextcutoff->total_balance) ? 0 : floatval($gl_nextcutoff->total_balance);

            $gl_comparative = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->whereDate('cutoffdate', $date_details['comparativedate'])
                ->where('brcode', $brcode)
                ->first();

            $mtotal1 = empty($gl_comparative) ? 0 : floatval($gl_comparative->total_balance);
        } else if ($acctcode == "200 400") {
            $gl_nextcutoff = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->whereDate('cutoffdate', $date_details['nextcutoffdate'])
                ->where('brcode', $brcode)
                ->first();

            $mtotal = empty($gl_nextcutoff->total_balance) ? 0 : floatval($gl_nextcutoff->total_balance);

            $gl_comparative = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                ->whereDate('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($gl_comparative) ? 0 : floatval($gl_comparative->total_balance);

            $tugp_cutoff = Contrec::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as total_ugp'))
                ->whereDate('cutoffdate', $date_details['cutoffdate'])
                ->where('brcode', $brcode)
                ->first();

            $cutoff_total_ugp = empty($tugp_cutoff) ? 0 : floatval($tugp_cutoff->total_ugp);

            $tugp_comparative =  Contrec::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as total_ugp'))
                ->whereDate('cutoffdate', $date_details['comparative'])
                ->where('brcode', $brcode)
                ->first();

            $comparative_total_ugp = empty($tugp_comparative) ? 0 : floatval($tugp_comparative->total_ugp);
        } else if ($acctcode == "200 900" || $acctcode == "200 1000") {

            if ($fp_type == "before") {
                $gl_cutoff = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                    ->where('cutoffdate', $date_details['nextcutoffdate'])
                    ->where('brcode', $brcode)
                    ->first();
            } else if ($fp_type == "after") {
                $gl_cutoff = TFINGeneralLedger::select(DB::raw('SUM(credit) as total_balance'))
                    ->where('brcode', $brcode)
                    ->where(function ($query) {
                        $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                            ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900')
                            ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900');
                    })
                    ->where('cutoffdate', $date_details['nextcutoffdate'])
                    ->first();
            } else {
                if ($brcode == "003" || $brcode == "020") {
                    $gl_cutoff = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                        ->where('cutoffdate', $date_details['nextcutoffdate'])
                        ->where('brcode', $brcode)
                        ->first();
                } else {
                    $gl_cutoff = TFINGeneralLedger::select(DB::raw('SUM(credit) as total_balance'))
                        ->where('brcode', $brcode)
                        ->where(function ($query) {
                            $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                                ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900')
                                ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900');
                        })
                        ->where('cutoffdate', $date_details['nextcutoffdate'])
                        ->first();
                }
            }

            $mtotal = empty($gl_cutoff) ? 0 : floatval($gl_cutoff->total_balance);

            $gl_comparative = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where('brcode', $brcode)
                ->where(function ($query) {
                    $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                        ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900');
                })
                ->where('cutoffdate', $date_details['comparativedate'])
                ->first();

            $mtotal1 = empty($gl_comparative) ? 0 : floatval($gl_comparative->total_balance);

            // NOTE: legacy has this mother-branch (011/004) JV deduction only in the default
            // print (balsheet_liabities_print--.php:190) -- print1/print2/print3 (before/after/
            // consolidated) never have it. The old `!$fp_type` term only gated the "004" side
            // due to && binding tighter than ||, so brcode 011 incorrectly applied this deduction
            // in before/after/consolidated too. Gate the whole condition on !$fp_type instead.
            if (!$fp_type && ($brcode == "011" || $brcode == "004")) {
                $jvnumber = $date_details['previousyear'] . '-12-204';

                $jv_details = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_balance'))
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                    ->where('jvnumber', $jvnumber)
                    ->where('brcode', $brcode)
                    ->first();

                $deduct_from_total = empty($jv_details) ? 0 : floatval($jv_details->total_balance);
                $mtotal1 += $deduct_from_total;
            }

            // SAME AS PRINT, PRINT1 AND PRINT2
            if ($date_details['currentyear'] <= 2017) {
                $gl_plus_debit = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_balance'))
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                    ->where('cutoffdate', $date_details['comparativedate'])
                    ->where('debit', '>', 0)
                    ->where('brcode', $brcode)
                    ->first();

                $mtotal1 += empty($gl_plus_debit) ? 0 : floatval($gl_plus_debit->total_balance);

                $gl_comparative = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_balance'))
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                    ->where('cutoffdate', $date_details['comparativedate'])
                    ->where('brcode', $brcode)
                    ->first();

                $xmtotal1 += empty($gl_comparative) ? 0 : floatval($gl_comparative->total_balance);
                $ymtotal1 = floatval(str_replace('-', '', $xmtotal1));
                $mtotal1 += $ymtotal1;
            }
        } else {
            $gl_next_cutoff = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                ->where('cutoffdate', $date_details['nextcutoffdate'])
                ->where('brcode', $brcode)
                ->first();

            $mtotal = empty($gl_next_cutoff) ? 0 : floatval($gl_next_cutoff->total_balance);

            $gl_comparative_date = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_balance'))
                ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                ->where('cutoffdate', $date_details['comparativedate'])
                ->where('brcode', $brcode)
                ->first();

            $mtotal1 = empty($gl_comparative_date) ? 0 : floatval($gl_comparative_date->total_balance);
        }

        $mtotal2 = floatval($mtotal - $mtotal1);
    }

    public function generateBalanceSheetLiabilites($brcode, $cutoff)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $start_period = date('Y-m-1', strtotime($cutoff));
        $end_period = date('Y-m-t', strtotime($cutoff));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($start_period)));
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

        $date_details = [
            'cutoffdate' => $start_period,
            'nextcutoffdate' => $nextcutoffdate,
            'comparativedate' => $comparativedate,
            'comparative' => $comparative,
            'currentyear' => $currentyear,
            'previousyear' => $previousyear,
            'currentmonth' => $currentmonth,
        ];

        $tcurrent = $tcurrent1 = 0;

        try {
            $branch_details = $this->getBranchDetails($brcode);
            $this->checkGeneralLedger($draft, $brcode, $start_period);
            $this->getLiabilitiesCoa($coaarray1);
            $this->getShareholdersEquityCoa($coaarray2, $coaarray3);
            $this->BankOverDraft($brcode, $date_details, $disarray1);

            $tnoncurrent = 0;
            $tempcode = "";
            $advgtotal = 0;

            foreach ($coaarray1 as $row1) {

                $acctcode = trim($row1["acctcode"]);
                $acctname = trim($row1["acctname"]);
                $left = strlen($acctcode);
                $subleft = intval($left + 3);
                $dis_advances = '';

                // CONDITION OF ACCOUNT CODES FOR UGP AND MTOTAL
                $this->computation(null, $acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1, $mtotal2);

                if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {

                    if ($acctcode == "200 100" || $acctcode == "200 200" || $acctcode == "200 300" || $acctcode == "200 500" || $acctcode == "200 600") {
                        array_push($disarray1, [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'subacctname' => $acctname,
                            'total' => $mtotal,
                            'total1' => $mtotal1,
                            'total2' => $mtotal2
                        ]);
                    } else if ($acctcode == "200 400") {
                        $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                        $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                        if (floatval($compareugp) != floatval($mtotal)) {

                            $add_jv_ugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                ->where('brcode', $brcode)
                                ->where('acctcode', '200 400-01')
                                ->whereIn('jvnumber', [$jvugpadj])
                                ->first();

                            $compareugp += empty($add_jv_ugp) ? 0 : floatval($add_jv_ugp->total_ajd);
                        }


                        if (floatval($compareugp) == floatval($mtotal)) {
                            // UGP TOTAL
                            $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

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
                                    $rsaddjvugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                        ->where('brcode', $brcode)
                                        ->where('acctcode', '200 400-01')
                                        ->whereIn('jvnumber', [$jvugpadj1])
                                        ->first();

                                    $compareugp1 += empty($rsaddjvugp) ? 0 : floatval($rsaddjvugp->total_ajd);
                                }

                                if (round(floatval($compareugp1)) == round(floatval($mtotal1))) {

                                    $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

                                    // CURRENT
                                    $mtotal1 = $tcurrent1;
                                    // NON-CURRENT
                                    $tnoncurrent1 = floatval($compareugp1 - $mtotal1);
                                }
                            }

                            // FINAL OUTPUT
                            $tnoncurrent2 = floatval($tnoncurrent - $tnoncurrent1);
                            $mtotal2 = floatval($mtotal - $mtotal1);

                            array_push($disarray2, [
                                'acctcode' => $acctcode,
                                'acctname' => $acctname,
                                'subacctname' => $acctname,
                                'total' => $tnoncurrent,
                                'total1' => $tnoncurrent1,
                                'total2' => $tnoncurrent2
                            ]);
                        }

                        array_push($disarray1, [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'subacctname' => $acctname,
                            'total' => $mtotal,
                            'total1' => $mtotal1,
                            'total2' => $mtotal2
                        ]);
                    } else {
                        array_push($disarray2, [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'subacctname' => $acctname,
                            'total' => $mtotal,
                            'total1' => $mtotal1,
                            'total2' => $mtotal2
                        ]);
                    }
                }
            }

            $this->computeLiabilitiesFromGL($brcode, $acctcode, $date_details, $coaarray2, $disarray3);
            $this->computeStockHoldersEquityFromGL($brcode, $acctcode, $date_details, $coaarray3, $disarray4, $disarray5);

            // NOTE: this loop re-runs the same coaarray3 computation that
            // computeStockHoldersEquityFromGL() just performed above, and pushes a second
            // "NET INCOME / LOSS" row into the same $disarray5 -- so every branch's default
            // (non-before/after/consolidated) statement double-counts that line. Neither
            // generateBalanceSheetLiabilitiesAfterClosing() nor ...Consolidated() has this
            // duplicate; only this method does. Left undecided pending a call on whether to
            // remove this inline copy or the extracted method call.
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
                        if ($brcode == "011" && $brcode == "018" && $brcode == "019") {
                            $xtotal1 += $xcetotal1;
                        }
                    }

                    $xcetotal2 = floatval($xcetotal - $xcetotal1);

                    array_push($disarray5, [
                        'acctcode' => $acctcode,
                        'acctname' => "NET INCOME / LOSS",
                        'subacctname' => "NET INCOME / LOSS",
                        'total' => $xcetotal,
                        'total1' => $xcetotal1,
                        'total2' => $xcetotal2
                    ]);
                }

                if ($currentmonth == "01" && ($brcode == "002" || $brcode == "018" || $brcode == "019")) {
                    // ORIGINAL VALUE FOR DEFINED brcode = $ytotal;
                    $xtotal = $xtotal1;
                } else {
                    if ($brcode == "002" || $brcode == "018" || $brcode == "019") {
                        $xtotal = $xtotal1;
                    } else {
                        $xtotal = floatval($xtotal1 + $xcetotal1);
                    }
                }

                $xtotal2 = floatval($xtotal - $xtotal1);

                // ORIGINAL CODE
                // AS PER SIR ELY MOTHER BRANCHES SHOULD RETAIN THE DEDUCTIVBLES FROM PREVIOUS YEAR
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

                // ORIGINAL CODE GEOFF COMMENTED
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
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }


        $header = [
            'title' => 'STATEMENT OF FINANCIAL POSITION ' . $draft,
            'pdf_name' => 'LIABILITIES',
            'print_name' => 'FINANCIAL POSITION',
            'start_period' => $date_display1,
            'end_period' => $date_display2,
            'covered_period' => $date_display1 . ' - ' . $date_display2,
            'branch_details' => $branch_details['BrLoc'],
            'period_covered' => date('F', strtotime($start_period)),
            'draft' => $draft
        ];

        // return [
        //     'header' => $header,
        //     'body1' => $disarray1,
        //     'body2' => $disarray2,
        //     'body3' => $disarray3,
        //     'body4' => $disarray4,
        //     'body5' => $disarray5
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('Balance_Sheet_Liabilities_' . $start_period . ".pdf");
    }

    public function generateBalanceSheetLiabilitesBeforeClosing($brcode, $cutoff)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $start_period = date('Y-m-1', strtotime($cutoff));
        $end_period = date('Y-m-t', strtotime($cutoff));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($start_period)));
        $currentmonth = date('m', strtotime($start_period));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($end_period)));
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

        $date_details = [
            'cutoffdate' => $start_period,
            'nextcutoffdate' => $nextcutoffdate,
            'comparativedate' => $comparativedate,
            'comparative' => $comparative,
            'currentyear' => $currentyear,
            'previousyear' => $previousyear,
            'currentmonth' => $currentmonth,
        ];


        $branch_details = $this->getBranchDetails($brcode);
        $this->checkGeneralLedger($draft, $brcode, $start_period);
        $this->getLiabilitiesCoa($coaarray1);
        $this->getShareholdersEquityCoa($coaarray2, $coaarray3);
        $this->BankOverDraft($brcode, $date_details, $disarray1);

        $tcurrent = $tcurrent1 = 0;
        $tempcode = "";
        $advgtotal = 0;

        foreach ($coaarray1 as $row1) {

            $acctcode = trim($row1["acctcode"]);
            $acctname = trim($row1["acctname"]);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            // CONDITION OF ACCOUNT CODES FOR UGP AND MTOTAL
            $this->computation("before", $acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1, $mtotal2);

            if ($brcode == "019") {
                $JvDvBodyDetail = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumcurrent])
                    ->first();

                $jvtotal1 = empty($JvDvBodyDetail) ? 0 : floatval($JvDvBodyDetail->total_balance);

                if ($jvtotal1 == 0) {
                    $JvBody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumcurrent])
                        ->first();

                    $jvtotal1 = empty($JvBody) ? 0 : floatval($JvBody->total_balance);
                }

                if ($jvtotal1 > 0) {
                    if ($currentyear <= 2019) $mtotal -= $jvtotal1;
                }

                $JvDvBodyDetail2 = tJvDvBodyDetail::select(DB::raw('SUM(credit) as total_balance'))
                    ->where('brcode', $brcode)
                    ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                    ->whereIn('jvnumber', [$jvnumprevious])
                    ->first();

                $jvtotal2 = empty($JvDvBodyDetail2) ? 0 : floatval($JvDvBodyDetail2->total_balance);

                if ($jvtotal2 == 0) {
                    $JvBody = tJvDvBody::select(DB::raw('SUM(credit) as total_balance'))
                        ->where('brcode', $brcode)
                        ->whereRaw('SUBSTRING(acctcode, 1, 8) = ?', [$acctcode])
                        ->whereIn('jvnumber', [$jvnumprevious])
                        ->first();

                    $jvtotal2 = empty($JvBody) ? 0 : floatval($JvBody->total_balance);
                }

                if ($jvtotal2 > 0) {
                    $mtotal1 -= $jvtotal2;
                }
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                if ($acctcode == "200 100" || $acctcode == "200 200" || $acctcode == "200 300" || $acctcode == "200 500" || $acctcode == "200 600") {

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
                            ->whereIn('jvnumber', [$jvugpadj])
                            ->where('brcode', $brcode)
                            ->first();

                        $compareugp += empty($JvDvBody) ? 0 : floatval($JvDvBody->total_ajd);
                    }

                    if (floatval($compareugp) == floatval($mtotal)) {
                        // CURRENT YEAR
                        $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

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
                                $rsaddjvugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                    ->where('brcode', $brcode)
                                    ->where('acctcode', '200 400-01')
                                    ->whereIn('jvnumber', [$jvugpadj1])
                                    ->first();

                                $compareugp1 += empty($rsaddjvugp) ? 0 : floatval($rsaddjvugp->total_ajd);
                            }

                            if (round(floatval($compareugp1)) == round(floatval($mtotal1))) {
                                $rscrm = Contrec::select(
                                    'areaid as ai',
                                    'areaname as an',
                                    'contyr as yr',
                                    DB::raw('SUM(v_current) as c'),
                                    DB::raw('SUM(non_current) as nc'),
                                    DB::raw('SUM(v_current + non_current) as total_bal')
                                )
                                    ->where('brcode', $brcode)
                                    ->where('cutoffdate', $comparative)
                                    ->groupBy('contyr', 'areaid', 'areaname')
                                    ->orderBy('areaname')
                                    ->orderBy('contyr')
                                    ->get();

                                if (!empty($rscrm)) {
                                    // RESERVED FOR ADJUSTMENT OF UGP JV#PREVIOUS_YR-12-197
                                    $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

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
                    // NOTE: matches legacy balsheet_liabities_print1--.php:449 in effect --
                    // that file's own condition (`$BrCode=='018' && $BrCode=='019'`) is also
                    // impossible for a single branch code and never fires. See the longer note
                    // on the equivalent block in computeStockHoldersEquityFromGL() above.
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
            'title' => 'STATEMENT OF FINANCIAL POSITION ' .  $draft,
            'pdf_name' => 'LIABILITIES',
            'print_name' => 'FINANCIAL POSITION',
            'start_period' => $date_display1,
            'end_period' => $date_display2,
            'covered_period' => $date_display1 . ' - ' . $date_display2,
            'branch_details' => $branch_details['BrLoc'],
            'period_covered' => date('F', strtotime($start_period)),
            'draft' => $draft
        ];

        // return [
        //     'header' => $header,
        //     'body1' => $disarray1,
        //     'body2' => $disarray2,
        //     'body3' => $disarray3,
        //     'body4' => $disarray4,
        //     'body5' => $disarray5
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('Balance_Sheet_Liabilities_Before_Closing_' . $start_period . ".pdf");
    }

    public function generateBalanceSheetLiabilitiesAfterClosing($brcode, $cutoff)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $start_period = date('Y-m-1', strtotime($cutoff));
        $end_period = date('Y-m-t', strtotime($cutoff));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($start_period)));
        $currentmonth = date('m', strtotime($start_period));
        $currentyear = date('Y', strtotime($start_period));
        $previousyear = date('Y', strtotime('-1 year', strtotime($start_period)));
        $previousyearce = date('Y', strtotime('-2 year', strtotime($start_period)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativece = date('Y-m-d', strtotime(date($previousyearce . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($end_period)));
        $date_display2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $tcurrent = $tcurrent1 = 0;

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

        $date_details = [
            'cutoffdate' => $start_period,
            'nextcutoffdate' => $nextcutoffdate,
            'comparativedate' => $comparativedate,
            'comparative' => $comparative,
            'currentyear' => $currentyear,
            'previousyear' => $previousyear,
            'currentmonth' => $currentmonth,
        ];

        $branch_details = $this->getBranchDetails($brcode);
        $this->checkGeneralLedger($draft, $brcode, $start_period);
        $this->getLiabilitiesCoa($coaarray1);
        $this->getShareholdersEquityCoa($coaarray2, $coaarray3);
        $this->BankOverDraft($brcode, $date_details, $disarray1);

        foreach ($coaarray1 as $row1) {
            $acctcode = trim($row1['acctcode']);
            $acctname = trim($row1['acctname']);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            $tempcode = "";
            $advgtotal = 0;

            $this->computation("after", $acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1, $mtotal2);
            $this->computeJvDetails("after", $brcode, $acctcode, $date_details,  $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);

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
                    $xmtotal1 = $mtotal1;
                    $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                    $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                    if (floatval($compareugp) != floatval($mtotal)) {
                        $rsaddjvugp =  tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                            ->where('brcode', $brcode)
                            ->where('acctcode', '200 400-01')
                            ->whereIn('jvnumber', [$jvugpadj])
                            ->first();

                        $compareugp += empty($rsaddjvugp->EOF) ? 0 : floatval($rsaddjvugp->total_ajd);
                    }

                    if (floatval($compareugp) == floatval($mtotal)) {
                        $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

                        // CURRENT
                        $mtotal = $tcurrent;
                        // NON-CURRENT
                        $tnoncurrent = floatval($compareugp - $mtotal);

                        // PREVIOUS YEAR
                        if ($previousyear <= 2018) {
                            $mtotal1 = floatval($xmtotal1 * 0.65);
                            $tnoncurrent1 = floatval($xmtotal1 * 0.35);
                        } else {
                            $rscrm = Contrec::select(
                                DB::raw('areaid as ai'),
                                DB::raw('areaname as an'),
                                DB::raw('contyr as yr'),
                                DB::raw('SUM(v_current) as c'),
                                DB::raw('SUM(non_current) as nc'),
                                DB::raw('SUM(v_current + non_current) as total_bal')
                            )
                                ->where('brcode', $brcode)
                                ->where('cutoffdate', $comparative)
                                ->groupBy('contyr', 'areaid', 'areaname')
                                ->orderBy('areaname')
                                ->orderBy('contyr')
                                ->get();

                            if ($rscrm->isNotEmpty()) {
                                // RESERVED FOR ADJUSTMENT OF UGP JV#PREVIOUS_YR-12-197
                                $rsugpadj = Contrec::select(DB::raw('count(contyr) as ugpyr'))
                                    ->where('cutoffdate', $comparative)
                                    ->where('contyr', $previousyear)
                                    ->where('brcode', $brcode)
                                    ->first();

                                $ugpadjcnt1 = empty($rsugpadj->ugpyr) ? 0 : $rsugpadj->ugpyr;

                                $rsjvugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                    ->whereIn('jvnumber', [$jvugpadj1])
                                    ->where('acctcode', '200 400-01')
                                    ->where('brcode', $brcode)
                                    ->first();

                                $total_ajd1 = empty($rsjvugp) ? 0 : floatval($rsjvugp->total_ajd);
                                $addugp1 = $total_ajd1 / $ugpadjcnt1;

                                foreach ($rscrm as $row) {
                                    $areaid = trim($row['ai']);
                                    $areaname = trim($row['an']);
                                    $yr = trim($row['yr']);
                                    $xmtotal1 = floatval($row['c']);

                                    // UGP TOTAL
                                    $this->computeUGPTotal($brcode, $date_details,   $jvugpadj, $comparative, $tcurrent, $mtotal2);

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

                        // FINAL OUTPUT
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

        $this->computeLiabilitiesFromGL($brcode, $acctcode, $date_details, $coaarray2, $disarray3);
        $this->computeStockHoldersEquityFromGL($brcode, $acctcode, $date_details, $coaarray3, $disarray4, $disarray5);

        $header = [
            'title' => 'STATEMENT OF FINANCIAL POSITION ' . $draft,
            'pdf_name' => 'LIABILITIES',
            'print_name' => 'FINANCIAL POSITION',
            'start_period' => $date_display1,
            'end_period' => $date_display2,
            'covered_period' => $date_display1 . ' - ' . $date_display2,
            'branch_details' => $branch_details['BrLoc'],
            'period_covered' => date('F', strtotime($start_period)),
            'draft' => $draft
        ];

        // return [
        //     'header' => $header,
        //     'body1' => $disarray1,
        //     'body2' => $disarray2,
        //     'body3' => $disarray3,
        //     'body4' => $disarray4,
        //     'body5' => $disarray5
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('Balance_Sheet_Liabilities_After_Closing' . $start_period . ".pdf");
    }

    public function generateBalanceSheetLiabilitiesConsolidated($brcode, $cutoff)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

        $start_period = date('Y-m-1', strtotime($cutoff));
        $end_period = date('Y-m-t', strtotime($cutoff));
        $cutoffdate = date("Y-m-d", strtotime(date("Y", strtotime($cutoff)) . "-" . date("m", strtotime($cutoff)) . "-1"));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($cutoffdate)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffdate)));
        $currentyear = date('Y', strtotime($cutoffdate));
        $previousyear = date('Y', strtotime('-1 year', strtotime($cutoffdate)));
        $previousyearce = date('Y', strtotime('-2 year', strtotime($cutoffdate)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativece = date('Y-m-d', strtotime(date($previousyearce . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_display2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $tcurrent1 =
            $tcurrent = 0;

        $draft = $disbody = "";
        $coaarray1 =
            $coaarray2 =
            $coaarray3 =
            $disarray1 =
            $disarray2 =
            $disarray3 =
            $disarray4 =
            $disarray5 = array();

        $date_details = [
            'cutoffdate' => $start_period,
            'nextcutoffdate' => $nextcutoffdate,
            'comparativedate' => $comparativedate,
            'comparative' => $comparative,
            'currentyear' => $currentyear,
            'previousyear' => $previousyear,
            'currentmonth' => null,
        ];

        $branch_details = $this->getBranchDetails($brcode);
        $this->checkGeneralLedger($draft, $brcode, $start_period);
        $this->getLiabilitiesCoa($coaarray1);
        $this->getShareholdersEquityCoa($coaarray2, $coaarray3);
        $this->BankOverDraft($brcode, $date_details, $disarray1);

        $tempcode = "";
        $advgtotal = 0;

        foreach ($coaarray1 as $row) {
            $acctcode = trim($row['acctcode']);
            $acctname = trim($row['acctname']);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            $this->computation("after", $acctcode, $brcode, $date_details, $compareugp, $compareugp1, $mtotal, $mtotal1, $mtotal2);
            $this->computeJvDetails("after", $brcode, $acctcode, $date_details,  $jvnumcurrent, $jvnumprevious, $mtotal, $mtotal1, $mtotal2);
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
                    $xmtotal1 = $mtotal1;
                    $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                    $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                    if (floatval($compareugp) != floatval($mtotal)) {
                        $rsaddjvugp =  tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                            ->where('brcode', $brcode)
                            ->where('acctcode', '200 400-01')
                            ->whereIn('jvnumber', [$jvugpadj])
                            ->first();

                        $compareugp += empty($rsaddjvugp->EOF) ? 0 : floatval($rsaddjvugp->total_ajd);
                    }

                    if (floatval($compareugp) == floatval($mtotal)) {
                        $this->computeUGPTotal($brcode, $date_details,  $jvugpadj, $comparative, $tcurrent, $mtotal2);

                        // CURRENT
                        $mtotal = $tcurrent;
                        // NON-CURRENT
                        $tnoncurrent = floatval($compareugp - $mtotal);

                        // PREVIOUS YEAR
                        if ($previousyear <= 2018) {
                            $mtotal1 = floatval($xmtotal1 * 0.65);
                            $tnoncurrent1 = floatval($xmtotal1 * 0.35);
                        } else {
                            $rscrm = Contrec::select(
                                DB::raw('areaid as ai'),
                                DB::raw('areaname as an'),
                                DB::raw('contyr as yr'),
                                DB::raw('SUM(v_current) as c'),
                                DB::raw('SUM(non_current) as nc'),
                                DB::raw('SUM(v_current + non_current) as total_bal')
                            )
                                ->where('brcode', $brcode)
                                ->where('cutoffdate', $comparative)
                                ->groupBy('contyr', 'areaid', 'areaname')
                                ->orderBy('areaname')
                                ->orderBy('contyr')
                                ->get();

                            if ($rscrm->isNotEmpty()) {
                                // RESERVED FOR ADJUSTMENT OF UGP JV#PREVIOUS_YR-12-197
                                $rsugpadj = Contrec::select(DB::raw('count(contyr) as ugpyr'))
                                    ->where('cutoffdate', $comparative)
                                    ->where('contyr', $previousyear)
                                    ->where('brcode', $brcode)
                                    ->first();

                                $ugpadjcnt1 = empty($rsugpadj->ugpyr) ? 0 : $rsugpadj->ugpyr;

                                $rsjvugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                    ->whereIn('jvnumber', [$jvugpadj1])
                                    ->where('acctcode', '200 400-01')
                                    ->where('brcode', $brcode)
                                    ->first();

                                $total_ajd1 = empty($rsjvugp) ? 0 : floatval($rsjvugp->total_ajd);
                                $addugp1 = $total_ajd1 / $ugpadjcnt1;

                                foreach ($rscrm as $row) {
                                    $areaid = trim($row['ai']);
                                    $areaname = trim($row['an']);
                                    $yr = trim($row['yr']);
                                    $xmtotal1 = floatval($row['c']);

                                    // UGP TOTAL
                                    $this->computeUGPTotal($brcode, $date_details,   $jvugpadj, $comparative, $tcurrent, $mtotal2);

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

                        // FINAL OUTPUT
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

        $this->computeLiabilitiesFromGL($brcode, $acctcode, $date_details, $coaarray2, $disarray3);
        $this->computeStockHoldersEquityFromGL($brcode, $acctcode, $date_details, $coaarray3, $disarray4, $disarray5);

        $header = [
            'title' => 'STATEMENT OF FINANCIAL POSITION ' . $draft,
            'pdf_name' => 'LIABILITIES',
            'print_name' => 'FINANCIAL POSITION',
            'start_period' => $date_display1,
            'end_period' => $date_display2,
            'covered_period' => $date_display1 . ' - ' . $date_display2,
            'branch_details' => $branch_details['BrLoc'],
            'period_covered' => date('F', strtotime($start_period)),
            'draft' => $draft
        ];

        // return [
        //     'header' => $header,
        //     'body1' => $disarray1,
        //     'body2' => $disarray2,
        //     'body3' => $disarray3,
        //     'body4' => $disarray4,
        //     'body5' => $disarray5
        // ];

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.balsheet-liabilities',
            ['header' => $header, 'body1' => $disarray1, 'body2' => $disarray2, 'body3' => $disarray3, 'body4' => $disarray4, 'body5' => $disarray5]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('Balance_Sheet_Liabilities_Consolidated' . $start_period . ".pdf");
    }
}
