<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'recipient_id' => Recipient::factory(),
            'amount' => '100.00',
            'fee' => '3.00',
            'total' => '103.00',
            'status' => 'PENDING',
        ];
    }
}
