<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Buildtrack\ProjectLedger;
use Illuminate\Http\Request;

class ProjectLedgerCtrl extends Controller
{

    public $require_project_codes = [
        // "100 400-03",
        // "200 600-22",
        // "200 600-26",
        "400 400-01",
        "400 600",
        "400 600-01",
        "400 600-02",
        "400 600-05",
        "504 100",
        "504 240",
        "504 250",
        "504 260",
    ];

    //
    public function projectLedgerEntry(object $params)
    {
        //check if already existing
        $query = ProjectLedger::where('BrCode', $params->brcode)
            ->where('ProjCode', $params->project_code);

        $is_existing = (clone $query)
            ->where('RefDoc', $params->reference_doc)
            ->where('RefNumber', $params->reference_number)
            ->select('UniqueId', 'RunBal', 'Amount')
            ->first();

        $run_bal = (clone $query)->select('RunBal')
            ->orderBy('RunBal', 'asc')
            ->first();

        $running_balance = $is_existing ? ((float) $is_existing->Amount + (float) $is_existing->RunBal) : (float) ($run_bal?->RunBal ?? 0);

        ProjectLedger::updateOrCreate(
            ['UniqueId' => $is_existing?->UniqueId ?? null],
            [
                'BrCode' => $params->brcode,
                'ProjCode' => $params->project_code,
                'RefDoc' => $params->reference_doc,
                'RefNumber' => $params->reference_number,
                'RefDate' => $params->reference_date,
                'Amount' => $params->amount,
                'RunBal' => (float) $running_balance - ((float) $params->amount),
            ]
        );
    }
}
