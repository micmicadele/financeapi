<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\DVPayData;
use App\Models\Finance\DVPayDataBonus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVConsolidationCtrl extends Controller
{
    private $libraries;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
    }

    private function validateForm($request, $rules, $messages)
    {
        $validation = Validator::make($request->all(), $rules, $messages);

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 400);
        }
    }

    public function fetchConsolidation(Request $request)
    {
        $validate = $this->validateForm(
            $request,
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
                'from' => 'required',
                'to' => 'required',
                'type' => 'required',
                'subtype' => 'required',
            ],
            [
                'dvnumber.required' => 'Please indicate DV number.',
                'brcode.required' => 'Please indicate branch code.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'from.required' => 'Please indicate date from.',
                'to.required' => 'Please indicate date to.',
                'type.required' => 'Please indicate type.',
                'subtype.required' => 'Please indicate sub-type.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->from) > strtotime($request->to)) {
            return response()->json([
                'message' => 'Invalid date range. "From" date cannot be later than "To" date.'
            ], 400);
        }

        try {
            //
            switch ($request->type) {
                case 'payroll':
                    return $this->fetchPayroll($request);
                case 'consolidated':
                    return $this->fetchConsolidated($request);
                case 'ktf':
                    return $this->fetchKTF($request);
                default:
                    return response()->json([
                        'message' => 'Invalid type specified.'
                    ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    private function fetchPayroll($details)
    {
        //
        $groupings = [];

        switch ($details->subtype) {
            case 'salaries':
                $query = DVPayData::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit");
                break;
            case '13th':
                $query = DVPayDataBonus::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
                    ->where('category', '13TH MONTH PAY');
                break;
            case 'bonus':
                $query = DVPayDataBonus::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
                    ->where('category', 'BONUS');
                break;
            default:
                return response()->json([
                    'message' => 'No payroll data found for the specified criteria.'
                ], 404);
        }

        $groupings = (clone $query)
            ->where('brcode', $details->brcode)
            ->where('payfrom', $details->from)
            ->where('payto', $details->to)
            ->groupBy('acctcode')
            ->get();

        if (count($groupings) == 0) {
            return response()->json([
                'message' => 'No payroll data found for the specified criteria.'
            ], 404);
        }

        if ((clone $query)
            ->where('brcode', $details->brcode)
            ->where('payfrom', $details->from)
            ->where('payto', $details->to)
            ->where('extracted', 1)
            ->count() > 0
        ) {
            return response()->json([
                'message' => 'Payroll data for the specified criteria has already been extracted to a DV.'
            ], 400);
        }

        $databaseToUse = $this->libraries->databaseEquivalentOfCompany($details->brcode);

        if (!$databaseToUse) {
            $databaseToUse = 'TFINANCE';
        }

        foreach ($groupings as &$group) {
            $acct = DB::connection('tfinance')
                ->table($databaseToUse . '.dbo.' . (str_contains($databaseToUse, 'IARS') ? 'lbChartOfAccts' : 'lbCOA'))
                ->select(str_contains($databaseToUse, 'IARS') ? DB::raw('RTRIM(nme) as acctname') : DB::raw('RTRIM(acctname) as acctname'))
                ->where(
                    (str_contains($databaseToUse, 'IARS') ? 'cde' : 'acctcode'),
                    (string) $group->acctcode
                )
                ->first();

            $group->acctname = $acct?->acctname ? $acct->acctname : 'NOT DEFINED';
        }

        return response()->json([
            'entries' => $groupings,
            'payee' => 'CITYSTATE SAVINGS BANK, INC.',
            'tin' => 'xxx',
            'particulars' => "Payroll of EGMPC Employees for " . date('F', strtotime($details->from)) . " " . date('Y', strtotime($details->from)),
        ], 200);
    }

    private function fetchKTF($details)
    {
        //
    }

    private function fetchConsolidatd($details)
    {
        //
    }
}
