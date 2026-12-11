<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CustomerTransferListingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_transfers_are_newest_first_and_can_be_filtered_by_status(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $olderPending = Transfer::factory()->for($customer)->for($recipient)->create([
            'status' => 'PENDING',
            'created_at' => now()->subHours(2),
        ]);
        $newerPaid = Transfer::factory()->for($customer)->for($recipient)->create([
            'status' => 'PAID',
            'created_at' => now()->subHour(),
        ]);
        $newerPending = Transfer::factory()->for($customer)->for($recipient)->create([
            'status' => 'PENDING',
            'created_at' => now(),
        ]);

        $this->getJson('/customers/'.$customer->id.'/transfers')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.id', $newerPending->id)
            ->assertJsonPath('2.id', $olderPending->id);

        $this->getJson('/customers/'.$customer->id.'/transfers?status=PENDING')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.status', 'PENDING');
    }

    public function test_invalid_status_filter_returns_400(): void
    {
        $customer = Customer::factory()->create();

        $this->getJson('/customers/'.$customer->id.'/transfers?status=UNKNOWN')
            ->assertBadRequest()
            ->assertJsonPath('errors.status.0', 'The selected status is invalid.');
    }
}
