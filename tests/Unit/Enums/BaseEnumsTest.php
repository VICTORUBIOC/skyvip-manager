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
        ['draft', 'sent', 'dismissed', 'converted'],
    ],
    'flight statuses' => [
        FlightStatus::class,
        [
            'pending_assignment',
            'scheduled',
            'pre_flight',
            'authorized',
            'in_flight',
            'landed',
            'post_flight',
            'operationally_closed',
            'closed',
            'cancelled',
            'rescheduled',
        ],
    ],
    'checklist statuses' => [
        ChecklistStatus::class,
        ['pending', 'in_progress', 'completed', 'blocked'],
    ],
    'fuel movement types' => [
        FuelMovementType::class,
        ['accreditation', 'supply', 'in_flight_refill', 'receipt', 'issue', 'adjustment'],
    ],
    'alert severities' => [
        AlertSeverity::class,
        ['info', 'medium', 'high', 'warning', 'critical'],
    ],
    'financial categories' => [
        FinancialCategory::class,
        ['revenue', 'direct_cost', 'direct_margin', 'adjustment'],
    ],
]);
