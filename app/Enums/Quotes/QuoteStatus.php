<?php

namespace App\Enums\Quotes;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Dismissed = 'dismissed';
    case Converted = 'converted';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
