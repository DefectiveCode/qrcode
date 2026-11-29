<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\Render\Corner;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Exceptions\InsufficientContrast;

class FillTest extends TestCase
{
    public function testItResolvesTheCornerThenTheEyeThenTheForeground(): void
    {
        $fill = new Fill(
            foreground: Color::black(),
            eye: new EyeFill(frame: Color::hex('#1e3a8a')),
            topLeft: new EyeFill(frame: Color::hex('#b91c1c'), ball: Color::hex('#166534')),
        );

        $this->assertEquals(Color::hex('#b91c1c'), $fill->frameFor(Corner::TopLeft));
        $this->assertEquals(Color::hex('#166534'), $fill->ballFor(Corner::TopLeft));
        $this->assertEquals(Color::hex('#1e3a8a'), $fill->frameFor(Corner::TopRight));
        $this->assertEquals(Color::black(), $fill->ballFor(Corner::TopRight));
    }

    public function testItAcceptsBlackOnMidGrey(): void
    {
        $this->assertEquals(Color::hex('#777'), (new Fill(background: Color::hex('#777')))->background);
    }

    /**
     * @param  Closure(): Fill  $fill
     */
    #[DataProvider('illegible')]
    public function testItRejectsAPaintWithoutEnoughContrast(Closure $fill, Color $color, Color $background): void
    {
        $this->expectException(InsufficientContrast::class);
        $this->expectExceptionMessage(sprintf(
            'Every foreground, frame and ball color must be darker than the background with a contrast ratio of at least 3:1 (%d, %d, %d, %d on %d, %d, %d, %d).',
            $color->red,
            $color->green,
            $color->blue,
            $color->alpha,
            $background->red,
            $background->green,
            $background->blue,
            $background->alpha,
        ));

        $fill();
    }

    /**
     * @return array<string, array{Closure(): Fill, Color, Color}>
     */
    public static function illegible(): array
    {
        return [
            '#ccc on white' => [fn () => new Fill(foreground: Color::hex('#ccc')), Color::hex('#ccc'), Color::white()],
            'white on black' => [fn () => new Fill(foreground: Color::white(), background: Color::black()), Color::white(), Color::black()],
            'one too-light gradient stop' => [fn () => new Fill(foreground: new LinearGradient([new Stop(0.0, Color::black()), new Stop(0.5, Color::hex('#ccc')), new Stop(1.0, Color::black())])), Color::hex('#ccc'), Color::white()],
            'translucent black composited over white' => [fn () => new Fill(foreground: new Color(0, 0, 0, 64)), new Color(0, 0, 0, 64), Color::white()],
            'too-light eye frame' => [fn () => new Fill(eye: new EyeFill(frame: Color::hex('#ccc'))), Color::hex('#ccc'), Color::white()],
            'too-light corner ball' => [fn () => new Fill(bottomLeft: new EyeFill(ball: Color::hex('#ccc'))), Color::hex('#ccc'), Color::white()],
        ];
    }

    public function testItAllowsAnyPaintWhenTheContrastCheckIsOff(): void
    {
        $this->assertEquals(Color::hex('#ccc'), (new Fill(foreground: Color::hex('#ccc'), checkContrast: false))->foreground);
    }
}
