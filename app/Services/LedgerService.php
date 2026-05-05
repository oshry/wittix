<?php

namespace App\Services;

use App\Models\AccountBalance;
use App\Models\LedgerEntry;

class LedgerService
{
    public function record(
        AccountBalance $balance,
        string $entryType,
        int $amount,
        int $preBalance,
        int $postBalance,
        ?int $transferId = null,
        array $meta = []
    ): void {
        LedgerEntry::create([
            'internal_transfer_id' => $transferId,
            'balance_id' => $balance->id,
            'entry_type' => $entryType,
            'amount' => $amount,
            'pre_balance' => $preBalance,
            'post_balance' => $postBalance,
            'meta' => $meta,
        ]);
    }
}
