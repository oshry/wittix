<?php

namespace App\Jobs;

use App\Enums\TransferStatus;
use App\Models\InternalTransfer;
use App\Services\InternalTransferService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class InternalTransferApproveActionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private InternalTransfer $transfer;
    private ?string $ip;

    public function __construct(InternalTransfer $transfer, ?string $ip = null)
    {
        $this->queue = 'transfers';
        $this->transfer = $transfer;
        $this->ip = $ip;
    }

    public function handle(InternalTransferService $service): void
    {
        try {
            self::validate($this->transfer);
            $service->transitionToExecution($this->transfer, $this->ip);
        } catch (Exception $exception) {
            $this->transfer->system_error = $exception->getMessage();
            $this->transfer->save();
            Log::error('InternalTransferApproveActionJob failed', ['transfer_id' => $this->transfer->id]);
            throw $exception;
        }
    }

    public static function validate(InternalTransfer $transfer): void
    {
        if (!in_array($transfer->status, [TransferStatus::DRAFT, TransferStatus::COMPLIANCE], true)) {
            throw new \RuntimeException('Transfer status is incorrect ' . $transfer->status);
        }
    }
}
