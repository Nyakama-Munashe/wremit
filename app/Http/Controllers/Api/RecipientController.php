<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipientRequest;
use App\Models\Customer;
use App\Models\Recipient;
use Illuminate\Http\JsonResponse;

class RecipientController extends Controller
{
    public function index(Customer $customer): JsonResponse
    {
        $recipients = $customer->recipients()
            ->orderBy('id')
            ->get(['id', 'customer_id', 'name', 'payout_method'])
            ->map(fn (Recipient $recipient): array => [
                'id' => $recipient->id,
                'customerId' => $recipient->customer_id,
                'name' => $recipient->name,
                'payoutMethod' => $recipient->payout_method,
            ]);

        return response()->json($recipients);
    }

    public function store(StoreRecipientRequest $request, Customer $customer): JsonResponse
    {
        $validated = $request->validated();
        $recipient = $customer->recipients()->create([
            'name' => $validated['name'],
            'payout_method' => $validated['payoutMethod'],
            'account_details' => $validated['accountDetails'],
        ]);

        return response()->json([
            'id' => $recipient->id,
            'customerId' => $recipient->customer_id,
            'name' => $recipient->name,
            'payoutMethod' => $recipient->payout_method,
        ], 201);
    }

    public function update(StoreRecipientRequest $request, Customer $customer, Recipient $recipient): JsonResponse
    {
        $validated = $request->validated();
        $recipient->update([
            'name' => $validated['name'],
            'payout_method' => $validated['payoutMethod'],
            'account_details' => $validated['accountDetails'],
        ]);

        return response()->json([
            'id' => $recipient->id,
            'customerId' => $recipient->customer_id,
            'name' => $recipient->name,
            'payoutMethod' => $recipient->payout_method,
        ]);
    }
}
