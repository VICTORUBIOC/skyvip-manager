<?php

namespace App\ValueObjects;

use InvalidArgumentException;

final readonly class DecimalQuantity
{
    private function __construct(
        public string $value,
        public int $minorUnits,
    ) {}

    public static function fromNullable(?string $value, string $label): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::fromString($value, $label);
    }

    public static function fromString(string $value, string $label): self
    {
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) !== 1) {
            throw new InvalidArgumentException("{$label} must be a non-negative decimal with up to two decimals.");
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $minorUnits = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return new self(self::formatMinorUnits($minorUnits), $minorUnits);
    }

    public function isLowerThan(self $other): bool
    {
        return $this->minorUnits < $other->minorUnits;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->minorUnits > $other->minorUnits;
    }

    public function difference(self $start, string $label): self
    {
        if ($this->isLowerThan($start)) {
            throw new InvalidArgumentException("{$label} cannot be negative.");
        }

        return self::fromMinorUnits($this->minorUnits - $start->minorUnits);
    }

    public function plus(self $other): self
    {
        return self::fromMinorUnits($this->minorUnits + $other->minorUnits);
    }

    public static function fromMinorUnits(int $minorUnits): self
    {
        return new self(self::formatMinorUnits($minorUnits), $minorUnits);
    }

    private static function formatMinorUnits(int $minorUnits): string
    {
        return intdiv($minorUnits, 100).'.'.str_pad((string) ($minorUnits % 100), 2, '0', STR_PAD_LEFT);
    }
}
