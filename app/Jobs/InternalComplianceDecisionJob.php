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
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class InternalComplianceDecisionJob implements ShouldQueue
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
            /** @var InternalTransfer $transfer */
            $transfer = InternalTransfer::findOrFail($this->transferId);
            $transfer = $service->transitionToExecution($transfer, $this->ip);

            $shouldReject = $transfer->amount >= 200000;

            if ($shouldReject) {
                InternalRejectActionJob::dispatch(
                    $transfer,
                    250,
                    $this->ip
                );

                return;
            }

            Bus::dispatchChain([
                new InternalExecuteActionJob($transfer, (int) $transfer->fee_amount, $this->ip),
                new MonitoringTransferJob($transfer->id),
                new AppAccountChargeDebtsJob((int) $transfer->receiver_account_id),
            ]);
        } catch (Exception $exception) {
            Log::error('InternalComplianceDecisionJob failed', ['transfer_id' => $this->transferId]);
            throw $exception;
        }
    }
}
