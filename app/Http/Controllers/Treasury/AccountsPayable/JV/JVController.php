<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Services\Treasury\AccountsPayable\JV\ReverseJvService;
use App\Services\Treasury\AccountsPayable\JV\RrfExtractionService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpExpenseService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpSharingService;
use App\Services\Treasury\AccountsPayable\JV\TransferExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;
use Illuminate\Support\Facades\DB;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\PIS\LBBranch;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Carbon;
use App\Models\Treasury\DVCheckData;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVHelperCtrl;


class JVController extends Controller
{
    private DateHelperCtrl $dateHelper;
    private UsersController $auth;
    private $jvHelper;

    public function __construct(
        private RrfExtractionService $rrfExtractionService,
        private ReverseJvService $reverseJvService,
        private TransferExpenseService $transferExpenseService,
        private TakeUpSharingService $takeUpSharingService,
        private TakeUpExpenseService $takeUpExpenseService
    ) {
        $this->dateHelper = new DateHelperCtrl();
        $this->auth = new UsersController();
        $this->jvHelper = new JVHelperCtrl();
    }
    // private $dateToday;
    // private $dateHelper;
    // private $jvHelper;
    // private $auth;

    // public function __construct()
    // {
    //     $this->dateToday = date('Y-m-d');
    //     $this->dateHelper = new DateHelperCtrl();
    //     // $this->jvHelper = new DVHelperCtrl();
    //     $this->auth = new UsersController();
    // }

    public function getAllJV(Request $request)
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

        $branchAccess = $this->auth->getBranches($request->empid)->getData();
        $branchCodes = array_map(function ($item) {
            return $item->branch_code;
        }, $branchAccess);

