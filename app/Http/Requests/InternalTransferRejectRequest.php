<?php

namespace App\Http\Requests;

use App\Models\InternalTransfer;
use Illuminate\Foundation\Http\FormRequest;

class InternalTransferRejectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'penalty' => ['nullable', 'integer', 'min:0'],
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
            if (!$transfer) {
                $validator->errors()->add('internal_transfer', 'Transfer not found');
            }
        });
    }
}
