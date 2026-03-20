<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CsvExportProgress implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int    $userId,
        public string $jobId,
        public int    $progress,   // 0–100
        public int    $processed,
        public int    $total
    ) {}

    public function broadcastOn(): Channel
    {
        // Private channel — sirf usi user ko jaayega
        return new PrivateChannel('csv-export.' . $this->userId);
    }

    public function broadcastWith(): array
    {
        return [
            'job_id'    => $this->jobId,
            'progress'  => $this->progress,
            'processed' => $this->processed,
            'total'     => $this->total,
        ];
    }

    // Event naam jo frontend pe listen karega
    public function broadcastAs(): string
    {
        return 'export.progress';
    }
}