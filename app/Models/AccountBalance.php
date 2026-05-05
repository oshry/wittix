<?php

namespace App\Models;

use App\Enums\AccountBalanceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountBalance extends Model
{
    protected $fillable = [
        'account_id',
        'currency_code',
        'type',
        'available_balance',
        'locked_fund_balance',
        'locked_fee_balance',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function hasSufficientFunds(int $amount): bool
    {
        return $this->available_balance >= $amount;
    }

    public function isCustody(): bool
    {
        return $this->type === AccountBalanceType::CUSTODY;
    }

    public function reserve(int $amount, int $fee): void
    {
        $this->available_balance -= ($amount + $fee);
        $this->locked_fund_balance += $amount;
        $this->locked_fee_balance += $fee;
        $this->save();
    }

    public function releaseReservation(int $amount, int $fee): void
    {
        $this->locked_fund_balance -= $amount;
        $this->locked_fee_balance -= $fee;
        $this->available_balance += ($amount + $fee);
        $this->save();
    }
}
