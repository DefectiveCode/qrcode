<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleEye;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;

class ModuleEyeTest extends TestCase
{
    public function testItDrawsTheSameCellsAsTheSquareEyeWithSquareModules(): void
    {
        $this->assertSame($this->cells(new Eye), $this->cells(new ModuleEye(new SquareModule)));
    }

    public function testItDrawsEachEyeModuleWithTheModuleShape(): void
    {
        $eye = new ModuleEye(new DotModule);

        $this->assertSame(24, $this->moves($eye->outer()));
        $this->assertSame(9, $this->moves($eye->inner()));
        $this->assertEqualsWithDelta([2.08, 2.08, 4.92, 4.92], $eye->inner()->bounds(), 1e-9);
    }

    /**
     * @return array{string, string}
     */
    protected function cells(EyeShape $eye): array
    {
        return array_map(
            fn (Path $path) => Raster::grid(7, fn (int $x, int $y) => SvgPath::of($path)->contains($x + 0.5, $y + 0.5)),
            [$eye->outer(), $eye->inner()],
        );
    }

    protected function moves(Path $path): int
    {
        return collect($path->operations())->whereInstanceOf(Move::class)->count();
    }
}
