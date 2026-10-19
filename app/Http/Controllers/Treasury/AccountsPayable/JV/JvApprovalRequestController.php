<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\AccountsPayable\JV\JVHelperCtrl;
use App\Models\Finance\JvDvHead;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvApprovalRequest;
use App\Models\Treasury\Notification;
use App\Models\Treasury\NotificationUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class JvApprovalRequestController extends Controller
{
    private const NOTIFICATION_TYPE = 2;

    public function __construct(private JVHelperCtrl $jvHelper) {}

    public function index(Request $request)
    {
        $approverId = (string) ($request->user()?->EmpId ?? $request->input('approver_id', ''));
        $branches = $this->assignedBranches($approverId);

        if ($branches->isEmpty()) {
            return response()->json([]);
        }

        $query = JvApprovalRequest::query()
            ->whereIn('trea_tbl_jv_approval_requests.brcode', $branches)
            ->leftJoin('PIS.dbo.LBBranch as branch', 'trea_tbl_jv_approval_requests.brcode', '=', 'branch.BrCode')
            ->leftJoin('PIS.dbo.tEmployee as requester', 'trea_tbl_jv_approval_requests.requested_by', '=', 'requester.EmpID')
            ->select(
                'trea_tbl_jv_approval_requests.*',
                DB::raw('COALESCE(trea_tbl_jv_approval_requests.branch, branch.BrLoc) as branchLocation'),
                DB::raw("CASE WHEN requester.EmpID IS NULL THEN NULL ELSE CONCAT(RTRIM(requester.Lname), ', ', RTRIM(requester.Fname), CASE WHEN requester.Mname IS NULL OR RTRIM(requester.Mname) = '' THEN '' ELSE CONCAT(' ', LEFT(requester.Mname, 1), '.') END) END as requestedByName")
            )
            ->orderBy('trea_tbl_jv_approval_requests.created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('trea_tbl_jv_approval_requests.status', strtolower($request->input('status')));
        }

        return response()->json($query->get()->map(fn($request) => $this->formatRequest($request)));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brcode' => ['required', 'string', 'max:10'],
            'jvnumber' => ['required', 'string', 'max:30'],
            'requested_by' => ['required', 'max:30'],
            'requested_by_name' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string'],
            'requested_action' => [
                'required',
                'string',
                Rule::in([
                    JvApprovalRequest::ACTION_DELETE,
                    JvApprovalRequest::ACTION_UNPOST,
                ]),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $brcode = $this->resolveBranchCode($request->input('brcode'));
        $jvnumber = trim($request->input('jvnumber'));
        $requestedAction = trim($request->input('requested_action'));

        $jv = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->first();

        if (!$jv) {
            return response()->json([
                'success' => false,
                'message' => 'JV not found.',
            ], 404);
        }

        $pending = JvApprovalRequest::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where('requested_action', $requestedAction)
            ->where('status', JvApprovalRequest::STATUS_PENDING)
            ->exists();

        if ($pending) {
            return response()->json([
                'success' => false,
                'message' => 'A pending request already exists for this JV action.',
            ], 409);
        }

        $approvalRequest = JvApprovalRequest::create([
            'brcode' => $brcode,
            'branch' => $request->input('branch') ?: optional($jv->branch)->BrLoc,
            'jvnumber' => $jvnumber,
            'requested_by' => (string) $request->input('requested_by'),
            'reason' => $request->input('reason'),
            'requested_action' => $requestedAction,
            'status' => JvApprovalRequest::STATUS_PENDING,
        ]);

        $this->jvHelper->saveHistoryAction(
            $brcode,
            $jvnumber,
            'REQUEST ' . strtoupper($requestedAction),
            (string) $request->input('requested_by'),
            $request->input('reason')
        );

        $this->createApprovalNotification($approvalRequest);

        return response()->json([
            'success' => true,
            'message' => "JV {$requestedAction} request submitted for approval.",
            'data' => $this->formatRequest($approvalRequest),
        ], 201);
    }

    public function approve(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'approved_by' => ['required', 'max:30'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $approvedBy = (string) ($request->user()?->EmpId ?? $request->input('approved_by'));

        $approvalRequest = JvApprovalRequest::find($id);

        if (!$approvalRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Approval request not found.',
            ], 404);
        }

        abort_unless(
            $this->assignedBranches($approvedBy)->contains(trim($approvalRequest->brcode)),
            403,
            'This branch is not assigned to you for JV approval.'
        );

        if ($approvalRequest->status !== JvApprovalRequest::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ], 409);
        }

        return DB::connection('tfinance')->transaction(function () use ($approvalRequest, $approvedBy) {
            $result = $this->executeRequestedAction($approvalRequest, $approvedBy);

            if (!($result['success'] ?? false)) {
                return response()->json($result, 400);
            }

            $approvalRequest->update([
                'status' => JvApprovalRequest::STATUS_APPROVED,
                'approved_by' => $approvedBy,
                'approved_at' => Carbon::now(),
            ]);

            $this->jvHelper->saveHistoryAction(
                $approvalRequest->brcode,
                $approvalRequest->jvnumber,
                'APPROVE ' . strtoupper($approvalRequest->requested_action) . ' REQUEST',
                $approvedBy,
                $approvalRequest->reason
            );

            $this->closeApprovalNotification($approvalRequest, $approvedBy);

            return response()->json([
                'success' => true,
                'message' => "JV {$approvalRequest->requested_action} request approved successfully.",
                'action_result' => $result,
                'data' => $this->formatRequest($approvalRequest->fresh()),
            ]);
        });
    }

    public function disapprove(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'disapproved_by' => ['required', 'max:30'],
            'reason' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $disapprovedBy = (string) ($request->user()?->EmpId ?? $request->input('disapproved_by'));

        $approvalRequest = JvApprovalRequest::find($id);

        if (!$approvalRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Approval request not found.',
            ], 404);
        }

        abort_unless(
            $this->assignedBranches($disapprovedBy)->contains(trim($approvalRequest->brcode)),
            403,
            'This branch is not assigned to you for JV approval.'
        );

        if ($approvalRequest->status !== JvApprovalRequest::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ], 409);
        }

        $approvalRequest->update([
            'status' => JvApprovalRequest::STATUS_DISAPPROVED,
            'disapproved_by' => $disapprovedBy,
            'disapproved_at' => Carbon::now(),
            'disapproval_reason' => $request->input('reason'),
        ]);

        $this->jvHelper->saveHistoryAction(
            $approvalRequest->brcode,
            $approvalRequest->jvnumber,
            'DISAPPROVE ' . strtoupper($approvalRequest->requested_action) . ' REQUEST',
            $disapprovedBy,
            $request->input('reason')
        );

        $this->closeApprovalNotification($approvalRequest, $disapprovedBy);

        return response()->json([
            'success' => true,
            'message' => 'JV request disapproved successfully.',
            'data' => $this->formatRequest($approvalRequest->fresh()),
        ]);
    }

    private function executeRequestedAction(JvApprovalRequest $approvalRequest, string $empid): array
    {
        return match ($approvalRequest->requested_action) {
            JvApprovalRequest::ACTION_DELETE => $this->jvHelper->processCancellation(
                $approvalRequest->brcode,
                $approvalRequest->jvnumber,
                $empid,
                $approvalRequest->reason
            ),
            JvApprovalRequest::ACTION_UNPOST => $this->jvHelper->processUnposting(
                $approvalRequest->brcode,
                $approvalRequest->jvnumber,
                $empid,
                $approvalRequest->reason
            ),
            default => ['success' => false, 'message' => 'Invalid requested action.'],
        };
    }

    private function assignedBranches(string $empid)
    {
        return DB::connection('tfinance')->table('trea_approver_branches')->where('module', 'jv')
            ->where('employee_id', trim($empid))
            ->pluck('brcode')->map(fn ($code) => trim($code));
    }

    private function createApprovalNotification(JvApprovalRequest $approvalRequest): void
    {
        $approvers = DB::connection('tfinance')->table('trea_approver_branches')->where('module', 'jv')
            ->where('brcode', trim($approvalRequest->brcode))
            ->select('employee_id')->distinct()->orderBy('employee_id')->get();

        if ($approvers->isEmpty()) {
            return;
        }

        $notification = Notification::updateOrCreate(
            [
                'notification_type' => self::NOTIFICATION_TYPE,
                'transaction_id' => (string) $approvalRequest->id,
            ],
            [
                'status' => 0,
                'date' => Carbon::now()->toDateString(),
            ]
        );

        NotificationUser::where('notification_id', $notification->id)->delete();

        foreach ($approvers as $index => $approver) {
            NotificationUser::create([
                'notification_id' => $notification->id,
                'user_id' => $approver->employee_id,
                'ordinal' => $index + 1,
                'created_by' => $approvalRequest->requested_by,
                'is_read' => 0,
            ]);
        }
    }

    private function closeApprovalNotification(JvApprovalRequest $approvalRequest, string $empid): void
    {
        $notification = Notification::where('notification_type', self::NOTIFICATION_TYPE)
            ->where('transaction_id', (string) $approvalRequest->id)
            ->first();

        if (!$notification) {
            return;
        }

        $notification->update(['status' => 1]);

        NotificationUser::where('notification_id', $notification->id)
            ->where('user_id', $empid)
            ->update([
                'is_read' => 1,
                'approved' => $empid,
                'approved_at' => Carbon::now(),
            ]);
    }

    private function resolveBranchCode(string $branch): string
    {
        $branchData = LBBranch::where('BrLoc', $branch)
            ->orWhere('BrCode', $branch)
            ->select('BrCode')
            ->first();

        return $branchData->BrCode ?? $branch;
    }

    private function resolveEmployeeName(?string $empid): ?string
    {
        if (!$empid) {
            return null;
        }

        $employee = DB::connection('pis')
            ->table('tEmployee')
            ->selectRaw("CONCAT(RTRIM(Lname), ', ', RTRIM(Fname), CASE WHEN Mname IS NULL OR RTRIM(Mname) = '' THEN '' ELSE CONCAT(' ', LEFT(Mname, 1), '.') END) as wname")
            ->where('EmpID', $empid)
            ->first();

        return $employee?->wname ? trim($employee->wname) : null;
    }

    private function formatRequest(JvApprovalRequest $request): array
    {
        $requestedByName = $request->requestedByName
            ?? $request->requested_by_name
            ?? $this->resolveEmployeeName($request->requested_by);

        return [
            'id' => $request->id,
            'brcode' => $request->brcode,
            'branch' => $request->branchLocation ?? $request->branch,
            'jvnumber' => $request->jvnumber,
            'requested_by' => $requestedByName ?: $request->requested_by,
            'requested_by_id' => $request->requested_by,
            'requested_by_name' => $requestedByName,
            'reason' => $request->reason,
            'requested_action' => $request->requested_action,
            'status' => $request->status,
            'requested_at' => optional($request->created_at)->format('Y-m-d H:i:s'),
            'approved_by' => $request->approved_by,
            'approved_at' => optional($request->approved_at)->format('Y-m-d H:i:s'),
            'disapproved_by' => $request->disapproved_by,
            'disapproved_at' => optional($request->disapproved_at)->format('Y-m-d H:i:s'),
            'disapproval_reason' => $request->disapproval_reason,
        ];
    }
}

