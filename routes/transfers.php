<?php

use App\Http\Controllers\Transfers\InternalTransfersController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'internal', 'namespace' => 'Transfers'], function () {
    Route::get('list', [InternalTransfersController::class, 'list']);
    Route::post('create', [InternalTransfersController::class, 'create']);
    Route::post('calculate/fee', [InternalTransfersController::class, 'calculateFee']);
    Route::post('exchange/quote', [InternalTransfersController::class, 'getExchangeQuote']);

    Route::group(['prefix' => '{internalTransfer}'], function () {
        Route::get('/', [InternalTransfersController::class, 'details']);
    });
});
