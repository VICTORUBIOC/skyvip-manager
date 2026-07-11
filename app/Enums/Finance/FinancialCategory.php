<?php

namespace App\Enums\Finance;

enum FinancialCategory: string
{
    case Revenue = 'revenue';
    case DirectCost = 'direct_cost';
    case DirectMargin = 'direct_margin';
    case Adjustment = 'adjustment';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $category): string => $category->value,
            self::cases(),
        );
    }
}
