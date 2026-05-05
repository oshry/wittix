<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MonitoringTransferJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $transferId;

    public function __construct(int $transferId)
    {
        $this->queue = 'transfers';
        $this->transferId = $transferId;
    }

    public function handle(): void
    {
        Log::info('Monitoring hook executed', ['transfer_id' => $this->transferId]);
    }
}
