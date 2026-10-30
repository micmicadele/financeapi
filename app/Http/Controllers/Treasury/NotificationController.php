<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Deposits;
use App\Models\Treasury\JvApprovalRequest;
use App\Models\Treasury\Notification;
use App\Models\Treasury\NotificationType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    //
    public function getNotifications($id)
    {
        $notification = Notification::select('trea_tbl_notification.*', 'trea_tbl_notification_type.notification_label')
            ->join('trea_tbl_notification_type', 'trea_tbl_notification_type.id', '=', 'trea_tbl_notification.notification_type')
            ->join('trea_tbl_notification_user', 'trea_tbl_notification_user.notification_id', '=', 'trea_tbl_notification.id')
            ->where('trea_tbl_notification.status', '=', 0) //active
            ->where('trea_tbl_notification_user.user_id', '=', $id)
            ->get();

        if (count($notification) > 0) {
            return response()->json($notification);
        }
        return response()->json(["message" => "No Notification Found"], 400);
    }


    public function getNotification(Request $request)
    {
        $notification = Notification::select('trea_tbl_notification.*', 'trea_tbl_notification_type.notification_label')
            ->join('trea_tbl_notification_type', 'trea_tbl_notification_type.id', '=', 'trea_tbl_notification.notification_type')
            ->join('trea_tbl_notification_user', 'trea_tbl_notification_user.notification_id', '=', 'trea_tbl_notification.id')
            ->where('trea_tbl_notification.status', '=', 0) //active
            ->where('trea_tbl_notification_user.user_id', '=', $request->user_id)
            ->where('trea_tbl_notification.notification_type', '=', $request->notification_type)
            ->get();


        if (count($notification) > 0) {
            return response()->json($notification);
        }
        return response()->json(["message" => "No Notification Found"], 400);
    }


    public function getNotifDashboard(Request $request)
    {

        if ((int) $request->notification_type === 2) {
            $notifications = Notification::select(
                'trea_tbl_notification.transaction_id',
                'trea_tbl_notification.notification_type',
                'trea_tbl_notification_user.user_id',
                'trea_tbl_notification.date'
            )
                ->where('trea_tbl_notification.status', '=', 0)
                ->join('trea_tbl_notification_user', 'trea_tbl_notification_user.notification_id', '=', 'trea_tbl_notification.id')
                ->where('trea_tbl_notification_user.user_id', '=', $request->approver_id)
                ->where('trea_tbl_notification.notification_type', '=', $request->notification_type)
                ->get();

            return $this->getJvApprovalNotifBody($notifications);
        }

        $notifications = Notification::select(
            'trea_tbl_notification.transaction_id',
            'trea_tbl_notification.notification_type',
            'trea_tbl_notification_user.user_id',
            'trea_tbl_notification.date',
            DB::raw("CONCAT(users.first_name, ' ', users.middle_name, ' ', users.last_name) AS requested_by",)
        )
            ->where('trea_tbl_notification.status', '=', 0) //active
            ->join('trea_tbl_notification_user', 'trea_tbl_notification_user.notification_id', '=', 'trea_tbl_notification.id')
            ->join('users', 'users.EmpId', '=', 'trea_tbl_notification_user.created_by')
            ->where('trea_tbl_notification_user.user_id', '=', $request->approver_id)
            ->where('trea_tbl_notification.notification_type', '=', $request->notification_type)
            ->where('users.role', 'treasury')
            ->get();

        if (count($notifications) > 0) {
            switch ($request->notification_type) {
                case 1:
                    return $this->getDepositNotifBody($notifications);
                    break;
                default:
                    return response()->json([]);
                    break;
            }
        }
    }

    public function getDepositNotifBody($notifications)
    {
        $data = []; // ✅ initialize array

        foreach ($notifications as $notification) {

            $deposit = Deposits::query()
                ->leftJoin('trea_tbl_banks', function ($join) {
                    $join->on('trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
                        ->on('trea_tbl_banks.brcode', '=', 'trea_tbl_deposits.brcode');
                })
                ->where('trea_tbl_deposits.acctcode', 'NOT LIKE', '%tokwa%')
                ->select(
                    'trea_tbl_deposits.*',
                    'trea_tbl_banks.bankbranch',
                    'trea_tbl_banks.acctname as bankname',
                    'PIS.dbo.LBBranch.BrLoc'
                )
                // ->join('trea_tbl_deposits.brcode', '=', 'trea_tbl_banks.brcode')
                ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'trea_tbl_deposits.brcode')
                ->where('trea_tbl_deposits.status', 'For Approval')
                ->whereNull('approved_by')
                ->where('trea_tbl_deposits.uid', $notification->transaction_id)
                ->first();

            if ($deposit) {
                $data[] = array_merge(
                    $deposit->toArray(), // ✅ convert model to array
                    [
                        'requested_by' => $notification->requested_by // string
                    ]
                );
            }
        }

        return response()->json($data);
    }

    public function getJvApprovalNotifBody($notifications)
    {
        $data = [];

        foreach ($notifications as $notification) {
            $approvalRequest = JvApprovalRequest::query()
                ->leftJoin('PIS.dbo.LBBranch as branch', 'trea_tbl_jv_approval_requests.brcode', '=', 'branch.BrCode')
                ->leftJoin('PIS.dbo.tEmployee as requester', 'trea_tbl_jv_approval_requests.requested_by', '=', 'requester.EmpID')
                ->select(
                    'trea_tbl_jv_approval_requests.*',
                    DB::raw('COALESCE(trea_tbl_jv_approval_requests.branch, branch.BrLoc) as branchLocation'),
                    DB::raw("CASE WHEN requester.EmpID IS NULL THEN NULL ELSE CONCAT(RTRIM(requester.Lname), ', ', RTRIM(requester.Fname), CASE WHEN requester.Mname IS NULL OR RTRIM(requester.Mname) = '' THEN '' ELSE CONCAT(' ', LEFT(requester.Mname, 1), '.') END) END as requestedByName")
                )
                ->whereIn('trea_tbl_jv_approval_requests.brcode', function ($query) use ($notification) {
                    $query->select('brcode')->from('trea_approver_branches')->where('module', 'jv')
                        ->where('employee_id', $notification->user_id);
                })
                ->where('trea_tbl_jv_approval_requests.id', $notification->transaction_id)
                ->where('trea_tbl_jv_approval_requests.status', JvApprovalRequest::STATUS_PENDING)
                ->first();

            if ($approvalRequest) {
                $data[] = [
                    'id' => $approvalRequest->id,
                    'brcode' => $approvalRequest->brcode,
                    'branch' => $approvalRequest->branchLocation ?? $approvalRequest->branch,
                    'jvnumber' => $approvalRequest->jvnumber,
                    'requested_by' => $approvalRequest->requestedByName ?: $approvalRequest->requested_by,
                    'requested_by_id' => $approvalRequest->requested_by,
                    'requested_by_name' => $approvalRequest->requestedByName,
                    'reason' => $approvalRequest->reason,
                    'requested_action' => $approvalRequest->requested_action,
                    'status' => $approvalRequest->status,
                    'requested_at' => optional($approvalRequest->created_at)->format('Y-m-d H:i:s'),
                    'notification_type' => $notification->notification_type,
                    'notification_user_id' => $notification->user_id,
                    'notification_date' => $notification->date,
                ];
            }
        }

        return response()->json($data);
    }
}
