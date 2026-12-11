<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransferCreationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_transfer_is_saved_with_the_fee_and_total_and_returns_201(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();

        $response = $this->postJson('/transfers', [
            'customerId' => $customer->id,
            'recipientId' => $recipient->id,
            'amount' => '100.00',
        ]);

        $response->assertCreated()->assertJsonPath('customerId', $customer->id)
            ->assertJsonPath('recipientId', $recipient->id)
            ->assertJsonPath('amount', '100.00')
            ->assertJsonPath('fee', '3.00')
            ->assertJsonPath('total', '103.00')
            ->assertJsonPath('status', 'PENDING');

        $this->assertDatabaseHas('transfers', [
            'customer_id' => $customer->id,
            'recipient_id' => $recipient->id,
            'amount' => '100.00',
            'fee' => '3.00',
            'total' => '103.00',
            'status' => 'PENDING',
        ]);
    }

    public function test_invalid_amount_returns_400_and_does_not_create_a_transfer(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();

        $this->postJson('/transfers', [
            'customerId' => $customer->id,
            'recipientId' => $recipient->id,
            'amount' => '9.99',
        ])->assertBadRequest()
            ->assertJsonPath('message', 'The given data was invalid.')
            ->assertJsonPath('errors.amount.0', 'The amount field must be between 10 and 1000.');

        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_recipient_from_another_customer_returns_400(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($otherCustomer)->create();

        $this->postJson('/transfers', [
            'customerId' => $customer->id,
            'recipientId' => $recipient->id,
            'amount' => '20.00',
        ])->assertBadRequest()
            ->assertJsonPath('errors.recipientId.0', 'The selected recipient id is invalid.');

        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_unknown_customer_returns_400(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();

        $this->postJson('/transfers', [
            'customerId' => $customer->id + 100,
            'recipientId' => $recipient->id,
            'amount' => '20.00',
        ])->assertBadRequest()
            ->assertJsonPath('errors.customerId.0', 'The selected customer id is invalid.');

        $this->assertDatabaseCount('transfers', 0);
    }

    public static function validAmountBoundaries(): array
    {
        return [
            'minimum' => ['10.00', '2.00', '12.00'],
            'maximum' => ['1000.00', '30.00', '1030.00'],
        ];
    }

    #[DataProvider('validAmountBoundaries')]
    public function test_amount_boundaries_are_accepted(string $amount, string $fee, string $total): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();

        $this->postJson('/transfers', [
            'customerId' => $customer->id,
            'recipientId' => $recipient->id,
            'amount' => $amount,
        ])->assertCreated()
            ->assertJsonPath('amount', $amount)
            ->assertJsonPath('fee', $fee)
            ->assertJsonPath('total', $total);
    }
}
