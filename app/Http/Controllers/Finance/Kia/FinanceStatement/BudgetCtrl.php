<?php

namespace App\Http\Controllers\Finance\Kia\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Services\Finance\Kia\Period;
use App\Services\Finance\Kia\PeriodGridConfig;
use App\Services\Finance\Kia\PeriodGridService;
use App\Services\Finance\Kia\PeriodLockedException;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetCtrl extends Controller
{
    public function __construct(private readonly PeriodGridService $grid) {}
    public function getChart(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required",
        ]);

        try {
            $today = Carbon::today()->format("m/d/Y");
            $rem = $request->userId . ' | ' . $today;
            $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();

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
            $rsChart = CentralCOA::select(DB::RAW('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'),)
                ->where('eg_group', 'KIA')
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

            $getBudgetData = TFINBudget::select('tfin_budget.uid', 'lb_central_coa.acctcode', 'lb_central_coa.acctname', 'particulars', 'amount')
                ->leftJoin('lb_central_coa', 'tfin_budget.acctcode', 'lb_central_coa.acctcode')
                ->whereDate('cutoffdate', $cutoffdate)
                ->where('eg_group', '=', 'KIA')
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
                'success' => true,
                'message' => 'Budget data updated successfully',
                'data' => $budgetData,
            ]);
        } catch (PeriodLockedException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function updateChart(Request $request)
    {
        $request->validate([
            'brcode' => 'required',
            'row' => 'required',
        ]);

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

    public function printBudget($brcode, $fromDate)
    {
        $period = Period::fromInput($fromDate);
        $config = PeriodGridConfig::budget();

        $header = [
            'cut_off_date'      => 'Cut-off Date: ' . $period->start(),
            'branch_details'    => $this->grid->branchDetails($brcode),
            'title'             => $config->title,
            'draft'             => false
        ];

        return $this->streamPdf(
            $config->view,
            ['header' => $header, 'body' => $this->grid->bucketedRows($config, $brcode, $period)],
            $config->filePrefix . '_' . $period->start() . '.pdf'
        );
    }

    // Streams an A4 portrait PDF from a Blade view.
    private function streamPdf(string $view, array $payload, string $filename)
    {
        return Pdf::loadView($view, $payload)->setPaper('A4', 'portrait')->stream($filename);
    }
}
