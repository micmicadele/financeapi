<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\AccountsPayable\VoucherEditGuard;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Helpers\ProjectLedgerCtrl;
use App\Http\Controllers\Helpers\UtilitiesController;
use App\Http\Controllers\Treasury\AccountsPayable\DV\DVHelperCtrl;
use App\Models\Finance\Gardens\AccountsPayable\CancelledCheck;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Finance\Gardens\AccountsPayable\TagCheck;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RFVController extends Controller
{
    private LibrariesCtrl $libraries;
    private $dateToday;

    private $projectHelper;
    private $dateHelper;
    private $dvHelper;
    private $rfvHelper;

    protected $require_project_codes = [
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

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->projectHelper = new ProjectLedgerCtrl();
        $this->dateToday = date('Y-m-d');
        $this->dateHelper = new DateHelperCtrl();
        $this->dvHelper = new DVHelperCtrl();
        $this->rfvHelper = new RFVHelperCtrl();
    }

    public function searchRFV($empid, $rfvnum)
    {
        $hoacct = HoAcct::where('empid', $empid)->pluck('brcode')->toArray();

        return RFVHead::select('rfvnum', 'brcode', 'rfvdate', 'vatable', 'recipient', 'rrfnum', 'posted', 'cancelled')
            ->where('rfvnum', $rfvnum)
            ->whereIn('brcode', $hoacct)
            ->orderBy('rfvdate', 'desc')
            ->get()
            ->map(function ($item) {
                $item->rfvdate = Carbon::parse($item->rfvdate)->format('Y-m-d');
                return $item;
            });
    }

    public function latestRFV($brcode)
    {
        $maxRfvNum = RFVHead::where('brcode', $brcode)->max('rfvnum');
        return $maxRfvNum ? $maxRfvNum + 1 : '';
    }

    public function getBankDetials($brCode)
    {
        $bankDetails = CheckBook::where('brcode', $brCode)
            ->distinct()
            ->orderBy('BankName')
            ->pluck('BankName')
            ->toArray();

        return $bankDetails;
    }

    public function save(Request $request)
    {
        $request->validate([
            'brcode' => 'required|string',
            'rfvdate' => 'required|date',
            "rfvamount" => "nullable|numeric|min:0",
            'chknumber' => 'required|string',
            'chkdate' => 'required|date',
            'total' => 'required|numeric',
            'bankname' => 'required|string',
            'preparedby' => 'required|string',
            'checkedby' => 'required|string',
            'approvedby' => 'required|string',
            // 'auditedby' => 'required|string',
            'Accounts' => 'required|array|min:1',
            'Accounts.*.acctcode' => 'required|string',
            'Accounts.*.acctname' => 'required|string',
        ]);


        $brcode = $request->brcode;
        $date = $request->rfvdate;
        $chknumber = $request->chknumber;
        $chkdate = $request->chkdate;
        $total = $request->total;
        $chkbookcode = $request->chkbookcode;
        $chkbookname = $request->chkbookname;
        $bankname = $request->bankname;
        $cvnumber = $request->cvnumber;
        $tin = $request->tin;
        $vat = $request->vat;
        $vatable = $request->vatable;
        $payto = $request->payto;
        $preparedby = $request->preparedby;
        $preparedpos = $request->preparedbypos;
        $checkedby = $request->checkedby;
        $checkedpos = $request->checkedbypos;
        $approvedby = $request->approvedby;
        $approvedpos = $request->approvedbypos;
        $auditedby = $request->auditedby;
        $auditedpos = $request->auditedbypos;
        $totaldebit = $request->totaldebit;
        $totalcredit = $request->totalcredit;
        $description = $request->description;
        $particular = $request->particular;
        $Accounts = $request->Accounts;

        if (!$Accounts) {
            return response()->json(['message' => 'No account code entry found! Data will not be save.'], 422);
        }

        $construction_amount = 0;

        foreach ($Accounts as $acc) {
            if (
                in_array($acc['acctcode'], $this->require_project_codes)

            ) {

                $construction_amount += $acc['debit'] > 0 ? ($acc['debit'] * -1) : $acc['credit'];

                if (!$request->project_code) {
                    return response()->json([
                        'message' => 'Construction entry found! Please indicate project code.'
                    ], 422);
                }
            }
        }

        $maxRfvNum = RFVHead::where('brcode', $brcode)->max('rfvnum');
        $now = Carbon::now()->format('m/d/Y H:i:s');
        $addedby = "{$request->empid} - ($now)";
        $remarks = "$request->rfvdate - ($now)";
        $rfvnum = $maxRfvNum ? intval($maxRfvNum) + 1 : 1;

        ///Issue on Saving IARS_021
        DB::connection('tfinance')->beginTransaction();
        try {
            $chknumber = $this->checkChkNumber($brcode, $bankname, $chknumber);
            $this->updateCheckBook($brcode, $bankname, $chknumber);

            $rfvHead = [
                'rfvnum' => $rfvnum,
                'rfvdate' => $date,
                'rfvamount' => $request->rfvamount,
                'recipient' => $payto,
                'particular' => $particular,
                'brcode' => $brcode,
                'posted' => 0,
                'cancelled' => 0,
                'printed' => 0,
                'chkdate' => $chkdate,
                'chknumber' => $chknumber,
                'cvnumber' => $cvnumber,
                'idnum' => $tin,
                'remarks' => $remarks ?? '',
                'preparedby' => $preparedby,
                'preparedpos' => $preparedpos,
                'addedby' => $addedby,
                'checkedby' => $checkedby,
                'checkedpos' => $checkedpos,
                'auditedby' => $auditedby,
                'auditedpos' => $auditedpos,
                'approvedby' => $approvedby,
                'approvedpos' => $approvedpos,
                'bankname' => $bankname,
                'totalDebit' => $totaldebit,
                'totalCredit' => $totalcredit,
                'vatable' => $vatable,
                'project_code' => $request->project_code,
            ];

            RFVHead::create($rfvHead);

            $rfvAmt = $request->rfvamount;

            foreach ($Accounts as $acc) {
                $rfvBody = [
                    'rfvnum' => $rfvnum,
                    'acctcode' => $acc['acctcode'],
                    'acctname' => $acc['acctname'],
                    'paidto' => $acc['paidto'],
                    'tin' => $tin ?? null,
                    'details' => $acc['particulars'],
                    'gross' => $acc['gross'] ?? 0,
                    'debit' => $acc['debit'] ?? 0,
                    'credit' => $acc['credit'] ?? 0,
                    'brcode' => $brcode,
                    'remarks' => "{$brcode} ($now)",
                    'atc_code' => $acc['atc_code'] ?? null,
                ];

                if (trim($acc['acctname']) === 'REVOLVING FUND') {
                    $rfvAmt += (float) $acc['credit'];
                }

                RFVBody::create($rfvBody);
            }

            if ($request->rfvamount <= 0) {
                RFVHead::where('brcode', $brcode)
                    ->where('rfvnum', $rfvnum)
                    ->update([
                        'rfvamount' => $rfvAmt
                    ]);
            }

            //add to ledger of buildtrack
            if ($request->project_code) {
                $this->projectHelper->projectLedgerEntry((object) [
                    'brcode' => $brcode,
                    'project_code' => $request->project_code,
                    'reference_number' => $rfvnum,
                    'reference_date' => $date,
                    'reference_doc' => 'RFV',
                    'amount' => $construction_amount,
                ]);
            }


            if (in_array($brcode, ['002', '011'])) {
                if ($request->mybrcode == $brcode) {
                    RFVHead::where('brcode', $brcode)
                        ->where('rfvnum', $rfvnum)
                        ->update([
                            'posted' => 1,
                            'printed' => 1
                        ]);
                }
            }

            $this->updateTagCheck($brcode, $bankname, $chknumber, $rfvnum, $date);

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'RFV saved successfully!', 'rfvnum' => $rfvnum]);
        } catch (QueryException $e) {

            DB::connection('tfinance')->rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    private function editableRfvQuery(Request $request)
    {
        $request->validate([
            'rfvnum' => 'required|max:20',
            'brcode' => 'required|string|max:10',
            'selectedBranchCode' => 'nullable|string|max:10',
        ]);
        $selectedBranchCode = trim($request->input('selectedBranchCode') ?? '');
        $hasSelectedBranch = $selectedBranchCode !== '' && $selectedBranchCode !== 'undefined';
        // The frontend supplies the session branch as brcode for normal editing.
        $branchCode = $hasSelectedBranch ? $selectedBranchCode : trim($request->brcode);
        $request->merge(['brcode' => $branchCode]);

        return RFVHead::where('rfvnum', $request->rfvnum)
            ->where('brcode', $branchCode)->where('cancelled', 0)
            ->when(!VoucherEditGuard::canEditPosted($request), function ($query) {
                $query->where('posted', 0);
            });
    }

    public function fetchRowData(Request $request)
    {
        $query = $this->editableRfvQuery($request);
        $rfvnum = $request->rfvnum;
        $brCode = $request->brcode;
        $rfvDate = Carbon::parse($request->rfvdate)->format('Y-m-d');

        $RFVDetails = $query->selectRaw("
        rfvnum,
        CONVERT(varchar, rfvdate, 23) as rfvdate,
        rfvamount,
        recipient as payto,
        particular,
        brcode,
        posted,
        cancelled,
        printed ,
        CONVERT(varchar, chkdate, 23) as chkdate,
        chknumber,
        cvnumber,
        rrfnum ,
        datefrom,
        dateto,
        remarks as description,
        refno,
        recid,
        idnum,
        jvnum,
        addedby,
        editedby,
        encoded_from,
        postedby,
        preparedby,
        preparedpos,
        checkedby,
        checkedpos,
        auditedby,
        auditedpos,
        approvedby,
        approvedpos,
        rrfpreparedby,
        rrfpreparedpos,
        rrfcheckedby,
        rrfcheckedpos,
        rrfnotedby,
        rrfnotedpos,
        bankname,
        project_code,
        CAST(vatable AS INT) as vatable
    ")
            ->where('rfvnum', $rfvnum)
            ->whereDate('rfvdate', $rfvDate)
            ->where('brcode', $brCode)
            ->first();
        if (!$RFVDetails) {
            return response()->json(['message' => 'RFV not found or not available for editing'], 400);
        }
        $bankName = $RFVDetails->bankname;

        $checkBookCode = CheckBook::where('BankName', $bankName)
            ->distinct()
            ->pluck('BrCode')
            ->first();

        $checkBookName = $this->libraries->getBranchDetails(trim($checkBookCode));

        // Attach body separately
        $rfvBody = RFVBody::where('rfvnum', $rfvnum)
            ->where('brcode', $brCode)
            ->get();

        if ($RFVDetails) {
            $RFVDetails->vatable = (int) $RFVDetails->vatable;
            $RFVDetails->Accounts = $rfvBody;
            $RFVDetails->chkbookcode = $checkBookCode;
            $RFVDetails->chkbookname = $checkBookName->BrLoc ?? $brCode;
        }

        return response()->json($RFVDetails);
    }

    public function replenish($brcode)
    {
        $final_array = [];
        // Example usage in a query
        $checks = TagCheck::where('TagId', 0)
            ->where('Cancelled', 0)
            ->where('BrCode', $brcode)
            ->whereDate('Remarks', '<=', date('Y-m-d'))
            ->orderBy('BankName')
            ->get();

        $final_array['checks'] = $checks;

        // if (count($checks) > 0) {

        //     $signatories = RFVHead::where('brcode', $brcode)
        //         ->orderByDesc('refno')
        //         ->first();

        //     // if ($signatories) {
        //     //     $prepared = trim($signatories->rrfpreparedby);
        //     //     $checked = trim($signatories->rrfcheckedby);
        //     //     $noted = trim($signatories->rrfnotedby);
        //     //     $preparedpos = trim($signatories->rrfpreparedpos);
        //     //     $checkedpos = trim($signatories->rrfcheckedpos);
        //     //     $notedpos = trim($signatories->rrfnotedpos);
        //     // }

        //     // $maxRrfNum = RFVHead::where('brcode', $brcode)->max('rrfnum');

        //     // if (is_null($maxRrfNum)) {
        //     //     $NewRrfNum = 1;
        //     // } else {
        //     //     $NewRrfNum = intval($maxRrfNum) + 1;
        //     // }


        // }

        $rfv = RFVHead::select('rfvnum', 'rfvdate', 'vatable', 'chknumber')
            ->where('brcode', $brcode)
            ->where('posted', 1)
            ->where('cancelled', 0)
            ->where(function ($query) {
                $query->whereNull('rrfnum')
                    ->orWhere('rrfnum', 0);
            })
            ->orderBy('rfvnum')
            ->get();

        $final_array['rfv'] = $rfv;
        // if (count($checks) == 0) {
        //     return response()->json([
        //         'message' => 'No Data Found!'
        //     ]);
        // }
        return $final_array;
    }

    public function fetchAccountDetails(Request $request)
    {
        $rfvnum = $request->rfvnum;
        $brcode = $request->brcode;

        $jvHead = JvHead::where('rfvnum', $rfvnum)
            ->where('brcode', $brcode)
            ->where('cancelled', 0)
            ->where('posted', 1)
            ->first();

        $total = null;
        $rfvdate = null;
        $paidto = null;
        $descrip = null;
        $jvnum = 0;

        if (!$jvHead) {

            $rfvHead = RFVHead::where('rfvnum', $rfvnum)
                ->where('brcode', $brcode)
                ->first();

            $total = trim($rfvHead->rfvamount);
            $rfvdate = trim($rfvHead->rfvdate);
            $paidto = trim($rfvHead->recipient);
            $descrip = trim($rfvHead->particular);
        } else {

            $total = trim($jvHead->amount);
            $rfvdate = trim($jvHead->jvdate);
            $paidto = trim($jvHead->recipient);
            $descrip = trim($jvHead->particular);
            $jvnum = !empty($jvHead->jvnum) ? trim($jvHead->jvnum) : 0;
        }


        $jvbody = JvBody::where('jvnum', $jvnum)
            ->where('brcode', $brcode)
            ->get();
        if ($jvbody->isEmpty()) {
            $rfvbody = RFVBody::where('rfvnum', $rfvnum)
                ->where('brcode', $brcode)
                ->get();

            if ($rfvbody->isEmpty()) {
                return response()->json(['message' => 'Nothing to display.'], 404);
            }

            $body = $rfvbody;
        } else {
            $body = $jvbody;
        }



        return [
            'rfvnum' => $rfvnum,
            'jvnum' => $jvnum,
            'total' => (float) $total,
            'rfvdate' => $rfvdate,
            'paidto' => $paidto,
            'descrip' => $descrip,
            'body' => $body,
        ];
    }

    public function handleRFV(Request $request)
    {
        set_time_limit(0);

        $type = $request->type;
        $brcode = $request->brcode;
        $rfvNums = $request->selectedRFV;

        if (empty($rfvNums)) {
            return response()->json(['message' => 'No data to be posted!'], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            $maxrrf = RFVHead::where('brcode', $brcode)
                ->lockForUpdate()
                ->max('rrfnum') + 1;

            $finalDate = now()->format('mdYHis');

            $generatedRRF = [];

            foreach ($rfvNums as $rfv) {

                $rfvnum = $rfv['rfvnum'];

                $rfvHead = RFVHead::where('rfvnum', $rfvnum)
                    ->where('brcode', $brcode)
                    ->first();

                if (empty($rfvHead?->chknumber)) {
                    throw new \Exception("RFV number {$rfvnum} doesn't have a check.");
                }

                // validation
                $acctCount = RFVBody::where('rfvnum', $rfvnum)
                    ->where('brcode', $brcode)
                    ->count();

                if ($acctCount == 2) {
                    $hasAcct01213 = RFVBody::where('rfvnum', $rfvnum)
                        ->where('acctcode', '01213')
                        ->where('brcode', $brcode)
                        ->exists();

                    if ($hasAcct01213) {
                        $hasJV = JVHead::where('rfvnum', $rfvnum)
                            ->where('brcode', $brcode)
                            ->where('cancelled', 0)
                            ->exists();

                        if (!$hasJV) {
                            throw new \Exception("Create JV for RFV number {$rfvnum} first.");
                        }
                    }
                }

                $updateData = [
                    'printed' => 1,
                    'datefrom' => '1900-01-01 00:00:00.000',
                    'dateto' => '1900-01-01 00:00:00.000',
                    'refno' => $finalDate,
                    'rrfpreparedby' => $request->preparedby,
                    'rrfpreparedpos' => $request->preparedbypos,
                    'rrfcheckedby' => $request->checkedby,
                    'rrfcheckedpos' => $request->checkedbypos,
                    'rrfnotedby' => $request->notedby,
                    'rrfnotedpos' => $request->notedbypos,
                ];

                if ($type === 'POST') {
                    $updateData['posted'] = 1;
                    $updateData['rrfnum'] = $maxrrf;

                    JVHead::where('rfvnum', $rfvnum)
                        ->where('brcode', $brcode)
                        ->where('cancelled', 0)
                        ->update([
                            'posted' => 1,
                            'printed' => 1,
                        ]);
                }

                RFVHead::where('rfvnum', $rfvnum)
                    ->where('brcode', $brcode)
                    ->update($updateData);
            }

            $generatedRRF[] = [
                'rrfNum' => $maxrrf,
                'refno' => $finalDate
            ];

            DB::connection('tfinance')->commit();

            return response()->json($generatedRRF);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();

            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function updateRFV(Request $request)
    {
        $editableRfvQuery = $this->editableRfvQuery($request);
        ///Validate
        $request->validate([
            "rfvnum" => "required|max:20",
            "rfvdate" => "required|date",
            "rfvamount" => "nullable|numeric|min:0",
            "payto" => "required|string|max:255",
            "particular" => "nullable|string|max:255",
            "brcode" => "required|string|max:10",
            "chkdate" => "nullable|date",
            "chknumber" => "nullable|string|max:50",
            "cvnumber" => "nullable|string|max:50",
            "idnum" => "nullable|string|max:50",
            "remarks" => "nullable|string|max:255",
            "preparedby" => "required|string|max:100",
            "checkedby" => "nullable|string|max:100",
            "auditedby" => "nullable|string|max:100",
            "approvedby" => "nullable|string|max:100",
            "bankname" => "nullable|string|max:150",
            "vatable" => "nullable|numeric|min:0",
        ]);
        if ($request->totaldebit != $request->totalcredit) {
            return response()->json([
                'message' => 'Total debit and credit not equal'
            ], 400);
        }
        $now = Carbon::now()->format('m/d/Y H:i:s');
        $editBy = "{$request->userid} - ({$now})";
        $total = $request->totaldebit ?? $request->totalcredit;
        $remarks = "$request->rfvdate - ($now)";
        $chknumber = $request->chknumber;
        ///Remove existing body
        DB::connection('tfinance')->beginTransaction();
        try {
            $existingRfv = $editableRfvQuery->lockForUpdate()->first();

            if (!$existingRfv) {
                DB::connection('tfinance')->rollBack();
                return response()->json(['message' => 'RFV not found or not available for editing'], 404);
            }

            $construction_amount = 0;

            foreach ($request->Accounts as $acc) {
                if (
                    in_array($acc['acctcode'], $this->require_project_codes)

                ) {

                    $construction_amount += $acc['debit'] > 0 ? ($acc['debit'] * -1) : $acc['credit'];

                    if (!$request->project_code) {
                        return response()->json([
                            'message' => 'Construction entry found! Please indicate project code.'
                        ], 422);
                    }
                }
            }

            $chknumber = $this->checkChkNumber(
                $request->brcode,
                $request->bankname,
                $chknumber,
                $request->rfvnum
            );

            $this->updateCheckBook($request->brcode, $request->bankname, $chknumber);

            $rfvHead = (array) [
                'rfvnum' => $request->rfvnum,
                'rfvdate' => $request->rfvdate,
                'rfvamount' => $request->rfvamount,
                'recipient' => $request->payto ?? '',
                'particular' => $request->particular ?? '',
                'brcode' => $request->brcode,
                'chkdate' => $request->chkdate,
                'chknumber' => $chknumber,
                'cvnumber' => $request->cvnumber,
                'idnum' => $request->tin,
                'remarks' => $remarks ?? '',
                'preparedby' => $request->preparedby,
                'preparedpos' => $request->preparedpos,
                'checkedby' => $request->checkedby,
                'checkedpos' => $request->checkedbypos,
                'auditedby' => $request->auditedby,
                'auditedpos' => $request->auditedbypos,
                'approvedby' => $request->approvedby,
                'approvedpos' => $request->approvedbypos,
                'bankname' => $request->bankname,
                'vatable' => $request->vatable,
                'editedby' => $editBy,
                'project_code' => $request->project_code,
            ];

            // Restore posting only for RFVs explicitly unposted for editing.
            // This commits together with the edited header and detail rows.
            if ((int) $existingRfv->repost_after_edit === 1) {
                $rfvHead['posted'] = 1;
                $rfvHead['repost_after_edit'] = 0;
            }

            RFVHead::where('rfvnum', $request->rfvnum)
                ->where('brcode', $request->brcode)
                ->update($rfvHead);

            // Remove existing RFVBody records
            RFVBody::where('rfvnum', $request->rfvnum)
                ->where('brcode', $request->brcode)
                ->delete();

            $rfvAmt = 0;

            foreach ($request->Accounts as $account) {
                RFVBody::create([
                    'rfvnum' => $request->rfvnum,
                    'acctcode' => $account['acctcode'],
                    'acctname' => $account['acctname'],
                    'paidto' => $account['paidto'] ?? null,
                    'gross' => $account['gross'] ?? 0,
                    'debit' => $account['debit'] ?? 0,
                    'credit' => $account['credit'] ?? 0,
                    'remarks' => "{$request->brcode} ($now)",
                    'atc_code' => $account['atc_code'] ?? '',
                    'brcode' => $request->brcode,
                    'tin' => $request->tin ?? null,
                    'details' => $account['particulars'] ?? (isset($account['details']) ? $account['details'] : ''),
                ]);


                if ($acc['acctname'] === 'REVOLVING FUND') {
                    $rfvAmt += $account['credit'];
                }
            }



            if ($request->rfvamount <= 0) {
                RFVHead::where('brcode', $request->brcode)
                    ->where('rfvnum', $request->rfvnum)
                    ->update([
                        'rfvamount' => $rfvAmt
                    ]);
            }


            //add to ledger of buildtrack
            if ($request->project_code) {
                $this->projectHelper->projectLedgerEntry((object) [
                    'brcode' => $request->brcode,
                    'project_code' => $request->project_code,
                    'reference_number' => $request->rfvnum,
                    'reference_date' => $request->rfvdate,
                    'reference_doc' => 'RFV',
                    'amount' => $construction_amount,
                ]);
            }

            $this->updateTagCheck(
                $request->brcode,
                $request->bankname,
                $chknumber,
                $request->rfvnum,
                $now
            );

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'RFV updated successfully!']);
        } catch (\Throwable $th) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    public function getCheckNumber(Request $request)
    {
        $bank = trim($request->bankName);
        $brCode = trim($request->brCode);

        DB::connection('tfinance')->beginTransaction();

        try {

            $exists = CheckBook::where('BankName', $bank)
                ->whereNotIn('ChkStat', ['D'])
                ->where('BrCode', $brCode)
                ->where('Status', 0)
                ->exists();

            if (!$exists) {
                DB::connection('tfinance')->rollBack();
                return response()->json([
                    'error' => 'Series of Check Number are all used.'
                ]);
            }

            $record = CheckBook::where('BankName', $bank)
                ->where('BrCode', $brCode)
                ->where('Status', 0)
                ->whereNotIn('ChkStat', ['D'])
                ->where(function ($q) {
                    $q->whereNull('LastChkNum')
                        ->orWhereColumn('LastChkNum', '<', 'ChkNumTo');
                })
                ->orderBy('ChkNumFr')
                ->lockForUpdate()
                ->first();

            if (!$record) {
                DB::connection('tfinance')->rollBack();

                return response()->json([
                    'error' => 'Series of Check Number are all used.'
                ]);
            }

            $record->update([
                'ChkStat' => 'C'
            ]);

            $checkNum = null;
            $LastChk = $record->LastChkNum;
            $chkFr = $record->ChkNumFr;
            $chkTo = $record->ChkNumTo;
            $length = strlen((string) $chkTo);

            if (empty($LastChk)) {
                $checkNum = $chkFr;
            } else {
                if ((int) $LastChk < (int) $chkTo) {
                    $val = (int) $LastChk + 1;
                    $checkNum = str_pad($val, $length, '0', STR_PAD_LEFT);
                }
                // elseif ((int) $LastChk == (int) $chkTo) {

                //     $currentChk2 = CheckBook::where('BankName', $bank)
                //         ->whereNotIn('ChkStat', ['D'])
                //         ->where('BrCode', $brCode)
                //         ->where('Status', 0)
                //         ->min('ChkNumFr');

                //     if (!$currentChk2) {
                //         DB::connection('tfinance')->rollBack();
                //         return response()->json([
                //             'error' => 'Series of Check Number are all used.'
                //         ]);
                //     }

                //     $checkNum = $currentChk2;
                // }
            }

            /// Last Check From RFV
            $lastUsed = RFVHead::where('bankname', $bank)
                ->where('brcode', $brCode)
                ->where('cancelled', 0)
                ->whereBetween('chknumber', [$chkFr, $chkTo])
                ->whereRaw("chknumber NOT LIKE '%[^0-9]%'")
                ->max('chknumber');

            if ($checkNum > $chkTo && $lastUsed < $chkTo) {
                $nextCheck = (int) $lastUsed + 1;
                $checkNum = str_pad($nextCheck, $length, '0', STR_PAD_LEFT);
            }
            if ((int) $lastUsed === (int) $chkTo) {
                return response()->json([
                    'error' => 'Series of Check Number are all used.'
                ]);
            }
            ///check cancelled Checks
            $isCancelled = CancelledCheck::where('BankName', $bank)
                ->where('BrCode', $brCode)
                ->where('ChkNum', $checkNum)
                ->exists();

            if ($isCancelled) {
                $nextCheck = (int) $checkNum + 1;
                $checkNum = str_pad($nextCheck, $length, '0', STR_PAD_LEFT);
            }
            DB::connection('tfinance')->commit();

            return response()->json([
                'bankName' => $bank,
                'checkNum' => $checkNum,
            ]);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getCheckOptions(Request $request)
    {
        $bankName = $request->bankName;
        $brCode = $request->brcode;
        $type = strtoupper($request->type);

        $query = TagCheck::select('ChkNum')
            ->where('BankName', $bankName)
            ->where('BrCode', $brCode)
            ->where('Cancelled', 0);

        if ($type === 'RELEASE') {
            $query->where('TagId', 1)->where('releasetag', 0);
        } elseif ($type === 'CANCEL') {
            // no extra filters
        } elseif ($type === 'PRINT') {
            $query->where('TagId', 0);
        }

        return $query->distinct()->orderBy('ChkNum')->pluck('ChkNum')->toArray();
    }

    public function cancelCheck(Request $request)
    {

        $dateNow = now()->format('Y-m-d');
        $bankName = $request->bankName;
        $checkNumber = $request->checkNumber;
        $brcode = $request->brcode;
        $empid = $request->empid;

        DB::connection('tfinance')->beginTransaction();
        try {
            CancelledCheck::create([
                'BankName' => $bankName,
                'ChkNum' => $checkNumber,
                'CancelDate' => $dateNow,
                'BrCode' => $brcode,
                'CancelledBy' => $empid,
            ]);

            $tagCheck = TagCheck::where('BankName', $bankName)
                ->where('ChkNum', $checkNumber)
                ->where('BrCode', $brcode);

            $tagCheck->update(['Cancelled' => 1]);
            $rfvNum = $tagCheck->value('rfvNum');

            $rfvDetails = RFVHead::select('rfvnum', 'rfvdate', 'brcode')
                ->where('rfvnum', $rfvNum)
                ->where('brcode', $brcode)
                ->where('chknumber', $checkNumber)
                ->first();
            if ($rfvNum) {
                RFVHead::where('rfvnum', $rfvNum)
                    ->where('BrCode', $brcode)
                    ->update([
                        'chknumber' => '',
                        'bankname' => '',
                        'posted' => 0,
                    ]);
                JVHead::where('rfvnum', $rfvNum)
                    ->where('BrCode', $brcode)
                    ->update(['posted' => 0]);
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => "Succesfully Canceled checknumber $checkNumber", 'rfvDetails' => $rfvDetails]);
        } catch (QueryException $e) {
            DB::connection('tfinance')->rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }
    public function releaseCheck(Request $request)
    {

        $dateNow = now()->format('Y-m-d');
        $bankName = $request->bankName;
        $checkNumber = $request->checkNumber;
        $brcode = $request->brcode;
        $empid = $request->empid;

        // $checkPath = CheckBook::select('ChckPath')
        //     ->where('BankName', $bankName)
        //     ->where('BrCode', $brcode)
        //     ->value('ChckPath');

        // $checkNumbers = TagCheck::select('ChkNum')
        //     ->where('BankName', $bankName)
        //     ->where('TagId', 0)
        //     ->where('Cancelled', 0)
        //     ->where('BrCode', $brcode)
        //     ->orderBy('ChkNum')
        //     ->pluck('ChkNum');

        ///Update
        TagCheck::where('ChkNum', $checkNumber)
            ->where('BrCode', $brcode)
            ->where('BankName', $bankName)
            ->update([
                'releasetag' => 1,
                'releasedate' => $dateNow,
            ]);
        RFVHead::where('chknumber', $checkNumber)
            ->where('brcode', $brcode)
            ->update([
                'posted' => 1,
            ]);

        return response()->json([
            'message' => "Check #{$checkNumber} released successfully.",
        ], 200);
    }
    public function printCheck(Request $request)
    {
        $util = new UtilitiesController();
        $dateNow = now()->format('Y-m-d');
        $bankName = $request->bankName;
        $checkNumber = $request->checkNumber;
        $brcode = $request->brcode;
        $empid = $request->empid;
        $PayTo = '';
        $amount = null;
        $datetoday = null;
        $misc = null;

        $jv = RFVHead::from('trfvhead as a')
            ->leftJoin('tjvhead as b', function ($join) {
                $join->on('a.rfvnum', '=', 'b.rfvnum')
                    ->on('a.brcode', '=', 'b.brcode');
            })
            ->selectRaw('COUNT(b.jvnum) as bilang, b.jvnum')
            ->where('a.chknumber', $checkNumber)
            ->where('a.BrCode', $brcode)
            ->where('a.bankname', $bankName)
            ->where('b.cancelled', 0)
            ->groupBy('b.jvnum')
            ->first();

        $jvnum = $jv->jvnum ?? null;
        $count = $jv->bilang ?? 0;

        $rfv = RfvHead::where('chknumber', $checkNumber)
            ->where('bankname', $bankName)
            ->select('rfvamount', 'recipient', 'chkdate', 'rfvnum', 'brcode')
            ->first();

        if (empty($rfv)) {
            return response()->json(['message' => 'No record found.']);
        }


        $PayTo = str_replace('enyesign1', 'Ñ', trim($rfv->recipient));
        $amount = round($rfv->rfvamount, 2);
        $str_amount = strtoupper($util->convertNumberToCurrency($amount));

        $rfvAmount = RFVBody::selectRaw('SUM(credit) as rfvamount')
            ->where('acctname', 'REVOLVING FUND')
            ->where('brcode', $rfv->brcode)
            ->where('rfvnum', $rfv->rfvnum)
            ->value('rfvamount');

        if ($rfvAmount) {
            $amount = round($rfvAmount, 2);
            $str_amount = strtoupper($util->convertNumberToCurrency($amount));
        }

        $datetoday = Carbon::parse($rfv->chkdate);
        $misc = trim($rfv->rfvnum) . ":$checkNumber";

        $pos1 = stripos($PayTo, "[", 0);
        if ($pos1 > 0) {
            $PayTo = substr($PayTo, 0, $pos1);
        }

        ///Break Date
        $day = str_pad($datetoday->format('d'), 2, '0', STR_PAD_LEFT);
        $month = str_pad($datetoday->format('m'), 2, '0', STR_PAD_LEFT);
        $year = $datetoday->format('Y');


        DB::connection('tfinance')->beginTransaction();
        try {
            TagCheck::where('ChkNum', $checkNumber)
                ->where('BrCode', $brcode)
                ->where('BankName', $bankName)
                ->update([
                    'TagId' => 1,
                    'TagDate' => date('Y-m-d H:i:s'),
                ]);

            RfvHead::where('chknumber', $checkNumber)
                ->where('brcode', $brcode)
                ->update([
                    'posted' => 1,
                    'postedby' => "$empid ($dateNow)",
                ]);
            if ($count == 1 && $jvnum) {
                JvHead::where('jvnum', $jvnum)
                    ->where('brcode', $brcode)
                    ->update(['posted' => 1]);
            }

            DB::connection('tfinance')->commit();
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            throw $e;
        }
        $print_data = [
            'payee' => $PayTo,
            'amount' => number_format($amount, 2),
            "str_amount" => $str_amount,
            'day1' => substr($day, 0, 1),
            'day2' => substr($day, 1, 1),
            'month1' => substr($month, 0, 1),
            'month2' => substr($month, 1, 1),
            'year1' => substr($year, 0, 1),
            'year2' => substr($year, 1, 1),
            'year3' => substr($year, 2, 1),
            'year4' => substr($year, 3, 1),
            'date' => $datetoday,
            'misc' => $misc,
            'count' => $count,
        ];

        if ($request->filled('data')) {
            $fromRequest = (array) json_decode($request->data, true);
            $print_data = array_merge($print_data, $fromRequest);
        }

        return Pdf::loadView('Treasury.PrintingForms.AccountsPayable.CheckPreparation.CheckPrep', [...$print_data])
            ->setPaper("letter", "portrait")
            ->stream("check-prep.pdf");
    }

    public function newCheck(Request $request)
    {
        $bankName = $request->bankName;
        $checkFrom = $request->checkNumberFrom;
        $checkTo = $request->checkNumberTo;
        $brcode = $request->brcode;
        $date = now()->format('Y-m-d');

        $lastCheckNo = $checkFrom - 1;
        if (strlen($lastCheckNo) < strlen($checkFrom)) {
            $lastCheckNo = str_pad($lastCheckNo, strlen($checkFrom), "0", STR_PAD_LEFT);
        }

        $checkBookData = [
            'ChkNumFr' => $checkFrom,
            'ChkNumTo' => $checkTo,
            'ChkStat' => 'U',
            'LastChkNum' => $lastCheckNo,
            'Remarks' => $date,
        ];

        $hasUnusedChecks = CheckBook::where('BankName', $bankName)
            ->where('BrCode', $brcode)
            ->whereIn('ChkStat', ['C', 'U'])
            ->exists();

        if ($hasUnusedChecks) {
            return response()->json([
                'status' => 'error',
                'message' => 'There are still unused checks under this account!',
            ], 400);
        }

        $hasOverlap = CheckBook::where('BankName', $bankName)
            ->where('BrCode', $brcode)
            ->where(function ($query) use ($checkFrom, $checkTo) {
                $query->whereBetween('ChkNumFr', [$checkFrom, $checkTo])
                    ->orWhereBetween('ChkNumTo', [$checkFrom, $checkTo])
                    ->orWhere(function ($subQuery) use ($checkFrom, $checkTo) {
                        $subQuery->where('ChkNumFr', '<=', $checkFrom)
                            ->where('ChkNumTo', '>=', $checkTo);
                    });
            })
            ->exists();

        if ($hasOverlap) {
            return response()->json([
                'status' => 'error',
                'message' => 'Series of Checks Exist!',
            ], 400);
        }

        CheckBook::where('BankName', $bankName)
            ->where('BrCode', $brcode)
            ->update($checkBookData);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully Saved!',
        ]);
    }
    public function getPayTo()
    {
        $taxPayer = TaxPayers::selectRaw('LTRIM(RTRIM(RegName)) AS RegName, LTRIM(RTRIM(TIN1)) AS TIN1, LTRIM(RTRIM(TIN)) AS TIN, RTRIM(atc_code) as codes')
            ->orderBy('RegName')
            ->get();

        foreach ($taxPayer as &$payto) {
            $codes = explode(',', $payto?->codes);

            //remove empty
            array_filter($codes);

            $payto['atc_codes'] = $codes;
        }

        return $taxPayer;
    }

    public function updateVat(Request $request)
    {
        $rfvNum = $request->input("rfvnum");
        $vatable = $request->input("vatable");
        RFVHead::where('rfvnum', $rfvNum)->update([
            'vatable' => $vatable
        ]);
    }

    public function getSignatories($brcode)
    {
        $signatories = RFVHead::select([
            'preparedby',
            'checkedby',
            'auditedby',
            'approvedby',
            'preparedpos',
            'checkedpos',
            'auditedpos',
            'approvedpos'
        ])
            ->where('brcode', $brcode)
            ->orderByDesc('rfvnum')
            ->first();

        if ($signatories) {
            foreach ($signatories->getAttributes() as $key => $value) {
                $signatories->$key = trim($value ?? '');
            }
        }

        return $signatories;
    }

    public function fetchAllData(Request $request)
    {
        $brCode = $request->input('brCode');
        $dateFrom = $request->input('dateFrom');
        $dateTo = $request->input('dateTo');
        $empid = $request->input('empid');
        $dateNow = Carbon::now();

        $hoacct = HoAcct::where('empid', $empid)->get(['brcode', 'brname']);

        if (empty($brCode) && empty($dateFrom) && empty($dateTo)) {
            return RFVHead::select('rfvnum', 'brcode', 'rfvdate', 'vatable', 'recipient', 'posted', 'rrfnum', 'cancelled')
                ->whereBetween(DB::raw('CAST(rfvdate as date)'), [$dateNow->format('Y-m-01'), $dateNow->format('Y-m-t')])
                ->whereIn('brcode', $hoacct->pluck('brcode'))
                ->orderBy('rfvdate', 'desc')
                ->orderBy('rfvnum', 'desc')
                ->get()
                ->map(function ($item) use ($hoacct) {
                    $item->rfvdate = Carbon::parse(str_replace([":AM", ":PM"], '', $item->rfvdate))->format('Y-m-d');
                    $item->brname = optional($hoacct->firstWhere('brcode', $item->brcode))->brname;
                    return $item;
                });
        }

        $query = RFVHead::select('rfvnum', 'brcode', 'rfvdate', 'recipient', 'posted', 'rrfnum', 'cancelled')
            ->whereIn('brcode', $hoacct->pluck('brcode'));

        if (!empty($brCode)) {
            $query->where('brcode', $brCode);
        }

        if (!empty($dateFrom) && !empty($dateTo)) {
            $query->whereBetween(DB::raw('CAST(rfvdate as date)'), [$dateFrom, $dateTo]);
        } elseif (!empty($dateFrom)) {
            $query->whereDate('rfvdate', $dateFrom);
        } elseif (!empty($dateTo)) {
            $query->whereDate('rfvdate', $dateTo);
        }

        return $query
            ->orderBy('rfvdate', 'desc')
            ->orderBy('rfvnum', 'desc')
            ->get()
            ->map(function ($item) use ($hoacct) {
                $item->rfvdate = Carbon::parse(str_replace([":AM", ":PM"], '', $item->rfvdate))->format('Y-m-d');
                $item->brname = optional($hoacct->firstWhere('brcode', $item->brcode))->brname;
                return $item;
            });
    }

    public function getAccountCode()
    {
        $acctDetails = LBCoa::select('acctcode as cde', 'acctname as nme')
            ->orderBy('acctcode')
            ->get();

        return $acctDetails;
    }

    public function newRFV($brCode)
    {

        $preparedBy = '';
        $checked = '';
        $audited = '';
        $approved = '';
        $preparedpos = '';
        $checkedpos = '';
        $auditedpos = '';
        $approvedpos = '';

        $rfvHead = RFVHead::where('brcode', $brCode)->orderByDesc('rfvnum')->first();
        if ($rfvHead) {
            $preparedBy = trim($rfvHead->preparedby);
            $checked = trim($rfvHead->checkedby);
            $audited = trim($rfvHead->auditedby);
            $approved = trim($rfvHead->approvedby);
            $preparedpos = trim($rfvHead->preparedpos);
            $checkedpos = trim($rfvHead->checkedpos);
            $auditedpos = trim($rfvHead->auditedpos);
            $approvedpos = trim($rfvHead->approvedpos);
        }
        $brLoc = LBBranch::where('BrCode', $brCode)->select('BrLoc')
            ->first();

        //Cash Accounts
        $cashAcct = DB::connection('tfinance')
            ->table('lbCashAccts')
            ->select('AcctCode')
            ->distinct()
            ->get();
        if (empty($cashAcct)) {
            return response()->json(['message' => 'No cash account dode record found!'], 400);
        }

        //Check Details
        $chcekDetails = CheckBook::where('brcode', $brCode)
            ->select('BankName')
            ->distinct()
            ->get();
        return $chcekDetails;
    }

    public function printRRF(Request $request)
    {
        $type = $request->type;
        $rrf_number = $request->rrf_number;
        $refno = $request->refno;
        $branch_code = $request->branch_code;

        $branch_details = $this->libraries->getBranchDetails(trim($branch_code));

        $header = (object) [
            'type' => $type,
            'rrf_number' => $rrf_number,
            'branch_address' => $branch_details?->BrLoc,
            'business_name' => $branch_details?->BusName,
            'refno' => $refno,
            'company' => trim($branch_details?->Company),
        ];

        $rfvcode = "100 100-02-54";
        $vpcode = "200 100";
        $wtax = "200 500-04";
        $advsupplier = "100 500-04";
        $advconstructor = "100 500-06";

        if ($header->company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
            $wtax = "200 400-03";
            $advconstructor = "100 500-05";
        } else if ($header->company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
            $wtax = "200 400-03";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        } else if ($header->company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
            $wtax = "200 400-04";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        } else if ($header->company == "CREMATORY") {
            $rfvcode = "";
            $vpcode = "200 200";
            $wtax = "";
            $advsupplier = "";
            $advconstructor = "";
        }

        $signatory = (object) [
            'rrfpreparedby' => '',
            'rrfpreparedbyposition' => '',
            'rrfcheckedby' => '',
            'rrfcheckedbyposition' => '',
            'rrfnotedby' => '',
            'rrfnotedbyposition' => ''
        ];

        if ($request->refno && $request->rrf_number) {
            $signatory = RFVHead::select('rrfpreparedby', 'rrfcheckedby', 'rrfnotedby')
                ->where('brcode', $branch_code)
                ->where('refno', $refno)
                ->first();
        } else {
            $signatory = RFVHead::select('rrfpreparedby', 'rrfcheckedby', 'rrfnotedby')
                ->where('brcode', $branch_code)
                ->where('rrfnum', $rrf_number)
                ->first();
        }

        // $get_all_rfv = RFVHead::where('brcode', $branch_code)
        //     ->where('refno', $refno)
        //     ->get();

        $rfvQuery = RFVHead::selectRaw("
        RTRIM(trfvhead.recipient) as payee,
        RTRIM(trfvhead.particular) as remarks,
        COALESCE(trfvhead.rfvnum,0) as rfvnum,
        COALESCE(trfvhead.jvnum,0) as jvnum,
        trfvhead.rfvamount,
        (
            SELECT COALESCE(SUM(debit),0)
            FROM tRfvBody
            WHERE tRfvBody.acctcode = '$rfvcode'
              AND tRfvBody.debit > 0
              AND tRfvBody.rfvnum = trfvhead.rfvnum
              AND tRfvBody.brcode = '$branch_code'
        ) as debit,
        (
            SELECT COALESCE(SUM(credit),0)
            FROM tRfvBody
            WHERE (tRfvBody.acctcode = '$rfvcode' OR tRfvBody.acctcode = '$vpcode')
              AND tRfvBody.credit > 0
              AND tRfvBody.rfvnum = trfvhead.rfvnum
              AND tRfvBody.brcode = '$branch_code'
        ) as credit
    ")
            ->where('trfvhead.brcode', '=', $branch_code);
        if ($request->refno && $request->rrf_number) {
            $rfvQuery->where('refno', $refno);
        } else {
            $rfvQuery->where('rrfnum', $rrf_number);
        }


        $get_all_rfv = $rfvQuery
            ->orderBy('trfvhead.rfvnum', 'asc')
            ->get();


        $account_codes = [];

        if (count($get_all_rfv) === 0) {
            return response()->json([
                'message' => 'No data found',
            ]);
        }

        $total_rows = 0;

        foreach ($get_all_rfv as &$rfv_head) {

            // update
            RFVBody::where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->where('credit', '>', 0)
                ->whereIn('acctcode', function ($subQuery) use ($branch_code) {
                    $subQuery->select(DB::connection('tfinance')->raw('DISTINCT acctcode'))
                        ->from(DB::connection('tfinance')->getTablePrefix() . 'tCashAccts')
                        ->where('brcode', '=', $branch_code);
                })
                ->update([
                    'acctcode' => $rfvcode,
                    'acctname' => 'REVOLVING FUND',
                ]);


            //SUM DEBIT CREDIT
            $debit_sum = RFVBody::selectRaw("COALESCE(SUM(debit),0) as debit")
                ->where('acctcode', '=', $rfvcode)
                ->where('debit', '>', 0)
                ->where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->first();

            $credit_sum = RFVBody::selectRaw("COALESCE(SUM(credit),0) as credit")
                ->where(function ($subQuery) use ($rfvcode, $vpcode) {
                    $subQuery->where('acctcode', $rfvcode)
                        ->orWhere('acctcode', $vpcode);
                })
                ->where('credit', '>', 0)
                ->where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->first();

            $rfv_head->debit = floatval($debit_sum->debit);
            $rfv_head->credit = floatval($credit_sum->credit);

            if (!empty($credit_sum) && $credit_sum->credit > 0) {
                $rfv_head->rfvamount = floatval($credit_sum->credit);
                RFVHead::where('rfvnum', '=', $rfv_head->rfvnum)
                    ->where('brcode', '=', $branch_code)
                    ->update(['rfvamount' => floatval($credit_sum->credit)]);
            }

            // get accounts
            $table_to_use = 'trfvbody';
            $number_to_use = $rfv_head->rfvnum;
            $column_to_use = 'rfvnum';

            if ($rfv_head->jvnum > 0) {
                $table_to_use = 'tJvBody';
                $number_to_use = $rfv_head->jvnum;
                // $column_to_use = 'jvnum';

                // jv reference
                $rfvAmountFromJV = DB::connection('tfinance')
                    ->table($table_to_use)
                    ->selectRaw("SUM(debit - credit) AS totalamount")
                    ->where('jvnum', '=', $number_to_use)
                    ->where('brcode', '=', $branch_code)
                    ->where(function ($query) use ($wtax, $advsupplier, $advconstructor) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subquery) {
                                $subquery->select('acctcode')
                                    ->from('TFINANCE.dbo.lbcashaccts');
                            })
                            ->where(function ($query) use ($wtax, $advsupplier, $advconstructor) {
                                $query->where('acctcode', '<>', $wtax)
                                    ->orWhere('acctcode', '<>', $advsupplier)
                                    ->orWhere('acctcode', '<>', $advconstructor);
                            });
                    })
                    ->first();

                $rfv_head->rfvamount = $rfvAmountFromJV->totalamount > 0 ? floatval($rfvAmountFromJV->totalamount) : $rfv_head->rfvamount;

                $rfv_head->details = JvBody::selectRaw('acctcode, SUM(debit) + SUM(credit) as total, SUM(credit) as credit, SUM(debit) as debit')
                    ->where('jvnum', $number_to_use) // assuming this is set earlier
                    ->where('brcode', $branch_code)
                    ->where('acctcode', '<>', '02111')
                    ->where(function ($query) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subQuery) {
                                $subQuery->select('acctcode')
                                    ->from('TFINANCE.dbo.lbcashaccts');
                            });
                    })
                    ->whereNotIn('acctcode', function ($subQuery) use ($branch_code) {
                        $subQuery->select('acctcode')
                            ->distinct()
                            ->from('TFINANCE.dbo.tCashAccts')
                            ->where('brcode', '=', $branch_code);
                    })
                    ->groupBy('acctcode')
                    ->get();
            } else {
                $rfv_head->details = RFVBody::selectRaw('acctcode, SUM(debit) + SUM(credit) as total, SUM(credit) as credit, SUM(debit) as debit')
                    ->where('rfvnum', $rfv_head->rfvnum) // assuming this is set earlier
                    ->where('brcode', $branch_code)
                    ->where('acctcode', '<>', '02111')
                    ->where(function ($query) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subQuery) {
                                $subQuery->select('acctcode')
                                    ->from('TFINANCE.dbo.lbcashaccts');
                            });
                    })
                    ->whereNotIn('acctcode', function ($subQuery) use ($branch_code) {
                        $subQuery->select('acctcode')
                            ->distinct()
                            ->from('TFINANCE.dbo.tCashAccts')
                            ->where('brcode', '=', $branch_code);
                    })
                    ->groupBy('acctcode')
                    ->get();
            }

            $query_body = RFVBody::select('acctcode', 'debit', 'credit')
                ->where($column_to_use, '=', $number_to_use)
                ->get()
                ->groupBy('acctcode')
                ->map(function ($group) {
                    $totalDebit = $group->sum('debit');
                    $totalCredit = $group->sum('credit');
                    return [
                        'acctcode' => $group[0]->acctcode,
                        'debit' => $totalDebit,
                        'credit' => $totalCredit,
                        'total' => $totalDebit + $totalCredit,
                    ];
                })
                ->values();


            // $rfv_head->details = RFVBody::selectRaw('acctcode, SUM(debit) + SUM(credit) as total, SUM(credit) as credit, SUM(debit) as debit')
            //     ->where('rfvnum', $rfv_head->rfvnum)
            //     ->where('brcode', $branch_code)
            //     ->where('acctcode', '<>', '02111')
            //     ->where(function ($query) {
            //         $query->where('debit', '<>', 0)
            //             ->orWhereNotIn('acctcode', function ($subQuery) {
            //                 $subQuery->select('acctcode')
            //                     ->from('lbcashaccts');
            //             });
            //     })
            //     ->whereNotIn('acctcode', function ($subQuery) {
            //         $subQuery->select('acctcode')
            //             ->distinct()
            //             ->from('tCashAccts');
            //     })
            //     ->groupBy('acctcode')
            //     ->get();

            $total_rows += count($rfv_head?->details);

            foreach ($rfv_head->details as $codes) {

                $account_codes[$codes->acctcode][] = (object) ['credit' => $codes->credit, 'debit' => $codes->debit];
            }
        }

        $final_arr = [];

        foreach ($account_codes as $key => $codes) {
            $total_debit = 0;
            $total_credit = 0;

            foreach ($codes as $val) {
                $total_credit += $val->credit;
                $total_debit += $val->debit;
            }

            $account = RFVBody::select('acctname')
                ->where('acctcode', $key)
                ->where('brcode', $branch_code)
                ->where('rfvnum', $rfv_head->rfvnum)
                ->first();

            if (empty($account)) {
                $account = CentralCOA::where('eg_group', $header->company == 'EGMPC' ? 'GARDENS' : $header->company)
                    ->where('acctcode', '=', $key)
                    ->select('acctname')
                    ->first();

                if (!empty($account)) {
                    CentralCOA::create([
                        'acctcode' => $key,
                        'acctname' => $account->acctname,
                        'eg_group' => $header->company == 'EGMPC' ? 'GARDENS' : $header->company
                    ]);
                }
            }

            if (empty($account)) {
                $account = CentralCOA::select('acctname')
                    ->where('acctcode', '=', $key)
                    ->where('eg_group', '=', $header->company == 'EGMPC' ? 'GARDENS' : $header->company)
                    ->first();
            }

            $final_arr[] = ['acctcode' => $key, 'acctname' => $account?->acctname ? $account?->acctname : 'NOT DEFINED', 'debit' => $total_debit, 'credit' => $total_credit];
        }

        $fileName = ($total_rows) > 12 ? 'RRF' : 'RRF_OnePager';

        // return $final_arr;
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsPayable.' . $fileName,
            ['header' => $header, 'body' => $get_all_rfv, 'final' => $final_arr, 'signatories' => ($signatory)]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('rrf_print_' . $branch_code . '_' . $rrf_number . ".pdf");
    }
    public function printRFV($rfv_number, $branch_code)
    {
        set_time_limit(0);
        $util = new UtilitiesController();

        if ($branch_code == '' || $rfv_number == '') {
            return response()->json(['message' => 'Please complete form!'], 400);
        }

        $branch_details = $this->libraries->getBranchDetails(trim($branch_code));

        $header = (object) [
            'rfv_number' => $rfv_number,
            'branch_location' => $branch_details?->BrLoc,
            'branch_address' => $branch_details?->BrAddress,
            'business_name' => $branch_details?->BusName,
            'company' => trim($branch_details?->Company),
        ];

        $rfvcode = "100 100-02-54";
        $vpcode = "200 100";
        $wtax = "200 500-04";
        $advsupplier = "100 500-04";
        $advconstructor = "100 500-06";

        if ($header->company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
            $wtax = "200 400-03";
            $advconstructor = "100 500-05";
        } else if ($header->company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
            $wtax = "200 400-03";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        } else if ($header->company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
            $wtax = "200 400-04";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        } else if ($header->company == "CREMATORY") {
            $rfvcode = "";
            $vpcode = "200 200";
            $wtax = "";
            $advsupplier = "";
            $advconstructor = "";
        }

        $signatory = (object) [
            'preparedby' => '',
            'preparedbyposition' => '',
            'checkedby' => '',
            'checkedbyposition' => '',
            'notedbyposition' => '',
            'approvedby' => '',
            'auditedby' => '',
            'auditedbyposition',
        ];

        $signatories = $this->rfvHelper->getSignatories($branch_code, $rfv_number);

        $signatory = (object) [
            'preparedby' => $signatories['preparedBy']['name'] ?? '',
            'preparedbyposition' => $signatories['preparedBy']['position'] ?? '',
            'checkedby' => $signatories['checkedBy']['name'] ?? '',
            'checkedbyposition' => $signatories['checkedBy']['position'] ?? '',
            'approvedby' => $signatories['approvedBy']['name'] ?? '',
            'approvedbyposition' => $signatories['approvedBy']['position'] ?? '',
            'auditedby' => $signatories['auditedBy']['name'] ?? '',
            'auditedbyposition' => $signatories['auditedBy']['position'] ?? '',
            'notedby' => $signatories['notedBy']['name'] ?? '', // if exists
            'notedbyposition' => $signatories['notedBy']['position'] ?? '', // if exists
        ];

        $get_all_rfv = RFVHead::selectRaw("RTRIM(trfvhead.recipient) as payee, RTRIM(trfvhead.particular) as remarks, COALESCE(trfvhead.rfvnum,0) as rfvnum,COALESCE(trfvhead.jvnum,0) as jvnum, trfvhead.rfvamount, (SELECT COALESCE(sum(debit),0) as dr FROM tRfvBody WHERE tRfvBody.acctcode='" . $rfvcode . "' AND tRfvBody.debit > 0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as debit, (SELECT COALESCE(sum(credit),0) as cr FROM tRfvBody WHERE (tRfvBody.acctcode='" . $rfvcode . "' OR tRfvBody.acctcode='" . $vpcode . "') AND tRfvBody.credit>0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as credit, chknumber, FORMAT(rfvdate, 'dd-MMM yyyy') as rfvdate")
            ->where('trfvhead.rfvnum', '=', $rfv_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->orderBy('trfvhead.rfvnum', 'asc')
            ->get();

        //Cash Accounts
        $cashAcct = DB::connection('tfinance')
            ->table('tCashAccts')
            ->select('AcctCode')
            ->distinct()
            ->pluck('AcctCode')
            ->toArray();

        $final_arr = [];

        foreach ($get_all_rfv as &$rfDetails) {
            $rfvNumber = $rfDetails->rfvnum;

            RFVBody::where('rfvnum', $rfvNumber)
                ->where('brcode', $branch_code)
                ->whereIn('acctcode', $cashAcct)
                ->update([
                    'acctcode' => $rfvcode,
                    'acctname' => 'REVOLVING FUND'
                ]);

            $final_arr = RFVBody::select(
                'acctcode',
                'acctname',
                DB::raw('SUM(credit) as credit'),
                DB::raw('SUM(debit) as debit')
            )
                ->where('rfvnum', $rfvNumber)
                ->where('brcode', $branch_code)
                ->groupBy('acctcode', 'acctname')
                ->orderByRaw("CASE WHEN acctcode = ? THEN 1 ELSE 0 END", [$rfvcode])
                ->orderBy('acctcode')
                ->get();

            if ($rfDetails->rfvamount == 0) {

                $rfDetails->rfvamount = (float) optional(
                    $final_arr->firstWhere('acctcode', $rfvcode)
                )->credit ?? 0;
            }

            $amount = $rfDetails->rfvamount;

            $amt = fmod($amount, 1) == 0.0
                ? number_format($amount, 0, '.', ',')
                : number_format($amount, 2, '.', ',');

            $rfDetails->amountStr = strtoupper(
                $util->convertNumberToCurrency($amt)
            );
        }

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsPayable.RFV',
            ['header' => $header, 'body' => $get_all_rfv, 'final' => $final_arr, 'signatories' => ($signatory)]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('rfv_print_' . $branch_code . '_' . $rfv_number . ".pdf");
    }
    public function print2307(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'rfvnum' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }
        $branch_code = $request->brcode;
        $rfv_number = $request->rfvnum;

        $rfv = RFVHead::selectRaw("RTRIM(trfvhead.recipient) as payee, RTRIM(trfvhead.particular) as remarks, COALESCE(trfvhead.rfvnum,0) as rfvnum,COALESCE(trfvhead.jvnum,0) as jvnum, trfvhead.rfvamount, rfvdate,
        lbBranch.company, lbBranch.BusName")
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'trfvhead.brcode')
            ->where('trfvhead.rfvnum', '=', $rfv_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->orderBy('trfvhead.rfvnum', 'asc')
            ->where('trfvhead.cancelled', '=', 0)
            ->first();
        if (empty($rfv)) {
            return response()->json([
                'message' => 'RFV not found.'
            ], 404);
        }

        $signatory = (object) [
            'brcode' => '001',
            'Name' => 'MARVIN C. TIMBOL',
            'TIN' => 'VP - FINANCE / 2020711030000'
        ];

        if ($request->brcode != '001') {
            $signatoryQuery = Employee::select(DB::raw("CONCAT(RTRIM(tEmployee.Fname),' ', LEFT(tEmployee.Mname,1) , '. ', RTRIM(tEmployee.Lname)) as Name"), DB::raw('RTRIM(tEmployee.Positn) as Position'), 'tEmployee.TIN')
                ->leftJoin('lbBranch', 'tEmployee.Division', 'lbBranch.BrLoc')
                ->where('lbBranch.BrCode', '=', $request->brcode)
                ->where('tEmployee.eRem', 'Active')
                ->where('tEmployee.Positn', 'like', '%Manager%')
                ->whereIn('tEmployee.LevelID', [1, 2])
                ->orderBy('tEmployee.EmpID', 'asc')
                ->first();

            if (!empty($signatoryQuery)) {
                $signatory = (object) [
                    'brcode' => $request->brcode,
                    'Name' => strtoupper($signatoryQuery?->Name),
                    'TIN' => strtoupper($signatoryQuery?->Position) . ' / ' . str_pad(intval($signatoryQuery?->TIN), 13, "0", STR_PAD_RIGHT),
                ];
            }
        }

        $rfvDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat(str_replace([":AM", ":PM"], '', $rfv->rfvdate))));

        $quarter = '01';
        $startMonth = date('m', strtotime($rfvDate));

        $date_from = (object) [
            'year' => date('Y', strtotime($rfvDate)),
            'month' => $startMonth,
            'day' => '01',
        ];

        if ($startMonth == '02' || $startMonth == '05' || $startMonth == '08' || $startMonth == '11') {
            $quarter = 2;
        }
        if ($startMonth == '03' || $startMonth == '06' || $startMonth == '09' || $startMonth == '12') {
            $quarter = 3;
        }

        if ($startMonth == '01' || $startMonth == '02' || $startMonth == '03') {
            $date_from->month = "01";
        }
        if ($startMonth == '04' || $startMonth == '05' || $startMonth == '06') {
            $date_from->month = "04";
        }
        if ($startMonth == '07' || $startMonth == '08' || $startMonth == '09') {
            $date_from->month = "07";
        }
        if ($startMonth == '10' || $startMonth == '11' || $startMonth == '12') {
            $date_from->month = "10";
        }

        $endDate = date('Y-m-d', strtotime('+2 months', strtotime($date_from->year . '-' . $date_from->month . '-01')));

        $date_to = (object) [
            'year' => date('Y', strtotime($rfvDate)),
            'month' => date('m', strtotime($endDate)),
            'day' => date('t', strtotime($endDate)),
        ];

        $acct_to_use = trim($rfv->company) != 'EGMPC' ? '200 400-04' : '200 500-04';


        $data = RFVBody::selectRaw("
                    gross,
                    credit,
                    rtrim(tin) as tin,
                    remarks as details,
                    atc_code
                    ")->where('brcode', $branch_code)
            ->where(
                'rfvnum',
                $rfv_number
            )
            ->where('acctcode', $acct_to_use)->get();

        if ($data->isEmpty()) {
            return response()->json(['message' => 'No withholding tax found'], 404);
        }

        $tin = ($data->where('tin', '!=', 'xxx')->first()->tin);

        $details = (array) [
            'dateFrom' => $date_from,
            'dateTo' => $date_to,
            'PayeeTIN' => [
                substr($tin, 0, 3),
                substr($tin, 3, 3),
                substr($tin, 6, 3),
                substr($tin, 9, 5),
            ],
            'PayorTIN' => [
                '',
                '',
                '',
                ''
            ],
            'PayeeDetails' => $this->dvHelper->fetchTaxPayerDetails($tin, $rfv->payee),
            'PayorDetails' => $this->dvHelper->fetchBranchDetails($branch_code),
            'Details' => (array) [],
        ];
        $details['PayorTIN'] = [
            substr($details['PayorDetails']->TIN ?? '', 0, 3),
            substr($details['PayorDetails']->TIN ?? '', 3, 3),
            substr($details['PayorDetails']->TIN ?? '', 6, 3),
            substr($details['PayorDetails']->TIN ?? '', 9, 5),
        ];

        foreach ($data as &$dt) {
            $credit = floatval($dt->credit);
            $gross1 = $gross2 = $gross3 = 0;

            $atc = $dt->atc_code;

            if ($atc == '') {
                $atc = trim($dt->details);
            }

            $getDescription = DB::connection('tfinance')
                ->table('reg_atcs')
                ->selectRaw("RTRIM(description) as description")
                ->where('atc_code', '=', $atc)
                ->where('form_type', '=', '2307')
                ->first();

            if ($quarter == 1) {
                $gross1 = $dt->gross;
            } else if ($quarter == 2) {
                $gross2 = $dt->gross;
            } else if ($quarter == 3) {
                $gross3 = $dt->gross;
            }

            $details['Details'][] = (object) [
                'atc' => $atc,
                'description' => strtoupper(strtolower(trim($getDescription->description ?? ''))),
                'gross1' => $gross1,
                'gross2' => $gross2,
                'gross3' => $gross3,
                'credit' => $credit,
            ];
        }
        $pdf = Pdf::loadView('Finance.Gardens.PrintingForms.AccountsPayable.2307', ['signatory' => $signatory, 'rfvDetails' => $details])->setPaper('a3', 'portrait');
        return $pdf->stream(
            '2307_form_' . $branch_code . '_' . $rfv_number . ".pdf"
        );
    }

    private function getDBName($company)
    {
        switch (strtoupper($company)) {
            case 'CREMATORY':
                return 'CREMATORY';
            case 'MORTUARY':
                return 'Mortuary';
            case 'VENTURES':
                return 'BCGT';
            case 'KIA':
                return 'KIA';
            default:
                return 'TFINANCE';
        }
    }
    private function checkChkNumber($brcode, $bankName, $checkNumber, $ignoreRfvNum = null)
    {
        $originalNumber = trim($checkNumber);
        $currentNumber = $originalNumber;

        $bankName = trim($bankName);
        $brcode = trim($brcode);

        if ($currentNumber === '' || $bankName === '' || $brcode === '') {
            return $currentNumber;
        }

        while (true) {
            $tagQuery = TagCheck::where('BrCode', $brcode)
                ->where('BankName', $bankName)
                ->where('ChkNum', $currentNumber)
                ->where('Cancelled', 0);

            if (!is_null($ignoreRfvNum)) {
                $tagQuery->where('rfvNum', '!=', $ignoreRfvNum);
            }

            $existingTag = $tagQuery->exists();

            $rfvQuery = RFVHead::where('brcode', $brcode)
                ->where('bankname', $bankName)
                ->where('chknumber', $currentNumber)
                ->where('cancelled', 0);

            if (!is_null($ignoreRfvNum)) {
                $rfvQuery->where('rfvnum', '!=', $ignoreRfvNum);
            }

            $existingRfv = $rfvQuery->exists();
            if (!$existingTag && !$existingRfv) {
                return $currentNumber;
            }

            $currentNumber = str_pad(
                ((int) $currentNumber + 1),
                strlen($originalNumber),
                '0',
                STR_PAD_LEFT
            );
        }
    }

    private function updateCheckBook($brcode, $bankName, $checkNumber)
    {
        $checkNumber = trim($checkNumber);
        $bankName = trim($bankName);
        $brcode = trim($brcode);

        if ($checkNumber === '' || $bankName === '' || $brcode === '') {
            return;
        }

        $checkBook = CheckBook::where('BankName', $bankName)
            ->where('ChkNumFr', '<=', $checkNumber)
            ->where('ChkNumTo', '>=', $checkNumber)
            ->where('BrCode', $brcode)
            ->where('Status', 0)
            ->orderBy('ChkNumFr')
            ->first();

        if (!$checkBook) {
            return;
        }

        $lastChkNum = (string) trim(($checkBook->LastChkNum ?? ''));
        $updates = [];

        if ($lastChkNum === '' || $checkNumber > $lastChkNum) {
            $updates['LastChkNum'] = $checkNumber;
        }

        if (trim($checkBook->ChkNumTo) === $checkNumber) {
            $updates['ChkStat'] = 'D';
        } elseif ($checkBook->ChkStat !== 'C') {
            $updates['ChkStat'] = 'C';
        }

        if (!empty($updates)) {
            CheckBook::where('BankName', $bankName)
                ->where('ChkNumFr', '<=', $checkNumber)
                ->where('ChkNumTo', '>=', $checkNumber)
                ->where('BrCode', $brcode)
                ->where('Status', 0)
                ->update($updates);
        }
    }

    private function updateTagCheck($brcode, $bankName, $checkNumber, $rfvNum, $remarks)
    {
        $checkNumber = trim($checkNumber);
        $bankName = trim($bankName);
        $brcode = trim($brcode);

        $activeTags = TagCheck::where('BrCode', $brcode)
            ->where('rfvNum', $rfvNum)
            ->where('Cancelled', 0);

        if ($checkNumber === '' || $bankName === '' || $brcode === '') {
            $activeTags->update(['Cancelled' => 1]);
            return;
        }

        $activeTags
            ->where(function ($query) use ($bankName, $checkNumber) {
                $query->where('BankName', '!=', $bankName)
                    ->orWhere('ChkNum', '!=', $checkNumber);
            })
            ->update(['Cancelled' => 1]);

        $currentTag = TagCheck::where('BrCode', $brcode)
            ->where('rfvNum', $rfvNum)
            ->where('BankName', $bankName)
            ->where('ChkNum', $checkNumber)
            ->first();

        if ($currentTag) {
            TagCheck::where('BrCode', $brcode)
                ->where('rfvNum', $rfvNum)
                ->where('BankName', $bankName)
                ->where('ChkNum', $checkNumber)
                ->update([
                    'Remarks' => $remarks,
                    'Cancelled' => 0,
                ]);

            return;
        }

        TagCheck::create([
            'BrCode' => $brcode,
            'ChkNum' => $checkNumber,
            'rfvNum' => $rfvNum,
            'TagId' => 0,
            'Remarks' => $remarks,
            'BankName' => $bankName,
            'Cancelled' => 0,
        ]);
    }
}
