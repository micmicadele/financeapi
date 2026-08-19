<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\Libraries\BranchController;
use App\Models\Finance\areaGPR;
use App\Models\Finance\tFin_Budget;
use App\Models\Finance\tFin_Cummulative_Sharing;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tFin_GlTrans;
use App\Models\Finance\fin_gltrans;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatementOfIncome extends Controller
{

    private array $excludedAcctCodes = [
        '700 460',
        '700 540',
    ];

    private array $excludedDisarrayDAccounts = [
        '700 540',
    ];

    private function getPrintFooter(string $printName, string $endCutoff, string $coveredPeriod = null): array
    {
        return [
            'print_name' => $printName,
            'draft' => 'Run Date: ' . now()->format('j-F Y h:i a'),
            'covered_period' => $coveredPeriod
                ?? 'For the period ended ' . Carbon::parse($endCutoff)->format('F d,Y'),
        ];
    }

    public function getCode($subcode)
    {
        if ($subcode >= 400 && $subcode < 500) {
            return 400;
        } elseif ($subcode >= 500 && $subcode < 600) {
            return 500;
        } elseif ($subcode >= 600 && $subcode < 700) {
            return 600;
        } elseif ($subcode >= 700 && $subcode < 800) {
            return 700;
        } elseif ($subcode >= 800 && $subcode < 900) {
            return 800;
        } elseif ($subcode >= 900 && $subcode < 1000) {
            return 900;
        } elseif ($subcode >= 1000) {
            return 1000;
        }
    }

    public function getSchedTitle($acctcode)
    {
        $sched = "";
        $xacctcode = floatval(substr($acctcode, 0, 4));
        switch ($xacctcode) {
            case 400:
                $sched = "A";
                break;
            case 500:
            case 501:
            case 502:
            case 503:
                $sched = "B";
                break;
            case 600:
                $sched = "C";
                break;
            case 700:
                $sched = $acctcode != "700 460" ? "D" : "I";
                break;
            case 800:
                $sched = "E";
                break;
            case 900:
                $sched = "F";
                break;
            case 1000:
                $sched = "G";
                break;
            case 1100:
                $sched = "H";
                break;
            default:
                $sched = "";
                break;
        }

        return $sched;
    }

    public function getSpecificDisarrayQuery($acctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $budgetQuery = tFin_Budget::selectRaw("SUM(amount) as amount")->where("acctcode", $acctcode)->where("brcode", $brcode);
        $budget = (clone $budgetQuery)->whereDate("cutoffdate", $cutoffdate)->first();
        $budget2 = (clone $budgetQuery)->whereDate("cutoffdate", "<=", $cutoffdate)->whereDate("cutoffdate", ">=", $currentYear)->first();

        $bg_amount = $budget ? floatval($budget->amount) : 0.00;
        $bg_amount2 = $budget2 ? floatval($budget2->amount) : 0.00;

        $glQuery = tFin_GlTrans::selectRaw("SUM(debit-credit) as total")->where("brcode", $brcode)->where("acctcode", $acctcode);
        $gl1 = (clone $glQuery)->whereDate("cutoffdate", $cutoffdate)->first();
        $gl2 = (clone $glQuery)->whereDate("cutoffdate", ">=", $currentYear)->whereDate("cutoffdate", "<=", $cutoffdate)->first();
        $gl3 = (clone $glQuery)->whereDate("cutoffdate", $previousactual2)->first();

        $gl_amount = $gl1 ? floatval($gl1->total) : 0.00;
        $gl_amount2 = $gl2 ? floatval($gl2->total) : 0.00;
        $gl_amount3 = $gl3 ? floatval($gl3->total) : 0.00;

        $variance = $bg_amount - $gl_amount;
        $percentage = ($variance == 0 || $bg_amount == 0)
            ? 0
            : ($variance / $bg_amount) * 100;

        $variance2 = $bg_amount2 - $gl_amount2;
        $percentage2 = ($variance2 == 0 || $bg_amount2 == 0)
            ? 0
            : ($variance2 / $bg_amount2) * 100;

        if ($currentMonth == "JANUARY") {
            $gl_amount4 = $gl_amount3;
        } else {
            $gl4 = (clone $glQuery)->whereDate("cutoffdate", "<=", $previousactual2)->whereDate("cutoffdate", ">=", $previousactual3)->first();
            $gl_amount4 = $gl4 ? floatval($gl4->total) : 0.00;
        }

        return [
            "bg_amount"     => round($bg_amount,    2),
            "bg_amount2"    => round($bg_amount2,   2),
            "gl_amount"     => round($gl_amount,    2),
            "variance"      => round($variance,     2),
            "percentage"    => round($percentage,   2),
            "gl_amount2"    => round($gl_amount2,   2),
            "gl_amount3"    => round($gl_amount3,   2),
            "gl_amount4"    => round($gl_amount4,   2),
            "variance2"     => round($variance2,    2),
            "percentage2"   => round($percentage2,  2),
        ];
    }

    public function getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, $substr, $select, $gl_select): array
    {
        $budgetQuery = tFin_Budget::selectRaw("SUM(amount) as amount")
            ->whereNotIn('acctcode', $this->excludedAcctCodes)
            ->where('brcode', $brcode)
            ->where(DB::raw("SUBSTRING(acctcode, 1, {$substr})"), $xacctcode);

        $budget = (clone $budgetQuery)->whereDate('cutoffdate', $cutoffdate)->first();
        $budget2 = (clone $budgetQuery)->whereDate('cutoffdate', '<=', $cutoffdate)->whereDate('cutoffdate', '>=', $currentYear)->first();
        $glQuery = tFin_GlTrans::selectRaw($gl_select)->whereNotIn('acctcode', $this->excludedAcctCodes)->where('brcode', $brcode)->where(DB::raw("SUBSTRING(acctcode, 1, {$substr})"), $xacctcode);
        $gl1 = (clone $glQuery)->whereDate('cutoffdate', $cutoffdate)->first();
        $gl2 = (clone $glQuery)->whereDate('cutoffdate', '>=', $currentYear)->whereDate('cutoffdate', '<=', $cutoffdate)->first();
        $gl3 = (clone $glQuery)->whereDate('cutoffdate', $previousactual2)
            ->first();

        $bg_amount = $budget ? floatval($budget->amount) : "0.00";
        $bg_amount2 = $budget2 ? floatval($budget2->amount) : "0.00";
        $gl_amount = $gl1 ? floatval($gl1->total) : "0.00";
        $gl_amount2 = $gl2 ? floatval($gl2->total) : "0.00";
        $gl_amount3 = $gl3 ? floatval($gl3->total) : "0.00";

        ['variance' => $variance, 'variance2' => $variance2, "percentage" => $percentage, "percentage2" => $percentage2] =
            $this->computeVariance($bg_amount, $bg_amount2, $gl_amount, $gl_amount2, $select);

        if ($currentMonth == "JANUARY") {
            $gl_amount4 = $gl_amount3;
        } else {
            $gl4 = (clone $glQuery)
                ->whereDate('cutoffdate', '<=', $previousactual2)
                ->whereDate('cutoffdate', '>=', $previousactual3)
                ->first();

            $gl_amount4 = $gl4 ? floatval($gl4->total) : 0.00;
        }

        return [
            "bg_amount"     => round($bg_amount,    2),
            "bg_amount2"    => round($bg_amount2,   2),
            "gl_amount"     => round($gl_amount,    2),
            "variance"      => round($variance,     2),
            "percentage"    => round($percentage,   2),
            "gl_amount2"    => round($gl_amount2,   2),
            "gl_amount3"    => round($gl_amount3,   2),
            "gl_amount4"    => round($gl_amount4,   2),
            "variance2"     => round($variance2,    2),
            "percentage2"   => round($percentage2,  2),
        ];
    }

    public function getDisarraySchedA(
        array $arr,
        string $brcode,
        string $cutoffdate,
        string $currentYear,
        string $previousactual2,
        string $previousyear,
        string $previousactual,
        string $previousactual4
    ): array {
        // return [$previousactual2, $previousyear, $previousactual, $previousactual4];
        $xcurrentyear = substr($currentYear, 0, 4);
        $xcurrentmonth = substr($currentYear, 5, 2);
        if ($xcurrentmonth == 12) {
            if ($xcurrentyear <= 2017) {
                if ($brcode == "010") {
                    $exclude_previous = "'" . $previousyear . "-12-58', '" . $previousyear . "-12-59', '" . $previousyear . "-12-60'";
                } else {
                    $exclude_previous = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";
                }
            } else if ($brcode == "010") {
                $exclude_previous = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";

                if ($previousactual <= 2017) {
                    $exclude_previous = "'" . $previousyear . "-12-58', '" . $previousyear . "-12-59', '" . $previousyear . "-12-60'";
                }
            } else {
                $exclude_previous = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";
            }
        } else {
            $exclude_previous = "'1901-01-01'";
        }

        $list = [];

        foreach ($arr as $row) {
            $budgetQuery = tFin_Budget::selectRaw("SUM(amount) as amount")->where("acctcode", $row["acctcode"])->where("brcode", $brcode);
            $budget = (clone $budgetQuery)->whereDate("cutoffdate", $cutoffdate)->first();
            $budget2 = (clone $budgetQuery)->whereDate("cutoffdate", "<=", $cutoffdate)->whereDate("cutoffdate", ">=", $currentYear)->first();

            $glQuery = tFin_GlTrans::selectRaw("SUM(credit-debit) as total")->where("acctcode", $row["acctcode"])->where("brcode", $brcode);
            $gl1 = (clone $glQuery)->whereDate("cutoffdate", $cutoffdate)->first();
            $gl2 = (clone $glQuery)->whereDate("cutoffdate", ">=", $currentYear)->whereDate("cutoffdate", "<=", $cutoffdate)->first();
            $gl3 = (clone $glQuery)->whereDate("cutoffdate", $previousactual2)->first();

            $bg_amount = $budget ? floatval($budget->amount) : 0.00;
            $bg_amount2 = $budget2 ? floatval($budget2->amount) : 0.00;
            $gl_amount = $gl1 ? floatval($gl1->total) : 0.00;
            $gl_amount2 = $gl2 ? floatval($gl2->total) : 0.00;
            $gl_amount3 = $gl3 ? floatval($gl3->total) : 0.00;

            $gl_amountquery = tJvDvHead::selectRaw('SUM(debit-credit) as total')
                ->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $brcode)
                ->where('acctcode', $row["acctcode"])
                ->whereBetween(DB::raw('CAST(bookdate AS DATE)'), [$previousactual2, $previousactual]);

            if ((float) $gl_amountquery->first()->total == 0) {
                $gl_amountquery = $gl_amountquery
                    ->whereIn('tJvDvBodyDetail.jvnumber', [$exclude_previous])
                    ->first();
            }

            if (!empty($gl_amountquery) == null) {
                $gl_amountdec1 = floatval($gl_amountquery->total) == 0
                    ? 0.00
                    : floatval($gl_amountquery->total);
            } else {
                $gl_amountdec1 = 0.00;
            }

            $gl_amount3 -= $gl_amountdec1;

            [
                'variance' => $variance,
                'variance2' => $variance2,
                'percentage' => $percentage,
                'percentage2' => $percentage2
            ] = $this->computeVariance($bg_amount, $bg_amount2, $gl_amount, $gl_amount2, 1);

            $gl4 = (clone $glQuery)
                ->whereDate("cutoffdate", "<=", $previousactual2)
                ->whereDate("cutoffdate", ">=", $previousactual4)
                ->first();

            $gl_amount4 = $gl4 ? floatval($gl4->total) : 0.00;

            if (
                $bg_amount != 0.00 ||
                $bg_amount2 != 0.00 ||
                $gl_amount != 0.00 ||
                $gl_amount2 != 0.00 ||
                $gl_amount3 != 0.00 ||
                $gl_amount4 != 0.00
            ) {
                $list[] = [
                    "acctcode" => $row["acctcode"],
                    "acctname" => $row["acctname"],
                    "bg_amount" => $bg_amount,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount2" => $gl_amount2,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                ];
            }
        }
        return $list;
    }

    public function getDisarrayA($arr, $code, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $gl_select = "sum(credit-debit) as total";

        $tempcode = '';
        $list = [];
        $tempsched = '';
        foreach ($arr[$code] as $row) {
            $acctcode = $row["acctcode"];
            $xacctcode = substr($acctcode, 0, 5);
            $acctname = $row["acctname"];
            $acctname = $xacctcode == "400 1" ? "REALIZED GROSS PROFIT" : $acctname;
            $sched = $this->getSchedTitle($acctcode);
            if ($tempcode != $xacctcode) {
                [
                    "bg_amount" => $bg_amount,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "gl_amount2" => $gl_amount2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2
                ] = $this->getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 5, 1, $gl_select);

                if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                    $list[] = array("acctcode" => $acctcode, "acctname" => $acctname, "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4, "sched" => $tempsched != $sched ? $sched : '');

                    $tempsched = $sched;
                }
                $tempcode = $xacctcode;
            }
        }
        return $list;
    }

    public function getDisarrayB($arr, $code, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $gl_select = "sum(debit-credit) as total";

        $tempcode = '';
        $list = [];
        $tempsched = '';
        foreach ($arr[$code] as $row) {
            $acctcode = $row["acctcode"];
            $xacctcode = substr($acctcode, 0, 3);
            $acctname = $row["acctname"];
            $sched = $this->getSchedTitle($acctcode);
            if ($tempcode != $xacctcode) {
                [
                    "bg_amount" => $bg_amount,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "gl_amount2" => $gl_amount2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2
                ] = $this->getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 3, 0, $gl_select);

                if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                    $list[] = array("acctcode" => $acctcode, "acctname" => $acctname, "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4, "sched" => $tempsched != $sched ? $sched : '');

                    $tempsched = $sched;
                }

                $tempcode = $xacctcode;
            }
        }
        return $list;
    }

    public function getDisarrayC($arr, $code, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $gl_select = "sum(debit-credit) as total";
        $list = [];


        $tempcode = '';
        $tempsched = '';
        foreach ($arr[$code] as $row) {
            $existing = false;
            $acctcode = $row["acctcode"];
            $xacctcode = substr($acctcode, 0, 3);
            $acctname = $row["acctname"];
            $sched = $this->getSchedTitle($acctcode);
            if ($tempcode != $xacctcode || $acctcode == "700 000") {
                [
                    "bg_amount" => $bg_amount,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "gl_amount2" => $gl_amount2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2
                ] = $this->getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 3, 0, $gl_select);

                if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                    $existing = true;
                    $tempsched = $sched;
                }
                $tempcode = $xacctcode;
            }

            if ($existing) {
                $list[] = array("acctcode" => $acctcode, "acctname" => $acctname, "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4, "sched" => $tempsched != $sched ? $sched : $tempsched);
            }
        }
        return $list;
    }

    public function getDisarrayD($arr, $code, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, $select)
    {
        $gl_select = "sum(debit-credit) as total";
        $list = [];

        switch ($code) {
            case 501:
            case 502:
            case 503:
                $code = 500;
                break;
        }

        $tempcode = '';
        $tempsched = '';
        foreach ($arr[$code] as $row) {
            $acctcode = $row["acctcode"];
            $xacctcode = substr($acctcode, 0, $select);
            $acctname = $row["acctname"];

            $acctcode = $row["acctcode"];

            if (in_array($acctcode, $this->excludedDisarrayDAccounts)) {
                continue;
            }

            $xacctcode = substr($acctcode, 0, $select);

            $sched = $this->getSchedTitle($acctcode);
            if ($tempcode != $xacctcode) {
                [
                    "bg_amount" => $bg_amount,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "gl_amount2" => $gl_amount2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2
                ] = $this->getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, $select, 0, $gl_select);

                if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                    $list[] = array("acctcode" => $acctcode, "acctname" => $acctname, "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4, "sched" => $tempsched != $sched ? $sched : '');

                    $tempsched = $sched;
                }

                $tempcode = $xacctcode;
            }
        }
        return $list;
    }

    public function getDisarrayE($arr, $code, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, $previouscutoffdate)
    {
        $gl_select = "sum(debit-credit) as total";

        $tempsched = '';
        $list = [];

        foreach ($arr[$code] as $row) {
            $acctcode = $row["acctcode"];
            $acctname = $row["acctname"];
            $sched = $this->getSchedTitle($acctcode);

            $gl_amount = 0;
            $variance = 0;
            $percentage = 0;
            $gl_amount2 = 0;
            $gl_amount3 = 0;
            $gl_amount4 = 0;
            $variance2 = 0;
            $percentage2 = 0;

            if ($acctcode == "700 460") {

                $budgetQuery = tFin_Budget::selectRaw("SUM(amount) as amount")->where("acctcode", "700 460")->where("brcode", $brcode);
                $budget = (clone $budgetQuery)->whereDate("cutoffdate", $cutoffdate)->first();
                $budget2 = (clone $budgetQuery)->whereDate("cutoffdate", "<=", $cutoffdate)->whereDate("cutoffdate", ">=", $currentYear)->first();

                $bg_amount = $budget ? floatval($budget->amount) : 0.00;
                $bg_amount2 = $budget2 ? floatval($budget2->amount) : 0.00;

                $glQuery = tFin_GlTrans::selectRaw($gl_select)->where("brcode", $brcode)->where("acctcode", "700 460");
                $gl1 = (clone $glQuery)->whereDate("cutoffdate", $cutoffdate)->first();
                $gl2 = (clone $glQuery)->whereDate("cutoffdate", ">=", $currentYear)->whereDate("cutoffdate", "<=", $previouscutoffdate)->first();
                $gl3 = (clone $glQuery)->whereDate("cutoffdate", $previousactual2)->first();

                $gl_amount = $gl1 ? floatval($gl1->total) : 0.00;
                $gl_amount2 = $gl2 ? floatval($gl2->total) : 0.00;
                $gl_amount3 = $gl3 ? floatval($gl3->total) : 0.00;

                $gl_amount2 += $gl_amount;

                [
                    'variance' => $variance,
                    'variance2' => $variance2,
                    'percentage' => $percentage,
                    'percentage2' => $percentage2
                ] = $this->computeVariance(
                    $bg_amount,
                    $bg_amount2,
                    $gl_amount,
                    $gl_amount2,
                    0
                );

                $gl4 = (clone $glQuery)->whereDate("cutoffdate", "<=", $previousactual2)->whereDate("cutoffdate", ">=", $previousactual3)->first();
                $gl_amount4 = $gl4 ? floatval($gl4->total) : 0.00;

                if (
                    $bg_amount != 0.00 ||
                    $bg_amount2 != 0.00 ||
                    $gl_amount != 0.00 ||
                    $gl_amount2 != 0.00 ||
                    $gl_amount3 != 0.00 ||
                    $gl_amount4 != 0.00
                ) {
                    $list[] = [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "bg_amount" => $bg_amount,
                        "gl_amount" => $gl_amount,
                        "variance" => $variance,
                        "percentage" => $percentage,
                        "bg_amount2" => $bg_amount2,
                        "gl_amount2" => $gl_amount2,
                        "variance2" => $variance2,
                        "percentage2" => $percentage2,
                        "gl_amount3" => $gl_amount3,
                        "gl_amount4" => $gl_amount4,
                        "sched" => $tempsched != $sched ? $sched : '',
                    ];

                    $tempsched = $sched;
                }

                break;
            }
        }
        return $list;
    }

    public function getDisarrayI($arr, $code, $acctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $list = [];
        $tempsched = '';
        foreach ($arr[$code] as $row) {
            $acctname = $row["acctname"];
            $sched = $this->getSchedTitle($acctcode);
            [
                "bg_amount" => $bg_amount,
                "bg_amount2" => $bg_amount2,
                "gl_amount" => $gl_amount,
                "variance" => $variance,
                "percentage" => $percentage,
                "gl_amount2" => $gl_amount2,
                "gl_amount3" => $gl_amount3,
                "gl_amount4" => $gl_amount4,
                "variance2" => $variance2,
                "percentage2" => $percentage2
            ] = $this->getSpecificDisarrayQuery($acctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);

            if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                $list[] = array("acctname" => $acctname, "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4, "sched" => $tempsched != $sched ? $sched : '');
                $tempsched = $sched;
            }
        }
        return $list;
    }

    public function getDisarrayManagementFee($brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3)
    {
        $acctcode = '700 540';
        $list = [];

        $coa = LBCoa::selectRaw("acctcode, RTRIM(acctname) as acctname")->where('acctcode', $acctcode)->first();

        if (!$coa) {
            return $list;
        }

        [
            "bg_amount" => $bg_amount,
            "bg_amount2" => $bg_amount2,
            "gl_amount" => $gl_amount,
            "variance" => $variance,
            "percentage" => $percentage,
            "gl_amount2" => $gl_amount2,
            "gl_amount3" => $gl_amount3,
            "gl_amount4" => $gl_amount4,
            "variance2" => $variance2,
            "percentage2" => $percentage2,
        ] = $this->getSpecificDisarrayQuery($acctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);

        $list[] = array(
            "acctcode" => $acctcode,
            "acctname" => trim($coa->acctname),
            "bg_amount" => $bg_amount,
            "gl_amount" => $gl_amount,
            "variance" => $variance,
            "percentage" => $percentage,
            "bg_amount2" => $bg_amount2,
            "gl_amount2" => $gl_amount2,
            "variance2" => $variance2,
            "percentage2" => $percentage2,
            "gl_amount3" => $gl_amount3,
            "gl_amount4" => $gl_amount4,
        );

        return $list;
    }

    public function getCutoffDates($cutoff)
    {
        $nextcutoff = Carbon::parse($cutoff)->addMonth()->format('Y-m-d');
        // $endcutoff = Carbon::parse($cutoff)->addMonth()->subDay()->format('Y-m-d');
        $endcutoff = $cutoff;
        $previouscutoffdate = Carbon::parse($cutoff)->subMonth()->format('Y-m-01');
        $cutoffdate = Carbon::parse($cutoff)->format('Y-m-01');
        $currentMonth = Carbon::parse($cutoff)->format('F');
        $currentYear = Carbon::parse($cutoff)->format('Y-01-01');
        $comparative = Carbon::parse($cutoff)->subYear()->format("Y-12-01");
        $previousactual = Carbon::parse($cutoff)->subYear()->addMonth()->subDay()->format('Y-m-d');
        $previousactual2 = Carbon::parse($cutoff)->subYear()->format('Y-m-01');
        $previousactual3 = Carbon::parse($cutoff)->subYear()->format('Y-01-01');
        $previousyear = Carbon::parse($cutoff)->subYear()->format("Y");

        return ["nextcutoff" => $nextcutoff, "endcutoff" => $endcutoff, "cutoffdate" => $cutoffdate, "currentMonth" => $currentMonth, "currentYear" => $currentYear, "previousactual" => $previousactual, "previousactual2" => $previousactual2, "previousactual3" => $previousactual3, "previousyear" => $previousyear, "comparative" => $comparative, "previouscutoffdate" => $previouscutoffdate];
    }

    public function printStatementOfIncomeSchedule($brcode, $cutoff, $acctcode)
    {
        $array = $disarray = $coaarray = [];
        $managementFee = [];
        $xacctcode = intval(substr($acctcode, 0, 4));
        $title = "";
        $schedule = "";
        $branch = $this->getBranch($brcode);
        ["endcutoff" => $endcutoff, "cutoffdate" => $cutoffdate, "currentMonth" => $currentMonth, "currentYear" => $currentYear, "previousactual" => $previousactual, "previousactual2" => $previousactual2, "previousactual3" => $previousactual3, "previousyear" => $previousyear] = $this->getCutoffDates($cutoff);

        if (!$this->checkIfPosted($brcode, $cutoffdate)) {
            return response()->json(["message" => "General Ledger Transactions not yet posted!"], 400);
        }

        $coa = null;
        $condition = "";
        $tempcode = "";

        if ($xacctcode == 400) {
            $condition = "left(acctcode,5)='400 1'";
            $title = "REALIZED GROSS PROFIT";
            $schedule = "Schedule A";
        } else if ($xacctcode == 500 || $xacctcode == 501 || $xacctcode == 502 || $xacctcode == 503) {
            $condition = "left(acctcode,2)='50'";
            $title = "DIRECT COST";
            $schedule = "Schedule B";
        } else if ($xacctcode == 600) {
            $condition = "left(acctcode,3)='600'";
            $title = "MARKETING AND SELLING EXPENSES";
            $schedule = "Schedule C";
        } else if ($xacctcode == 700 && $acctcode != '700 460') {
            $condition = "left(acctcode,3)='700'";
            $title = "GENERAL AND ADMINISTRATIVE EXPENSES";
            $schedule = "Schedule D";
        } else if ($xacctcode == 800) {
            $condition = "left(acctcode,3)='800'";
            $title = "PARK OPERATING EXPENSES";
            $schedule = "Schedule E";
        } else if ($xacctcode == 900) {
            $condition = "left(acctcode,2)='90'";
            $title = "HEAD OFFICE EXPENSE";
            $schedule = "Schedule F";
        } else if ($xacctcode == 1000) {
            $condition = "left(acctcode,4)='1000'";
            $title = "EXECUTIVE EXPENSES";
            $schedule = "Schedule G";
        } else if ($xacctcode == 1100) {
            $condition = "left(acctcode,4)='1100'";
            $title = "CENTRAL DEPARTMENT EXPENSES";
            $schedule = "Schedule H";
        } else if ($acctcode == '700 460') {
            $condition = "acctcode='700 460'";
            $title = "PROVISION FOR INCOME TAX";
            $schedule = "Schedule I";
        }
        // -- NASA LEGACY NA TO PERO DI PA AVAILABLE YUNG PRINT DI KO NA BURAHIN BAKA KAILANGANIN NEXT TIME
        // else if ($acctcode == '701 100') {
        //     $condition = "acctcode='701 100'";
        //     $title = "GARDENS SPRINGS RESORT";
        //     $schedule = "Schedule J";
        // }

        $coa = LBCoa::selectRaw("distinct(acctcode) as acctcode, acctname")->whereRaw($condition)->orderBy("acctcode")->get();

        // return $coa;
        foreach ($coa as $obj) {
            $coaarray[] = array("subcode" => floatval(substr($obj->acctcode, 0, 4)), "acctcode" => $obj->acctcode, "acctname" => $obj->acctname);
        }

        sort($coaarray);

        foreach ($coaarray as $obj) {
            $acctcode = trim($obj["acctcode"]);
            $acctname = trim($obj["acctname"]);

            $code = $xacctcode == 1100 ? 1100 : $this->getCode($obj["subcode"]);

            $disarray[$code][] = array("acctcode" => $acctcode, "acctname" => $acctname);
        }
        // return $disarray;
        $header = (object) ["title" => "STATEMENT OF INCOME SCHEDULE - " . $title, "branch_location" => $branch->BusName, "brloc" => $branch->BrLoc, "previousactual" => $previousactual, "previousyear" => $previousyear, "currentmonth" => $currentMonth, "endcutoff" => $endcutoff];
        $loadview = "";

        switch ($xacctcode) {
            case 400:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedA";
                break;
            case 500:
            case 501:
            case 502:
            case 503:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedB";
                break;
            case 600:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedC";
                break;
            case 700:
                if ($acctcode != '700 460') {
                    $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedD";
                }
                break;
            case 800:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedE";
                break;
            case 900:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedF";
                break;
            case 1000:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedG";
                break;
            case 1100:
                $loadview = "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedH";
                break;
        }

        // return $disarray;
        if ($xacctcode == 400) {
            $array = $this->getDisarraySchedA($disarray[400], $brcode, $cutoffdate, $currentYear, $previousactual2, $previousyear, $previousactual, $previousactual3);
        } else if ($xacctcode >= 500 && $xacctcode <= 1100 && $acctcode != '700 460') {
            $array = $this->getDisarrayD($disarray, $xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 7);

            if ($xacctcode == 700) {
                $managementFee = $this->getDisarrayManagementFee($brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            }
        } else if ($acctcode == '700 460') {
            $array = $this->getDisarrayI($disarray, 700, $acctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            $loadview =  "Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.IncomeScheduled.SchedI";
        }
        $footer = $this->getPrintFooter($schedule, $endcutoff);

        $pdf = Pdf::loadView($loadview, [
            "header" => $header,
            "array" => $array,
            "managementFee" => $managementFee,
            "footer" => $footer,
        ]);

        return $pdf->setPaper('legal', 'landscape')->stream('schedule.pdf');
    }

    public function printStatementOfIncomeIntermentA($brcode, $cutoff, $acctcode)
    {
        set_time_limit(0);

        // initialize
        $disarray = $schedA = $schedB = [];
        $xacctcode = substr($acctcode, 0, 4);
        $cases = $cases1 = 0;
        $footer = [];
        $branch = $this->getBranch($brcode);
        ["endcutoff" => $endcutoff, "cutoffdate" => $cutoffdate, "currentMonth" => $currentMonth, "currentYear" => $currentYear, "previousactual" => $previousactual, "previousactual2" => $previousactual2, "previousactual3" => $previousactual3, "previousyear" => $previousyear] = $this->getCutoffDates($cutoff);

        if (!$this->checkIfPosted($brcode, $cutoffdate)) {
            return response()->json(["message" => "General Ledger Transactions not yet posted!"], 400);
        }

        $io = areaGPR::select(DB::raw("DISTINCT (areaid) as aid"), "areaname", "brcode")->where("bookcode", $brcode)->groupBy("areaid", "AreaName", "brcode")->get();

        foreach ($io as $obj) {
            $db = trim($obj->brcode) == "018" ? "IARS" : "IARS_" . trim($obj->brcode);
            $query = DB::connection($db)->table("lbbranchlotarea as lotarea")
                ->selectRaw("COUNT(iomaster.ionumber) as cases")
                ->join("tIOMaster as iomaster", "iomaster.areaname", "=", "lotarea.areaname")
                ->whereMonth("iomaster.iodate", Carbon::parse($cutoff)->format("m"))
                ->whereYear("iomaster.iodate", Carbon::parse($endcutoff)->format("Y"))
                ->whereIn("DeceasedType", ['ADULT', 'INFANT', 'CHILD', 'BONE', 'ASH'])
                ->whereNull("Cancelled")
                ->where(function ($query) {
                    $query->whereNotNull("Ornumber")
                        ->orWhere("Ornumber", "!=", '');
                });

            $query1 = DB::connection($db)->table("lbbranchlotarea as lotarea")
                ->selectRaw("COUNT(iomaster.ionumber) as cases")
                ->join("tIOMaster as iomaster", "iomaster.areaname", "=", "lotarea.areaname")
                ->whereBetween("iodate", [$currentYear, $endcutoff])
                ->whereIn("DeceasedType", ['ADULT', 'INFANT', 'CHILD', 'BONE', 'ASH'])
                ->whereNull("Cancelled")
                ->where(function ($query) {
                    $query->whereNotNull("Ornumber")
                        ->orWhere("Ornumber", "!=", '');
                });

            $chck = $obj->aid == "0102" ? $query->whereRaw("iomaster.areaname LIKE 'COURT OF STO. NI%'") : $query->where("iomaster.areaname", $obj->areaname);
            $chck = $chck->first();

            $chck1 = $obj->aid == "0102" ? $query1->whereRaw("iomaster.areaname LIKE 'COURT OF STO. NI%'") : $query1->where("iomaster.areaname", $obj->areaname);
            $chck1 = $chck1->first();

            $cases += !$chck ? 0 : intval($chck->cases);
            $cases1 += !$chck1 ? 0 : intval($chck1->cases);
        }


        $coa = LBCoa::selectRaw("distinct(acctcode) as acctcode, acctname")->where(DB::raw("left(acctcode,5)"), "400 3")->orWhere(DB::raw("left(acctcode,3)"), "503")->orderBy("acctcode")->get();

        if (count($coa) <= 0) {
            return response()->json(["message" => "No data found"], 400);
        }

        foreach ($coa as $obj) {
            $subcode = intval(substr($obj->acctcode, 0, 4));
            $acctcode = trim($obj->acctcode);
            $acctname = trim($obj->acctname);

            if ($subcode >= 400 && $subcode < 500) {
                $disarray[400][] = array("acctcode" => $acctcode, "acctname" => $acctname);
            } elseif ($subcode == 503 && $subcode < 600) {
                $disarray[503][] = array("acctcode" => $acctcode, "acctname" => $acctname);
            }
        }

        foreach ($disarray[400] as $obj) {
            $bg_amount = $gl_amount = $variance = $percentage = $bg_amount2 = $gl_amount2 = $gl_amount3 = $gl_amount4 = $variance2 = $percentage2 = 0;
            [
                "bg_amount" => $bg_amount,
                "bg_amount2" => $bg_amount2,
                "gl_amount" => $gl_amount,
                "variance" => $variance,
                "percentage" => $percentage,
                "gl_amount2" => $gl_amount2,
                "gl_amount3" => $gl_amount3,
                "gl_amount4" => $gl_amount4,
                "variance2" => $variance2,
                "percentage2" => $percentage2,
            ] = $this->getDisarrayQuery($obj["acctcode"], $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, strlen($obj["acctcode"]), 0, "sum(credit-debit) as total");

            if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                $schedA[] = array("acctcode" => $obj["acctcode"], "acctname" => $obj["acctname"], "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4);
            }
        }

        $tempcode = '';

        foreach ($disarray[503] as $obj) {
            $bg_amount = $gl_amount = $variance = $percentage = $bg_amount2 = $gl_amount2 = $gl_amount3 = $gl_amount4 = $variance2 = $percentage2 = 0;
            $xacctcode = substr($obj["acctcode"], 0, 7);

            if ($tempcode != $xacctcode) {
                [
                    "bg_amount" => $bg_amount,
                    "bg_amount2" => $bg_amount2,
                    "gl_amount" => $gl_amount,
                    "variance" => $variance,
                    "percentage" => $percentage,
                    "gl_amount2" => $gl_amount2,
                    "gl_amount3" => $gl_amount3,
                    "gl_amount4" => $gl_amount4,
                    "variance2" => $variance2,
                    "percentage2" => $percentage2,
                ] = $this->getDisarrayQuery($xacctcode, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 7, 1, "sum(debit-credit) as total");
            }

            if ($bg_amount != 0.00 || $bg_amount2 != 0.00 || $gl_amount != 0.0 || $gl_amount2 != 0.0 || $gl_amount3 != 0.00 || $gl_amount4 != 0.00) {
                $schedB[] = array("acctcode" => $obj["acctcode"], "acctname" => $obj["acctname"], "bg_amount" => $bg_amount, "gl_amount" => $gl_amount, "variance" => $variance, "percentage" => $percentage, "bg_amount2" => $bg_amount2, "gl_amount2" => $gl_amount2, "variance2" => $variance2, "percentage2" => $percentage2, "gl_amount3" => $gl_amount3, "gl_amount4" => $gl_amount4);
            }

            $tempcode = $xacctcode;
        }

        $header = (object) ["brloc" => $branch->BusName, "busname" => $branch->BusName, "cases" => $cases, "cases1" => $cases1, "previousactual" => $previousactual, "previousyear" => $previousyear, "currentmonth" => $currentMonth, "endcutoff" => $endcutoff, "title" => "STATEMENT OF INCOME SCHEDULE - INTERMENT INCOME"];

        $footer = $this->getPrintFooter(
            "Statement of Income Schedule A - Interment Income",
            $endcutoff,
            ""
        );

        return Pdf::loadView("Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.statement-of-income-scheda", ["header" => $header, "schedA" => $schedA, "schedB" => $schedB, "footer" => $footer])->setPaper('letter', 'portrait')->stream("interment_income_scheduled-A.pdf");
    }

    public function getStatementOfIncomeData($brcode, $cutoff)
    {
        ["cutoffdate" => $cutoffdate, "currentMonth" => $currentMonth, "currentYear" => $currentYear, "previousactual2" => $previousactual2, "previousactual3" => $previousactual3, "previouscutoffdate" => $previouscutoffdate] = $this->getCutoffDates($cutoff);

        $coaarray = [];
        $disarray = array();

        if ($this->checkIfPosted($brcode, $cutoffdate)) {
            $coa = LBCoa::selectRaw('acctcode, RTRIM(acctname) as acctname, SUBSTRING(acctcode, 0, 5) as subcode')
                ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), '>=', 40)
                ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 4)'), '>=', 1000)
                ->orderBy('acctcode')
                ->distinct('acctcode')
                ->get();

            foreach ($coa as $coa_obj) {
                $coaarray[] = array("subcode" => floatval(substr($coa_obj->acctcode, 0, 4)), "acctcode" => trim($coa_obj->acctcode), "acctname" => trim($coa_obj->acctname));
            }

            sort($coaarray);

            foreach ($coaarray as $obj) {
                $acctcode = trim($obj["acctcode"]);
                $acctname = trim($obj["acctname"]);

                $code = $this->getCode($obj["subcode"]);

                $disarray[$code][] = array("acctcode" => $acctcode, "acctname" => $acctname);
            }

            $disarrayA = $this->getDisarrayA($disarray, 400, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            $disarrayB = $this->getDisarrayB($disarray, 500, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            $disarrayC = $this->getDisarrayC($disarray, 600, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            $addArrayC = $this->getDisarrayC($disarray, 700, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);

            $disarrayE = $this->getDisarrayE($disarray, 700, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, $previouscutoffdate);

            $arrayC = $this->getDisarrayC($disarray, 800, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);
            $disarrayC = [...$disarrayC, ...$addArrayC, ...$arrayC];

            $disarrayD = $this->getDisarrayD($disarray, 900, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 2);
            $arrayD = $this->getDisarrayD($disarray, 1000, $brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3, 5);
            $disarrayD = [...$disarrayD, ...$arrayD];

            $disarrayManagementFee = $this->getDisarrayManagementFee($brcode, $cutoffdate, $currentYear, $currentMonth, $previousactual2, $previousactual3);

            return response()->json(["message" => "Data found", "list" => ["disarrayA" => $disarrayA, "disarrayB" => $disarrayB, "disarrayC" => $disarrayC, "disarrayD" => $disarrayD, "disarrayE" => $disarrayE, "disarrayManagementFee" => $disarrayManagementFee], "status" => 201]);
        } else {
            return response()->json(["message" => "No posted GL!", "list" => [], "status" => 400]);
        }
    }

    public function printStatementOfIncome(Request $request)
    {
        set_time_limit(0);
        $branch = $this->getBranch($request->brcode);
        ["endcutoff" => $endcutoff, "currentMonth" => $currentMonth, "currentYear" => $currentYear, "previousactual" => $previousactual, "previousyear" => $previousyear] = $this->getCutoffDates($request->cutoffdate);

        if (substr($currentYear, 0, 4) > 2017) {
            $chck = tFin_Cummulative_Sharing::where("brcode", $request->brcode)->first();
            if (!$chck) {
                return response()->json(["message" => "Previous Statemet of Income not posted!"], 400);
            }
        }

        $branch = $this->getBranch($request->brcode);
        $header = (object) ["branch_location" => $branch->BrLoc, "brloc" => $branch->BrLoc, "previousactual" => $previousactual, "previousyear" => $previousyear, "currentmonth" => $currentMonth, "endcutoff" => $endcutoff, "title" => "STATEMENT OF INCOME"];

        $footer = $this->getPrintFooter(
            "Statement of Income",
            $header->endcutoff
        );
        return Pdf::loadView(
            'Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.statement-of-income-all',
            ['header' => $header, "disarrayA" => $request->disarrayA ?? [], "disarrayB" => $request->disarrayB ?? [], "disarrayC" => $request->disarrayC ?? [], "disarrayD" => $request->disarrayD ?? [], "disarrayE" => $request->disarrayE ?? [], "disarrayManagementFee" => $request->disarrayManagementFee ?? [],  "footer" => $footer]
        )->setPaper('legal', 'landscape')->stream("incomestatement.pdf");
    }


    public function getAllData($brcode, $cutoff)
    {
        set_time_limit(0);

        $branch = $this->getBranch($brcode);
        $cutoffdate = Carbon::parse($cutoff)->format('Y-m-01');
        $currentMonth = Carbon::parse($cutoff)->format('F');
        $currentYear = Carbon::parse($cutoff)->format('Y');
        $previousactual = Carbon::parse($cutoff)->subYear()->addMonth()->subDay()->format('Y-m-d');
        $previousactual2 = Carbon::parse($cutoff)->subYear()->format('Y-m-01');
        $previousactual3 = Carbon::parse($cutoff)->subYear()->format('Y-01-01');


        try {
            $check = tFin_GlTrans::select('posted')->where('brcode', $brcode)->whereDate("cutoffdate", $cutoffdate)->first();
            if ($this->checkIfPosted($brcode, $cutoffdate)) {
                $draft = $check->posted == "0" ? "(DRAFT ONLY)" : "";
                $coa = LBCoa::selectRaw('acctcode, RTRIM(acctname) as acctname, SUBSTRING(acctcode, 0, 5) as subcode')
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), '>=', 40)
                    ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 4)'), '>=', 1000)
                    ->orderBy('acctcode')
                    ->distinct('acctcode')
                    ->get();

                $array = (object) ['a' => [], 'b' => [], 'c' => [], 'd' => [], 'e' => [], 'f' => [], 'g' => []];
                $disarray = (object) ["a" => [], "b" => [], "b1" => [], "b2" => [], "b3" => [], "c" => [], "d" => [], "e" => [], 'f' => [], 'g' => [], 'h' => [], 'i' => []];

                // Insert data to array
                foreach ($coa as $arr) {
                    if (intval($arr->subcode) >= 1000 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->g, $arr);
                    } else if (intval($arr->subcode) >= 900 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->f, $arr);
                    } else if (intval($arr->subcode) >= 800 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->e, $arr);
                    } else if (intval($arr->subcode) >= 700 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->d, $arr);
                    } else if (intval($arr->subcode) >= 600 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->c, $arr);
                    } else if (intval($arr->subcode) >= 500 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->b, $arr);
                    } else if (intval($arr->subcode) >= 400 && !str_contains($arr->acctcode, '-')) {
                        array_push($array->a, $arr);
                    }
                }

                foreach ($array->a as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 5);
                    $xacctcode = $xacctcode == '400 1' ? 'REALIZED GROSS PROFIT' : $xacctcode;
                    $subArr = $this->getAmounts(1, 5, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'A';
                        $subArr->title = 'REALIZED GROSS PROFIT';
                        $subArr->acctname = $arr->acctname;
                        array_push($disarray->a, $subArr);
                    }
                }
                foreach ($array->b as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'B';
                        $subArr->acctname = $arr->acctname;
                        $subArr->title = 'DIRECT COST';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                        $subArr->variance = $var["variance"];
                        $subArr->variance2 = $var["variance2"];
                        $subArr->percentage = $var["percentage"];
                        $subArr->percentage2 = $var["percentage2"];
                        if ($xacctcode == 500) {
                            array_push($disarray->b, $subArr);
                        } else if ($xacctcode == 501) {
                            array_push($disarray->b1, $subArr);
                        } else if ($xacctcode == 502) {
                            array_push($disarray->b2, $subArr);
                        } else if ($xacctcode == 503) {
                            array_push($disarray->b3, $subArr);
                        }
                    }
                }

                foreach ($array->c as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'C';
                        $subArr->acctname = $arr->acctname;
                        $subArr->sched = 'MARKETING AND SELLING EXPENSES';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                        $subArr->variance = $var["variance"];
                        $subArr->variance2 = $var["variance2"];
                        $subArr->percentage = $var["percentage"];
                        $subArr->percentage2 = $var["percentage2"];
                        array_push($disarray->c, $subArr);
                    }
                }

                foreach ($array->d as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    if ($arr->acctcode != '700 460') {
                        $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '!=', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                            ->first();
                        if ($currentMonth == "January") {
                            $gl_amount4 = $gl_amount3;
                        } else {
                            $gl = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                                ->where('brcode', $brcode)
                                ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                                ->where('acctcode', '!=', '700 460')
                                ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                                ->first();
                            $gl_amount4 = $gl->total;
                        }
                        if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                            $subArr->sched = 'D';
                            $subArr->acctname = $arr->acctname;
                            $subArr->title = 'GENERAL AND ADMINISTRATIVE EXPENSES';
                            $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                            $subArr->variance = $var["variance"];
                            $subArr->variance2 = $var["variance2"];
                            $subArr->percentage = $var["percentage"];
                            $subArr->percentage2 = $var["percentage2"];
                            array_push($disarray->d, ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4]);
                        }
                    } else {
                        $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                            ->first();
                        $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                            ->first();
                        $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                            ->where('brcode', $brcode)
                            ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                            ->where('acctcode', '700 460')
                            ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                            ->first();
                        if ($currentMonth == "January") {
                            $gl_amount4 = $gl_amount3;
                        } else {
                            $gl = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                                ->where('brcode', $brcode)
                                ->where(DB::raw('SUBSTRING(acctcode, 1, 3)'), $xacctcode)
                                ->where('acctcode', '700 460')
                                ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                                ->first();
                            $gl_amount4 = $gl->total;
                        }
                        if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                            $subArr->sched = 'I';
                            $subArr->acctname = $arr->acctname;
                            $subArr->title = 'PROVISION FOR INCOME TAX';
                            array_push($disarray->i, $subArr);
                        }
                    }
                }
                foreach ($array->e as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 3);
                    $subArr = $this->getAmounts(0, 3, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'E';
                        $subArr->acctname = $arr->acctname;
                        $subArr->title = 'PARK OPERATING EXPENSE';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                        $subArr->variance = $var["variance"];
                        $subArr->variance2 = $var["variance2"];
                        $subArr->percentage = $var["percentage"];
                        $subArr->percentage2 = $var["percentage2"];
                        array_push($disarray->e, $subArr);
                    }
                }
                foreach ($array->f as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 2);
                    $subArr = $this->getAmounts(0, 2, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);

                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = 'F';
                        $subArr->acctname = $arr->acctname;
                        $subArr->title = 'HEAD OFFICE EXPENSE';
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                        $subArr->variance = $var["variance"];
                        $subArr->variance2 = $var["variance2"];
                        $subArr->percentage = $var["percentage"];
                        $subArr->percentage2 = $var["percentage2"];
                        array_push($disarray->f, $subArr);
                        $sched = '';
                    }
                }
                foreach ($array->g as $arr) {
                    $xacctcode = substr($arr->acctcode, 0, 5);
                    $sched = 'G';
                    if (substr($arr->acctcode, 0, 2) == '11') {
                        $sched = 'H';
                    }
                    $subArr = $this->getAmounts(0, 5, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, $currentMonth);
                    if ($subArr->bg_amount != '0.00' || $subArr->bg_amount2 != '0.00' || $subArr->gl_amount != '0.00' || $subArr->gl_amount2 != '0.00' || $subArr->gl_amount3 != '0.00') {
                        $subArr->sched = $sched;
                        $subArr->acctname = $arr->acctname;
                        $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                        $subArr->variance = $var["variance"];
                        $subArr->variance2 = $var["variance2"];
                        $subArr->percentage = $var["percentage"];
                        $subArr->percentage2 = $var["percentage2"];
                        if ($sched == 'G' && intval($xacctcode) == 1000) {
                            $subArr->title = 'EXECUTIVE EXPENSES';
                            array_push($disarray->g, $subArr);
                        } else if ($sched == 'H' && intval($xacctcode) == 1100) {
                            $subArr->title = 'CENTRAL DEPARTMENT EXPENSES';
                            array_push($disarray->h, $subArr);
                        }
                        $sched = '';
                    }
                }

                // Ito yung request na data
                $head = (object) [
                    'branch_code' => trim($brcode),
                    'branch_location' => $branch->BusName,
                    'previousactual' => $previousactual,
                    'draft' => $draft,
                ];

                return response()->json(["list" => $disarray, "status" => 201]);
            } else {
                // No Error but no data to show
                return response()->json(["message" => "No posted!", "status" => 205]);
            }
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e, "status" => 401]);
        }
    }

    public function printData($brcode, $acct, $cutoff)
    {
        set_time_limit(0);

        $acctcode = intval(substr($acct, 0, 4));
        $cutoffdate = Carbon::parse($cutoff)->format('Y-m-01');
        $currentMonth = Carbon::parse($cutoff)->format('F');
        $xcurrentMonth = Carbon::parse($cutoff)->format('m');
        $currentYear = Carbon::parse($cutoff)->format('Y');
        $previousYear = Carbon::parse($cutoff)->subYear()->format('Y');
        $previousactual = Carbon::parse($cutoff)->subYear()->addMonth()->subDay()->format('Y-m-d');
        $previousactual2 = Carbon::parse($cutoff)->subYear()->format('Y-m-01');
        $previousactual3 = Carbon::parse($cutoff)->subYear()->subMonth()->format('Y-m-d');
        $previousactual4 = Carbon::parse($cutoff)->subYear()->format('Y-01-01');
        $disarray = [];

        $check = tFin_GlTrans::select('posted')->where('brcode', $brcode)->where(DB::raw('CAST(cutoffdate as date)'), $cutoffdate)->first();
        $draft = $check->posted == "0" ? "(DRAFT ONLY)" : "";
        $branch = $this->getBranch($brcode);

        if ($xcurrentMonth == 12) {
            if ($currentYear <= 2017) {
                if ($brcode == "010") {
                    $exclude_current = [$currentYear . '-12-58', $currentYear . '-12-59', $currentYear . '-12-60'];
                    $exclude_previous = [$previousYear . '-12-58', $previousYear . '-12-59', $previousYear . '-12-60'];
                } else {
                    $exclude_current = [$currentYear . '-12-201', $currentYear . '-12-202', $currentYear . '-12-203', $currentYear . '-12-204'];
                    $exclude_previous = [$previousYear . '-12-201', $previousYear . '-12-201', $previousYear . '-12-202'];
                }
            } else if ($brcode == "010") {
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
            DB::raw("CASE WHEN left(acctcode,5)= '400 1' THEN 'REALIZED GROSS PROFIT' WHEN left(acctcode,2)='50' THEN 'DIRECT COST' WHEN left(acctcode,3)='600' THEN 'MARKETING AND SELLING EXPENSES' WHEN left(acctcode,3)='700' THEN 'GENERAL AND ADMINISTRATIVE EXPENSES' WHEN left(acctcode,3)='800' THEN 'PARK OPERATING EXPENSE' WHEN left(acctcode,2)='90' THEN 'HEAD OFFICE EXPENSE' WHEN left(acctcode,4)='1000' THEN 'EXECUTIVE EXPENSES' WHEN left(acctcode,4)='1100' THEN 'CENTRAL DEPARTMENT EXPENSES' WHEN acctcode='700 460' THEN 'PROVISION FOR INCOME TAX' END as Title")
        )
            ->where(DB::raw('left(acctcode,4)'), $acctcode)
            ->orderBy('acctcode')
            ->get();

        if ($acctcode >= 400 || $acctcode <= 499) {

            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 0, 5);
                $subArr = $this->getAmounts(1, 5, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->where('acctcode', '!=', '400 000')
                    ->where('acctcode', '!=', '400 500')
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();
                $subArr->gl_amount3 = floatval($gl_amountdec1->total - $subArr->gl_amount3);
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                $subArr->variance = $var["variance"];
                $subArr->variance2 = $var["variance2"];
                $subArr->percentage = $var["percentage"];
                $subArr->percentage2 = $var["percentage2"];
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $brcode)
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
                $subArr = $this->getAmounts(0, 3, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $subArr->gl_amount2 += $subArr->gl_amount;
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 3)'), $xacctcode)
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();

                if ($brcode == '002' || $brcode == '003' || $brcode == '005' || $brcode == '009' || $brcode == '010' || $brcode == '011' || $brcode == '018' || $brcode == '021') {
                    $subArr->gl_amount3 = $gl_amountdec1->total <= 0 ? $subArr->gl_amount3 : floatval($subArr->gl_amount3 - $gl_amountdec1->total);
                } else if ($brcode != '019') {
                    $subArr->gl_amount3 = $gl_amountdec1->total == 0 ? $subArr->gl_amount3 : floatval($subArr->gl_amount3 - $gl_amountdec1->total);
                }
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                $subArr->variance = $var["variance"];
                $subArr->variance2 = $var["variance2"];
                $subArr->percentage = $var["percentage"];
                $subArr->percentage2 = $var["percentage2"];
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $brcode)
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
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                if ($gl_amount->total == 0) {
                    $gl_amount = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '!=', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                        ->first();
                }
                $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                    ->first();
                if ($gl_amount3->total == 0) {
                    $gl_amount3 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '!=', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                        ->first();
                }

                $var = $this->computeVariance($bg_amount->amount, $bg_amount2->amount, $gl_amount->total, $gl_amount2->total, 0);

                $gl_amount4 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '!=', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                if ($gl_amount4->total) {
                    $gl_amount4 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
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
                array_push($disarray, (object) ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4->total, "variance" => $var["variance"], "variance2" => $var["variance2"], "percentage" => $var["percentage"], "percentage2" => $var["percentage2"]]);
            }
        }
        if (($acctcode >= 700 || $acctcode <= 799) && $acct != '700 460') {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 1, 2);
                $bg_amount = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                $bg_amount2 = tFin_Budget::selectRaw("COALESCE((select sum(amount)), '0.00') as amount")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount2->total += $gl_amount->total;
                $gl_amount = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                    ->first();
                if ($gl_amount->total == 0) {
                    $gl_amount = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $cutoffdate)
                        ->first();
                }
                $gl_amount2 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$currentYear, $cutoffdate])
                    ->first();
                $gl_amount3 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                    ->first();
                if ($gl_amount3->total == 0) {
                    $gl_amount3 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                        ->where('acctcode', '700 460')
                        ->where(DB::raw('cast(cutoffdate as date)'), $previousactual2)
                        ->first();
                }

                $var = $this->computeVariance($bg_amount->amount, $bg_amount2->amount, $gl_amount->total, $gl_amount2->total, 0);

                $gl_amount4 = tFin_GlTrans::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                    ->where('brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 2)'), $xacctcode)
                    ->where('acctcode', '700 460')
                    ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$previousactual4, $previousactual2])
                    ->first();
                if ($gl_amount4->total) {
                    $gl_amount4 = tFin_Gl::selectRaw("COALESCE(SUM(debit-credit), '0.00') as total")
                        ->where('brcode', $brcode)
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

                array_push($disarray, (object) ["bg_amount" => $bg_amount->amount, "bg_amount2" => $bg_amount2->amount, "gl_amount" => $gl_amount->total, "gl_amount2" => $gl_amount2->total, "gl_amount3" => $gl_amount3->total, "gl_amount4" => $gl_amount4->total, "variance" => $var["variance"], "variance2" => $var["variance2"], "percentage" => $var["percentage"], "percentage2" => $var["percentage2"]]);
            }
        }
        if ($acctcode >= 1000) {
            foreach ($coa as $row) {
                $xacctcode = substr($row->acctcode, 0, 5);
                $subArr = $this->getAmounts(0, 5, $brcode, $cutoffdate, $xacctcode, $currentYear, $previousactual2, $previousactual3, '');
                $subArr->gl_amount2 += $subArr->gl_amount;
                $gl_amountdec1 = tJvDvHead::selectRaw('COALESCE(SUM(debit-credit), 0.00) as total')->leftJoin('tJvDvBodyDetail', function ($left_join) {
                    $left_join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })->where('tJvDvHead.brcode', $brcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 0, 5)'), $xacctcode)
                    ->whereBetween(Db::raw('cast(bookdate as date)'), [$previousactual2, $previousactual])
                    ->whereIn('tJvDvBodyDetail.jvnumber', $exclude_previous)
                    ->first();
                $var = $this->computeVariance($subArr->bg_amount, $subArr->bg_amount2, $subArr->gl_amount, $subArr->gl_amount2, 0);
                $subArr->variance = $var["variance"];
                $subArr->variance2 = $var["variance2"];
                $subArr->percentage = $var["percentage"];
                $subArr->percentage2 = $var["percentage2"];
                $gl_amount4 = tFin_GlTrans::selectRaw('COALESCE(SUM(credit-debit), 0.00) as total')
                    ->where('brcode', $brcode)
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
            $head = (object) [
                'branch_code' => trim($brcode),
                'branch_location' => $branch->BusName,
                'previousactual' => $previousactual,
                'draft' => $draft,
            ];

            // return ['header' => $head, 'body' => $disarray];

            $pdf = Pdf::loadView(
                'Finance.Gardens.PrintingForms.FinancialStatement.IncomeStatement.statement-of-income',
                ['header' => $head, 'body' => $disarray]
            )->setPaper('legal', 'landscape');

            return $pdf->stream('statement-of-income_' . $acctcode . "_" . $cutoffdate . ".pdf");
        } else {
            // No Data Found
        }
    }

    public function printCrematory($brcode, $cutoff)
    {
        set_time_limit(0);

        $branch = $this->getBranch($brcode);
        $cutoffdate = Carbon::parse($cutoff)->format('m/1/Y');
        $enddate = Carbon::parse($cutoffdate)->addMonth()->subDay()->format('m/d/Y');
        $currentMonth = Carbon::parse($cutoff)->format('m');
        $currentYear = Carbon::parse($cutoff)->format('Y');
        $nyear = Carbon::parse($cutoff)->subYear()->format('Y');
        $dcomp = Carbon::parse($cutoff)->subYear();
        $comparedate1 = $dcomp->format('m/1/Y');
        $comparedate2 = $dcomp->addMonth()->subDay()->format('m/d/Y');
        $begyear1 = Carbon::parse($cutoff)->format('1/1/Y');
        $begyear2 = $dcomp->format('1/1/Y');

        $arrdata = $arrdataold = $arryrendcurrent = $arryrendprevious = $ucodes = $arrcontent = [];
        $sched1 = $sched2 = $sched3 = $sched4 = $sched5 = $sched6 = $sched7 = $sched8 = [];


        $jvnumcurrent = $jvnumprevious = "'1900-12-101'";
        if ($currentMonth == "12") {
            $jvnumcurrent = "'" . $currentYear . "-12-101', '" . $currentYear . "-12-102', '" . $currentYear . "-12-103'";
            $jvnumprevious = "'" . $nyear . "-12-101', '" . $nyear . "-12-102', '" . $nyear . "-12-103'";
        }

        $isPosted = DB::connection('crematory')->table('fin_tbl_gltrans')->whereIn("brcode", [$brcode])->whereBetween("refdate", [$cutoffdate, $enddate])->where("posted", 1)->first();

        if (!$isPosted) {
            return response()->json(["message" => "Transactions must first be posted to GL!"]);
        }

        $rs11 = DB::connection('crematory')->table('fin_tbl_gltrans')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("refdate", [$cutoffdate, $enddate])->get();
        $rs12 = DB::connection('crematory')->table('fin_tbl_gltrans')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("refdate", [$begyear1, $enddate])->get();

        if ($nyear <= 2016) {
            $rs21 = DB::connection('crematory')->table('fin_tbl_gl')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("begbaldate", [$comparedate1, $comparedate2])->get();
            $rs22 = DB::connection('crematory')->table('fin_tbl_gl')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("begbaldate", [$begyear2, $comparedate2])->get();
        } else {
            $rs21 = DB::connection('crematory')->table('fin_tbl_gltrans')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("refdate", [$begyear2, $comparedate2])->get();
            $rs22 = DB::connection('crematory')->table('fin_tbl_gltrans')->select('credit', 'debit', 'acctcode')->whereIn("brcode", [$brcode])->whereBetween("refdate", [$begyear2, $comparedate2])->get();
        }

        $rsbudget1 = DB::connection('crematory')->table("tBudget")->whereIn("brcode", [$brcode])->whereBetween("dmonth", [$begyear1, $enddate])->get();
        $rsbudget2 = DB::connection('crematory')->table("tBudget")->whereIn("brcode", [$brcode])->whereBetween("dmonth", [$begyear1, $enddate])->get();

        $accounts = DB::connection('crematory')->table('lbCoA')->select('acctcode', 'acctname')->orderby('acctcode')->get();

        foreach ($accounts as $account) {
            $xacctcode = intval(substr($account->acctcode, 0, 4));
            $jvamt1 = tJvDvBody::selectRaw('sum(debit-credit) as total_bal')->where('brcode', $brcode)->where('acctcode', $account->acctcode)->whereIn('jvnumber', [$jvnumcurrent])->first();
            $jvamt2 = tJvDvBody::selectRaw('sum(debit-credit) as total_bal')->where('brcode', $brcode)->where('acctcode', $account->acctcode)->whereIn('jvnumber', [$jvnumprevious])->first();


            if ($jvamt1->total_bal != 0 || $jvamt1->total_bal != null) {
                array_push($arryrendcurrent, ["acctcode" => $xacctcode, "amount" => $jvamt1->total_bal]);
            }

            if ($jvamt2->total_bal != 0 || $jvamt2->total_bal != null) {
                array_push($arryrendprevious, ["acctcode" => $xacctcode, "amount" => $jvamt2->total_bal]);
            }

            // credit or debit
            // default 0 credit and 1 debit
            $cor = $xacctcode >= 500 || $xacctcode >= 1000 ? 0 : 1;

            $begbal = 0;

            foreach ($rs11 as $data) {
                if ($data->acctcode == $account->acctcode) {
                    $begbal += $this->getBeginningBalance($data, $cor);
                }
            }
            array_push($arrdata, ["acctcode" => $account->acctcode, "acctname" => $account->acctname, "amount" => $begbal, "cols" => "month"]);

            $begbal = 0;

            foreach ($rs21 as $data) {
                if ($data->acctcode == $account->acctcode) {
                    $begbal += $this->getBeginningBalance($data, $cor);
                }
            }
            array_push($arrdataold, ["acctcode" => $account->acctcode, "acctname" => $account->acctname, "amount" => $begbal, "cols" => "month"]);

            foreach ($rs12 as $data) {
                if ($data->acctcode == $account->acctcode) {
                    $begbal += $this->getBeginningBalance($data, $cor);
                }
            }
            array_push($arrdata, ["acctcode" => $account->acctcode, "acctname" => $account->acctname, "amount" => $begbal, "cols" => "year"]);

            $begbal = 0;

            foreach ($rs22 as $data) {
                if ($data->acctcode == $account->acctcode) {
                    $begbal += $this->getBeginningBalance($data, $cor);
                }
            }
            array_push($arrdataold, ["acctcode" => $account->acctcode, "acctname" => $account->acctname, "amount" => $begbal, "cols" => "year"]);
        }

        foreach ($arrdata as $data) {
            if (!in_array($data['acctcode'], $ucodes)) {
                array_push($ucodes, $data['acctcode']);
            }
        }

        foreach ($ucodes as $code) {
            $acctcode = intval(substr($code, 0, 3));
            $acctname = "";
            $amount1 = 0;
            $amount2 = 0;
            $budget1 = 0;
            $budget2 = 0;
            $prev1 = 0;
            $prev2 = 0;

            foreach ($arrdata as $body) {
                $disacctcde = trim($body["acctcode"]);
                $cols = trim($body["cols"]);
                $jvamt = 0;

                foreach ($arryrendcurrent as $rowye) {
                    $yeacctcode = trim($rowye["acctcode"]);
                    if ($disacctcde == $yeacctcode) {
                        $jvamt = round(floatval($rowye["amount"]), 2);
                        break;
                    }
                }

                if ($disacctcde == $acctcode && $cols == "month") {
                    $acctname = $body["acctname"];
                    $amount1 = round(floatval($body["amount"]), 2);
                    if ($jvamt != 0) $amount1 -= $jvamt;
                }
                if ($disacctcde == $acctcode && $cols == "year") {
                    $acctname = $body["acctname"];
                    $amount2 += round(floatval($body["amount"]), 2);
                    if ($jvamt != 0) $amount2 -= $jvamt;
                }
            }
            foreach ($arrdataold as $body) {
                $disacctcde = trim($body["acctcode"]);
                $cols = trim($body["cols"]);
                $jvamt = 0;

                foreach ($arryrendprevious as $rowye) {
                    $yeacctcode = trim($rowye["acctcode"]);
                    if ($disacctcde == $yeacctcode) {
                        $jvamt = round(floatval($rowye["amount"]), 2);
                        break;
                    }
                }

                if ($disacctcde == $acctcode && $cols == "month") {
                    $prev1 = round(floatval($body["amount"]), 2);
                    if ($jvamt != 0) $prev1 -= $jvamt;
                }
                if ($disacctcde == $acctcode && $cols == "year") {
                    $prev2 += round(floatval($body["amount"]), 2);
                    if ($jvamt != 0) $prev2 -= $jvamt;
                }
            }
            foreach ($rsbudget1 as $row) {
                $disacctcde = trim($row["acctcode"]);
                if ($disacctcde == $acctcode) {
                    $budget1 = round(floatval($row["budget"]), 2);
                    break;
                }
            }
            foreach ($rsbudget2 as $row) {
                $disacctcde = trim($row["acctcode"]);
                if ($disacctcde == $acctcode) {
                    $budget2 += round(floatval($row["budget"]), 2);
                    break;
                }
            }

            if ($acctcode >= 400 && $acctcode <= 499) {
                $variance1 = $amount1 - $budget1;
                $variance2 = $amount2 - $budget2;
                if ($variance1 == 0) $rate1 = 0;
                else if ($budget1 == 0 && $amount1 > 0) $rate1 = 1;
                else $rate1 = round($amount1 / $budget1, 2) - 1;
                if ($variance2 == 0) $rate2 = 0;
                else if ($budget2 == 0 && $amount2 > 0) $rate2 = 1;
                else $rate2 = round($amount2 / $budget2, 2) - 1;

                array_push($arrcontent, ["acctcode" => $acctcode, "acctname" => $acctname, "budget1" => $budget1, "month" => $amount1, "variance1" => $variance1, "rate1" => $rate1, "budget2" => $budget2, "year" => $amount2, "variance2" => $variance2, "rate2" => $rate2, "prevmonth" => $prev1, "prevyear" => $prev2]);
            }

            if ($acctcode >= 500 && $acctcode <= 599) {
                $variance1 = $amount1 - $budget1;
                $variance2 = $amount2 - $budget2;
                if ($variance1 == 0) $rate1 = 0;
                else if ($budget1 == 0 && $amount1 > 0) $rate1 = 1;
                else $rate1 = round($amount1 / $budget1, 2) - 1;
                if ($variance2 == 0) $rate2 = 0;
                else if ($budget2 == 0 && $amount2 > 0) $rate2 = 1;
                else $rate2 = round($amount2 / $budget2, 2) - 1;

                array_push($arrcontent, ["acctcode" => $acctcode, "acctname" => $acctname, "budget1" => $budget1, "month" => $amount1, "variance1" => $variance1, "rate1" => $rate1, "budget2" => $budget2, "year" => $amount2, "variance2" => $variance2, "rate2" => $rate2, "prevmonth" => $prev1, "prevyear" => $prev2]);
            }
        }

        return $ucodes;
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

        return (object) ["bg_amount" => $this->convertDecimal($bg_amount->amount), "bg_amount2" => $this->convertDecimal($bg_amount2->amount), "gl_amount" => $this->convertDecimal($gl_amount->total), "gl_amount2" => $this->convertDecimal($gl_amount2->total), "gl_amount3" => $this->convertDecimal($gl_amount3->total), "gl_amount4" => $this->convertDecimal($gl_amount4)];
    }

    public function computeVariance($bg_amount, $bg_amount2, $gl_amount, $gl_amount2, $type)
    {
        $variance = $type == 0 ? floatval($bg_amount - $gl_amount) : floatval($gl_amount - $bg_amount);
        $variance2 = $type == 0 ? floatval($bg_amount2 - $gl_amount2) : floatval($gl_amount2 - $bg_amount2);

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

        return ['variance' => $this->convertDecimal($variance), 'variance2' => $this->convertDecimal($variance2), "percentage" => $this->convertDecimal($percentage), "percentage2" => $this->convertDecimal($percentage2)];
    }

    public function checkIfPosted($brcode, $cutoffdate)
    {
        $check = tFin_GlTrans::where('brcode', $brcode)->whereDate('cutoffdate', $cutoffdate)->first();

        if ($check) {
            return true;
        } else {
            return false;
        }
    }

    public function convertDecimal($num)
    {
        return number_format(floatval($num), 2, '.', '');
    }

    public function getBeginningBalance($data, $isCredit)
    {
        $debit = round(floatval($data->debit), 2);
        $credit = round(floatval($data->credit), 2);
        return $isCredit == 0 ? $debit - $credit : $credit - $debit;
    }

    public function amountIsNull($amount)
    {
        if ($amount) {
            return $amount;
        } else {
            return '0.00';
        }
    }

    public function getBranch($brcode)
    {
        return LBBranch::selectRaw('RTRIM(BrLoc) as BrLoc, RTRIM(BusName) as BusName')->where('brcode', $brcode)->first();
    }
}
