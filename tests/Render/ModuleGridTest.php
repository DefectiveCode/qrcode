<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Matrix;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\ModuleType;
use DefectiveCode\QrCode\Render\Run;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleGrid;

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
