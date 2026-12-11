<?php

namespace Tests\Unit;

use App\Services\TransferPricing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TransferPricingTest extends TestCase
{
    public static function pricingCases(): array
    {
        return [
            'minimum amount' => ['10.00', '2.00', '12.00'],
            'minimum fee at fifty dollars' => ['50.00', '2.00', '52.00'],
            'minimum fee just below three percent' => ['66.67', '2.00', '68.67'],
            'half-up rounding at a half-cent boundary' => ['67.50', '2.03', '69.53'],
            'three percent at one hundred dollars' => ['100.00', '3.00', '103.00'],
            'maximum amount' => ['1000.00', '30.00', '1030.00'],
        ];
    }

    #[DataProvider('pricingCases')]
    public function test_calculates_fee_and_total_without_float_rounding_errors(string $amount, string $expectedFee, string $expectedTotal): void
    {
        $quote = (new TransferPricing)->quote($amount);

        $this->assertSame($expectedFee, $quote['fee']);
        $this->assertSame($expectedTotal, $quote['total']);
    }
}
