<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'number',
        'account_name',
        'type',
        'is_active',
        'is_under_review',
    ];

    public function balances(): HasMany
    {
        return $this->hasMany(AccountBalance::class);
    }

    public function isApprovedAndActive(): bool
    {
        return (bool) $this->is_active && !(bool) $this->is_under_review;
    }
}
