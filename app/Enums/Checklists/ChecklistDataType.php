<?php

namespace App\Enums\Checklists;

enum ChecklistDataType: string
{
    case Confirmation = 'confirmation';
    case Text = 'text';
    case Number = 'number';
    case Date = 'date';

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
