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
        0 => 'CP437', 1 => 'ISO-8859-1', 2 => 'CP437', 3 => 'ISO-8859-1', 4 => 'ISO-8859-2', 5 => 'ISO-8859-3', 6 => 'ISO-8859-4',
        7 => 'ISO-8859-5', 8 => 'ISO-8859-6', 9 => 'ISO-8859-7', 10 => 'ISO-8859-8', 11 => 'ISO-8859-9', 12 => 'ISO-8859-10',
        13 => 'ISO-8859-11', 15 => 'ISO-8859-13', 16 => 'ISO-8859-14', 17 => 'ISO-8859-15', 18 => 'ISO-8859-16', 20 => 'SJIS',
        21 => 'CP1250', 22 => 'Windows-1251', 23 => 'Windows-1252', 24 => 'CP1256', 25 => 'UTF-16BE', 26 => 'UTF-8',
        27 => 'ASCII', 28 => 'BIG-5', 29 => 'GB18030', 30 => 'EUC-KR', 31 => 'CP936', 32 => 'GB18030', 33 => 'UTF-16LE',
        34 => 'UTF-32BE', 35 => 'UTF-32LE', 899 => 'ISO-8859-1',
    ];

    protected const array ICONV = ['CP437', 'ISO-8859-11', 'CP1250', 'CP1256'];

    protected const array INDICATORS = [[0, 99], [165, 190], [197, 222]];

    protected const array UNTRAILED = [0x3F, 0xBD, 0xBE, 0xBF];

    /** @var array<string, array<string, string>> */
    protected static array $tables = [];

    /**
     * @param  list<int>  $codewords
     * @return list<Piece>|null
     */
    public static function pieces(array $codewords, int $version): ?array
    {
        $bits = implode(array_map(fn (int $codeword) => sprintf('%08b', $codeword), $codewords));
        $pieces = [];
        $offset = 0;
        $eci = null;
        $fnc1 = false;

        while (strlen($bits) - $offset >= 4 && ($mode = (int) bindec(substr($bits, $offset, 4))) !== 0) {
            $segment = match (true) {
                $mode === 0x7 => self::designated($bits, $offset + 4),
                $mode === 0x3 => self::appended($bits, $offset + 4),
                $mode === 0x5 => [new Piece(gs1: true), $offset + 4],
                $mode === 0x9 => array_any($pieces, fn (Piece $piece) => $piece->bytes !== '') ? null : self::indicated($bits, $offset + 4),
                isset(self::MODES[$mode]) => self::data($bits, $offset + 4, self::MODES[$mode], $version, $eci, $fnc1),
                default => null,
            };

            if ($segment === null) {
                return null;
            }

            [$piece, $offset] = $segment;
            $pieces[] = $piece;
            $eci = $piece->eci ?? $eci;
            $fnc1 = $fnc1 || $mode === 0x5 || $mode === 0x9;
        }

        return $pieces;
    }

    public static function supports(int $eci): bool
    {
        return isset(self::CHARSETS[$eci]);
    }

    /**
     * @param  list<Piece>  $pieces
     */
    public static function text(array $pieces): string
    {
        $blocks = self::blocks($pieces);
        $guessed = self::guess(implode(array_map(fn (array $block) => $block['charset'] === null ? $block['bytes'] : '', $blocks)));

        return implode(array_map(fn (array $block) => self::converted($block['bytes'], $block['charset'] ?? $guessed), $blocks));
    }

    /**
     * @param  list<Piece>  $pieces
     * @return list<array{key: int|string, charset: ?string, eci: ?int, bytes: string}>
     */
    public static function blocks(array $pieces): array
    {
        $blocks = [];

        foreach ($pieces as $piece) {
            if ($piece->mode === null) {
                continue;
            }

            $key = match (true) {
                $piece->mode === Mode::Kanji => 'kanji',
                $piece->mode !== Mode::Byte => 'latin',
                default => $piece->eci ?? 'guessed',
            };
            $last = array_key_last($blocks);

            if ($last !== null && $blocks[$last]['key'] === $key) {
                $blocks[$last]['bytes'] .= $piece->bytes;

                continue;
            }

            $blocks[] = ['key' => $key, 'charset' => match ($key) {
                'kanji' => 'SJIS',
                'latin' => 'ISO-8859-1',
                default => self::CHARSETS[$key] ?? null,
            }, 'eci' => $piece->eci, 'bytes' => $piece->bytes];
        }

        return $blocks;
    }

    /**
     * @return array{Piece, int}|null
     */
    protected static function designated(string $bits, int $offset): ?array
    {
        $width = match (true) {
            substr($bits, $offset, 1) === '0' => 1,
            substr($bits, $offset, 2) === '10' => 2,
            substr($bits, $offset, 3) === '110' => 3,
            default => null,
        };

        if ($width === null || strlen($bits) < $offset + $width * 8) {
            return null;
        }

        $eci = (int) bindec(substr($bits, $offset + $width, $width * 7));

        return $eci > 999_999 ? null : [new Piece(eci: $eci), $offset + $width * 8];
    }

    /**
     * @return array{Piece, int}|null
     */
    protected static function appended(string $bits, int $offset): ?array
    {
        if (strlen($bits) < $offset + 16) {
            return null;
        }

        $sequence = new StructuredAppend((int) bindec(substr($bits, $offset, 4)), (int) bindec(substr($bits, $offset + 4, 4)) + 1, (int) bindec(substr($bits, $offset + 8, 8)));

        return $sequence->index >= $sequence->size ? null : [new Piece(sequence: $sequence), $offset + 16];
    }

    /**
     * @return array{Piece, int}|null
     */
    protected static function indicated(string $bits, int $offset): ?array
    {
        $indicator = (int) bindec(substr($bits, $offset, 8));

        return strlen($bits) < $offset + 8 || ! array_any(self::INDICATORS, fn (array $range) => $indicator >= $range[0] && $indicator <= $range[1])
            ? null
            : [new Piece(Mode::Byte, $indicator < 100 ? sprintf('%02d', $indicator) : chr($indicator - 100 & 0xFF)), $offset + 8];
    }

    /**
     * @return array{Piece, int}|null
     */
    protected static function data(string $bits, int $offset, Mode $mode, int $version, ?int $eci, bool $fnc1): ?array
    {
        $width = $mode->countBits($version);
        $count = (int) bindec(substr($bits, $offset, $width));
        $length = match ($mode) {
            Mode::Numeric => intdiv($count, 3) * 10 + [0, 4, 7][$count % 3],
            Mode::Alphanumeric => intdiv($count, 2) * 11 + $count % 2 * 6,
            Mode::Kanji => $count * 13,
            default => $count * 8,
        };

        if (strlen($bits) < $offset + $width + $length) {
            return null;
        }

        $payload = substr($bits, $offset + $width, $length);
        $bytes = match ($mode) {
            Mode::Numeric => self::numeric($payload, $count),
            Mode::Alphanumeric => self::alphanumeric($payload, $count, $fnc1),
            Mode::Kanji => self::kanji($payload),
            default => implode(array_map(fn (string $byte) => chr((int) bindec($byte) & 0xFF), str_split($payload, 8))),
        };

        return $bytes === null ? null : [new Piece($mode, $bytes, $eci), $offset + $width + $length];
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

    protected static function kanji(string $payload): ?string
    {
        $values = array_map(fn (string $character) => (int) bindec($character), str_split($payload, 13));

        if (array_any($values, fn (int $value) => in_array($value % 0xC0, self::UNTRAILED, true))) {
            return null;
        }

        return implode(array_map(function (int $value): string {
            $packed = intdiv($value, 0xC0) << 8 | $value % 0xC0;
            $code = $packed + ($packed < 0x1F00 ? 0x8140 : 0xC140);

            return chr($code >> 8 & 0xFF).chr($code & 0xFF);
        }, $values));
    }

    protected static function converted(string $bytes, string $charset): string
    {
        if (in_array($charset, self::ICONV, true)) {
            return strtr($bytes, self::$tables[$charset] ??= self::table($charset));
        }

        $substitute = mb_substitute_character();
        mb_substitute_character(0xFFFD);
        $text = (string) mb_convert_encoding($bytes, 'UTF-8', $charset);
        mb_substitute_character($substitute);

        return $text;
    }

    /**
     * @return array<string, string>
     */
    protected static function table(string $charset): array
    {
        return array_combine(
            array_map(chr(...), range(0x80, 0xFF)),
            array_map(fn (int $byte) => @iconv($charset, 'UTF-8', chr($byte)) ?: "\u{FFFD}", range(0x80, 0xFF)),
        );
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
