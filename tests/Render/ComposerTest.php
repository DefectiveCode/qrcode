<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Matrix;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\Operation;
use PHPUnit\Framework\Attributes\DataProvider;

class ComposerTest extends TestCase
{
    public function testItSizesTheCanvasFromTheStyle(): void
    {
        $canvas = (new Composer)->compose($this->matrix(1), new Style(size: 500, margin: 2));

        $this->assertSame(500, $canvas->size);
        $this->assertSame(25, $canvas->extent);
        $this->assertEquals(Color::white(), $canvas->background);
        $this->assertCount(7, $canvas->layers);
        $this->assertContainsOnlyInstancesOf(Color::class, collect($canvas->layers)->map(fn (Layer $layer) => $layer->paint)->all());
    }

    #[DataProvider('versions')]
    public function testItsLayersRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = $this->matrix($version);
        $style = new Style;

        $this->assertSame(
            $matrix->rows()->map(fn (Collection $row) => $row->map(fn (bool $dark) => $dark ? '#' : '.')->implode(''))->implode("\n"),
            $this->rasterize((new Composer)->compose($matrix, $style), $style->margin, $matrix->size),
        );
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }

    protected function matrix(int $version): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
    }

    protected function rasterize(Canvas $canvas, int $margin, int $size): string
    {
        $layers = collect($canvas->layers)->map(fn (Layer $layer) => $this->edges($layer->path));

        return collect(range(0, $size - 1))
            ->map(fn (int $y) => $this->row($layers, $y + $margin + 0.5, $margin, $size))
            ->implode("\n");
    }

    /**
     * @param  Collection<int, Collection<int, array{float, float, float, float}>>  $layers
     */
    protected function row(Collection $layers, float $centreY, int $margin, int $size): string
    {
        $crossing = $layers->map(fn (Collection $edges) => $edges->filter(fn (array $edge) => ($edge[1] <= $centreY) !== ($edge[3] <= $centreY)));

        return collect(range(0, $size - 1))
            ->map(fn (int $x) => $crossing->contains(fn (Collection $edges) => $this->winding($edges, $x + $margin + 0.5, $centreY) !== 0) ? '#' : '.')
            ->implode('');
    }

    /**
     * @param  Collection<int, array{float, float, float, float}>  $edges
     */
    protected function winding(Collection $edges, float $centreX, float $centreY): int
    {
        return $edges
            ->filter(fn (array $edge) => $centreX < $edge[0] + ($centreY - $edge[1]) * ($edge[2] - $edge[0]) / ($edge[3] - $edge[1]))
            ->sum(fn (array $edge) => $edge[3] > $edge[1] ? 1 : -1);
    }

    /**
     * @return Collection<int, array{float, float, float, float}>
     */
    protected function edges(Path $path): Collection
    {
        return collect($path->operations())
            ->chunkWhile(fn (Operation $operation) => ! $operation instanceof Move)
            ->flatMap(fn (Collection $subpath) => $this->polygon($subpath->flatMap(fn (Operation $operation) => $operation instanceof Move || $operation instanceof Line ? [[$operation->x, $operation->y]] : [])->values()))
            ->values();
    }

    /**
     * @param  Collection<int, array{float, float}>  $points
     * @return Collection<int, array{float, float, float, float}>
     */
    protected function polygon(Collection $points): Collection
    {
        return $points->map(fn (array $point, int $index) => [...$point, ...$points[($index + 1) % $points->count()]]);
    }
}
