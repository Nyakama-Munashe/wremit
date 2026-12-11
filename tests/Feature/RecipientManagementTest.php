<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Recipient;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecipientManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_recipient_list_only_contains_that_customers_saved_recipients(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $recipient = Recipient::factory()->for($customer)->create(['name' => 'Amina Recipient']);
        Recipient::factory()->for($otherCustomer)->create(['name' => 'Other Customer Recipient']);

        $this->getJson('/customers/'.$customer->id.'/recipients')
            ->assertOk()
            ->assertExactJson([
                [
                    'id' => $recipient->id,
                    'customerId' => $customer->id,
                    'name' => 'Amina Recipient',
                    'payoutMethod' => 'BANK_TRANSFER',
                ],
            ]);
    }

    public static function payoutMethods(): array
    {
        return [
            'bank transfer' => ['BANK_TRANSFER', [
                'bankName' => 'Example Bank',
                'accountName' => 'Sample Recipient',
                'accountNumber' => '0000123456',
                'branchCode' => '0001',
            ]],
            'mobile money' => ['MOBILE_MONEY', [
                'provider' => 'Example Mobile',
                'phoneNumber' => '+263771234567',
            ]],
            'cash pickup' => ['CASH_PICKUP', [
                'pickupNetwork' => 'Example Pickup',
                'phoneNumber' => '+263771234567',
            ]],
        ];
    }

    #[DataProvider('payoutMethods')]
    public function test_customer_can_save_recipient_details_for_a_payout_method(string $payoutMethod, array $accountDetails): void
    {
        $customer = Customer::factory()->create();

        $response = $this->postJson('/customers/'.$customer->id.'/recipients', [
            'name' => 'Sample Recipient',
            'payoutMethod' => $payoutMethod,
            'accountDetails' => $accountDetails,
        ]);

        $response->assertCreated()
            ->assertJsonPath('customerId', $customer->id)
            ->assertJsonPath('name', 'Sample Recipient')
            ->assertJsonPath('payoutMethod', $payoutMethod)
            ->assertJsonMissingPath('accountDetails');

        $recipient = Recipient::query()->findOrFail($response->json('id'));
        $this->assertSame($accountDetails, $recipient->account_details);
    }

    public function test_invalid_payout_details_return_400_without_saving_a_recipient(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->postJson('/customers/'.$customer->id.'/recipients', [
            'name' => 'Sample Recipient',
            'payoutMethod' => 'BANK_TRANSFER',
            'accountDetails' => [
                'bankName' => 'Example Bank',
                'accountName' => 'Sample Recipient',
                'accountNumber' => '12',
            ],
        ]);

        $response->assertBadRequest();
        $this->assertSame(
            'The account details.account number field format is invalid.',
            $response->json('errors')['accountDetails.accountNumber'][0],
        );

        $this->assertDatabaseCount('recipients', 0);
    }
}
