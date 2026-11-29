<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\InvalidData;

readonly class Segment
{
    protected const string ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    protected const string MINUS_SIGN = "\u{2212}";

    protected const array WINDOWS_ONLY = ["\u{FF3C}", "\u{FF5E}", "\u{2225}", "\u{FF0D}", "\u{FFE0}", "\u{FFE1}", "\u{FFE2}"];

    protected const int NEC_SPECIAL_ROW = 0x87;

    protected function __construct(protected int $indicator, protected ?Mode $mode, protected int $characters, protected string $bits) {}

    /**
     * @return list<self>
     */
    public static function for(string $data, EncodeOptions $options, int $version): array
    {
        return [...self::eci($options->eci), ...array_map(fn (array $run) => self::make(...$run), self::runs($data, $options, $version))];
    }

    public static function cost(Mode $mode, string $character): ?int
    {
        return match (true) {
            $mode === Mode::Byte => strlen($character) * 48,
            $mode === Mode::Alphanumeric && self::isAlphanumeric($character) => 33,
            $mode === Mode::Numeric && self::isNumeric($character) => 20,
            $mode === Mode::Kanji && self::kanjiCode($character) !== null => 78,
            default => null,
        };
    }

    public static function header(Mode $mode, int $version): int
    {
        return (4 + $mode->countBits($version)) * 6;
    }

    public function fits(int $version): bool
    {
        return $this->characters < 1 << $this->countWidth($version);
    }

    public function length(int $version): int
    {
        return 4 + $this->countWidth($version) + strlen($this->bits);
    }

    public function encode(int $version): string
    {
        return self::binary($this->indicator, 4).self::binary($this->characters, $this->countWidth($version)).$this->bits;
    }

    protected function countWidth(int $version): int
    {
        return $this->mode?->countBits($version) ?? 0;
    }

    /**
     * @return list<self>
     */
    protected static function eci(?int $eci): array
    {
        return $eci === null ? [] : [new self(0x7, null, 0, match (true) {
            $eci < 1 << 7 => self::binary($eci, 8),
            $eci < 1 << 14 => '10'.self::binary($eci, 14),
            default => '110'.self::binary($eci, 21),
        })];
    }

    /**
     * @return list<array{string, Mode}>
     */
    protected static function runs(string $data, EncodeOptions $options, int $version): array
    {
        return match (true) {
            $options->mode !== Mode::Auto => [[$data, $options->mode]],
            $data === '' => [],
            $options->optimizeFor === Optimize::Size && mb_check_encoding($data, 'UTF-8') && in_array($options->eci, [null, 26], true) => Segmentation::runs($data, $version, $options->kanji && $options->eci === null),
            default => [[$data, self::auto($data)]],
        };
    }

    protected static function make(string $data, Mode $mode): self
    {
        return match ($mode) {
            Mode::Numeric => self::numeric($data),
            Mode::Alphanumeric => self::alphanumeric($data),
            Mode::Kanji => self::kanji($data),
            default => self::bytes($data),
        };
    }

    protected static function auto(string $data): Mode
    {
        return match (true) {
            self::isNumeric($data) => Mode::Numeric,
            self::isAlphanumeric($data) => Mode::Alphanumeric,
            default => Mode::Byte,
        };
    }

    protected static function numeric(string $data): self
    {
        return self::isNumeric($data)
            ? new self(0x1, Mode::Numeric, strlen($data), collect(str_split($data, 3))
                ->map(fn (string $group) => self::binary((int) $group, strlen($group) * 3 + 1))
                ->implode(''))
            : throw InvalidData::for(Mode::Numeric);
    }

    protected static function alphanumeric(string $data): self
    {
        return self::isAlphanumeric($data)
            ? new self(0x2, Mode::Alphanumeric, strlen($data), collect(str_split($data, 2))
                ->map(fn (string $pair) => strlen($pair) === 2
                    ? self::binary(self::alphanumericValue($pair[0]) * 45 + self::alphanumericValue($pair[1]), 11)
                    : self::binary(self::alphanumericValue($pair), 6))
                ->implode(''))
            : throw InvalidData::for(Mode::Alphanumeric);
    }

    protected static function bytes(string $data): self
    {
        return new self(0x4, Mode::Byte, strlen($data), collect(str_split($data))
            ->map(fn (string $byte) => self::binary(ord($byte), 8))
            ->implode(''));
    }

    protected static function kanji(string $data): self
    {
        $characters = mb_check_encoding($data, 'UTF-8') ? mb_str_split($data, 1, 'UTF-8') : throw InvalidData::for(Mode::Kanji);

        return new self(0x8, Mode::Kanji, count($characters), collect($characters)
            ->map(fn (string $character) => self::binary(self::kanjiCode($character) ?? throw InvalidData::for(Mode::Kanji), 13))
            ->implode(''));
    }

    protected static function kanjiCode(string $character): ?int
    {
        $encoded = (string) mb_convert_encoding($character, 'CP932', 'UTF-8');
        $code = self::roundTrips($character, $encoded) ? ord($encoded[0]) << 8 | ord($encoded[1]) : 0;

        return match (true) {
            $code >> 8 === self::NEC_SPECIAL_ROW => null,
            $code >= 0x8140 && $code <= 0x9FFC => self::kanjiPack($code - 0x8140),
            $code >= 0xE040 && $code <= 0xEBBF => self::kanjiPack($code - 0xC140),
            default => null,
        };
    }

    protected static function roundTrips(string $character, string $encoded): bool
    {
        return strlen($encoded) === 2
            && ! in_array($character, self::WINDOWS_ONLY, true)
            && (mb_convert_encoding($encoded, 'UTF-8', 'CP932') === $character || $character === self::MINUS_SIGN);
    }

    protected static function kanjiPack(int $offset): int
    {
        return ($offset >> 8) * 0xC0 + ($offset & 0xFF);
    }

    protected static function alphanumericValue(string $character): int
    {
        return (int) strpos(self::ALPHANUMERIC, $character);
    }

    protected static function isNumeric(string $data): bool
    {
        return preg_match('/\A[0-9]*\z/', $data) === 1;
    }

    protected static function isAlphanumeric(string $data): bool
    {
        return preg_match('/\A[0-9A-Z $%*+\-.\/:]*\z/', $data) === 1;
    }

    protected static function binary(int $value, int $width): string
    {
        return $width === 0 ? '' : str_pad(decbin($value), $width, '0', STR_PAD_LEFT);
    }
}
