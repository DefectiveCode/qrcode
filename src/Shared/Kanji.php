<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class Kanji
{
    protected const string MINUS_SIGN = "\u{2212}";

    protected const array WINDOWS_ONLY = ["\u{FF3C}", "\u{FF5E}", "\u{2225}", "\u{FF0D}", "\u{FFE0}", "\u{FFE1}", "\u{FFE2}"];

    protected const array UNTRAILED = [0x3F, 0xBD, 0xBE, 0xBF];

    protected const int NEC_SPECIAL_ROW = 0x87;

    public static function value(string $character): ?int
    {
        $encoded = (string) mb_convert_encoding($character, 'CP932', 'UTF-8');
        $code = self::roundTrips($character, $encoded) ? ord($encoded[0]) << 8 | ord($encoded[1]) : 0;

        return match (true) {
            $code >> 8 === self::NEC_SPECIAL_ROW => null,
            $code >= 0x8140 && $code <= 0x9FFC => self::pack($code - 0x8140),
            $code >= 0xE040 && $code <= 0xEBBF => self::pack($code - 0xC140),
            default => null,
        };
    }

    public static function shiftJis(int $value): ?string
    {
        if (in_array($value % 0xC0, self::UNTRAILED, true)) {
            return null;
        }

        $packed = intdiv($value, 0xC0) << 8 | $value % 0xC0;
        $code = $packed + ($packed < 0x1F00 ? 0x8140 : 0xC140);

        return chr($code >> 8 & 0xFF).chr($code & 0xFF);
    }

    public static function covers(string $text): bool
    {
        return $text !== '' && mb_check_encoding($text, 'UTF-8') && array_all(mb_str_split($text, 1, 'UTF-8'), fn (string $character) => self::value($character) !== null);
    }

    public static function eligible(string $text): bool
    {
        return preg_match('/[^\x00-\x7F]/', $text) === 1 && self::covers((string) preg_replace('/[\x00-\x7F]+/', '', $text));
    }

    protected static function roundTrips(string $character, string $encoded): bool
    {
        return strlen($encoded) === 2
            && ! in_array($character, self::WINDOWS_ONLY, true)
            && (mb_convert_encoding($encoded, 'UTF-8', 'CP932') === $character || $character === self::MINUS_SIGN);
    }

    protected static function pack(int $offset): int
    {
        return ($offset >> 8) * 0xC0 + ($offset & 0xFF);
    }
}
