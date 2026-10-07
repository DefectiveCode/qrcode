<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

class RadialGradientTest extends TestCase
{
    /**
     * @param  list<float>  $offsets
     */
    #[DataProvider('invalid')]
    public function testItRejectsInvalidStops(array $offsets, string $listed): void
    {
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage("A gradient needs at least 2 stops with offsets from 0 to 1 in ascending order ({$listed}).");

        new RadialGradient(array_map(fn (float $offset) => new Stop($offset, Color::black()), $offsets));
    }

    #[DataProvider('circles')]
    public function testItRejectsACircleOutsideItsBounds(float $centerX, float $centerY, float $radius, string $listed): void
    {
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage("A radial gradient needs a centre within 1000 of the box and a radius from 0.001 to 10000 ({$listed}).");

        new RadialGradient([new Stop(0.0, Color::black()), new Stop(1.0, Color::white())], $centerX, $centerY, $radius);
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
     * @return array<string, array{float, float, float, string}>
     */
    public static function circles(): array
    {
        return [
            'NaN centre' => [NAN, 0.5, 0.5, 'NaN, 0.5, 0.5'],
            'zero radius' => [0.5, 0.5, 0.0, '0.5, 0.5, 0'],
            'negative radius' => [0.5, 0.5, -0.5, '0.5, 0.5, -0.5'],
            'infinite radius' => [0.5, 0.5, INF, '0.5, 0.5, INF'],
            'a radius below 0.001' => [0.5, 0.5, 0.0004, '0.5, 0.5, 0.0004'],
            'a radius beyond 10000' => [0.5, 0.5, 10000.5, '0.5, 0.5, 10000.5'],
            'a centre beyond 1000' => [1e20, 0.5, 0.5, '1.0e+20, 0.5, 0.5'],
        ];
    }
}
