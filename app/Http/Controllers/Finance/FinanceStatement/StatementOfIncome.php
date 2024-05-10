<?php

namespace App\Http\Controllers\Finance\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\tFin_Budget;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tFin_GlTrans;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatementOfIncome extends Controller
{
    public function getAllData(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required"
        ]);

        $cutoffdate = Carbon::parse($request->cutoffdate)->format('Y-m' . '-01');
        $currentMonth = Carbon::parse($request->cutoffdate)->format('F');
        $currentYear = Carbon::parse($request->cutoffdate)->format('Y');
        $previousactual2 = Carbon::parse($request->cutoffdate)->subYear()->format('Y-m' . '-01');
        $previousactual3 = Carbon::parse($request->cutoffdate)->subYear()->format('Y' . '-01-01');

        try {
            if ($this->checkIfPosted($request->brcode, $cutoffdate)) {
                $coa = LBCoa::selectRaw('acctcode, acctname, SUBSTRING(acctcode, 0, 5) as subcode')
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), '>=', 40)
                    ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 4)'), '>=', 1000)
                    ->orderBy('acctcode')
                    ->distinct('acctcode')
                    ->get();

                $array = (object) ['a' => [], 'b' => [], 'c' => [], 'd' => [], 'e' => [], 'f' => [], 'g' => []];
                $disarray = (object) ["a" => [], "b" => [], "c" => [], "d" => [], "e" => []];

                // Insert data to array
                foreach ($coa as $arr) {
                    if (intval($arr->subcode) >= 1000 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->a, $arr);
                    } else if (intval($arr->subcode) >= 900 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->b, $arr);
                    } else if (intval($arr->subcode) >= 800 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->c, $arr);
                    } else if (intval($arr->subcode) >= 700 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->d, $arr);
                    } else if (intval($arr->subcode) >= 600 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->e, $arr);
                    } else if (intval($arr->subcode) >= 500 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->f, $arr);
                    } else if (intval($arr->subcode) >= 400 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->g, $arr);
                    }
                }

                foreach ($array->g as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 5);
                    $xacctcode = $xacctcode == '400 1' ? 'REALIZED GROSS PROFIT' : $xacctcode;
                    $subArr = $this->getAmounts(1, 5, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'A';
                        array_push($disarray->a, $subArr);
                    }
                }
                foreach ($array->f as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'B';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        array_push($disarray->b, $subArr);
                    }
                }
                foreach ($array->e as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'C';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        array_push($disarray->c, $subArr);
                    }
                }
                $sched = 'D';
                foreach ($array->d as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    if ($arr->acctcode != '700 460') {
                        $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                            ->first();
                        if ($currentMonth == "January") {
                            $gl_amount4 = $gl_amount3;
                        } else {
                            $gl = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                                ->where('brcode', $request->brcode)
                                ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                                ->where('acctcode', '!=', '700 460')
                                ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                                ->first();
                            $gl_amount4 = $gl->total;
                        }
                        if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                            $subArr->sched = 'D';
                            $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                            $subArr->variance = $var->variance;
                            $subArr->variance2 = $var->variance2;
                            $subArr->percentage = $var->percentage;
                            $subArr->percentage2 = $var->percentage2;
                            array_push($disarray->c, ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4]);
                        }
                    } else {
                        $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $request->brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                            ->first();
                        if ($currentMonth == "January") {
                            $gl_amount4 = $gl_amount3;
                        } else {
                            $gl = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                                ->where('brcode', $request->brcode)
                                ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                                ->where('acctcode', '700 460')
                                ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                                ->first();
                            $gl_amount4 = $gl->total;
                        }
                        if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                            $subArr->sched = 'I';
                            array_push($disarray->e, ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4]);
                        }
                    }
                }
                foreach ($array->c as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'E';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        array_push($disarray->e, $subArr);
                    }
                }
                foreach ($array->b as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 2);
                    $subArr = $this->getAmounts(0, 2, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'F';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        array_push($disarray->d, $subArr);
                        $sched = '';
                    }
                }
                foreach ($array->a as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 5);
                    $sched = 'G';
                    if (substr($arr->acctcode, 0, 2) == '11') {
                        $sched = 'H';
                    }
                    $subArr = $this->getAmounts(0, 5, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);
                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = $sched;
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        array_push($disarray->d, $subArr);
                        $sched = '';
                    }
                    if (intval($xacctcode) == 1200) {
                        $subArr = $this->getAmounts(0, 4, $request->brcode, $cutoffdate, '1200', $currentYear, $previousactual2, $previousactual3, $currentMonth);
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                        $subArr->variance = $var->variance;
                        $subArr->variance2 = $var->variance2;
                        $subArr->percentage = $var->percentage;
                        $subArr->percentage2 = $var->percentage2;
                        if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                            foreach ($disarray->e as $row) {
                                $row->acctcode = $arr->acctcode;
                                $row->bg_amount = intval($row->bg_amount) + intval($subArr->bg_amount);
                                $row->gl_amount = intval($row->gl_amount) + intval($subArr->gl_amount);
                                $row->bg_amount2 = intval($row->bg_amount2) + intval($subArr->bg_amount2);
                                $row->gl_amount2 = intval($row->gl_amount2) + intval($subArr->gl_amount2);
                                $row->bg_amount3 = intval($row->bg_amount3) + intval($subArr->bg_amount3);
                                $row->gl_amount3 = intval($row->gl_amount3) + intval($subArr->gl_amount3);
                                $row->gl_amount4 = intval($row->gl_amount4) + intval($subArr->gl_amount4);
                                break;
                            }
                        }
                    }
                }
                return response()->json(["list" => $disarray, "status" => 201]);
            } else {
                // No Error but no data to show
                return response()->json(["message" => "No posted!", "status" => 205]);
            }
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e, "status" => 401]);
        }
    }

    public function printData(Request $request)
    {
        set_time_limit(0);

        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required",
            "acctcode" => "required"
        ]);

        $acctcode = intval(substr($request->acctcode, 0, 4));
        $cutoffdate = Carbon::parse($request->cutoffdate)->format('Y-m-01');
        $currentMonth = Carbon::parse($request->cutoffdate)->format('F');
        $xcurrentMonth = Carbon::parse($request->cutoffdate)->format('m');
        $currentYear = Carbon::parse($request->cutoffdate)->format('Y');
        $previousYear = Carbon::parse($request->cutoffdate)->subYear()->format('Y');
        $previousactual = Carbon::parse($request->cutoffdate)->subYear()->addMonth()->subDay()->format('Y-m-d');
        $previousactual2 = Carbon::parse($request->cutoffdate)->subYear()->format('Y-m-01');
        $previousactual3 = Carbon::parse($request->cutoffdate)->subYear()->subMonth()->format('Y-m-d');
        $previousactual4 = Carbon::parse($request->cutoffdate)->subYear()->format('Y-01-01');
        $disarray = [];

        if ($xcurrentMonth == 12) {
            if ($currentYear <= 2017) {
                if ($request->brcode == "010") {
                    $exclude_current = [$currentYear . '-12-58', $currentYear . '-12-59', $currentYear . '-12-60'];
                    $exclude_previous = [$previousYear . '-12-58', $previousYear . '-12-59', $previousYear . '-12-60'];
                } else {
                    $exclude_current = [$currentYear . '-12-201', $currentYear . '-12-202', $currentYear . '-12-203', $currentYear . '-12-204'];
                    $exclude_previous = [$previousYear . '-12-201', $previousYear . '-12-201', $previousYear . '-12-202'];
                }
            } else if ($request->brcode == "010") {
                $exclude_current = [$currentYear . '-12-201', $currentYear . '-12-202', $currentYear . '-12-203', $currentYear . '-12-204'];
                $exclude_previous = [$previousYear . '-12-201', $previousYear . '-12-202', $previousYear . '-12-203', $previousYear . '-12-204'];

                if ($previousactual <= 2017) {
                    $exclude_previous = [$previousYear . '-12-58', $previousYear . '-12-59', $previousYear . '-12-60'];
                }
            }
        } else {
            $exclude_current = $exclude_previous = ['1901-01-01'];
        }

        $coa = LBCoa::select(
            DB::raw("distinct(acctcode) as acctcode"),
            "acctname",
            DB::raw("CASE WHEN left(acctcode,5)= '400 1' THEN 'Schedule A' WHEN left(acctcode,2)='50' THEN 'Schedule B' WHEN left(acctcode,3)='600' THEN 'Schedule C' WHEN left(acctcode,3)='700' THEN 'Schedule D' WHEN left(acctcode,3)='800' THEN 'Schedule E' WHEN left(acctcode,2)='90' THEN 'Schedule F' WHEN left(acctcode,4)='1000' THEN 'Schedule G' WHEN left(acctcode,4)='1100' THEN 'Schedule H' WHEN acctcode='700 460' THEN 'Schedule I' END as Sched"),
            DB::raw("CASE WHEN left(acctcode,5)= '400 1' THEN 'REALIZED GROSS PROFIT' WHEN left(acctcode,2)='50' THEN 'DIRECT COST' WHEN left(acctcode,3)='600' THEN 'MARKETING AND SELLING EXPENSES' WHEN left(acctcode,3)='700' THEN 'GENERAL AND ADMINISTRATIVE EXPENSES' WHEN left(acctcode,3)='800' THEN 'PARK OPERATING EXPENSE' WHEN left(acctcode,2)='90' THEN 'HEAD OFFICE EXPENSE' WHEN left(acctcode,4)='1000' THEN 'CONFIDENTIAL EXPENSES' WHEN left(acctcode,4)='1100' THEN 'CENTRAL DEPARTMENT EXPENSES' WHEN acctcode='700 460' THEN 'PROVISION FOR INCOME TAX' END as Title")
        )
            ->where(DB::raw('left(acctcode,4)'), $acctcode)
            ->orderBy('acctcode')
            ->get();

        if ($acctcode >= 400 || $acctcode <= 499) {

            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 0, 5);
                $subArr = $this->getAmounts(1, 5, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->where('acctcode', '!=', '400 000')
                    ->where('acctcode', '!=', '400 500')
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();
                $subArr->gl_amount3 = floatval($gl_amountdec1->total - $subArr->gl_amount3);
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                $subArr->variance = $var->variance;
                $subArr->variance2 = $var->variance2;
                $subArr->percentage = $var->percentage;
                $subArr->percentage2 = $var->percentage2;
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                $subArr->gl_amount4 = $gl_amount4->total;

                if ($currentYear == '2017') {
                    $subArr->gl_amount4 = '';
                } else {
                    $subArr->gl_amount4 += $subArr->gl_amount3;
                }

                array_push($disarray, $subArr);
            }
        }

        if (($acctcode >= 500 || $acctcode <= 699) || ($acctcode >= 800 || $acctcode <= 999)) {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 0, 3);
                $subArr = $this->getAmounts(0, 3, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $subArr->gl_amount2 += $subArr->gl_amount;
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 3)'), $xacctcode)
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();

                if ($request->brcode == '002' || $request->brcode == '003' || $request->brcode == '005' || $request->brcode == '009' || $request->brcode == '010' || $request->brcode == '011' || $request->brcode == '018' || $request->brcode == '021') {
                    $subArr->gl_amount3 = $gl_amountdec1->total <= 0 ? $subArr->gl_amount3 : floatval($subArr->gl_amount3 - $gl_amountdec1->total);
                } else if ($request->brcode != '019') {
                    $subArr->gl_amount3 = $gl_amountdec1->total == 0 ? $subArr->gl_amount3 : floatval($subArr->gl_amount3 - $gl_amountdec1->total);
                }
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                $subArr->variance = $var->variance;
                $subArr->variance2 = $var->variance2;
                $subArr->percentage = $var->percentage;
                $subArr->percentage2 = $var->percentage2;
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 3)'), $xacctcode)
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                $subArr->gl_amount4 = $gl_amount4->total;

                if ($currentYear == '2017') {
                    $subArr->gl_amount4 = '';
                } else {
                    $subArr->gl_amount4 += $subArr->gl_amount3;
                }

                array_push($disarray, $subArr);
            }
        }

        if ($acctcode >= 700 || $acctcode <= 799) {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 1, 2);
                $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                if ($gl_amount->total == 0) {
                    $gl_amount = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '!=', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                        ->first();
                }
                $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                    ->first();
                if ($gl_amount3->total == 0) {
                    $gl_amount3 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '!=', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                        ->first();
                }

                $var = $this->computeVariance($bg_amount->amount, $bg_amount2->amount, $gl_amount->total, $gl_amount2->total);

                $gl_amount4 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                if ($gl_amount4->total) {
                    $gl_amount4 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '!=', '700 460')
                        ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                        ->first();
                }

                if ($currentYear == '2017') {
                    $gl_amount4->total = '';
                } else {
                    $gl_amount4->total += $gl_amount3->total;
                }
                array_push($disarray, (object) ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4->total, "variance" => $var->variance, "variance2" => $var->variance2, "percentage" => $var->percentage, "percentage2" => $var->percentage2]);
            }
        }
        if (($acctcode >= 700 || $acctcode <= 799) && $request->acctcode != '700 460') {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 1, 2);
                $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount2->total += $gl_amount->total;
                $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                if ($gl_amount->total == 0) {
                    $gl_amount = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                        ->first();
                }
                $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                    ->first();
                if ($gl_amount3->total == 0) {
                    $gl_amount3 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                        ->first();
                }

                $var = $this->computeVariance($bg_amount->amount, $bg_amount2->amount, $gl_amount->total, $gl_amount2->total);

                $gl_amount4 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                if ($gl_amount4->total) {
                    $gl_amount4 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $request->brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '700 460')
                        ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                        ->first();
                }

                if ($currentYear == '2017') {
                    $gl_amount4->total = '';
                } else {
                    $gl_amount4->total += $gl_amount3->total;
                }

                array_push($disarray, (object) ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4->total, "variance" => $var->variance, "variance2" => $var->variance2, "percentage" => $var->percentage, "percentage2" => $var->percentage2]);
            }
        }
        if ($acctcode >= 1000) {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 0, 5);
                $subArr = $this->getAmounts(0, 5, $request->brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $subArr->gl_amount2 += $subArr->gl_amount;
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2);
                $subArr->variance = $var->variance;
                $subArr->variance2 = $var->variance2;
                $subArr->percentage = $var->percentage;
                $subArr->percentage2 = $var->percentage2;
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $request->brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                $subArr->gl_amount4 = $gl_amount4->total;

                if ($currentYear == '2017') {
                    $subArr->gl_amount4 = '';
                } else {
                    $subArr->gl_amount4 += $subArr->gl_amount3;
                }

                array_push($disarray, $subArr);
            }
        }
        if (count($disarray) != 0) {
            // Data needed for print
            // return response()->json($disarray);

            // palagay po ako
            $head = (object) [
                'branch_code' => trim($request->brcode),
                // 'branch_location' => branch location,
                // 'date_from' => date from,
                // 'date_to' => date to,
                // 'previousactual' => previousactual
                // 'draft' => draft,
            ];

            $pdf = Pdf::loadView(
                'Finance.PrintingForms.StatementOfIncome.statement-of-income',
                ['header' => $head, 'body' => $disarray]
            )->setPaper('legal', 'landscape');

            return $pdf->stream('statement-of-income_' . $currentMonth . "_" . $currentYear . ".pdf");
        } else {
            // No Data Found
        }
    }

    public function getAmounts($c_d, $sub, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth)
    {
        $calc = [0 => 'debit-credit', 1 => 'credit-debit'];
        $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
            ->where('brcode', $brcode)
            ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
            ->first();
        $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
            ->where('brcode', $brcode)
            ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
            ->first();
        $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(" . $calc[$c_d] . "), '0.00') as total")
            ->where('brcode', $brcode)
            ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
            ->first();
        $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(" . $calc[$c_d] . "), '0.00') as total")
            ->where('brcode', $brcode)
            ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
            ->first();
        $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(" . $calc[$c_d] . "), '0.00') as total")
            ->where('brcode', $brcode)
            ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
            ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
            ->first();
        if ($currentMonth == "January") {
            $gl_amount4 = $gl_amount3;
        } else {
            $gl = tFin_GlTrans::selectRaw("COALESCE(SUM(" . $calc[$c_d] . "), '0.00') as total")
                ->where('brcode', $brcode)
                ->where(DB::raw('SUBSTRING(acctcode, 1, ' . $sub . ')'), $xacctcode)
                ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual3, $previousactual2])
                ->first();
            $gl_amount4 = $gl->total;
        }

        return (object) ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4];
    }

    public function computeVariance($bg_amount, $bg_amount2, $gl_amount, $gl_amount2)
    {
        $variance = floatval($bg_amount - $gl_amount);
        $variance2 = floatval($bg_amount2 - $gl_amount2);

        if (intval($bg_amount) != 0) {
            $percentage = is_nan(floatval(($variance / $bg_amount) * 100)) ? '0' : floatval(($variance / $bg_amount) * 100);
        } else {
            $percentage = 0;
        }
        if (intval($bg_amount2) != 0) {
            $percentage2 = is_nan(floatval(($variance2 / $bg_amount2) * 100)) ? '0' : floatval(($variance2 / $bg_amount2) * 100);
        } else {
            $percentage2 = 0;
        }

        return (object) ['variance' => $variance, 'variance2' => $variance2, "percentage" => $percentage, "percentage2" => $percentage2];
    }

    public function checkIfPosted($brcode, $cutoffdate)
    {
        $check = tFin_GlTrans::where('brcode', $brcode)->where('cutoffdate', $cutoffdate)->first();

        if ($check) {
            return true;
        } else {
            return false;
        }
    }

    public function amountIsNull($amount)
    {
        if ($amount) {
            return $amount;
        } else {
            return '0.00';
        }
    }
}
