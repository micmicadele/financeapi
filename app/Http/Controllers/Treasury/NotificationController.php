<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\Deposits;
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
}
