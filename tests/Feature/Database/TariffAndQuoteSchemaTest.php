<?php

use App\Enums\Quotes\QuoteStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('tariff and quote tables exist with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'tariff versions' => [
        'tariff_versions',
        ['id', 'name', 'starts_on', 'ends_on', 'currency', 'tax_percentage', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'aircraft hourly rates' => [
        'aircraft_hourly_rates',
        ['id', 'tariff_version_id', 'aircraft_id', 'hourly_rate', 'minimum_hours', 'currency', 'notes', 'created_at', 'updated_at'],
    ],
    'aircraft route estimates' => [
        'aircraft_route_estimates',
        [
            'id',
            'tariff_version_id',
            'aircraft_id',
            'route_id',
            'estimated_flight_minutes',
            'estimated_hobbs_minutes',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'tariff surcharges' => [
        'tariff_surcharges',
        [
            'id',
            'tariff_version_id',
            'aircraft_id',
            'route_id',
            'code',
            'name',
            'amount',
            'percentage',
            'is_active',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'tariff payment methods' => [
        'tariff_payment_methods',
        [
            'id',
            'tariff_version_id',
            'code',
            'name',
            'discount_percentage',
            'surcharge_percentage',
            'amount',
            'is_active',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'quotes' => [
        'quotes',
        [
            'id',
            'customer_id',
            'billing_profile_id',
            'student_id',
            'tariff_version_id',
            'aircraft_id',
            'route_id',
            'flight_type_id',
            'status',
            'quoted_flight_minutes',
            'quoted_hobbs_minutes',
            'base_amount',
            'discount_amount',
            'tax_amount',
            'surcharge_amount',
            'total_amount',
            'currency',
            'pricing_snapshot',
            'billing_snapshot',
            'approved_at',
            'converted_at',
            'expires_at',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'quote charges' => [
        'quote_charges',
        ['id', 'quote_id', 'code', 'name', 'category', 'amount', 'snapshot', 'sort_order', 'created_at', 'updated_at'],
    ],
    'quote status history' => [
        'quote_status_history',
        ['id', 'quote_id', 'from_status', 'to_status', 'changed_by_user_id', 'notes', 'created_at', 'updated_at'],
    ],
]);

test('quotes store default draft status and pricing snapshot fields', function () {
    $customerId = DB::table('customers')->insertGetId([
        'name' => 'Demo Customer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $quoteId = DB::table('quotes')->insertGetId([
        'customer_id' => $customerId,
        'quoted_flight_minutes' => 60,
        'quoted_hobbs_minutes' => 72,
        'base_amount' => '100.00',
        'discount_amount' => '5.00',
        'tax_amount' => '12.00',
        'surcharge_amount' => '3.00',
        'total_amount' => '110.00',
        'pricing_snapshot' => json_encode([
            'rate' => '100.00',
            'time' => ['flight_minutes' => 60, 'hobbs_minutes' => 72],
            'discount' => '5.00',
            'tax' => '12.00',
            'surcharges' => ['3.00'],
        ]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $quote = DB::table('quotes')->where('id', $quoteId)->first();

    expect($quote->status)->toBe(QuoteStatus::Draft->value);
    expect((string) $quote->base_amount)->toBe('100');
    expect((string) $quote->discount_amount)->toBe('5');
    expect((string) $quote->tax_amount)->toBe('12');
    expect((string) $quote->surcharge_amount)->toBe('3');
    expect((string) $quote->total_amount)->toBe('110');
    expect(json_decode($quote->pricing_snapshot, true))->toHaveKeys([
        'rate',
        'time',
        'discount',
        'tax',
        'surcharges',
    ]);
});
