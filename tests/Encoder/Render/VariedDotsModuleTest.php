<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\VariedDotsModule;

class VariedDotsModuleTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testItDrawsEachDarkModuleAsOneClockwisePiece(ModuleGrid $grid, int $operations): void
    {
        $path = (new VariedDotsModule)->path($grid);

        $this->assertCount($operations, $path->operations());
        $this->assertSame($grid->darkModules()->count(), $path->subpaths()->count());
        $this->assertTrue($path->subpaths()->every(fn (Path $piece) => $piece->area() > 0));
    }

    public function testItDrawsTheSameDotsForTheSameSeed(): void
    {
        $grid = $this->grid();

        $this->assertEquals((new VariedDotsModule(7))->path($grid), (new VariedDotsModule(7))->path($grid));
    }

    public function testItDrawsDifferentDotsForAnotherSeed(): void
    {
        $grid = $this->grid();

        $this->assertNotEquals((new VariedDotsModule(7))->path($grid), (new VariedDotsModule(8))->path($grid));
    }

    public function testItSizesEveryDotFromMinToMaxInHundredths(): void
    {
        $sizes = (new VariedDotsModule(min: 0.6, max: 0.9))->path($this->grid())->subpaths()->map(fn (Path $piece) => $piece->bounds()[2] - $piece->bounds()[0])->collect();

        $this->assertTrue($sizes->every(fn (float $size) => $size >= 0.6 - 1e-9 && $size <= 0.9 + 1e-9 && abs($size - round($size, 2)) < 1e-9));
        $this->assertGreaterThan(1, $sizes->map(fn (float $size) => round($size, 2))->unique()->count());
    }

    public function testItAcceptsEqualSizesOnTheAverageFloor(): void
    {
        $this->assertEqualsWithDelta([9.125, 9.125, 9.875, 9.875], (new VariedDotsModule(min: 0.75, max: 0.75))->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->bounds(), 1e-9);
    }

    /**
     * @param  Closure(): VariedDotsModule  $shape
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
            'a single module' => [ModuleGrid::withoutFinders(Raster::pattern('#')), 6],
            'a v7 code' => [ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7))), 5634],
        ];
    }

    public function testItKeepsARoundedSizeInsideItsRange(): void
    {
        $this->assertEqualsWithDelta([9.123, 9.123, 9.877, 9.877], (new VariedDotsModule(min: 0.754, max: 0.754))->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->bounds(), 1e-9);
    }

    /**
     * @return array<string, array{Closure(): VariedDotsModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a min of NAN' => [fn () => new VariedDotsModule(min: NAN), 'The shape min must be from 0.6 to 1 (NaN).'],
            'a min below the floor' => [fn () => new VariedDotsModule(min: 0.59), 'The shape min must be from 0.6 to 1 (0.59).'],
            'a min over a module' => [fn () => new VariedDotsModule(min: 1.01), 'The shape min must be from 0.6 to 1 (1.01).'],
            'a max of NAN' => [fn () => new VariedDotsModule(max: NAN), 'The shape max must be from 0.6 to 1 (NaN).'],
            'a max below the min' => [fn () => new VariedDotsModule(min: 0.8, max: 0.79), 'The shape max must be from 0.8 to 1 (0.79).'],
            'a max over a module' => [fn () => new VariedDotsModule(max: 1.01), 'The shape max must be from 0.6 to 1 (1.01).'],
            'a uniform size below the average floor' => [fn () => new VariedDotsModule(min: 0.6, max: 0.6), 'The shape average size must be from 0.75 to 1 (0.6).'],
            'a range averaging below the floor' => [fn () => new VariedDotsModule(min: 0.6, max: 0.8), 'The shape average size must be from 0.75 to 1 (0.7).'],
        ];
    }

    protected function grid(): ModuleGrid
    {
        return ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7)));
    }
}
