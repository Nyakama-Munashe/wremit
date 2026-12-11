<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TransferReadTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_existing_transfer_is_returned(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $transfer = Transfer::factory()->for($customer)->for($recipient)->create();

        $this->getJson('/transfers/'.$transfer->id)
            ->assertOk()
            ->assertJsonPath('id', $transfer->id)
            ->assertJsonPath('status', 'PENDING');
    }

    public function test_missing_transfer_returns_404(): void
    {
        $this->getJson('/transfers/999999')->assertNotFound();
    }
}
