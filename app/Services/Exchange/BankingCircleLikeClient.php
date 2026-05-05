<?php

namespace App\Services\Exchange;

class BankingCircleLikeClient
{
    private MockExchangeProvider $provider;

    public function __construct(MockExchangeProvider $provider)
    {
        $this->provider = $provider;
    }

    public function createQuote(string $sourceCurrency, string $targetCurrency, int $sourceAmount): array
    {
        return $this->provider->quote($sourceCurrency, $targetCurrency, $sourceAmount);
    }

    public function executeQuote(string $quoteReference): array
    {
        return $this->provider->exchange($quoteReference);
    }
}
