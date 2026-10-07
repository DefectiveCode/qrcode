<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures\DataTypes;

use DefectiveCode\QrCode\DataTypes\DataType;

readonly class Greedy extends DataType
{
    public function __construct(public string $text) {}

    public static function parse(string $payload): ?self
    {
        return preg_match('/^(WIFI|https|bitcoin):/', $payload) === 1 ? new self($payload) : null;
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
