<?php

use App\Http\Controllers\MockExchangeController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'v1'], function () {
    Route::post('quotes', [MockExchangeController::class, 'quote']);
    Route::post('exchanges', [MockExchangeController::class, 'exchange']);
});
