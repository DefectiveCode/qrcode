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

    protected function isDark(GdImage $image, float $x, float $y): bool
    {
        return (imagecolorat($image, (int) $x, (int) $y) >> 16 & 0xFF) < 128;
    }
}
