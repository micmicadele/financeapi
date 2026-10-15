<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvDetail;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JvDvsharing;
use App\Models\Finance\DVHead;
use App\Models\Finance\DVBody;
use App\Models\Finance\HistoryAction;
use App\Models\Treasury\DVCheckData;
use App\Services\Treasury\AccountsPayable\JV\ReverseJvService;
use App\Services\Treasury\AccountsPayable\JV\RrfExtractionService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpExpenseService;
use App\Services\Treasury\AccountsPayable\JV\TakeUpSharingService;
use App\Services\Treasury\AccountsPayable\JV\TransferExpenseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Libraries\PIS\LBBranch;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVHelperCtrl;
use App\Models\Libraries\Finance\CentralCOA;
use App\Traits\JV\GeneratesEncodedEdited;


class JVController extends Controller
{
    private const TRANSFER_DEPARTMENTS = [
        ['length' => 3, 'code' => '901', 'label' => 'FINANCE DEPARTMENT', 'account' => '901 100'],
        ['length' => 3, 'code' => '902', 'label' => 'MARKETING DEPARTMENT', 'account' => '902 100'],
        ['length' => 3, 'code' => '903', 'label' => 'ADMINISTRATION DEPARTMENT', 'account' => '903 100'],
        ['length' => 3, 'code' => '904', 'label' => 'HUMAN RESOURCE / PERSONNEL DEPARTMENT', 'account' => '904 100'],
        ['length' => 3, 'code' => '905', 'label' => 'MANAGEMENT INFORMATION SYSTEM DEPARTMENT', 'account' => '905 100'],
        ['length' => 3, 'code' => '906', 'label' => 'OFFICE OF THE PRESIDENT', 'account' => '906 100'],
        ['length' => 4, 'code' => '1000', 'label' => 'EXECUTIVE EXPENSES', 'account' => '1000 000'],
        ['length' => 4, 'code' => '1100', 'label' => 'CENTRAL SERVICES', 'account' => '1100 000'],
    ];

    private $jvHelper;
    private $dateHelper;
    private $auth;
    private $dateToday;


