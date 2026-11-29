<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;

class BarsModuleTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testItJoinsEachRunIntoOneBar(BarsModule $shape, string $expected): void
    {
        $path = SvgPath::of($shape->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertSame($expected, Raster::grid(12, fn (int $x, int $y) => $path->contains(9 + ($x + 0.5) / 4, 9 + ($y + 0.5) / 4)));
    }

    /**
     * @param  array{float, float}  $end
     * @param  array{float, float}  $side
     */
    #[DataProvider('edges')]
    public function testItSpansTheWholeRunAndInsetsOnlyAcrossIt(BarsModule $shape, array $end, array $side): void
    {
        $path = SvgPath::of($shape->path(ModuleGrid::withoutFinders(Raster::pattern('#'))));

        $this->assertTrue($path->contains(...$end));
        $this->assertFalse($path->contains(...$side));
    }

    #[DataProvider('directions')]
    public function testItDrawsARingAndABlockOnGd(BarsModule $shape): void
    {
        $image = Raster::image((new GdBackend)->draw(Raster::modules($shape, '###.##', '#.#.##', '###...'), new Png));

        $this->assertSame(
            implode("\n", ['###.##', '#.#.##', '###...', '......', '......', '......']),
            Raster::grid(6, fn (int $x, int $y) => Raster::isDark($image, (int) ((9 + $x + 0.5) * 300 / 33), (int) ((9 + $y + 0.5) * 300 / 33))),
        );
    }

    /**
     * @param  Closure(): BarsModule  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsAWidthOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{BarsModule, string}>
     */
    public static function patterns(): array
    {
        return [
            'horizontal' => [new BarsModule, implode("\n", [
                '.######.....',
                '########....',
                '########....',
                '.######.....',
                '.##......##.',
                '####....####',
                '####....####',
                '.##......##.',
                '.........##.',
                '........####',
                '........####',
                '.........##.',
            ])],
            'vertical' => [new BarsModule(Direction::Vertical), implode("\n", [
                '.##..##.....',
                '########....',
                '########....',
                '####.##.....',
                '####.....##.',
                '####....####',
                '####....####',
                '.##.....####',
                '........####',
                '........####',
                '........####',
                '.........##.',
            ])],
        ];
    }

    /**
     * @return array<string, array{BarsModule, array{float, float}, array{float, float}}>
     */
    public static function edges(): array
    {
        return [
            'horizontal' => [new BarsModule, [9.02, 9.5], [9.5, 9.02]],
            'vertical' => [new BarsModule(Direction::Vertical), [9.5, 9.02], [9.02, 9.5]],
        ];
    }

    /**
     * @return array<string, array{BarsModule}>
     */
    public static function directions(): array
    {
        return [
            'horizontal' => [new BarsModule],
            'vertical' => [new BarsModule(Direction::Vertical)],
        ];
    }

    /**
     * @return array<string, array{Closure(): BarsModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a width of NAN' => [fn () => new BarsModule(width: NAN), 'The shape width must be from 0.84 to 1 (NaN).'],
            'a width below the floor' => [fn () => new BarsModule(width: 0.83), 'The shape width must be from 0.84 to 1 (0.83).'],
            'a width wider than a module' => [fn () => new BarsModule(width: 1.01), 'The shape width must be from 0.84 to 1 (1.01).'],
        ];
    }
}
