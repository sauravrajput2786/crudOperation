<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CsvExportCompleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int    $userId,
        public string $jobId,
        public string $downloadUrl,
        public int    $totalRows
    ) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('csv-export.' . $this->userId);
    }

    public function broadcastWith(): array
    {
        return [
            'job_id'       => $this->jobId,
            'download_url' => $this->downloadUrl,
            'total_rows'   => $this->totalRows,
        ];
    }

    public function broadcastAs(): string
    {
        return 'export.completed';
    }
}