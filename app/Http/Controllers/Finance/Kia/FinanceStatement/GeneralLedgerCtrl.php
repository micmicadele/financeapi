<?php

namespace App\Http\Controllers\Finance\Kia\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\DVBody;
use App\Models\Finance\DvCheck;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVHead;
use App\Models\Finance\SJHead;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Finance\Tdvbodydetail;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\Finance\TFINTemp;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeneralLedgerCtrl extends Controller
{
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

            $glData = [];
            $rsChart = LBCoa::select(DB::RAW('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'),)
                ->orderBy('acctcode')
                ->distinct()
                ->get();

            // Existing GL accounts for this branch/period, fetched once (avoids per-account count()).
            $existing = TFINGeneralLedger::where('brcode', '=', $request->brcode)
                ->whereDate('cutoffdate', '=', $cutoffdate)
                ->pluck('acctcode')
                ->map(fn ($c) => trim($c))
                ->flip();

            foreach ($rsChart as $row) {
                $acctcode = trim($row->acctcode);
                if (!$existing->has($acctcode)) {
                    TFINGeneralLedger::create([
                        'brcode' => $request->brcode,
                        'acctcode' => $acctcode,
                        'particulars' => '',
                        'cutoffdate' => $cutoffdate,
                        'remarks' => $rem,
                    ]);
                }
            }

            $getGLdata = TFINGeneralLedger::select('tfin_gl.uid', 'lbCoa.acctcode', 'lbCoa.acctname', 'particulars', 'debit', 'credit')
                ->leftJoin('lbCoA', 'tfin_gl.acctcode', 'lbCoA.acctcode')
                ->whereDate('cutoffdate', $cutoffdate)
                ->where('tfin_gl.brcode', '=', $request->brcode)
                ->orderBy('uid')
                ->get();

            if (count($getGLdata) > 0) {
                foreach ($getGLdata as $row) {
                    $acctname = str_replace("'", "`", $row->acctname);
                    $particulars = trim($row->particulars);
                    if ($particulars != '') {
                        $acctname = "$acctname - $particulars";
                    }

                    array_push($glData, ['uid' => trim($row->uid), 'acctcode' => trim($row->acctcode), 'acctname' => $acctname, 'particulars' => $particulars, 'debit' => number_format((float) $row->debit, 2, '.', ''), 'credit' => number_format((float) $row->credit, 2, '.', '')]);
                }
            }

            return response()->json([
                'message' => 'Chart data updated successfully',
                'data' => $glData,
            ], 200);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }


    public function updateChart(Request $request)
    {
        $type = $request->type;
        if ($type !== 'debit' && $type !== 'credit') {
            return response()->json(['status' => 'error', 'message' => 'Invalid type provided']);
        }

        $rowDetails = $request->row;

        TFINGeneralLedger::where('brcode', $request->brcode)
            ->where('acctcode', $rowDetails['acctcode'])
            ->where('uid', $rowDetails['uid'])
            ->update([$type => $rowDetails[$type]]);

        return response()->json(['status' => 'success', 'message' => "$type updated"]);
    }
    public function addChart(Request $request)
    {
        $today = Carbon::today()->format("m-d-Y");
        $userid = $request->userId;
        $remarks = $userid . ' | ' . $today;
        $acctcode = $request->accountCode;
        $particulars = $request->particulars ?? '';
        $debit = $request->debit;
        $credit = $request->credit;
        $brcode = $request->brcode;

        if ($acctcode) {
            try {
                TFINGeneralLedger::create([
                    'brcode' => $brcode,
                    'acctcode' => $acctcode,
                    'particulars' => $particulars,
                    'debit' => $debit,
                    'credit' => $credit,
                    'cutoffdate' => $request->cutoffDate,
                    'remarks' => $remarks,
                ]);
                return response()->json(['message' => 'Added new chart successfully!'], 200);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 404);
            }
        }
    }
    public function post(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required",
        ]);
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $previousCutoffDate = Carbon::parse($cutoffdate)->subMonth()->toDateString();
        $nextcutoffdate = Carbon::parse($cutoffdate)->addMonth()->toDateString();
        $xyear = Carbon::parse($previousCutoffDate)->format('Y');

        if ($xyear > 2016) {

            $rspos1 = TFINGLTrans::where('brcode', '=', $request->brcode)
                ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $previousCutoffDate)
                ->first();
            $posted = $rspos1 ? intval($rspos1['posted']) : 0;

            if ($posted <= 0) {
                $sql2 = TFINGLTrans::select('brcode')->where('brcode', '=', $request->brcode)->get();

                if ($sql2->count() <= 0) {
                } else {
                    return response()->json(['message' => 'Not Posted']);
                }
            }
        }

        // Posted
        $rspos2 = TFINGLTrans::select('posted')
            ->where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->first();
        if (!$rspos2) {
            return response()->json(['success' => false, 'message' => 'GL record not found for this period.']);
        }

        // Sum
        $rspos3 = TFINBudget::selectRaw('SUM(amount) as amt')
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->where('brcode', '=', $request->brcode)
            ->sum('amount');
        if (!$rspos3) {
            return response()->json(['message' => 'Budget Entry report empty!']);
        }
        if (intval($rspos3 <= 0)) {
            return response()->json(['message' => 'Budget Entry report empty!']);
        }

        // Delete next-month GL if it exists
        $tFinLedger = TFINGeneralLedger::where('brcode', '=', $request->brcode)
            ->where('cutoffdate', '=', $nextcutoffdate)
            ->exists();

        if ($tFinLedger) {
            DB::beginTransaction();
            try {
                TFINGeneralLedger::where('brcode', '=', $request->brcode)
                    ->where('cutoffdate', '=', $nextcutoffdate)
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'Delete Ledger successfully!']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        // Copy temp entries to GL (all rows, not just first)
        $rsGet = TFINTemp::where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $nextcutoffdate)
            ->orderBy('uid')
            ->get();

        if (!$rsGet->isEmpty()) {
            DB::beginTransaction();
            try {
                foreach ($rsGet as $row) {
                    TFINGeneralLedger::create([
                        'brcode'      => trim($row->brcode),
                        'acctcode'    => trim($row->acctcode),
                        'particulars' => trim($row->particulars),
                        'debit'       => floatval($row->debit),
                        'credit'      => floatval($row->credit),
                        'cutoffdate'  => date("Y-m-d", strtotime($row->cutoffdate)),
                        'remarks'     => trim($row->remarks),
                    ]);
                }
                DB::commit();
                return response()->json(['message' => 'Ledger successfully added!']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        } else {
            return response()->json(['message' => 'Trial Balance report empty!']);
        }

        // Delete zero-amount budget entries
        if (TFINBudget::where('brcode', '=', $request->brcode)
            ->where('amount', '=', 0)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->exists()
        ) {
            DB::beginTransaction();
            try {
                TFINBudget::where('brcode', '=', $request->brcode)
                    ->where('amount', '=', 0)
                    ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'Budget Deleted Successfully']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        // Delete zero-balance GL entries
        if (TFINGeneralLedger::where('brcode', '=', $request->brcode)
            ->where('debit', '=', 0)
            ->where('credit', '=', 0)
            ->where('cutoffdate', '=', $cutoffdate)
            ->exists()
        ) {
            DB::beginTransaction();
            try {
                TFINGeneralLedger::where('brcode', '=', $request->brcode)
                    ->where('debit', '=', 0)
                    ->where('credit', '=', 0)
                    ->where('cutoffdate', '=', $cutoffdate)
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'General Ledger Deleted successfully!']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        // Mark period as posted
        if (TFINGLTrans::where('brcode', '=', $request->brcode)
            ->where('posted', '=', 0)
            ->where('cutoffdate', '=', $cutoffdate)
            ->exists()
        ) {
            DB::beginTransaction();
            try {
                TFINGLTrans::where('brcode', '=', $request->brcode)
                    ->where('posted', '=', 0)
                    ->where('cutoffdate', '=', $cutoffdate)
                    ->update(['posted' => 1]);
                DB::commit();
                return response()->json(['message' => 'Updated Successfully']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        // Delete temp entries for this period
        if (TFINTemp::where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->exists()
        ) {
            DB::beginTransaction();
            try {
                TFINTemp::where('brcode', '=', $request->brcode)
                    ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'Temp Deleted!']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }

        return response()->json(['message' => 'Nothing to process.']);
    }

    public function update(Request $request)
    {
        $balance = round(floatval($request->balance), 2);
        $column = $request->debit ? 'debit' : ($request->credit ? 'credit' : null);

        if ($column === null) {
            return;
        }

        try {
            TFINGeneralLedger::where('uid', '=', $request->uid)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    $column => $balance,
                    'remarks' => $request->remarks,
                ]);
            return response()->json(['message' => ucfirst($column) . ' updated successfully']);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'error' . $e->getMessage()]);
        }
    }

    public function addEntry(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required",
        ]);
        $acctcode = $request->acctcode;
        $particulars = $request->particulars;
        $debit = round(floatval($request->debit), 2);
        $credit = round(floatval($request->credit), 2);
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();

        try {
            TFINGeneralLedger::create([
                'brcode' => $request->brcode,
                'acctcode' => $acctcode,
                'particulars' => $particulars,
                'debit' => $debit,
                'credit' => $credit,
                'cutoffdate' => $cutoffdate,
                'remarks' => $request->remarks,
            ]);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'error' . $e->getMessage()]);
        }
    }

    public function load(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required",
        ]);

        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $brcode = $request->brcode;

        $entries = TFINGeneralLedger::select('uid', 'tfin_gl.acctcode', 'acctname', 'particulars', 'debit', 'credit')
            ->join('lbCoA', 'tfin_gl.acctcode', '=', 'lbCoA.acctcode')
            ->where(DB::raw('CAST(cutoffdate AS date)'), $cutoffdate)
            ->where('tfin_gl.brcode', $brcode)
            ->orderBy('uid')
            ->get();

        $data = [];

        if ($entries->isNotEmpty()) {
            foreach ($entries as $entry) {
                $uid = trim($entry->uid);
                $acctcode = trim($entry->acctcode);
                $acctname = trim($entry->acctname);
                $particulars = trim($entry->particulars);
                if ($particulars != '') {
                    $acctname = $acctname . " - " . $particulars;
                }

                $debit = number_format($entry->debit, 2, '.', '');
                $credit = number_format($entry->credit, 2, '.', '');

                $data[] = [
                    'uid' => $uid,
                    'brcode' => $brcode,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }
        }

        return response()->json($data);
    }

    public function printGLTrans(Request $request)
    {

        $acctcode = $request->account_code;
        $final_array = [];
        $total = [];
        $libraries = new LibrariesCtrl();
        $cutoffdate = date('Y-m-d', strtotime($request->date_from));
        $cutoffdate2 = Carbon::parse($request->date_to)->startOfMonth()->toDateString();

        // Chart of Accounts
        $ledgerData = TFINGLTrans::where('brcode', $request->brcode)
            ->whereBetween('cutoffdate', [$request->date_from, $request->date_to])
            ->when($acctcode, function ($query) use ($acctcode) {
                $query->where('acctcode', $acctcode);
            })
            ->orderBy($acctcode ? 'uid' : 'acctcode')
            ->get();

        $acctnames = LBCoa::select('acctname')
            ->where('acctcode', $acctcode)
            ->first();

        $prevgl = "";
        $balance = 0;
        $totaldr = 0;
        $totalcr = 0;
        $loopme = 1;
        $cnter = 1;
        $divisible = 1.5;

        // return $ledgerData;
        foreach ($ledgerData as $row) {
            $acctcode = trim($row['acctcode']);
            $arracde = explode(' ', $acctcode);
            $acctname = LBCoa::where('acctcode', $acctcode)->value('acctname') ?? '';
            $refdate = substr($row['refdate'], 0, 10);
            $debit = $row['debit'];
            $credit = $row['credit'];
            $bbdr = $row['bbdr'];
            $bbcr = $row['bbcr'];

            if ($acctcode != $prevgl && $prevgl != "") {
                $divisible = $loopme % 15;

                $total['TOTAL'] = [
                    'totaldr' => number_format($totaldr, 2, '.', ','),
                    'totalcr' => number_format($totalcr, 2, '.', ',')
                ];

                if ($divisible == 0) {
                    $cnter++;
                }

                $totaldr = $totalcr = 0;
                $loopme++;
            }

            if ($acctcode != $prevgl) {
                $totaldr = $totalcr = 0;

                $balance = ((int) $arracde[0] >= 100 && (int) $arracde[0] <= 199 || (int) $arracde[0] >= 500)
                    ? $bbdr - $bbcr
                    : $bbcr - $bbdr;

                $final_array[] = [
                    'brcode' => $request->brcode,
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'refno' => 'FORWARDED BALANCE',
                    'refdate' => $refdate,
                    'particulars' => ' ',
                    'debit' => 0,
                    'credit' => 0,
                    'bbdr' => $row['bbdr'],
                    'bbcr' => $row['bbcr'],
                    'ebdr' => $row['ebdr'],
                    'ebcr' => $row['ebcr'],
                    'arracde' => explode(" ", $acctcode),
                    'divisible' => $divisible,
                    'cnter' => $cnter ?? '',
                    'balance' => $balance,
                    'dateFrom' => $request->date_from,
                    'dateTo' => $request->date_to,
                ];
            }

            $totaldr += $debit;
            $totalcr += $credit;

            $balance += ((int) $arracde[0] >= 100 && (int) $arracde[0] <= 199 || (int) $arracde[0] >= 500)
                ? $debit - $credit
                : $credit - $debit;

            $final_array[] = [
                'brcode' => $request->brcode,
                'acctcode' => $acctcode,
                'acctname' => $acctname,
                'refno' => trim($row['refno']),
                'refdate' => $refdate,
                'particulars' => trim($row['particulars']),
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'bbdr' => $row['bbdr'],
                'bbcr' => $row['bbcr'],
                'ebdr' => $row['ebdr'],
                'ebcr' => $row['ebcr'],
                'arracde' => explode(" ", $acctcode),
                'divisible' => $divisible,
                'cnter' => $cnter ?? '',
                'balance' => $balance,
                'dateFrom' => $request->date_from,
                'dateTo' => $request->date_to,
            ];

            $arr['ARR'] = [
                'type' => 'gltrans',
                'data' => $final_array,
            ];
            $prevgl = $acctcode;
        }


        $header['cut_off_date'] = 'Period: ' . $cutoffdate . ' - ' . $cutoffdate2;
        $header['branch_details'] = $libraries->getBranchDetails($request->brcode);

        return view('Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-transaction-html', [
            'header' => $header,
            'body' => $final_array,
            'download' => 'false'
        ])->render();
    }

    public function openGLTransRef(Request $request)
    {
        $brcode = $request->brcode;
        $refno = $request->refno;
        $acctcode = $request->acctcode;
        $acctname = $request->acctname;
        $final_array = [];
        $dateFrom = date('m/d/Y', strtotime($request->dateFrom));
        $dateTo = date('m/d/Y', strtotime($request->dateTo));
        $nyear = date('Y', strtotime($dateFrom));

        // CRJ
        if ($refno == "CRJ") {

            if ($nyear <= 2017) {
                $final_array[] = [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'refno' => "",
                    'refdate' => "",
                    "particulars" => "*** No data ***",
                    "debit" => 0,
                    "credit" => 0,
                ];
            } else {
                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => "",
                    "refdate" => "",
                    "particulars" => "*** Come back when coding is done. ***",
                    "debit" => 0,
                    "credit" => 0,
                ];
            }
        }

        // SJ
        if ($refno == 'SJ') {
            if ($nyear <= 2017) {
                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => "",
                    "refdate" => "",
                    "particulars" => "*** No data ***",
                    "debit" => 0,
                    "credit" => 0
                ];
            } else {
                if ($acctcode == "100 500-10" || $acctcode == "200 600-32" || $acctcode == "400 400-30") {
                    if ($acctcode == "100 500-10") {
                        $sjhead = SJHead::where('brcode', $brcode)
                            ->where('juanslife', '>', 0)
                            ->whereBetween('contdate', [$dateFrom, $dateTo])
                            ->get();

                        foreach ($sjhead as $row) {
                            $jl12 = round(floatval($row["juanslife"]) * 12, 2);
                            $final_array[] = [
                                "acctcode" => $acctcode,
                                "acctname" => $acctname,
                                "refno" => $row["contno"],
                                "refdate" => $row["contdate"],
                                "particulars" => trim($row["buyer"]),
                                "debit" => $jl12,
                                "credit" => 0
                            ];
                        }
                    }
                    if ($acctcode == "200 600-32") {
                        $sjhead = SJHead::where('brcode', $brcode)
                            ->where('juanslife', '>', 0)
                            ->whereBetween('contdate', [$dateFrom, $dateTo])
                            ->get();

                        foreach ($sjhead as $row) {
                            $jl12 = round(floatval($row["juanslife"]) * 12, 2) - 90;
                            $final_array[] = [
                                "acctcode" => $acctcode,
                                "acctname" => $acctname,
                                "refno" => $row["contno"],
                                "refdate" => $row["contdate"],
                                "particulars" => trim($row["buyer"]),
                                "debit" => 0,
                                "credit" => $jl12
                            ];
                        }
                    }
                    if ($acctcode == "400 400-30") {
                        $sjhead = SJHead::where('brcode', $brcode)
                            ->where('juanslife', '>', 0)
                            ->whereBetween('contdate', [$dateFrom, $dateTo])
                            ->get();

                        foreach ($sjhead as $row) {
                            $final_array[] = [
                                "acctcode" => $acctcode,
                                "acctname" => $acctname,
                                "refno" => $row["contno"],
                                "refdate" => $row["contdate"],
                                "particulars" => trim($row["buyer"]),
                                "debit" => 0,
                                "credit" => 90
                            ];
                        }
                    }
                }
            }
        }

        // CRB
        if ($refno == "CRB") {

            $checkBook = CheckBook::where('BrCode', $brcode)
                ->where('AcctCode', $acctcode)
                ->distinct()
                ->pluck('BankName')
                ->toArray();

            $data = DVCheckData::whereBetween('checkdate', [$dateFrom, $dateTo])
                ->whereIn('bank', $checkBook)
                ->orderBy('checknumber')
                ->get();

            foreach ($data as $row) {
                if (intval($row->checkstatus) > 2 && (is_null($row->cancelledfrom) || $row->cancelledfrom == '')) {
                    $x = 0;
                } else {

                    $checkNumber = trim($row['checknumber']);
                    $checkDate = substr($row['checkdate'], 0, 10);
                    $debit = 0;
                    $credit = round(floatval($row['checkamount']), 2);

                    $final_array[] = [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "refno" => $checkNumber,
                        "refdate" => $checkDate,
                        "particulars" => trim($row["payee"]),
                        "debit" => $debit,
                        "credit" => $credit,
                    ];
                }
            }
        }

        // VRB
        if ($refno == "VRB") {
            $dvNumber = DVHead::where('brcode', $brcode)
                ->whereBetween('dvdate', [$dateFrom, $dateTo])
                ->where('cancelled', 0)
                ->distinct()
                ->pluck('dvnumber')
                ->toArray();

            $tdvbodydetail = Tdvbodydetail::where('brcode', $brcode)
                ->whereIn('dvnumber', $dvNumber)
                ->distinct()
                ->pluck('dvnumber')
                ->toArray();

            $result = DVHead::leftJoin('tdvbody', function ($join) {
                $join->on('tdvhead.brcode', '=', 'tdvbody.brcode')
                    ->on('tdvhead.dvnumber', '=', 'tdvbody.dvnumber');
            })
                ->where('tdvhead.brcode', $brcode)
                ->whereBetween('dvdate', [$dateFrom, $dateTo])
                ->where('acctcode', $acctcode)
                ->where('cancelled', 0)
                ->whereNotIn(
                    'tdvhead.dvnumber',
                    $tdvbodydetail
                )
                ->orderBy('tdvhead.dvnumber')
                ->get();

            foreach ($result as $row) {
                $dvno = trim($row->dvnumber);
                $dvdate = substr($row->dvdate, 0, 10);
                $dr = round(floatval($row->debit), 2);
                $cr = round(floatval($row->credit), 2);

                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => $dvno,
                    "refdate" => $dvdate,
                    "particulars" => trim($row->particulars),
                    "debit" => $dr,
                    "credit" => $cr,
                ];
            }

            $results2 = DVHead::leftJoin('tdvbodydetail', function ($join) {
                $join->on('tdvhead.brcode', '=', 'tdvbodydetail.brcode')
                    ->on('tdvhead.dvnumber', '=', 'tdvbodydetail.dvnumber');
            })
                ->where('tdvhead.brcode', $brcode)
                ->whereBetween('dvdate', [$dateFrom, $dateTo])
                ->where('acctcode', $acctcode)
                ->where('cancelled', 0)
                ->orderBy('tdvhead.dvnumber')
                ->get();

            foreach ($results2 as $row) {
                $dvno = trim($row->dvnumber);
                $dvdate = substr($row->dvdate, 0, 10);
                $dr = round(floatval($row->debit), 2);
                $cr = round(floatval($row->credit), 2);

                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => $dvno,
                    "refdate" => $dvdate,
                    "particulars" => trim($row->particulars),
                    "debit" => $dr,
                    "credit" => $cr,
                ];
            }
        }

        // JV
        if ($refno == "JV") {
            $jvHead = tJvDvHead::where('brcode', $brcode)
                ->whereBetween('bookdate', [$dateFrom, $dateTo])
                ->where('cancelled', 0)
                ->distinct()
                ->pluck('jvnumber')
                ->toArray();


            $jvnumber = tJvDvBodyDetail::where('brcode', $brcode)
                ->whereIn('jvnumber', $jvHead)
                ->distinct()
                ->pluck('jvnumber')
                ->toArray();

            $result = TJVDVHead::leftJoin('tjvdvbody', function ($join) {
                $join->on('tjvdvhead.brcode', '=', 'tjvdvbody.brcode')
                    ->on('tjvdvhead.jvnumber', '=', 'tjvdvbody.jvnumber');
            })
                ->where('tjvdvhead.brcode', $brcode)
                ->whereBetween('bookdate', [$dateFrom, $dateTo])
                ->where('acctcode', $acctcode)
                ->where('cancelled', 0)
                ->whereNotIn('tjvdvhead.jvnumber', $jvnumber)
                ->orderBy('tjvdvhead.jvnumber')
                ->get();

            foreach ($result as $row) {
                $jvno = trim($row->jvnumber);
                $jvdate = substr($row->bookdate, 0, 10);
                $dr = round(floatval($row->debit), 2);
                $cr = round(floatval($row->credit), 2);

                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => $jvno,
                    "refdate" => $jvdate,
                    "particulars" => trim($row->particulars),
                    "debit" => $dr,
                    "credit" => $cr,
                ];
            }

            $results2 = TJVDVHead::leftJoin('tjvdvbodydetail', function ($join) {
                $join->on('tjvdvhead.brcode', '=', 'tjvdvbodydetail.brcode')
                    ->on('tjvdvhead.jvnumber', '=', 'tjvdvbodydetail.jvnumber');
            })
                ->where('tjvdvhead.brcode', $brcode)
                ->whereBetween('bookdate', [$dateFrom, $dateTo])
                ->where('acctcode', $acctcode)
                ->where('cancelled', 0)
                ->orderBy('tjvdvhead.jvnumber')
                ->get();

            foreach ($results2 as $row) {
                $jvno = trim($row->jvnumber);
                $jvdate = substr($row->bookdate, 0, 10);
                $dr = round(floatval($row->debit), 2);
                $cr = round(floatval($row->credit), 2);

                $final_array[] = [
                    "acctcode" => $acctcode,
                    "acctname" => $acctname,
                    "refno" => $jvno,
                    "refdate" => $jvdate,
                    "particulars" => trim($row->particulars),
                    "debit" => $dr,
                    "credit" => $cr,
                ];
            }
        }

        if (empty($final_array)) {
            $final_array[] = [
                "acctcode" => $acctcode,
                "acctname" => $acctname,
            ];
        }

        return view('Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-open-details', [
            'brcode' => $brcode,
            'refdoc' => $refno,
            'body' => $final_array
        ])->render();
    }

    public function downloadGLTrans(Request $request)
    {
        $libraries = new LibrariesCtrl();

        $body = json_decode($request->input('data'), true);
        if (empty($body)) {
            return response()->json(['message' => 'No data found...']);
        }

        $cutoffdate = date('Y-m-d', strtotime($body[0]['dateFrom']));
        $cutoffdate2 = date('Y-m-d', strtotime($body[0]['dateTo']));
        $header['cut_off_date'] = 'Period: ' . $cutoffdate . ' to ' . $cutoffdate2;
        $header['branch_details'] = $libraries->getBranchDetails($body[0]['brcode']);
        $header['title'] = 'GENERAL LEDGER TRANSACTION';

        $pdf = PDF::loadView('Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-transaction-html-download', [
            'header' => $header,
            'body' => $body,
            'download' => 'true'
        ])->setPaper('A4', 'portrait');;

        // Return PDF file for download
        return $pdf->stream('general-ledger-transaction.pdf');
    }

    public function jvDvPrint(Request $request)
    {
        // Data Row
        $rowData = json_decode($request->input('rowdata'), true);
        $libraries = new LibrariesCtrl();
        $brcode = $request->brcode;
        $refno = $request->refno;
        $refdoc = $request->refdoc;
        $dvnumber = $refno;
        $arr_various = [];
        $pis = LBBranch::where('brcode', $brcode)
            ->first();
        $brloc = $pis['BrLoc'];
        $busname = $pis['BusName'];
        $address = $pis['BrAddress'];

        if ($refdoc == 'VRB') {
            $vpfound = 'no';
            $pdf_file = $brcode . "_dv_" . $refdoc . ".pdf";
            $month_year = date("mY");

            if ($month_year == '102018') {
                $dvhead = DVHead::where('brcode', $brcode)
                    ->where('dvdate', '>', '9/1/2018')
                    ->where('posted', 0)
                    ->get();

                if ($dvhead) {
                    foreach ($dvhead as $head) {
                        $dvnumber = $head['dvnumber'];
                        $dvbody = DVBody::where('brcode', $brcode)
                            ->where('dvnumber', $dvnumber)
                            ->get();

                        if ($dvbody) {
                            foreach ($dvbody as $body) {
                                $uid = $body['dvnumber'];
                                [$dr1, $cr1] = $this->flipNegative($body['debit'], $body['credit']);
                                if ($dr1 > 0 || $cr1 > 0) {
                                    DVBody::where('brcode', $brcode)
                                        ->where('dvnumber', $dvnumber)
                                        ->where('uniqueid', $uid)
                                        ->update(['debit' => $dr1, 'credit' => $cr1]);
                                }
                            }
                        }

                        $dvbodyDetails = Tdvbodydetail::where('brcode', $brcode)
                            ->where('dvnumber', $dvnumber)
                            ->get();
                        if ($dvbodyDetails) {
                            foreach ($dvbodyDetails as $row) {
                                $uid = $row["uid"];
                                [$dr1, $cr1] = $this->flipNegative($row['debit'], $row['credit']);
                                if ($dr1 > 0 || $cr1 > 0) {
                                    Tdvbodydetail::where('brcode', $brcode)
                                        ->where('dvnumber', $dvnumber)
                                        ->where('uid', $uid)
                                        ->update(['debit' => $dr1, 'credit' => $cr1]);
                                }
                            }
                        }
                    }
                }
            }

            // For this DV
            // Must not be posted
            $isposted = 'yes';
            $dvhead = DVHead::where('brcode', $brcode)
                ->where('dvnumber', $dvnumber)
                ->first();

            if ($dvhead) {
                $ifposted = intval($dvhead['posted']);
                if ($ifposted == 0) {
                    $isposted = 'no';
                }
            }

            if ($isposted != 'yes') {
                $dvbody = DVBody::where('brcode', $brcode)
                    ->where('dvnumber', $dvnumber)
                    ->get();
                if ($dvbody) {
                    foreach ($dvbody as $row) {
                        $uid = $row['uniqueid'];
                        [$dr1, $cr1] = $this->flipNegative($row['debit'], $row['credit']);
                        if ($dr1 > 0 || $cr1 > 0) {
                            DVBody::where('brcode', $brcode)
                                ->where('dvnumber', $dvnumber)
                                ->where('uniqueid', $uid)
                                ->update(['debit' => $dr1, 'credit' => $cr1]);
                        }
                    }
                }
                $jvdvbody = Tdvbodydetail::where('brcode', $brcode)
                    ->where('dvnumber', $dvnumber)
                    ->get();

                foreach ($jvdvbody as $row) {
                    $uid = $row['uid'];
                    [$dr1, $cr1] = $this->flipNegative($row['debit'], $row['credit']);
                    if ($dr1 > 0 || $cr1 > 0) {
                        Tdvbodydetail::where('brcode', $brcode)
                            ->where('dvnumber', $dvnumber)
                            ->where('uid', $uid)
                            ->update(['debit' => $dr1, 'credit' => $cr1]);
                    }
                }
            }

            // For this DV
            $obpchkno = "";
            $obpchkdate = "";
            $obpchkbank = "";
            $yeardv = '';
            $yeardue = '';
            $dvdate = '';
            $duedate = '';
            $company = '';
            $header = [];
            // Checks for this dv
            $checkDv = DvCheck::select('checknumber', 'bankname', 'checkdate')
                ->where('brcode', $brcode)
                ->where('dvnumber', $dvnumber)
                ->get();

            if ($checkDv) {
                foreach ($checkDv as $row) {
                    if (empty($obpchkno)) {
                        $obpchkno = trim($row['checknumber']);
                    } else {
                        $obpchkno .= " | " . trim($row['checknumber']);
                    }

                    if (empty($obpchkdate)) {
                        $obpchkdate = date("M d, Y", strtotime($row['checkdate']));
                    } else {
                        $obpchkdate .= " | " . date('M d, Y', strtotime($row['checkdate']));
                    }
                    if (empty($obpchkbank)) {
                        $obpchkbank = trim($row['bankname']);
                    } else {
                        $obpchkbank .= " | " . trim($row['bankname']);
                    }
                }
            } else {
                $obpchkno = "";
                $obpchkdate = "";
                $obpchkbank = "";
            }

            $todayis = date("F j, Y - h:i:s A");
            $dvDetails = DVHead::where('dvnumber', $dvnumber)
                ->where('brcode', $brcode)
                ->first();
            if ($dvDetails) {
                $dvtransmital = (is_null($dvDetails['dvtransmital']));
                if ($dvtransmital != "") {
                    $dvtransmital = 'TRANSMIT TO: ' . $dvtransmital;
                    $arrdvtransmital = explode("-", $dvtransmital);
                    if (isset($arrdvtransmital['1'])) {
                        $dvtransmital = "TRANSMIT TO: " . trim($arrdvtransmital['1']);
                    }
                }

                $payee = trim($dvDetails['payee']);
                $paypos = stripos($payee, "[");

                if ($paypos > 0) {
                    $payee = substr($payee, 0, $paypos);
                }

                $fromhoba = is_null($dvDetails['remarks']);

                if ($fromhoba != "") {
                    $remi = "Head Office";
                }
                $terms = trim($dvDetails['terms']);
                $dvdate = $dvDetails['dvdate'];
                $duedate = is_null($dvDetails['duedate']) ? date("m/d/Y", strtotime("1/1/1900")) : date("d-M Y", strtotime($dvDetails['duedate']));
                $yeardv = date("Y", strtotime($dvdate));
                $yeardue = date("Y", strtotime($duedate));
                $particulars = trim($dvDetails['particulars']);
                $refnumber = trim($dvDetails['refnumber']);
                if ($refnumber != "") {
                    $particulars .= ", Reference No. " . $refnumber;
                }
                $sign1 = trim(strtoupper($dvDetails['preparedby']));
                $sign2 = trim(strtoupper($dvDetails['checkedby']));
                $sign3 = trim(strtoupper($dvDetails['auditedby']));
                $sign4 = trim(strtoupper($dvDetails['recommendapp']));
                $sign5 = trim(strtoupper($dvDetails['approvedby']));
                $payee = intval($dvDetails["cancelled"]) > 0 ? "C A N C E L L E D" : $payee;

                $dvdate = intval($yeardv) <= 1970 ? "" : date("F d\, Y", strtotime($dvdate));
                $duedate = intval($yeardue) <= 1970 ? "" : date("F d\, Y", strtotime($duedate));

                $rowData = [
                    'payee' => $payee,
                    'dvnumber' => $dvDetails['dvnumber'],
                    'particulars' => $particulars,
                    'terms' => $terms,
                    'dvdate' => $dvdate,
                    'duedate' => $duedate,
                    'sign1' => $sign1,
                    'sign2' => $sign2,
                    'sign3' => $sign3,
                    'sign4' => $sign4,
                    'sign5' => $sign5,
                ];
                // Date printed
                $dateprinted = trim($dvDetails['dateprinted']);
                if (is_null($dateprinted) || empty($dateprinted)) {
                    //Update
                    $array = (array) [
                        'dateprinted' => $todayis
                    ];
                    DVHead::where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->update($array);
                    $dateprinted = $todayis;
                }
            }


            // Debit
            $dvDebit = DVBody::select('acctcode', 'acctname', 'debit')
                ->where('dvnumber', $dvnumber)
                ->where('brcode', $brcode)
                ->where('credit', 0)
                ->where('debit', '>', 0)
                ->get()
                ->toArray();

            // Credit
            $dvCredit = DVBody::select('acctcode', 'acctname', 'credit')
                ->where('dvnumber', $dvnumber)
                ->where('brcode', $brcode)
                ->where('credit', '>', 0)
                ->where('debit', 0)
                ->get()
                ->toArray();

            $dvDetails = array_merge($dvDebit, $dvCredit);

            if (empty($dvDetails)) {
                // return
                response()->json([
                    'success' => false,
                    'message' => 'No data exist!',
                ]);
            }

            if ($brcode == '200') {
                $company = "BATANGAS VENTURE";
            } else {
                $company = "ETERNAL GARDENS";
            }

            if (substr($brloc, 0, 18) == "ETERNAL PARK GROUP") {
                $company = 'ETERNAL GARDENS';
            } else {
                $arrLoc = explode("-", $brloc);

                if (isset($arrLoc['1'])) {
                    $brloc = trim($arrLoc['1']);
                    $company = trim($arrLoc['0']);

                    $header['brloc'] = $brloc;
                    $header['company'] = $company;
                    $header['address'] = $address;
                }
            }

            //Various
            $various = DVChkVarious::select('payee', 'tin', 'amount')
                ->where('brcode', $brcode)
                ->where('dvnumber', $dvnumber)
                ->orderBy('uid')
                ->get();
            $header['title'] = 'DISBURSEMENT VOUCHER';
            $header['branch_details'] = $libraries->getBranchDetails($brcode);

            $header['cut_off_date'] = 'Cut-off Date: ' . date('Y-m-d', strtotime($request->refdate));
            $pdf = Pdf::loadView(
                'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-disbursement-voucher',
                [
                    'header' => $header,
                    'data' => $rowData,
                    'details' => $dvDetails,
                    'various' => $various,
                ]
            )->setPaper('A4', 'portrait');

            return $pdf->stream($pdf_file);
        }
        if ($refdoc == 'JV') {

            $jvnumber = $refno;
            $vpfound = 'no';
            $pdf_file = $brcode . "_dv_" . $refdoc . ".pdf";
            $month_year = date("mY");

            // To transfer negative dr/cr
            if ($month_year == '102018') {
                $jvdvhead = tJvDvHead::where('brcode', $brcode)
                    ->where('bookdate', '>=', '9/1/2018')
                    ->where('posted=0')
                    ->get();
                if ($jvdvhead) {
                    foreach ($jvdvhead as $row) {
                        $jvnumber = $row['jvnumber'];
                        $jvdvbody = tJvDvBody::where('brcode', $brcode)
                            ->where('jvnumber', $jvnumber)
                            ->get();

                        foreach ($jvdvbody as $row) {
                            $uid = $row['uniqueid'];
                            [$dr1, $cr1] = $this->flipNegative($row['debit'], $row['credit']);
                            if ($dr1 > 0 || $cr1 > 0) {
                                tJvDvBody::where('brcode', $brcode)
                                    ->where('jvnumber', $jvnumber)
                                    ->where('uniqueid', $uid)
                                    ->update(['debit' => $dr1, 'credit' => $cr1]);
                            }
                        }

                        $jvdvBodyDetails = tJvDvBodyDetail::where('brcode', $brcode)
                            ->where('jvnumber', $jvnumber)
                            ->get();

                        foreach ($jvdvBodyDetails as $row) {
                            $uid = $row['uid'];
                            [$dr1, $cr1] = $this->flipNegative($row['debit'], $row['credit']);

                            if ($dr1 > 0 || $cr1 > 0) {
                                tJvDvBodyDetail::where('brcode', $brcode)
                                    ->where('jvnumber', $jvnumber)
                                    ->where('uid', $uid)
                                    ->update([
                                        'debit' => $dr1,
                                        'credit' => $cr1,
                                    ]);
                            }
                        }
                    }
                }
            }

            // For this JV
            // Must not be posted

            $isposted = 'yes';
            $jvdvhead = tJvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->first();
            if ($jvdvhead) {
                $postednaba = $jvdvhead['posted'];
                if ($postednaba == 0) {
                    $isposted = 'no';
                }
            }

            // For this JV
            $jvdvhead = tJvDvHead::where('jvnumber', $jvnumber)
                ->where('brcode', $brcode)
                ->first();


            if (empty($dvDetails)) {
                // return
                response()->json([
                    'success' => false,
                    'message' => 'No data exist!',
                ]);
            }

            $bookdate = date('d-m-Y', strtotime($jvdvhead['bookdate']));
            $jvdate = date('Y-m-d', strtotime($jvdvhead['jvdate']));
            $particulars = strtoupper(substr($jvdvhead['particulars'], 0, 1)) . substr($jvdvhead['particulars'], 1);

            $dvnumber = trim($jvdvhead['dvnumber']);
            if ($dvnumber != '') {
                $dvnumber = ' DV#' . $dvnumber;
            }

            $checkno = trim($jvdvhead['checkno']);
            if ($checkno != '') {
                $checkno = ' CHECK#' . $checkno;
            }

            $rrfnumber = trim($jvdvhead['rrfnumber']);
            if ($rrfnumber != '') {
                $rrfnumber = ' RRF#' . $rrfnumber;
            }

            if ($dvnumber != '' || $checkno != '' || $rrfnumber != '') {
                $particulars .= ' (REFERENCE:' . $dvnumber . $checkno . $rrfnumber . ')';
            }

            $temporaryjv = intval($jvdvhead['temporaryjv']) == 1 ? "D R A F T" : "";
            $cancelled = intval($jvdvhead['cancelled']) == 1 ? "C A N C E L L E D" : "";
            if ($cancelled != "") {
                $temporaryjv = "";
            }

            $sign1 = trim(strtoupper($jvdvhead['preparedby']));
            $sign2 = trim(strtoupper($jvdvhead['checkedby']));
            $sign3 = trim(strtoupper($jvdvhead['approvedby']));


            // Debit
            $jvdvbody = tJvDvBody::leftJoin('tJvDvHead', function ($join) {
                $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
            })
                ->where('tJvDvBody.jvnumber', '=', $jvnumber)
                ->where('tJvDvBody.brcode', '=', $brcode)
                ->orderBy('uniqueid')
                ->select('tJvDvBody.*', 'tJvDvHead.dvnumber')
                ->get();
            if (empty($jvdvbody)) {
                response()->json([
                    'success' => false,
                    'message' => 'No data exist!',
                ]);
            }


            $rowData = [
                'bookdate' => date(('Y-m-d'), strtotime($bookdate)),
                'jvdate' => $jvdate,
                'particulars' => $particulars,
                'jvnumber' => $jvnumber,
                'checkno' => trim($jvdvhead['checkno']),
                'rrfnumber' => trim($jvdvhead['rrfnumber']),
                'temporaryjv' => intval($jvdvhead['temporaryjv']) == 1 ? "D R A F T" : "",
                'cancelled' => intval($jvdvhead['cancelled']) == 1 ? "C A N C E L L E D" : "",
                'sign1' => trim(strtoupper($jvdvhead['preparedby'])),
                'sign2' => trim(strtoupper($jvdvhead['checkedby'])),
                'sign3' => trim(strtoupper($jvdvhead['approvedby'])),
            ];


            $pdf_file = 'JV_' . $brcode . '_' . $jvnumber . '.pdf';
            $arrLoc = explode("-", $brloc);

            if (isset($arrLoc['1'])) {
                $brloc = trim($arrLoc['1']);
                $company = trim($arrLoc['0']);

                $header['brloc'] = $brloc;
            }
            $header['branch_details'] = $libraries->getBranchDetails($brcode);
            $header['address'] = $address;
            $header['cut_off_date'] = 'Cut-off Date: ' . $jvdate;
            $header['title'] = 'JOURNAL VOUCHER';
            $pdf = Pdf::loadView(
                'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-journal-voucher',
                [
                    'header' => $header,
                    'data' => $rowData,
                    'body' => $jvdvbody,
                ]
            )->setPaper('A4', 'portrait');

            return $pdf->stream($pdf_file);
        }
    }

    public function printBal($brcode, $fromDate)
    {
        set_time_limit(0);
        $libraries = new LibrariesCtrl();
        $cutoffdate = date('Y-m-d', strtotime($fromDate));
        $cutoffdate2 = Carbon::parse($fromDate)->startOfMonth()->toDateString();
        $disarray = [];

        // Fetch general ledger entries
        $entries = TFINGeneralLedger::select('tfin_gl.acctcode', 'tfin_gl.particulars', 'tfin_gl.debit', 'tfin_gl.credit', 'lbCoA.acctname')
            ->join('lbCoA', 'tfin_gl.acctcode', '=', 'lbCoA.acctcode')
            ->where('tfin_gl.brcode', $brcode)
            ->where('tfin_gl.cutoffdate', $cutoffdate2)
            ->orderBy('tfin_gl.uid')
            ->get();

        foreach ($entries as $entry) {
            $acctcode = trim($entry['acctcode']);
            $subcode = floatval(substr($acctcode, 0, 4));
            $acctname = trim($entry['acctname']);
            $particulars = trim($entry['particulars']);

            if ($particulars != '') {
                $acctname = $acctname . ' - ' . $particulars;
            }
            $debit = floatval($entry['debit']);
            $credit = floatval($entry['credit']);

            $bucket = $this->subcodeBucket($subcode);
            if ($bucket !== null) {
                $disarray[$bucket][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'debit' => $debit, 'credit' => $credit];
            }
        }
        $header['cut_off_date'] = 'Cut-off Date: ' . $cutoffdate;
        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        $header['title'] = 'GENERAL LEDGER ENTRY FORM';

        $header['print_name'] = 'GENERAL LEDGER ENTRY FORM';
        $header['covered_period'] = 'Cut-off Date: ' . $cutoffdate;
        $header['draft'] = false;

        $pdf = Pdf::loadView(
            'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-balance',
            ['header' => $header, 'body' => $disarray]
        )->setPaper('A4', 'portrait');

        return $pdf->stream('general-ledger_' . $cutoffdate . ".pdf");
    }

    public function viewAnnual(Request $request)
    {
        set_time_limit(0);

        $libraries = new LibrariesCtrl();
        $brcode = $request->brcode;
        $year = $request->yearFrom;
        $dateFrom = date('Y-m-d', strtotime($year . '-01-01'));
        $dateTo = date('Y-m-d', strtotime($year . '-12-31'));
        $disarray = [];
        $unposted = '';
        for ($i = 1; $i < 13; $i++) {
            $disDate = date('Y-m-d', strtotime(date("Y", strtotime($dateFrom)) . "-" . $i . "-1"));
            $rschk = TFINGLTrans::select('posted')
                ->where('brcode', $brcode)
                ->whereDate('cutoffdate', $disDate)
                ->where('posted', 1)
                ->first();
            if (!$rschk) {
                $unposted .= ' > ' . date("F", strtotime($disDate)) . ' ';
            }
        }
        if ($unposted) {
            $unposted = 'Unposted Month(s)' . $unposted;
        }

        $rsfin = TFINGeneralLedger::join('lbCoA', 'tfin_gl.acctcode', 'lbCoA.acctcode')
            ->select('tfin_gl.acctcode', 'lbCoA.acctname', DB::raw('SUM(debit) as dr'), DB::raw('SUM (credit) as cr'))
            ->where('tfin_gl.brcode', $brcode)
            ->where(function ($q) {
                $q->where('debit', '!=', 0)
                    ->orWhere('credit', '!=', 0);
            })
            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$dateFrom, $dateTo])
            ->where(function ($query) {
                $query->where('tfin_gl.remarks', '<>', '')
                    ->orWhere('tfin_gl.remarks', '=', 'POSTED');
            })
            ->groupBy('tfin_gl.acctcode', 'lbCoA.acctname')
            ->get();

        if (!$rsfin->isEmpty()) {
            foreach ($rsfin as $row) {
                $acctcode = trim($row->acctcode);
                $subcode = floatval(substr($acctcode, 0, 4));
                $acctname = trim($row->acctname);
                $debit = floatval($row->dr);
                $credit = floatval($row->cr);

                $bucket = $this->subcodeBucket($subcode);
                if ($bucket !== null) {
                    $disarray[$bucket][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'debit' => $debit, 'credit' => $credit];
                }
            }
        }

        $header['dateFrom'] = 'Date From: ' . $dateFrom;
        $header['dateTo'] = 'Date To: ' . $dateTo;
        $header['unposted'] = $unposted;
        $header['branch_details'] = $libraries->getBranchDetails($brcode);
        $header['title'] = 'ANNUAL GENERAL LEDGER';
        $header['cut_off_date'] = 'Cut-off Date: ' . $dateFrom . ' to ' . $dateTo;
        $header['draft'] = '';

        $pdf = Pdf::loadView(
            'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.annual-general-ledger',
            ['header' => $header, 'body' => $disarray]
        )->setPaper('A4', 'portrait');

        return $pdf->stream('annual-general-ledger-year_' . $request->yearFrom . ".pdf");
    }
    public function getBranch($brcode, $empid)
    {
        // Branch KIA only
        if ($brcode == "001") {
            $branch = HoAcct::select(DB::RAW('RTRIM(brcode) as brcode'), 'brname as brloc')
                ->where('empid', $empid)
                ->orderBy('brname', 'asc')
                ->get();
        } else {
            $branch = LBBranch::select(DB::RAW('RTRIM(brcode) as brcode'), 'brloc')
                ->where('brcode', $brcode)
                ->where('Company', 'KIA')
                ->get();
        }

        return $branch->isNotEmpty()
            ? response()->json($branch)
            : response()->json(['message' => 'No Record Found!'], 400);
    }

    // Maps account-code prefix (first 4 chars as float) to a display bucket 1–10.
    // Buckets align to account classes: 100s=1, 200s=2, …, 900s=9, 1000+=10.
    private function subcodeBucket(float $subcode): ?int
    {
        if ($subcode < 100) {
            return null;
        }
        return min(10, intdiv((int) $subcode, 100));
    }

    // Moves negative debit to credit side and vice versa (legacy normalization).
    // Returns [$dr, $cr] where each is the absolute value of the cross-sign; 0 when original was positive.
    private function flipNegative(float $debit, float $credit): array
    {
        return [
            $credit < 0 ? abs($credit) : 0.0,
            $debit < 0 ? abs($debit) : 0.0,
        ];
    }
}
