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
use DefectiveCode\QrCode\Encoder\Render\ConnectedDotsModule;

class ConnectedDotsModuleTest extends TestCase
{
    public function testItBridgesEachDotToItsDarkEastAndSouthNeighbours(): void
    {
        $path = SvgPath::of((new ConnectedDotsModule(0.7))->path(ModuleGrid::withoutFinders(Raster::pattern('##.', '#.#', '..#'))));

        $this->assertTrue($path->contains(10.0, 9.5));
        $this->assertTrue($path->contains(9.5, 10.0));
        $this->assertFalse($path->contains(10.5, 10.0));
        $this->assertFalse($path->contains(11.0, 10.5));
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
            'a bridge of NAN' => [fn () => new ConnectedDotsModule(bridge: NAN), 'The shape bridge must be from 0.2 to 0.8 (NaN).'],
            'a bridge below the floor' => [fn () => new ConnectedDotsModule(bridge: 0.19), 'The shape bridge must be from 0.2 to 0.8 (0.19).'],
            'a bridge wider than the dot' => [fn () => new ConnectedDotsModule(0.8, 0.81), 'The shape bridge must be from 0.2 to 0.8 (0.81).'],
        ];
    }
}
