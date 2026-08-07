<?php

return [
    'dashboard' => [
        'management_targets' => [
            'collected_values' => '20000.00',
            'converted_quotes' => '30000.00',
            'completed_flights' => 50,
            'flight_hours' => '100.00',
        ],
    ],

    'pricing' => [
        'provisional' => true,
        'currency' => 'USD',
        'billing_minutes_source' => 'flight',
        'tax_percentage' => '0.000',
        'payment_methods' => [
            'transfer' => [
                'label' => 'Transferencia',
                'adjustment_amount' => '0.00',
                'adjustment_percentage' => null,
            ],
            'cash' => [
                'label' => 'Efectivo',
                'adjustment_amount' => '0.00',
                'adjustment_percentage' => null,
            ],
            'card' => [
                'label' => 'Tarjeta',
                'adjustment_amount' => '0.00',
                'adjustment_percentage' => null,
            ],
        ],
    ],

    'flight_parameters' => [
        'provisional' => true,
        'counter_minute_rounding' => 'round',
    ],

    'students' => [
        'provisional' => true,
        'credit_minutes_source' => 'flight_minutes',
        'credit_hour_rounding' => 'round',
    ],

    'fuel' => [
        'provisional' => true,
        'flight_consumption_source' => 'flight_consumption',
        'default_location_strategy' => 'first_active',
    ],

    'finance' => [
        'provisional' => true,
        'currency' => 'USD',
        'direct_costs' => [
            'fuel_unit_cost_usd' => env('SKYVIP_FUEL_UNIT_COST_USD', '6.00'),
            'maintenance_reserve_per_flight_hour_usd' => '40.00',
        ],
    ],

    'alerts' => [
        'provisional' => true,
        'fuel_consumption_warning_quantity' => '0.00',
    ],
];
