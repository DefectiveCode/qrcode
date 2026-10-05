<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use Closure;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleGrid;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Render\SquircleModule;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Exceptions\InvalidShape;

class SquircleModuleTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testItDrawsEachDarkModuleAsOneClockwisePiece(ModuleGrid $grid, int $operations): void
    {
        $path = (new SquircleModule)->path($grid);

        $this->assertCount($operations, $path->operations());
        $this->assertSame($grid->darkModules()->count(), $path->subpaths()->count());
        $this->assertTrue($path->subpaths()->every(fn (Path $piece) => $piece->area() > 0));
    }

    public function testItFitsAModuleInsideItsSize(): void
    {
        $this->assertEqualsWithDelta([9.05, 9.05, 9.95, 9.95], (new SquircleModule)->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->bounds(), 1e-9);
    }

    /**
     * @param  Closure(): SquircleModule  $shape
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
            'a 2×2 block' => [ModuleGrid::withoutFinders(Raster::pattern('##', '##')), 24],
            'a v7 code' => [ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 7))), 5634],
        ];
    }

    /**
     * @return array<string, array{Closure(): SquircleModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a size of NAN' => [fn () => new SquircleModule(NAN), 'The shape size must be from 0.8 to 1 (NaN).'],
            'a size below the floor' => [fn () => new SquircleModule(0.79), 'The shape size must be from 0.8 to 1 (0.79).'],
            'a size over a module' => [fn () => new SquircleModule(1.01), 'The shape size must be from 0.8 to 1 (1.01).'],
        ];
    }
}
