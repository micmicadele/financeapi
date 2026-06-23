<?php

namespace App\Services\Treasury;

use App\Models\Deposits;
use App\Models\Treasury\Notification;
use App\Models\Treasury\NotificationType;
use App\Models\Treasury\NotificationUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationService
{



    public function newRequest($request)
    {

        $dateToday = Carbon::now()->toDateString();
        $approvers = json_decode($request->users, true);
        if (count($approvers) <= 0) {
            return response()->json(["message" => "No Approver selected"], 400);
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            $notification = Notification::where('notification_type', '=', $request->notification_type)
                ->where('transaction_id', '=', $request->transaction_id)
                ->first();

            if ($notification) {
                //remove the old approvers
                $this->removeApprover($notification->id);
                foreach ($approvers as $index => $id) {
                    //if theres a new approver set add it
                    $this->storeApprover($notification->id, $id, $index + 1, $request->uploaded_by);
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


    public function createNotification($request)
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

            $approvers = json_decode($request->users, true);

            if ($notification) {
                foreach ($approvers as $index => $id) {
                    //if theres a new approver set add it
                    $this->storeApprover($notification->id, $id, $index + 1, $request->uploaded_by);
                }
            }

            $type = NotificationType::where('id', $request->notification_type)->first();

            $data = $notification->toArray();
            $data['label'] = $type->notification_label;
            $data['users'] = $request->users;
            $data['operation'] = 'add';


            // notificationEvent($data);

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




    public function storeApprover($notificationId, $id, $ordinal = 1, $uploadedBy = null)
    {

        $notification_user = NotificationUser::where('notification_id', $notificationId)
            ->where('user_id', $id)
            ->exists();
        if (!$notification_user) {
            $notification_user = NotificationUser::create([
                'notification_id' => $notificationId,
                'user_id' => $id,
                'is_read' => '0', //false
                'ordinal' => $ordinal,
                'created_by' => $uploadedBy,
            ]);
        }
    }

    public function removeApprover($notificationId)
    {
        return NotificationUser::where('notification_id', $notificationId)
            ->delete();
    }



    public function updateNotificationStatus($notifType, $notificationId, $empId)
    {


        $notification = Notification::where('transaction_id', $notificationId)
            ->where('notification_type', $notifType)
            ->first();

        if (!$notification) {
            return;
        }
        //change status to approved if all approvers have approved
        $notification->update([
            'status' => '1',
        ]);


        NotificationUser::where('notification_id', $notification->id)
            ->where('user_id', $empId)
            ->update([
                'is_read' => '1',
                'approved_at' => Carbon::now(),
                'approved' => $empId,
            ]);
    }
}
