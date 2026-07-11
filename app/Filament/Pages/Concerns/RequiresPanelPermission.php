<?php

namespace App\Filament\Pages\Concerns;

trait RequiresPanelPermission
{
    abstract protected static function requiredPermission(): string;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(static::requiredPermission()) ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }
}
