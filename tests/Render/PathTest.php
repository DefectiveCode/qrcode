<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Close;
use DefectiveCode\QrCode\Render\Curve;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Operation;
use PHPUnit\Framework\Attributes\DataProvider;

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

    protected function shape(): Path
    {
        return (new Path)->move(0, 0)->line(3, 0)->curve(3, 1, 2, 2, 1, 2)->close();
    }

    protected function area(Path $path): float
    {
        $points = $this->points($path);

        return $points->sum(fn (array $point, int $index) => $point[0] * $points[($index + 1) % $points->count()][1] - $points[($index + 1) % $points->count()][0] * $point[1]);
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
