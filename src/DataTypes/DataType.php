<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use Stringable;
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

    public function logo(): ?Logo
    {
        return null;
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
        parse_str($query, $values);

        return array_filter($values, is_string(...));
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
