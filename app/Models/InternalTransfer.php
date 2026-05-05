<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class InternalTransfer extends Model
{
    protected $fillable = [
        'uid',
        'status',
        'sender_account_id',
        'receiver_account_id',
        'sender_balance_id',
        'receiver_balance_id',
        'amount',
        'fee_amount',
        'charged_fee_amount',
        'refund_fee_amount',
        'currency_code',
        'exchange_source_amount',
        'exchange_target_amount',
        'exchange_source_currency',
        'exchange_target_currency',
        'exchange_quote_reference',
        'executed_at',
        'system_error',
    ];

    protected $casts = [
        'executed_at' => 'datetime',
    ];

    public function senderAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'sender_account_id');
    }

    public function receiverAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'receiver_account_id');
    }

    public function senderBalance(): BelongsTo
    {
        return $this->belongsTo(AccountBalance::class, 'sender_balance_id');
    }

    public function receiverBalance(): BelongsTo
    {
        return $this->belongsTo(AccountBalance::class, 'receiver_balance_id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(TransferStatusChange::class);
    }

    public function changeStatus(string $status, string $reason = '', ?string $ip = null): void
    {
        $from = $this->status;
        $this->status = $status;
        $this->save();

        $this->statusChanges()->create([
            'from_status' => $from,
            'to_status' => $status,
            'reason' => $reason,
            'ip_address' => $ip,
        ]);
    }

    public static function calculateFee(Account $senderAccount, string $receiverType, int $amount): int
    {
        $bps = $senderAccount->type === 'business' ? 45 : 35;

        if ($receiverType === 'personal') {
            $bps += 5;
        }

        return (int) floor(($amount * $bps) / 10000);
    }

    public static function createDraft(array $payload): self
    {
        $transfer = self::create(array_merge($payload, [
            'uid' => (string) Str::uuid(),
            'status' => TransferStatus::DRAFT,
        ]));

        $transfer->statusChanges()->create([
            'from_status' => null,
            'to_status' => TransferStatus::DRAFT,
            'reason' => 'Created from API',
        ]);

        return $transfer;
    }
}
