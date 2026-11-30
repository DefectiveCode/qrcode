<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Exceptions\InvalidGradient;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;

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
    public function testItRejectsACircleOutsideItsBounds(float $centreX, float $centreY, float $radius, string $listed): void
    {
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage("A radial gradient needs a centre within 1000 of the box and a finite radius of at least 0.001 ({$listed}).");

        new RadialGradient([new Stop(0.0, Color::black()), new Stop(1.0, Color::white())], $centreX, $centreY, $radius);
    }

    public function testOnlyEpsCapsALargeRadius(): void
    {
        $style = new Style(fill: new Fill(new RadialGradient([new Stop(0.0, Color::black()), new Stop(1.0, Color::black())], centreX: 0.25, radius: 10000.5)));
        $matrix = Corpus::matrix('DEFECTIVE');

        $this->assertStringContainsString('<radialGradient', (new ImageRenderer(new SvgBackend, new Svg))->render($matrix, $style));
        $this->expectException(InvalidGradient::class);
        $this->expectExceptionMessage('EPS draws a radial gradient with a radius of at most 10000 (10000.5).');

        (new ImageRenderer(new EpsBackend, new Eps))->render($matrix, $style);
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
            'a radius that overflows once scaled' => [0.5, 0.5, 1e308, '0.5, 0.5, 1.0e+308'],
            'a centre beyond 1000' => [1e20, 0.5, 0.5, '1.0e+20, 0.5, 0.5'],
        ];
    }
}
