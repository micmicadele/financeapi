<?php

namespace App\Http\Controllers\Finance\Kia\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINGLTrans;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetCtrl extends Controller
{
    /**
     * Extract the budget grid for a branch + cutoff month.
     * Mirrors GeneralLedger::getChart(), but reads/writes tfin_budget (single `amount` column)
     * instead of tfin_gl (debit/credit).
     */
    public function getChart(Request $request)
    {
        try {
            $today = Carbon::today()->format("m/d/Y");
            $rem = $request->userId . ' | ' . $today;
            $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();

            $request->validate([
                "brcode" => "required",
                "cutoffdate" => "required",
            ]);

            $postedRecord = TFINGLTrans::where('brcode', $request->brcode)
                ->whereDate('cutoffdate', '=', $cutoffdate)
                ->select('posted')
                ->first();

            $posted = $postedRecord ? $postedRecord->posted : 0;

            if ($posted > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Record already posted!',
                ]);
            }

            $budgetData = [];
            $rsChart = LBCoa::select(DB::RAW('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'),)
                ->orderBy('acctcode')
                ->distinct()
                ->get();

            foreach ($rsChart as &$row) {
                $budgetCount = TFINBudget::where('acctcode', '=', trim($row->acctcode))
                    ->whereDate('cutoffdate', '=', $cutoffdate)
                    ->where('brcode', '=', $request->brcode)
                    ->count('uid');

                if (intval($budgetCount) > 0) {
                    continue;
                } else {
                    TFINBudget::create([
                        'brcode' => $request->brcode,
                        'acctcode' => $row->acctcode,
                        'particulars' => '',
                        'amount' => 0,
                        'cutoffdate' => $cutoffdate,
                        'remarks' => $rem,
                    ]);
                }
            }

            $getBudgetData = TFINBudget::select('tfin_budget.uid', 'lbCoa.acctcode', 'lbCoa.acctname', 'particulars', 'amount')
                ->leftJoin('lbCoA', 'tfin_budget.acctcode', 'lbCoA.acctcode')
                ->whereDate('cutoffdate', $cutoffdate)
                ->where('tfin_budget.brcode', '=', $request->brcode)
                ->orderBy('uid')
                ->get();

            if (count($getBudgetData) > 0) {
                foreach ($getBudgetData as $row) {
                    $acctname = str_replace("'", "`", $row->acctname);
                    $particulars = trim($row->particulars);
                    if ($particulars != '') {
                        $acctname = "$acctname - $particulars";
                    }

                    array_push($budgetData, ['uid' => trim($row->uid), 'acctcode' => trim($row->acctcode), 'acctname' => $acctname, 'particulars' => $particulars, 'amount' => number_format((float) $row->amount, 2, '.', '')]);
                }
            }

            return response()->json([
                'message' => 'Budget data updated successfully',
                'data' => $budgetData,
            ], 200);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Update a single account's budget amount for one cell blur.
     * Mirrors GeneralLedger::updateChart(), single `amount` field.
     */
    public function updateChart(Request $request)
    {
        $brcode = $request->brcode;
        $rowDetails = $request->row;
        $value = round(floatval($rowDetails['amount'] ?? 0), 2);

        if ($value < 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Amount cannot be negative',
            ], 422);
        }

        TFINBudget::where('brcode', $brcode)
            ->where('acctcode', $rowDetails['acctcode'])
            ->where('uid', $rowDetails['uid'])
            ->update(['amount' => $value]);

        return response()->json(['status' => 'success', 'message' => 'amount updated']);
    }

    /**
     * Print the budget report for a branch + cutoff month.
     * Mirrors GeneralLedger::printBal().
     */
    public function printBudget($brcode, $fromDate)
    {
        set_time_limit(0);
        $libraries = new LibrariesCtrl();
        $cutoffdate = date('Y-m-d', strtotime($fromDate));
        $cutoffdate2 = Carbon::parse($fromDate)->startOfMonth()->toDateString();
        $disarray = [];

        $entries = TFINBudget::select('tfin_budget.acctcode', 'tfin_budget.particulars', 'tfin_budget.amount', 'lbCoA.acctname')
            ->join('lbCoA', 'tfin_budget.acctcode', '=', 'lbCoA.acctcode')
            ->where('tfin_budget.brcode', $brcode)
            ->where('tfin_budget.cutoffdate', $cutoffdate2)
            ->orderBy('tfin_budget.uid')
            ->get();

        foreach ($entries as $entry) {
            $acctcode = trim($entry['acctcode']);
            $subcode = floatval(substr($acctcode, 0, 4));
            $acctname = trim($entry['acctname']);
            $particulars = trim($entry['particulars']);

            if ($particulars != '') {
                $acctname = $acctname . ' - ' . $particulars;
            }
            $amount = floatval($entry['amount']);

            if ($subcode >= 100 && $subcode < 200) {
                $disarray[1][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 200 && $subcode < 300) {
                $disarray[2][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 300 && $subcode < 400) {
                $disarray[3][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 400 && $subcode < 500) {
                $disarray[4][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 500 && $subcode < 600) {
                $disarray[5][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 600 && $subcode < 700) {
                $disarray[6][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 700 && $subcode < 800) {
                $disarray[7][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 800 && $subcode < 900) {
                $disarray[8][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 900 && $subcode < 1000) {
                $disarray[9][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            } else if ($subcode >= 1000) {
                $disarray[10][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'amount' => $amount];
            }
        }

        $header['cut_off_date'] = 'Cut-off Date: ' . $cutoffdate;
        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        $header['title'] = 'BUDGET ENTRY FORM';

        $pdf = Pdf::loadView(
            'Finance.Kia.PrintingForms.FinancialStatement.Budget.general-ledger-budget',
            ['header' => $header, 'body' => $disarray]
        )->setPaper('A4', 'portrait');

        return $pdf->stream('budget_' . $cutoffdate . ".pdf");
    }
}
