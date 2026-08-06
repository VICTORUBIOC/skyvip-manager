<?php

namespace App\ValueObjects;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final readonly class DashboardPeriod
{
    private const MODES = ['day', 'week', 'month'];

    public function __construct(
        public string $mode,
        public string $input,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}

    public static function fromInput(string $mode, string $input): self
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('El período seleccionado no es válido.');
        }

        $timezone = config('app.timezone');

        return match ($mode) {
            'day' => self::forDay($input, $timezone),
            'week' => self::forWeek($input, $timezone),
            'month' => self::forMonth($input, $timezone),
        };
    }

    public static function defaultInputFor(string $mode): string
    {
        $now = CarbonImmutable::now(config('app.timezone'));

        return match ($mode) {
            'week' => $now->format('o-\\WW'),
            'month' => $now->format('Y-m'),
            default => $now->toDateString(),
        };
    }

    public function label(): string
    {
        return match ($this->mode) {
            'week' => 'Semana '.$this->startsAt->format('W').' · '.$this->startsAt->format('Y'),
            'month' => $this->startsAt->translatedFormat('F Y'),
            default => $this->startsAt->format('d/m/Y'),
        };
    }

    public function days(): int
    {
        return $this->startsAt->diffInDays($this->endsAt) + 1;
    }

    private static function forDay(string $input, string $timezone): self
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $input, $timezone);

        if ($date === false || $date->format('Y-m-d') !== $input) {
            throw new InvalidArgumentException('Selecciona una fecha válida.');
        }

        return new self('day', $input, $date->startOfDay(), $date->endOfDay());
    }

    private static function forWeek(string $input, string $timezone): self
    {
        if (preg_match('/^(\d{4})-W(\d{2})$/', $input, $matches) !== 1) {
            throw new InvalidArgumentException('Selecciona una semana válida.');
        }

        $year = (int) $matches[1];
        $week = (int) $matches[2];

        if ($week < 1 || $week > 53) {
            throw new InvalidArgumentException('Selecciona una semana válida.');
        }

        $date = CarbonImmutable::create($year, 1, 4, 0, 0, 0, $timezone)->setISODate($year, $week);

        if ($date->format('o-\\WW') !== $input) {
            throw new InvalidArgumentException('Selecciona una semana válida.');
        }

        return new self('week', $input, $date->startOfWeek(CarbonInterface::MONDAY), $date->endOfWeek(CarbonInterface::SUNDAY));
    }

    private static function forMonth(string $input, string $timezone): self
    {
        $date = CarbonImmutable::createFromFormat('!Y-m', $input, $timezone);

        if ($date === false || $date->format('Y-m') !== $input) {
            throw new InvalidArgumentException('Selecciona un mes válido.');
        }

        return new self('month', $input, $date->startOfMonth(), $date->endOfMonth());
    }
}
