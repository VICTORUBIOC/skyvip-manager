<?php

namespace App\Enums\Alerts;

enum AlertSeverity: string
{
    case Info = 'info';
    case Medium = 'medium';
    case High = 'high';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Medium => 'Media',
            self::High, self::Warning => 'Alta',
            self::Critical => 'Critica',
        };
    }

    public function priority(): int
    {
        return match ($this) {
            self::Critical => 0,
            self::High, self::Warning => 1,
            self::Medium => 2,
            self::Info => 3,
        };
    }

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
