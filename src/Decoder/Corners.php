<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

readonly class Corners
{
    public function __construct(
        public Point $topLeft,
        public Point $topRight,
        public Point $bottomRight,
        public Point $bottomLeft,
    ) {}

    public function overlaps(self $other): bool
    {
        return $this->contains($other->centre()) || $other->contains($this->centre());
    }

    /**
     * @return array{float, float}
     */
    protected function centre(): array
    {
        $points = $this->points();

        return [array_sum(array_column($points, 'x')) / 4, array_sum(array_column($points, 'y')) / 4];
    }

    /**
     * @param  array{float, float}  $point
     */
    protected function contains(array $point): bool
    {
        $points = $this->points();
        $sides = array_map(fn (int $index) => ($points[($index + 1) % 4]->x - $points[$index]->x) * ($point[1] - $points[$index]->y) - ($points[($index + 1) % 4]->y - $points[$index]->y) * ($point[0] - $points[$index]->x), range(0, 3));

        return min($sides) >= 0 || max($sides) <= 0;
    }

    /**
     * @return list<Point>
     */
    protected function points(): array
    {
        return [$this->topLeft, $this->topRight, $this->bottomRight, $this->bottomLeft];
    }
}
