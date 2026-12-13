<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Php;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Php\Grid;
use DefectiveCode\QrCode\Encoder\Php\Segment;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\Php\Codestream;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;

class GridTest extends TestCase
{
    #[DataProvider('symbols')]
    public function testItReadsBackTheDataCodewordsTheEncoderPlaced(EncoderFixture $fixture): void
    {
        $matrix = self::matrix($fixture);

        $this->assertSame(self::codewords($fixture), self::grid($matrix)->data($matrix->version, $matrix->errorCorrection, $matrix->mask));
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function symbols(): array
    {
        return collect([[1, ErrorCorrection::Low], [5, ErrorCorrection::High], [7, ErrorCorrection::Quartile], [27, ErrorCorrection::Medium], [40, ErrorCorrection::High]])
            ->mapWithKeys(fn (array $symbol) => ["v{$symbol[0]}-{$symbol[1]->name}" => [(collect(EncoderFixture::encoded())->first(fn (array $case) => $case[0]->matrix?->version === $symbol[0] && $case[0]->matrix->errorCorrection === $symbol[1]) ?? self::fail("No v{$symbol[0]} fixture."))[0]]])
            ->all();
    }

    public function testItReadsTheFormatThroughThreeFlippedBitsInEachCopy(): void
    {
        $matrix = self::matrix(self::symbols()['v7-Quartile'][0]);
        $last = $matrix->size - 1;

        $this->assertSame([$matrix->errorCorrection, $matrix->mask], self::flipped(self::grid($matrix), [[8, 0], [8, 1], [8, 2], [$last, 8], [$last - 1, 8], [$last - 2, 8]])->format());
        $this->assertNotSame([$matrix->errorCorrection, $matrix->mask], self::flipped(self::grid($matrix), [[8, 0], [8, 1], [8, 2], [8, 3], [$last, 8], [$last - 1, 8], [$last - 2, 8], [$last - 3, 8]])->format());
    }

    public function testItReadsTheVersionThroughThreeFlippedBitsInEachBlock(): void
    {
        $matrix = self::matrix(self::symbols()['v27-Medium'][0]);
        $first = $matrix->size - 11;

        $this->assertSame(27, self::flipped(self::grid($matrix), [[$first, 0], [$first + 1, 0], [$first + 2, 0], [0, $first], [0, $first + 1], [0, $first + 2]])->version());
        $this->assertNull(self::flipped(self::grid($matrix), [[$first, 0], [$first + 1, 0], [$first + 2, 0], [$first, 1], [0, $first], [0, $first + 1], [0, $first + 2], [1, $first]])->version());
    }

    public function testItPrefersADamagedVersionCopyThatMatchesTheSizeOverAnExactOneThatDoesNot(): void
    {
        $matrix = self::matrix(self::symbols()['v27-Medium'][0]);
        $first = $matrix->size - 11;
        $other = Symbol::versionBits(28) ^ Symbol::versionBits(27);
        $positions = array_values(collect(range(0, 17))
            ->filter(fn (int $bit) => ($other >> $bit & 1) === 1)
            ->map(fn (int $bit) => [$first + $bit % 3, intdiv($bit, 3)])
            ->push([0, $first])
            ->all());

        $this->assertSame(27, self::flipped(self::grid($matrix), $positions)->version());
    }

    public function testItReadsAMirroredSymbolOnceTransposed(): void
    {
        $fixture = self::symbols()['v7-Quartile'][0];
        $matrix = self::matrix($fixture);
        $mirrored = self::grid($matrix)->transposed();

        $this->assertNotSame(self::codewords($fixture), $mirrored->data($matrix->version, $matrix->errorCorrection, $matrix->mask));
        $this->assertSame(self::codewords($fixture), $mirrored->transposed()->data($matrix->version, $matrix->errorCorrection, $matrix->mask));
    }

    protected static function matrix(EncoderFixture $fixture): Matrix
    {
        return $fixture->matrix ?? self::fail("{$fixture->name} has no matrix.");
    }

    protected static function grid(Matrix $matrix): Grid
    {
        return new Grid($matrix->size, implode(array_map(fn (int $index) => $matrix->isDark($index % $matrix->size, intdiv($index, $matrix->size)) ? "\x01" : "\x00", range(0, $matrix->size ** 2 - 1))));
    }

    /**
     * @param  list<array{int, int}>  $positions
     */
    protected static function flipped(Grid $grid, array $positions): Grid
    {
        return new Grid($grid->size, array_reduce($positions, fn (string $modules, array $position) => substr_replace($modules, $modules[$position[1] * $grid->size + $position[0]] === "\x01" ? "\x00" : "\x01", $position[1] * $grid->size + $position[0], 1), $grid->modules));
    }

    /**
     * @return list<int>
     */
    protected static function codewords(EncoderFixture $fixture): array
    {
        $matrix = self::matrix($fixture);
        $codestream = new class extends Codestream
        {
            /**
             * @param  list<Segment>  $segments
             * @return list<int>
             */
            public static function codewords(array $segments, int $version, ErrorCorrection $errorCorrection): array
            {
                return self::data($segments, $version, $errorCorrection);
            }
        };

        return $codestream::codewords(Segment::for($fixture->data, $fixture->options(), $matrix->version), $matrix->version, $matrix->errorCorrection);
    }
}
