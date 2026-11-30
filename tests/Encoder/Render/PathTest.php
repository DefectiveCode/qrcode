<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Close;
use DefectiveCode\QrCode\Encoder\Render\Curve;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\Quadrant;
use DefectiveCode\QrCode\Encoder\Render\Operation;

class PathTest extends TestCase
{
    public function testItTranslatesEveryPoint(): void
    {
        $this->assertEquals(
            [new Move(2, 3), new Line(5, 3), new Curve(5, 4, 4, 5, 3, 5), new Close],
            $this->shape()->translate(2, 3)->operations(),
        );
    }

    /**
     * @param  array<int, Operation>  $expected
     */
    #[DataProvider('rotations')]
    public function testItRotatesAboutACentre(int $degrees, array $expected): void
    {
        $this->assertEquals($expected, $this->shape()->rotate($degrees, 1, 1)->operations());
    }

    /**
     * @return array<string, array{int, array<int, Operation>}>
     */
    public static function rotations(): array
    {
        return [
            'quarter turn' => [90, [new Move(2, 0), new Line(2, 3), new Curve(1, 3, 0, 2, 0, 1), new Close]],
            'half turn' => [180, [new Move(2, 2), new Line(-1, 2), new Curve(-1, 1, 0, 0, 1, 0), new Close]],
            'three quarter turn' => [270, [new Move(0, 2), new Line(0, -1), new Curve(1, -1, 2, 0, 2, 1), new Close]],
        ];
    }

    public function testItAppendsAnotherPath(): void
    {
        $this->assertEquals(
            [new Move(0, 0), new Line(1, 0), new Close, new Move(5, 5), new Close],
            (new Path)->move(0, 0)->line(1, 0)->close()->append((new Path)->move(5, 5)->close())->operations(),
        );
    }

    public function testItDrawsRectanglesInEitherWinding(): void
    {
        $clockwise = (new Path)->rectangle(1, 2, 3, 4);
        $counterClockwise = (new Path)->rectangle(1, 2, 3, 4, clockwise: false);

        $this->assertEquals([new Move(1, 2), new Line(4, 2), new Line(4, 6), new Line(1, 6), new Close], $clockwise->operations());
        $this->assertEquals([new Move(1, 2), new Line(1, 6), new Line(4, 6), new Line(4, 2), new Close], $counterClockwise->operations());
        $this->assertSame(24.0, $this->area($clockwise));
        $this->assertSame(-24.0, $this->area($counterClockwise));
    }

    public function testItDrawsCirclesAsFourCubicsInEitherWinding(): void
    {
        $handle = 2 * 0.5522847498307936;
        $clockwise = (new Path)->circle(5, 5, 2);
        $counterClockwise = (new Path)->circle(5, 5, 2, clockwise: false);

        $this->assertEquals([
            new Move(7, 5),
            new Curve(7, 5 + $handle, 5 + $handle, 7, 5, 7),
            new Curve(5 - $handle, 7, 3, 5 + $handle, 3, 5),
            new Curve(3, 5 - $handle, 5 - $handle, 3, 5, 3),
            new Curve(5 + $handle, 3, 7, 5 - $handle, 7, 5),
            new Close,
        ], $clockwise->operations());
        $this->assertGreaterThan(0, $this->area($clockwise));
        $this->assertLessThan(0, $this->area($counterClockwise));
    }

    public function testItDrawsARoundedRectangleWithNoRadiiAsARectangle(): void
    {
        $this->assertEquals((new Path)->rectangle(1, 2, 3, 4)->operations(), (new Path)->roundedRectangle(1, 2, 3, 4)->operations());
        $this->assertEquals((new Path)->rectangle(1, 2, 3, 4, clockwise: false)->operations(), (new Path)->roundedRectangle(1, 2, 3, 4, clockwise: false)->operations());
    }

    public function testItRoundsOnlyTheCornersGivenARadius(): void
    {
        $handle = 0.5 * (1 - 0.5522847498307936);
        $clockwise = (new Path)->roundedRectangle(0, 0, 2, 2, topLeft: 0.5, bottomRight: 0.5);
        $counterClockwise = (new Path)->roundedRectangle(0, 0, 2, 2, topLeft: 0.5, bottomRight: 0.5, clockwise: false);

        $this->assertEquals([
            new Move(0, 0.5),
            new Curve(0, $handle, $handle, 0, 0.5, 0),
            new Line(2, 0),
            new Line(2, 1.5),
            new Curve(2, 2 - $handle, 2 - $handle, 2, 1.5, 2),
            new Line(0, 2),
            new Close,
        ], $clockwise->operations());
        $this->assertGreaterThan(0, $this->area($clockwise));
        $this->assertLessThan(0, $this->area($counterClockwise));
        $this->assertTrue(SvgPath::of($counterClockwise)->contains(1.95, 0.05));
        $this->assertFalse(SvgPath::of($counterClockwise)->contains(0.05, 0.05));
        $this->assertFalse(SvgPath::of($counterClockwise)->contains(1.95, 1.95));
    }

