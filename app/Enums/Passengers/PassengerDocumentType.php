<?php

namespace App\Enums\Passengers;

enum PassengerDocumentType: string
{
    case NationalId = 'national_id';
    case Passport = 'passport';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'Cédula',
            self::Passport => 'Pasaporte',
        };
    }
}
