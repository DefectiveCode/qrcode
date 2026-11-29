<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

/** @phpstan-consistent-constructor */
readonly class PhoneNumber extends DataType
{
    public string $number;

    public function __construct(int|string $number)
    {
        $this->number = (string) $number;
    }

    public static function number(int|string $number): static
    {
        return new static($number);
    }

    public static function parse(string $payload): ?self
    {
        return preg_match('/^tel:(.+)$/isD', $payload, $matches) === 1 ? new static($matches[1]) : null;
    }

    public function __toString(): string
    {
        return "tel:{$this->number}";
    }
}
