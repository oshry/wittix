<?php

namespace App\Services;

use App\Enums\TransferStatus;
use App\Exceptions\GeneralValidationException;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\InternalTransfer;
use App\Services\Exchange\MockExchangeProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InternalTransferService
{
    private LedgerService $ledgerService;
    private MockExchangeProvider $exchangeProvider;

    public function __construct(LedgerService $ledgerService, MockExchangeProvider $exchangeProvider)
    {
        $this->ledgerService = $ledgerService;
        $this->exchangeProvider = $exchangeProvider;
    }

    public function list(array $filters)
    {
        return InternalTransfer::with(['senderAccount', 'receiverAccount', 'senderBalance', 'receiverBalance'])
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($filters['from_date'] ?? null, function ($query, $fromDate) {
                $query->where('created_at', '>=', $fromDate);
            })
            ->when($filters['till_date'] ?? null, function ($query, $tillDate) {
                $query->where('created_at', '<=', $tillDate);
            })
            ->orderByDesc('created_at');
    }

    public function createTransferDraftFromIds(
        int $senderAccountId,
        int $receiverAccountId,
        string $senderCurrencyCode,
        string $receiverCurrencyCode,
        int $amount,
        int $feeAmount
    ): InternalTransfer {
        if ($senderAccountId === $receiverAccountId) {
            throw new GeneralValidationException('Internal transfer can not be between same account');
        }

        /** @var Account|null $senderAccount */
        $senderAccount = Account::find($senderAccountId);
        /** @var Account|null $receiverAccount */
        $receiverAccount = Account::find($receiverAccountId);
        if (!$senderAccount || !$receiverAccount) {
            throw new GeneralValidationException('One of the accounts does not exist');
        }
        if (!$senderAccount->isApprovedAndActive() || !$receiverAccount->isApprovedAndActive()) {
            throw new GeneralValidationException('Sender or receiver account is not approved and active');
        }

        /** @var AccountBalance|null $senderBalance */
        $senderBalance = AccountBalance::query()
            ->where('account_id', $senderAccountId)
            ->where('currency_code', strtoupper($senderCurrencyCode))
            ->first();
        /** @var AccountBalance|null $receiverBalance */
        $receiverBalance = AccountBalance::query()
            ->where('account_id', $receiverAccountId)
            ->where('currency_code', strtoupper($receiverCurrencyCode))
            ->first();
        if (!$senderBalance || !$receiverBalance) {
            throw new GeneralValidationException('One of the account balances does not exist');
        }

        $isCrossCurrency = $senderBalance->currency_code !== $receiverBalance->currency_code;
        $exchangeQuote = null;
        $actualAmount = $amount;

        if ($isCrossCurrency) {
            $exchangeQuote = $this->exchangeProvider->quote(
                $senderBalance->currency_code,
                $receiverBalance->currency_code,
                $amount
            );
            $actualAmount = $amount + $exchangeQuote['fee_amount'];
        }

        if (!$senderBalance->hasSufficientFunds($actualAmount + $feeAmount)) {
            throw new GeneralValidationException('Not enough funds');
        }

        return DB::transaction(function () use ($senderAccount, $receiverAccount, $senderBalance, $receiverBalance, $amount, $feeAmount, $exchangeQuote) {
            $transferData = [
                'sender_account_id' => $senderAccount->id,
                'receiver_account_id' => $receiverAccount->id,
                'sender_balance_id' => $senderBalance->id,
                'receiver_balance_id' => $receiverBalance->id,
                'amount' => $amount,
                'fee_amount' => $feeAmount,
                'currency_code' => $senderBalance->currency_code,
            ];

            if ($exchangeQuote) {
                $transferData['exchange_source_currency'] = $exchangeQuote['source_currency'];
                $transferData['exchange_target_currency'] = $exchangeQuote['target_currency'];
                $transferData['exchange_source_amount'] = $exchangeQuote['source_amount'];
                $transferData['exchange_target_amount'] = $exchangeQuote['target_amount'];
                $transferData['exchange_quote_reference'] = $exchangeQuote['quote_reference'];
            }

            $transfer = InternalTransfer::createDraft($transferData);

            return $transfer->fresh();
        });
    }

    public function reserveTransfer(InternalTransfer $transfer, ?string $ip = null): InternalTransfer
    {
        if ($transfer->status !== TransferStatus::DRAFT) {
            throw new GeneralValidationException('Cannot reserve transfer in status ' . $transfer->status);
        }

        return DB::transaction(function () use ($transfer, $ip) {
            $senderBalance = $transfer->senderBalance()->lockForUpdate()->firstOrFail();
            if (!$senderBalance->hasSufficientFunds((int) $transfer->amount + (int) $transfer->fee_amount)) {
                throw new GeneralValidationException('Not enough funds');
            }

            $senderPre = (int) $senderBalance->available_balance;
            $senderBalance->reserve((int) $transfer->amount, (int) $transfer->fee_amount);
            $this->ledgerService->record(
                $senderBalance,
                'reserve',
                -((int) $transfer->amount + (int) $transfer->fee_amount),
                $senderPre,
                (int) $senderBalance->available_balance,
                $transfer->id,
                ['amount' => (int) $transfer->amount, 'fee' => (int) $transfer->fee_amount]
            );

            $transfer->changeStatus(TransferStatus::COMPLIANCE, 'Reserved and moved to compliance', $ip);
            return $transfer->fresh();
        });
    }

    public function transitionToExecution(InternalTransfer $transfer, ?string $ip = null): InternalTransfer
    {
        if (!in_array($transfer->status, [TransferStatus::COMPLIANCE, TransferStatus::DRAFT], true)) {
            throw new GeneralValidationException('Cannot move transfer to execution from status ' . $transfer->status);
        }

        $transfer->changeStatus(TransferStatus::EXECUTION, 'Approved for execution', $ip);

        return $transfer->fresh();
    }

    public function executeTransfer(InternalTransfer $transfer, int $feeAmount, ?string $ip = null): InternalTransfer
    {
        if ($transfer->status !== TransferStatus::EXECUTION) {
            throw new GeneralValidationException('Cannot execute internal transfer when it is not on execution status');
        }
        return DB::transaction(function () use ($transfer, $feeAmount, $ip) {
            $senderBalance = $transfer->senderBalance()->lockForUpdate()->firstOrFail();
            $receiverBalance = $transfer->receiverBalance()->lockForUpdate()->firstOrFail();

            $isCrossCurrency = $senderBalance->currency_code !== $receiverBalance->currency_code;
            $amountToCredit = (int) $transfer->amount;

            if ($isCrossCurrency && $transfer->exchange_quote_reference) {
                $exchangeResult = $this->exchangeProvider->exchange($transfer->exchange_quote_reference);
                $amountToCredit = (int) $exchangeResult['target_amount'];
            }

            if ($senderBalance->locked_fund_balance < $transfer->amount) {
                throw new GeneralValidationException('Not enough locked funds to execute transfer');
            }

            $feeDiff = max(0, $feeAmount - $senderBalance->locked_fee_balance);
            if ($feeDiff > $senderBalance->available_balance) {
                throw new GeneralValidationException('Not enough available funds to charge fee');
            }

            $senderLockedFundPre = (int) $senderBalance->locked_fund_balance;
            $senderLockedFeePre = (int) $senderBalance->locked_fee_balance;
            $receiverAvailablePre = (int) $receiverBalance->available_balance;

            $senderBalance->locked_fund_balance -= $transfer->amount;
            $senderBalance->locked_fee_balance -= min($senderBalance->locked_fee_balance, $feeAmount);
            $additionalFee = max(0, $feeAmount - $senderLockedFeePre);
            $senderBalance->available_balance -= $additionalFee;
            $senderBalance->save();

            $receiverBalance->available_balance += $amountToCredit;
            $receiverBalance->save();

            $this->ledgerService->record(
                $senderBalance,
                'settle_release_locked_fund',
                -$transfer->amount,
                $senderLockedFundPre,
                (int) $senderBalance->locked_fund_balance,
                $transfer->id
            );
            $this->ledgerService->record(
                $senderBalance,
                'charge_fee',
                -$feeAmount,
                $senderLockedFeePre,
                (int) $senderBalance->locked_fee_balance,
                $transfer->id
            );
            $this->ledgerService->record(
                $receiverBalance,
                'credit_transfer',
                $transfer->amount,
                $receiverAvailablePre,
                (int) $receiverBalance->available_balance,
                $transfer->id
            );

            $transfer->charged_fee_amount = $feeAmount;
            $transfer->executed_at = Carbon::now();
            $transfer->save();
            $transfer->changeStatus(TransferStatus::COMPLETED, '', $ip);

            return $transfer->fresh();
        });
    }

    public function rejectTransfer(
        InternalTransfer $transfer,
        int $penaltyFee,
        ?string $ip = null
    ): InternalTransfer {
        if (!in_array($transfer->status, [TransferStatus::COMPLIANCE, TransferStatus::EXECUTION], true)) {
            throw new GeneralValidationException('Can not reject transfer in status ' . $transfer->status);
        }
        return DB::transaction(function () use ($transfer, $penaltyFee, $ip) {
            $senderBalance = $transfer->senderBalance()->lockForUpdate()->firstOrFail();
            if ($penaltyFee > 0 && ($senderBalance->locked_fee_balance + $senderBalance->available_balance) < $penaltyFee) {
                throw new GeneralValidationException('Not enough money to charge additional rejection fee');
            }

            $availablePre = (int) $senderBalance->available_balance;

            $senderBalance->releaseReservation($transfer->amount, $transfer->fee_amount);
            if ($penaltyFee > 0) {
                $senderBalance->available_balance -= $penaltyFee;
                $senderBalance->save();
            }

            $this->ledgerService->record(
                $senderBalance,
                'reject_release_reservation',
                $transfer->amount + $transfer->fee_amount,
                $availablePre,
                (int) $senderBalance->available_balance,
                $transfer->id,
                ['penalty_fee' => $penaltyFee]
            );

            $transfer->charged_fee_amount = $penaltyFee;
            $transfer->refund_fee_amount = $transfer->fee_amount;
            $transfer->changeStatus(TransferStatus::REJECTED, '', $ip);

            return $transfer->fresh();
        });
    }
}
