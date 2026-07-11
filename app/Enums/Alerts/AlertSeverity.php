<?php

namespace App\Enums\Alerts;

enum AlertSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $severity): string => $severity->value,
            self::cases(),
        );
    }
}
