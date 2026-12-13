<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Email extends DataType
{
    use Escapes;

    public ?string $address;

    public ?string $subject;

    public ?string $body;

    public function __construct(?string $address = null, int|float|string|null $subject = null, int|float|string|null $body = null)
    {
        $violation = static::violation($address);

        if ($violation !== null) {
            throw $violation;
        }

        $this->address = $address;
        $this->subject = static::string($subject);
        $this->body = static::string($body);
    }

    public static function to(string $address): static
    {
        return new static($address);
    }

    public function subject(int|float|string $subject): static
    {
        return $this->with('subject', $subject);
    }

    public function body(int|float|string $body): static
    {
        return $this->with('body', $body);
    }

    public static function parse(string $payload): ?static
    {
        $arguments = match (true) {
            preg_match('/^mailto:([^?]*)\??(.*)$/isD', $payload, $matches) === 1 => static::mailto($matches[1], static::parameters($matches[2], form: false)),
            preg_match('/^MATMSG:(.*)$/isD', $payload, $matches) === 1 => static::matmsg(static::fields($matches[1])),
            preg_match('/^SMTP:(.*)$/isD', $payload, $matches) === 1 => static::smtp(explode(':', $matches[1], 3)),
            default => null,
        };

        return $arguments !== null && static::violation($arguments[0]) === null ? new static(...$arguments) : null;
    }

    public function __toString(): string
    {
        $body = $this->body === null ? null : preg_replace('/\r\n?|\n/', "\r\n", $this->body);

        return 'mailto:'.static::uri((string) $this->address).($this->subject === null && $body === null ? '' : '?'.http_build_query(['subject' => $this->subject, 'body' => $body], '', '&', PHP_QUERY_RFC3986));
    }

    protected static function violation(?string $address): ?InvalidPayload
    {
        return $address === null || filter_var($address, FILTER_VALIDATE_EMAIL) !== false ? null : InvalidPayload::email($address);
    }

    /**
     * @param  array<array-key, string>|null  $query
     * @return array{?string, ?string, ?string}|null
     */
    protected static function mailto(string $address, ?array $query): ?array
    {
        if ($query === null) {
            return null;
        }

        return [$address === '' ? null : rawurldecode($address), $query['subject'] ?? null, isset($query['body']) ? str_replace("\r\n", "\n", $query['body']) : null];
    }

    /**
     * @param  non-empty-list<string>  $parts
     * @return array{?string, ?string, ?string}
     */
    protected static function smtp(array $parts): array
    {
        return [$parts[0] === '' ? null : $parts[0], $parts[1] ?? null, $parts[2] ?? null];
    }

    /**
     * @param  array<string, list<string>>  $fields
     * @return list<?string>
     */
    protected static function matmsg(array $fields): array
    {
        return array_map(fn (string $key) => isset($fields[$key][0]) ? static::unmecard($fields[$key][0]) : null, ['TO', 'SUB', 'BODY']);
    }
}
