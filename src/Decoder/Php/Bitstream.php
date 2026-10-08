<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Decoder\StructuredAppend;

class Bitstream
{
    protected const array MODES = [0x1 => Mode::Numeric, 0x2 => Mode::Alphanumeric, 0x4 => Mode::Byte, 0x8 => Mode::Kanji];

    protected const string ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    protected const array CHARSETS = [
        1 => 'ISO-8859-1', 3 => 'ISO-8859-1', 4 => 'ISO-8859-2', 5 => 'ISO-8859-3', 6 => 'ISO-8859-4', 7 => 'ISO-8859-5', 8 => 'ISO-8859-6',
        9 => 'ISO-8859-7', 10 => 'ISO-8859-8', 11 => 'ISO-8859-9', 12 => 'ISO-8859-10', 15 => 'ISO-8859-13', 16 => 'ISO-8859-14',
        17 => 'ISO-8859-15', 18 => 'ISO-8859-16', 20 => 'SJIS', 22 => 'Windows-1251', 23 => 'Windows-1252', 25 => 'UTF-16BE',
        26 => 'UTF-8', 27 => 'ASCII', 28 => 'BIG-5', 29 => 'GB18030', 30 => 'EUC-KR', 899 => 'ISO-8859-1',
    ];

    /**
     * @param  list<int>  $codewords
     * @return list<Piece>|null
     */
    public static function pieces(array $codewords, int $version): ?array
    {
        return self::segments(implode(array_map(fn (int $codeword) => sprintf('%08b', $codeword), $codewords)), $version, null, false);
    }

    /**
     * @param  list<Piece>  $pieces
     */
    public static function text(array $pieces): string
    {
        $guessed = self::guess(implode(array_map(fn (array $block) => $block['charset'] === null ? $block['bytes'] : '', self::blocks($pieces))));

        return implode(array_map(fn (array $block) => self::converted($block['bytes'], $block['charset'] ?? $guessed), self::blocks($pieces)));
    }

    /**
     * @param  list<Piece>  $pieces
     * @return list<array{key: int|string, charset: ?string, eci: ?int, bytes: string}>
     */
    public static function blocks(array $pieces): array
    {
        return array_reduce(array_values(array_filter($pieces, fn (Piece $piece) => $piece->mode !== null)), self::joined(...), []);
    }

    /**
     * @param  list<array{key: int|string, charset: ?string, eci: ?int, bytes: string}>  $blocks
     * @return list<array{key: int|string, charset: ?string, eci: ?int, bytes: string}>
     */
    protected static function joined(array $blocks, Piece $piece): array
    {
        $key = $piece->mode === Mode::Kanji ? 'kanji' : $piece->eci ?? 'guessed';
        $last = array_key_last($blocks);

        return $last !== null && $blocks[$last]['key'] === $key
            ? [...array_slice($blocks, 0, -1), [...$blocks[$last], 'bytes' => $blocks[$last]['bytes'].$piece->bytes]]
            : [...$blocks, ['key' => $key, 'charset' => match (true) {
                $key === 'kanji' => 'SJIS',
                $key === 'guessed' => null,
                default => self::CHARSETS[$key] ?? 'ISO-8859-1',
            }, 'eci' => $piece->eci, 'bytes' => $piece->bytes]];
    }

    /**
     * @return list<Piece>|null
     */
    protected static function segments(string $bits, int $version, ?int $eci, bool $fnc1): ?array
    {
        $mode = (int) bindec(substr($bits, 0, 4));

        return match (true) {
            strlen($bits) < 4 || $mode === 0 => [],
            $mode === 0x7 => self::designated($bits, $version, $fnc1),
            $mode === 0x3 => strlen($bits) < 20 ? null : self::prepend(new Piece(sequence: self::sequence($bits)), self::segments(substr($bits, 20), $version, $eci, $fnc1)),
            $mode === 0x5 => self::prepend(new Piece(gs1: true), self::segments(substr($bits, 4), $version, $eci, true)),
            $mode === 0x9 => strlen($bits) < 12 ? null : self::segments(substr($bits, 12), $version, $eci, true),
            ! isset(self::MODES[$mode]) => null,
            default => self::data($bits, self::MODES[$mode], $version, $eci, $fnc1),
        };
    }

    /**
     * @return list<Piece>|null
     */
    protected static function designated(string $bits, int $version, bool $fnc1): ?array
    {
        $width = match (true) {
            str_starts_with(substr($bits, 4), '0') => 8,
            str_starts_with(substr($bits, 4), '10') => 16,
            str_starts_with(substr($bits, 4), '110') => 24,
            default => null,
        };

        return $width === null || strlen($bits) < 4 + $width
            ? null
            : self::segments(substr($bits, 4 + $width), $version, (int) bindec(substr($bits, 4 + intdiv($width, 8), $width - intdiv($width, 8))), $fnc1);
    }

