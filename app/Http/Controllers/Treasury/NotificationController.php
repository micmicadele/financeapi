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
    public function getNotification($id)
    {
        $notification = Notification::select('notification.*', 'notification_type.notification_label')
            ->join('notification_type', 'notification_type.id', '=', 'notification.notification_type')
            ->join('notification_user', 'notification_user.notification_id', '=', 'notification.id')
            ->where('notification.status', '=', 0) //active
            ->where('notification_user.user_id', '=', $id)
            ->get();

        if (count($notification) > 0) {
            return response()->json($notification);
        }
        return response()->json(["message" => "No Notification Found"], 400);
    }
}
