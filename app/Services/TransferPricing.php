<?php

namespace App\Services;

use InvalidArgumentException;

class TransferPricing
{
    /**
     * @return array{fee: string, total: string}
     */
    public function quote(string $amount): array
    {
        $amountInCents = $this->toCents($amount);
        $feeInCents = max(200, intdiv(($amountInCents * 3) + 50, 100));

        return [
            'fee' => $this->formatCents($feeInCents),
            'total' => $this->formatCents($amountInCents + $feeInCents),
        ];
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,2}))?$/D', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('Amount must be a decimal value with up to two fractional digits.');
        }

        $fractionalPart = str_pad($matches[2] ?? '', 2, '0');

        return ((int) $matches[1] * 100) + (int) $fractionalPart;
    }

    private function formatCents(int $amountInCents): string
    {
        return intdiv($amountInCents, 100).'.'.str_pad((string) ($amountInCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
