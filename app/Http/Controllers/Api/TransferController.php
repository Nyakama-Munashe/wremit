<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransferRequest;
use App\Http\Resources\TransferResource;
use App\Models\Transfer;
use App\Services\TransferPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function store(StoreTransferRequest $request, TransferPricing $pricing): JsonResponse
    {
        $validated = $request->validated();
        $quote = $pricing->quote((string) $validated['amount']);

        $transfer = Transfer::create([
            'customer_id' => $validated['customerId'],
            'recipient_id' => $validated['recipientId'],
            'amount' => $validated['amount'],
            'fee' => $quote['fee'],
            'total' => $quote['total'],
            'status' => 'PENDING',
        ]);

        return response()->json((new TransferResource($transfer))->resolve($request), 201);
    }

    public function show(Request $request, Transfer $transfer): JsonResponse
    {
        return response()->json((new TransferResource($transfer))->resolve($request));
    }

    public function cancel(Request $request, Transfer $transfer): JsonResponse
    {
        $updated = Transfer::query()
            ->whereKey($transfer->getKey())
            ->where('status', 'PENDING')
            ->update(['status' => 'CANCELLED']);

        if ($updated !== 1) {
            return response()->json([
                'message' => 'Only pending transfers can be cancelled.',
            ], 409);
        }

        return response()->json((new TransferResource($transfer->refresh()))->resolve($request));
    }
}
