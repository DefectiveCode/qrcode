<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\ClassyRoundedModule;

class ClassyRoundedModuleTest extends TestCase
{
    public function testItSoftensTheSharpClassyCorners(): void
    {
        $path = SvgPath::of((new ClassyRoundedModule(soft: 0.5))->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertSame(implode("\n", [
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
        ]), Raster::grid(12, fn (int $x, int $y) => $path->contains(9 + ($x + 0.5) / 4, 9 + ($y + 0.5) / 4)));
    }

    public function testItDrawsARingAndABlockOnGd(): void
    {
        $image = Raster::image((new GdBackend)->draw(Raster::modules(new ClassyRoundedModule, '###.##', '#.#.##', '###...'), new Png));

        $this->assertSame(
            implode("\n", ['###.##', '#.#.##', '###...', '......', '......', '......']),
            Raster::grid(6, fn (int $x, int $y) => Raster::isDark($image, (int) ((9 + $x + 0.5) * 300 / 33), (int) ((9 + $y + 0.5) * 300 / 33))),
        );
    }

    /**
     * @param  Closure(): ClassyRoundedModule  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsASoftnessOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{Closure(): ClassyRoundedModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a softness of NAN' => [fn () => new ClassyRoundedModule(soft: NAN), 'The shape soft must be from 0 to 0.5 (NaN).'],
            'a softness below 0' => [fn () => new ClassyRoundedModule(soft: -0.01), 'The shape soft must be from 0 to 0.5 (-0.01).'],
            'a softness over half a module' => [fn () => new ClassyRoundedModule(soft: 0.51), 'The shape soft must be from 0 to 0.5 (0.51).'],
        ];
    }
}
