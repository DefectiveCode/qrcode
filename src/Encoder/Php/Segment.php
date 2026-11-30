<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Kanji;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\InvalidData;

readonly class Segment
{
    protected function __construct(protected ?Mode $mode, protected int $characters, protected string $bits) {}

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
            $mode === Mode::Kanji && Kanji::value($character) !== null => 78,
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
        return self::binary($this->mode?->indicator() ?? 0x7, 4).self::binary($this->characters, $this->countWidth($version)).$this->bits;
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
        return $eci === null ? [] : [new self(null, 0, match (true) {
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
            ($options->optimizeFor ?? Config::current()->optimizeFor) === Optimize::Size && mb_check_encoding($data, 'UTF-8') && in_array($options->eci, [null, 26], true) => Segmentation::runs($data, $version, $options->kanji && $options->eci === null),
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
            ? new self(Mode::Numeric, strlen($data), collect(str_split($data, 3))
                ->map(fn (string $group) => self::binary((int) $group, strlen($group) * 3 + 1))
                ->implode(''))
            : throw InvalidData::for(Mode::Numeric);
    }

    protected static function alphanumeric(string $data): self
    {
        return self::isAlphanumeric($data)
            ? new self(Mode::Alphanumeric, strlen($data), collect(str_split($data, 2))
                ->map(fn (string $pair) => strlen($pair) === 2
                    ? self::binary(self::alphanumericValue($pair[0]) * 45 + self::alphanumericValue($pair[1]), 11)
                    : self::binary(self::alphanumericValue($pair), 6))
                ->implode(''))
            : throw InvalidData::for(Mode::Alphanumeric);
    }

    protected static function bytes(string $data): self
    {
        return new self(Mode::Byte, strlen($data), collect(str_split($data))
            ->map(fn (string $byte) => self::binary(ord($byte), 8))
            ->implode(''));
    }

    protected static function kanji(string $data): self
    {
        $characters = mb_check_encoding($data, 'UTF-8') ? mb_str_split($data, 1, 'UTF-8') : throw InvalidData::for(Mode::Kanji);

        return new self(Mode::Kanji, count($characters), collect($characters)
            ->map(fn (string $character) => self::binary(Kanji::value($character) ?? throw InvalidData::for(Mode::Kanji), 13))
            ->implode(''));
    }

    protected static function alphanumericValue(string $character): int
    {
        return (int) strpos(Mode::ALPHANUMERIC, $character);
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
