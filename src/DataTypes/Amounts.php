<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

trait Amounts
{
    protected static function decimal(int|float|string|null $amount): ?string
    {
        $value = $amount === null ? null : (string) $amount;

        return $value === null || ! str_contains($value, '.') || preg_match('/^\d+\.\d+$/D', $value) !== 1 ? $value : rtrim(rtrim($value, '0'), '.');
    }

    protected static function fits(string $amount, int $decimals, int $digits = 20): bool
    {
        return preg_match('/^(0|[1-9]\d{0,'.($digits - 1).'})(\.(\d+))?$/D', $amount, $matches) === 1 && strlen($matches[3] ?? '') <= $decimals && trim($amount, '0.') !== '';
    }

    protected static function atomic(string $amount, int $decimals): string
    {
        [$integer, $fraction] = [...explode('.', $amount), ''];

        return ltrim($integer.str_pad($fraction, $decimals, '0'), '0');
    }

    protected static function units(string $number, int $decimals): ?string
    {
        if (preg_match('/^(\d{1,78})(?:\.(\d{1,78}))?(?:e(\d{1,2}))?$/iD', $number, $matches) !== 1 || (int) ($matches[3] ?? 0) < strlen($matches[2] ?? '')) {
            return null;
        }

        $atomic = ltrim($matches[1].($matches[2] ?? '').str_repeat('0', (int) ($matches[3] ?? 0) - strlen($matches[2] ?? '')), '0');
        $padded = str_pad($atomic, $decimals + 1, '0', STR_PAD_LEFT);

        return static::decimal(substr_replace($padded, '.', strlen($padded) - $decimals, 0).'0');
    }
}
