<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreTransferRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'recipientId' => [
                'required',
                'integer',
                Rule::exists('recipients', 'id')->where('customer_id', $this->input('customerId')),
            ],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'between:10,1000'],
        ];
    }
}
