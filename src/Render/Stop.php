<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

readonly class Stop
{
    public function __construct(public float $offset, public Color $color) {}

    /**
     * @param  list<Stop>  $stops
     */
    public static function ascending(array $stops): bool
    {
        $offsets = collect($stops)->map(fn (Stop $stop) => $stop->offset);

        return $offsets->count() >= 2 && $offsets->min() >= 0.0 && $offsets->max() <= 1.0 && $offsets->sort()->values()->all() === $offsets->all();
    }

    /**
     * @param  list<Stop>  $stops
     */
    public static function colorAt(array $stops, float $t): Color
    {
        $before = collect($stops)->last(fn (Stop $stop) => $stop->offset <= $t) ?? $stops[0];
        $after = collect($stops)->first(fn (Stop $stop) => $stop->offset >= $t) ?? $before;
        $ratio = $after->offset > $before->offset ? ($t - $before->offset) / ($after->offset - $before->offset) : 0.0;

        return new Color(
            self::mix($before->color->red, $after->color->red, $ratio),
            self::mix($before->color->green, $after->color->green, $ratio),
            self::mix($before->color->blue, $after->color->blue, $ratio),
            self::mix($before->color->alpha, $after->color->alpha, $ratio),
        );
    }

    protected static function mix(int $from, int $to, float $ratio): int
    {
        return (int) round($from + ($to - $from) * $ratio);
    }
}
