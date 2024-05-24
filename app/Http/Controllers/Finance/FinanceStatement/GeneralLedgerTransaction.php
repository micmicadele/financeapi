<?php

namespace App\Http\Controllers\Finance\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\ContractRecord;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Finance\GeneralLedger;
use App\Models\Finance\tCrjBody;
use App\Models\Finance\tCrjHead;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tSjBody;
use App\Models\Finance\tSjHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINTemp;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Psy\Command\WhereamiCommand;
use Symfony\Component\HttpFoundation\Test\Constraint\ResponseCookieValueSame;

class GeneralLedgerTransaction extends Controller
{
    public function getChart(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required"
        ]);

        $rsChart = LBCoa::select('acctcode', 'acctname')->distinct()->orderBy('acctcode')->get()->toArray();
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();

        foreach ($rsChart as $row) {
            $count = TFINGeneralLedger::where('acctcode', '=', trim($row['acctcode']))
                ->whereDate('cutoffdate', '=', $request->cutoffdate)
                ->where('brcode', '=', $request->brcode)
                ->count();
            if ($count == 0) {
                try {
                    TFINGeneralLedger::create([
                        'brcode' => $request->brcode,
                        'acctcode' => $row->acctcode,
                        'particulars' => '',
                        'cutoffdate' => $cutoffdate,
                        'remarks' => $request->remarks,
                    ]);
                    DB::commit();
                    return response()->json(['message' => 'Ledger creadted successfully']);
                } catch (QueryException $e) {
                    return response()->json([
                        'success' => false,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            return response()->json($count);
        }
        return response()->json(['message' => 'Chart data updated successfully'], 200);
    }

    public function post(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required"
        ]);
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $previousCutoffDate = Carbon::parse($cutoffdate)->subMonth()->toDateString();
        $nextcutoffdate = Carbon::parse($cutoffdate)->addMonth()->toDateString();
        $xyear = Carbon::parse($previousCutoffDate)->format('Y');

        if ($xyear > 2016) {

            $rspos1 = TFINGLTrans::where('brcode', '=', $request->brcode)
                ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $previousCutoffDate)
                ->first();
            $posted = $rspos1 ? '0' : intval($rspos1['posted']);

            if ($posted <= 0) {
                $sql2 = TFINGLTrans::select('brcode')->where('brcode', '=', $request->brcode)->get();

                if ($sql2->count() <= 0) {
                } else {
                    return response()->json(['message' => 'Not Posted']);
                }
            }
        }

        ///Posted
        $rspos2 = TFINGLTrans::select('posted')
            ->where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->first();
        if (!$rspos2) {
            exit();
        }

        ///Sum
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

        ///Delete GL
        $tFinLedger = TFINGeneralLedger::where('brcode', '=', $request->brcode)
            ->where('cutoffdate', '=', $nextcutoffdate)
            ->get();

        if ($tFinLedger) {
            try {
                TFINGeneralLedger::where('brcode', '=', $request->brcode)
                    ->where('cutoffdate', '=', $nextcutoffdate)
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'Delete Ledger successfully!']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]);
            }
        }

        $rsGet = TFINTemp::where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $nextcutoffdate)
            ->orderBy('uid')
            ->get();

        if (!$rsGet->isEmpty()) {
            foreach ($rsGet as $row) {
                $ibrcode = trim($row->brcode);
                $iacctcode = trim($row->acctcode);
                $iparticulars = trim($row->particulars);
                $idebit = floatval($row->debit);
                $icredit = floatval($row->credit);
                $icutoffdate = date("Y-m-d", strtotime($row->cutoffdate));
                $iremarks = trim($row->remarks);

                try {
                    TFINGeneralLedger::create([
                        'brcode' => $ibrcode,
                        'acctcode' => $iacctcode,
                        'particulars' => $iparticulars,
                        'debit' => $idebit,
                        'credit' => $icredit,
                        'cutoffdate' => $icutoffdate,
                        'remarks' => $iremarks,
                    ]);
                    DB::commit();
                    return response()->json(['message' => 'Ledger successfully added!']);
                } catch (QueryException $e) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Error: ' . $e->getMessage()
                    ]);
                }
            }
        } else {
            return response()->json(['message' => 'Trial Balance report empty!']);
        }

        ///Delete
        $tFinBudget = TFINBudget::where('brcode', '=', $request->brcode)
            ->where('amount', '=', 0)
            ->where(DB::raw('CAST( cutoffdate AS date)'), '=', $cutoffdate)
            ->orderBy('uid')->get();

        if ($tFinBudget->isNotEmpty()) {
            try {
                TFINBudget::where('brcode', '=', $request->brcode)
                    ->where('amount', '=', 0)
                    ->where(DB::raw('CAST( cutoffdate AS date)'), '=', $cutoffdate)
                    ->orderBy('uid')
                    ->delete();
                DB::commit();
                return response()->json(['message' => 'Budget Deleted Successfully']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }

        //Delete
        $tFinGL = TFINGeneralLedger::where('brcode', '=', $request->brcode)
            ->where('debit', '=', 0)
            ->where('credit', '=', 0)
            ->where('cutoffdate', '=', $cutoffdate)
            ->get();

        if ($tFinGL->isNotEmpty()) {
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
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }

        //Update
        $tFinGLTrans = TFINGLTrans::where('brcode', '=', $request->brcode)
            ->where('posted', '=', 0)
            ->where('cutoffdate', '=', $cutoffdate)
            ->get();

        if ($tFinGLTrans->isNotEmpty()) {
            try {
                TFINGLTrans::where('brcode', '=', $request->brcode)
                    ->where('posted', '=', 0)
                    ->where('cutoffdate', '=', $cutoffdate)
                    ->update(['posted' => 1]);
                DB::commit();
                return response()->json(['message' => 'Updated Succesfuly']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }

        //Delete
        $tFinGLTemp = TFINTemp::where('brcode', '=', $request->brcode)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->get();

        if ($tFinGLTemp->isNotEmpty()) {
            try {
                TFINTemp::where('brcode', '=', $request->brcode)
                    ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
                    ->delete();
                return response()->json(['message' => 'Tempt Deleted!']);
            } catch (QueryException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }
        return response()->json($tFinGLTrans);
    }

    public function update(Request $request)
    {
        $balance = round(floatval($request->balance), 2);

        if ($request->debit) {
            try {
                TFINGeneralLedger::where('uid', '=', $request->uid)
                    ->where('brcode', '=', $request->brcode)
                    ->update([
                        'debit' => $balance,
                        'remarks' => $request->remarks,
                    ]);
                DB::commit();
                return response()->json(['message' => 'Debit updated successfully']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }
        if ($request->credit) {
            try {
                TFINGeneralLedger::where('uid', '=', $request->uid)
                    ->where('brcode', '=', $request->brcode)
                    ->update([
                        'credit' => $balance,
                        'remarks' => $request->remarks,
                    ]);
                DB::commit();
                return response()->json(['message' => 'Credit updated successfully']);
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage()
                ]);
            }
        }
    }

    public function addEntry(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required"
        ]);
        $acctcode = $request->acctcode;
        $particulars = $request->particulars;
        $debit = round(floatval($request->debit), 2);
        $credit = round(floatval($request->credit), 2);
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();

        try {
            TFINGeneralLedger::create(
                [
                    'brcode' => $request->brcode,
                    'acctcode' => $acctcode,
                    'particulars' => $particulars,
                    'debit' => $debit,
                    'credit' => $credit,
                    'cutoffdate' => $cutoffdate,
                    'remarks' => $request->remarks,
                ]
            );
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }
    }

    public function load(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required"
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
                    'credit' => $credit
                ];
            }
        }
        return response()->json($data);
    }

    public function print($BrCode, $dateFrom, $dateTo)
    {
        ///Chart of Accounts
        $coaarray = [];
        $disarray = [];
        $cutoffdate = Carbon::parse($dateFrom)->startOfMonth()->toDateString();
        $address = LBBranch::select('BrLoc', 'BrAddress')->where('BrCode', '=', $BrCode)->get();

        $branch = LBBranch::select('BrLoc', 'BrAddress')->where('brcode', $BrCode)->first();
        $coaarray = lbCoA::select('acctcode', 'acctname')
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($coaarray as $item) {

            $endval = 'no';
            $xacctcode = trim($item->acctcode);
            $subcode = floatval(substr($xacctcode, 0, 4));
            $xacctname = strtoupper(trim($item->acctname));
            $coaarray[] = [
                "subcode" => $subcode,
                "acctcode" => $xacctcode,
                "acctname" => $xacctname
            ];
        }

        if (count($coaarray) <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Not Found'
            ]);
        }

        foreach ($coaarray as $row) {

            //BEGINNING BALANCE
            $balance = TFINGeneralLedger::select('debit', 'credit')
                ->where('brcode', '=', $BrCode)
                ->where('acctcode', '=', $row['acctcode'])
                ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
                ->first();

            if ($balance) {
                $xdebit = floatval($balance->debit);
                $xcredit = floatval($balance->credit);

                if (substr($row['acctcode'], 0, 3) >= '200' && substr($row['acctcode'], 0, 3 <= '400')) {
                    $balance = floatval($xcredit - $xdebit);
                } else {
                    $balance = floatval($xdebit - $xcredit);
                }

                if ($balance != 0) {
                    $disarray[] = [
                        "refno" => "",
                        "refdate" => "",
                        "acctcode" => $row['acctcode'],
                        "acctname" => $row['acctname'],
                        "particulars" => "BEGINNING BALANCE",
                        "begbalance" => $balance,
                        "debit" => "",
                        "credit" => ""
                    ];
                    $endval = 'yes';
                }
            }

            //DV Entry
            if ($BrCode == "011") {
                $disbrcode = ['001', '011'];
            } else {
                $disbrcode = [$BrCode];
            }

            //DVHEAD
            $dvHead = DVHead::select('dvnumber', 'dvdate', 'particulars')
                ->whereIn('brcode', $disbrcode)
                ->where('cancelled', '=', 0)
                ->whereDate('dvdate', '>=', $dateFrom)
                ->whereDate('dvdate', '<=', $dateTo)
                ->get();

            //DVBODY
            $dvBody = DVBody::select('dvnumber', 'debit', 'credit')
                ->whereIn('brcode', $disbrcode)
                ->where('acctcode', '=', $row['acctcode'])
                ->get();

            foreach ($dvHead as $head) {
                foreach ($dvBody as $body) {
                    if ($head->dvnumber === $body->dvnumber) {
                        $refno = "DV#" . trim($head->dvnumber);
                        $refdate = date("Y-m-d", strtotime($head->dvdate));
                        $particulars = trim($head->particulars);
                        $debit = floatval($body->debit);
                        $credit = floatval($body->credit);

                        $disarray[] = [
                            "refno" => $refno,
                            "refdate" => $refdate,
                            "acctcode" => $row['acctcode'],
                            "acctname" => $row['acctname'],
                            "particulars" => $particulars,
                            "begbalance" => "",
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                    $endval = 'yes';
                }
            }

            //JV Entry
            if ($BrCode == "011") {
                $disbrcode = ['001', '011'];
            } else {
                $disbrcode = [$BrCode];
            }
            //Head
            $jvHead = tJvDvHead::select('jvnumber', 'bookdate', 'particulars')
                ->whereIn('brcode', $disbrcode)
                ->where('cancelled', '=', 0)
                ->whereDate('jvdate', '>=', $dateFrom)
                ->whereDate('jvdate', '<=', $dateTo)
                ->get();

            //Body
            $jvBody = tJvDvBody::select('jvnumber', 'credit', 'debit')
                ->whereIn('brcode', $disbrcode)
                ->where('acctcode', '=', '700 190')
                ->get();
            foreach ($jvHead as $head) {
                foreach ($jvBody as $body) {
                    if ($head->jvnumber == $body->jvnumber) {
                        $refno = "JV#" . trim($head->jvnumber);
                        $refdate = date("Y-m-d", strtotime($head->dvdate));
                        $particulars = trim($head->particulars);
                        $debit = floatval($body->debit);
                        $credit = floatval($body->credit);

                        $disarray[] = [
                            "refno" => $refno,
                            "refdate" => $refdate,
                            "acctcode" => $row['acctcode'],
                            "acctname" => $row['acctname'],
                            "particulars" => $particulars,
                            "begbalance" => "",
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                }
            }


            //CRJ Entry

            ///Head
            $crjHead = tCrjHead::select('crjnumber', 'datefrom', 'particulars')
                ->where('brcode', '=', $BrCode)
                ->where('cancelled', '=', 0)
                ->where('datefrom', '=', $dateFrom)
                ->where('dateto', '=', $dateTo)
                ->get();

            ///Body
            $crjBody = tCrjBody::select('credit', 'debit', 'crjnumber')
                ->where('brcode', '=', $BrCode)
                ->where('acctcode', '=', $row['acctcode'])
                ->get();
            foreach ($crjHead as $head) {
                foreach ($crjBody as $body) {
                    if ($head->crjnumber == $body->crjnumber) {
                        $refno = "CRJ#" . trim($head->crjnumber);
                        $refdate = date("Y-m-d", strtotime($head->dvdate));
                        $particulars = trim($head->particulars);
                        $debit = floatval($body->debit);
                        $credit = floatval($body->credit);

                        $disarray[] = [
                            "refno" => $refno,
                            "refdate" => $refdate,
                            "acctcode" => $row['acctcode'],
                            "acctname" => $row['acctname'],
                            "particulars" => $particulars,
                            "begbalance" => "",
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                    $endval = 'yes';
                }
            }


            //SJ Entry

            //Head
            $sjHead = tSjHead::select('sjnumber', 'datefrom', 'particulars')
                ->where('brcode', '=', $BrCode)
                ->where('cancelled', '=', 0)
                ->where('datefrom', '=', $dateFrom)
                ->where('dateto', '=', $dateTo)
                ->get();
            //Body
            $sjBody = tSjBody::select('credit', 'debit', 'sjnumber')
                ->where('brcode', '=', $BrCode)
                ->where('acctcode', '=', $row['acctcode'])
                ->get();

            foreach ($sjHead as $head) {
                foreach ($sjBody as $body) {
                    if ($head->sjnumber == $body->sjnumber) {
                        $refno = "SJ#" . trim($head->sjnumber);
                        $refdate = date("Y-m-d", strtotime($head->dvdate));
                        $particulars = trim($head->particulars);
                        $debit = floatval($body->debit);
                        $credit = floatval($body->credit);

                        $disarray[] = [
                            "refno" => $refno,
                            "refdate" => $refdate,
                            "acctcode" => $row['acctcode'],
                            "acctname" => $row['acctname'],
                            "particulars" => $particulars,
                            "begbalance" => "",
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                }
                $endval = 'yes';
            }

            ///CRB

            if ($BrCode == '011') {
                $disbrcode = ['001', '011'];
            } else {
                $disbrcode = $BrCode;
            }
            ///checkData
            $checkData = DVCheckData::select('bank', 'checkdate', 'checknumber', 'checkamount', 'accountnumber')
                ->where('brcode', '=', $disbrcode)
                ->whereBetween(DB::raw('CAST(checkdate AS DATE)'), [$dateFrom, $dateTo])
                ->get();

            ///checkBook
            $checkBook = CheckBook::select('AcctNum', 'AcctCode')
                ->where('BrCode', '=', $disbrcode)
                ->get();
            foreach ($checkData as $data) {
                foreach ($checkBook as $book) {

                    if ($data->accountnumber == $book->AcctNum) {
                        $refno = "CHK#" . trim($data->checknumber);
                        $refdate = date("Y-m-d", strtotime($data->checkdate));
                        $particulars = trim($data->bank);
                        $debit = 0;
                        $credit = floatval($data->checkamount);
                        // $crbdebit += $credit;
                        $disarray[] = [
                            "refno" => $refno,
                            "refdate" => $refdate,
                            "acctcode" => $row['acctcode'],
                            "acctname" => $row['acctname'],
                            "particulars" => $particulars,
                            "begbalance" => "",
                            "debit" => $debit,
                            "credit" => $credit
                        ];
                    }
                }
                $endval = 'yes';
            }

            if ($endval == 'yes') {
                $disarray[] = [
                    "refno" => "",
                    "refdate" => "",
                    "acctcode" => $row['acctcode'],
                    "acctname" => $row['acctname'],
                    "particulars" => "ENDING BALANCE",
                    "begbalance" => "",
                    "debit" => "",
                    "credit" => ""
                ];
            }

            // return response()->json($disarray);

            $header = (object) [
                'branch_location' => trim($branch->BrLoc),
                'branch_address' => trim($branch->BrAddress),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ];

            $pdf = Pdf::loadView(
                'Finance.PrintingForms.GeneralLedgerTransaction.statement-of-income',
                ['header' => $header, 'body' => $disarray]
            )->setPaper('legal', 'landscape');

            return $pdf->stream('statement-of-income_' . $cutoffdate . ".pdf");
        }

        return response()->json([$disarray, '']);
    }
}
