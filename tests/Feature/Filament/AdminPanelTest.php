<?php

test('guest users are redirected from the admin panel to filament login', function () {
    $this->get('/admin')
        ->assertRedirect('/admin/login');
});

test('filament login page is accessible', function () {
    $this->get('/admin/login')
        ->assertOk();
});
