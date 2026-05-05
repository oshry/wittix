<?php

namespace App\Http\Requests;

use App\Enums\TransferStatus;
use App\Models\InternalTransfer;
use Illuminate\Foundation\Http\FormRequest;

class InternalTransferExecuteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fee_amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return;
            }

            /** @var InternalTransfer $transfer */
            $transfer = $this->route('internalTransfer');
            if ($transfer->status !== TransferStatus::EXECUTION) {
                $validator->errors()->add('internal_transfer', 'Transfer must be in execution status');
            }
        });
    }
}
