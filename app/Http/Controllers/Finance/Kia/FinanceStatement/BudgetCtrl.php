<?php

namespace App\Http\Controllers\Finance\Kia\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Services\Finance\Kia\Period;
use App\Services\Finance\Kia\PeriodGridConfig;
use App\Services\Finance\Kia\PeriodGridService;
use App\Services\Finance\Kia\PeriodLockedException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class BudgetCtrl extends Controller
{
    public function __construct(private readonly PeriodGridService $grid) {}

    /**
     * Extract the budget grid for a branch + cutoff month.
     * Mirrors GeneralLedgerCtrl::getChart(), but reads/writes tfin_budget (single
     * `amount` column) instead of tfin_gl (debit/credit) — see PeriodGridConfig.
     */
    public function getChart(Request $request)
    {
        $request->validate([
            'brcode' => 'required',
            'cutoffdate' => 'required|date',
        ]);

        try {
            $period = Period::fromInput($request->cutoffdate);
            $data = $this->grid->extract(PeriodGridConfig::budget(), $request->brcode, $period, $request->userId);

            return response()->json([
                'success' => true,
                'message' => 'Budget data updated successfully',
                'data' => $data,
            ]);
        } catch (PeriodLockedException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Update a single account's budget amount for one cell blur.
     * Mirrors GeneralLedgerCtrl::updateChart(), single `amount` field.
     */
    public function updateChart(Request $request)
    {
        $row = $request->row;

        try {
            $this->grid->updateValue(
                PeriodGridConfig::budget(),
                $request->brcode,
                'amount',
                $row['acctcode'],
                $row['uid'],
                round(floatval($row['amount'] ?? 0), 2)
            );

            return response()->json(['success' => true, 'message' => 'Amount updated']);
        } catch (PeriodLockedException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Print the budget report for a branch + cutoff month.
     * Mirrors GeneralLedgerCtrl::printBal().
     */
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
