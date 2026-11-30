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

    public function matches(self $other): bool
    {
        $points = $this->points();
        $others = $other->points();
        $reach = min(array_map(fn (int $index) => self::distance($points[$index], $points[($index + 1) % 4]), range(0, 3))) / 4;

        return array_all(range(0, 3), fn (int $index) => self::distance($points[$index], $others[$index]) <= $reach);
    }

    protected static function distance(Point $from, Point $to): float
    {
        return hypot($from->x - $to->x, $from->y - $to->y);
    }

    /**
     * @return list<Point>
     */
    protected function points(): array
    {
        return [$this->topLeft, $this->topRight, $this->bottomRight, $this->bottomLeft];
    }
}
