<?php

namespace App\Enums\Quotes;

enum QuoteDocumentType: string
{
    case Commercial = 'commercial';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Commercial => 'Comercial',
            self::Internal => 'Interno',
        };
    }
}
