<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('demo restore command reseeds fictitious data without deleting unrelated records', function () {
    $unrelated = Customer::factory()->create(['email' => 'externo.no.demo@skyvip.test']);

    $exitCode = Artisan::call('skyvip:demo:restore', ['--force' => true]);

    expect($exitCode)->toBe(0);
    expect(Customer::whereKey($unrelated->id)->exists())->toBeTrue();
    expect(User::where('email', 'victor.rubio@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'mantenimiento.demo@skyvip.test')->exists())->toBeTrue();

    $exitCode = Artisan::call('skyvip:demo:restore', ['--force' => true]);

    expect($exitCode)->toBe(0);
    expect(User::where('email', 'victor.rubio@skyvip.test')->count())->toBe(1);
    expect(Customer::whereKey($unrelated->id)->exists())->toBeTrue();
});