        $query = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.jvnumber',
                'jvhead.brcode',
                'jvhead.jvdate',
                'jvhead.particulars',
                'jvhead.posted',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation'
            );

        if (isset($request->brcode) && trim($request->brcode) != '') {
            $query->where('jvhead.brcode', '=', $request->brcode);
        } else {
            $query->whereIn('jvhead.brcode', $branchCodes);
        }

        if (!empty($request->fromDate) && !empty($request->toDate)) {
            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));
            $toDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereBetween(DB::raw('CAST(jvhead.jvdate AS DATE)'), [$fromDate, $toDate]);
        } elseif (!empty($request->fromDate)) {
            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));

            $query->whereDate('jvhead.jvdate', '=', $fromDate);
        } elseif (!empty($request->toDate)) {
            $toDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereDate('jvhead.jvdate', '=', $toDate);
        } else {
            $fromDate = date('Y-m-01');

            $query->whereDate('jvhead.jvdate', '=', $fromDate);
        }

        $allJvData = $query->orderBy('jvhead.jvnumber', 'desc')
            ->orderBy('branch.BrLoc', 'asc')
            ->get();

        return response()->json($allJvData, 200);
    }


    public function searchJV($jvNumber, $brcode)
    {
        $jvData = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.jvnumber',
                'jvhead.brcode',
                'jvhead.jvdate',
                'jvhead.particulars',
                'jvhead.posted',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation'
            )
            ->where('jvhead.jvnumber', $jvNumber)
            ->where('jvhead.brcode', $brcode)
            ->first();

        if (!$jvData) {
            return response()->json([
                'message' => 'JV not found',
                'data' => null
            ], 404);
        }

        return response()->json($jvData);
    }

    public function saveJvData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode'       => 'required|string',
            'jvnumber'     => 'required|string',
            'jvdate'       => 'required|date_format:m/d/Y',
            'bookdate'     => 'required|date_format:m/d/Y',
            'particulars'  => 'required|string',

            'preparedby'   => 'required|string',
            'approvedby'   => 'required|string',
            'checkedby'    => 'required|string',

            'entryAccounts' => 'required|array|min:1',

            'entryAccounts.*.acctcode' => 'required|string',
            'entryAccounts.*.acctname' => 'required|string',
            'entryAccounts.*.debit'    => 'required|numeric|min:0',
            'entryAccounts.*.credit'   => 'required|numeric|min:0',


            // will review first for detail accounts if needed in the future, currently not required
            // 'detailAccounts'             => 'nullable|array',
            // 'detailAccounts.*.acctcode'  => 'nullable|string',
            // 'detailAccounts.*.acctname'  => 'nullable|string',
            // 'detailAccounts.*.gross'     => 'nullable|numeric',
            // 'detailAccounts.*.tin'       => 'nullable|string',
            // 'detailAccounts.*.taxpayer'  => 'nullable|string',
            // 'detailAccounts.*.details'   => 'nullable|string',
            // 'detailAccounts.*.atc_code'  => 'nullable|string',

        ], [
            'brcode.required' => 'Branch code is required.',
            'jvnumber.required' => 'JV Number is required.',
            'jvdate.required' => 'JV Date is required.',
            'bookdate.required' => 'Book Date is required.',
            'particulars.required' => 'Particulars is required.',

            'preparedby.required' => 'Prepared By is required.',
            'approvedby.required' => 'Approved By is required.',
            'checkedby.required' => 'Checked By is required.',

            'entryAccounts.required' => 'Please add at least one account entry.',
            'entryAccounts.min' => 'Please add at least one account entry.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branch = LBBranch::where('BrLoc', $request->brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $request->brcode;

        $existingJV = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $request->jvnumber)
            ->exists();

        if ($existingJV) {
            return response()->json([
                'success' => false,
                'message' => 'JV Number already exists.'
            ], 409);
        }

        $totalDebit = collect($request->entryAccounts)
            ->sum(fn($row) => (float) ($row['debit'] ?? 0));

        $totalCredit = collect($request->entryAccounts)
            ->sum(fn($row) => (float) ($row['credit'] ?? 0));

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return response()->json([
                'success' => false,
                'message' => 'Total Debit and Total Credit must be equal.'
            ], 422);
        }

        foreach ($request->entryAccounts as $row) {
            if (
                (float) ($row['debit'] ?? 0) <= 0 &&
                (float) ($row['credit'] ?? 0) <= 0
            ) {
                return response()->json([
                    'success' => false,
                    'message' => "Account {$row['acctcode']} must have a Debit or Credit amount."
                ], 422);
            }
        }

        try {
            DB::connection('tfinance')->transaction(function () use ($request, $brcode) {

                JvDvHead::create([
                    'brcode'      => $brcode,
                    'jvnumber'    => $request->jvnumber,
                    'jvdate'      => Carbon::createFromFormat('m/d/Y', $request->jvdate)->format('Y-m-d'),
                    'bookdate'    => Carbon::createFromFormat('m/d/Y', $request->bookdate)->format('Y-m-d'),
                    'particulars' => $request->particulars,

                    'dvnumber'    => $request->dvnumber,
                    'dvamount'    => $request->dvamount,
                    'rrfnumber'   => $request->rrfnumber,
                    'dmnumber'    => $request->dmnumber,

                    'posted'      => 0,
                    'cancelled'   => 0,

                    'bank'        => $request->bank,
                    'acctno'      => $request->acctno,
                    'checkno'     => $request->checkno,

                    'preparedby'  => $request->preparedby,
                    'approvedby'  => $request->approvedby,
                    'checkedby'   => $request->checkedby,

                    'encoded'     => $request->encoded,
                    'edited'      => $request->edited,

                    'dvbrcode'    => $request->dvbrcode,
                    'transtype'   => $request->transtype,
                    'canceldv'    => $request->canceldv,
                    'prevjv'      => $request->prevjv,
                    'temporaryjv' => $request->temporaryjv,

                    'referenceDoc' => $request->referenceDoc,
                    'referenceNo'  => $request->referenceNo,
                    'supplier'     => $request->supplier,
                ]);

                foreach ($request->entryAccounts as $row) {

                    JvDvBody::create([
                        'brcode'   => $brcode,
                        'jvnumber' => $request->jvnumber,
                        'acctcode' => $row['acctcode'],
                        'acctname' => $row['acctname'],
                        'debit'    => $row['debit'] ?? 0,
                        'credit'   => $row['credit'] ?? 0,
                        'remarks'  => $row['remarks'] ?? null,
                    ]);

                    if (!empty($row['detailAccounts'])) {

                        foreach ($row['detailAccounts'] as $detail) {

                            if (empty(array_filter($detail))) {
                                continue;
                            }

                            $this->jvHelper->saveJvBodyDetail(
                                [
                                    'jvnumber' => $request->jvnumber,
                                    'acctcode' => $row['acctcode'],
                                    'acctname' => $row['acctname'],
                                    'debit'    => $row['debit'] ?? 0,
                                    'credit'   => $row['credit'] ?? 0,
                                ],
                                $detail,
                                $brcode
                            );
                        }
                    }
                }

                if (!empty($request->detailAccounts)) {

                    foreach ($request->detailAccounts as $detail) {

                        if (empty(array_filter($detail))) {
                            continue;
                        }

                        $this->jvHelper->saveJvBodyDetail(
                            [
                                'jvnumber' => $request->jvnumber,
                                'acctcode' => $detail['acctcode'] ?? null,
                                'acctname' => $detail['acctname'] ?? null,
                                'debit'    => $detail['debit'] ?? 0,
                                'credit'   => $detail['credit'] ?? 0,
                            ],
                            $detail,
                            $brcode
                        );
                    }
                }

                $this->jvHelper->deleteJvDetail(
                    $brcode,
                    $request->jvnumber
                );
            });

            return response()->json([
                'success'  => true,
                'message'  => 'JV data saved successfully.',
                'jvnumber' => $request->jvnumber
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to save JV data.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function extractRrf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'rrfno' => ['required', 'string', 'max:30'],
            'dvno' => ['required', 'string', 'max:30'],
        ], [
            'brcode.required' => 'Branch code is required.',
            'rrfno.required' => 'RRF number is required.',
            'dvno.required' => 'DV number is required.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete the RRF extraction form.',
                'meta' => [
                    'brcode' => $request->input('brcode'),
                    'rrfno' => $request->input('rrfno'),
                    'dvno' => $request->input('dvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'is_balanced' => false,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->rrfExtractionService->extract(
                trim($validated['brcode']),
                trim($validated['rrfno']),
                trim($validated['dvno'])
            );

            return response()->json($payload, $payload['success'] ? 200 : 404);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to extract RRF at this time.',
                'meta' => [
                    'brcode' => $request->input('brcode'),
                    'rrfno' => $request->input('rrfno'),
                    'dvno' => $request->input('dvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'is_balanced' => false,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => ['Server exception while extracting RRF.'],
            ], 500);
        }
    }

    public function reverseJv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mybrcode' => ['required', 'string', 'max:10'],
            'brcode' => ['required', 'string', 'max:10'],
            'myjvnum' => ['nullable', 'string', 'max:30'],
            'jvnos' => ['required', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete the Reverse JV form.',
                'meta' => [
                    'branch_location' => '',
                    'details_mode' => false,
                    'sharing_mode' => false,
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->reverseJvService->extract(
                trim($validated['mybrcode']),
                trim($validated['brcode']),
                isset($validated['myjvnum']) ? trim((string) $validated['myjvnum']) : null,
                trim($validated['jvnos'])
            );

            return response()->json($payload, $payload['success'] ? 200 : 404);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to extract Reverse JV at this time.',
                'meta' => [
                    'branch_location' => '',
                    'details_mode' => false,
                    'sharing_mode' => false,
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => ['Server exception while extracting Reverse JV.'],
            ], 500);
        }
    }

    public function transferExpense(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'bookdate' => ['required', 'date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch and book date are required for Transfer Expense.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'sharing_mode' => false,
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->transferExpenseService->extract(
                trim($validated['brcode']),
                trim($validated['bookdate'])
            );

            return response()->json($payload, $payload['success'] ? 200 : 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to extract Transfer Expense at this time.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'sharing_mode' => false,
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'warnings' => [],
                'errors' => ['Server exception while extracting Transfer Expense.'],
            ], 500);
        }
    }

    public function takeUpSharing(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'bookdate' => ['required', 'date'],
            'jvno' => ['required', 'string', 'max:30'],
            'current_jv_no' => ['nullable', 'string', 'max:30'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch, book date, and JV number are required for Take Up Sharing.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'jvno' => $request->input('jvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'entries' => [],
                'shareArray' => [],
                'details' => [],
                'transferTakeup' => 'takeup',
                'warnings' => [],
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->takeUpSharingService->extract(
                trim($validated['brcode']),
                trim($validated['bookdate']),
                trim($validated['jvno']),
                isset($validated['current_jv_no']) ? trim((string) $validated['current_jv_no']) : null
            );

            return response()->json($payload, $payload['success'] ? 200 : 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to extract Take Up Sharing at this time.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'jvno' => $request->input('jvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'entries' => [],
                'shareArray' => [],
                'details' => [],
                'transferTakeup' => 'takeup',
                'warnings' => [],
                'errors' => ['Server exception while extracting Take Up Sharing.'],
            ], 500);
        }
    }

    public function takeUpExpense(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'bookdate' => ['required', 'date'],
            'jvno' => ['required', 'string', 'max:30'],
            'current_jv_no' => ['nullable', 'string', 'max:30'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch, book date, and JV number are required for Take Up Expense.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'jvno' => $request->input('jvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'entries' => [],
                'shareArray' => [],
                'details' => [],
                'transferTakeup' => 'takeupexpense',
                'warnings' => [],
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->takeUpExpenseService->extract(
                trim($validated['brcode']),
                trim($validated['bookdate']),
                trim($validated['jvno']),
                isset($validated['current_jv_no']) ? trim((string) $validated['current_jv_no']) : null
            );

            return response()->json($payload, $payload['success'] ? 200 : 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to extract Take Up Expense at this time.',
                'meta' => [
                    'branch_code' => $request->input('brcode'),
                    'bookdate' => $request->input('bookdate'),
                    'jvno' => $request->input('jvno'),
                    'record_count' => 0,
                    'generated_at' => now()->format('Y-m-d H:i:s'),
                ],
                'summary' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                ],
                'data' => [],
                'entries' => [],
                'shareArray' => [],
                'details' => [],
                'transferTakeup' => 'takeupexpense',
                'warnings' => [],
                'errors' => ['Server exception while extracting Take Up Expense.'],
            ], 500);
        }
    }

    public function fetchJvData($brcode, $jvnumber)
    {
        $jvhead = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'jvhead.brcode',
                '=',
                'branch.BrCode'
            )
            ->where('jvhead.brcode', $brcode)
            ->where('jvhead.jvnumber', $jvnumber)
            ->select(
                'jvhead.*',
                'branch.BrLoc as branchLocation'
            )
            ->first();

        if (!$jvhead) {
            return response()->json([
                'success' => false,
                'message' => "JV# {$jvnumber} not found.",
            ], 404);
        }

        $jvbody = JvDvBody::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->get();

        $entryAccounts = $jvbody->map(function ($body) {
            return [
                'brcode' => $body->brcode,
                'jvnumber' => $body->jvnumber,
                'acctcode' => $body->acctcode,
                'acctname' => $body->acctname,
                'debit' => $body->debit,
                'credit' => $body->credit,
                'remarks' => $body->remarks,
            ];
        });

        // if the bodydetails need to fetch
        // $jvbodyDetails = JvDvBodyDetail::where('brcode', $brcode)
        //     ->where('jvnumber', $jvnumber)
        //     ->get();

        return response()->json([
            'success' => true,
            'head' => $jvhead,
            'entryAccounts' => $entryAccounts,
        ]);
    }

    public function updateJvData(Request $request, $brcode, $jvnumber)
    {
        try {
            DB::connection('tfinance')->transaction(function () use ($request, $brcode, $jvnumber) {

                $jvhead = JvDvHead::where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->first();

                if (!$jvhead) {
                    return response()->json([
                        'success' => false,
                        'message' => "JV# {$jvnumber} not found.",
                    ], 404);
                }

                $jvhead->update($request->only([
                    'jvdate',
                    'bookdate',
                    'particulars',
                    'preparedby',
                    'approvedby',
                    'checkedby',
                ]));

                // Update entry accounts logic here (soon)

                return response()->json([
                    'success' => true,
                    'message' => "JV# {$jvnumber} updated successfully.",
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to update JV# {$jvnumber}.",
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function postJV(Request $request, JVHelperCtrl $jvHelper)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
        ], [
            'brcode.required' => 'Branch code is required.',
            'brcode.string' => 'Branch code must be a valid string.',
            'jvnumber.required' => 'JV number is required.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $jvHelper->processPosting(
            $request->brcode,
            $request->jvnumber,
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 500
        );
    }


    public function unpostJV(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'cutoffdate' => 'required|date',
        ], [
            'brcode.required' => 'Branch code is required.',
            'brcode.string' => 'Branch code must be a valid string.',
            'jvnumber.required' => 'JV number is required.',

            'cutoffdate.required' => 'Cutoff date is required.',
            'cutoffdate.date' => 'Cutoff date must be a valid date.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->jvHelper->processUnposting(
            $request->brcode,
            $request->jvnumber,
            $request->cutoffdate,
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400
        );
    }


    public function cancelJV(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'cutoffdate' => 'required|date',
        ], [
            'brcode.required' => 'Branch code is required.',
            'brcode.string' => 'Branch code must be a valid string.',
            'jvnumber.required' => 'JV number is required.',
            'cutoffdate.required' => 'Cutoff date is required.',
            'cutoffdate.date' => 'Cutoff date must be a valid date.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->jvHelper->processCancellation(
            $request->brcode,
            $request->jvnumber,
            $request->cutoffdate,
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400
        );
    }

    public function deleteJV(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'cutoffdate' => 'required|date',
        ], [
            'brcode.required' => 'Branch code is required.',
            'brcode.string' => 'Branch code must be a valid string.',
            'jvnumber.required' => 'JV number is required.',
            'cutoffdate.required' => 'Cutoff date is required.',
            'cutoffdate.date' => 'Cutoff date must be a valid date.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->jvHelper->processDeletion(
            $request->brcode,
            $request->jvnumber,
            $request->cutoffdate
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400
        );
    }
}
