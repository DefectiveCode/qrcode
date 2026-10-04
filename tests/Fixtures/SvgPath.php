<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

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

    public function crossing(float $y): self
    {
        return new self(array_values(array_filter($this->edges, fn (array $edge) => ($edge[1] <= $y) !== ($edge[3] <= $y))));
    }

    public function contains(float $x, float $y): bool
    {
        return collect($this->crossing($y)->edges)
            ->filter(fn (array $edge) => $x < $edge[0] + ($y - $edge[1]) * ($edge[2] - $edge[0]) / ($edge[3] - $edge[1]))
            ->reduce(fn (int $winding, array $edge) => $winding + ($edge[3] > $edge[1] ? 1 : -1), 0) !== 0;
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
     * @param  list<array{float, float}>  $points
     * @return array{start: array{float, float}, point: array{float, float}, edges: list<array{float, float, float, float}>}
     */
    protected static function to(array $state, array $points): array
    {
        $from = [$state['point'], ...$points];

        return [
            'start' => $state['start'],
            'point' => $points[count($points) - 1],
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
