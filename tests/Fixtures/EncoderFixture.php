<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Throwable;
use LogicException;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Encoder\Native\EncodeStatus;

readonly class EncoderFixture
{
    /**
     * @param  array{errorCorrection: ErrorCorrection, mode: Mode, version: ?int, mask: ?Mask, eci: ?int, boostErrorCorrection: bool, kanji: bool, optimizeFor: Optimize}  $options
     */
    public function __construct(
        public string $name,
        public string $data,
        public array $options,
        public EncodeStatus $status,
        public ?Matrix $matrix,
    ) {}

    public function options(): EncodeOptions
    {
        return new EncodeOptions(...$this->options);
    }

    /**
     * @return class-string<Throwable>
     */
    public function exception(): string
    {
        return match ($this->status) {
            EncodeStatus::Ok => throw new LogicException("{$this->name} is not rejected."),
            EncodeStatus::DataTooLong => DataTooLong::class,
            EncodeStatus::InvalidOptions => InvalidOptions::class,
            EncodeStatus::InvalidData => InvalidData::class,
        };
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function encoded(): array
    {
        return array_filter(self::cases(), fn (array $case) => $case[0]->status === EncodeStatus::Ok);
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function rejected(): array
    {
        return array_filter(self::cases(), fn (array $case) => $case[0]->status !== EncodeStatus::Ok);
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    protected static function cases(): array
    {
        return collect(explode("\n", rtrim((string) file_get_contents(__DIR__.'/encoder.tsv'), "\n")))
            ->skip(1)
            ->values()
            ->map(fn (string $line, int $index) => self::parse($line, $index + 1))
            ->mapWithKeys(fn (self $fixture) => [$fixture->name => [$fixture]])
            ->all();
    }

    protected static function parse(string $line, int $index): self
    {
        [$data, $mode, $errorCorrection, $minVersion, $maxVersion, $mask, $boost, $kanji, $optimizeFor, $eci, $status, $version, $outErrorCorrection, $outMask, , $modules] = explode("\t", $line);

        $options = [
            'errorCorrection' => ErrorCorrection::from((int) $errorCorrection),
            'mode' => Mode::from((int) $mode),
            'version' => $minVersion === $maxVersion ? (int) $minVersion : null,
            'mask' => Mask::tryFrom((int) $mask),
            'eci' => (int) $eci ?: null,
            'boostErrorCorrection' => $boost === '1',
            'kanji' => $kanji === '1',
            'optimizeFor' => [Optimize::Size, Optimize::Speed][(int) $optimizeFor],
        ];
        $status = EncodeStatus::from((int) $status);

        return new self(
            name: sprintf(
                '%s %s %s mask %s #%d',
                strtolower($options['mode']->name),
                $status === EncodeStatus::Ok ? "v{$version}" : $status->name,
                $options['errorCorrection']->name[0],
                $options['mask']->value ?? 'auto',
                $index,
            ),
            data: pack('H*', $data),
            options: $options,
            status: $status,
            matrix: $status === EncodeStatus::Ok ? self::matrix((int) $version, $outErrorCorrection, $outMask, $modules) : null,
        );
    }

    protected static function matrix(int $version, string $errorCorrection, string $mask, string $modules): Matrix
    {
        /** @var int<1, 40> $version */
        return new Matrix(
            version: $version,
            errorCorrection: ErrorCorrection::from((int) $errorCorrection),
            mask: Mask::from((int) $mask),
            modules: substr(
                strtr(collect(str_split(pack('H*', $modules)))->map(fn (string $byte) => sprintf('%08b', ord($byte)))->implode(''), '01', "\x00\x01"),
                0,
                ($version * 4 + 17) ** 2,
            ),
        );
    }
}
