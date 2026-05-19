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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;


class JVController extends Controller
{
    public function __construct(
        private RrfExtractionService $rrfExtractionService,
        private ReverseJvService $reverseJvService,
        private TransferExpenseService $transferExpenseService,
        private TakeUpSharingService $takeUpSharingService,
        private TakeUpExpenseService $takeUpExpenseService
    ) {}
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

    public function getAllJV()
    {

        $allJvData = JvDvHead::from('tJvDvHead as jvhead')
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
            ->get();

        if ($allJvData->isEmpty()) {
            return response()->json([
                'message' => 'No JVs found',
                'data' => [],
            ]);
        }

        return response()->json($allJvData);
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
        $request->validate([
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'jvdate' => 'required|date_format:m/d/Y',
            'particulars' => 'required|string',
            'bookdate' => 'required|date_format:m/d/Y',
            'preparedby' => 'required|string',
            'approvedby' => 'required|string',
            'checkedby' => 'required|string',

            'entryAccounts' => 'required|array|min:1',

            'entryAccounts.*.acctcode' => 'required|string',
            'entryAccounts.*.acctname' => 'required|string',
            'entryAccounts.*.debit' => 'required|numeric',
            'entryAccounts.*.credit' => 'required|numeric',
        ]);

        $brcode = $request->brcode;
        $jvnumber = $request->jvnumber;
        $entryAccounts = $request->entryAccounts;

        $existingJV = JvDvHead::where('jvnumber', $jvnumber)
            ->where('brcode', $brcode)
            ->first();

        if ($existingJV) {
            return response()->json([
                'success' => false,
                'message' => 'JV already exist.'
            ], 409);
        }

        DB::connection('tfinance')->beginTransaction();

        try {

            $jvdvhead = [
                'brcode' => $brcode,
                'jvnumber' => $jvnumber,
                'jvdate' => $request->jvdate,
                'particulars' => $request->particulars,
                'bookdate' => $request->bookdate,

                'dvnumber' => $request->dvnumber,
                'dvamount' => $request->dvamount,
                'rrfnumber' => $request->rrfnumber,
                'dmnumber' => $request->dmnumber,

                'posted' => 0,
                'cancelled' => 0,
                'canceldate' => null,

                'bank' => $request->bank,
                'acctno' => $request->acctno,
                'checkno' => $request->checkno,

                'preparedby' => $request->preparedby,
                'approvedby' => $request->approvedby,
                'checkedby' => $request->checkedby,

                'encoded' => $request->encoded,
                'edited' => $request->edited,

                'dvbrcode' => $request->dvbrcode,
                'transtype' => $request->transtype,
                'canceldv' => $request->canceldv,
                'prevjv' => $request->prevjv,
                'temporaryjv' => $request->temporaryjv,

                'referenceDoc' => $request->referenceDoc,
                'referenceNo' => $request->referenceNo,
                'supplier' => $request->supplier,
            ];

            JvDvHead::create($jvdvhead);

            foreach ($entryAccounts as $account) {

                if (
                    ($account['debit'] ?? 0) <= 0 &&
                    ($account['credit'] ?? 0) <= 0
                ) {
                    throw new \Exception(
                        'Debit and Credit cannot both be zero.'
                    );
                }

                $hasDetailedEntryFields =
                    !empty($account['gross']) ||
                    !empty($account['tin']) ||
                    !empty($account['taxpayer']) ||
                    !empty($account['details']) ||
                    !empty($account['atc_code']);

                $entryData = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvnumber,

                    'acctcode' => $account['acctcode'],
                    'acctname' => $account['acctname'],

                    'debit' => $account['debit'] ?? 0,
                    'credit' => $account['credit'] ?? 0,

                    'remarks' => $account['remarks'] ?? null,
                ];

                if ($hasDetailedEntryFields) {

                    $detailData = array_merge($entryData, [
                        'gross' => $account['gross'] ?? 0,
                        'tin' => $account['tin'] ?? null,
                        'taxpayer' => $account['taxpayer'] ?? null,
                        'details' => $account['details'] ?? null,
                        'atc_code' => $account['atc_code'] ?? null,
                    ]);

                    JvDvBodyDetail::create($detailData);
                } else {

                    JvDvBody::create($entryData);
                }
            }

            DB::connection('tfinance')->commit();

            return response()->json([
                'success' => true,
                'message' => 'JV data saved successfully.',
                'jvnumber' => $jvnumber
            ]);
        } catch (\Exception $e) {

            DB::connection('tfinance')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to save JV data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function extractRrf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'rrfno' => ['required', 'string', 'max:30'],
            'dvno' => ['required', 'string', 'max:30'],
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
}