    #[DataProvider('fillets')]
    public function testItDrawsAClockwiseFilletIntoEachCorner(Quadrant $quadrant, float $x, float $y): void
    {
        $fillet = (new Path)->fillet(3, 3, $quadrant, 0.5);

        $this->assertGreaterThan(0, $this->area($fillet));
        $this->assertTrue(SvgPath::of($fillet)->contains($x, $y));
        $this->assertFalse(SvgPath::of($fillet)->contains(3.5, 3.5));
        $this->assertFalse(SvgPath::of($fillet)->contains(7 - $x, 7 - $y));
    }

    /**
     * @return array<string, array{Quadrant, float, float}>
     */
    public static function fillets(): array
    {
        return [
            'top left' => [Quadrant::TopLeft, 3.05, 3.05],
            'top right' => [Quadrant::TopRight, 3.95, 3.05],
            'bottom right' => [Quadrant::BottomRight, 3.95, 3.95],
            'bottom left' => [Quadrant::BottomLeft, 3.05, 3.95],
        ];
    }

    public function testItDrawsAPolygonThroughItsPoints(): void
    {
        $diamond = (new Path)->polygon([[1, 0], [2, 1], [1, 2], [0, 1]]);

        $this->assertEquals([new Move(1, 0), new Line(2, 1), new Line(1, 2), new Line(0, 1), new Close], $diamond->operations());
        $this->assertSame(4.0, $this->area($diamond));
    }

    public function testItGroupsEachOutlineWithTheHolesThatFollowIt(): void
    {
        $ring = (new Path)->rectangle(0, 0, 4, 4)->rectangle(1, 1, 1, 1, false)->rectangle(2, 2, 1, 1, false);
        $square = (new Path)->rectangle(5, 0, 2, 2);

        $this->assertEquals([$ring, $square], $ring->append($square)->shapes()->all());
    }

    public function testItMeasuresTheSignedAreaAndBoundsOfItsPoints(): void
    {
        $this->assertSame([24.0, -24.0], [(new Path)->rectangle(1, 2, 3, 4)->area(), (new Path)->rectangle(1, 2, 3, 4, false)->area()]);
        $this->assertSame([3.0, 3.0, 7.0, 7.0], (new Path)->circle(5, 5, 2)->bounds());
    }

    /**
     * @param  array{int, int, int, int}  $expected
     */
    #[DataProvider('devices')]
    public function testItScalesItsBoundsOutwardToDevicePixelsWithinALimit(Path $path, int $scale, int $limit, array $expected): void
    {
        $this->assertSame($expected, $path->device($scale, $limit));
    }

    /**
     * @return array<string, array{Path, int, int, array{int, int, int, int}}>
     */
    public static function devices(): array
    {
        return [
            'fractional edges' => [(new Path)->rectangle(1.1, 0.3, 2, 2), 2, 100, [2, 0, 7, 5]],
            'whole edges' => [(new Path)->rectangle(1, 2, 3, 4), 5, 100, [5, 10, 20, 30]],
            'clamped to the limit' => [(new Path)->rectangle(-1, -2, 30, 40), 3, 50, [0, 0, 50, 50]],
            'past the limit' => [(new Path)->rectangle(20, 20, 5, 5), 3, 50, [50, 50, 50, 50]],
        ];
    }

    protected function shape(): Path
    {
        return (new Path)->move(0, 0)->line(3, 0)->curve(3, 1, 2, 2, 1, 2)->close();
    }

    protected function area(Path $path): float
    {
        $points = $this->points($path);

        return array_sum($points->map(fn (array $point, int $index) => $point[0] * $points[($index + 1) % $points->count()][1] - $points[($index + 1) % $points->count()][0] * $point[1])->all());
    }

    /**
     * @return Collection<int, array{float, float}>
     */
    protected function points(Path $path): Collection
    {
        return collect($path->operations())
            ->flatMap(fn (Operation $operation) => $operation instanceof Move || $operation instanceof Line || $operation instanceof Curve ? [[$operation->x, $operation->y]] : [])
            ->values();
    }
}
