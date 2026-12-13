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

    public static function parse(string $payload): ?static
    {
        $arguments = match (true) {
            preg_match('/^sms:([^&?]*)(?:[&?](.*))?$/isD', $payload, $matches) === 1 => static::sms($matches[1], static::parameters($matches[2] ?? '', form: false)),
            preg_match('/^(?:SMSTO|MMSTO):(.*)$/isD', $payload, $matches) === 1 => array_pad(explode(':', $matches[1], 2), 2, null),
            default => null,
        };

        return $arguments === null ? null : new static($arguments[0] === '' ? null : $arguments[0], $arguments[1]);
    }

    public function __toString(): string
    {
        $number = strtr(rawurlencode((string) $this->phoneNumber), ['%2B' => '+', '%28' => '(', '%29' => ')', '%2C' => ',']);

        return "sms:{$number}".($this->message === null ? '' : '?body='.rawurlencode($this->message));
    }

    /**
     * @param  array<array-key, string>|null  $query
     * @return array{string, ?string}|null
     */
    protected static function sms(string $number, ?array $query): ?array
    {
        return $query === null ? null : [rawurldecode($number), array_change_key_case($query)['body'] ?? null];
    }
}
