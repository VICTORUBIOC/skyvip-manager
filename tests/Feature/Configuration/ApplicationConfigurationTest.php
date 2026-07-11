<?php

test('application uses the configured visible timezone and spanish locale', function () {
    expect(config('app.timezone'))->toBe('America/Guayaquil');
    expect(config('app.locale'))->toBe('es');
    expect(config('app.fallback_locale'))->toBe('es');
    expect(config('app.faker_locale'))->toBe('es_ES');
});

test('test suite uses a database separated from local skyvip', function () {
    expect(app()->environment())->toBe('testing');
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    expect(config('database.connections.mysql.database'))->not->toBe('skyvip');
});
