<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

abstract readonly class Gradient implements Paint
{
    /**
     * @param  list<Stop>  $stops
     */
    public function __construct(public array $stops, public Space $space = Space::Symbol)
    {
        if (! $this->ascending()) {
            throw InvalidGradient::for($this);
        }
    }

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return array_map(fn (Stop $stop) => $stop->color, $this->stops);
    }

    public function colorAt(float $t): Color
    {
        $before = collect($this->stops)->last(fn (Stop $stop) => $stop->offset <= $t) ?? $this->stops[0];
        $after = collect($this->stops)->first(fn (Stop $stop) => $stop->offset >= $t) ?? $before;
        $ratio = $after->offset > $before->offset ? ($t - $before->offset) / ($after->offset - $before->offset) : 0.0;

        return new Color(
            $this->mix($before->color->red, $after->color->red, $ratio),
            $this->mix($before->color->green, $after->color->green, $ratio),
            $this->mix($before->color->blue, $after->color->blue, $ratio),
            $this->mix($before->color->alpha, $after->color->alpha, $ratio),
        );
    }

    protected function ascending(): bool
    {
        $offsets = collect($this->stops)->map(fn (Stop $stop) => $stop->offset);

        return $offsets->count() >= 2 && $offsets->min() >= 0.0 && $offsets->max() <= 1.0 && $offsets->sort()->values()->all() === $offsets->all();
    }

    protected function mix(int $from, int $to, float $ratio): int
    {
        return (int) round($from + ($to - $from) * $ratio);
    }
}
