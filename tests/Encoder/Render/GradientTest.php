<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;

class GradientTest extends TestCase
{
    #[DataProvider('positions')]
    public function testItInterpolatesTheColorBetweenStops(float $t, Color $expected): void
    {
        $gradient = new LinearGradient([
            new Stop(0.2, new Color(255, 0, 0)),
            new Stop(0.6, new Color(0, 0, 255, 0)),
            new Stop(0.6, new Color(0, 255, 0)),
            new Stop(1.0, new Color(255, 255, 255)),
        ]);

        $this->assertEquals($expected, $gradient->colorAt($t));
    }

    /**
     * @return array<string, array{float, Color}>
     */
    public static function positions(): array
    {
        return [
            'before the first stop' => [0.0, new Color(255, 0, 0)],
            'on the first stop' => [0.2, new Color(255, 0, 0)],
            'between two stops, alpha included' => [0.3, new Color(191, 0, 64, 191)],
            'on a hard stop' => [0.6, new Color(0, 255, 0)],
            'between the last two stops' => [0.8, new Color(128, 255, 128)],
            'after the last stop' => [1.0, new Color(255, 255, 255)],
        ];
    }
}
