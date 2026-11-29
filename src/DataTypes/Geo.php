<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

/** @phpstan-consistent-constructor */
readonly class Geo extends DataType
{
    public string $latitude;

    public string $longitude;

    public function __construct(int|float|string $latitude, int|float|string $longitude)
    {
        $this->latitude = (string) $latitude;
        $this->longitude = (string) $longitude;
    }

    public static function at(int|float|string $latitude, int|float|string $longitude): static
    {
        return new static($latitude, $longitude);
    }

    public static function parse(string $payload): ?self
    {
        return preg_match('/^geo:([^,]+),([^,;?]+)/i', $payload, $matches) === 1 ? new static($matches[1], $matches[2]) : null;
    }

    public function __toString(): string
    {
        return "geo:{$this->latitude},{$this->longitude}";
    }
}
