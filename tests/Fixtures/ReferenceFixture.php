<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

readonly class ReferenceFixture
{
    /**
     * @param  array{int, ErrorCorrection, Mask, string}  $expected
     */
    public function __construct(public string $data, public EncodeOptions $options, public array $expected) {}

    /**
     * @return array{int, ErrorCorrection, Mask, string}
     */
    public static function observed(Matrix $matrix): array
    {
        return [$matrix->version, $matrix->errorCorrection, $matrix->mask, hash('sha256', $matrix->rows()->map(fn (Collection $row) => $row->map(fn (bool $dark) => (int) $dark)->implode(''))->implode(''))];
    }

    /**
     * @return array<string, array{ReferenceFixture}>
     */
    public static function cases(): array
    {
        return collect(explode("\n", rtrim((string) file_get_contents(__DIR__.'/reference.tsv'), "\n")))
            ->skip(1)
            ->values()
            ->mapWithKeys(fn (string $line, int $index) => self::parse($line, $index + 1))
            ->all();
    }

    /**
     * @return array<string, array{ReferenceFixture}>
     */
    protected static function parse(string $line, int $index): array
    {
        [$data, $mode, $kanji, $optimizeFor, , $errorCorrection, $version, $mask, $eci, $references, $digest] = explode("\t", $line);

        $options = new EncodeOptions(
            errorCorrection: ErrorCorrection::from((int) $errorCorrection),
            mode: Mode::from((int) $mode),
            version: (int) $version,
            mask: Mask::from((int) $mask),
            eci: (int) $eci ?: null,
            boostErrorCorrection: false,
            kanji: $kanji === '1',
            optimizeFor: [Optimize::Size, Optimize::Speed][(int) $optimizeFor],
        );
        $name = sprintf('%s v%d %s mask %d %s #%d', strtolower($options->mode->name), $version, $options->errorCorrection->name[0], $mask, $references, $index);

        return [$name => [new self(pack('H*', $data), $options, [(int) $version, $options->errorCorrection, Mask::from((int) $mask), $digest])]];
    }
}
