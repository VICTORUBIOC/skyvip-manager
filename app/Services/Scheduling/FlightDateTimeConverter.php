<?php

namespace App\Services\Scheduling;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class FlightDateTimeConverter
{
    public const VISIBLE_TIMEZONE = 'America/Guayaquil';

    public const STORAGE_TIMEZONE = 'UTC';

    private const LOCAL_INPUT_FORMAT = 'Y-m-d\TH:i';

    public function localInputToUtc(string $value): CarbonImmutable
    {
        $date = CarbonImmutable::createFromFormat(
            self::LOCAL_INPUT_FORMAT,
            trim($value),
            self::VISIBLE_TIMEZONE,
        );

        if (! $date instanceof CarbonImmutable) {
            throw new InvalidArgumentException('Invalid flight date input.');
        }

        return $date->utc();
    }

    public function toUtc(CarbonInterface|DateTimeInterface|string $value): CarbonImmutable
    {
        if ($value instanceof CarbonInterface || $value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        return CarbonImmutable::parse($value, self::STORAGE_TIMEZONE)->utc();
    }

    public function rawUtcAttributeToLocalInput(Model $model, string $attribute): string
    {
        return $this->formatRawUtcAttribute($model, $attribute, self::LOCAL_INPUT_FORMAT, '');
    }

    public function rawUtcAttributeToIso(Model $model, string $attribute): ?string
    {
        return $this->rawUtcAttribute($model, $attribute)?->toIso8601String();
    }

    public function formatRawUtcAttribute(Model $model, string $attribute, string $format, string $fallback): string
    {
        $date = $this->rawUtcAttribute($model, $attribute);

        return $date?->setTimezone(self::VISIBLE_TIMEZONE)->format($format) ?? $fallback;
    }

    private function rawUtcAttribute(Model $model, string $attribute): ?CarbonImmutable
    {
        $value = $model->getRawOriginal($attribute);

        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        return CarbonImmutable::parse((string) $value, self::STORAGE_TIMEZONE);
    }
}
