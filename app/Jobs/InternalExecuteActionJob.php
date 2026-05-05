<?php

namespace App\Jobs;

use App\Enums\TransferStatus;
use App\Models\InternalTransfer;
use App\Services\InternalTransferService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class InternalExecuteActionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;
    public int $backoff = 1;

    protected InternalTransfer $transfer;
    protected int $feeAmount;
    protected ?string $ip;

    public function __construct(InternalTransfer $transfer, int $feeAmount, ?string $ip = null)
    {
        $this->queue = 'transfers';
        $this->transfer = $transfer;
        $this->feeAmount = $feeAmount;
        $this->ip = $ip;
    }

    public function handle(InternalTransferService $service): void
    {
        try {
            self::validate($this->transfer);
            $service->executeTransfer($this->transfer, $this->feeAmount, $this->ip);
            $this->notifyExchangeNotificationProvider($this->transfer);
        } catch (Exception $exception) {
            $this->transfer->system_error = $exception->getMessage();
            $this->transfer->save();
            Log::error('InternalExecuteActionJob failed', [
                'transfer_id' => $this->transfer->id,
                'attempt' => method_exists($this, 'attempts') ? $this->attempts() : null,
                'error' => $exception->getMessage(),
            ]);
            throw $exception;
        }
    }

    private function notifyExchangeNotificationProvider(InternalTransfer $transfer): void
    {
        $transfer->loadMissing(['senderBalance', 'receiverBalance']);
        $isCrossCurrency = $transfer->senderBalance->currency_code !== $transfer->receiverBalance->currency_code;
        if (!$isCrossCurrency) {
            return;
        }

        $timeoutMs = (int) config('exchange.notification_provider_timeout_ms', 180);
        $url = (string) config('exchange.notification_provider_url', 'http://127.0.0.1:65535/v1/notifications');

        try {
            Http::timeout(max(0.05, $timeoutMs / 1000))
                ->post($url, [
                    'transfer_id' => $transfer->id,
                    'transfer_uid' => $transfer->uid,
                    'quote_reference' => $transfer->exchange_quote_reference,
                ])
                ->throw();
        } catch (RequestException $exception) {
            Log::warning('Exchange notification provider call failed after execution', [
                'transfer_id' => $transfer->id,
                'url' => $url,
                'status' => optional($exception->response)->status(),
            ]);

            throw $exception;
        }
    }

    public static function validate(InternalTransfer $transfer): void
    {
        if ($transfer->status !== TransferStatus::EXECUTION) {
            throw new \RuntimeException('Cannot execute transfer when status is ' . $transfer->status);
        }
    }
}
