<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures\DataTypes;

use DefectiveCode\QrCode\DataTypes\DataType;

readonly class Memo extends DataType
{
    public function __construct(public string $text) {}

    public static function parse(string $payload): ?static
    {
        /** @phpstan-ignore new.static */
        return preg_match('/^(?:NOTE|MEMO):(.*)$/s', $payload, $matches) === 1 ? new static($matches[1]) : null;
    }

    public function __toString(): string
    {
        return "MEMO:{$this->text}";
    }
}
