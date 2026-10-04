<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Canvas;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class CurveTest extends TestCase
{
    protected const float INSIDE = 5 + 4 * 0.9 * M_SQRT1_2;

    protected const float OUTSIDE = 5 + 4 * 1.1 * M_SQRT1_2;

    public function testSvgDrawsTheCurveOfACircle(): void
    {
        $path = SvgPath::all((new SvgBackend)->draw($this->canvas()))[0];

        $this->assertTrue($path->contains(self::INSIDE, self::INSIDE));
        $this->assertFalse($path->contains(self::OUTSIDE, self::OUTSIDE));
    }

    public function testGdDrawsTheCurveOfACircle(): void
    {
        $image = imagecreatefromstring((new GdBackend)->draw($this->canvas()));

        $this->assertInstanceOf(GdImage::class, $image);
        $this->assertSame(0x000000, imagecolorat($image, (int) (self::INSIDE * 30), (int) (self::INSIDE * 30)));
        $this->assertSame(0xFFFFFF, imagecolorat($image, (int) (self::OUTSIDE * 30), (int) (self::OUTSIDE * 30)));
    }

    #[Group('imagick')]
    public function testImagickDrawsTheCurveOfACircle(): void
    {
        $this->assertSame([true, false], $this->sample(new ImagickBackend));
    }

    #[Group('vips')]
    public function testVipsDrawsTheCurveOfACircle(): void
    {
        $this->assertSame([true, false], $this->sample(new VipsBackend));
    }

    protected function canvas(): Canvas
    {
        return new Canvas(300, 10, Color::white(), [new Layer((new Path)->circle(5, 5, 4), Color::black())]);
    }

    /**
     * @return array{bool, bool}
     */
    protected function sample(Backend $backend): array
    {
        $image = imagecreatefromstring($backend->draw($this->canvas()));

        $this->assertInstanceOf(GdImage::class, $image);

        return [$this->isDark($image, self::INSIDE), $this->isDark($image, self::OUTSIDE)];
    }

    protected function isDark(GdImage $image, float $point): bool
    {
        $index = imagecolorat($image, (int) ($point * 30), (int) ($point * 30));

        $this->assertIsInt($index);

        return imagecolorsforindex($image, $index)['red'] < 128;
    }
}
