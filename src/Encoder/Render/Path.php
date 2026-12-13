<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

readonly class Path
{
    protected const float KAPPA = 0.5522847498307936;

    /**
     * @param  array<int, Operation>  $operations
     */
    public function __construct(protected array $operations = []) {}

    /**
     * @return array<int, Operation>
     */
    public function operations(): array
    {
        return $this->operations;
    }

    /**
     * @return LazyCollection<int, Path>
     */
    public function subpaths(): LazyCollection
    {
        return LazyCollection::make($this->operations)
            ->chunkWhile(fn (Operation $operation) => ! $operation instanceof Move)
            ->map(fn (LazyCollection $subpath) => new self($subpath->values()->all()));
    }

    /**
     * @return LazyCollection<int, Path>
     */
    public function shapes(): LazyCollection
    {
        return $this->subpaths()
            ->chunkWhile(fn (Path $subpath) => $subpath->continues())
            ->map(fn (LazyCollection $shape) => new self($shape->flatMap(fn (Path $subpath) => $subpath->operations)->values()->all()));
    }

    /**
     * @param  Closure(Path): array-key  $piece
     */
    public function grouped(Closure $piece): self
    {
        return new self($this->subpaths()
            ->collect()
            ->groupBy($piece)
            ->flatMap(fn (Collection $subpaths) => $subpaths
                ->flatMap(fn (Path $subpath) => $subpath->operations)
                ->values()
                ->map(fn (Operation $operation, int $index) => $index > 0 && $operation instanceof Move ? new Move($operation->x, $operation->y, true) : $operation))
            ->values()
            ->all());
    }

    /**
     * @param  list<array{float, float}>  $points
     */
    public static function shoelace(array $points): float
    {
        return collect($points)->reduce(fn (float $area, array $point, int $index) => $area + $point[0] * $points[($index + 1) % count($points)][1] - $points[($index + 1) % count($points)][0] * $point[1], 0.0);
    }

    public function area(): float
    {
        return self::shoelace($this->points());
    }

    /**
     * @return array{float, float, float, float}
     */
    public function bounds(): array
    {
        return collect($this->operations)->reduce(fn (array $carry, Operation $operation) => $this->extend($carry[0], $carry[1], $operation), [[INF, INF, -INF, -INF], [0.0, 0.0]])[0];
    }

    /**
     * @return array{int, int, int, int}
     */
    public function device(int $scale, int $limit): array
    {
        [$left, $top, $right, $bottom] = $this->bounds();

        return [
            (int) max(0, min($limit, floor($left * $scale))),
            (int) max(0, min($limit, floor($top * $scale))),
            (int) max(0, min($limit, ceil($right * $scale))),
            (int) max(0, min($limit, ceil($bottom * $scale))),
        ];
    }

    /**
     * @return array{int, int, int<1, max>, int<1, max>}
     */
    public function box(int $scale): array
    {
        [$left, $top, $right, $bottom] = array_map(fn (float $value) => (int) round($value * $scale), $this->bounds());

        return [$left, $top, max(1, $right - $left), max(1, $bottom - $top)];
    }

    public function move(float $x, float $y): self
    {
        return new self([...$this->operations, new Move($x, $y)]);
    }

    public function line(float $x, float $y): self
    {
        return new self([...$this->operations, new Line($x, $y)]);
    }

    public function curve(float $x1, float $y1, float $x2, float $y2, float $x, float $y): self
    {
        return new self([...$this->operations, new Curve($x1, $y1, $x2, $y2, $x, $y)]);
    }

    public function close(): self
    {
        return new self([...$this->operations, new Close]);
    }

    public function append(Path $path): self
    {
        return new self([...$this->operations, ...$path->operations]);
    }

    public function translate(float $x, float $y): self
    {
        return $this->map(fn (float $pointX, float $pointY) => [$pointX + $x, $pointY + $y]);
    }

    public function rotate(float $degrees, float $centreX, float $centreY): self
    {
        $cos = round(cos(deg2rad($degrees)), 12);
        $sin = round(sin(deg2rad($degrees)), 12);

        return $this->map(fn (float $x, float $y) => [
            $centreX + ($x - $centreX) * $cos - ($y - $centreY) * $sin,
            $centreY + ($x - $centreX) * $sin + ($y - $centreY) * $cos,
        ]);
    }

    public function rectangle(float $x, float $y, float $width, float $height, bool $clockwise = true): self
    {
        return $clockwise
            ? $this->move($x, $y)->line($x + $width, $y)->line($x + $width, $y + $height)->line($x, $y + $height)->close()
            : $this->move($x, $y)->line($x, $y + $height)->line($x + $width, $y + $height)->line($x + $width, $y)->close();
    }

    public function circle(float $centreX, float $centreY, float $radius, bool $clockwise = true, float $ratio = self::KAPPA): self
    {
        $handle = $radius * $ratio;
        $direction = $clockwise ? 1 : -1;

        return new self([
            ...$this->operations,
            new Move($centreX + $radius, $centreY),
            new Curve($centreX + $radius, $centreY + $direction * $handle, $centreX + $handle, $centreY + $direction * $radius, $centreX, $centreY + $direction * $radius),
            new Curve($centreX - $handle, $centreY + $direction * $radius, $centreX - $radius, $centreY + $direction * $handle, $centreX - $radius, $centreY),
            new Curve($centreX - $radius, $centreY - $direction * $handle, $centreX - $handle, $centreY - $direction * $radius, $centreX, $centreY - $direction * $radius),
            new Curve($centreX + $handle, $centreY - $direction * $radius, $centreX + $radius, $centreY - $direction * $handle, $centreX + $radius, $centreY),
            new Close,
        ]);
    }

    public function roundedRectangle(
        float $x,
        float $y,
        float $width,
        float $height,
        float $topLeft = 0,
        float $topRight = 0,
        float $bottomRight = 0,
        float $bottomLeft = 0,
        bool $clockwise = true,
    ): self {
        $outline = [[$x, $y, $topLeft], [$x + $width, $y, $topRight], [$x + $width, $y + $height, $bottomRight], [$x, $y + $height, $bottomLeft]];
        $corners = $clockwise ? $outline : [$outline[0], $outline[3], $outline[2], $outline[1]];
        $turns = array_map($this->turn(...), [$corners[3], $corners[0], $corners[1], $corners[2]], $corners, [$corners[1], $corners[2], $corners[3], $corners[0]]);

        return new self([
            ...$this->operations,
            new Move(...$turns[0]['start']),
            ...$turns[0]['curve'],
            ...array_merge(...array_map(fn (array $turn) => [new Line(...$turn['start']), ...$turn['curve']], array_slice($turns, 1))),
            new Close,
        ]);
    }

    public function fillet(float $x, float $y, Quadrant $quadrant, float $radius): self
    {
        [$cos, $sin] = $quadrant->direction();
        $cornerX = $x + 0.5 - 0.5 * $cos + 0.5 * $sin;
        $cornerY = $y + 0.5 - 0.5 * $sin - 0.5 * $cos;
        $handle = $radius * (1 - self::KAPPA);

        return new self([
            ...$this->operations,
            new Move($cornerX, $cornerY),
            new Line($cornerX + $radius * $cos, $cornerY + $radius * $sin),
            new Curve($cornerX + $handle * $cos, $cornerY + $handle * $sin, $cornerX - $handle * $sin, $cornerY + $handle * $cos, $cornerX - $radius * $sin, $cornerY + $radius * $cos),
            new Close,
        ]);
    }

    /**
     * @param  non-empty-list<array{float, float}>  $points
     */
    public function polygon(array $points): self
    {
        return new self([...$this->operations, new Move(...$points[0]), ...array_map(fn (array $point) => new Line(...$point), array_slice($points, 1)), new Close]);
    }

    /**
     * @param  non-empty-list<float>  $radii
     */
    public function regular(float $centreX, float $centreY, array $radii): self
    {
        return $this->polygon(array_map(fn (int $point, float $radius) => [
            $centreX + sin(2 * M_PI * $point / count($radii)) * $radius,
            $centreY - cos(2 * M_PI * $point / count($radii)) * $radius,
        ], array_keys($radii), $radii));
    }

    /**
     * @param  array{float, float, float}  $previous
     * @param  array{float, float, float}  $corner
     * @param  array{float, float, float}  $next
     * @return array{start: array{float, float}, curve: list<Curve>}
     */
    protected function turn(array $previous, array $corner, array $next): array
    {
        [$x, $y, $radius] = $corner;
        [$inX, $inY] = [$x <=> $previous[0], $y <=> $previous[1]];
        [$outX, $outY] = [$next[0] <=> $x, $next[1] <=> $y];
        $handle = $radius * (1 - self::KAPPA);

        return [
            'start' => [$x - $radius * $inX, $y - $radius * $inY],
            'curve' => $radius > 0 ? [new Curve($x - $handle * $inX, $y - $handle * $inY, $x + $handle * $outX, $y + $handle * $outY, $x + $radius * $outX, $y + $radius * $outY)] : [],
        ];
    }

    protected function continues(): bool
    {
        $start = $this->operations[0] ?? null;

        return ($start instanceof Move && $start->joins) || $this->area() <= 0;
    }

    /**
     * @param  array{float, float, float, float}  $bounds
     * @param  array{float, float}  $from
     * @return array{array{float, float, float, float}, array{float, float}}
     */
    protected function extend(array $bounds, array $from, Operation $operation): array
    {
        [$xs, $ys] = match (true) {
            $operation instanceof Move, $operation instanceof Line => [[$operation->x], [$operation->y]],
            $operation instanceof Curve => [$this->extremes($from[0], $operation->x1, $operation->x2, $operation->x), $this->extremes($from[1], $operation->y1, $operation->y2, $operation->y)],
            default => [[], []],
        };

        if ($xs === []) {
            return [$bounds, $from];
        }

        return [[min($bounds[0], ...$xs), min($bounds[1], ...$ys), max($bounds[2], ...$xs), max($bounds[3], ...$ys)], [$xs[0], $ys[0]]];
    }

    /**
     * @return non-empty-list<float>
     */
    protected function extremes(float $start, float $first, float $second, float $end): array
    {
        $quadratic = -$start + 3 * $first - 3 * $second + $end;
        $linear = 2 * ($start - 2 * $first + $second);
        $constant = $first - $start;
        $discriminant = $linear ** 2 - 4 * $quadratic * $constant;
        $turns = match (true) {
            abs($quadratic) < 1e-9 => abs($linear) < 1e-9 ? [] : [-$constant / $linear],
            $discriminant < 0 => [],
            default => [(-$linear + sqrt($discriminant)) / (2 * $quadratic), (-$linear - sqrt($discriminant)) / (2 * $quadratic)],
        };

        return [$end, ...array_values(array_map(
            fn (float $t) => (1 - $t) ** 3 * $start + 3 * (1 - $t) ** 2 * $t * $first + 3 * (1 - $t) * $t ** 2 * $second + $t ** 3 * $end,
            array_filter($turns, fn (float $t) => $t > 0 && $t < 1),
        ))];
    }

    /**
     * @return list<array{float, float}>
     */
    protected function points(): array
    {
        return array_merge(...array_map(fn (Operation $operation) => match (true) {
            $operation instanceof Move, $operation instanceof Line => [[$operation->x, $operation->y]],
            $operation instanceof Curve => [[$operation->x1, $operation->y1], [$operation->x2, $operation->y2], [$operation->x, $operation->y]],
            default => [],
        }, $this->operations));
    }

    /**
     * @param  Closure(float, float): array{float, float}  $point
     */
    protected function map(Closure $point): self
    {
        return new self(array_map(fn (Operation $operation) => $operation->map($point), $this->operations));
    }
}
