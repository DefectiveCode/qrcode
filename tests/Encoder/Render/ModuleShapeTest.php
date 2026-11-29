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
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\ClassyModule;
use DefectiveCode\QrCode\Encoder\Render\DiamondModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;

class ModuleShapeTest extends TestCase
{
    #[DataProvider('versions')]
    public function testItCoversEveryDarkModuleCentreAndNoLightOne(ModuleShape $shape, int $version): void
    {
        $grid = ModuleGrid::withoutFinders((new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version)));

        $this->assertSame(Raster::grid($grid->size, $grid->isDark(...)), $this->centres($grid, $shape->path($grid)));
    }

    #[DataProvider('patterns')]
    public function testItShapesModulesFromTheirNeighbours(ModuleShape $shape, string $expected): void
    {
        $path = SvgPath::of($shape->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertSame($expected, Raster::grid(12, fn (int $x, int $y) => $path->contains(9 + ($x + 0.5) / 4, 9 + ($y + 0.5) / 4)));
    }

    /**
     * @param  Closure(): ModuleShape  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsAParameterOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{ModuleShape, int}>
     */
    public static function versions(): array
    {
        return collect(Raster::shapes())
            ->flatMap(fn (array $shape, string $name) => collect([1, 7, 40])->mapWithKeys(fn (int $version) => ["{$name}, v{$version}" => [...$shape, $version]]))
            ->all();
    }

    /**
     * @return array<string, array{ModuleShape, string}>
     */
    public static function patterns(): array
    {
        return [
            'dots' => [new DotModule, implode("\n", [
                '.##..##.....',
                '########....',
                '########....',
                '.##..##.....',
                '.##......##.',
                '####....####',
                '####....####',
                '.##......##.',
                '.........##.',
                '........####',
                '........####',
                '.........##.',
            ])],
            'rounded' => [new RoundedModule, implode("\n", [
                '.######.....',
                '########....',
                '########....',
                '#######.....',
                '#####....##.',
                '####....####',
                '####....####',
                '.##.....####',
                '........####',
                '........####',
                '........####',
                '.........##.',
            ])],
            'diamonds' => [new DiamondModule, implode("\n", [
                '............',
                '.##..##.....',
                '.##..##.....',
                '............',
                '............',
                '.##......##.',
                '.##......##.',
                '............',
                '............',
                '.........##.',
                '.........##.',
                '............',
            ])],
            'classy' => [new ClassyModule, implode("\n", [
                '.#######....',
                '########....',
                '########....',
                '#######.....',
                '#####....###',
                '####....####',
                '####....####',
                '###.....####',
                '........####',
                '........####',
                '........####',
                '........###.',
            ])],
        ];
    }

    /**
     * @return array<string, array{Closure(): ModuleShape, string}>
     */
    public static function invalid(): array
    {
        return [
            'a dot of size 0' => [fn () => new DotModule(0), 'The shape size must be greater than 0 and at most 1 (0).'],
            'a dot wider than a module' => [fn () => new DotModule(1.01), 'The shape size must be greater than 0 and at most 1 (1.01).'],
            'a dot of size NAN' => [fn () => new DotModule(NAN), 'The shape size must be greater than 0 and at most 1 (NaN).'],
            'a diamond of size 0' => [fn () => new DiamondModule(0), 'The shape size must be greater than 0 and at most 1 (0).'],
            'a diamond wider than a module' => [fn () => new DiamondModule(1.5), 'The shape size must be greater than 0 and at most 1 (1.5).'],
            'a diamond of size NAN' => [fn () => new DiamondModule(NAN), 'The shape size must be greater than 0 and at most 1 (NaN).'],
            'a rounded radius of 0' => [fn () => new RoundedModule(0), 'The shape radius must be greater than 0 and at most 0.5 (0).'],
            'a rounded radius over half a module' => [fn () => new RoundedModule(0.6), 'The shape radius must be greater than 0 and at most 0.5 (0.6).'],
            'a rounded radius of NAN' => [fn () => new RoundedModule(NAN), 'The shape radius must be greater than 0 and at most 0.5 (NaN).'],
            'a classy radius below 0' => [fn () => new ClassyModule(-0.1), 'The shape radius must be greater than 0 and at most 0.5 (-0.1).'],
            'a classy radius over half a module' => [fn () => new ClassyModule(0.51), 'The shape radius must be greater than 0 and at most 0.5 (0.51).'],
            'a classy radius of NAN' => [fn () => new ClassyModule(NAN), 'The shape radius must be greater than 0 and at most 0.5 (NaN).'],
        ];
    }

    protected function centres(ModuleGrid $grid, Path $path): string
    {
        $pieces = $path->subpaths()
            ->flatMap(fn (Path $piece) => collect($this->cells($piece))->map(fn (string $cell) => [$cell, $piece]))
            ->collect()
            ->mapToGroups(fn (array $entry) => [$entry[0] => $entry[1]]);

        return Raster::grid($grid->size, fn (int $x, int $y) => $pieces->get("{$x} {$y}", collect())->contains(fn (Path $piece) => SvgPath::of($piece)->contains($x + 0.5, $y + 0.5)));
    }

    /**
     * @return array<int, string>
     */
    protected function cells(Path $piece): array
    {
        [$left, $top, $right, $bottom] = $piece->bounds();

        return collect(range((int) floor($left), (int) ceil($right) - 1))
            ->crossJoin(range((int) floor($top), (int) ceil($bottom) - 1))
            ->map(fn (array $cell) => "{$cell[0]} {$cell[1]}")
            ->all();
    }
}
