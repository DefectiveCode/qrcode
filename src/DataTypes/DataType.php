<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use Stringable;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

abstract readonly class DataType implements Stringable
{
    abstract public static function parse(string $payload): ?static;

    public static function encoding(): ?string
    {
        return null;
    }

    public static function errorCorrection(): ?ErrorCorrection
    {
        return null;
    }

    public static function overlay(): ?Logo
    {
        return null;
    }

    public static function boostErrorCorrection(): bool
    {
        return true;
    }

    public static function ignoreScanLimits(): bool
    {
        return false;
    }

    public function logo(): ?Logo
    {
        return null;
    }

    public function logoKey(): string
    {
        return (string) array_search(static::class, Config::current()->dataTypes, true);
    }

    protected function with(string $field, mixed $value): static
    {
        /** @phpstan-ignore new.static */
        return new static(...[...get_object_vars($this), $field => $value]);
    }

    /**
     * @param  non-empty-string  $separator
     * @return array<array-key, string>|null
     */
    protected static function parameters(string $query, bool $form = true, string $separator = '&'): ?array
    {
        $pairs = collect(explode($separator, $query))
            ->filter(fn (string $pair) => $pair !== '')
            ->map(fn (string $pair) => explode('=', $pair, 2))
            ->map(fn (array $pair) => [urldecode($pair[0]), $form ? urldecode($pair[1] ?? '') : rawurldecode($pair[1] ?? '')])
            ->uniqueStrict(fn (array $pair) => strtolower($pair[0])."\0".$pair[1]);

        return $pairs->uniqueStrict(fn (array $pair) => strtolower($pair[0]))->count() === $pairs->count()
            ? $pairs->mapWithKeys(fn (array $pair) => [$pair[0] => $pair[1]])->all()
            : null;
    }

    protected static function uri(string $value): string
    {
        return str_replace('%40', '@', rawurlencode($value));
    }

    protected static function string(int|float|string|null $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
