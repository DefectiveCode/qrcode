<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\FunctionMap;
use PHPUnit\Framework\Attributes\DataProvider;

class FunctionMapTest extends TestCase
{
    /**
     * @param  int<1, 40>  $version
     * @param  array<string, int>  $expected
     */
    #[DataProvider('counts')]
    public function testItCountsModulesPerType(int $version, array $expected): void
    {
        $map = FunctionMap::for($version);

        $counts = collect(range(0, $map->size * $map->size - 1))
            ->countBy(fn (int $index) => $map->type($index % $map->size, intdiv($index, $map->size))->name)
            ->all();

        $this->assertEquals($expected, $counts);
    }

    /**
     * @return array<string, array{int, array<string, int>}>
     */
    public static function counts(): array
    {
        return [
            'version 1' => [1, ['Finder' => 147, 'Separator' => 45, 'DarkModule' => 1, 'Format' => 30, 'Timing' => 10, 'Data' => 208]],
            'version 2' => [2, ['Finder' => 147, 'Separator' => 45, 'DarkModule' => 1, 'Format' => 30, 'Alignment' => 25, 'Timing' => 18, 'Data' => 359]],
            'version 7' => [7, ['Finder' => 147, 'Separator' => 45, 'DarkModule' => 1, 'Format' => 30, 'Version' => 36, 'Alignment' => 150, 'Timing' => 48, 'Data' => 1568]],
            'version 40' => [40, ['Finder' => 147, 'Separator' => 45, 'DarkModule' => 1, 'Format' => 30, 'Version' => 36, 'Alignment' => 1150, 'Timing' => 272, 'Data' => 29648]],
        ];
    }

    /**
     * @param  int<1, 40>  $version
     */
    #[DataProvider('versions')]
    public function testItPlacesTheDarkModule(int $version): void
    {
        $this->assertSame(ModuleType::DarkModule, FunctionMap::for($version)->type(8, $version * 4 + 9));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return [
            'version 1' => [1],
            'version 7' => [7],
            'version 40' => [40],
        ];
    }

    public function testItLetsAlignmentOverrideTiming(): void
    {
        $map = FunctionMap::for(7);

        $this->assertSame(ModuleType::Alignment, $map->type(6, 22));
        $this->assertSame(ModuleType::Alignment, $map->type(22, 6));
        $this->assertSame(ModuleType::Timing, $map->type(6, 8));
        $this->assertSame(ModuleType::Timing, $map->type(6, 19));
    }

    public function testItPlacesVersionBlocksBesideTheFinders(): void
    {
        $map = FunctionMap::for(7);

        $this->assertSame(ModuleType::Version, $map->type(34, 0));
        $this->assertSame(ModuleType::Version, $map->type(5, 36));
        $this->assertSame(ModuleType::Separator, $map->type(37, 0));
    }

    public function testItMemoizesEachVersion(): void
    {
        $this->assertSame(FunctionMap::for(7), FunctionMap::for(7));
    }
}
