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
     * @param  list<array{string, ?string}>  $fields
     */
    protected static function record(string $type, array $fields): string
    {
        return "{$type}:".collect($fields)->filter(fn (array $field) => $field[1] !== null)->map(fn (array $field) => "{$field[0]}:{$field[1]};")->implode('').';';
    }

    /**
     * @param  list<?string>  $lines
     */
    protected static function content(array $lines): string
    {
        return collect($lines)->whereNotNull()->map(fn (mixed $line) => static::fold((string) $line))->implode("\r\n")."\r\n";
    }

    protected static function fold(string $line, int $width = 75): string
    {
        if (strlen($line) <= $width) {
            return $line;
        }

        $head = mb_strcut($line, 0, $width, 'UTF-8');

        return "{$head}\r\n ".static::fold(substr($line, strlen($head)), 74);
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
    protected static function component(string $payload, string $name): array
    {
        $unfolded = (string) preg_replace('/\r?\n[ \t]/', '', $payload);
        $body = preg_match("/^BEGIN:{$name}\\r?\\n(.*?)^END:{$name}\\r?$/ms", $unfolded, $matches) === 1 ? $matches[1] : '';

        return static::group(preg_split('/\r?\n/', $body) ?: [], '/^(?:[A-Za-z0-9-]+\.)?([A-Za-z0-9-]+)(?:;[^:]*)?:(.*)$/sD');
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
