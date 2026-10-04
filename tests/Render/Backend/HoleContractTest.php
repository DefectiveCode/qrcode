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
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

class HoleContractTest extends TestCase
{
    protected const array POINTS = [[2, 2], [7, 7], [13, 13], [20, 20], [33, 33], [7, 33]];

    #[DataProvider('drawable')]
    public function testSvgFillsTheShape(Path $path, string $expected): void
    {
        $svg = SvgPath::all((new SvgBackend)->draw($this->canvas($path)))[0];

        $this->assertSame($expected, collect(self::POINTS)->map(fn (array $point) => $svg->contains($point[0], $point[1]) ? '#' : '.')->implode(''));
    }

    #[DataProvider('drawable')]
    public function testGdFillsTheShape(Path $path, string $expected): void
    {
        $this->assertSame($expected, $this->sample(new GdBackend, $path));
    }

    #[Group('imagick')]
    #[DataProvider('drawable')]
    public function testImagickFillsTheShape(Path $path, string $expected): void
    {
        $this->assertSame($expected, $this->sample(new ImagickBackend, $path));
    }

    #[Group('vips')]
    #[DataProvider('drawable')]
    public function testVipsFillsTheShape(Path $path, string $expected): void
    {
        $this->assertSame($expected, $this->sample(new VipsBackend, $path));
    }

    #[DataProvider('undrawable')]
    public function testGdRejectsAShapeItCannotDraw(Path $path): void
    {
        $this->expectException(UnsupportedShape::class);
        $this->expectExceptionMessage("GD can't draw this path; use the Imagick or libvips engine");

        (new GdBackend)->draw($this->canvas($path));
    }

    /**
     * @return array<string, array{Path, string}>
     */
    public static function drawable(): array
    {
        return [
            'A: a ring with a reversed hole' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(11, 11, 18, 18, false), '.#..##'],
            'B: a ring with a hole in the same direction' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(11, 11, 18, 18), '.#####'],
            'E: three nested squares' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(10, 10, 20, 20)->rectangle(16, 16, 8, 8), '.#####'],
            'F: two overlapping squares' => [(new Path)->rectangle(4, 4, 21, 21)->rectangle(15, 15, 21, 21), '.####.'],
            'two holes in one outline' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(6, 6, 3, 3, false)->rectangle(17, 17, 6, 6, false), '..#.##'],
        ];
    }

    /**
     * @return array<string, array{Path}>
     */
    public static function undrawable(): array
    {
        return [
            'C: a lone reversed square' => [(new Path)->rectangle(11, 11, 18, 18, false)],
            'D: the hole before its outline' => [(new Path)->rectangle(11, 11, 18, 18, false)->rectangle(4, 4, 32, 32)],
            'a hole outside its outline' => [(new Path)->rectangle(4, 4, 10, 10)->rectangle(20, 20, 10, 10, false)],
            'a hole across an earlier outline' => [(new Path)->rectangle(4, 4, 21, 21)->rectangle(15, 15, 21, 21)->rectangle(17, 17, 6, 6, false)],
            'overlapping holes in one outline' => [(new Path)->rectangle(1, 1, 8, 8)->rectangle(2, 2, 4, 4, false)->rectangle(4, 4, 4, 4, false)],
        ];
    }

    protected function canvas(Path $path): Canvas
    {
        return new Canvas(200, 40, Color::white(), [new Layer($path, Color::black())]);
    }

    protected function sample(Backend $backend, Path $path): string
    {
        $image = imagecreatefromstring($backend->draw($this->canvas($path)));

        $this->assertInstanceOf(GdImage::class, $image);

        return collect(self::POINTS)->map(fn (array $point) => $this->isDark($image, $point[0] * 5, $point[1] * 5) ? '#' : '.')->implode('');
    }

    protected function isDark(GdImage $image, int $x, int $y): bool
    {
        $index = imagecolorat($image, $x, $y);

        $this->assertIsInt($index);

        return imagecolorsforindex($image, $index)['red'] < 128;
    }
}
