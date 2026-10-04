<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Exceptions\InvalidGradient;

class RadialGradientTest extends TestCase
{
    public function testItAcceptsAscendingStops(): void
    {
        $stops = [new Stop(0.0, Color::black()), new Stop(0.5, Color::white()), new Stop(1.0, Color::black())];

        $this->assertSame($stops, (new RadialGradient($stops))->stops);
    }

    public function testItsColorsAreItsStopColors(): void
    {
        $gradient = new RadialGradient([new Stop(0.0, Color::black()), new Stop(0.5, Color::hex('#1e3a8a')), new Stop(1.0, Color::white())]);

        $this->assertEquals([Color::black(), Color::hex('#1e3a8a'), Color::white()], $gradient->colors());
    }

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

    /**
     * @return array<string, array{list<float>, string}>
     */
    public static function invalid(): array
    {
        return [
            'one stop' => [[0.0], '0'],
            'out of order' => [[0.0, 0.7, 0.3], '0, 0.7, 0.3'],
            'outside 0 to 1' => [[-0.1, 1.2], '-0.1, 1.2'],
        ];
    }
}
