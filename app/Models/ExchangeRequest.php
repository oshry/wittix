<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRequest extends Model
{
    protected $fillable = [
        'quote_reference',
        'execution_reference',
        'source_currency',
        'target_currency',
        'source_amount',
        'target_amount',
        'fee_amount',
        'status',
        'provider_payload',
    ];

    protected $casts = [
        'provider_payload' => 'array',
    ];
}
