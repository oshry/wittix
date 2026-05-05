<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferStatusChange extends Model
{
    protected $fillable = [
        'internal_transfer_id',
        'from_status',
        'to_status',
        'reason',
        'changer_type',
        'changer_id',
        'ip_address',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(InternalTransfer::class, 'internal_transfer_id');
    }
}
