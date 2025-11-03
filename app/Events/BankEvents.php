<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BankEvents implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $bankData;

    public function __construct($bankData)
    {
        $this->bankData = $bankData;
        Log::info('BankEvents: Event created, will broadcast via: reverb');
    }

    /**
     * Get the broadcasters that should receive this event.
     */
    public function broadcastVia(): array
    {
        return ['reverb'];
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('bank-channel'), // ✅ Must return Channel instance
        ];
    }

    public function broadcastAs(): string
    {
        return 'bank.updated'; // ✅ Custom event name
    }

    public function broadcastWith(): array
    {
        return [
            'data' => $this->bankData, // ✅ Clean payload structure
        ];
    }
}
