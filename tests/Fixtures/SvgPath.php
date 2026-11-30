<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Curve;
use DefectiveCode\QrCode\Encoder\Render\Operation;

readonly class SvgPath
{
    protected const int SEGMENTS = 16;

    /**
     * @param  list<array{float, float, float, float}>  $edges
     */
    protected function __construct(protected array $edges) {}

    /**
     * @return list<self>
     */
    public static function all(string $svg): array
    {
        preg_match_all('/ d="([^"]+)"/', $svg, $matches);

        return array_map(fn (string $commands) => self::parse($commands), $matches[1]);
    }

    public static function parse(string $commands): self
    {
        preg_match_all('/([MLCZ])([^MLCZ]*)/', $commands, $matches, PREG_SET_ORDER);

        return new self(collect($matches)->reduce(
            fn (array $state, array $match) => self::step($state, $match[1], array_map(floatval(...), preg_split('/\s+/', trim($match[2]), -1, PREG_SPLIT_NO_EMPTY) ?: [])),
            ['start' => [0.0, 0.0], 'point' => [0.0, 0.0], 'edges' => []],
        )['edges']);
    }

    public static function of(Path $path): self
    {
        return self::parse(collect($path->operations())->map(fn (Operation $operation) => match (true) {
            $operation instanceof Move => "M{$operation->x} {$operation->y}",
            $operation instanceof Line => "L{$operation->x} {$operation->y}",
            $operation instanceof Curve => "C{$operation->x1} {$operation->y1} {$operation->x2} {$operation->y2} {$operation->x} {$operation->y}",
            default => 'Z',
        })->implode(''));
    }

    /**
     * @param  Collection<int, self>  $paths
     */
    public static function rasterize(Collection $paths, int $margin, int $size, bool $evenOdd = false): string
    {
        return collect(range(0, $size - 1))
            ->map(fn (int $y) => self::row($paths->map(fn (self $path) => $path->crossing($y + $margin + 0.5)), $y + $margin + 0.5, $margin, $size, $evenOdd))
            ->implode("\n");
    }

    public function crossing(float $y): self
    {
        return new self(array_values(array_filter($this->edges, fn (array $edge) => ($edge[1] <= $y) !== ($edge[3] <= $y))));
    }

    public function contains(float $x, float $y, bool $evenOdd = false): bool
    {
        $winding = collect($this->crossing($y)->edges)
            ->filter(fn (array $edge) => $x < $edge[0] + ($y - $edge[1]) * ($edge[2] - $edge[0]) / ($edge[3] - $edge[1]))
            ->reduce(fn (int $winding, array $edge) => $winding + ($edge[3] > $edge[1] ? 1 : -1), 0);

        return $evenOdd ? $winding % 2 !== 0 : $winding !== 0;
    }

    /**
     * @param  Collection<int, self>  $paths
     */
    protected static function row(Collection $paths, float $centreY, int $margin, int $size, bool $evenOdd): string
    {
        return collect(range(0, $size - 1))
            ->map(fn (int $x) => $paths->contains(fn (self $path) => $path->contains($x + $margin + 0.5, $centreY, $evenOdd)) ? '#' : '.')
            ->implode('');
    }

    /**
     * @param  array{start: array{float, float}, point: array{float, float}, edges: list<array{float, float, float, float}>}  $state
     * @param  list<float>  $numbers
     * @return array{start: array{float, float}, point: array{float, float}, edges: list<array{float, float, float, float}>}
     */
    protected static function step(array $state, string $command, array $numbers): array
    {
        return match ($command) {
            'M' => ['start' => [$numbers[0], $numbers[1]], 'point' => [$numbers[0], $numbers[1]], 'edges' => $state['edges']],
            'L' => self::to($state, [[$numbers[0], $numbers[1]]]),
            'C' => self::to($state, array_map(fn (int $step) => self::bezier($state['point'], $numbers, $step / self::SEGMENTS), range(1, self::SEGMENTS))),
            default => self::to($state, [$state['start']]),
        };
    }

    /**
     * @param  array{start: array{float, float}, point: array{float, float}, edges: list<array{float, float, float, float}>}  $state
     * @param  non-empty-list<array{float, float}>  $points
     * @return array{start: array{float, float}, point: array{float, float}, edges: list<array{float, float, float, float}>}
     */
    protected static function to(array $state, array $points): array
    {
        $from = [$state['point'], ...$points];

        return [
            'start' => $state['start'],
            'point' => array_last($points),
            'edges' => [...$state['edges'], ...array_map(fn (array $start, array $end) => [...$start, ...$end], array_slice($from, 0, -1), $points)],
        ];
    }

    /**
     * @param  array{float, float}  $start
     * @param  list<float>  $numbers
     * @return array{float, float}
     */
    protected static function bezier(array $start, array $numbers, float $t): array
    {
        $u = 1 - $t;

        return [
            $u ** 3 * $start[0] + 3 * $u ** 2 * $t * $numbers[0] + 3 * $u * $t ** 2 * $numbers[2] + $t ** 3 * $numbers[4],
            $u ** 3 * $start[1] + 3 * $u ** 2 * $t * $numbers[1] + 3 * $u * $t ** 2 * $numbers[3] + $t ** 3 * $numbers[5],
        ];
    }
}
