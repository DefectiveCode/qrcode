<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures\DataTypes;

use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Note extends DataType
{
    public function __construct(public string $text, public ?string $author = null)
    {
        $violation = static::violation($text);

        if ($violation !== null) {
            throw $violation;
        }
    }

    public static function of(string $text): static
    {
        return new static($text);
    }

    public function text(string $text): static
    {
        return $this->with('text', $text);
    }

    public function author(string $author): static
    {
        return $this->with('author', $author);
    }

    public static function parse(string $payload): ?static
    {
        return preg_match('/^NOTE:(.+)$/s', $payload, $matches) === 1 && static::violation($matches[1]) === null ? new static($matches[1]) : null;
    }

    public function __toString(): string
    {
        return "NOTE:{$this->text}";
    }

    protected static function violation(string $text): ?InvalidPayload
    {
        return $text === '' ? InvalidPayload::field('text', 10) : null;
    }
}
