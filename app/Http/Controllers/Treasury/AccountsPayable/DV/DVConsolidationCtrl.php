<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\DVPayData;
use App\Models\Finance\DVPayDataBonus;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\InsuranceHist;
use App\Models\Libraries\PIS\LoanHist;
use App\Models\Libraries\PIS\PayMaster;
use App\Models\Libraries\PIS\SMLoanHist;
use App\Models\Libraries\PIS\SMPayMaster;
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

    private function fetchConsolidated($details)
    {
        switch ($details->subtype) {
            case 'salaries':
                return $this->fetchConsolidatedPayroll($details);
            case '13th':
                return $this->fetchConsolidatedBonus($details, '13th');
            case 'bonus':
                return $this->fetchConsolidatedBonus($details, 'bonus');
                break;
            default:
                return response()->json([
                    'message' => 'No consolidated data found for the specified criteria.'
                ], 404);
        }
    }

    private function fetchConsolidatedBonus($details, $type)
    {
        //consolidated
        $details['pmonth'] = date('F', strtotime($details->from));
        $details['pyear'] = date('Y', strtotime($details->from));

        $category = $type == '13th' ? '13TH MONTH PAY' : 'BONUS';

        $groupings = [];
        $totalDebit = 0;
        $totalCredit = 0;

        $nonHo = DVPayDataBonus::selectRaw("tDvPayDataBonus.division, tDvPayDataBonus.payco, consocode, consoname")
            ->leftJoin('PIS.dbo.lbDVPayCo ', 'tDvPayDataBonus.brcode', '=', 'lbDVPayCo.brcode')
            ->whereNotIn('tDvPayDataBonus.brcode', ['001', '011', '200', '500'])
            ->where('tDvPayDataBonus.payfrom', $details->from)
            ->where('tDvPayDataBonus.payto', $details->to)
            ->where('tDvPayDataBonus.category', $category)
            ->distinct()
            ->get();

        foreach ($nonHo as $item) {
            //
            $amount = DB::connection('pis')
                ->table('tBonus')
                ->selectRaw("SUM(tBonus.net) as snetpay")
                ->where('tBonus.division', $item->division)
                ->where('tBonus.payco', $item->payco)
                ->where('tBonus.pmonth', $details->pmonth)
                ->where('tBonus.pyear', $details->pyear)
                ->first();

            if (!$amount || ($amount && ($amount->snetpay ?? 0) <= 0)) {
                continue;
            }

            $totalDebit += $amount->snetpay;

            $groupings[] = [
                'acctcode' => $item->consocode,
                'acctname' => $item->consoname,
                'debit' => $amount->snetpay,
                'credit' => 0,
            ];
        }

        $ho = DVPayDataBonus::selectRaw("division, payco, acctcode ,acctname,level1,level2")
            ->whereIn('tDvPayDataBonus.brcode', ['001', '011'])
            ->where('tDvPayDataBonus.payfrom', $details->from)
            ->where('tDvPayDataBonus.payto', $details->to)
            ->where('tDvPayDataBonus.category', $category)
            ->whereRaw('LEFT(acctname, 18) = ?', ['SALARIES AND WAGES'])
            ->distinct()
            ->get();

        foreach ($ho as $item) {
            $amount = DVPayDataBonus::selectRaw("SUM(debit + credit) as snetpay")
                ->where('division', $item->division)
                ->where('payco', $item->payco)
                ->where('acctcode', $item->acctcode)
                ->where('payfrom', $details->from)
                ->where('payto', $details->to)
                ->where('level1', $item->level1)
                ->where('level2', $item->level2)
                ->where('category', $category)
                ->first();

            if (!$amount || ($amount && ($amount->snetpay ?? 0) <= 0)) {
                continue;
            }

            $totalDebit += $amount->snetpay;

            $groupings[] = [
                'acctcode' => $item->consocode,
                'acctname' => $item->consoname,
                'debit' => $amount->snetpay,
                'credit' => 0,
            ];
        }

        //ktf
        $ktf = DVPayDataBonus::selectRaw("SUM(debit + credit) as snetpay")
            ->where('payfrom', $details->from)
            ->where('payto', $details->to)
            ->where('acctcode', '200 600-11')
            ->where('brcode', '011')
            ->first();

        if ($ktf && ($ktf->snetpay ?? 0) > 0) {
            $totalCredit += $ktf->snetpay;

            $groupings[] = [
                'acctcode' => $item->consocode,
                'acctname' => $item->consoname,
                'debit' => 0,
                'credit' => $ktf->snetpay,
            ];
        }

        if ($totalDebit - $totalCredit > 0) {
            $groupings[] = [
                'acctcode' => '200 100',
                'acctname' => 'Vouchers Payable',
                'debit' => 0,
                'credit' => $totalDebit - $totalCredit,
            ];
        }

        $newSet = [];

        //set account name
        foreach ($groupings as &$group) {
            $acct = LBCoa::select('acctname')
                ->where('acctcode', (string) $group['acctcode'])
                ->first();

            if (empty($acct)) {
                $acct = DB::connection('tfinance')
                    ->table('lbDVPayConsoCOA')
                    ->selectRaw('lbCoA.acctcode, lbCoA.acctname')
                    ->leftJoin('lbCoA', 'lbDVPayConsoCOA.acctcode', '=', 'lbCoA.acctcode')
                    ->where('lbDVPayConsoCOA.consocode', (string) $group['acctcode'])
                    ->where('lbDVPayConsoCOA.consoname', (string) $group['acctname'])
                    ->first();
            }

            $group['acctname'] = $acct?->acctname ? $acct->acctname : 'NOT DEFINED';

            //combine multiple same acctcode
            $existingIndex = array_search($group['acctcode'], array_column($newSet, 'acctcode'));

            if ($existingIndex !== false) {
                $newSet[$existingIndex]['debit'] += $group['debit'];
                $newSet[$existingIndex]['credit'] += $group['credit'];
            } else {
                $newSet[] = $group;
            }
        }

        return response()->json([
            'entries' => $newSet,
            'payee' => 'CITYSTATE SAVINGS BANK, INC.',
            'tin' => 'xxx',
            'particulars' => ucfirst(strtolower($category)) . " of EGMPC Employees for " . $details['pmonth'] . " " . $details['pyear'],
        ], 200);
    }

    private function fetchConsolidatedPayroll($details)
    {
        //consolidated
        $details['pmonth'] = date('F', strtotime($details->from));
        $details['pyear'] = date('Y', strtotime($details->from));

        $groupings = [];
        $totalDebit = 0;
        $totalCredit = 0;

        //non ho ventures and kita
        $nonHO = DVPayData::selectRaw("tDvPayData.division, tDvPayData.payco, consocode, consoname")
            ->leftJoin('PIS.dbo.lbDVPayCo ', 'tDvPayData.brcode', '=', 'lbDVPayCo.brcode')
            ->whereNotIn('tDvPayData.brcode', ['001', '011', '200', '500'])
            ->where('tDvPayData.payfrom', $details->from)
            ->where('tDvPayData.payto', $details->to)
            ->distinct()
            ->get();

        foreach ($nonHO as $item) {
            //
            $monthlies = PayMaster::selectRaw("SUM(tPayMaster.net) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $semi = SMPayMaster::selectRaw("SUM(tSMPayMaster.netpay) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tSMPayMaster.division', $item->division)
                ->where('tSMPayMaster.payco', $item->payco)
                ->where('tSMPayMaster.startperiod', $details->from)
                ->where('tSMPayMaster.endperiod', $details->to)
                ->first();

            $total = ($monthlies?->snetpay ?? 0) + ($semi?->snetpay ?? 0);

            if ($total <= 0) {
                continue;
            }

            $totalDebit += $total;

            $groupings[] = [
                'acctcode' => $item->consocode,
                'acctname' => $item->consoname,
                'debit' => $total,
                'credit' => 0,
            ];
        }

        //HO
        $nonHO = DVPayData::selectRaw("division, payco, acctcode ,acctname,level1,level2")
            ->whereIn('tDvPayData.brcode', ['001', '011'])
            ->where('tDvPayData.payfrom', $details->from)
            ->where('tDvPayData.payto', $details->to)
            ->where('tDvPayData.remarks', 'PAYROLL')
            ->whereRaw('LEFT(acctname, 18) = ?', ['SALARIES AND WAGES'])
            ->distinct()
            ->get();

        foreach ($nonHO as $item) {
            //
            $amount = DVPayData::selectRaw("SUM(debit + credit) as snetpay")
                ->where('division', $item->division)
                ->where('payco', $item->payco)
                ->where('acctcode', $item->acctcode)
                ->where('payfrom', $details->from)
                ->where('payto', $details->to)
                ->where('level1', $item->level1)
                ->where('level2', $item->level2)
                ->first();

            if (!$amount || ($amount && ($amount->snetpay ?? 0) <= 0)) {
                continue;
            }

            //check if acctcode exists then add instead
            $existingIndex = array_search($item->acctcode, array_column($groupings, 'acctcode'));
            if ($existingIndex !== false) {
                $groupings[$existingIndex]['debit'] += $amount->snetpay;
            } else {
                $groupings[] = [
                    'acctcode' => $item->acctcode,
                    'acctname' => $item->acctname,
                    'debit' => $amount->snetpay,
                    'credit' => 0,
                ];
            }

            $totalDebit += $amount->snetpay;
        }

        //expenses for HO
        $HoExpense = DVPayData::selectRaw("tDvPayData.division, tDvPayData.payco, coadatabase")
            ->leftJoin('PIS.dbo.lbDVPayCo', function ($join) {
                $join->on('lbDVPayCo.brcode', '=', 'tDvPayData.brcode')
                    ->on('lbDVPayCo.division', '=', 'tDvPayData.division')
                    ->on('lbDVPayCo.payco', '=', 'tDvPayData.payco');
            })
            ->whereIn('tDvPayData.brcode', ['001', '011'])
            ->where('tDvPayData.payfrom', $details->from)
            ->where('tDvPayData.payto', $details->to)
            ->where('tDvPayData.remarks', 'PAYROLL')
            ->whereRaw('LEFT(acctname, 18) != ?', ['SALARIES AND WAGES'])
            ->distinct()
            ->get();

        foreach ($HoExpense as $item) {
            $coaDetails = DB::connection('tfinance')
                ->table('PIS.dbo.lbPreDVEntry')
                ->where('coagroup', trim($item->coadatabase))
                ->first();

            //advances
            $advances = DVPayData::selectRaw("SUM(debit + credit) as snetpay")
                ->where('division', $item->division)
                ->where('payco', $item->payco)
                ->where('acctname', "Advances to Officers and Employees")
                ->where('payfrom', $details->from)
                ->where('payto', $details->to)
                ->first();

            $advancesAmount = ($advances?->snetpay ?? 0);

            if ($advances && $advancesAmount > 0) {
                $totalCredit += $advancesAmount;

                $existingIndex = array_search($coaDetails->advances_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $advancesAmount;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->advances_code,
                        'acctname' => $coaDetails->advances_name,
                        'debit' => 0,
                        'credit' => $advancesAmount,
                    ];
                }
            }

            //sss
            $monthlies_sss = PayMaster::selectRaw("SUM(tPayMaster.sssprem + tPayMaster.sssmpf) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $semi_sss = SMPayMaster::selectRaw("SUM(tSMPayMaster.ssscont) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tSMPayMaster.division', $item->division)
                ->where('tSMPayMaster.payco', $item->payco)
                ->where('tSMPayMaster.startperiod', $details->from)
                ->where('tSMPayMaster.endperiod', $details->to)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $sss = ($monthlies_sss?->snetpay ?? 0) + ($semi_sss?->snetpay ?? 0);

            if ($sss && $sss > 0) {
                $totalCredit += $sss;

                $existingIndex = array_search($coaDetails->ssscont_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $sss;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->ssscont_code,
                        'acctname' => $coaDetails->ssscont_name,
                        'debit' => 0,
                        'credit' => $sss,
                    ];
                }
            }

            //philhealth
            $monthlies_phealth = PayMaster::selectRaw("SUM(tPayMaster.phealth) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $semi_phealth = SMPayMaster::selectRaw("SUM(tSMPayMaster.medcont) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tSMPayMaster.division', $item->division)
                ->where('tSMPayMaster.payco', $item->payco)
                ->where('tSMPayMaster.startperiod', $details->from)
                ->where('tSMPayMaster.endperiod', $details->to)
                ->first();

            $phealth = ($monthlies_phealth?->snetpay ?? 0) + ($semi_phealth?->snetpay ?? 0);

            if ($phealth && $phealth > 0) {
                $totalCredit += $phealth;

                $existingIndex = array_search($coaDetails->philhealth_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $phealth;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->philhealth_code,
                        'acctname' => $coaDetails->philhealth_name,
                        'debit' => 0,
                        'credit' => $phealth,
                    ];
                }
            }

            //pagibig
            $monthlies_pagibig = PayMaster::selectRaw("SUM(tPayMaster.pagprem) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $semi_pagibig = SMPayMaster::selectRaw("SUM(tSMPayMaster.hdmfcont) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tSMPayMaster.division', $item->division)
                ->where('tSMPayMaster.payco', $item->payco)
                ->where('tSMPayMaster.startperiod', $details->from)
                ->where('tSMPayMaster.endperiod', $details->to)
                ->first();

            $pagibig = ($monthlies_pagibig?->snetpay ?? 0) + ($semi_pagibig?->snetpay ?? 0);

            if ($pagibig && $pagibig > 0) {
                $totalCredit += $pagibig;

                $existingIndex = array_search($coaDetails->pagibigcont_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $pagibig;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->pagibigcont_code,
                        'acctname' => $coaDetails->pagibigcont_name,
                        'debit' => 0,
                        'credit' => $pagibig,
                    ];
                }
            }

            //cfund
            $monthlies_cfund = PayMaster::selectRaw("SUM(tPayMaster.cfund) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->first();

            $semi_cfund = SMPayMaster::selectRaw("SUM(tSMPayMaster.cfund) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tSMPayMaster.division', $item->division)
                ->where('tSMPayMaster.payco', $item->payco)
                ->where('tSMPayMaster.startperiod', $details->from)
                ->where('tSMPayMaster.endperiod', $details->to)
                ->first();

            $cfund = ($monthlies_cfund?->snetpay ?? 0) + ($semi_cfund?->snetpay ?? 0);

            if ($cfund && $cfund > 0) {
                $totalCredit += $cfund;

                $existingIndex = array_search($coaDetails->calamityfund_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $cfund;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->calamityfund_code,
                        'acctname' => $coaDetails->calamityfund_name,
                        'debit' => 0,
                        'credit' => $cfund,
                    ];
                }
            }

            //loans
            //sss loan
            $monthlies_sssLoan = LoanHist::selectRaw("SUM(tloanhist.loanamt) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tloanhist.empid', '=', 'tEmployee.empid')
                ->where('tEmployee.division', $item->division)
                ->where('tEmployee.payco', $item->payco)
                ->where('tloanhist.pmonth', $details->pmonth)
                ->where('tloanhist.pyear', $details->pyear)
                ->where('tloanhist.ltypeid', '1')
                ->where('tEmployee.EmpID', '!=', 20008)
                ->where('tloanhist.from_payroll', 1)
                ->first();

            $semi_sssLoan = SMLoanHist::selectRaw("SUM(tSMLoanHist.loanpay) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tSMLoanHist.empid', '=', 'tEmployee.empid')
                ->where('tEmployee.division', $item->division)
                ->where('tEmployee.payco', $item->payco)
                ->where('tSMLoanHist.startperiod', $details->from)
                ->where('tSMLoanHist.endperiod', $details->to)
                ->where('tSMLoanHist.ltypeid', '1')
                ->where('tSMLoanHist.from_payroll', 1)
                ->first();

            $sssLoan = ($monthlies_sssLoan?->snetpay ?? 0) + ($semi_sssLoan?->snetpay ?? 0);

            if ($sssLoan && $sssLoan > 0) {
                $totalCredit += $sssLoan;

                $existingIndex = array_search($coaDetails->sssloan_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $sssLoan;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->sssloan_code,
                        'acctname' => $coaDetails->sssloan_name,
                        'debit' => 0,
                        'credit' => $sssLoan,
                    ];
                }
            }

            //pag ktf
            //pagibig loan
            //ktf loan
            //ktf equity
            //ktf investment
            $paydataLoans = (array) [
                'Pag Ibig Loan Payable' => [
                    'code' => $coaDetails->pagibigloan_code,
                    'name' => $coaDetails->pagibigloan_name,
                ],
                'Due to KTF Loan' => [
                    'code' => $coaDetails->ktfloan_code,
                    'name' => $coaDetails->ktfloan_name,
                ],
                'Due to KTF Equity' => [
                    'code' => $coaDetails->ktfequity_code,
                    'name' => $coaDetails->ktfequity_name,
                ],
                'Due to KTF-INVESTOR`S Club' => [
                    'code' => $coaDetails->ktfinvestors_code,
                    'name' => $coaDetails->ktfinvestors_name,
                ],
            ];

            foreach ($paydataLoans as $loanName => $loanDetails) {
                $payDataLoanData = DVPayData::selectRaw("SUM(credit) as snetpay")
                    ->where('division', $item->division)
                    ->where('payco', $item->payco)
                    ->where('acctname', $loanName)
                    ->where('payfrom', $details->from)
                    ->where('payto', $details->to)
                    ->first();

                $loanAmount = ($payDataLoanData?->snetpay ?? 0);

                if ($loanAmount && $loanAmount > 0) {
                    $totalCredit += $loanAmount;

                    $existingIndex = array_search($loanDetails['code'], array_column($groupings, 'acctcode'));
                    if ($existingIndex !== false) {
                        $groupings[$existingIndex]['credit'] += $loanAmount;
                    } else {
                        $groupings[] = [
                            'acctcode' => $loanDetails['code'],
                            'acctname' => $loanDetails['name'],
                            'debit' => 0,
                            'credit' => $loanAmount,
                        ];
                    }
                }
            }

            //tax
            //if tax < 0
            $taxQuery = PayMaster::selectRaw("SUM(tPayMaster.wtax) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tPayMaster.empid', '=', 'tEmployee.empid')
                ->where('tPayMaster.division', $item->division)
                ->where('tPayMaster.payco', $item->payco)
                ->where('tPayMaster.pmonth', $details->pmonth)
                ->where('tPayMaster.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008);

            $nonNegativeTaxAmount = (clone $taxQuery)
                ->where('tPayMaster.wtax', '>', 0)
                ->first();

            $negativeTaxAmount = (clone $taxQuery)
                ->where('tPayMaster.wtax', '<', 0)
                ->first();

            $wtax = ($nonNegativeTaxAmount?->snetpay ?? 0) + (($negativeTaxAmount?->snetpay * -1) ?? 0);

            if ($wtax && $wtax > 0) {
                $totalCredit += $wtax;

                $existingIndex = array_search($coaDetails->withholdingtax_code, array_column($groupings, 'acctcode'));
                if ($existingIndex !== false) {
                    $groupings[$existingIndex]['credit'] += $wtax;
                } else {
                    $groupings[] = [
                        'acctcode' => $coaDetails->withholdingtax_code,
                        'acctname' => $coaDetails->withholdingtax_name,
                        'debit' => 0,
                        'credit' => $wtax,
                    ];
                }
            }

            //figlic loans
            //csbi loan
            //nhmfc loan
            $loanAmounts = LoanHist::selectRaw("ltypeid, SUM(tloanhist.loanamt) as snetpay")
                ->leftJoin('PIS.dbo.tEmployee', 'tloanhist.empid', '=', 'tEmployee.empid')
                ->where('tEmployee.division', $item->division)
                ->where('tEmployee.payco', $item->payco)
                ->where('tloanhist.pmonth', $details->pmonth)
                ->where('tloanhist.pyear', $details->pyear)
                ->where('tEmployee.EmpID', '!=', 20008)
                ->whereIn('tloanhist.loanid', [6, 7, 8])
                ->where('tloanhist.from_payroll', 1)
                ->groupBy('ltypeid')
                ->get();

            foreach ($loanAmounts as $loan) {
                $loanCodeDetails = match ($loan->ltypeid) {
                    6 => (object) [
                        'code' => $coaDetails->figlic_code,
                        'name' => $coaDetails->figlic_name,
                    ],
                    7 => (object) [
                        'code' => $coaDetails->csbiloan_code,
                        'name' => $coaDetails->csbiloan_name,
                    ],
                    8 => (object) [
                        'code' => $coaDetails->nhmfcloan_code,
                        'name' => $coaDetails->nhmfcloan_name,
                    ],
                    default => null,
                };

                if ($loanCodeDetails && ($loan->snetpay ?? 0) > 0) {
                    $totalCredit += $loan->snetpay;

                    $existingIndex = array_search($loanCodeDetails->code, array_column($groupings, 'acctcode'));
                    if ($existingIndex !== false) {
                        $groupings[$existingIndex]['credit'] += $loan->snetpay;
                    } else {
                        $groupings[] = [
                            'acctcode' => $loanCodeDetails->code,
                            'acctname' => $loanCodeDetails->name,
                            'debit' => 0,
                            'credit' => $loan->snetpay,
                        ];
                    }
                }
            }

            //egmpc lots
            //flife group
            $payDataEGFlife = (array) [
                'Due to EGMPC Lot' => [
                    'code' => $coaDetails->egmpcloan_code,
                    'name' => $coaDetails->egmpcloan_name,
                ],
                'Due to Fortune Life (GYRT)' => [
                    'code' => $coaDetails->flifegroup_code,
                    'name' => $coaDetails->flifegroup_name,
                ],

            ];

            foreach ($payDataEGFlife as $loanName => $loanDetails) {
                $payDataLoanData = DVPayData::selectRaw("SUM(credit + debit) as snetpay")
                    ->where('division', $item->division)
                    ->where('payco', $item->payco)
                    ->where('acctname', $loanName)
                    ->where('payfrom', $details->from)
                    ->where('payto', $details->to)
                    ->first();

                $loanAmount = ($payDataLoanData?->snetpay ?? 0);

                if ($loanAmount && $loanAmount > 0) {
                    $totalCredit += $loanAmount;

                    $existingIndex = array_search($loanDetails['code'], array_column($groupings, 'acctcode'));
                    if ($existingIndex !== false) {
                        $groupings[$existingIndex]['credit'] += $loanAmount;
                    } else {
                        $groupings[] = [
                            'acctcode' => $loanDetails['code'],
                            'acctname' => $loanDetails['name'],
                            'debit' => 0,
                            'credit' => $loanAmount,
                        ];
                    }
                }
            }

            //flife personal
            //fcare group
            //epi
            $insuranceData = (array) [
                'personal' => [
                    'insID' => [2, 9, 10],
                    'code' => $coaDetails->flifepersonal_code,
                    'name' => $coaDetails->flifepersonal_name,
                ],
                'group' => [
                    'insID' => [3, 4],
                    'code' => $coaDetails->fcaregroup_code,
                    'name' => $coaDetails->fcaregroup_name,
                ],
                'epi' => [
                    'insID' => [5, 8, 11],
                    'code' => $coaDetails->epi_code,
                    'name' => $coaDetails->epi_name,
                ],
            ];

            foreach ($insuranceData as $insuranceType) {
                $insurance = InsuranceHist::selectRaw("SUM(tinsurancehist.premamt) as snetpay")
                    ->leftJoin('PIS.dbo.tEmployee', 'tinsurancehist.empid', '=', 'tEmployee.empid')
                    ->where('tEmployee.division', $item->division)
                    ->where('tEmployee.payco', $item->payco)
                    ->where('tinsurancehist.pmonth', $details->pmonth)
                    ->where('tinsurancehist.pyear', $details->pyear)
                    ->where('tEmployee.EmpID', '!=', 20008)
                    ->whereIn('tinsurancehist.insid', $insuranceType['insID'])
                    ->first();

                if ($insurance && ($insurance->snetpay ?? 0) > 0) {
                    $totalCredit += $insurance->snetpay;

                    $existingIndex = array_search($insuranceType['code'], array_column($groupings, 'acctcode'));
                    if ($existingIndex !== false) {
                        $groupings[$existingIndex]['credit'] += $insurance->snetpay;
                    } else {
                        $groupings[] = [
                            'acctcode' => $insuranceType['code'],
                            'acctname' => $insuranceType['name'],
                            'debit' => 0,
                            'credit' => $insurance->snetpay,
                        ];
                    }
                }
            }
            //
        }

        //fixed
        $groupings[] = [
            'acctcode' => '1100 200',
            'acctname' => 'COMMUNICATION EXPENSE',
            'debit' => 6372.00,
            'credit' => 0,
        ];

        $groupings[] = [
            'acctcode' => '1100 230',
            'acctname' => 'LIGHT AND WATER',
            'debit' => 19924.00,
            'credit' => 0,
        ];

        $groupings[] = [
            'acctcode' => '1100 180',
            'acctname' => 'OFFICE SUPPLIES USED',
            'debit' => 6480.00,
            'credit' => 0,
        ];

        $groupings[] = [
            'acctcode' => '1100 380',
            'acctname' => 'CONTRACTUAL SERVICES - JANITORIAL,CLERICAL,DRIVER',
            'debit' => 6904.00,
            'credit' => 0,
        ];

        $groupings[] = [
            'acctcode' => '1100 130',
            'acctname' => 'CONTRACTUAL SERVICES - JANITORIAL,CLERICAL,DRIVER',
            'debit' => 320.00,
            'credit' => 0,
        ];

        $totalDebit += 40000;

        $groupings[] = [
            'acctcode' => '200 100',
            'acctname' => 'VOUCHERS PAYABLE',
            'debit' => 0,
            'credit' => $totalDebit - $totalCredit,
        ];


        $newSet = [];

        //set account name
        foreach ($groupings as &$group) {
            $acct = LBCoa::select('acctname')
                ->where('acctcode', (string) $group['acctcode'])
                ->first();

            if (empty($acct)) {
                $acct = DB::connection('tfinance')
                    ->table('lbDVPayConsoCOA')
                    ->selectRaw('lbCoA.acctcode, lbCoA.acctname')
                    ->leftJoin('lbCoA', 'lbDVPayConsoCOA.acctcode', '=', 'lbCoA.acctcode')
                    ->where('lbDVPayConsoCOA.consocode', (string) $group['acctcode'])
                    ->where('lbDVPayConsoCOA.consoname', (string) $group['acctname'])
                    ->first();
            }

            $group['acctname'] = $acct?->acctname ? $acct->acctname : 'NOT DEFINED';

            //combine multiple same acctcode
            $existingIndex = array_search($group['acctcode'], array_column($newSet, 'acctcode'));

            if ($existingIndex !== false) {
                $newSet[$existingIndex]['debit'] += $group['debit'];
                $newSet[$existingIndex]['credit'] += $group['credit'];
            } else {
                $newSet[] = $group;
            }
        }

        return response()->json([
            'entries' => $newSet,
            'payee' => 'CITYSTATE SAVINGS BANK, INC.',
            'tin' => 'xxx',
            'particulars' => "Payroll of EGMPC Employees for " . $details['pmonth'] . " " . $details['pyear'],
        ], 200);
    }
}
