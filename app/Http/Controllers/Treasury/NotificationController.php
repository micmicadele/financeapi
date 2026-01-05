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


    public function createNotification(Request $request)
    {
        $dateToday = Carbon::now()->toDateString();

        try {

            $message = '';
            $notification = Notification::create([
                'notification_type' => $request->notification_type,
                'status' => 0, //pending or not done
                'transaction_id' => $request->transaction_id,
                'date' => $dateToday,
            ]);

            if ($notification) {
                foreach ($request->users as $id) {
                    //remove the old approvers
                    $this->removeApprover($notification->id);
                    foreach ($request->users as $id) {
                        //if theres a new approver set add it
                        $this->storeApprover($notification->id, $id);
                    }
                }
            }

            $type = NotificationType::where('id', $request->notification_type)->first();
            $data = $notification->toArray();

            $data['label'] = $type->notification_label;
            $data['users'] = $request->users;
            $data['operation'] = 'add';
            // event(new NotificationEvent($data));

            if ($type) {
                $message = $type->notification_label . ' Successful';
            } else {
                throw new \Exception("Notification Type not found");
            }
            return $message;
            // return response()->json(["message" => $message]);
        } catch (\Exception $e) {
            throw $e;
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    public function newRequest(Request $request)
    {

        $dateToday = Carbon::now()->toDateString();

        if (count($request->users) <= 0) {
            return response()->json(["message" => "No Approver selected"], 400);
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            $notification = Notification::where('notification.notification_type', '=', $request->notification_type)
                ->where('notification.transaction_id', '=', $request->transaction_id)
                ->first();

            if ($notification) {
                //remove the old approvers
                $this->removeApprover($notification->id);
                foreach ($request->users as $id) {
                    //if theres a new approver set add it
                    $this->storeApprover($notification->id, $id);
                }
                DB::connection('tfinance')->commit();

                return response()->json(["message" => "You already have an pending request, Please wait for Approval!"], 400);
            }

            //create new notification
            $message =  $this->createNotification($request);


            switch ($request->notification_type) {
                case '1':
                    $this->depositRequest($request->transaction_id);
                    break;

                default:
                    return response()->json(["message" => "Invalid notification type"], 400);
                    break;
            }

            DB::connection('tfinance')->commit();
            return response()->json(["message" => $message]);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(["message" => "Transaction Error: " . $e->getMessage()], 500);
        }
    }

    public function depositRequest($transaction_id)
    {
        Deposits::where('uid', $transaction_id)
            ->update([
                'status' => 'For Approval',
            ]);
    }
}
