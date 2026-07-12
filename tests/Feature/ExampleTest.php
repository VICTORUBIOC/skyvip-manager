<?php

test('root redirects to the filament login experience', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin/login');
});
