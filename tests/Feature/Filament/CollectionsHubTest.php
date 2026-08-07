<?php

use App\Enums\Access\RoleName;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\CollectionsHub;
use App\Models\CollectionPayment;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('collections hub confirms a reason before voiding a payment', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $customer = Customer::factory()->create();
    $quote = Quote::query()->create([
        'customer_id' => $customer->id,
        'status' => QuoteStatus::Converted,
        'total_amount' => '250.00',
        'converted_at' => now(),
    ]);
    $payment = CollectionPayment::query()->create([
        'customer_id' => $customer->id,
        'quote_id' => $quote->id,
        'paid_on' => now()->toDateString(),
        'amount' => '100.00',
        'payment_method' => 'transfer',
        'created_by_user_id' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test(CollectionsHub::class)
        ->set('historyQuoteId', $quote->id)
        ->call('openVoid', $payment->id)
        ->assertSet('voidPaymentId', $payment->id)
        ->set('voidNotes', 'Pago registrado por error.')
        ->call('confirmVoid')
        ->assertSet('voidPaymentId', null);

    expect($payment->refresh()->status)->toBe('voided');
    expect($payment->voided_at)->not->toBeNull();
    expect($payment->void_notes)->toBe('Pago registrado por error.');
});
