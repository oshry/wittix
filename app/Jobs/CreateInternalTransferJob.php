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

class CreateInternalTransferJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $senderAccountId;
    private int $receiverAccountId;
    private string $senderCurrencyCode;
    private string $receiverCurrencyCode;
    private int $amount;
    private int $feeAmount;
    private ?string $ip;

    public function __construct(
        int $senderAccountId,
        int $receiverAccountId,
        string $senderCurrencyCode,
        string $receiverCurrencyCode,
        int $amount,
        int $feeAmount,
        ?string $ip = null
    ) {
        $this->queue = 'transfers';
        $this->senderAccountId = $senderAccountId;
        $this->receiverAccountId = $receiverAccountId;
        $this->senderCurrencyCode = $senderCurrencyCode;
        $this->receiverCurrencyCode = $receiverCurrencyCode;
        $this->amount = $amount;
        $this->feeAmount = $feeAmount;
        $this->ip = $ip;
    }

    public function handle(InternalTransferService $service): InternalTransfer
    {
        try {
            $transfer = $service->createTransferDraftFromIds(
                $this->senderAccountId,
                $this->receiverAccountId,
                $this->senderCurrencyCode,
                $this->receiverCurrencyCode,
                $this->amount,
                $this->feeAmount
            );

            ReserveInternalFundsJob::dispatch($transfer->id, $this->ip);

            return $transfer->fresh();
        } catch (Exception $exception) {
            Log::error('CreateInternalTransferJob failed', ['error' => $exception->getMessage()]);
            throw $exception;
        }
    }
}
