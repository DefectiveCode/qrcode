<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\DataTypes\Checksums\Crc16;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

/** @phpstan-consistent-constructor */
readonly class Emvco extends DataType
{
    public const int LIMIT = 512;

    public const string TEMPLATES = '/^(2[6-9]|[34]\d|5[01]|62|64|[89]\d)$/D';

    /**
     * @param  array<int|string, string|array<int|string, string>>  $tags
     */
    public function __construct(public array $tags)
    {
        $violation = static::violation($tags);

        if ($violation !== null) {
            throw $violation;
        }
    }

    /**
     * @param  array<int|string, string|array<int|string, string>>  $tags
     */
    public static function tags(array $tags): static
    {
        return new static($tags);
    }

    public static function parse(string $payload): ?static
    {
        if (strlen($payload) > self::LIMIT || preg_match('/^(.*6304)([0-9A-F]{4})$/isD', $payload, $matches) !== 1 || Crc16::ccittFalse($matches[1]) !== strtoupper($matches[2])) {
            return null;
        }

        $pairs = static::pairs(substr($matches[1], 0, -4));
        $tags = collect($pairs ?? [])->map(fn (string $value, int|string $id) => preg_match(self::TEMPLATES, sprintf('%02d', $id)) === 1 ? static::pairs($value) : $value);

        if ($pairs === null || $tags->contains(null)) {
            return null;
        }

        /** @var array<int|string, string|array<int|string, string>> $all */
        $all = $tags->all();

        return static::violation($all) === null ? new static($all) : null;
    }

    /**
     * @param  array<int|string, string|array<int|string, string>>  $tags
     * @return array<int|string, string|array<int|string, string>>
     */
    public static function sorted(array $tags): array
    {
        return collect($tags)->map(fn (string|array $value) => is_array($value) ? collect($value)->sortKeys()->all() : $value)->sortKeys()->all();
    }

    public function __toString(): string
    {
        $body = static::tlv($this->tags).'6304';

        return $body.Crc16::ccittFalse($body);
    }

    /**
     * @param  array<int|string, string|array<int|string, string>>  $tags
     */
    protected static function violation(array $tags): ?InvalidPayload
    {
        $invalid = collect($tags)->keys()->first(fn (int|string $id) => ! static::valid($id, $tags[$id], true));

        return match (true) {
            array_key_first($tags) !== '00' || $tags['00'] !== '01' || array_key_exists('63', $tags) => InvalidPayload::emvco(),
            $invalid !== null => InvalidPayload::tag(sprintf('%02d', $invalid)),
            strlen(static::tlv($tags)) + 8 > self::LIMIT => InvalidPayload::emvco(),
            default => null,
        };
    }

    protected static function valid(int|string $id, mixed $value, bool $top): bool
    {
        $named = is_int($id) ? $id >= 10 && $id <= 99 : preg_match('/^0\d$/D', $id) === 1;

        return match (true) {
            ! $named => false,
            is_string($value) => preg_match('/^[\x20-\x7E]{1,99}$/D', $value) === 1
                && ! ($top && preg_match(self::TEMPLATES, (string) $id) === 1)
                && ! ($top && $id === 54 && preg_match('/^(?=.{1,13}$)\d+(\.\d*)?$/D', $value) !== 1),
            ! is_array($value) || ! $top || preg_match(self::TEMPLATES, (string) $id) !== 1 || $value === [] => false,
            /** @phpstan-ignore argument.type */
            default => collect($value)->every(fn (mixed $nested, int|string $key) => static::valid($key, $nested, false)) && strlen(static::tlv($value)) <= 99,
        };
    }

    /**
     * @param  array<int|string, string|array<int|string, string>>  $tags
     */
    protected static function tlv(array $tags): string
    {
        return collect($tags)->map(fn (string|array $value, int|string $id) => static::field(sprintf('%02d', $id), is_array($value) ? static::tlv($value) : $value))->implode('');
    }

    protected static function field(string $id, string $value): string
    {
        return $id.sprintf('%02d', strlen($value)).$value;
    }

    /**
     * @return array<int|string, string>|null
     */
    protected static function pairs(string $body): ?array
    {
        if ($body === '') {
            return [];
        }

        if (preg_match('/^(\d{2})(\d{2})/', $body, $header) !== 1 || strlen($body) < 4 + (int) $header[2]) {
            return null;
        }

        $value = substr($body, 4, (int) $header[2]);
        $rest = static::pairs(substr($body, 4 + (int) $header[2]));

        return $rest === null || array_key_exists($header[1], $rest) ? null : [$header[1] => $value] + $rest;
    }
}
