<?php

namespace App\Http\Controllers\Transfers;

use App\Http\Controllers\Controller;
use App\Http\Requests\InternalTransferCalculateFeeRequest;
use App\Http\Requests\InternalTransferCreateRequest;
use App\Http\Requests\InternalTransfersListRequest;
use App\Http\Resources\LaravelPaginatorWrapperResource;
use App\Jobs\CreateInternalTransferJob;
use App\Models\InternalTransfer;
use App\Services\InternalTransferService;
use App\Services\Exchange\MockExchangeProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalTransfersController extends Controller
{
    private InternalTransferService $service;

    public function __construct(InternalTransferService $service)
    {
        $this->service = $service;
    }

    public function list(InternalTransfersListRequest $request): array
    {
        return (new LaravelPaginatorWrapperResource(
            $this->service->list($request->validated()),
            (int) ($request->get('limit', 25))
        ))->transformItems(function (InternalTransfer $transfer) {
            return [
                'id' => $transfer->id,
                'uid' => $transfer->uid,
                'status' => $transfer->status,
                'executed_at' => optional($transfer->executed_at)->toIso8601String(),
                'created_at' => optional($transfer->created_at)->toIso8601String(),
                'currency_code' => $transfer->currency_code,
                'amount' => $transfer->amount,
                'fee_amount' => $transfer->fee_amount,
                'sender_account' => [
                    'id' => $transfer->senderAccount->id,
                    'number' => $transfer->senderAccount->number,
                    'name' => $transfer->senderAccount->account_name,
                    'type' => $transfer->senderAccount->type,
                ],
                'receiver_account' => [
                    'id' => $transfer->receiverAccount->id,
                    'number' => $transfer->receiverAccount->number,
                    'name' => $transfer->receiverAccount->account_name,
                    'type' => $transfer->receiverAccount->type,
                ],
            ];
        });
    }

    public function details(Request $request, InternalTransfer $internalTransfer): JsonResponse
    {
        $internalTransfer->loadMissing([
            'senderAccount',
            'receiverAccount',
            'senderBalance',
            'receiverBalance',
            'statusChanges',
        ]);

        return response()->json([
            'id' => $internalTransfer->id,
            'uid' => $internalTransfer->uid,
            'status' => $internalTransfer->status,
            'created_at' => optional($internalTransfer->created_at)->toIso8601String(),
            'executed_at' => optional($internalTransfer->executed_at)->toIso8601String(),
            'amount' => $internalTransfer->amount,
            'fee' => [
                'charged_fee' => $internalTransfer->charged_fee_amount,
                'refund_fee' => $internalTransfer->refund_fee_amount,
                'default_fee' => $internalTransfer->fee_amount,
            ],
            'currency_code' => $internalTransfer->currency_code,
            'sender_balance' => [
                'id' => $internalTransfer->senderBalance->id,
                'currency_code' => $internalTransfer->senderBalance->currency_code,
                'available_balance' => $internalTransfer->senderBalance->available_balance,
                'locked_fund_balance' => $internalTransfer->senderBalance->locked_fund_balance,
                'locked_fee_balance' => $internalTransfer->senderBalance->locked_fee_balance,
            ],
            'receiver_balance' => [
                'id' => $internalTransfer->receiverBalance->id,
                'currency_code' => $internalTransfer->receiverBalance->currency_code,
                'available_balance' => $internalTransfer->receiverBalance->available_balance,
            ],
            'status_changes' => $internalTransfer->statusChanges
                ->map(function ($change) {
                    return $change->only('id', 'from_status', 'to_status', 'ip_address', 'created_at');
                })
                ->values(),
            'exchange' => [
                'source_currency' => $internalTransfer->exchange_source_currency,
                'target_currency' => $internalTransfer->exchange_target_currency,
                'source_amount' => $internalTransfer->exchange_source_amount,
                'target_amount' => $internalTransfer->exchange_target_amount,
                'quote_reference' => $internalTransfer->exchange_quote_reference,
            ],
        ]);
    }

    public function create(InternalTransferCreateRequest $request): JsonResponse
    {
        /** @var InternalTransfer $transfer */
        $transfer = CreateInternalTransferJob::dispatchNow(
            (int) $request->sender_account_id,
            (int) $request->receiver_account_id,
            (string) $request->sender_currency_code,
            (string) $request->receiver_currency_code,
            (int) $request->amount,
            (int) $request->fee_amount,
            $request->ip()
        );

        return response()->json([
            'ok' => true,
            'id' => $transfer->id,
            'uid' => $transfer->uid,
            'status' => $transfer->status,
        ]);
    }

    public function calculateFee(InternalTransferCalculateFeeRequest $request): JsonResponse
    {
        return response()->json([
            'fee' => InternalTransfer::calculateFee(
                $request->sender_account,
                $request->receiver_account->type,
                (int) $request->amount
            ),
        ]);
    }

    public function getExchangeQuote(Request $request, MockExchangeProvider $exchangeProvider): JsonResponse
    {
        $validated = $request->validate([
            'source_currency' => ['required', 'string', 'size:3'],
            'target_currency' => ['required', 'string', 'size:3'],
            'source_amount' => ['required', 'integer', 'min:1'],
        ]);

        $quote = $exchangeProvider->quote(
            strtoupper($validated['source_currency']),
            strtoupper($validated['target_currency']),
            (int) $validated['source_amount']
        );

        return response()->json($quote);
    }
}
