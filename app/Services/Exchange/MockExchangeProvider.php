<?php

namespace App\Services\Exchange;

use App\Models\ExchangeRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MockExchangeProvider
{
    public function quote(string $sourceCurrency, string $targetCurrency, int $sourceAmount): array
    {
        $pair = $sourceCurrency . ':' . $targetCurrency;
        $baseRate = (float) (config('exchange.rate_matrix.' . $pair) ?: 1);
        $spreadBps = (int) config('exchange.default_spread_bps', 45);
        $feeBps = (int) config('exchange.fee_bps', 20);

        $effectiveRate = $baseRate * (1 - ($spreadBps / 10000));
        $targetAmount = (int) floor($sourceAmount * $effectiveRate);
        $feeAmount = (int) floor(($sourceAmount * $feeBps) / 10000);
        $quoteRef = 'quote_' . Str::lower(Str::random(16));

        ExchangeRequest::create([
            'quote_reference' => $quoteRef,
            'source_currency' => $sourceCurrency,
            'target_currency' => $targetCurrency,
            'source_amount' => $sourceAmount,
            'target_amount' => $targetAmount,
            'fee_amount' => $feeAmount,
            'status' => 'quoted',
            'provider_payload' => [
                'rate' => $effectiveRate,
                'spread_bps' => $spreadBps,
                'fee_bps' => $feeBps,
            ],
        ]);

        return [
            'quote_reference' => $quoteRef,
            'source_currency' => $sourceCurrency,
            'target_currency' => $targetCurrency,
            'source_amount' => $sourceAmount,
            'target_amount' => $targetAmount,
            'fee_amount' => $feeAmount,
            'rate' => $effectiveRate,
            'status' => 'quoted',
        ];
    }

    public function exchange(string $quoteReference): array
    {
        $request = ExchangeRequest::where('quote_reference', $quoteReference)->firstOrFail();
        $executionRef = 'exec_' . Str::lower(Str::random(16));

        $request->execution_reference = $executionRef;
        $request->status = 'completed';
        $request->save();

        Log::info('Mock exchange execution completed', [
            'quote_reference' => $request->quote_reference,
            'execution_reference' => $executionRef,
            'source_currency' => $request->source_currency,
            'target_currency' => $request->target_currency,
        ]);

        return [
            'quote_reference' => $request->quote_reference,
            'execution_reference' => $executionRef,
            'status' => $request->status,
            'source_currency' => $request->source_currency,
            'target_currency' => $request->target_currency,
            'source_amount' => (int) $request->source_amount,
            'target_amount' => (int) $request->target_amount,
            'fee_amount' => (int) $request->fee_amount,
        ];
    }
}
