<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

/** @phpstan-consistent-constructor */
readonly class SMS extends DataType
{
    public ?string $phoneNumber;

    public ?string $message;

    public function __construct(int|string|null $phoneNumber = null, int|float|string|null $message = null)
    {
        $this->phoneNumber = static::string($phoneNumber);
        $this->message = static::string($message);
    }

    public static function to(int|string $phoneNumber): static
    {
        return new static($phoneNumber);
    }

    public function message(int|float|string $message): static
    {
        return $this->with('message', $message);
    }

    public static function parse(string $payload): ?self
    {
        $arguments = match (true) {
            preg_match('/^sms:([^&?]*)(?:[&?]body=(.*))?$/isD', $payload, $matches) === 1 => [$matches[1], isset($matches[2]) ? rawurldecode($matches[2]) : null],
            preg_match('/^(?:SMSTO|MMSTO):(.*)$/isD', $payload, $matches) === 1 => array_pad(explode(':', $matches[1], 2), 2, null),
            default => null,
        };

        return $arguments === null ? null : new static($arguments[0] === '' ? null : $arguments[0], $arguments[1]);
    }

    public function __toString(): string
    {
        return "sms:{$this->phoneNumber}".($this->message === null ? '' : '&body='.rawurlencode($this->message));
    }
}
