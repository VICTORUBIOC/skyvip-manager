<?php

namespace App\ValueObjects;

use InvalidArgumentException;

final readonly class FuelUnitCost
{
    private function __construct(
        public string $value,
        public int $tenThousandths,
    ) {}

    public static function fromString(string $value, string $label = 'Fuel unit cost'): self
    {
        if (preg_match('/^(\d{1,8})(?:\.(\d{1,4}))?$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException("{$label} must be a non-negative decimal with up to four decimals.");
        }

        $units = ((int) $matches[1] * 10000) + (int) str_pad($matches[2] ?? '', 4, '0');

        return new self(intdiv($units, 10000).'.'.str_pad((string) ($units % 10000), 4, '0', STR_PAD_LEFT), $units);
    }
}
