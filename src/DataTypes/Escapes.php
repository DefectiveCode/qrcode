<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use Illuminate\Support\Collection;

trait Escapes
{
    protected static function mecard(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', ';' => '\;', ',' => '\,', ':' => '\:', '"' => '\"']);
    }

    protected static function unmecard(string $value): string
    {
        return strtr($value, ['\\\\' => '\\', '\;' => ';', '\,' => ',', '\:' => ':', '\"' => '"']);
    }

    protected static function text(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\r\n" => '\n', "\n" => '\n', "\r" => '\n']);
    }

    protected static function untext(string $value): string
    {
        return strtr($value, ['\\\\' => '\\', '\;' => ';', '\,' => ',', '\n' => "\n", '\N' => "\n"]);
    }

    /**
     * @return list<string>
     */
    protected static function split(string $value, string $separator): array
    {
        return preg_split('/(?<!\\\\)(?:\\\\\\\\)*\K'.preg_quote($separator, '/').'/', $value) ?: [];
    }

    /**
     * @return array<string, list<string>>
     */
    protected static function fields(string $body): array
    {
        return static::group(static::split($body, ';'), '/^([A-Za-z0-9-]+):(.*)$/sD');
    }

    /**
     * @return array<string, list<string>>
     */
    protected static function lines(string $text): array
    {
        return static::group(preg_split('/\r?\n/', (string) preg_replace('/\r?\n[ \t]/', '', $text)) ?: [], '/^([A-Za-z0-9-]+)(?:;[^:]*)?:(.*)$/sD');
    }

    /**
     * @param  list<string>  $items
     * @return array<string, list<string>>
     */
    protected static function group(array $items, string $pattern): array
    {
        return collect(array_filter($items, fn (string $item) => preg_match($pattern, $item) === 1))
            ->mapToGroups(fn (string $item) => [strtoupper((string) preg_replace($pattern, '$1', $item)) => (string) preg_replace($pattern, '$2', $item)])
            ->map(fn (Collection $values) => array_values($values->all()))
            ->all();
    }
}
