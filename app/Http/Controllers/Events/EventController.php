<?php

namespace App\Http\Controllers\Events;

use App\Events\BankEvents;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;

class EventController extends Controller
{
    //
    public function bankUpdateEvent(Request $request)
    {
        try {
            // Get the data sent from the UI
            $data = $request->all();

            Log::info('Bank update event received', $data);

            // Create the event payload
            $eventData = [
                'data' => $data,
                'timestamp' => now()->toISOString(),
                'event' => 'bank.updated'
            ];

            // Manual Reverb broadcasting using correct WebSocket approach
            $this->broadcastToReverbWebSocket('bank-channel', 'bank.updated', $eventData);

            return response()->json([
                'message' => 'Bank update event broadcasted successfully via Reverb.',
                'bankData' => $data
            ]);
        } catch (\Exception $e) {
            Log::error('Broadcasting error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'Broadcasting failed: ' . $e->getMessage(),
                'data' => $data ?? null
            ], 500);
        }
    }


    public function notificationEvent(Request $request)
    {
        try {
            // Get the data sent from the UI
            $data = $request->all();

            Log::info('Notification event received', $data);

            // Create the event payload
            $eventData = [
                'data' => $data,
                'timestamp' => now()->toISOString(),
                'event' => 'notification.created'
            ];

            // Manual Reverb broadcasting using correct WebSocket approach
            $this->broadcastToReverbWebSocket('notification-channel', 'notification.created', $eventData);

            return response()->json([
                'message' => 'Notification event broadcasted successfully via Reverb.',
                'notificationData' => $data
            ]);
        } catch (\Exception $e) {
            Log::error('Broadcasting error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'Broadcasting failed: ' . $e->getMessage(),
                'data' => $data ?? null
            ], 500);
        }
    }

    /**
     * Manually broadcast to Reverb using WebSocket simulation
     */
    private function broadcastToReverbWebSocket($channel, $event, $data)
    {
        // Since Laravel's broadcasting is having issues, let's try a simpler approach
        // We'll use ReactPHP or a simple socket connection to send to Reverb directly

        try {
            // Create a simple HTTP trigger to Reverb's trigger endpoint
            $reverbHost = env('REVERB_HOST', '127.0.0.1');
            $reverbPort = env('REVERB_PORT', 8080);
            $reverbAppId = env('REVERB_APP_ID', 'myapp');
            $reverbAppKey = env('REVERB_APP_KEY', '12345');
            $reverbSecret = env('REVERB_APP_SECRET', 'secret');

            // Pusher-compatible API endpoint format
            $timestamp = time();
            $bodyHash = md5(json_encode([
                'name' => $event,
                'channels' => [$channel],
                'data' => json_encode($data)
            ]));

            // Create auth signature (Pusher format)
            $stringToSign = "POST\n/apps/{$reverbAppId}/events\nauth_key={$reverbAppKey}&auth_timestamp={$timestamp}&auth_version=1.0&body_md5={$bodyHash}";
            $authSignature = hash_hmac('sha256', $stringToSign, $reverbSecret);

            $url = "http://{$reverbHost}:{$reverbPort}/apps/{$reverbAppId}/events";
            $url .= "?auth_key={$reverbAppKey}&auth_timestamp={$timestamp}&auth_version=1.0&body_md5={$bodyHash}&auth_signature={$authSignature}";

            $payload = [
                'name' => $event,
                'channels' => [$channel],
                'data' => json_encode($data)
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (curl_error($ch)) {
                Log::error('Reverb broadcasting error: ' . curl_error($ch));
            } else {
                Log::info("Reverb WebSocket broadcast: HTTP {$httpCode}, Response: {$response}");
            }

            curl_close($ch);
        } catch (\Exception $e) {
            Log::error('Reverb broadcasting exception: ' . $e->getMessage());
        }
    }
}
