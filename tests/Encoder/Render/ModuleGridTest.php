<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Encoder\Render\Run;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Module;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\Neighbors;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;

class ModuleGridTest extends TestCase
{
    public function testItExcludesTheFindersAndEverythingOffTheGrid(): void
    {
        $matrix = $this->matrix();
        $grid = ModuleGrid::withoutFinders($matrix);

        $this->assertFalse($this->modules($matrix)->contains(fn (array $module) => $matrix->type(...$module) === ModuleType::Finder && $grid->isDark(...$module)));
        $this->assertFalse($grid->isDark(-1, 8));
        $this->assertFalse($grid->isDark($grid->size, 8));
        $this->assertFalse($grid->isDark(8, -1));
        $this->assertFalse($grid->isDark(8, $grid->size));
    }

    public function testItKeepsEveryDarkModuleOutsideTheFinders(): void
    {
        $matrix = $this->matrix();
        $grid = ModuleGrid::withoutFinders($matrix);

        $this->assertSame(
            $this->modules($matrix)->filter(fn (array $module) => $matrix->isDark(...$module))->count() - 3 * 33,
            $this->modules($matrix)->filter(fn (array $module) => $grid->isDark(...$module))->count(),
        );
    }

    public function testItsRunsCoverExactlyTheDarkModules(): void
    {
        $matrix = $this->matrix();
        $grid = ModuleGrid::withoutFinders($matrix);

        $this->assertSame(
            $this->modules($matrix)->filter(fn (array $module) => $grid->isDark(...$module))->values()->all(),
            $grid->runs()->flatMap(fn (Run $run) => collect(range($run->x, $run->x + $run->length - 1))->map(fn (int $x) => [$x, $run->y]))->all(),
        );
        $this->assertTrue($grid->runs()->every(fn (Run $run) => ! $grid->isDark($run->x - 1, $run->y) && ! $grid->isDark($run->x + $run->length, $run->y)));
    }

    public function testItFindsTheRowRunsOfAPattern(): void
    {
        $grid = ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'));

        $this->assertEquals([new Run(9, 9, 2), new Run(9, 10, 1), new Run(11, 10, 1), new Run(11, 11, 1)], $grid->runs()->all());
        $this->assertEquals($grid->runs()->all(), $grid->runs(Direction::Horizontal)->all());
    }

    public function testItFindsTheColumnRunsOfAPattern(): void
    {
        $grid = ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'));

        $this->assertEquals(
            [new Run(9, 9, 2, Direction::Vertical), new Run(10, 9, 1, Direction::Vertical), new Run(11, 10, 2, Direction::Vertical)],
            $grid->runs(Direction::Vertical)->all(),
        );
    }

    public function testItSplitsEveryModuleIntoDarkAndLight(): void
    {
        $matrix = $this->matrix();
        $grid = ModuleGrid::withoutFinders($matrix);
        $position = fn (Module $module) => [$module->x, $module->y];

        $this->assertSame($this->modules($matrix)->filter(fn (array $module) => $grid->isDark(...$module))->values()->all(), $grid->darkModules()->map($position)->all());
        $this->assertSame($this->modules($matrix)->reject(fn (array $module) => $grid->isDark(...$module))->values()->all(), $grid->lightModules()->map($position)->all());
    }

    public function testItGivesEachModuleItsEightNeighbours(): void
    {
        $grid = ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'));

        $this->assertEquals(new Neighbors(false, true, true, false, false, false, false, false), $grid->neighbors(9, 9));
        $this->assertEquals(new Neighbors(true, true, false, true, false, true, false, true), $grid->neighbors(10, 10));
        $this->assertEquals(new Neighbors(false, false, true, false, false, false, false, true), $grid->neighbors(11, 10));
        $this->assertEquals(new Neighbors(false, false, false, false, false, false, false, false), $grid->neighbors(20, 20));
    }

    protected function matrix(): Matrix
    {
        return (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions(version: 7));
    }

    /**
     * @return Collection<int, array{int, int}>
     */
    protected function modules(Matrix $matrix): Collection
    {
        return collect(range(0, $matrix->size ** 2 - 1))->map(fn (int $index) => [$index % $matrix->size, intdiv($index, $matrix->size)]);
    }
}