    use GeneratesEncodedEdited;
    public function __construct(
        private RrfExtractionService $rrfExtractionService,
        private ReverseJvService $reverseJvService,
        private TransferExpenseService $transferExpenseService,
        private TakeUpSharingService $takeUpSharingService,
        private TakeUpExpenseService $takeUpExpenseService,
        JVHelperCtrl $jvHelper
    ) {
        $this->dateToday = date('Y-m-d');
        $this->dateHelper = new DateHelperCtrl();
        $this->jvHelper = $jvHelper;
        $this->auth = new UsersController();
    }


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
                'jvhead.temporaryjv',
                'branch.BrLoc as branchLocation'
            );

        $query->where(function ($query) {
            $query->whereNull('jvhead.cancelled')
                ->orWhere('jvhead.cancelled', '<>', 1);
        });

        if (isset($request->brcode) && trim($request->brcode) != '') {
            $query->where('jvhead.brcode', '=', $request->brcode);
        } elseif (!empty($branchCodes)) {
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

        if ($allJvData->isEmpty()) {
            return response()->json([]);
        }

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
                'jvhead.temporaryjv',
                'branch.BrLoc as branchLocation'
            )
            ->where('jvhead.jvnumber', $jvNumber)
            ->where('jvhead.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
            ->first();

        if (!$jvData) {
            return response()->json([
                'message' => 'JV not found',
                'data' => null
            ], 404);
        }

        return response()->json($jvData);
    }

    public function checkJvExists(Request $request)
    {
        $request->validate([
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
        ]);

        $branch = LBBranch::where('BrLoc', $request->brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $request->brcode;

        $exists = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $request->jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'JV Number already exists for the selected branch.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'JV Number is available.',
        ]);
    }

    /**
     * Save a new JV header/body and move any detail rows into the final detail table.
     */
    public function saveJvData(Request $request)
    {
        if ($request->has('entryAccounts')) {
            $request->merge([
                'entryAccounts' => $this->normalizeEntryAmounts(
                    $request->input('entryAccounts', []),
                    ['debit', 'credit']
                ),
            ]);
        }

        $entryAccountDetails = $this->requestEntryAccountDetails($request);

        if (!empty($entryAccountDetails)) {
            $request->merge([
                'entryAccountDetails' => $this->normalizeEntryAmounts(
                    $entryAccountDetails,
                    ['gross', 'debit', 'credit']
                ),
            ]);
        }

        $validator = Validator::make($request->all(), [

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

        ], [

            'brcode.required' => 'Branch code is required.',
            'jvdate.date_format' => 'JV Date must be YYYY/MM/DD format.',

            'particulars.required' => 'Particulars is required.',
            'preparedby.required' => 'Prepared By is required.',
            'approvedby.required' => 'Approved By is required.',
            'checkedby.required' => 'Checked By is required.',
            'entryAccounts.required' => 'Please add at least one account entry.',
            'entryAccounts.min' => 'Please add account entry.',
            'entryAccounts.*.acctcode.required' => 'Account code is required.',
            'entryAccounts.*.acctname.required' => 'Account name is required.',

        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
                'debug' => [
                    'received_payload' => $request->all(),
                ]
            ], 422);
        }

        $brcode = $request->brcode;

        $branch = LBBranch::where('BrLoc', $brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $brcode;

        $jvnumber = $request->jvnumber;

        $entryAccounts = $request->entryAccounts;
        $generatedDetailSubmit = $this->isGeneratedDetailSubmit($request);
        $transferExpenseSubmit = $this->isTransferExpenseSubmit($request);
        $this->validateEntryAccounts($entryAccounts);

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($entryAccounts as $account) {
            $totalDebit  += $this->normalizeAmount($account['debit'] ?? 0);
            $totalCredit += $this->normalizeAmount($account['credit'] ?? 0);
        }

        $totalDebit  = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if ($totalDebit !== $totalCredit) {
            return response()->json([
                'success' => false,
                'message' => "Debit and Credit totals are not balanced. Debit: {$totalDebit}, Credit: {$totalCredit}",
                'errors' => [
                    'entryAccounts' => [
                        "Total debit ({$totalDebit}) must equal total credit ({$totalCredit})."
                    ],
                ],
            ], 422);
        }

        $existingJV = JvDvHead::where('jvnumber', $jvnumber)
            ->where('brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->first();

        if ($existingJV) {
            return response()->json([
                'success' => false,
                'message' => 'JV already exist.'
            ], 409);
        }

        if (
            $transferExpenseSubmit
            && empty($request->input('entryAccountDetails', []))
        ) {
            $request->merge([
                'entryAccountDetails' => $this->rebuildTransferExpenseDetails(
                    $brcode,
                    $request->bookdate
                ),
            ]);
        }

        $encoded = $this->generateEncodedEdited($request->empid);
        $temporaryJv = $request->input('temporaryjv', 1);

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

                'encoded' => $encoded,
                'edited' => $request->edited,

                'dvbrcode' => $brcode,
                'transtype' => $request->transtype,
                'canceldv' => $request->canceldv,
                'prevjv' => $request->prevjv,
                'temporaryjv' => $temporaryJv,

                'referenceDoc' => $request->referenceDoc,
                'referenceNo' => $request->referenceNo,
                'supplier' => $request->supplier,
            ];

            JvDvHead::create($jvdvhead);

            foreach ($entryAccounts as $account) {
                JvDvBody::create([
                    'brcode'   => $brcode,
                    'jvnumber' => $jvnumber,
                    'acctcode' => $account['acctcode'],
                    'acctname' => $account['acctname'],
                    'debit'    => $this->normalizeAmount($account['debit'] ?? 0),
                    'credit'   => $this->normalizeAmount($account['credit'] ?? 0),
                    'remarks'  => $account['remarks'] ?? null,
                ]);
            }

            // $this->saveJvBodyToBodyDetail($brcode, $jvnumber);

            $this->saveJvSharingRows(
                $brcode,
                $jvnumber,
                $request->input('shareArray', []),
                $request->empid
            );

            if (intval($temporaryJv) === 0) {
                $this->tagCancelledDvCheck(
                    $brcode,
                    $jvnumber,
                    $request->bank,
                    $request->checkno,
                    $request->input('canceldv') ?: $request->dvnumber,
                    $encoded
                );
            }

            if (
                $generatedDetailSubmit
                && empty($request->input('entryAccountDetails', []))
            ) {
                throw new \Exception('Generated JV details were not available for saving.');
            }

            if ($generatedDetailSubmit) {
                $this->saveJvBodyDetails(
                    $brcode,
                    $jvnumber,
                    $request->input('entryAccountDetails', [])
                );

                JvDvDetail::where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->delete();
            } else {
                $this->saveJvDvDetailToBodyDetail(
                    $brcode,
                    $jvnumber
                );
            }

            // Generated details already contain every source line. Legacy shares
            // must not append account totals alongside those detailed rows.
            if ($transferExpenseSubmit && !$generatedDetailSubmit) {
                $this->saveTransferExpenseShareBodyDetails(
                    $brcode,
                    $jvnumber,
                    $request->input('shareArray', [])
                );
            }


            // JV 04/05 transfer details may need the body control row to keep
            // detail print totals aligned with the main JV body.
            $this->appendMissingJvBodyDetailControlRows($brcode, $jvnumber);

            // Don't remove entries for print of Unrealized gross profit journal voucher
            // JVDvAr::where('brcode', $brcode)
            //     ->where('jvnumber', $jvnumber)
            //     ->delete();

            // Mark selected SIDR rows after the JV is saved.
            $this->tagSidrEntriesForJv($request, $brcode, $jvnumber);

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
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function extractRrf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'rrfno' => ['required', 'string', 'max:30'],
            'dvno' => ['nullable', 'string', 'max:30'],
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
                trim($validated['dvno'] ?? '')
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
            $payload = $this->reverseJvService->extract($validated);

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

    public function printJV(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'jvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $brcode = trim($request->brcode);
        $jvnumber = trim($request->jvnumber);

        $head = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.*',
                'branch.BrLoc as branchLocation',
                'branch.BusName as branchName',
                'branch.BrAddress as branchAddress',
                'branch.company'
            )
            ->where('jvhead.jvnumber', $jvnumber)
            ->where('jvhead.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'JV not found.'], 404);
        }

        $coaGroup = strtoupper(trim($head->company ?? ''));

        if ($coaGroup === 'EGMPC') {
            $coaGroup = 'GARDENS';
        }

        $coa = CentralCOA::query()
            ->select(
                'acctcode',
                'eg_group',
                DB::raw('MAX(acctname) as acctname')
            )
            ->where('eg_group', $coaGroup)
            ->groupBy('acctcode', 'eg_group');

        $body = JvDvBody::from('tJvDvBody as entries')
            ->leftJoinSub($coa, 'coa', function ($join) {
                $join->on('entries.acctcode', '=', 'coa.acctcode');
            })
            ->select(
                'entries.acctcode',
                DB::raw('COALESCE(coa.acctname, entries.acctname) as acctname'),
                'entries.debit',
                'entries.credit',
                'entries.uniqueid'
            )
            ->where('entries.jvnumber', $jvnumber)
            ->where('entries.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('entries.cancelled')
                    ->orWhere('entries.cancelled', '<>', 1);
            })
            ->orderByRaw('CASE WHEN COALESCE(entries.debit, 0) > 0 THEN 0 ELSE 1 END')
            ->orderBy('uniqueid', 'asc')
            ->get()
            ->toArray();


        if (count($body) == 0) {
            return response()->json(['message' => 'No Data Found'], 400);
        }

        $references = collect([
            trim($head->dvnumber ?? '') !== '' ? 'DV#' . trim($head->dvnumber) : '',
            trim($head->checkno ?? '') !== '' ? 'CHECK#' . trim($head->checkno) : '',
            trim($head->rrfnumber ?? '') !== '' ? 'RRF#' . trim($head->rrfnumber) : '',
        ])->filter()->implode(' ');

        $particulars = trim($head->particulars ?? '');

        if ($references !== '') {
            $particulars .= ' (REFERENCE: ' . $references . ')';
        }

        $branchName = $head->branchName ?: $head->branchLocation;
        $branchNameParts = explode('-', (string) $branchName);

        if (isset($branchNameParts[1])) {
            $branchName = trim($branchNameParts[0] ?? '');
        }

        $branchLocation = $head->branchLocation;
        $branchLocationParts = explode('-', (string) $branchLocation);

        if (isset($branchLocationParts[1])) {
            $branchLocation = trim($branchLocationParts[1] ?? '');
        }
        $header = (object) [
            'jvnumber' => $head->jvnumber,
            'bookdate' => $head->bookdate ? date('d-M-Y', strtotime($head->bookdate)) : '',
            'jvdate' => $head->jvdate ? date('d-M-Y', strtotime($head->jvdate)) : '',
            'particulars' => $particulars,
            'branchName' => $branchName,
            'branchLocation' => $branchLocation,
            'branchAddress' => $head->branchAddress,
            'company' => $head->company,
            'draftLabel' => intval($head->posted) === 0 && intval($head->temporaryjv) === 1 ? 'D R A F T' : '',
            'cancelledLabel' => intval($head->cancelled) === 1 ? 'C A N C E L L E D' : '',
            'dateprinted' => date('M d, Y h:i A'),
        ];

        if ($header->cancelledLabel !== '') {
            $header->draftLabel = '';
        }

        $signatories = (object) [
            'preparedby' => trim(strtoupper($head->preparedby ?? '')),
            'checkedby' => trim(strtoupper($head->checkedby ?? '')),
            'approvedby' => trim(strtoupper($head->approvedby ?? '')),
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.JV.jv',
            ['header' => $header, 'body' => $body, 'signatories' => $signatories]
        )->setPaper('a4', 'portrait');

        return $pdf->stream('jv_' . $brcode . '_' . $jvnumber . '.pdf');
    }


    public function printJvAr(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'jvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $brcode = trim($request->brcode);
        $jvnumber = trim($request->jvnumber);

        $head = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'jvhead.brcode',
                '=',
                'branch.BrCode'
            )
            ->select(
                'jvhead.*',
                'branch.BrLoc as branchLocation',
                'branch.BusName as branchName',
                'branch.BrAddress as branchAddress',
                'branch.company'
            )
            ->where('jvhead.jvnumber', $jvnumber)
            ->where('jvhead.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'JV not found.'], 404);
        }

        $coaGroup = strtoupper(trim($head->company ?? ''));

        if ($coaGroup === 'EGMPC') {
            $coaGroup = 'GARDENS';
        }

        $coa = CentralCOA::query()
            ->select(
                'acctcode',
                'eg_group',
                DB::raw('MAX(acctname) as acctname')
            )
            ->where('eg_group', $coaGroup)
            ->groupBy('acctcode', 'eg_group');

        $rows = JVDvAr::from('tJvDvAr as ar')
            ->leftJoinSub($coa, 'coa', function ($join) {
                $join->on('ar.acctcode', '=', 'coa.acctcode');
            })
            ->select(
                'ar.acctcode',
                DB::raw('COALESCE(coa.acctname, ar.acctname) as acctname'),
                'ar.contractnumber',
                'ar.contractyear',
                'ar.areaid',
                'ar.debit',
                'ar.credit',
                'ar.uid',
                'jvhead.jvnumber',
                'jvhead.dvnumber',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation',
                'branch.BusName as branchName',
                'branch.company'
            )
            ->leftJoin('tJvDvHead as jvhead', function ($join) {
                $join->on('ar.brcode', '=', 'jvhead.brcode')
                    ->on('ar.jvnumber', '=', 'jvhead.jvnumber');
            })
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'ar.brcode',
                '=',
                'branch.BrCode'
            )
            ->where('ar.jvnumber', $jvnumber)
            ->where('ar.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
            ->where(function ($query) {
                $query->whereNull('ar.cancelled')
                    ->orWhere('ar.cancelled', '<>', 1);
            })
            ->orderByRaw('CASE WHEN COALESCE(ar.debit, 0) > 0 THEN 0 ELSE 1 END')
            ->orderBy('ar.uid')
            ->get();

        if ($rows->isEmpty()) {
            return response()->json(['message' => 'No JV AR data found.'], 404);
        }

        $head = $rows->first();

        $body = $rows
            ->map(function ($row) {
                return [
                    'acctcode' => trim($row->acctcode ?? ''),
                    'acctname' => trim($row->acctname ?? ''),
                    'contractnumber' => trim($row->contractnumber ?? ''),
                    'contractyear' => trim($row->contractyear ?? ''),
                    'areaid' => trim($row->areaid ?? ''),
                    'debit' => round(floatval($row->debit ?? 0), 2),
                    'credit' => round(floatval($row->credit ?? 0), 2),
                    'dvnumber' => trim($row->dvnumber ?? ''),
                ];
            })
            ->toArray();

        $branchName = $head->branchName ?: $head->branchLocation;
        $branchNameParts = explode('-', (string) $branchName);

        if (isset($branchNameParts[1])) {
            $branchName = trim($branchNameParts[0] ?? '');
        }

        $branchLocation = $head->branchLocation;
        $branchLocationParts = explode('-', (string) $branchLocation);

        if (isset($branchLocationParts[1])) {
            $branchLocation = trim($branchLocationParts[1] ?? '');
        }

        $header = (object) [
            'jvnumber' => $head->jvnumber,
            'branchName' => $branchName,
            'branchLocation' => $branchLocation,
            'company' => $head->company,
            'draftLabel' => '',
            'cancelledLabel' => intval($head->cancelled) === 1 ? 'C A N C E L L E D' : '',
            'dateprinted' => date('M d, Y h:i A'),
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.JV.jvar',
            [
                'header' => $header,
                'body' => $body
            ]
        )->setPaper('a4', 'portrait');

        return $pdf->stream('jvar_' . $brcode . '_' . $jvnumber . '.pdf');
    }
    public function printJvDetail(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'jvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $brcode = trim($request->brcode);
        $jvnumber = trim($request->jvnumber);

        $coaGroup = strtoupper(trim($head->company ?? ''));

        if ($coaGroup === 'EGMPC') {
            $coaGroup = 'GARDENS';
        }

        $coa = CentralCOA::query()
            ->select(
                'acctcode',
                'eg_group',
                DB::raw('MAX(acctname) as acctname')
            )
            ->where('eg_group', $coaGroup)
            ->groupBy('acctcode', 'eg_group');

        $rows = JvDvBodyDetail::from('tJvDvBodyDetail as detail')
            ->leftJoin('tJvDvHead as jvhead', function ($join) {
                $join->on('detail.brcode', '=', 'jvhead.brcode')
                    ->on('detail.jvnumber', '=', 'jvhead.jvnumber');
            })
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'detail.brcode',
                '=',
                'branch.BrCode'
            )
            ->leftJoinSub($coa, 'coa', function ($join) {
                $join->on('detail.acctcode', '=', 'coa.acctcode');
            })
            ->select(
                'detail.acctcode',
                DB::raw('COALESCE(coa.acctname, detail.acctname) as acctname'),
                'detail.taxpayer',
                'detail.debit',
                'detail.credit',
                'detail.uid',
                'jvhead.jvnumber',
                'jvhead.dvnumber',
                'jvhead.cancelled',
                'jvhead.transtype',
                'branch.BrLoc as branchLocation',
                'branch.BusName as branchName',
                'branch.company'
            )
            ->where('detail.jvnumber', $jvnumber)
            ->where('detail.brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
            ->where(function ($query) {
                $query->whereNull('detail.cancelled')
                    ->orWhere('detail.cancelled', '<>', 1);
            })
            ->orderByRaw('CASE WHEN COALESCE(detail.debit, 0) > 0 THEN 0 ELSE 1 END')
            ->orderBy('detail.uid')
            ->get();

        if ($rows->isEmpty()) {
            return response()->json(['message' => 'No JV detail data found.'], 404);
        }

        $head = $rows->first();
        $totalDebit = round(floatval($rows->sum('debit')), 2);
        $totalCredit = round(floatval($rows->sum('credit')), 2);

        if ($totalDebit !== $totalCredit) {
            $difference = round(abs($totalDebit - $totalCredit), 2);
            $missingSide = $totalDebit < $totalCredit ? 'debit' : 'credit';

            $bodyQuery = DB::connection('tfinance')
                ->table('tJvDvBody')
                ->where('jvnumber', $jvnumber)
                ->where('brcode', $brcode)
                ->where(function ($query) {
                    $query->whereNull('cancelled')
                        ->orWhere('cancelled', '<>', 1);
                });

            $bodyQuery->whereRaw("ROUND(COALESCE({$missingSide}, 0), 2) = ?", [$difference]);

            $balancingRow = $bodyQuery->first();

            if (!empty($balancingRow)) {
                $rows->push((object) [
                    'acctcode' => $balancingRow->acctcode,
                    'acctname' => $balancingRow->acctname,
                    'taxpayer' => '',
                    'debit' => round(floatval($balancingRow->debit ?? 0), 2),
                    'credit' => round(floatval($balancingRow->credit ?? 0), 2),
                    'dvnumber' => $head->dvnumber,
                ]);
            }
        }

        $body = $rows
            ->map(function ($row) {
                return [
                    'acctcode' => trim($row->acctcode ?? ''),
                    'acctname' => trim($row->acctname ?? ''),
                    'taxpayer' => trim($row->taxpayer ?? ''),
                    'debit' => round(floatval($row->debit ?? 0), 2),
                    'credit' => round(floatval($row->credit ?? 0), 2),
                    'dvnumber' => trim($row->dvnumber ?? ''),
                ];
            })
            ->toArray();

        $branchName = $head->branchName ?: $head->branchLocation;
        $branchNameParts = explode('-', (string) $branchName);

        if (isset($branchNameParts[1])) {
            $branchName = trim($branchNameParts[0] ?? '');
        }

        $branchLocation = $head->branchLocation;
        $branchLocationParts = explode('-', (string) $branchLocation);

        if (isset($branchLocationParts[1])) {
            $branchLocation = trim($branchLocationParts[1] ?? '');
        }

        $header = (object) [
            'jvnumber' => $head->jvnumber,
            'branchName' => $branchName,
            'branchLocation' => $branchLocation,
            'company' => $head->company,
            'draftLabel' => '',
            'cancelledLabel' => intval($head->cancelled) === 1 ? 'C A N C E L L E D' : '',
            'dateprinted' => date('M d, Y h:i A'),
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.JV.jvdetail',
            ['header' => $header, 'body' => $body]
        )->setPaper('a4', 'portrait');

        return $pdf->stream('jvdetail_' . $brcode . '_' . $jvnumber . '.pdf');
    }
    public function printJvDvTransfer(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'jvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $brcode = trim($request->brcode);
        $jvnumber = trim($request->jvnumber);
        $jvParts = explode('-', $jvnumber);
        $period = '';

        if (count($jvParts) >= 2) {
            $period = strtoupper(date('F Y', strtotime(intval($jvParts[1]) . '/1/' . intval($jvParts[0]))));
        }

        $branch = LBBranch::query()
            ->select('BrLoc as branchLocation', 'BusName as branchName', 'BrAddress as branchAddress')
            ->where('BrCode', $brcode)
            ->first();

        $headExists = JvDvHead::query()
            ->where('jvnumber', $jvnumber)
            ->where('brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->exists();

        if (!$headExists) {
            return response()->json(['message' => 'JV not found for transfer print.'], 404);
        }

        $sharingRowsQuery = JvDvsharing::from('tJvDvSharing as sharing')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'sharing.brcode', '=', 'branch.BrCode')
            ->select(
                'sharing.brcode',
                'branch.BrLoc as branchLocation',
                'sharing.acctcode',
                'sharing.acctname',
                'sharing.debit',
                'sharing.credit'
            )
            ->where('sharing.source', $brcode)
            ->where('sharing.jvno', $jvnumber);

        $sharingRowsFlat = JvDvsharing::applyCancelledFilter($sharingRowsQuery, 'sharing.cancelled')
            ->orderBy('sharing.brcode')
            ->orderBy('sharing.acctcode')
            ->get();

        if ($sharingRowsFlat->isEmpty()) {
            return response()->json(['message' => 'No JV transfer data found.'], 404);
        }

        $branches = $sharingRowsFlat
            ->map(function ($row) {
                return (object) [
                    'brcode' => $row->brcode,
                    'branchLocation' => $row->branchLocation,
                ];
            })
            ->unique(function ($row) {
                return trim($row->brcode ?? '');
            })
            ->sortBy(function ($row) {
                return trim($row->brcode ?? '');
            })
            ->values();

        $accountTotalsQuery = JvDvsharing::from('tJvDvSharing')
            ->select('acctcode', DB::raw('SUM(debit - credit) as amount'))
            ->where('source', $brcode)
            ->where('jvno', $jvnumber);

        $accountTotals = JvDvsharing::applyCancelledFilter($accountTotalsQuery)
            ->groupBy('acctcode')
            ->pluck('amount', 'acctcode');

        $sharingRows = $sharingRowsFlat->groupBy(function ($row) {
            return trim($row->brcode ?? '');
        });

        $pages = [];

        foreach ($branches as $transferBranch) {
            $rows = $sharingRows->get(trim($transferBranch->brcode ?? ''), collect());

            $sections = [];
            $branchShareTotal = 0;
            $branchGrandTotal = 0;

            foreach (self::TRANSFER_DEPARTMENTS as $department) {
                $sectionRows = [];
                $sectionShareTotal = 0;
                $sectionGrandTotal = 0;

                foreach ($rows as $row) {
                    $acctcode = trim($row->acctcode ?? '');

                    if (substr($acctcode, 0, $department['length']) !== $department['code']) {
                        continue;
                    }

                    $share = round(floatval($row->debit ?? 0) - floatval($row->credit ?? 0), 2);
                    $grandTotal = round(floatval($accountTotals->get($acctcode, 0)), 2);
                    $sectionShareTotal += $share;
                    $sectionGrandTotal += $grandTotal;
                    $branchShareTotal += $share;
                    $branchGrandTotal += $grandTotal;

                    $sectionRows[] = [
                        'acctname' => strtoupper(trim($row->acctname ?? '')),
                        'share' => $share,
                        'total' => $grandTotal,
                    ];
                }

                if (count($sectionRows) > 0) {
                    $sections[] = [
                        'label' => $department['label'] . ' (' . $department['account'] . ')',
                        'rows' => $sectionRows,
                        'shareTotal' => $sectionShareTotal,
                        'grandTotal' => $sectionGrandTotal,
                    ];
                }
            }

            $pages[] = [
                'branchName' => strtoupper(trim($transferBranch->branchLocation ?? '')),
                'sections' => $sections,
                'shareTotal' => $branchShareTotal,
                'grandTotal' => $branchGrandTotal,
            ];
        }

        // Local transfers retain the original JV debit and credit amounts.
        // Sharing rows contain net amounts and cannot recover both sides.
        if ($brcode !== '003' && $branches->count() === 1) {
            $activeRows = function ($model) use ($brcode, $jvnumber) {
                return $model::query()
                    ->where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->where(function ($query) {
                        $query->whereNull('cancelled')->orWhere('cancelled', '<>', 1);
                    })
                    ->orderBy('acctcode')
                    ->get();
            };
            $details = $activeRows(JvDvBodyDetail::class);
            if ($details->isEmpty()) {
                return response()->json(['message' => 'No JV detail data found for transfer print.'], 404);
            }
            $pages = [$this->buildLocalTransferPage(
                $details,
                $activeRows(JvDvBody::class),
                $pages[0]['branchName']
            )];
        }

        $header = (object) [
            'branchName' => strtoupper(trim($branch->branchName ?? '')),
            'branchLocation' => strtoupper(trim($branch->branchLocation ?? '')),
            'branchAddress' => strtoupper(trim($branch->branchAddress ?? '')),
            'period' => $period,
            'jvnumber' => $jvnumber,
            'dateprinted' => date('F j, Y'),
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.JV.jvdvtransfer',
            ['header' => $header, 'pages' => $pages]
        )->setPaper('a4', 'portrait');

        return $pdf->stream('jvdvtransfer_' . $brcode . '_' . $jvnumber . '.pdf');
    }

    private function buildLocalTransferPage($details, $body, string $branchName): array
    {
        $rows = collect($details)->values();
        // Include the actual advances counterpart, but not the expense controls
        // whose amounts are already represented by the detailed expense rows.
        foreach ($body as $row) {
            $code = trim($row->acctcode ?? '');
            if (
                !preg_match('/^(90[1-7]|900|1000|1100)/', $code)
                && !$rows->contains(fn($detail) => trim($detail->acctcode ?? '') === $code)
            ) {
                $rows->push($row);
            }
        }

        $sections = [];
        $remaining = $rows;
        foreach (self::TRANSFER_DEPARTMENTS as $department) {
            $matches = $remaining->filter(fn($row) =>
            substr(trim($row->acctcode ?? ''), 0, $department['length']) === $department['code']);
            if ($matches->isNotEmpty()) {
                $sections[] = $this->localTransferSection(
                    $department['label'] . ' (' . $department['account'] . ')',
                    $matches
                );
                $remaining = $remaining->diffKeys($matches);
            }
        }
        if ($remaining->isNotEmpty()) {
            $sections[] = $this->localTransferSection('OTHER JV ACCOUNTS', $remaining);
        }

        return [
            'branchName' => $branchName,
            'debitCredit' => true,
            'sections' => $sections,
            'debitTotal' => round($rows->sum('debit'), 2),
            'creditTotal' => round($rows->sum('credit'), 2),
        ];
    }

    private function localTransferSection(string $label, $rows): array
    {
        return [
            'label' => $label,
            'rows' => $rows->map(fn($row) => [
                'acctname' => trim($row->acctcode ?? '') . ' - ' . strtoupper(trim($row->acctname ?? '')),
                'debit' => round(floatval($row->debit ?? 0), 2),
                'credit' => round(floatval($row->credit ?? 0), 2),
            ])->values()->all(),
            'debitTotal' => round($rows->sum('debit'), 2),
            'creditTotal' => round($rows->sum('credit'), 2),
        ];
    }

    public function printJvDvTransferSummary(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'jvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $brcode = trim($request->brcode);
        $jvnumber = trim($request->jvnumber);

        if (substr($jvnumber, -3) !== '-05') {
            return response()->json(['message' => 'JV transfer summary is only available for JV numbers ending in -05.'], 404);
        }

        $printableBranches = ['003', '011'];

        if (!in_array($brcode, $printableBranches, true)) {
            return response()->json(['message' => 'JV transfer summary is only available for branch 003 and branch 011.'], 404);
        }

        $head = JvDvHead::query()
            ->where('jvnumber', $jvnumber)
            ->where('brcode', $brcode)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'JV not found for transfer summary.'], 404);
        }

        $bookDateValue = trim((string) ($head->bookdate ?? ''));

        if ($bookDateValue === '') {
            $bookDateValue = substr($jvnumber, 0, 7) . '-01';
        }

        $bookDateForCutoff = Carbon::parse($bookDateValue);
        $branch011CutoffDate = Carbon::create($bookDateForCutoff->year, 7, 31)->endOfDay();

        if ($brcode === '011' && $bookDateForCutoff->greaterThan($branch011CutoffDate)) {
            return response()->json(['message' => 'JV transfer summary for branch 011 is only available for July 31 or earlier.'], 404);
        }

        $bookdate = substr($jvnumber, 0, 7);
        $jvParts = explode('-', $jvnumber);
        $period = '';

        if (count($jvParts) >= 2) {
            $period = strtoupper(date('F Y', strtotime(intval($jvParts[1]) . '/1/' . intval($jvParts[0]))));
        }

        $branch = LBBranch::query()
            ->select('BrLoc as branchLocation', 'BusName as branchName', 'BrAddress as branchAddress')
            ->where('BrCode', $brcode)
            ->first();

        $branches = JvDvsharing::transferSummaryBranches($brcode, $bookdate);

        if ($branches->isEmpty()) {
            return response()->json(['message' => 'No JV transfer summary branch data found.'], 404);
        }

        $accountRows = JvDvsharing::transferSummaryAccounts($brcode, $bookdate);

        if ($accountRows->isEmpty()) {
            return response()->json(['message' => 'No JV transfer summary account data found.'], 404);
        }

        $amounts = JvDvsharing::transferSummaryAmounts($brcode, $bookdate);

        $departmentLabels = collect(self::TRANSFER_DEPARTMENTS)->pluck('label', 'code')->all();

        $sectionsByCode = [];
        $grandTotals = [];

        foreach ($branches as $summaryBranch) {
            $grandTotals[trim($summaryBranch->brcode ?? '')] = 0;
        }

        foreach ($accountRows as $account) {
            $acctcode = trim($account->acctcode ?? '');
            $departmentCode = explode(' ', $acctcode)[0] ?? '';

            if (!isset($departmentLabels[$departmentCode])) {
                continue;
            }

            if (!isset($sectionsByCode[$departmentCode])) {
                $sectionsByCode[$departmentCode] = [
                    'code' => $departmentCode,
                    'label' => $departmentLabels[$departmentCode],
                    'rows' => [],
                    'totals' => array_fill_keys(array_keys($grandTotals), 0),
                    'total' => 0,
                ];
            }

            $rowAmounts = [];
            $rowTotal = 0;

            foreach ($branches as $summaryBranch) {
                $branchCode = trim($summaryBranch->brcode ?? '');
                // Use gross expense debits consistently for details and totals.
                $amount = round(floatval($amounts->get($branchCode . '|' . $acctcode)->debit_amount ?? 0), 2);

                $rowAmounts[$branchCode] = $amount;
                $rowTotal += $amount;
                $sectionsByCode[$departmentCode]['totals'][$branchCode] += $amount;
                $sectionsByCode[$departmentCode]['total'] += $amount;
                $grandTotals[$branchCode] += $amount;
            }

            $sectionsByCode[$departmentCode]['rows'][] = [
                'acctname' => strtoupper(trim($account->acctname ?? '')),
                'amounts' => $rowAmounts,
                'total' => $rowTotal,
            ];
        }

        $sections = array_values(array_filter($sectionsByCode, function ($section) {
            return count($section['rows']) > 0;
        }));

        if (count($sections) === 0) {
            return response()->json(['message' => 'No JV transfer summary data found.'], 404);
        }

        $header = (object) [
            'branchName' => strtoupper(trim($branch->branchName ?? 'ETERNAL GARDENS MEMORIAL PARK CORPORATION')),
            'branchLocation' => strtoupper(trim($branch->branchLocation ?? '')),
            'branchAddress' => strtoupper(trim($branch->branchAddress ?? '')),
            'period' => $period,
            'dateprinted' => date('F j, Y'),
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.JV.jvdvtransfersummary',
            [
                'header' => $header,
                'branches' => $branches,
                'sections' => $sections,
                'grandTotals' => $grandTotals,
                'grandTotal' => array_sum($grandTotals),
            ]
        )->setPaper('a4', 'portrait');

        return $pdf->stream('jvdvtransfersummary_' . $brcode . '_' . $jvnumber . '.pdf');
    }
    // Detailed entry, save in JvDvAr
    public function saveJvBodyDetail($entryData, $account, $brcode)
    {
        $detailData = array_merge($entryData, [
            'brcode' => $brcode,
            'gross' => $account['gross'] ?? 0,
            'tin' => $account['tin'] ?? null,
            'taxpayer' => $account['taxpayer'] ?? null,
            'details' => $account['details'] ?? null,
            'atc_code' => $account['atc_code'] ?? null,
            'cancelled' => 0,
            'canceldate' => null,
        ]);

        return JvDvDetail::create($detailData);
    }


    public function fetchJvAccount($jvNumber, $brcode)
    {
        $entryAccounts = JvDvBody::where('jvnumber', $jvNumber)
            ->where('brcode', $brcode)
            ->get();

        return response()->json($entryAccounts);
    }

    public function fetchJvBodyDetails(Request $request)
    {
        $validation = $this->validateJvDetailFetch($request);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $details = $this->getJvBodyDetails($request->brcode, $request->jvnumber);

        return response()->json([
            'success' => true,
            'payees' => [],
            'account' => $details,
            'entryAccountDetails' => $details,
            'jvbodyDetails' => $details,
            'bodyDetail' => $details,
            'details' => $details,
        ]);
    }

    public function fetchCompleteJvDetails(Request $request)
    {
        $validation = $this->validateJvDetailFetch($request);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $details = $this->getJvBodyDetails($request->brcode, $request->jvnumber);

        return response()->json([
            'payees' => [],
            'account' => $details,
            'bodyDetail' => $details,
            'entryAccountDetails' => $details,
            'jvbodyDetails' => $details,
            'details' => $details,
        ], 200);
    }

    public function fetchJvArDetails(Request $request)
    {
        $validation = $this->validateJvDetailFetch($request);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $details = $this->getJvArDetails($request->brcode, $request->jvnumber);

        return response()->json([
            'success' => true,
            'entryArDetails' => $details,
            'jvdvarDetails' => $details,
            'contractDetails' => $details,
            'ugpDetails' => $details,
            'arDetails' => $details,
        ]);
    }

    public function fetchCompleteJvArDetails(Request $request)
    {
        $validation = $this->validateJvDetailFetch($request);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $details = $this->getJvArDetails($request->brcode, $request->jvnumber);

        return response()->json([
            'entryArDetails' => $details,
            'jvdvarDetails' => $details,
            'contractDetails' => $details,
            'ugpDetails' => $details,
            'arDetails' => $details,
        ], 200);
    }

    public function fetchJvData($brcode, $jvnumber)
    {
        $editable = $this->validateJvEditable($brcode, $jvnumber);

        if (!$editable['success']) {
            return response()->json([
                'success' => false,
                'message' => $editable['message'],
            ], $editable['status']);
        }

        $jvhead = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'jvhead.brcode',
                '=',
                'branch.BrCode'
            )
            ->where('jvhead.brcode', $brcode)
            ->where('jvhead.jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('jvhead.cancelled')
                    ->orWhere('jvhead.cancelled', '<>', 1);
            })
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

        $jvhead->dvamount = number_format(
            (float) ($jvhead->dvamount ?? 0),
            2,
            '.',
            ''
        );

        $jvbody = JvDvBody::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->get();

        $entryAccounts = $jvbody->map(function ($body) {
            return [
                'brcode' => $body->brcode,
                'jvnumber' => $body->jvnumber,
                'acctcode' => $body->acctcode,
                'acctname' => $body->acctname,
                'debit' => number_format((float) $body->debit, 2, '.', ''),
                'credit' => number_format((float) $body->credit, 2, '.', ''),
                'remarks' => $body->remarks,
            ];
        });

        $jvbodyDetails = $this->getJvBodyDetails($brcode, $jvnumber);
        $jvArDetails = $this->getJvArDetails($brcode, $jvnumber);

        $jvhead->jvdate = $jvhead->jvdate
            ? Carbon::parse($jvhead->jvdate)->format('m/d/Y')
            : null;

        $jvhead->bookdate = $jvhead->bookdate
            ? Carbon::parse($jvhead->bookdate)->format('m/d/Y')
            : null;

        return response()->json([
            'success' => true,
            'head' => $jvhead,
            'entryAccounts' => $entryAccounts,
            'account' => $jvbodyDetails,
            'entryAccountDetails' => $jvbodyDetails,
            'jvbodyDetails' => $jvbodyDetails,
            'bodyDetail' => $jvbodyDetails,
            'details' => $jvbodyDetails,
            'entryArDetails' => $jvArDetails,
            'jvdvarDetails' => $jvArDetails,
            'contractDetails' => $jvArDetails,
            'ugpDetails' => $jvArDetails,
            'arDetails' => $jvArDetails,
        ]);
    }

    public function updateJvData(Request $request, $brcode, $jvnumber)
    {
        try {
            $editable = $this->validateJvEditable($brcode, $jvnumber);

            if (!$editable['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $editable['message'],
                ], $editable['status']);
            }

            if ($request->has('entryAccounts')) {
                $request->merge([
                    'entryAccounts' => $this->normalizeEntryAmounts(
                        $request->input('entryAccounts', []),
                        ['debit', 'credit']
                    ),
                ]);
            }

            $jvhead = $editable['head'];

            if ($request->has('entryAccounts')) {
                $this->validateEntryAccounts($request->entryAccounts);
            }

            $edited = $this->generateEncodedEdited($request->empid);

            DB::connection('tfinance')->transaction(function () use (
                $request,
                $jvhead,
                $brcode,
                $jvnumber,
                $edited,
            ) {

                JvDvHead::where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->update([
                        'jvdate'      => $request->jvdate,
                        'bookdate'    => $request->bookdate,
                        'particulars' => $request->particulars,
                        'dvnumber' => $request->dvnumber,
                        'dvamount' => $request->dvamount,
                        'bank' => $request->bank,
                        'checkno' => $request->checkno,
                        'preparedby'  => $request->preparedby,
                        'approvedby'  => $request->approvedby,
                        'checkedby'   => $request->checkedby,
                        'supplier' => $request->supplier,
                        'transtype' => $request->transtype,
                        'edited' => $edited,
                    ]);

                $effectiveTemporaryJv = $request->has('temporaryjv')
                    ? $request->input('temporaryjv')
                    : $jvhead->temporaryjv;

                $cancelDvNumber = $request->input('canceldv')
                    ?: $request->input('dvnumber')
                    ?: $jvhead->canceldv
                    ?: $jvhead->dvnumber;

                $checkNo = $request->input('checkno') ?? $jvhead->checkno;

                if (
                    intval($effectiveTemporaryJv) === 0
                    && $this->hasCancelledDvCheckTarget($checkNo, $cancelDvNumber)
                ) {
                    $this->tagCancelledDvCheck(
                        $brcode,
                        $jvnumber,
                        $request->input('bank') ?? $jvhead->bank,
                        $checkNo,
                        $cancelDvNumber,
                        $edited
                    );
                }

                if ($request->has('entryAccounts')) {
                    JvDvBody::where('brcode', $brcode)
                        ->where('jvnumber', $jvnumber)
                        ->delete();

                    foreach ($request->entryAccounts as $entry) {
                        JvDvBody::create([
                            'brcode'    => $brcode,
                            'jvnumber'  => $jvnumber,
                            'acctcode'  => $entry['acctcode'],
                            'acctname'  => $entry['acctname'],
                            'debit'     => $this->normalizeAmount($entry['debit'] ?? 0),
                            'credit'    => $this->normalizeAmount($entry['credit'] ?? 0),
                            'remarks'   => $entry['remarks'] ?? null,
                        ]);
                    }
                }

                if ($request->has('shareArray')) {
                    $this->saveJvSharingRows(
                        $brcode,
                        $jvnumber,
                        $request->input('shareArray', []),
                        $request->empid
                    );
                }

                if ($request->has('entryAccountDetails')) {
                    JvDvBodyDetail::where('brcode', $brcode)
                        ->where('jvnumber', $jvnumber)
                        ->delete();

                    $this->saveJvBodyDetails(
                        $brcode,
                        $jvnumber,
                        $request->input('entryAccountDetails', [])
                    );
                    // Keep update behavior consistent with new JV save.
                    $this->appendMissingJvBodyDetailControlRows($brcode, $jvnumber);
                }
            });

            return $this->fetchJvData($brcode, $jvnumber);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => "Failed to update JV# {$jvnumber}.",
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function validateJvEditable(string $brcode, string $jvnumber): array
    {
        $cutoff = $this->jvHelper->checkCutoffPosted($brcode, $jvnumber);

        if (!$cutoff['success']) {
            return [
                'success' => false,
                'message' => 'Already posted!',
                'status' => 400,
            ];
        }

        $jvhead = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where('cancelled', '=', 0)
            ->first();

        if (!$jvhead) {
            return [
                'success' => false,
                'message' => "JV# {$jvnumber} not found.",
                'status' => 404,
            ];
        }

        if (trim((string) ($jvhead->transtype ?? '')) !== '') {
            return [
                'success' => false,
                'message' => 'This JV is not editable.',
                'status' => 400,
            ];
        }

        if ((int) ($jvhead->cancelled ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'This JV is cancelled.',
                'status' => 400,
            ];
        }

        if ((int) ($jvhead->posted ?? 0) === 1) {
            return [
                'success' => false,
                'message' => 'This JV is already posted.',
                'status' => 400,
            ];
        }

        if ((float) ($jvhead->rrfnumber ?? 0) > 0) {
            return [
                'success' => false,
                'message' => 'Reason: extracted from RRF.',
                'status' => 400,
            ];
        }

        return [
            'success' => true,
            'head' => $jvhead,
        ];
    }


    public function postJV(Request $request)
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

        $result = $this->jvHelper->processPosting(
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

        $result = $this->jvHelper->processUnposting(
            $request->brcode,
            $request->jvnumber,
            $request->empid,
            $request->remarks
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

        $result = $this->jvHelper->processCancellation(
            $request->brcode,
            $request->jvnumber,
            $request->empid,
            $request->remarks
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400
        );
    }

    /*
     * Delete JV endpoint is disabled. Use Cancel for voiding JV transactions.

    public function deleteJV(Request $request)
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

        $result = $this->jvHelper->processDeletion(
            $request->brcode,
            $request->jvnumber,
            $request->empid,
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400

        );
    }


    public function getDVPreview
     */
    public function getDVPreview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ], [
            'dvnumber.required' => 'DV Number is required.',
            'brcode.required' => 'Branch Code is required.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }


        $request['dvnumber'] = str_pad(
            intval($request->dvnumber),
            8,
            "0",
            STR_PAD_LEFT
        );

        $dv = DVHead::where('dvnumber', $request->dvnumber)
            ->where('brcode', $request->brcode)
            ->first();

        if (!$dv) {
            return response()->json([
                'message' => 'DV not found!.'
            ], 404);
        }

        $dvCheck = DVCheckData::where('dvnumber', $request->dvnumber)
            ->where('brcode', $request->brcode)
            ->first();

        if (!$dvCheck) {
            return response()->json([
                'message' => 'DV not found in Check Data!.'
            ], 404);
        }

        $details = DVBody::select(
            'acctcode',
            'acctname',
            'debit',
            'credit'
        )
            ->where('dvnumber', $request->dvnumber)
            ->where('brcode', $request->brcode)
            ->get();

        return response()->json([
            'payee' => $dv->payee,
            'particulars' => $dv->particulars,
            'dvnumber' => $dvCheck->dvnumber,
            'details' => $details,
            'totalDebit' => $details->sum('debit'),
            'totalCredit' => $details->sum('credit'),

            // will ask first if need it for preview
            // 'bank' => $dvCheck->bank,
            // 'checkNumber' => $dvCheck->checknumber,
            // 'checkDate' => $dvCheck->checkdate,
            // 'checkAmount' => $dvCheck->checkamount,
        ]);
    }

    public function saveJvDvBodyDetail(Request $request)
    {
        if ($request->has('entryAccountDetails')) {
            $request->merge([
                'entryAccountDetails' => $this->normalizeEntryAmounts(
                    $request->input('entryAccountDetails', []),
                    ['gross', 'debit', 'credit']
                ),
            ]);
        }

        $validate = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'entryAccountDetails' => 'required|array|min:1',
            'entryAccountDetails.*.acctcode' => 'required|string',
            'entryAccountDetails.*.acctname' => 'required|string',
            'entryAccountDetails.*.taxpayer' => 'nullable|string',
            'entryAccountDetails.*.tin' => 'nullable|string',
            'entryAccountDetails.*.gross' => 'required',
            'entryAccountDetails.*.debit' => 'required',
            'entryAccountDetails.*.credit' => 'required',
        ], [
            'brcode.required' => 'Branch is required.',
            'jvdate.date_format' => 'JV Date must be YYYY/MM/DD format.',
            'entryAccountDetails.required' => 'Please add at least one account entry.',
            'entryAccountDetails.min' => 'Please add account entry.',
            'entryAccountDetails.*.acctcode.required' => 'Account code is required.',
            'entryAccountDetails.*.acctname.required' => 'Account name is required.',
            'entryAccountDetails.*.gross.required' => 'Gross is required.',
            'entryAccountDetails.*.debit.required' => 'Debit is required.',
            'entryAccountDetails.*.credit.required' => 'Credit is required.',
        ]);

        if ($validate->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validate->errors()->first(),
                'errors' => $validate->errors()
            ], 422);
        }

        $branch = LBBranch::where('BrLoc', $request->brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $request->brcode;

        DB::connection('tfinance')->beginTransaction();

        try {

            JvDvDetail::where('brcode', $brcode)
                ->where('jvnumber', $request->jvnumber)
                ->delete();

            $this->saveJvStagedDetails(
                $brcode,
                $request->jvnumber,
                $request->entryAccountDetails
            );

            DB::connection('tfinance')->commit();

            return response()->json([
                'success' => true,
                'message' => 'JV Detail successfully saved.'
            ]);
        } catch (\Exception $e) {

            DB::connection('tfinance')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to save JV Detail.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function saveJvDvAr(Request $request)
    {
        if ($request->has('entryArDetails')) {
            $request->merge([
                'entryArDetails' => $this->normalizeEntryAmounts(
                    $request->input('entryArDetails', []),
                    ['debit', 'credit']
                ),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',

            'entryArDetails' => 'required|array|min:1',

            'entryArDetails.*.acctcode' => 'required|string',
            'entryArDetails.*.acctname' => 'required|string',

            'entryArDetails.*.debit' => 'nullable|numeric',
            'entryArDetails.*.credit' => 'nullable|numeric',

            'entryArDetails.*.contractnumber' => 'nullable|string',
            'entryArDetails.*.contractyear' => 'nullable|string',

            'entryArDetails.*.plantype' => 'nullable|string',
            'entryArDetails.*.areaid' => 'nullable|string',
            'entryArDetails.*.remarks' => 'nullable|string',
        ], [
            'brcode.required' => 'Branch is required.',
            'jvnumber.required' => 'JV Number is required.',

            'entryArDetails.*.acctcode.required' => 'Account Code is required.',
            'entryArDetails.*.acctname.required' => 'Account Name is required.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        $branch = LBBranch::where('BrLoc', $request->brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $request->brcode;

        DB::connection('tfinance')->beginTransaction();

        try {

            JVDvAr::where('brcode', $brcode)
                ->where('jvnumber', $request->jvnumber)
                ->delete();

            foreach ($request->entryArDetails as $detail) {

                JVDvAr::create([
                    'brcode'         => $brcode,
                    'jvnumber'       => $request->jvnumber,

                    'acctcode'       => $detail['acctcode'],
                    'acctname'       => $detail['acctname'],

                    'debit'          => $this->normalizeAmount($detail['debit'] ?? 0),
                    'credit'         => $this->normalizeAmount($detail['credit'] ?? 0),

                    'contractnumber' => $detail['contractnumber'] ?? '',
                    'contractyear'   => $detail['contractyear'],

                    'plantype'       => $detail['plantype'] ?? null,
                    'areaid'         => $detail['areaid'] ?? null,
                    'remarks'        => $detail['remarks'] ?? null,
                    'cancelled'      => 0,
                    'canceldate'     => null,
                ]);
            }

            DB::connection('tfinance')->commit();

            return response()->json([
                'success' => true,
                'message' => 'JV AR Details saved successfully.'
            ]);
        } catch (\Exception $e) {

            DB::connection('tfinance')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to save JV AR Details.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkCutoffPostedAPI(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid request.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->jvHelper->checkCutoffPosted(
            $request->brcode,
            $request->jvnumber
        );

        return response()->json(
            $result,
            $result['success'] ? 200 : 400
        );
    }

    /**
     * Normalize formatted amount strings before validation or database inserts.
     */
    private function normalizeEntryAmounts(array $entries, array $fields): array
    {
        return array_map(function ($entry) use ($fields) {
            foreach ($fields as $field) {
                if (array_key_exists($field, $entry)) {
                    $entry[$field] = $this->normalizeAmount($entry[$field]);
                }
            }

            return $entry;
        }, $entries);
    }

    /**
     * Return detail rows from any payload alias used by extraction or fetch endpoints.
     */
    private function requestEntryAccountDetails(Request $request): array
    {
        foreach (['entryAccountDetails', 'jvbodyDetails', 'bodyDetail', 'details', 'account'] as $key) {
            $details = $request->input($key, []);

            if (is_array($details) && !empty($details)) {
                return $details;
            }
        }

        return [];
    }

    /**
     * Validate JV body rows before any header/body database writes.
     */
    private function validateEntryAccounts(array $entryAccounts): void
    {
        $totalDebit = collect($entryAccounts)
            ->sum(fn($item) => $this->normalizeAmount($item['debit'] ?? 0));

        $totalCredit = collect($entryAccounts)
            ->sum(fn($item) => $this->normalizeAmount($item['credit'] ?? 0));

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            throw new \Exception(
                'Total Debit and Total Credit must be balanced.'
            );
        }

        foreach ($entryAccounts as $account) {
            if (
                $this->normalizeAmount($account['debit'] ?? 0) <= 0 &&
                $this->normalizeAmount($account['credit'] ?? 0) <= 0
            ) {
                throw new \Exception(
                    'Debit and Credit cannot both be zero.'
                );
            }
        }
    }

    private function isGeneratedDetailSubmit(Request $request): bool
    {
        $mode = strtolower(trim((string) (
            $request->input('transferTakeup')
            ?? $request->input('transfertakeup')
            ?? $request->input('transfer_takeup')
            ?? ''
        )));

        if (in_array($mode, ['transferexpense', 'takeup', 'takeupexpense'], true)) {
            return true;
        }

        if (
            strtolower(trim((string) $request->input('transtype'))) === 'transfer'
            && substr(trim((string) $request->input('jvnumber')), 8, 2) === '04'
        ) {
            return true;
        }

        return collect($this->requestEntryAccountDetails($request))
            ->contains(function ($detail) {
                $id = strtolower(trim((string) ($detail['id'] ?? '')));
                $transferType = strtolower(trim((string) ($detail['transfer_type'] ?? $detail['transferType'] ?? '')));

                return str_starts_with($id, 'transfer-expense-detail-')
                    || str_starts_with($id, 'takeup-sharing-detail-')
                    || str_starts_with($id, 'takeup-expense-detail-')
                    || in_array($transferType, ['transferexpense', 'takeup', 'takeupexpense'], true);
            });
    }

    /**
     * Detect Transfer Expense submits even when the frontend omits transferTakeup.
     */
    private function isTransferExpenseSubmit(Request $request): bool
    {
        $mode = strtolower(trim((string) (
            $request->input('transferTakeup')
            ?? $request->input('transfertakeup')
            ?? $request->input('transfer_takeup')
            ?? ''
        )));

        if ($mode === 'transferexpense') {
            return true;
        }

        if (
            strtolower(trim((string) $request->input('transtype'))) === 'transfer'
            && substr(trim((string) $request->input('jvnumber')), 8, 2) === '04'
        ) {
            return true;
        }

        return collect($this->requestEntryAccountDetails($request))
            ->contains(function ($detail) {
                $id = strtolower(trim((string) ($detail['id'] ?? '')));
                $transferType = strtolower(trim((string) ($detail['transfer_type'] ?? $detail['transferType'] ?? '')));

                return str_starts_with($id, 'transfer-expense-detail-')
                    || $transferType === 'transferexpense';
            });
    }

    /**
     * Rebuild Transfer Expense details during submit if the payload has no detail rows.
     */
    private function rebuildTransferExpenseDetails(string $brcode, string $bookdate): array
    {
        $payload = $this->transferExpenseService->extract($brcode, $bookdate);

        if (!($payload['success'] ?? false)) {
            return [];
        }

        return $this->normalizeEntryAmounts(
            $payload['entryAccountDetails'] ?? $payload['details'] ?? [],
            ['gross', 'debit', 'credit']
        );
    }

    /**
     * Replace sharing rows for the JV with the submitted extraction share data.
     */
    private function saveJvSharingRows(string $sourceBrcode, string $jvnumber, array $shareRows, ?string $empid = null): void
    {
        DB::connection('tfinance')
            ->table('tJvDvSharing')
            ->where('source', $sourceBrcode)
            ->where('jvno', $jvnumber)
            ->delete();

        if (empty($shareRows)) {
            return;
        }

        $hasCancelledColumn = JvDvsharing::hasCancelledColumn();

        foreach ($shareRows as $share) {
            $row = [
                'source' => trim((string) ($share['source'] ?? $sourceBrcode)),
                'brcode' => trim((string) ($share['brcode'] ?? '')),
                'jvno' => trim((string) ($share['jvno'] ?? $share['jvnumber'] ?? $jvnumber)),
                'acctcode' => trim((string) ($share['acctcode'] ?? $share['accountCode'] ?? '')),
                'acctname' => trim((string) ($share['acctname'] ?? $share['accountName'] ?? '')),
                'debit' => $this->normalizeAmount($share['debit'] ?? 0),
                'credit' => $this->normalizeAmount($share['credit'] ?? 0),
            ];

            if ($row['source'] === '' || $row['brcode'] === '' || $row['jvno'] === '' || $row['acctcode'] === '') {
                continue;
            }

            if ($hasCancelledColumn) {
                $row['cancelled'] = 0;
                $row['canceldate'] = null;
            }

            JvDvsharing::create($row);
        }
    }

    /**
     * Save legacy Transfer Expense share rows into JV body details with debit/credit reversed.
     */
    private function saveTransferExpenseShareBodyDetails(string $brcode, string $jvnumber, array $shareRows): void
    {
        foreach ($shareRows as $share) {
            $detailBrcode = trim((string) ($share['source'] ?? $brcode));
            $detailJvnumber = trim((string) ($share['jvno'] ?? $share['jvnumber'] ?? $jvnumber));
            $acctcode = trim((string) ($share['acctcode'] ?? $share['accountCode'] ?? ''));
            $acctname = trim((string) ($share['acctname'] ?? $share['accountName'] ?? ''));

            if ($detailBrcode === '' || $detailJvnumber === '' || $acctcode === '' || $acctname === '') {
                continue;
            }

            $debit = $this->normalizeAmount($share['credit'] ?? 0);
            $credit = $this->normalizeAmount($share['debit'] ?? 0);

            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }

            $exists = JvDvBodyDetail::query()
                ->where('brcode', $detailBrcode)
                ->where('jvnumber', $detailJvnumber)
                ->where('acctcode', $acctcode)
                ->where('debit', $debit)
                ->where('credit', $credit)
                ->exists();

            if ($exists) {
                continue;
            }

            JvDvBodyDetail::create([
                'brcode' => $detailBrcode,
                'jvnumber' => $detailJvnumber,
                'acctcode' => $acctcode,
                'acctname' => $acctname,
                'taxpayer' => '',
                'tin' => '',
                'gross' => 0,
                'debit' => $debit,
                'credit' => $credit,
                'details' => null,
                'remarks' => null,
                'atc_code' => null,
                'cancelled' => 0,
                'canceldate' => null,
            ]);
        }
    }

    private function saveJvBodyDetails(
        string $brcode,
        string $jvnumber,
        array $details
    ): void {
        foreach ($details as $detail) {
            $payload = $this->buildJvDetailPayload(
                $brcode,
                $jvnumber,
                $detail
            );

            if ($payload === null) {
                continue;
            }

            JvDvBodyDetail::create($payload);
        }
    }

    private function saveJvStagedDetails(string $brcode, string $jvnumber, array $details): void
    {
        foreach ($details as $detail) {
            $payload = $this->buildJvDetailPayload($brcode, $jvnumber, $detail);

            if ($payload === null) {
                continue;
            }

            JvDvDetail::create($payload);
        }
    }

    /**
     * Build a normalized JV detail payload shared by staged and final detail saves.
     */
    private function buildJvDetailPayload(string $brcode, string $jvnumber, array $detail): ?array
    {
        $acctcode = trim((string) ($detail['acctcode'] ?? $detail['accountCode'] ?? ''));
        $acctname = trim((string) ($detail['acctname'] ?? $detail['accountName'] ?? ''));

        if ($acctcode === '' || $acctname === '') {
            return null;
        }

        return [
            'brcode' => $brcode,
            'jvnumber' => $jvnumber,
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'taxpayer' => $detail['taxpayer'] ?? $detail['taxPayer'] ?? '',
            'tin' => $detail['tin'] ?? '',
            'gross' => $this->normalizeAmount($detail['gross'] ?? 0),
            'debit' => $this->normalizeAmount($detail['debit'] ?? 0),
            'credit' => $this->normalizeAmount($detail['credit'] ?? 0),
            'details' => $detail['details'] ?? $detail['purchaseType'] ?? null,
            'remarks' => $detail['remarks'] ?? null,
            'atc_code' => $detail['atc_code'] ?? $detail['atcCode'] ?? null,
            'cancelled' => 0,
            'canceldate' => null,
        ];
    }

    private function appendMissingJvBodyDetailControlRows(string $brcode, string $jvnumber): void
    {
        $suffix = substr(trim($jvnumber), 8, 2);

        // Legacy only applies this control-row check to transfer/takeup JV numbers.
        if (!in_array($suffix, ['04', '05'], true)) {
            return;
        }

        $bodyRows = JvDvBody::query()
            ->where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->whereRaw("LEFT(acctcode, 3) <> '900'")
            ->whereRaw("LEFT(acctcode, 6) <> '1100 0'")
            ->orderBy('uniqueid')
            ->get();

        foreach ($bodyRows as $bodyRow) {
            $prefix = rtrim(substr(trim((string) $bodyRow->acctcode), 0, 4));

            if ($prefix === '') {
                continue;
            }

            $bodyNet = round((float) $bodyRows
                ->filter(fn($row) => rtrim(substr(trim((string) $row->acctcode), 0, 4)) === $prefix)
                ->sum(fn($row) => (float) ($row->debit ?? 0) - (float) ($row->credit ?? 0)), 2);

            $detailQuery = JvDvBodyDetail::query()
                ->where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->where(function ($query) {
                    $query->whereNull('cancelled')
                        ->orWhere('cancelled', '<>', 1);
                })
                ->whereRaw("LEFT(acctcode, 3) <> '900'")
                ->whereRaw("LEFT(acctcode, 6) <> '1100 0'")
                ->whereRaw('RTRIM(LEFT(acctcode, 4)) = ?', [$prefix]);

            $detailNet = round((float) (clone $detailQuery)
                ->selectRaw('SUM(COALESCE(debit, 0) - COALESCE(credit, 0)) as net')
                ->value('net'), 2);

            if ($bodyNet === $detailNet) {
                continue;
            }

            // Advance controls share the same prefix across several branches,
            // so one existing 200 row does not mean the prefix is complete.
            if ($prefix === '200') {
                $detailExists = JvDvBodyDetail::query()
                    ->where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->where(function ($query) {
                        $query->whereNull('cancelled')
                            ->orWhere('cancelled', '<>', 1);
                    })
                    ->where('acctcode', $bodyRow->acctcode)
                    ->where('debit', round((float) ($bodyRow->debit ?? 0), 2))
                    ->where('credit', round((float) ($bodyRow->credit ?? 0), 2))
                    ->exists();

                if ($detailExists) {
                    continue;
                }
            } elseif ((clone $detailQuery)->exists()) {
                // Do not duplicate department prefixes that already have detail rows.
                continue;
            }

            $debit = round((float) ($bodyRow->debit ?? 0), 2);
            $credit = round((float) ($bodyRow->credit ?? 0), 2);

            if (!(($debit > 0 && $credit == 0.0) || ($debit == 0.0 && $credit > 0))) {
                continue;
            }

            JvDvBodyDetail::create([
                'brcode' => $brcode,
                'jvnumber' => $jvnumber,
                'acctcode' => $bodyRow->acctcode,
                'acctname' => $bodyRow->acctname,
                'taxpayer' => '',
                'tin' => '',
                'gross' => 0,
                'debit' => $debit,
                'credit' => $credit,
                'details' => null,
                'remarks' => null,
                'atc_code' => null,
                'cancelled' => 0,
                'canceldate' => null,
            ]);
        }
    }

    private function tagCancelledDvCheck(
        string $brcode,
        string $jvnumber,
        ?string $bank,
        ?string $checkNo,
        ?string $dvnumber = null,
        ?string $cancelledBy = null
    ): int {
        $query = DVCheckData::where('brcode', $brcode);

        $checkNo = trim((string) $checkNo);
        $bank = trim((string) $bank);
        $dvnumber = trim((string) $dvnumber);


        if ($bank !== '' && $checkNo !== '') {
            $checkNumbers = array_values(array_filter(
                array_map('trim', explode(',', $checkNo)),
                fn($value) => $value !== ''
            ));

            $checks = (clone $query)
                ->where('bank', $bank)
                ->whereIn('checknumber', $checkNumbers)
                ->get();

            $updated = 0;

            foreach ($checks as $check) {
                $currentDvNumber = trim((string) ($check->dvnumber ?? ''));
                $checkAmount = round((float) ($check->checkamount ?? 0), 2);

                // Cancel the current check.
                $cancelled = $this->markCancelledDvCheck(
                    (clone $query)
                        ->where('bank', $bank)
                        ->where('checknumber', $check->checknumber),
                    $cancelledBy
                );

                if ($cancelled <= 0) {
                    continue;
                }

                $updated += $cancelled;

                /* base sa legacy
            If other checks remain for the same DV:
            paidamount = paidamount - checkamount

            If no other checks remain:
            paidamount = paidamount - checkamount
              posted = 0
            */
                if ($currentDvNumber !== '') {
                    $remainingChecks = (clone $query)
                        ->where('dvnumber', $currentDvNumber)
                        ->where('checknumber', '!=', $check->checknumber)
                        ->where('checkstatus', '<>', 4)
                        ->count();

                    $dvQuery = DVHead::where('brcode', $brcode)
                        ->where('dvnumber', $currentDvNumber);

                    if ($remainingChecks > 0) {
                        $dvQuery->update([
                            'paidamount' => DB::raw(
                                "paidamount - {$checkAmount}"
                            ),
                        ]);
                    } else {
                        $dvQuery->update([
                            'paidamount' => DB::raw(
                                "paidamount - {$checkAmount}"
                            ),
                            'posted' => 0,
                        ]);
                    }
                }
            }

            if ($updated > 0 || $dvnumber === '') {
                return $updated;
            }
        }

        if ($dvnumber === '') {
            return 0;
        }

        return $this->markCancelledDvCheck(
            $query->where(
                'dvnumber',
                str_pad($dvnumber, 8, '0', STR_PAD_LEFT)
            ),
            $cancelledBy
        );
    }

    private function hasCancelledDvCheckTarget(?string $checkNo, ?string $dvnumber): bool
    {
        return trim((string) $checkNo) !== ''
            || trim((string) $dvnumber) !== '';
    }

    private function markCancelledDvCheck($query, ?string $cancelledBy): int
    {
        return $query->update([
            'prevchkstat' => DB::raw('CASE WHEN checkstatus = 4 THEN prevchkstat ELSE checkstatus END'),
            'checkstatus' => 4,
            'cancelledfrom' => 'jv',
            'cancelledby' => $cancelledBy,
            'cancelledon' => now(),
        ]);
    }

    private function validateJvDetailFetch(Request $request)
    {
        return Validator::make($request->all(), [
            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
        ], [
            'brcode.required' => 'Branch Code is required.',
            'jvnumber.required' => 'JV Number is required.',
        ]);
    }

    private function normalizeAmount($value)
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $normalized = str_replace(',', '', (string) $value);

        return is_numeric($normalized) ? (float) $normalized : $value;
    }

    // Put the JV number on selected SIDR rows and save history.
    private function tagSidrEntriesForJv(Request $request, string $brcode, string $jvnumber): void
    {
        $sidrEntries = $this->validSidrEntries($request->input('sidrEntries', []), $brcode);

        if (!empty($sidrEntries)) {
            foreach ($sidrEntries as $entry) {
                $updated = DB::connection('tfinance')
                    ->table('tinvoiceentry')
                    ->where('brcode', $entry['brcode'])
                    ->where('transnum', $entry['transnum'])
                    ->where('status', 0)
                    ->where(function ($query) {
                        $query->whereNull('jvnumber')
                            ->orWhere('jvnumber', '');
                    })
                    ->update(['jvnumber' => $jvnumber]);

                if ($updated) {
                    $this->saveSidrHistoryAction(
                        $entry,
                        'make-jv',
                        $request->empid,
                        $jvnumber
                    );
                }
            }

            return;
        }

        // Older screens may send only reference numbers, so handle that too.
        $referenceNumbers = collect(explode(',', (string) $request->referenceNo))
            ->map(fn($referenceNumber) => trim($referenceNumber))
            ->filter()
            ->unique()
            ->values();

        if ($referenceNumbers->isEmpty()) {
            return;
        }

        DB::connection('tfinance')
            ->table('tinvoiceentry')
            ->where('brcode', $brcode)
            ->where('status', 0)
            ->whereIn('referencenum', $referenceNumbers->all())
            ->where(function ($query) {
                $query->whereNull('jvnumber')
                    ->orWhere('jvnumber', '');
            })
            ->update(['jvnumber' => $jvnumber]);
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

    // Save that this SIDR row was made into a JV.
    private function saveSidrHistoryAction(array $entry, string $defaultAction, ?string $empid, ?string $jvnumber = null): void
    {
        $invoice = DB::connection('tfinance')
            ->table('tinvoiceentry')
            ->where('brcode', $entry['brcode'])
            ->where('transnum', $entry['transnum'])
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
            'reason' => $history['reason'] ?? ($jvnumber ? "JV# {$jvnumber}" : null),
        ]);
    }

    private function getJvBodyDetails($brcode, $jvnumber)
    {
        $brcode = $this->resolveBranchCode($brcode);

        return JvDvBodyDetail::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->orderBy('uid')
            ->get()
            ->map(function ($detail) {
                return [
                    'brcode' => $detail->brcode,
                    'jvnumber' => $detail->jvnumber,
                    'acctcode' => $detail->acctcode,
                    'acctname' => $detail->acctname,
                    'taxpayer' => $detail->taxpayer,
                    'supplier' => $detail->taxpayer,
                    'tin' => $detail->tin,
                    'gross' => number_format($this->normalizeAmount($detail->gross ?? 0), 2, '.', ''),
                    'debit' => number_format($this->normalizeAmount($detail->debit ?? 0), 2, '.', ''),
                    'credit' => number_format($this->normalizeAmount($detail->credit ?? 0), 2, '.', ''),
                    'details' => $detail->details,
                    'purchase_type' => $detail->details,
                    'remarks' => $detail->remarks,
                    'atc_code' => $detail->atc_code,
                    'cancelled' => $detail->cancelled ?? 0,
                    'canceldate' => $detail->canceldate,
                ];
            });
    }

    private function getJvArDetails($brcode, $jvnumber)
    {
        $brcode = $this->resolveBranchCode($brcode);

        return JVDvAr::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            })
            ->get()
            ->map(function ($detail) {
                return [
                    'brcode' => $detail->brcode,
                    'jvnumber' => $detail->jvnumber,
                    'acctcode' => $detail->acctcode,
                    'acctname' => $detail->acctname,
                    'debit' => number_format($this->normalizeAmount($detail->debit ?? 0), 2, '.', ''),
                    'credit' => number_format($this->normalizeAmount($detail->credit ?? 0), 2, '.', ''),
                    'contractnumber' => $detail->contractnumber,
                    'contractyear' => $detail->contractyear,
                    'plantype' => $detail->plantype,
                    'areaid' => $detail->areaid,
                    'remarks' => $detail->remarks,
                    'cancelled' => $detail->cancelled ?? 0,
                    'canceldate' => $detail->canceldate,
                ];
            });
    }

    private function resolveBranchCode($brcode)
    {
        $branch = LBBranch::where('BrLoc', $brcode)
            ->select('BrCode')
            ->first();

        return $branch->BrCode ?? $brcode;
    }

    private function saveJvDvDetailToBodyDetail($brcode, $jvnumber)
    {
        $details = JvDvDetail::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->orderBy('uid')
            ->get();

        foreach ($details as $detail) {
            JvDvBodyDetail::create([
                'brcode'     => $detail->brcode,
                'jvnumber'   => $detail->jvnumber,
                'acctcode'   => $detail->acctcode,
                'acctname'   => $detail->acctname,
                'taxpayer'   => $detail->taxpayer,
                'tin'        => $detail->tin,
                'gross'      => $detail->gross,
                'debit'      => $detail->debit,
                'credit'     => $detail->credit,
                'details'    => $detail->details,
                'remarks'    => $detail->remarks,
                'atc_code'   => $detail->atc_code,
                'cancelled'  => $detail->cancelled,
                'canceldate' => $detail->canceldate,
            ]);
        }

        JvDvDetail::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->delete();
    }

    //     private function saveJvBodyToBodyDetail($brcode, $jvnumber)
    //     {
    //     $bodyRows = JvDvBody::where('brcode', $brcode)
    //         ->where('jvnumber', $jvnumber)
    //         ->get();

    //     foreach ($bodyRows as $body) {
    //         JvDvBodyDetail::create([
    //             'brcode' => $body->brcode,
    //             'jvnumber' => $body->jvnumber,

    //             'acctcode' => $body->acctcode,
    //             'acctname' => $body->acctname,

    //             'taxpayer' => null,
    //             'tin' => null,

    //             // JvDvBody does not have a gross field
    //             'gross' => 0,

    //             'debit' => $body->debit,
    //             'credit' => $body->credit,

    //             'details' => null,
    //             'remarks' => $body->remarks,

    //             'atc_code' => null,

    //             'cancelled' => 0,
    //             'canceldate' => null,
    //         ]);
    //     }
    // }
}
