<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    protected $fillable = [
        'internal_transfer_id',
        'balance_id',
        'entry_type',
        'amount',
        'pre_balance',
        'post_balance',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function balance(): BelongsTo
    {
        return $this->belongsTo(AccountBalance::class, 'balance_id');
    }
}
