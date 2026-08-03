<?php

namespace App\Enums\Fuel;

enum FuelMovementType: string
{
    case Accreditation = 'accreditation';
    case Supply = 'supply';
    case Receipt = 'receipt';
    case Issue = 'issue';
    case Adjustment = 'adjustment';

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

    public function label(): string
    {
        return match ($this) {
            self::Accreditation => 'Acreditación',
            self::Supply => 'Abastecimiento',
            self::Receipt => 'Recepción',
            self::Issue => 'Consumo',
            self::Adjustment => 'Ajuste',
        };
    }
}
