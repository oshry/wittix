<?php

return [
    'default_spread_bps' => env('EXCHANGE_DEFAULT_SPREAD_BPS', 45),
    'fee_bps' => env('EXCHANGE_FEE_BPS', 20),
    'execution_sink_url' => env('EXCHANGE_EXECUTION_SINK_URL', 'http://127.0.0.1:65535/v1/settlements'),
    'execution_sink_timeout_ms' => env('EXCHANGE_EXECUTION_SINK_TIMEOUT_MS', 180),
    'rate_matrix' => [
        'EUR:USD' => 1.09,
        'USD:EUR' => 0.917431,
        'EUR:GBP' => 0.86,
        'GBP:EUR' => 1.16279,
        'USD:GBP' => 0.79,
        'GBP:USD' => 1.26582,
    ],
];
