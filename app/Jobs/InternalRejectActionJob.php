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
class InternalRejectActionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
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
            $service->rejectTransfer($this->transfer, $this->feeAmount, $this->ip);
        } catch (Exception $exception) {
            $this->transfer->system_error = $exception->getMessage();
            $this->transfer->save();
            Log::error('InternalRejectActionJob failed', ['transfer_id' => $this->transfer->id]);
            throw $exception;
        }
    }
    public static function validate(InternalTransfer $transfer): void
    {
        if (!in_array($transfer->status, [TransferStatus::COMPLIANCE, TransferStatus::EXECUTION], true)) {
            throw new \RuntimeException('Cannot reject transfer when status is ' . $transfer->status);
        }
    }
}
