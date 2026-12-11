<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Recipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipient>
 */
class RecipientFactory extends Factory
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
            'name' => fake()->name(),
            'payout_method' => 'BANK_TRANSFER',
            'account_details' => [
                'bankName' => 'Demo Bank',
                'accountName' => fake()->name(),
                'accountNumber' => fake()->numerify('##########'),
                'branchCode' => '0001',
            ],
        ];
    }
}
