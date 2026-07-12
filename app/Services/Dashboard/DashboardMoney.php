<?php

namespace App\Services\Dashboard;

final class DashboardMoney
{
    public function centsFromDecimal(string $amount): int
    {
        if (preg_match('/^-?\d+(\.\d{1,4})?$/', $amount) !== 1) {
            return 0;
        }

        $sign = str_starts_with($amount, '-') ? -1 : 1;
        $normalized = ltrim($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');

        return $sign * (((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0'));
    }

    public function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    public function formatUsd(int $cents): string
    {
        return 'USD '.$this->formatCents($cents);
    }

    public function percentChange(int $current, int $previous): string
    {
        if ($previous === 0) {
            return $current === 0 ? '0%' : '+100%';
        }

        $hundredths = intdiv((($current - $previous) * 10000), abs($previous));
        $sign = $hundredths > 0 ? '+' : '';

        return $sign.intdiv($hundredths, 100).'.'.str_pad((string) (abs($hundredths) % 100), 2, '0', STR_PAD_LEFT).'%';
    }

    public function percentOf(int $part, int $whole): string
    {
        if ($whole === 0) {
            return '0%';
        }

        $hundredths = intdiv($part * 10000, $whole);

        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT).'%';
    }
}
