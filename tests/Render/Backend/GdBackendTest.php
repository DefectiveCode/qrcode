<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use GdImage;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;

class GdBackendTest extends TestCase
{
    #[DataProvider('sizes')]
    public function testItsModuleCentresMatchTheMatrix(int $version, int $size): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style(size: $size);
        $canvas = (new Composer)->compose($matrix, $style);
        $image = imagecreatefromstring((new GdBackend)->draw($canvas));

        $this->assertInstanceOf(GdImage::class, $image);
        $this->assertSame([$size, $size], [imagesx($image), imagesy($image)]);
        $this->assertSame(
            $matrix->rows()->map(fn (Collection $row) => $row->map(fn (bool $dark) => $dark ? '#' : '.')->implode(''))->implode("\n"),
            collect(range(0, $matrix->size - 1))
                ->map(fn (int $y) => collect(range(0, $matrix->size - 1))
                    ->map(fn (int $x) => $this->isDark($image, ($x + $style->margin + 0.5) * $size / $canvas->extent, ($y + $style->margin + 0.5) * $size / $canvas->extent) ? '#' : '.')
                    ->implode(''))
                ->implode("\n"),
        );
    }

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     */
    #[DataProvider('scales')]
    public function testItInksOneModuleLikeLibvips(int $size, int $extent): void
    {
        $image = imagecreatefromstring((new GdBackend)->draw(new Canvas($size, $extent, Color::white(), [new Layer((new Path)->rectangle(2, 2, 1, 1), Color::black())])));

        $this->assertInstanceOf(GdImage::class, $image);
        $this->assertEqualsWithDelta(($size / $extent) ** 2, $this->ink($image), 0.03 * ($size / $extent) ** 2);
    }

    public function testItRejectsASubpathWithFewerThanThreePoints(): void
    {
        $this->expectException(UnsupportedShape::class);

        (new GdBackend)->draw(new Canvas(100, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 8, 8)->move(3, 3)->line(4, 4)->close(), Color::black())]));
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new GdBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint {})]));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function sizes(): array
    {
        return [
            'v1 at 100' => [1, 100],
            'v1 at 301' => [1, 301],
            'v1 at 1000' => [1, 1000],
            'v7 at 301' => [7, 301],
            'v7 at 1000' => [7, 1000],
            'v40 at 1000' => [40, 1000],
        ];
    }

    /**
     * @return array<string, array{int<1, max>, int<1, max>}>
     */
    public static function scales(): array
    {
        return [
            '1 px per module' => [33, 33],
            '2 px per module' => [66, 33],
            '9.09 px per module' => [300, 33],
        ];
    }

    protected function ink(GdImage $image): float
    {
        return collect(range(0, imagesy($image) - 1))->sum(fn (int $y) => collect(range(0, imagesx($image) - 1))->sum(fn (int $x) => (255 - (imagecolorat($image, $x, $y) >> 16 & 0xFF)) / 255));
    }

    protected function isDark(GdImage $image, float $x, float $y): bool
    {
        return (imagecolorat($image, (int) $x, (int) $y) >> 16 & 0xFF) < 128;
    }
}
