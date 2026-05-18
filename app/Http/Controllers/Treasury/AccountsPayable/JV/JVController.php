<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvHead;
use App\Services\Treasury\AccountsPayable\JV\ReverseJvService;
use App\Services\Treasury\AccountsPayable\JV\RrfExtractionService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpExpenseService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpSharingService;
use App\Services\Treasury\AccountsPayable\JV\TransferExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class JVController extends Controller
{
    public function __construct(
        private RrfExtractionService $rrfExtractionService,
        private ReverseJvService $reverseJvService,
        private TransferExpenseService $transferExpenseService,
        private TakeUpSharingService $takeUpSharingService,
        private TakeUpExpenseService $takeUpExpenseService
    ) {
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

    public function saveJvData()
    {
        // return response()->json([
        //     'message' => 'Save JV data functionality is not implemented yet.'
        // ]);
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