    /**
     * @return list<Piece>|null
     */
    protected static function data(string $bits, Mode $mode, int $version, ?int $eci, bool $fnc1): ?array
    {
        $width = $mode->countBits($version);
        $count = (int) bindec(substr($bits, 4, $width));
        $length = match ($mode) {
            Mode::Numeric => intdiv($count, 3) * 10 + [0, 4, 7][$count % 3],
            Mode::Alphanumeric => intdiv($count, 2) * 11 + $count % 2 * 6,
            Mode::Kanji => $count * 13,
            default => $count * 8,
        };

        if (strlen($bits) < 4 + $width + $length) {
            return null;
        }

        $payload = substr($bits, 4 + $width, $length);
        $bytes = match ($mode) {
            Mode::Numeric => self::numeric($payload, $count),
            Mode::Alphanumeric => self::alphanumeric($payload, $count, $fnc1),
            Mode::Kanji => self::kanji($payload),
            default => implode(array_map(fn (string $byte) => chr((int) bindec($byte) & 0xFF), str_split($payload, 8))),
        };

        return $bytes === null ? null : self::prepend(new Piece($mode, $bytes, $eci), self::segments(substr($bits, 4 + $width + $length), $version, $eci, $fnc1));
    }

    protected static function numeric(string $payload, int $count): ?string
    {
        $groups = array_map(
            fn (string $group) => [(int) bindec($group), [10 => 3, 7 => 2, 4 => 1][strlen($group)]],
            array_filter([...str_split(substr($payload, 0, intdiv($count, 3) * 10), 10), substr($payload, intdiv($count, 3) * 10)], fn (string $group) => $group !== ''),
        );

        return array_any($groups, fn (array $group) => $group[0] >= 10 ** $group[1]) ? null : implode(array_map(fn (array $group) => str_pad((string) $group[0], $group[1], '0', STR_PAD_LEFT), $groups));
    }

    protected static function alphanumeric(string $payload, int $count, bool $fnc1): ?string
    {
        $pairs = array_map(fn (string $pair) => (int) bindec($pair), str_split(substr($payload, 0, intdiv($count, 2) * 11), 11));
        $single = $count % 2 === 1 ? (int) bindec(substr($payload, -6)) : null;

        if (array_any($pairs, fn (int $pair) => $pair >= 45 * 45) || $single >= 45) {
            return null;
        }

        $text = implode(array_map(fn (int $pair) => self::ALPHANUMERIC[intdiv($pair, 45)].self::ALPHANUMERIC[$pair % 45], $pairs)).($single === null ? '' : self::ALPHANUMERIC[$single]);

        return $fnc1 ? strtr($text, ['%%' => '%', '%' => "\x1D"]) : $text;
    }

    protected static function kanji(string $payload): string
    {
        return implode(array_map(function (string $character): string {
            $value = (int) bindec($character);
            $packed = intdiv($value, 0xC0) << 8 | $value % 0xC0;
            $code = $packed + ($packed < 0x1F00 ? 0x8140 : 0xC140);

            return chr($code >> 8 & 0xFF).chr($code & 0xFF);
        }, str_split($payload, 13)));
    }

    protected static function sequence(string $bits): StructuredAppend
    {
        return new StructuredAppend((int) bindec(substr($bits, 4, 4)), (int) bindec(substr($bits, 8, 4)) + 1, (int) bindec(substr($bits, 12, 8)));
    }

    /**
     * @param  list<Piece>|null  $tail
     * @return list<Piece>|null
     */
    protected static function prepend(Piece $piece, ?array $tail): ?array
    {
        return $tail === null ? null : [$piece, ...$tail];
    }

    protected static function converted(string $bytes, string $charset): string
    {
        $substitute = mb_substitute_character();
        mb_substitute_character(0xFFFD);

        try {
            return (string) mb_convert_encoding($bytes, 'UTF-8', $charset);
        } finally {
            mb_substitute_character($substitute);
        }
    }

    protected static function guess(string $bytes): string
    {
        $utf8 = mb_check_encoding($bytes, 'UTF-8');
        $high = preg_match('/[\x80-\xFF]/', $bytes) === 1;
        $latin = preg_match('/[\x80-\x9F]/', $bytes) === 0;
        $sjis = preg_match('/\A(?:[\x00-\x7F\xA1-\xDF]|[\x81-\x9F\xE0-\xEF][\x40-\x7E\x80-\xFC])*\z/', $bytes) === 1;
        $classes = (string) preg_replace_callback('/[\x81-\x9F\xE0-\xEF][\x40-\x7E\x80-\xFC]|[\x00-\xFF]/', fn (array $match) => match (true) {
            strlen($match[0]) === 2 => 'd',
            ord($match[0]) >= 0xA1 && ord($match[0]) <= 0xDF => 'k',
            default => 'a',
        }, $bytes);
        $kana = substr_count($classes, 'k') === 2 && str_contains($classes, 'kk');
        $symbols = (int) preg_match_all('/[\xA0-\xBF\xD7\xF7]/', $bytes);

        return match (true) {
            $utf8 && $high => 'UTF-8',
            $sjis && (str_contains($classes, 'kkk') || str_contains($classes, 'ddd')) => 'SJIS',
            $latin && $sjis => $kana || $symbols * 10 >= strlen($bytes) ? 'SJIS' : 'ISO-8859-1',
            $latin => 'ISO-8859-1',
            $sjis => 'SJIS',
            $utf8 => 'UTF-8',
            default => 'ISO-8859-1',
        };
    }
}
