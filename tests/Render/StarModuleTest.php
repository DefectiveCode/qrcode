<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use Closure;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleGrid;
use DefectiveCode\QrCode\Render\StarModule;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Exceptions\InvalidShape;

class StarModuleTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testItDrawsEachDarkModuleAsOneClockwisePiece(ModuleGrid $grid, int $operations): void
    {
        $path = (new StarModule)->path($grid);

        $this->assertCount($operations, $path->operations());
        $this->assertSame($grid->darkModules()->count(), $path->subpaths()->count());
        $this->assertTrue($path->subpaths()->every(fn (Path $piece) => $piece->area() > 0));
    }

    public function testItFitsAModuleInsideItsSize(): void
    {
        $this->assertEqualsWithDelta(
            [9.5 - 0.5 * sin(2 * M_PI / 5), 9.0, 9.5 + 0.5 * sin(2 * M_PI / 5), 9.5 + 0.5 * cos(M_PI / 5)],
            (new StarModule)->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->bounds(),
            1e-9,
        );
    }

    public function testItOutlinesEveryModuleWithTenVertices(): void
    {
        $path = (new StarModule)->path(ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7))));

        $this->assertTrue($path->subpaths()->every(fn (Path $piece) => collect($piece->operations())->whereInstanceOf([Move::class, Line::class])->count() === 10));
    }

    #[DataProvider('inners')]
    public function testItNeverCrossesItself(float $inner): void
    {
        $vertices = collect((new StarModule($inner))->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->operations())
            ->whereInstanceOf([Move::class, Line::class])
            ->map(fn (Move|Line $vertex) => [$vertex->x - 9.5, $vertex->y - 9.5])
            ->values();
        $sweeps = $vertices->map(fn (array $vertex, int $index) => $this->sweep($vertex, $vertices[($index + 1) % $vertices->count()]));

        $this->assertTrue($sweeps->every(fn (float $sweep) => $sweep > 0));
        $this->assertEqualsWithDelta(2 * M_PI, $sweeps->sum(), 1e-9);
    }

    /**
     * @param  Closure(): StarModule  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsAParameterOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{ModuleGrid, int}>
     */
    public static function patterns(): array
    {
        return [
            'a single module' => [ModuleGrid::withoutFinders(Raster::pattern('#')), 11],
            'a 2×2 block' => [ModuleGrid::withoutFinders(Raster::pattern('##', '##')), 44],
            'a v7 code' => [ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7))), 10329],
        ];
    }

    /**
     * @return array<string, array{float}>
     */
    public static function inners(): array
    {
        return [
            'the floor' => [0.6],
            'a nearly round star' => [0.99],
        ];
    }

    /**
     * @return array<string, array{Closure(): StarModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'an inner of NAN' => [fn () => new StarModule(NAN), 'The shape inner must be from 0.6 to 1 (NaN).'],
            'a pentagram inner' => [fn () => new StarModule(0.382), 'The shape inner must be from 0.6 to 1 (0.382).'],
            'an inner as wide as the tips' => [fn () => new StarModule(1), 'The shape inner must be from 0.6 to 1 (1).'],
        ];
    }

    /**
     * @param  array{float, float}  $from
     * @param  array{float, float}  $to
     */
    protected function sweep(array $from, array $to): float
    {
        return atan2($from[0] * $to[1] - $from[1] * $to[0], $from[0] * $to[0] + $from[1] * $to[1]);
    }
}
