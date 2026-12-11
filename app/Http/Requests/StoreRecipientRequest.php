<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreRecipientRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'payoutMethod' => ['required', 'string', Rule::in(['BANK_TRANSFER', 'MOBILE_MONEY', 'CASH_PICKUP'])],
            'accountDetails' => ['required', 'array:bankName,accountName,accountNumber,branchCode,provider,phoneNumber,pickupNetwork'],
            'accountDetails.bankName' => ['required_if:payoutMethod,BANK_TRANSFER', 'prohibited_unless:payoutMethod,BANK_TRANSFER', 'string', 'max:120'],
            'accountDetails.accountName' => ['required_if:payoutMethod,BANK_TRANSFER', 'prohibited_unless:payoutMethod,BANK_TRANSFER', 'string', 'max:120'],
            'accountDetails.accountNumber' => ['required_if:payoutMethod,BANK_TRANSFER', 'prohibited_unless:payoutMethod,BANK_TRANSFER', 'string', 'max:64', 'regex:/^[A-Za-z0-9 -]{4,64}$/'],
            'accountDetails.branchCode' => ['nullable', 'prohibited_unless:payoutMethod,BANK_TRANSFER', 'string', 'max:64'],
            'accountDetails.provider' => ['required_if:payoutMethod,MOBILE_MONEY', 'prohibited_unless:payoutMethod,MOBILE_MONEY', 'string', 'max:120'],
            'accountDetails.phoneNumber' => ['required_if:payoutMethod,MOBILE_MONEY,CASH_PICKUP', 'prohibited_if:payoutMethod,BANK_TRANSFER', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'accountDetails.pickupNetwork' => ['required_if:payoutMethod,CASH_PICKUP', 'prohibited_unless:payoutMethod,CASH_PICKUP', 'string', 'max:120'],
        ];
    }
}
