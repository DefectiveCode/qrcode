<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

trait Amounts
{
    protected static function plain(int|float|string|null $amount): ?string
    {
        if (! is_float($amount) || ! is_finite($amount)) {
            return $amount === null ? null : (string) $amount;
        }

        [$mantissa, $exponent] = explode('e', sprintf('%.14e', $amount));

        return number_format($amount, max(0, strlen(rtrim(substr(strrchr(strtr($mantissa, ',', '.'), '.') ?: '', 1), '0')) - (int) $exponent), '.', '');
    }

    protected static function decimal(int|float|string|null $amount): ?string
    {
        $value = static::plain($amount);

        return $value === null || preg_match('/^\d+\.\d+$/D', $value) !== 1 ? $value : rtrim(rtrim($value, '0'), '.');
    }

    protected static function cents(?string $amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        [$integer, $fraction] = [...explode('.', $amount), ''];

        return (ltrim($integer, '0') ?: '0').'.'.str_pad($fraction, 2, '0');
    }

    protected static function fitsCents(string $amount, int $digits): bool
    {
        return preg_match('/^\d{1,'.$digits.'}(?:\.\d{1,2})?$/D', $amount) === 1 && trim($amount, '0.') !== '';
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

    protected static function exceeds(string $atomic, string $maximum): bool
    {
        return strlen($atomic) > strlen($maximum) || (strlen($atomic) === strlen($maximum) && strcmp($atomic, $maximum) > 0);
    }

    protected static function shift(string $digits, int $places): string
    {
        $padded = str_pad($digits, $places + 1, '0', STR_PAD_LEFT);

        return (string) static::decimal(substr_replace($padded, '.', strlen($padded) - $places, 0).'0');
    }

    protected static function units(string $number, int $decimals): ?string
    {
        if (preg_match('/^(\d{1,78})(?:\.(\d{1,78}))?(?:e\+?(\d{1,2}))?$/iD', $number, $matches) !== 1) {
            return null;
        }

        $fraction = rtrim($matches[2] ?? '', '0');
        $zeros = (int) ($matches[3] ?? 0) - strlen($fraction);

        return $zeros < 0 ? null : static::shift(ltrim($matches[1].$fraction.str_repeat('0', $zeros), '0'), $decimals);
    }
}
