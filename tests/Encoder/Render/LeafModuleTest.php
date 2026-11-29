<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;

class LeafModuleTest extends TestCase
{
    public function testItRoundsTheTwoBigCornersWithoutFillets(): void
    {
        $path = SvgPath::of((new LeafModule)->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertSame(implode("\n", [
            '..######....',
            '.#######....',
            '#######.....',
            '######......',
            '####......##',
            '####.....###',
            '###.....####',
            '##......####',
            '........####',
            '........####',
            '........###.',
            '........##..',
        ]), Raster::grid(12, fn (int $x, int $y) => $path->contains(9 + ($x + 0.5) / 4, 9 + ($y + 0.5) / 4)));
    }

    public function testItDrawsARingAndABlockOnGd(): void
    {
        $image = Raster::image((new GdBackend)->draw(Raster::modules(new LeafModule, '###.##', '#.#.##', '###...'), new Png));

        $this->assertSame(
            implode("\n", ['###.##', '#.#.##', '###...', '......', '......', '......']),
            Raster::grid(6, fn (int $x, int $y) => Raster::isDark($image, (int) ((9 + $x + 0.5) * 300 / 33), (int) ((9 + $y + 0.5) * 300 / 33))),
        );
    }

    /**
     * @param  Closure(): LeafModule  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsARadiusOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{Closure(): LeafModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a radius of NAN' => [fn () => new LeafModule(NAN), 'The shape radius must be from 0.5 to 1 (NaN).'],
            'a radius below the floor' => [fn () => new LeafModule(0.49), 'The shape radius must be from 0.5 to 1 (0.49).'],
            'a radius over a module' => [fn () => new LeafModule(1.01), 'The shape radius must be from 0.5 to 1 (1.01).'],
        ];
    }
}
