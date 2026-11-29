<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Exceptions\InvalidGradient;

class LinearGradientTest extends TestCase
{
    /**
     * @param  list<float>  $offsets
     */
    #[DataProvider('invalid')]
    public function testItRejectsInvalidStops(array $offsets, string $listed): void
    {
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage("A gradient needs at least 2 stops with offsets from 0 to 1 in ascending order ({$listed}).");

        new LinearGradient(array_map(fn (float $offset) => new Stop($offset, Color::black()), $offsets));
    }

    #[DataProvider('angles')]
    public function testItRejectsAnAngleThatIsNotFinite(float $angle, string $listed): void
    {
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage("A linear gradient needs a finite angle ({$listed}).");

        new LinearGradient([new Stop(0.0, Color::black()), new Stop(1.0, Color::white())], $angle);
    }

    /**
     * @return array<string, array{list<float>, string}>
     */
    public static function invalid(): array
    {
        return [
            'one stop' => [[0.0], '0'],
            'out of order' => [[0.0, 0.7, 0.3], '0, 0.7, 0.3'],
            'outside 0 to 1' => [[-0.1, 1.2], '-0.1, 1.2'],
            'a NaN offset' => [[0.0, NAN], '0, NaN'],
        ];
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function angles(): array
    {
        return [
            'NaN' => [NAN, 'NaN'],
            'infinite' => [INF, 'INF'],
        ];
    }
}
