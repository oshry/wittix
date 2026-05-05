<?php

namespace App\Jobs;

use App\Models\InternalTransfer;
use App\Services\InternalTransferService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReserveInternalFundsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $transferId;
    private ?string $ip;

    public function __construct(int $transferId, ?string $ip = null)
    {
        $this->queue = 'transfers';
        $this->transferId = $transferId;
        $this->ip = $ip;
    }

    public function handle(InternalTransferService $service): void
    {
        try {
            $transfer = InternalTransfer::findOrFail($this->transferId);
            $service->reserveTransfer($transfer, $this->ip);
            InternalComplianceDecisionJob::dispatch($transfer->id, $this->ip);
        } catch (Exception $exception) {
            Log::error('ReserveInternalFundsJob failed', ['transfer_id' => $this->transferId]);
            throw $exception;
        }
    }
}
