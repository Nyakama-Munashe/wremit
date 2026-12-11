<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListCustomerTransfersRequest;
use App\Http\Resources\TransferResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class CustomerTransferController extends Controller
{
    public function index(ListCustomerTransfersRequest $request, Customer $customer): JsonResponse
    {
        $transfers = $customer->transfers()
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(TransferResource::collection($transfers)->resolve($request));
    }
}
