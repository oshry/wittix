<?php

namespace App\Http\Controllers;

use App\Services\Exchange\BankingCircleLikeClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MockExchangeController extends Controller
{
    private BankingCircleLikeClient $client;

    public function __construct(BankingCircleLikeClient $client)
    {
        $this->client = $client;
    }

    public function quote(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'source_currency' => ['required', 'string', 'size:3'],
            'target_currency' => ['required', 'string', 'size:3'],
            'source_amount' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json(
            $this->client->createQuote(
                strtoupper($payload['source_currency']),
                strtoupper($payload['target_currency']),
                (int) $payload['source_amount']
            )
        );
    }

    public function exchange(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'quote_reference' => ['required', 'string'],
        ]);

        return response()->json($this->client->executeQuote($payload['quote_reference']));
    }
}
