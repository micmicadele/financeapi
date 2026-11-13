<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\ProjectLedgerCtrl;
use App\Http\Controllers\Helpers\UtilitiesController;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Finance\DVBody;
use App\Models\Finance\DvBodyAdvances;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVDefaultSignatories;
use App\Models\Finance\DvCheck;
use App\Models\Finance\DVPayData;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Finance\DVPayDataBonus;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\HistoryAction;
use App\Models\Finance\InvoiceEntry;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\UsersController;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use DateTime;

class DVController extends Controller
{
    //
    private $projectHelper;
    private $dateToday;
    private $dateHelper;
    private $dvHelper;
    private $auth;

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
        $this->dateToday = date('Y-m-d');
        $this->dateHelper = new DateHelperCtrl();
        $this->projectHelper = new ProjectLedgerCtrl();
        $this->dvHelper = new DVHelperCtrl();
        $this->auth = new UsersController();
    }

    // CANCELLATION OF DV - API
    private $cancelRules = [
        'dvnumber' => 'required',
        'empid' => 'required',
        'brcode' => 'required',
    ];

    private $cancelMessages = [
        'dvnumber.required' => 'DV Number is required.',
        'empid.required' => 'You are not authenticated, please re-login.',
        'brcode.required' => 'Branch Code is required.',
    ];

    public function getAllDV(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()], 422);
        }

        //get user branch access
        $branchAccess = $this->auth->getBranches($request->empid)->getData();

        //map branch code for wherein query
        $branchCodes = array_map(function ($item) {
            return $item->branch_code;
        },  $branchAccess);

        $query = DVHead::select('tDVHead.dvnumber', 'tDVHead.brcode', 'lbBranch.BrLoc', 'tDVHead.dvdate', 'tDVHead.payee', 'tDVHead.particulars', 'tDVHead.posted', 'tDVHead.cancelled', DB::raw('COALESCE(tDVHead.vatable,0) as vatable'), 'tDVHead.is_fundtransfer', 'tDVHead.fundtrans_dvnum', 'tDVHead.fundtrans_brcode')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tDVHead.brcode');

        if (isset($request->brcode) && trim($request->brcode) != '') {
            $query->where('tDVHead.brcode', '=', $request->brcode);
        } else {
            $query->whereIn('tDVHead.brcode', $branchCodes);
        }

        if (!empty($request->fromDate) && !empty($request->toDate)) {

            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));
            $toDate   = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereBetween(DB::raw('CAST(tDVHead.dvdate AS DATE)'), [$fromDate, $toDate]);
        } elseif (!empty($request->fromDate)) {

            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));

            $query->whereDate('tDVHead.dvdate', '=', $fromDate);
        } elseif (!empty($request->toDate)) {

            $toDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereDate('tDVHead.dvdate', '=', $toDate);
        } else {

            $fromDate = date('Y-m-01', strtotime($this->dateToday));

            $query->whereDate('tDVHead.dvdate', '=', $fromDate);
        }

        $data = $query->orderBy('tDVHead.dvnumber', 'desc')
            ->orderBy('lbBranch.BrLoc', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function cancelDV(Request $request)
    {
        $validation = Validator::make($request->all(), $this->cancelRules, $this->cancelMessages);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $cancelRem = $request->empid . '[' . $this->dateToday . ']';
        $dvnumber = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        //check if dv is posted
        $isPosted = DVCheckData::where('brcode', '=', $request->brcode)
            ->where('dvnumber', '=', $dvnumber)
            ->where('checkstatus', '!=', '5')
            ->first();

        if (!empty($isPosted)) {
            return response()->json(['message' => 'DV is not posted or already cancelled.'], 400);
        }

        $dvHead = DVHead::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($dvHead)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        if (date('m', strtotime(str_replace([':AM', ':PM'], '', $dvHead->dvdate))) != date('m', strtotime($this->dateToday))) {
            return response()->json(['message' => 'DV can only be cancelled within the same month.'], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            //cancel contra dv that is not the same as the main dv and not the same branch code
            if ($dvHead->is_fundtransfer && ($dvHead->dvnumber != $dvHead->fundtrans_dvnum && $dvHead->brcode != $dvHead->fundtrans_brcode)) {
                DVHead::where('dvnumber', '=', $dvHead->fundtrans_dvnum)
                    ->where('brcode', '=', $dvHead->fundtrans_brcode)
                    ->update([
                        'cancelled' => 1,
                        'canceldate' => $this->dateToday,
                        'edited' => $cancelRem,
                    ]);
            }

            //check if dv being cancelled is a contra dv and if so, remove the contra dv number and branch code from the main dv
            // $this->checkContraDV($dvHead->dvnumber, $dvHead->brcode);

            DVHead::where('dvnumber', '=', $dvnumber)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    'cancelled' => 1,
                    'canceldate' => $this->dateToday,
                    'edited' => $cancelRem,
                ]);

            //delete check data
            DVCheckData::where('brcode', '=', $request->brcode)
                ->where('dvnumber', '=', $dvnumber)
                ->where('checkstatus', '=', 5)
                ->delete();

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'DV cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    // private function checkContraDV(string $dvnum, string $brcode)
    // {
    //     DVHead::where('dvnumber', $dvnum)
    //         ->where('brcode', $brcode)
    //         ->where('is_fundtransfer', 1)
    //         ->update([
    //             'fundtrans_dvnum' => '',
    //             'is_fundtransfer' => 0,
    //             'fundtrans_brcode' => '',
    //             'fundtrans_account_from' => '',
    //             'fundtrans_account_to' => '',
    //         ]);
    // }

    public function saveDVDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'tin' => 'required',
                'particulars' => 'required',
                'payee' => 'required',
                'terms' => 'required',
                'entries' => 'required|array',
            ],
            [
                'dvnumber.required' => 'DV Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'payee.required' => 'Payee is required.',
                'tin.required' => 'TIN is required.',
                'terms.required' => 'Terms is required.',
                'particulars.required' => 'Particulars is required.',
                'entries.required' => 'Accounting Entries is required.',
                'entries.array' => 'Invalid Accounting Entries format.',
            ]
        );

        $tempDVNumber = $request->dvnumber;

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        if (substr($request->dvnumber, 0, 3) == 'tmp') {
            $request['dvnumber'] = str_pad(intval($this->dvHelper->getDVNumber($request->brcode)), 8, "0", STR_PAD_LEFT);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            //check if credit and debit is equal
            $totalDebit = 0;
            $totalCredit = 0;

            $construction_amount = 0;


            foreach ($request->entries as $detail) {
                if (in_array($detail['acctcode'], $this->require_project_codes)) {

                    $construction_amount += $detail['debit'] > 0 ? ($detail['debit'] * -1) : $detail['credit'];
                    //

                    if (!$request->project_code) {
                        return response()->json([
                            'message' => 'Construction entry found! Please indicate project code.'
                        ], 422);
                    }
                }

                $totalDebit += floatval($detail['debit']);
                $totalCredit += floatval($detail['credit']);
            }

            if (round($totalDebit, 2) != round($totalCredit, 2)) {
                return response()->json(['message' => 'Total Debit and Total Credit must be equal.'], 422);
            }

            //signatories
            DVDefaultSignatories::updateOrCreate(
                ['brcode' => $request->brcode],
                [
                    'preparedby' => $request->preparedby,
                    'checkedby' => $request->checkedby,
                    'auditedby' => $request->auditedby,
                    'recommendapp' => $request->recommendapp,
                    'approvedby' => $request->approvedby,
                ]
            );

            $dvnumber = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

            $isAdvances = 'no';

            //remove all before new entry.
            $this->deleteAllOldDVData($dvnumber, $request->brcode);

            //start process
            $data = $request->except(['dvnumber', 'brcode', 'entries']);

            $data['dvnumber'] = $dvnumber;
            $data['brcode'] = $request->brcode;

            if ($request->is_fundtransfer) {
                //check if trying to transfer the same account
                if ($request->brcode == $request->fundtrans_brcode) {
                    if ($request->fundtrans_account_from == $request->fundtrans_account_to) {
                        return response()->json(['message' => 'You can`t make a transfer to the same account!'], 422);
                    }
                }
            }

            $contra_dv_num = (array) ['brcode' => null, 'dvnumber' => null];

            $dv_head = DVHead::create($data);

            if ($request->is_fundtransfer) {
                if ($request->brcode != $request->fundtrans_brcode) {
                    $contra_dv_num = $this->generateContraDV($request, $dv_head);
                } else if ($request->brcode == $request->fundtrans_brcode) {
                    DVHead::where('brcode', $request->brcode)
                        ->where('dvnumber', $dvnumber)
                        ->update([
                            'fundtrans_dvnum' => $dvnumber,
                            'fundtrans_brcode' => $request->brcode,
                        ]);
                }
            }

            foreach ($request->entries as $detail) {

                if ($detail['acctcode'] === '100 300') {
                    $isAdvances = 'yes';
                }

                DVBody::create((array) $detail + ['dvnumber' => $dvnumber, 'brcode' => $request->brcode]);
            }

            // Mark selected SIDR rows after the DV is saved.
            $this->tagSidrEntriesForDv($request, $dvnumber);

            //check dv detail
            $dvDetail = DVDetail::selectRaw("projectid, brcode, dvnumber, acctcode, acctname, taxpayer, tin, gross, debit, credit, amtpaid, checknumber, details, remarks, atc_code")
                ->where('dvnumber', '=', $tempDVNumber)
                ->where('brcode', '=', $request->brcode)
                ->get();

            $projectID = 0;

            if (count($dvDetail) > 0) {
                //check if with project id
                $projectID = intval($dvDetail[0]?->projectid);

                DVBodyDetail::where('dvnumber', '=', $tempDVNumber)
                    ->where('brcode', '=', $request->brcode)
                    ->delete();

                foreach ($dvDetail as $detail) {

                    //check taxpayer
                    if ($detail?->tin) {
                        $taxpayer = TaxPayers::select('atc_code')
                            ->where('TIN', $detail->tin)
                            ->first();

                        $codes = $taxpayer && $taxpayer->atc_code
                            ? explode(',', $taxpayer->atc_code)
                            : [];

                        if (!in_array($detail->atc_code, $codes)) {
                            $codes[] = $detail->atc_code;

                            $atcCodes = implode(',', $codes);

                            // Update the taxpayer
                            if ($taxpayer) {
                                $taxpayer->update([
                                    'atc_code' => $atcCodes,
                                ]);
                            }
                        }
                    }

                    DVBodyDetail::create([
                        "brcode" => $request->brcode,
                        "dvnumber" => $dvnumber,
                        "acctcode" => $detail?->acctcode,
                        "acctname" => $detail?->acctname,
                        "taxpayer" => $detail?->taxpayer,
                        "tin" => $detail?->tin,
                        "gross" => $detail?->gross,
                        "debit" => $detail?->debit,
                        "credit" => $detail?->credit,
                        "amtpaid" => $detail?->amtpaid,
                        "checknumber" => $detail?->checknumber,
                        "details" => $detail?->details,
                        "atc_code" => $detail?->atc_code,
                    ]);
                }
            }

            if ($projectID == 0) {
                $maxID = DvBodyAdvances::max('projectid');

                DVDetail::where('brcode', '=', $request->brcode)
                    ->where('dvnumber', '=', $tempDVNumber)
                    ->update(['projectid' => $maxID ? $maxID + 1 : 1]);
            }

            //check dv detail
            $dvDetailSpecificAccount = DVDetail::selectRaw("brcode, projectid, projectname, dvnumber, acctcode, acctname, taxpayer, tin, gross, dp, debit, credit, ((dp + debit) - (credit)) as ob, details, remarks, atc_code")
                ->where('dvnumber', '=', $dvnumber)
                ->where('brcode', '=', $request->brcode)
                ->whereNotNull('projectname')
                ->whereIn('acctcode', ['100 500-02', '100 500-04', '100 500-05', '100 500-06', '100 500-07'])
                ->get();

            foreach ($dvDetailSpecificAccount as $detail) {
                DvBodyAdvances::create([
                    'brcode' => $request->brcode,
                    'projectid' => $detail?->projectid,
                    'projectname' => $detail?->projectname,
                    'dvnumber' => $dvnumber,
                    'acctcode' => $detail?->acctcode,
                    'acctname' => $detail?->acctname,
                    'taxpayer' => $detail?->taxpayer,
                    'tin' => $detail?->tin,
                    'gross' => $detail?->gross,
                    'dp' => $detail?->dp,
                    'debit' => $detail?->debit,
                    'credit' => $detail?->credit,
                    'ob' => $detail?->ob,
                    'details' => $detail?->details,
                    'remarks' => $detail?->remarks,
                    'atc_code' => $detail?->atc_code
                ]);
            }

            DVChkVarious::where('dvnumber', '=', $tempDVNumber)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    'dvnumber' => $dvnumber,
                    'brcode' => $request->brcode,
                ]);

            DVDetail::where('dvnumber', '=', $tempDVNumber)
                ->where('brcode', '=', $request->brcode)
                ->delete();

            DVChkVarious::where(DB::raw('LEFT(dvnumber,3)'), '=', 'tmp')
                ->where('brcode', '=', $request->brcode)
                ->delete();

            if ($request->payfrom != '' && $request->payto != '') {
                DVPayData::where('brcode', '=', $request->brcode)
                    ->where('payfrom', '=', $request->payfrom)
                    ->where('payto', '=', $request->payto)
                    ->update([
                        'dvnumber' => $dvnumber,
                        'extracted' => 1
                    ]);
            }

            if (!$request->rrfnumber && !$request->rpcfnumber) {
                //add to ledger of buildtrack
                if ($request->project_code) {
                    $this->projectHelper->projectLedgerEntry((object) [
                        'brcode' => $request->brcode,
                        'project_code' => $request->project_code,
                        'reference_number' => $dvnumber,
                        'reference_date' => $request->dvdate,
                        'reference_doc' => 'DV',
                        'amount' => $construction_amount,
                    ]);
                }
            }

            //if payfom is not empty then tag dvpaydata for payroll
            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'DV details saved successfully.', 'isAOE' => $isAdvances, 'dvnumber' => $request->dvnumber, 'contra_dv' => $contra_dv_num], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    // create contra
    private function generateContraDV(Request $request, object $main_dv)
    {
        $utilities = new DVUtilities();

        $check_if_existing = DVHead::where('dvnumber', $main_dv->fundtrans_dvnum)
            ->where('brcode', $main_dv->fundtrans_brcode)
            ->where('cancelled', 0)
            ->first();

        $transfer_branch = LBBranch::select('Company')->where('BrCode', $request->fundtrans_brcode)->first();
        $source_branch = LBBranch::select('Company')->where('BrCode', $main_dv->brcode)->first();

        if (empty($check_if_existing)) {
            $dvnumber = str_pad(intval($this->dvHelper->getDVNumber($request->fundtrans_brcode)), 8, "0", STR_PAD_LEFT);
        } else {
            $dvnumber = $check_if_existing->dvnumber;

            DVHead::where('dvnumber', $check_if_existing->dvnumber)
                ->where('brcode', $check_if_existing->brcode)
                ->delete();

            DVBody::where('dvnumber', $check_if_existing->dvnumber)
                ->where('brcode', $check_if_existing->brcode)
                ->delete();
        }

        $head = (array) [
            'brcode' => $request->fundtrans_brcode,
            'dvnumber' => $dvnumber,
            'dvdate' => $request->dvdate,
            'tin' => $request->tin,
            'payee' => $request->payee,
            'particulars' => $request->particulars,
            'cancelled' => 0,
            'terms' => '-',
            'posted' => 0,
            'checkedby' => $request->checkedby,
            'auditedby' => $request->auditedby,
            'recommendapp' => $request->recommendapp,
            'approvedby' => $request->approvedby,
            'edited' => $request->encoded,
            'encoded' => $request->encoded,
            'preparedby' => $request->preparedby,
            'is_fundtransfer' => $request->is_fundtransfer,
            // main dv number will carry the contra
            // 'fundtrans_dvnum' => $main_dv->dvnumber,
            // 'fundtrans_brcode' => $main_dv->brcode,
            // 'fundtrans_account_from' => $request->fundtrans_account_from,
            // 'fundtrans_account_to' => $request->fundtrans_account_to,
        ];

        DVHead::create($head);

        DVHead::where('dvnumber', $main_dv->dvnumber)
            ->where('brcode', $main_dv->brcode)
            ->update([
                'is_fundtransfer' => $request->is_fundtransfer,
                'fundtrans_dvnum' => $dvnumber,
                'fundtrans_brcode' => $request->fundtrans_brcode,
                'fundtrans_account_from' => $request->fundtrans_account_from,
                'fundtrans_account_to' => $request->fundtrans_account_to,
            ]);

        //fetch account code of account
        $checking_account_code = CheckBook::select('tChckBook.AcctCode')
            ->where('tChckBook.BrCode', $request->fundtrans_brcode)
            ->where('tChckBook.BankName', trim($request->fundtrans_account_to))
            ->whereNotNull('tChckBook.AcctCode')
            ->first();

        if (!empty($checking_account_code)) {
            $acct_details = CentralCOA::select('acctname')
                ->where('eg_group', trim($transfer_branch?->Company) == 'EGMPC' ? 'GARDENS' : trim($transfer_branch?->Company))
                ->where('acctcode', $checking_account_code?->AcctCode)
                ->first();
        }

        //get amount of dv
        $fund_trans_amount = 0;

        foreach ($request->entries as $detail) {

            $fund_trans_amount += $detail['debit'];
        }

        $advances_entries = $utilities->advancesFromEntries();

        $body = (array) [
            ['acctcode' => $checking_account_code?->AcctCode, 'acctname' => isset($acct_details) ? $acct_details?->acctname : 'NOT DEFINED', 'debit' => round($fund_trans_amount, 4), 'credit' => 0.0000],
            ['acctcode' => $advances_entries[trim($source_branch->Company) ?? 'EGMPC'][$main_dv->brcode]['acctcode'] ?? '', 'acctname' => $advances_entries[trim($source_branch->Company) ?? 'EGMPC'][$main_dv->brcode]['acctname'] ?? 'NOT DEFINED', 'debit' => 0.0000, 'credit' => round($fund_trans_amount, 4)]
        ];

        foreach ($body as $detail) {
            DVBody::create((array) $detail + ['dvnumber' => $dvnumber, 'brcode' => $request->fundtrans_brcode]);
        }

        return (array) ['brcode' => $request->fundtrans_brcode, 'dvnumber' => $dvnumber];
    }
    // end contra

    private function deleteAllOldDVData(string $dvnumber, string $brcode)
    {
        DVHead::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $brcode)
            ->delete();

        //body
        DVBody::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $brcode)
            ->delete();

        //detail
        // DVBodyDetail::where('dvnumber', '=', $dvnumber)
        //     ->where('brcode', '=', $brcode)
        //     ->delete();

        DvBodyAdvances::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $brcode)
            ->delete();
    }

    // Put the DV number on selected SIDR rows and save history.
    private function tagSidrEntriesForDv(Request $request, string $dvnumber): void
    {
        $sidrEntries = $this->validSidrEntries($request->input('sidrEntries', []), $request->brcode);

        if (!empty($sidrEntries)) {
            foreach ($sidrEntries as $entry) {
                $updated = InvoiceEntry::where('brcode', '=', $entry['brcode'])
                    ->where('transnum', '=', $entry['transnum'])
                    ->where('status', '=', 0)
                    ->where(function ($query) {
                        $query->whereNull('dvnumber')
                            ->orWhere('dvnumber', '=', '');
                    })
                    ->update(['dvnumber' => $dvnumber]);

                if ($updated) {
                    $this->saveSidrHistoryAction(
                        $entry,
                        'make-dv',
                        $request->empid,
                        $dvnumber
                    );
                }
            }

            return;
        }

        // Older screens may send only reference numbers, so handle that too.
        $referenceNumbers = collect(explode(',', (string) $request->referenceNo))
            ->map(fn($refNumber) => trim($refNumber))
            ->filter()
            ->unique()
            ->values();

        if ($referenceNumbers->isEmpty()) {
            return;
        }

        InvoiceEntry::where('brcode', '=', $request->brcode)
            ->where('status', '=', 0)
            ->whereIn('referencenum', $referenceNumbers->all())
            ->where(function ($query) {
                $query->whereNull('dvnumber')
                    ->orWhere('dvnumber', '=', '');
            })
            ->update(['dvnumber' => $dvnumber]);
    }

    // Clean up selected SIDR rows from the UI.
    private function validSidrEntries($entries, string $defaultBrcode): array
    {
        if (!is_array($entries)) {
            return [];
        }

        return collect($entries)
            ->map(function ($entry) use ($defaultBrcode) {
                if (!is_array($entry)) {
                    return null;
                }

                $brcode = trim((string) ($entry['brcode'] ?? $defaultBrcode));
                $transnum = trim((string) ($entry['transnum'] ?? ''));

                if ($brcode === '' || $transnum === '') {
                    return null;
                }

                return [
                    'brcode' => $brcode,
                    'transnum' => $transnum,
                    'history' => is_array($entry['history'] ?? null) ? $entry['history'] : [],
                ];
            })
            ->filter()
            ->unique(fn($entry) => $entry['brcode'] . '|' . $entry['transnum'])
            ->values()
            ->all();
    }

    // Save that this SIDR row was made into a DV.
    private function saveSidrHistoryAction(array $entry, string $defaultAction, ?string $empid, ?string $dvnumber = null): void
    {
        $invoice = InvoiceEntry::where('brcode', '=', $entry['brcode'])
            ->where('transnum', '=', $entry['transnum'])
            ->first();

        $history = is_array($entry['history'] ?? null) ? $entry['history'] : [];
        $actionType = trim((string) ($history['action'] ?? $defaultAction));
        $historyEmpid = trim((string) ($history['empid'] ?? $empid ?? ''));

        HistoryAction::create([
            'brcode' => $entry['brcode'],
            'program_name' => $history['module'] ?? 'SIDR Monitoring',
            'transaction_number' => $entry['transnum'],
            'transaction_date' => now(),
            'action_type' => $actionType,
            'particulars' => $invoice?->particulars,
            'empid' => $this->generateEncodedEdited($historyEmpid),
            'reason' => $history['reason'] ?? ($dvnumber ? "DV# {$dvnumber}" : null),
        ]);
    }

    // Store who did it, plus the exact date and time.
    private function generateEncodedEdited(string $empid): string
    {
        return trim($empid) . '-' . now()->format('YmdHis');
    }

    // Certification
    private $certificationRules = [
        'cfpnum' => 'required',
        'brcode' => 'required',
        'empid' => 'required',
    ];

    private $certificationMessages = [
        'cfpnum.required' => 'CFP Number is required.',
        'brcode.required' => 'Branch Code is required.',
        'empid.required' => 'You are not authenticated, please re-login.',
    ];

    public function autoComputeTax(Request $request)
    {

        $validation = Validator::make($request->all(), ['atc_code' => 'required', 'tin' => 'required'], ['atc_code.required' => 'ATC Code is required.', 'tin.required' => 'TIN is required.']);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $atc = trim($request->atc_code);

        $query = DB::connection('tfinance')
            ->table('reg_atcs')
            ->select('rate')
            ->where('atc_code', '=', $atc);

        $atcData = (clone $query)->first();

        if (empty($atcData)) {
            return response()->json(['message' => 'ATC Code not found.'], 404);
        }

        //check if taxpayer has that atc
        $taxPayerAtc = TaxPayers::select('atc_code')
            ->where('TIN', '=', trim($request->tin))
            ->first();

        DB::connection('tfinance')->beginTransaction();
        try {
            if (!empty($taxPayerAtc)) {
                $taxPayerAtcList = explode(',', $taxPayerAtc->atc_code);

                if (!in_array($atc, $taxPayerAtcList)) {
                    //concat to existing atc and update table but prevent comma if first record
                    $newAtc = trim($taxPayerAtc->atc_code) == '' ? $atc : trim($taxPayerAtc->atc_code) . ',' . $atc;

                    TaxPayers::where('TIN', '=', trim($request->tin))
                        ->update(['atc_code' => $newAtc]);
                }
            }

            DB::connection('tfinance')->commit();
            return response()->json($atcData, 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function getCertificationAcctEntry(Request $request)
    {
        $validation = Validator::make($request->all(), $this->certificationRules, $this->certificationMessages);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $certNumber = trim($request->brcode) . "-" . str_pad(trim($request->cfpnum), 8, "0", STR_PAD_LEFT);

        $query = CertificationAcctEntry::where('certnumber', '=', $certNumber)
            ->where('brcode', '=', trim($request->brcode))
            ->orderBy('acctcode')
            ->orderBy('acctname');

        if (empty(((clone $query)->first()))) {
            return response()->json(['message' => 'No Data Found.'], 404);
        }

        $certification = $query->get();

        return response()->json($certification, 200);
    }

    public function updateCertificationAccountingEntries(Request $request)
    {
        $validation = Validator::make($request->all(), $this->certificationRules, $this->certificationMessages);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        if (round(floatval($request->totalDebit), 2) != round(floatval($request->totalCredit), 2)) {
            return response()->json(['message' => 'Total Debit and Total Credit must be equal.'], 400);
        }

        $certNumber = trim($request->brcode) . "-" . str_pad(trim($request->cfpnum), 8, "0", STR_PAD_LEFT);

        DB::connection('tfinance')->beginTransaction();
        try {

            //delete existing certification entries
            CertificationAcctEntry::where('certnumber', '=', $certNumber)
                ->where('brcode', '=', trim($request->brcode))
                ->delete();

            foreach ($request->newEntries as $entries) {

                $data_to_insert = (array) [
                    "BrCode" => trim($request->brcode),
                    "CertNumber" => $certNumber,
                    "AcctCode" => $entries['AcctCode'],
                    "AcctName" => $entries['AcctName'],
                    "taxpayer" => $entries['taxpayer'],
                    "tin" => $entries['tin'],
                    "details" => $entries['details'],
                    "gross" => $entries['gross'],
                    "Debit" => $entries['Debit'],
                    "Credit" => $entries['Credit'],
                    "atc_code" => $entries['atc_code']
                ];

                if ($entries['gross'] <= 0 && $entries['Credit'] <= 0) {
                    $data_to_insert['atc_code'] = '';
                }

                CertificationAcctEntry::create((array) $data_to_insert);
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'Certification Accounting Entries updated successfully.'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function getDVDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'dvnumber.required' => 'DV Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $request['dvnumber'] = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        $head = DVHead::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        $head->dvdate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $head->dvdate)));
        $head->duedate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $head->duedate)));

        // current date reference
        $current = new DateTime();
        $dvDate = new DateTime($head->dvdate);

        // check if DV date is in a past month (strictly earlier month/year)
        $isLocked = ($dvDate->format('Y-m') < $current->format('Y-m'));

        if ($isLocked) {
            return response()->json([
                'message' => 'Editing is no longer allowed for DV records from previous months.'
            ], 422);
        }

        $head['entries'] = DVBody::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->get();

        $helper = new UtilitiesController();

        $head['entries'] = $helper->arrayFixer($head['entries']);

        $head['detailed'] = DVBodyDetail::where('brcode', $request->brcode)
            ->where('dvnumber', $request->dvnumber)
            ->get();

        return response()->json($head, 200);
    }

    public function fetchDetailsFromExistingDV(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'dvnumber.required' => 'DV Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $request['dvnumber'] = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        $head = DVHead::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'DV not found.'], 400);
        }

        //get payees
        $payees = DVChkVarious::where('brcode', $request->brcode)
            ->where('dvnumber', $request->dvnumber)
            ->get();

        //get account detail
        $account = DVDetail::where('brcode', $request->brcode)
            ->where('dvnumber', $request->dvnumber)
            ->get();

        //add tdvbodydetail
        $bodyDetail = DVBodyDetail::where('brcode', $request->brcode)
            ->where('dvnumber', $request->dvnumber)
            ->get();

        $helper = new UtilitiesController();

        $fixedAccount = $helper->arrayFixer($account);
        $fixedBodyDetail = $helper->arrayFixer($bodyDetail);

        return response()->json(['payees' => $payees, 'account' => $fixedAccount, 'bodyDetail' => $fixedBodyDetail], 200);
    }

    //print dv
    public function printDV(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $request['dvnumber'] = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        $dv = DVHead::select('tDVHead.*', 'lbBranch.company', 'lbBranch.BusName as BrLoc', 'lbBranch.BrAddress', 'lbBranch.BrName')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tDVHead.brcode')
            ->where('tDVHead.dvnumber', '=', $request->dvnumber)
            ->where('tDVHead.brcode', '=', $request->brcode)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        if (is_null($dv->dateprinted) || empty($dv->dateprinted)) {
            DVHead::where('dvnumber', '=', $request->dvnumber)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    'dateprinted' => date("F j, Y - h:i:s A")
                ]);

            $dv->dateprinted = date("F j, Y - h:i:s A");
        }

        $dv->dvdate = str_replace([':AM', ':PM'], '', $dv->dvdate);
        $dv->duedate = str_replace([':AM', ':PM'], '', $dv->duedate);

        $header = (object) [
            'transmitto' => ($dv->dvtransmital) ? trim($dv->dvtransmital) : '',
            'dvnumber' => str_pad(intval($dv->dvnumber), 8, "0", STR_PAD_LEFT),
            'dateprinted' => trim($dv->dateprinted),
            'dvdate' => date('Y', strtotime($dv->dvdate)) <= 1970 ? '' : date("d-M Y", strtotime($dv->dvdate)),
            'duedate' =>  date('Y', strtotime($dv->duedate)) <= 1970 ? '' : date('d-M Y', strtotime($dv->duedate)),
            'terms' => trim($dv->terms),
            'company' => trim($dv->company),
            'branchName' => trim($dv->BrLoc),
            'branchLocation' => trim($dv->BrName),
            'branchAddress' => trim($dv->BrAddress),
            'dvtransmital' => "TRANSMIT TO: " . (isset(explode("-", $dv->dvtransmital)[1]) ? trim(explode("-", $dv->dvtransmital)[1]) : trim($dv->dvtransmital)),
            'payee' => intval($dv->cancelled) > 0 ? 'C A N C E L L E D' : trim($dv->payee),
            'particulars' => trim($dv->particulars),
            'CheckName' => '',
            'CheckNumber' => '',
            'CheckDate' => '',
            'CheckBank' => '',
            'remi' => trim($dv->remarks) != '' ? 'Head Office' : ''
        ];

        if (trim($dv->refnumber) != '') {
            $header->particulars .= ", Reference No. " . trim($dv->refnumber);
        }

        $payee = trim($dv->payee);
        $paypos = stripos($payee, "[");

        if ($paypos > 0 && intval($dv->cancelled) == 0) {
            $header->payee = substr($payee, 0, $paypos);
        }

        $checkName = explode("[", $payee);

        $payees = [];

        if ($checkName[0] == 'VARIOUS') {
            //get various payee
            $various = DVChkVarious::select('payee', 'tin', 'amount')
                ->where('dvnumber', '=', $dv->dvnumber)
                ->where('brcode', '=', $dv->brcode)
                ->distinct()
                ->get();

            $payees = $various;

            $header->CheckName = "Check Name: " . implode(', ', $various
                ->pluck('payee')
                ->map(fn($payee) => strtoupper(trim($payee)))
                ->toArray());
        } else {

            $header->CheckName = "Check Name: " . strtoupper(trim($checkName[0]));
        }

        $checktin = isset($checkName[1]) ? substr(str_replace("]", "", $checkName[1]), 0, 14) : '';

        if ($checktin != '') {
            $taxPayerName = TaxPayers::selectRaw("CONCAT(FirstName,' ',MiddleName,' ',LastName,' ',Suffix) AS Payee")
                ->where('TIN', '=', trim($checktin))
                ->where('Individual', '=', 1)
                ->first();

            if (!empty($taxPayerName)) {
                $header->CheckName = "Check Name :" . trim($taxPayerName->Payee);
            } else {
                $header->CheckName = 'Check Name :' . (strtoupper(trim($checkName[0])));
            }
        }

        $body = DVBody::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->get();

        $bodyDetail = DVBodyDetail::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->get();

        if (intval($dv->posted) != 1) {
            //body
            foreach ($body as &$dvBody) {
                $uid = $dvBody->uniqueid;
                $debit = 0;
                $credit = 0;

                if (floatval($dvBody->debit) > 0) {
                    $debit = abs(floatval($dvBody->debit));
                }

                if (floatval($dvBody->credit) > 0) {
                    $credit = abs(floatval($dvBody->credit));
                }

                if ($debit > 0 || $credit > 0) {
                    $dvBody->debit = $debit;
                    $dvBody->credit = $credit;
                    DVBody::where('dvnumber', '=', $request->dvnumber)
                        ->where('brcode', '=', $request->brcode)
                        ->where('uniqueid', '=', $uid)
                        ->update([
                            'debit' => $debit,
                            'credit' => $credit,
                        ]);
                }
            }

            //body detail
            foreach ($bodyDetail as &$dvBodyDetail) {
                $uid = $dvBodyDetail->uid;
                $debit = 0;
                $credit = 0;

                if (floatval($dvBodyDetail->debit) > 0) {
                    $debit = abs(floatval($dvBodyDetail->debit));
                }

                if (floatval($dvBodyDetail->credit) > 0) {
                    $credit = abs(floatval($dvBodyDetail->credit));
                }

                if ($debit > 0 || $credit > 0) {
                    $dvBodyDetail->debit = $debit;
                    $dvBodyDetail->credit = $credit;
                    DVBodyDetail::where('dvnumber', '=', $request->dvnumber)
                        ->where('brcode', '=', $request->brcode)
                        ->where('uid', '=', $uid)
                        ->update([
                            'debit' => $debit,
                            'credit' => $credit,
                        ]);
                }
            }
        }

        //if posted straight here
        $checkDetails = DvCheck::selectRaw('checknumber, bankname, checkdate')
            ->where('brcode', '=', $request->brcode)
            ->where('dvnumber', '=', $request->dvnumber)
            ->get();

        foreach ($checkDetails as $chck) {

            $header->CheckNumber .= empty($header->CheckNumber) ? trim($chck->checknumber) : " | " . trim($chck->checknumber);

            $header->CheckDate .= empty($header->CheckDate) ? date("M d, Y", strtotime($chck->checkdate)) : " | " . date("M d, Y", strtotime($chck->checkdate));

            $header->CheckBank .= empty($header->CheckBank) ? trim($chck->bankname) : " | " . trim($chck->bankname);
        }

        $signatories = (object) [
            'preparedby' => trim(strtoupper($dv->preparedby)),
            'checkedby' => trim(strtoupper($dv->checkedby)),
            'auditedby' => trim(strtoupper($dv->auditedby)),
            'recommendapp' => trim(strtoupper($dv->recommendapp)),
            'approvedby' => trim(strtoupper($dv->approvedby))
        ];

        $bodyQuery = DVBody::select(
            'acctcode',
            'acctname',
            DB::raw('SUM(debit) as debit'),
            DB::raw('SUM(credit) as credit')
        )
            ->where('dvnumber', $dv->dvnumber)
            ->where('brcode', $dv->brcode)
            ->groupBy('acctcode', 'acctname');

        $debit = (clone $bodyQuery)
            ->havingRaw('SUM(debit) > 0')
            ->havingRaw('SUM(credit) = 0')
            ->get()
            ->toArray();

        $credit = (clone $bodyQuery)
            ->havingRaw('SUM(credit) > 0')
            ->havingRaw('SUM(debit) = 0')
            ->get()
            ->toArray();

        if (count(array_merge($credit, $debit)) == 0) {
            return response()->json(['message' => 'No Data Found'], 400);
        }

        $helper = new UtilitiesController();

        $fixedCredit = $helper->arrayFixer($credit);

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.DV.DV',
            ['header' => $header, 'body' => array_merge($debit, $fixedCredit), 'signatories' => $signatories, 'payees' => $payees]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('dv_' . $request->brcode . '_' . $request->dvnumber . ".pdf");
    }

    public function printDetailedDV(Request $request)
    {
        $helper = new UtilitiesController();

        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $request['dvnumber'] = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        $dv = DVHead::select('tDVHead.*', 'lbBranch.BrLoc')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tDVHead.BrCode')
            ->where('tDVHead.dvnumber', '=', $request->dvnumber)
            ->where('tDVHead.brcode', '=', $request->brcode)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        //all codes
        $codes = DVBodyDetail::select(
            'acctcode',
            'acctname',
            'taxpayer',
            'gross',
            'debit',
            'credit',
            DB::raw("CASE when atc_code <> '' then CONCAT(details, ' [', atc_code, ']') else details end as detail")
        )
            ->where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->orderBy('acctcode')
            ->get();

        if (count($codes) == 0) {
            return response()->json(['message' => 'No Data Found'], 400);
        }

        $items = $helper->arrayFixer($codes);

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.DV.DVDetailed',
            ['dvDetails' => $dv, 'body' => $items]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('dv_detailed_' . $request->brcode . '_' . $request->dvnumber . ".pdf");
    }

    public function print2307(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }


        $request['dvnumber'] = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        $dv = DVHead::select('tDVHead.*', 'lbBranch.company', 'lbBranch.BusName')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tDVHead.brcode')
            ->where('tDVHead.dvnumber', '=', $request->dvnumber)
            ->where('tDVHead.brcode', '=', $request->brcode)
            ->where('tDVHead.cancelled', '=', 0)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        $signatory = (object) [
            'brcode' => '001',
            'Name' => 'MARVIN C. TIMBOL',
            'TIN' => 'VP - FINANCE / 2020711030000'
        ];

        // if ($request->brcode != '001') {
        //     $signatoryQuery = Employee::select(DB::raw("CONCAT(RTRIM(tEmployee.Fname),' ', LEFT(tEmployee.Mname,1) , '. ', RTRIM(tEmployee.Lname)) as Name"), DB::raw('RTRIM(tEmployee.Positn) as Position'), 'tEmployee.TIN')
        //         ->leftJoin('lbBranch', 'tEmployee.Division', 'lbBranch.BrLoc')
        //         ->where('lbBranch.BrCode', '=', $request->brcode)
        //         ->where('tEmployee.Positn', 'like', '%Manager%')
        //         ->where('tEmployee.eRem', 'Active')
        //         ->whereIn('tEmployee.LevelID', [1, 2])
        //         ->orderBy('tEmployee.EmpID', 'desc')
        //         ->first();

        //     if (!empty($signatoryQuery)) {
        //         $signatory = (object) [
        //             'brcode' => $request->brcode,
        //             'Name' => strtoupper($signatoryQuery?->Name),
        //             'TIN' => strtoupper($signatoryQuery?->Position) . ' / ' . str_pad(intval($signatoryQuery?->TIN), 13, "0", STR_PAD_RIGHT),
        //         ];
        //     }
        // }


        $certNum = trim($dv?->certno);

        $dvDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat(str_replace([":AM", ":PM"], '', $dv?->dvdate))));

        //break down gross on month
        $quarter = '01';
        $startMonth = date('m', strtotime($dvDate));

        $date_from = (object) [
            'year' => date('Y', strtotime($dvDate)),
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
            'year' => date('Y', strtotime($dvDate)),
            'month' => date('m', strtotime($endDate)),
            'day' => date('t', strtotime($endDate)),
        ];

        $acct_to_use = trim($dv->company) != 'EGMPC' ? '200 400-04' : '200 500-04';

        //fetch dvbodydetails
        if ($certNum != '') {
            $query = CertificationAcctEntry::selectRaw(
                "
                sum(gross) as gross,
                sum(Credit) as credit,
                 rtrim(tin) as tin,
                details,
                atc_code
                "
            )
                ->where('brcode', '=', $request->brcode)
                ->whereIn(
                    DB::raw("CAST(SUBSTRING(CertNumber, 5,8) as numeric)"),
                    explode(',', $certNum)
                )
                ->whereRaw("LEFT(CertNumber, 3) <> 'tmp'")
                ->where('AcctCode', '=', $acct_to_use);
        } else {
            $query = DVBodyDetail::selectRaw(
                "
                sum(gross) as gross,
                sum(Credit) as credit,
                rtrim(tin) as tin,
                details,
                atc_code
                "
            )
                ->where('brcode', '=', $request->brcode)
                ->where('dvnumber', '=', $request->dvnumber)
                ->where('acctcode', '=', $acct_to_use);
        }

        if (count($query->groupBy('tin', 'details', 'atc_code')
            ->get()) > 0 && $request->brcode == '011' && $certNum != '') {
            $query = CertificationAcctEntry::selectRaw(
                "
                sum(gross) as gross,
                sum(Credit) as credit,
                rtrim(tin) as tin,
                details,
                atc_code
                "
            )
                ->where('brcode', '=',  $request->brcode)
                ->whereIn(
                    DB::raw("CAST(SUBSTRING(CertNumber, 5,8) as numeric)"),
                    explode(',', $certNum)
                )
                ->whereRaw("LEFT(CertNumber, 3) <> 'tmp'")
                ->where('AcctCode', '=', $acct_to_use);
        }


        $data = $query->groupBy('tin', 'details', 'atc_code')
            ->orderBy('tin', 'desc')
            ->get();

        if (count($data) == 0) {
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
            'PayeeDetails' => $this->dvHelper->fetchTaxPayerDetails($tin, $dv->payee),
            'PayorDetails' => $this->dvHelper->fetchBranchDetails($request->brcode),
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
                ->select(DB::raw("RTRIM(description) as description"))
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

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.DV.2307',
            ['signatory' => $signatory, 'dvDetails' => $details]
        )->setPaper('a3', 'portrait');

        return $pdf->stream('2307_form_' . $request->brcode . '_' . $request->dvnumber . ".pdf");
    }
}
