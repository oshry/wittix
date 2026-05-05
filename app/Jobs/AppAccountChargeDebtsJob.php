<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AppAccountChargeDebtsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $accountId;

    public function __construct(int $accountId)
    {
        $this->queue = 'transfers';
        $this->accountId = $accountId;
    }

    public function handle(): void
    {
        Log::info('Charge debts hook executed', ['account_id' => $this->accountId]);
    }
}
