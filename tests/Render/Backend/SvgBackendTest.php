<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render\Backend;

use DefectiveCode\QrCode\Matrix;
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
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

class SvgBackendTest extends TestCase
{
    public function testItWritesTheCanvasInModuleUnits(): void
    {
        $canvas = new Canvas(300, 10, Color::white(), [
            new Layer((new Path)->rectangle(1, 2, 3, 1)->move(0.5, 1.25)->curve(1.125, 2, 3, 4, 5.5, 6)->close(), new Color(255, 0, 16, 128)),
        ]);

        $this->assertSame(
            '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 10 10"><rect width="100%" height="100%" fill="#ffffff" fill-opacity="1"/><path d="M1 2L4 2L4 3L1 3ZM0.5 1.25C1.125 2 3 4 5.5 6Z" fill="#ff0010" fill-opacity="0.502"/></svg>',
            (new SvgBackend)->draw($canvas),
        );
    }

    #[DataProvider('versions')]
    public function testItsPathsRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
        $style = new Style;
        $paths = collect(SvgPath::all((new SvgBackend)->draw((new Composer)->compose($matrix, $style))));

        $this->assertSame($this->grid($matrix), $this->rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItRejectsAPaintItCannotDraw(): void
    {
        $this->expectException(UnsupportedPaint::class);

        (new SvgBackend)->draw(new Canvas(300, 10, Color::white(), [new Layer((new Path)->rectangle(1, 1, 1, 1), new class implements Paint {})]));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }

    protected function grid(Matrix $matrix): string
    {
        return $matrix->rows()->map(fn (Collection $row) => $row->map(fn (bool $dark) => $dark ? '#' : '.')->implode(''))->implode("\n");
    }

    /**
     * @param  Collection<int, SvgPath>  $paths
     */
    protected function rasterize(Collection $paths, int $margin, int $size): string
    {
        return collect(range(0, $size - 1))
            ->map(fn (int $y) => $this->row($paths->map(fn (SvgPath $path) => $path->crossing($y + $margin + 0.5)), $y + $margin + 0.5, $margin, $size))
            ->implode("\n");
    }

    /**
     * @param  Collection<int, SvgPath>  $paths
     */
    protected function row(Collection $paths, float $centreY, int $margin, int $size): string
    {
        return collect(range(0, $size - 1))
            ->map(fn (int $x) => $paths->contains(fn (SvgPath $path) => $path->contains($x + $margin + 0.5, $centreY)) ? '#' : '.')
            ->implode('');
    }
}
