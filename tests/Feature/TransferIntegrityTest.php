<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TransferIntegrityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_database_rejects_a_transfer_with_an_incorrect_total_on_insert(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();

        try {
            Transfer::factory()->for($customer)->for($recipient)->create(['total' => '103.01']);
            $this->fail('The database should reject a total that does not equal amount plus fee.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Transfer total must equal amount plus fee.', $exception->getMessage());
        }

        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_database_rejects_an_update_that_breaks_the_total_invariant(): void
    {
        $customer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create();
        $transfer = Transfer::factory()->for($customer)->for($recipient)->create();

        try {
            $transfer->update(['total' => '103.01']);
            $this->fail('The database should reject a total that does not equal amount plus fee.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Transfer total must equal amount plus fee.', $exception->getMessage());
        }

        $this->assertDatabaseHas('transfers', [
            'id' => $transfer->id,
            'total' => '103.00',
        ]);
    }
}
