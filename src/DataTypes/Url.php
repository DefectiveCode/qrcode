<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Url extends DataType
{
    use Escapes;

    /**
     * @param  array<string, int|float|string>  $query
     */
    public function __construct(public string $url, public array $query = [])
    {
        $violation = static::violation($url);

        if ($violation !== null) {
            throw $violation;
        }
    }

    public static function to(string $url): static
    {
        return new static($url);
    }

    /**
     * @param  array<string, int|float|string>  $query
     */
    public function query(array $query): static
    {
        return $this->with('query', $query);
    }

    public static function parse(string $payload): ?static
    {
        $url = match (true) {
            preg_match('/^(?:URL|URI):(.*)$/isD', $payload, $matches) === 1 => $matches[1],
            preg_match('/^URLTO:[^:]*:(.*)$/isD', $payload, $matches) === 1 => $matches[1],
            preg_match('/^MEBKM:(.*)$/isD', $payload, $matches) === 1 => static::unmecard(static::fields($matches[1])['URL'][0] ?? ''),
            default => $payload,
        };

        return static::violation($url) === null ? new static($url) : null;
    }

    public function __toString(): string
    {
        $base = explode('#', $this->url, 2)[0];

        return $this->query === [] ? $this->url : $base.(str_contains($base, '?') ? '&' : '?').http_build_query($this->query, '', '&', PHP_QUERY_RFC3986).(strstr($this->url, '#') ?: '');
    }

    protected static function violation(string $url): ?InvalidPayload
    {
        $ascii = (string) preg_replace('/(?![\x00-\x7F])[\p{L}\p{M}\p{N}\p{P}\p{S}]|_/u', 'a', $url);

        return filter_var($ascii, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? null : InvalidPayload::url($url);
    }
}
