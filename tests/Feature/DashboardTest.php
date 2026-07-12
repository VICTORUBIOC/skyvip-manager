<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/admin/login');
});

test('authenticated users are redirected to the filament panel', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/dashboard');
    $response->assertRedirect('/admin');
});

test('the root route uses the filament panel as canonical application', function () {
    $this->get('/')
        ->assertRedirect('/admin/login');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect('/admin');
});
