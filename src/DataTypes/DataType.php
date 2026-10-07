<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use Stringable;
use Illuminate\Support\Str;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

abstract readonly class DataType implements Stringable
{
    abstract public static function parse(string $payload): ?self;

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
     * @return array<array-key, string>
     */
    protected static function parameters(string $query): array
    {
        return collect(explode('&', $query))
            ->filter(fn (string $pair) => $pair !== '')
            ->mapWithKeys(fn (string $pair) => [urldecode(Str::before($pair, '=')) => str_contains($pair, '=') ? urldecode(Str::after($pair, '=')) : ''])
            ->all();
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
