<?php

namespace App\Enums\Customers;

enum CustomerType: string
{
    case Person = 'person';
    case Company = 'company';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            self::cases(),
        );
    }
}
