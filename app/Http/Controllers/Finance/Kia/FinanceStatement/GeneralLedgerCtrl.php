<?php

namespace App\Http\Controllers\Finance\Kia\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVHead;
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
use App\Services\Finance\Kia\Period;
use App\Services\Finance\Kia\PeriodGridConfig;
use App\Services\Finance\Kia\PeriodGridService;
use App\Services\Finance\Kia\PeriodLockedException;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeneralLedgerCtrl extends Controller
{
    // Head-office branch code: getBranch() treats this as "list every KIA branch
    // the employee has access to" rather than one specific branch.
    private const HEAD_OFFICE_BRCODE = '001';

    public function __construct(private readonly PeriodGridService $grid) {}

    public function getChart(Request $request)
    {
        $request->validate([
            "brcode"        => "required",
            "cutoffdate"    => "required",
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
                return response()->json(['success' => false, 'message' => 'Record already posted!']);
            }

            $glData = [];
            $coaAccounts = LBCoa::select(DB::RAW('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'),)
                ->orderBy('acctcode')
                ->distinct()
                ->get();

            // Existing GL accounts for this branch/period, fetched once (avoids per-account count()).
            $existing = TFINGeneralLedger::where('brcode', '=', $request->brcode)
                ->whereDate('cutoffdate', '=', $cutoffdate)
                ->pluck('acctcode')
                ->map(fn($c) => trim($c))
                ->flip();

            foreach ($coaAccounts as $row) {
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

            $glRows = TFINGeneralLedger::select('tfin_gl.uid', 'lbCoa.acctcode', 'lbCoa.acctname', 'particulars', 'debit', 'credit')
                ->leftJoin('lbCoA', 'tfin_gl.acctcode', 'lbCoA.acctcode')
                ->whereDate('cutoffdate', $cutoffdate)
                ->where('tfin_gl.brcode', '=', $request->brcode)
                ->orderBy('uid')
                ->get();

            if (count($glRows) > 0) {
                foreach ($glRows as $row) {
                    $acctname = str_replace("'", "`", $row->acctname);
                    $particulars = trim($row->particulars);
                    $acctname = $this->appendParticulars($acctname, $particulars);

                    array_push($glData, ['uid' => trim($row->uid), 'acctcode' => trim($row->acctcode), 'acctname' => $acctname, 'particulars' => $particulars, 'debit' => number_format((float) $row->debit, 2, '.', ''), 'credit' => number_format((float) $row->credit, 2, '.', '')]);
                }
            }

            return response()->json(['message' => 'Chart data updated successfully', 'data' => $glData], 200);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function updateChart(Request $request)
    {
        $request->validate([
            'brcode'    => 'required',
            'type'      => 'required',
            'row'       => 'required'
        ]);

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
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required|date",
            "accountCode" => "required",
        ]);

        $period = Period::fromInput($request->cutoffdate);

        try {
            $this->grid->assertOpen($request->brcode, $period);

            TFINGeneralLedger::create([
                'brcode' => $request->brcode,
                'acctcode' => $request->accountCode,
                'particulars' => $request->particulars ?? '',
                'debit' => round(floatval($request->debit), 2),
                'credit' => round(floatval($request->credit), 2),
                'cutoffdate' => $period->start(),
                'remarks' => $request->userId . ' | ' . Carbon::today()->format('m-d-Y'),
            ]);

            return response()->json(['success' => true, 'message' => 'Added new chart successfully!']);
        } catch (PeriodLockedException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 400);
        }
    }
    /**
     * Post a branch + cutoff month: rolls next month's staged trial balance
     * (tfin_gl_temp) into the ledger, purges zero-value rows, and flips
     * tfin_gltrans.posted so the period is locked from further chart edits.
     *
     * Runs as one linear procedure inside a single transaction — earlier
     * revisions returned after the first applicable step, which meant
     * `posted` could never actually be set. Each step here is idempotent,
     * so re-posting an already-posted month is safe (it just does nothing).
     */
    public function post(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required|date",
        ]);

        $brcode = $request->brcode;
        $period = Period::fromInput($request->cutoffdate);
        $previousYear = $period->previous()->year();

        // Guard: the prior month must already be posted before this one can be.
        // Periods before 2017 predate KIA's ledger history and are exempt.
        if (
            $previousYear > 2016
            && !$this->grid->isPosted($brcode, $period->previous())
            && TFINGLTrans::where('brcode', '=', $brcode)->exists()
        ) {
            return response()->json(['success' => false, 'message' => 'Not Posted']);
        }

        $currentGl = TFINGLTrans::select('posted')
            ->where('brcode', '=', $brcode)
            ->whereDate('cutoffdate', '=', $period->start())
            ->first();

        if (!$currentGl) {
            return response()->json(['success' => false, 'message' => 'GL record not found for this period.']);
        }

        if (intval($currentGl->posted) > 0) {
            return response()->json(['success' => false, 'message' => 'Record already posted!']);
        }

        // Guard: budget must be filled in before a month can post.
        $budgetTotal = TFINBudget::whereDate('cutoffdate', '=', $period->start())
            ->where('brcode', '=', $brcode)
            ->sum('amount');

        if (floatval($budgetTotal) <= 0) {
            return response()->json(['success' => false, 'message' => 'Budget Entry report empty!']);
        }

        $summary = [
            'next_month_rows_cleared'       => 0,
            'rows_rolled'                   => 0,
            'zero_budget_rows_purged'       => 0,
            'zero_balance_gl_rows_purged'   => 0,
            'temp_rows_cleared'             => 0,
            'posted'                        => false,
        ];

        try {
            DB::connection('tfinance')->transaction(function () use ($brcode, $period, &$summary) {
                $cutoffdate = $period->start();
                $nextcutoffdate = $period->next()->start();

                // Re-post cleanup: drop any next-month GL rows left from a prior run.
                $summary['next_month_rows_cleared'] = TFINGeneralLedger::where('brcode', '=', $brcode)
                    ->where('cutoffdate', '=', $nextcutoffdate)
                    ->delete();

                // Roll next month's staged trial balance into the ledger as its opening entries.
                $tempRows = TFINTemp::where('brcode', '=', $brcode)
                    ->whereDate('cutoffdate', '=', $nextcutoffdate)
                    ->orderBy('uid')
                    ->get();

                foreach ($tempRows as $row) {
                    TFINGeneralLedger::create([
                        'brcode'      => trim($row->brcode),
                        'acctcode'    => trim($row->acctcode),
                        'particulars' => trim($row->particulars),
                        'debit'       => floatval($row->debit),
                        'credit'      => floatval($row->credit),
                        // Every $row here was fetched via whereDate('cutoffdate', $nextcutoffdate),
                        // so it's already known — no need to re-parse the row's raw datetime string
                        // (the sqlsrv driver returns e.g. 'Sep  1 2026 12:00:00:AM', which
                        // strtotime() fails on, silently producing 1970-01-01).
                        'cutoffdate'  => $nextcutoffdate,
                        'remarks'     => trim($row->remarks),
                    ]);
                }
            }, 'Ledger successfully added!');
        } else {
            return response()->json(['message' => 'Trial Balance report empty!']);
        }

        // Delete zero-amount budget entries
        if (TFINBudget::where('brcode', '=', $request->brcode)
            ->where('amount', '=', 0)
            ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
            ->exists()
        ) {
            return $this->commitOrFail(function () use ($request, $cutoffdate) {
                TFINBudget::where('brcode', '=', $request->brcode)
                    ->where('amount', '=', 0)
                    ->where(DB::raw('CAST(cutoffdate AS date)'), '=', $cutoffdate)
                    ->delete();

                // Purge zero-balance GL entries for the month being posted.
                $summary['zero_balance_gl_rows_purged'] = TFINGeneralLedger::where('brcode', '=', $brcode)
                    ->where('debit', '=', 0)
                    ->where('credit', '=', 0)
                    ->where('cutoffdate', '=', $cutoffdate)
                    ->delete();

                // Lock the month.
                $summary['posted'] = TFINGLTrans::where('brcode', '=', $brcode)
                    ->where('posted', '=', 0)
                    ->where('cutoffdate', '=', $cutoffdate)
                    ->update(['posted' => 1]) > 0;

                // The staged trial balance for this month has now been rolled forward; clear it.
                $summary['temp_rows_cleared'] = TFINTemp::where('brcode', '=', $brcode)
                    ->whereDate('cutoffdate', '=', $cutoffdate)
                    ->delete();
            });
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => $summary['posted'] ? 'Month posted successfully!' : 'Nothing to post for this period.',
            'summary' => $summary,
        ]);
    }

    /**
     * Reverses post(): reopens the period and blanks the `remarks` on the rows it
     * rolled forward into next month (`remarks` doubles as viewAnnual()'s
     * soft-delete flag, so this is what drops them back out of the annual report).
     *
     * Zero-value rows post() purged are not restored — re-run EXTRACT to reseed
     * them at zero.
     */
    public function unpost(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "cutoffdate" => "required|date",
        ]);

        $brcode = $request->brcode;
        $period = Period::fromInput($request->cutoffdate);

        if (!$this->grid->isPosted($brcode, $period)) {
            return response()->json(['success' => false, 'message' => 'Period is not posted.']);
        }

        try {
            DB::connection('tfinance')->transaction(function () use ($brcode, $period) {
                TFINGLTrans::where('brcode', '=', $brcode)
                    ->whereDate('cutoffdate', '=', $period->start())
                    ->update(['posted' => 0]);

                TFINGeneralLedger::where('brcode', '=', $brcode)
                    ->where('cutoffdate', '=', $period->next()->start())
                    ->update(['remarks' => '']);
            });
        } catch (QueryException $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Period unposted. Zero-value rows purged by posting are not restored — re-run EXTRACT to reseed them.',
        ]);
    }

    public function printGLTrans(Request $request)
    {
        $filterAcctcode = $request->account_code;
        $final_array = [];
        $cutoffdate = date('Y-m-d', strtotime($request->date_from));
        $cutoffdate2 = Carbon::parse($request->date_to)->startOfMonth()->toDateString();

        // Chart of Accounts
        // CONVERT to varchar (style 23 = ISO 'yyyy-mm-dd') server-side — this app's
        // dblib/FreeTDS driver re-stringifies a native date/datetime value as
        // 'Sep  1 2026 12:00:00:AM' regardless of the column's SQL type, so a bare
        // CAST(refdate AS date) isn't enough. Converting to text server-side means
        // there's nothing temporal left for the driver to reformat.
        $ledgerData = TFINGLTrans::select('*', DB::raw('CONVERT(varchar, refdate, 23) as refdate_cast'))
            ->where('brcode', $request->brcode)
            ->whereBetween('cutoffdate', [$request->date_from, $request->date_to])
            ->when($filterAcctcode, function ($query) use ($filterAcctcode) {
                $query->where('acctcode', $filterAcctcode);
            })
            ->orderBy($filterAcctcode ? 'uid' : 'acctcode')
            ->get();

        // Account names for every row, fetched once (avoids one query per ledger line).
        $acctNames = LBCoa::select(DB::raw('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'))
            ->pluck('acctname', 'acctcode');

        $prevAcctcode = "";
        $balance = 0;
        $groupIndex = 1;
        $pageCounter = 1;
        $pageBreak = 1.5;

        foreach ($ledgerData as $row) {
            $acctcode = trim($row['acctcode']);
            $acctname = $acctNames[$acctcode] ?? '';
            // Not substr($row['refdate'], 0, 10) — the sqlsrv driver returns datetime
            // columns as 'Sep  1 2026 12:00:00:AM', which that would mangle to 'Sep  1 202'.
            $refdate = $row['refdate_cast'];
            $debit = $row['debit'];
            $credit = $row['credit'];
            $begDebit = $row['bbdr'];
            $begCredit = $row['bbcr'];

            if ($acctcode != $prevAcctcode && $prevAcctcode != "") {
                $pageBreak = $groupIndex % 15;

                if ($pageBreak == 0) {
                    $pageCounter++;
                }

                $groupIndex++;
            }

            if ($acctcode != $prevAcctcode) {
                $balance = $this->normalBalance($acctcode, $begDebit, $begCredit);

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
                    'divisible' => $pageBreak,
                    'cnter' => $pageCounter ?? '',
                    'balance' => $balance,
                    'dateFrom' => $request->date_from,
                    'dateTo' => $request->date_to,
                ];
            }

            $balance += $this->normalBalance($acctcode, $debit, $credit);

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
                'divisible' => $pageBreak,
                'cnter' => $pageCounter ?? '',
                'balance' => $balance,
                'dateFrom' => $request->date_from,
                'dateTo' => $request->date_to,
            ];

            $prevAcctcode = $acctcode;
        }


        $header['cut_off_date'] = 'Period: ' . $cutoffdate . ' - ' . $cutoffdate2;
        $header['branch_details'] = $this->grid->branchDetails($request->brcode);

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

        // CRJ / SJ — no KIA reference data source exists for these document types.
        if ($refno == "CRJ" || $refno == "SJ") {
            $final_array[] = $this->refRow($acctcode, $acctname, "", "", "*** No data ***", 0, 0);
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
                    $credit = round(floatval($row['checkamount']), 2);

                    $final_array[] = $this->refRow($acctcode, $acctname, $checkNumber, $checkDate, trim($row["payee"]), 0, $credit);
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

            $final_array = array_merge($final_array, $this->buildRefRows($result, $acctcode, $acctname, 'dvnumber', 'dvdate'));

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

            $final_array = array_merge($final_array, $this->buildRefRows($results2, $acctcode, $acctname, 'dvnumber', 'dvdate'));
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

            $final_array = array_merge($final_array, $this->buildRefRows($result, $acctcode, $acctname, 'jvnumber', 'bookdate'));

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

            $final_array = array_merge($final_array, $this->buildRefRows($results2, $acctcode, $acctname, 'jvnumber', 'bookdate'));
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
        $body = json_decode($request->input('data'), true);
        if (empty($body)) {
            return response()->json(['message' => 'No data found...']);
        }

        $cutoffdate = date('Y-m-d', strtotime($body[0]['dateFrom']));
        $cutoffdate2 = date('Y-m-d', strtotime($body[0]['dateTo']));
        $header['cut_off_date'] = 'Period: ' . $cutoffdate . ' to ' . $cutoffdate2;
        $header['branch_details'] = $this->grid->branchDetails($body[0]['brcode']);
        $header['title'] = 'GENERAL LEDGER TRANSACTION';

        // Return PDF file for download
        return $this->streamPdf('Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-transaction-html-download', [
            'header' => $header,
            'body' => $body,
            'download' => 'true'
        ], 'general-ledger-transaction.pdf');
    }

    public function jvDvPrint(Request $request)
    {
        // Data Row
        $rowData = json_decode($request->input('rowdata'), true);
        $brcode = $request->brcode;
        $refno = $request->refno;
        $refdoc = $request->refdoc;
        $dvnumber = $refno;
        $branch = LBBranch::where('brcode', $brcode)
            ->first();
        $branchLoc = $branch['BrLoc'];
        $address = $branch['BrAddress'];

        if ($refdoc == 'VRB') {
            $pdfFile = $brcode . "_dv_" . $refdoc . ".pdf";

            // For this DV
            // Must not be posted
            $isPosted = 'yes';
            $dvhead = DVHead::where('brcode', $brcode)
                ->where('dvnumber', $dvnumber)
                ->first();

            if ($dvhead) {
                $postedFlag = intval($dvhead['posted']);
                if ($postedFlag == 0) {
                    $isPosted = 'no';
                }
            }

            if ($isPosted != 'yes') {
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
            $dvdate = '';
            $duedate = '';
            $company = '';
            $header = [];

            $printedAt = date("F j, Y - h:i:s A");

            $dvDetails = DVHead::where('dvnumber', $dvnumber)
                ->where('brcode', $brcode)
                ->first();

            if ($dvDetails) {
                $dvTransmittal = (is_null($dvDetails['dvtransmital']));
                if ($dvTransmittal != "") {
                    $dvTransmittal = 'TRANSMIT TO: ' . $dvTransmittal;
                    $transmittalParts = explode("-", $dvTransmittal);
                    if (isset($transmittalParts['1'])) {
                        $dvTransmittal = "TRANSMIT TO: " . trim($transmittalParts['1']);
                    }
                }

                $payee = trim($dvDetails['payee']);
                $payeeBracketPos = stripos($payee, "[");

                if ($payeeBracketPos > 0) {
                    $payee = substr($payee, 0, $payeeBracketPos);
                }

                $terms = trim($dvDetails['terms']);
                $dvdate = $dvDetails['dvdate'];
                $duedate = is_null($dvDetails['duedate']) ? date("m/d/Y", strtotime("1/1/1900")) : date("d-M Y", strtotime($dvDetails['duedate']));
                $dvYear = date("Y", strtotime($dvdate));
                $dueYear = date("Y", strtotime($duedate));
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

                $dvdate = intval($dvYear) <= 1970 ? "" : date("F d\, Y", strtotime($dvdate));
                $duedate = intval($dueYear) <= 1970 ? "" : date("F d\, Y", strtotime($duedate));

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

                    // Update
                    $array = (array) [
                        'dateprinted' => $printedAt
                    ];

                    DVHead::where('dvnumber', $dvnumber)
                        ->where('brcode', $brcode)
                        ->update($array);

                    $dateprinted = $printedAt;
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

            // Company fallback when $branchLoc doesn't split into "COMPANY - LOCATION"
            // below: source it from the branch's own record instead of assuming Gardens.
            $company = trim($branch['Company'] ?? '');

            if (substr($branchLoc, 0, 18) == "ETERNAL PARK GROUP") {
                $company = 'ETERNAL GARDENS';
            } else {
                $locParts = explode("-", $branchLoc);

                if (isset($locParts['1'])) {
                    $branchLoc = trim($locParts['1']);
                    $company = trim($locParts['0']);

                    $header['brloc'] = $branchLoc;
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
            $header['branch_details'] = $this->grid->branchDetails($brcode);

            $header['cut_off_date'] = 'Cut-off Date: ' . date('Y-m-d', strtotime($request->refdate));

            return $this->streamPdf(
                'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-disbursement-voucher',
                [
                    'header' => $header,
                    'data' => $rowData,
                    'details' => $dvDetails,
                    'various' => $various,
                ],
                $pdfFile
            );
        }

        if ($refdoc == 'JV') {

            $jvnumber = $refno;
            $pdfFile = $brcode . "_dv_" . $refdoc . ".pdf";

            // For this JV
            $jvdvhead = tJvDvHead::where('jvnumber', $jvnumber)
                ->where('brcode', $brcode)
                ->first();

            if (empty($dvDetails)) {
                return response()->json(['success' => false, 'message' => 'No data exist!']);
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
                return response()->json(['success' => false, 'message' => 'No data exist!']);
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


            $pdfFile = 'JV_' . $brcode . '_' . $jvnumber . '.pdf';
            $locParts = explode("-", $branchLoc);

            if (isset($locParts['1'])) {
                $branchLoc = trim($locParts['1']);
                $company = trim($locParts['0']);

                $header['brloc'] = $branchLoc;
            }

            $header['branch_details'] = $this->grid->branchDetails($brcode);
            $header['address'] = $address;
            $header['cut_off_date'] = 'Cut-off Date: ' . $jvdate;
            $header['title'] = 'JOURNAL VOUCHER';

            return $this->streamPdf(
                'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-journal-voucher',
                [
                    'header' => $header,
                    'data' => $rowData,
                    'body' => $jvdvbody,
                ],
                $pdfFile
            );
        }
    }

    public function printBal($brcode, $fromDate)
    {
        $period = Period::fromInput($fromDate);
        $config = PeriodGridConfig::ledger();

        $header = [
            'cut_off_date' => 'Cut-off Date: ' . $period->start(),
            'branch_details' => $this->grid->branchDetails($brcode),
            'title' => $config->title,
        ];

        return $this->streamPdf(
            $config->view,
            ['header' => $header, 'body' => $this->grid->bucketedRows($config, $brcode, $period)],
            $config->filePrefix . '_' . $period->start() . '.pdf'
        );
    }

    public function viewAnnual(Request $request)
    {
        $request->validate([
            "brcode" => "required",
            "yearFrom" => "required|integer",
        ]);

        $brcode = $request->brcode;
        $year = $request->yearFrom;
        $dateFrom = date('Y-m-d', strtotime($year . '-01-01'));
        $dateTo = date('Y-m-d', strtotime($year . '-12-31'));
        $grouped = [];

        // Months this branch has posted, in one query rather than one per month.
        // The whereBetween CAST is a server-side comparison, so it's unaffected by
        // driver string formatting. The pluck below reads the value back into PHP,
        // so it must CONVERT to varchar (style 23 = ISO 'yyyy-mm-dd') — this app's
        // dblib/FreeTDS driver re-stringifies a native date/datetime value as
        // 'Sep  1 2026 12:00:00:AM' regardless of SQL type, which Carbon::parse()
        // cannot read; a bare CAST(... AS date) doesn't avoid that reformatting.
        $postedMonths = TFINGLTrans::where('brcode', $brcode)
            ->where('posted', 1)
            ->whereBetween(DB::raw('CAST(cutoffdate AS date)'), [$dateFrom, $dateTo])
            ->pluck(DB::raw('CONVERT(varchar, cutoffdate, 23) as cutoffdate_cast'))
            ->map(fn($d) => (int) Carbon::parse($d)->format('n'))
            ->flip();

        $unposted = '';
        for ($month = 1; $month <= 12; $month++) {
            if (!$postedMonths->has($month)) {
                $unposted .= ' > ' . Carbon::create((int) $year, $month, 1)->format('F') . ' ';
            }
        }

        if ($unposted) {
            $unposted = 'Unposted Month(s)' . $unposted;
        }

        $ledgerSums = TFINGeneralLedger::join('lbCoA', 'tfin_gl.acctcode', 'lbCoA.acctcode')
            ->select('tfin_gl.acctcode', 'lbCoA.acctname', DB::raw('SUM(debit) as dr'), DB::raw('SUM (credit) as cr'))
            ->where('tfin_gl.brcode', $brcode)
            ->where(function ($q) {
                $q->where('debit', '!=', 0)
                    ->orWhere('credit', '!=', 0);
            })
            ->whereBetween(DB::raw('cast(cutoffdate as date)'), [$dateFrom, $dateTo])
            // `remarks` is blanked by unpost() to soft-delete a rolled-forward row from
            // this report; NULL means "never touched by that", not "excluded", so it
            // must be treated the same as a non-empty value (NULL <> '' is UNKNOWN in
            // SQL Server and would otherwise drop these rows silently).
            ->where(function ($query) {
                $query->whereNull('tfin_gl.remarks')
                    ->orWhere('tfin_gl.remarks', '<>', '');
            })
            ->groupBy('tfin_gl.acctcode', 'lbCoA.acctname')
            ->get();

        if (!$ledgerSums->isEmpty()) {
            foreach ($ledgerSums as $row) {
                $acctcode = trim($row->acctcode);
                $subcode = floatval(substr($acctcode, 0, 4));
                $acctname = trim($row->acctname);
                $debit = floatval($row->dr);
                $credit = floatval($row->cr);

                $bucket = $this->grid->subcodeBucket($subcode);
                if ($bucket !== null) {
                    $grouped[$bucket][] = ['acctcode' => $acctcode, 'acctname' => $acctname, 'debit' => $debit, 'credit' => $credit];
                }
            }
        }

        $header['dateFrom'] = 'Date From: ' . $dateFrom;
        $header['dateTo'] = 'Date To: ' . $dateTo;
        $header['unposted'] = $unposted;
        $header['branch_details'] = $this->grid->branchDetails($brcode);
        $header['title'] = 'ANNUAL GENERAL LEDGER';
        $header['cut_off_date'] = 'Cut-off Date: ' . $dateFrom . ' to ' . $dateTo;

        return $this->streamPdf(
            'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.annual-general-ledger',
            ['header' => $header, 'body' => $grouped],
            'annual-general-ledger-year_' . $request->yearFrom . ".pdf"
        );
    }
    public function getBranch($brcode, $empid)
    {
        if ($brcode == self::HEAD_OFFICE_BRCODE) {
            // KIA only — without this join/filter, a head-office user would see every
            // company's branches here, not just KIA's.
            $branch = HoAcct::select(DB::RAW('RTRIM(tHoAcct.brcode) as brcode'), 'tHoAcct.brname as brloc')
                ->join('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
                ->where('tHoAcct.empid', $empid)
                ->where('PIS.dbo.LBBranch.Company', 'KIA')
                ->orderBy('tHoAcct.brname', 'asc')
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

    // Standard GL-reference row shape used throughout openGLTransRef.
    private function refRow($acctcode, $acctname, $refno, $refdate, $particulars, $debit, $credit): array
    {
        return [
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'refno' => $refno,
            'refdate' => $refdate,
            'particulars' => $particulars,
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    // Builds refRows from a DV/JV result set; $refAttr/$dateAttr name the source columns.
    private function buildRefRows($rows, $acctcode, $acctname, string $refAttr, string $dateAttr): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[] = $this->refRow(
                $acctcode,
                $acctname,
                trim($row->$refAttr),
                substr($row->$dateAttr, 0, 10),
                trim($row->particulars),
                round(floatval($row->debit), 2),
                round(floatval($row->credit), 2)
            );
        }
        return $out;
    }

    // Signed delta per account's normal balance side (used in printGLTrans running balances).
    // Accounts 100-199 or >=500 are debit-normal ($a - $b); all others are credit-normal ($b - $a).
    private function normalBalance(string $acctcode, float $a, float $b): float
    {
        $prefix = (int) explode(' ', $acctcode)[0];
        return ($prefix >= 100 && $prefix <= 199 || $prefix >= 500) ? $a - $b : $b - $a;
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

    // Streams an A4 portrait PDF from a Blade view.
    private function streamPdf(string $view, array $payload, string $filename)
    {
        return Pdf::loadView($view, $payload)->setPaper('A4', 'portrait')->stream($filename);
    }
}
