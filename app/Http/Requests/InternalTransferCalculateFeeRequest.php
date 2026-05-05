<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;

class InternalTransferCalculateFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_account_id' => ['required', 'integer'],
            'receiver_account_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return;
            }

            $accounts = Account::whereIn('id', [$this->sender_account_id, $this->receiver_account_id])->get();
            if ($accounts->count() !== 2) {
                $validator->errors()->add('sender_account_id', 'One of the accounts does not exist');
                return;
            }

            $this->merge([
                'sender_account' => $accounts->firstWhere('id', (int) $this->sender_account_id),
                'receiver_account' => $accounts->firstWhere('id', (int) $this->receiver_account_id),
            ]);
        });
    }
}
