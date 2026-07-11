<?php

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Enums\Quotes\QuoteStatus;

test('base enums expose stable string values', function (string $enum, array $values) {
    expect($enum::values())->toBe($values);
})->with([
    'quote statuses' => [
        QuoteStatus::class,
        ['draft', 'sent', 'approved', 'rejected', 'converted', 'cancelled', 'expired'],
    ],
    'flight statuses' => [
        FlightStatus::class,
        [
            'scheduled',
            'confirmed',
            'in_progress',
            'completed',
            'operationally_closed',
            'administratively_closed',
            'cancelled',
        ],
    ],
    'checklist statuses' => [
        ChecklistStatus::class,
        ['pending', 'in_progress', 'completed', 'blocked'],
    ],
    'fuel movement types' => [
        FuelMovementType::class,
        ['receipt', 'issue', 'adjustment'],
    ],
    'alert severities' => [
        AlertSeverity::class,
        ['info', 'warning', 'critical'],
    ],
    'financial categories' => [
        FinancialCategory::class,
        ['revenue', 'direct_cost', 'direct_margin', 'adjustment'],
    ],
]);
