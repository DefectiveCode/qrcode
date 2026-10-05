<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\ModuleGrid;
use DefectiveCode\QrCode\Render\Formats\Png;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\ConnectedDotsModule;

class ConnectedDotsModuleTest extends TestCase
{
    public function testItBridgesEachDotToItsDarkEastAndSouthNeighbours(): void
    {
        $path = SvgPath::of((new ConnectedDotsModule)->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertSame(implode("\n", [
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
        ]), Raster::grid(12, fn (int $x, int $y) => $path->contains(9 + ($x + 0.5) / 4, 9 + ($y + 0.5) / 4)));
    }

    public function testItDrawsARingAndABlockOnGd(): void
    {
        $image = Raster::image((new GdBackend)->draw(Raster::modules(new ConnectedDotsModule, '###.##', '#.#.##', '###...'), new Png));

        $this->assertSame(
            implode("\n", ['###.##', '#.#.##', '###...', '......', '......', '......']),
            Raster::grid(6, fn (int $x, int $y) => Raster::isDark($image, (int) ((9 + $x + 0.5) * 300 / 33), (int) ((9 + $y + 0.5) * 300 / 33))),
        );
    }

    /**
     * @param  Closure(): ConnectedDotsModule  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsASizeOrBridgeOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{Closure(): ConnectedDotsModule, string}>
     */
    public static function invalid(): array
    {
        return [
            'a size of NAN' => [fn () => new ConnectedDotsModule(NAN), 'The shape size must be from 0.7 to 1 (NaN).'],
            'a size below the floor' => [fn () => new ConnectedDotsModule(0.69), 'The shape size must be from 0.7 to 1 (0.69).'],
            'a size wider than a module' => [fn () => new ConnectedDotsModule(1.01), 'The shape size must be from 0.7 to 1 (1.01).'],
            'a bridge of NAN' => [fn () => new ConnectedDotsModule(bridge: NAN), 'The shape bridge must be greater than 0 and at most 0.8 (NaN).'],
            'a bridge of 0' => [fn () => new ConnectedDotsModule(bridge: 0), 'The shape bridge must be greater than 0 and at most 0.8 (0).'],
            'a bridge wider than the dot' => [fn () => new ConnectedDotsModule(0.8, 0.81), 'The shape bridge must be greater than 0 and at most 0.8 (0.81).'],
        ];
    }
}
