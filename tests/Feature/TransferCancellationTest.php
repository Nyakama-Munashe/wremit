<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TransferCancellationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pending_transfer_can_be_cancelled(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $transfer = Transfer::factory()->for($customer)->for($recipient)->create(['status' => 'PENDING']);

        $this->patchJson('/transfers/'.$transfer->id.'/cancel')
            ->assertOk()
            ->assertJsonPath('status', 'CANCELLED');

        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'status' => 'CANCELLED',
        ]);
    }

    public function test_non_pending_transfer_returns_409_and_remains_unchanged(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $transfer = Transfer::factory()->for($customer)->for($recipient)->create(['status' => 'PAID']);

        $this->patchJson('/transfers/'.$transfer->id.'/cancel')
            ->assertConflict()
            ->assertJsonPath('message', 'Only pending transfers can be cancelled.');

        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'status' => 'PAID',
        ]);
    }

    public function test_cancelling_an_already_cancelled_transfer_returns_409_and_keeps_it_cancelled(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $transfer = Transfer::factory()->for($customer)->for($recipient)->create(['status' => 'PENDING']);

        $this->patchJson('/transfers/'.$transfer->id.'/cancel')
            ->assertOk()
            ->assertJsonPath('status', 'CANCELLED');

        $this->patchJson('/transfers/'.$transfer->id.'/cancel')
            ->assertConflict()
            ->assertJsonPath('message', 'Only pending transfers can be cancelled.');

        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'status' => 'CANCELLED',
        ]);
    }
}
