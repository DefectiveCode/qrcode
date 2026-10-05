<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use Closure;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleGrid;
use DefectiveCode\QrCode\Render\HeartModule;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Exceptions\InvalidShape;

class HeartModuleTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testItDrawsEachDarkModuleAsOneClockwisePiece(ModuleGrid $grid, int $operations): void
    {
        $path = (new HeartModule)->path($grid);

        $this->assertCount($operations, $path->operations());
        $this->assertSame($grid->darkModules()->count(), $path->subpaths()->count());
        $this->assertTrue($path->subpaths()->every(fn (Path $piece) => $piece->area() > 0));
    }

    public function testItFitsAModuleInsideItsSize(): void
    {
        $this->assertEqualsWithDelta([9.025, 9.00125, 9.975, 9.9275], (new HeartModule)->path(ModuleGrid::withoutFinders(Raster::pattern('#')))->bounds(), 1e-9);
    }

    /**
     * @param  Closure(): HeartModule  $shape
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
     * @return array<string, array{Closure(): HeartModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a size of NAN' => [fn () => new HeartModule(NAN), 'The shape size must be from 0.9 to 1 (NaN).'],
            'a size below the floor' => [fn () => new HeartModule(0.89), 'The shape size must be from 0.9 to 1 (0.89).'],
            'a size over a module' => [fn () => new HeartModule(1.01), 'The shape size must be from 0.9 to 1 (1.01).'],
        ];
    }
}
