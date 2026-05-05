<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\InternalTransfer;
use Illuminate\Foundation\Http\FormRequest;

class InternalTransferCreateRequest extends FormRequest
{
    private const BASELINE_CURRENCY = 'EUR';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_account_id' => ['required', 'integer'],
            'receiver_account_id' => ['required', 'integer'],
            'sender_currency_code' => ['nullable', 'string', 'size:3'],
            'receiver_currency_code' => ['nullable', 'string', 'size:3'],
            'amount' => ['required', 'integer', 'min:1'],
            'fee_amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $senderCurrency = strtoupper($this->sender_currency_code ?? self::BASELINE_CURRENCY);
            $receiverCurrency = strtoupper($this->receiver_currency_code ?? self::BASELINE_CURRENCY);
            
            $this->merge([
                'sender_currency_code' => $senderCurrency,
                'receiver_currency_code' => $receiverCurrency,
            ]);

            if ($validator->errors()->any()) {
                return;
            }

            if ((int) $this->sender_account_id === (int) $this->receiver_account_id) {
                $validator->errors()->add('sender_account_id', 'Internal transfer can not be between same account');
                return;
            }

            $accounts = Account::whereIn('id', [$this->sender_account_id, $this->receiver_account_id])->get();
            if ($accounts->count() !== 2) {
                $validator->errors()->add('sender_account_id', 'One of the accounts does not exist');
                return;
            }

            /** @var Account|null $sender */
            $sender = $accounts->firstWhere('id', (int) $this->sender_account_id);
            /** @var Account|null $receiver */
            $receiver = $accounts->firstWhere('id', (int) $this->receiver_account_id);

            if (!$sender || !$sender->isApprovedAndActive()) {
                $validator->errors()->add('sender_account_id', 'Sender account is not approved and active');
                return;
            }
            if (!$receiver || !$receiver->isApprovedAndActive()) {
                $validator->errors()->add('receiver_account_id', 'Receiver account is not approved and active');
                return;
            }

            $senderBalance = AccountBalance::where('account_id', $sender->id)
                ->where('currency_code', $senderCurrency)
                ->first();
            $receiverBalance = AccountBalance::where('account_id', $receiver->id)
                ->where('currency_code', $receiverCurrency)
                ->first();

            if (!$senderBalance) {
                $validator->errors()->add('sender_currency_code', "Sender account does not have a {$senderCurrency} balance");
                return;
            }
            if (!$receiverBalance) {
                $validator->errors()->add('receiver_currency_code', "Receiver account does not have a {$receiverCurrency} balance");
                return;
            }

            $calculatedFee = InternalTransfer::calculateFee(
                $sender,
                $receiver->type,
                (int) $this->amount
            );
            $requestedFee = (int) ($this->fee_amount ?? $calculatedFee);

            $totalRequired = (int) $this->amount + $requestedFee;
            if (!$senderBalance->hasSufficientFunds($totalRequired)) {
                $validator->errors()->add('amount', 'Not enough funds');
                return;
            }

            $this->merge([
                'sender_account' => $sender,
                'receiver_account' => $receiver,
                'sender_account_balance' => $senderBalance,
                'receiver_account_balance' => $receiverBalance,
                'fee_amount' => $requestedFee,
            ]);
        });
    }
}
