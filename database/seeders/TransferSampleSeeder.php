<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Recipient;
use App\Models\Transfer;
use Illuminate\Database\Seeder;

class TransferSampleSeeder extends Seeder
{
    public function run(): void
    {
        $amina = Customer::firstOrCreate(['email' => 'amina@example.test'], ['name' => 'Amina Dube']);
        $tariro = Customer::firstOrCreate(['email' => 'tariro@example.test'], ['name' => 'Tariro Moyo']);
        Customer::firstOrCreate(['email' => 'kuda@example.test'], ['name' => 'Kuda Ncube']);

        $rudo = Recipient::firstOrCreate(['customer_id' => $amina->id, 'name' => 'Rudo Dube']);
        $munashe = Recipient::firstOrCreate(['customer_id' => $amina->id, 'name' => 'Munashe Dube']);
        $tendai = Recipient::firstOrCreate(['customer_id' => $tariro->id, 'name' => 'Tendai Moyo']);
        $nyasha = Recipient::firstOrCreate(['customer_id' => $tariro->id, 'name' => 'Nyasha Moyo']);

        $this->addSamplePayoutDetails($rudo, 'BANK_TRANSFER', [
            'bankName' => 'Demo Bank',
            'accountName' => 'Rudo Dube',
            'accountNumber' => '0001234567',
            'branchCode' => '0001',
        ]);
        $this->addSamplePayoutDetails($munashe, 'MOBILE_MONEY', [
            'provider' => 'Demo Mobile',
            'phoneNumber' => '+263771000002',
        ]);
        $this->addSamplePayoutDetails($tendai, 'CASH_PICKUP', [
            'pickupNetwork' => 'Demo Pickup Network',
            'phoneNumber' => '+263771000003',
        ]);
        $this->addSamplePayoutDetails($nyasha, 'BANK_TRANSFER', [
            'bankName' => 'Demo Bank',
            'accountName' => 'Nyasha Moyo',
            'accountNumber' => '0001234564',
            'branchCode' => '0002',
        ]);

        $samples = [
            [$amina, $rudo, '10.00', '2.00', '12.00', 'PENDING', '2 hours'],
            [$amina, $munashe, '50.00', '2.00', '52.00', 'PAID', '1 day'],
            [$amina, $rudo, '100.00', '3.00', '103.00', 'FAILED', '3 days'],
            [$amina, $munashe, '66.67', '2.00', '68.67', 'CANCELLED', '5 days'],
            [$amina, $rudo, '1000.00', '30.00', '1030.00', 'PENDING', '7 days'],
            [$tariro, $tendai, '100.00', '3.00', '103.00', 'PENDING', '30 minutes'],
            [$tariro, $nyasha, '50.00', '2.00', '52.00', 'PAID', '2 days'],
            [$tariro, $tendai, '1000.00', '30.00', '1030.00', 'FAILED', '4 days'],
            [$tariro, $nyasha, '10.00', '2.00', '12.00', 'CANCELLED', '6 days'],
            [$tariro, $tendai, '66.67', '2.00', '68.67', 'PENDING', '8 days'],
        ];

        foreach ($samples as [$customer, $recipient, $amount, $fee, $total, $status, $age]) {
            Transfer::firstOrCreate([
                'customer_id' => $customer->id,
                'recipient_id' => $recipient->id,
                'amount' => $amount,
                'status' => $status,
            ], [
                'fee' => $fee,
                'total' => $total,
                'created_at' => now()->sub($age),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $details
     */
    private function addSamplePayoutDetails(Recipient $recipient, string $method, array $details): void
    {
        if ($recipient->payout_method !== null) {
            return;
        }

        $recipient->forceFill([
            'payout_method' => $method,
            'account_details' => $details,
        ])->save();
    }
}
