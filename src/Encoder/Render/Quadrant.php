<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

enum Quadrant
{
    case TopLeft;
    case TopRight;
    case BottomRight;
    case BottomLeft;

    /**
     * @return array{int, int}
     */
    public function direction(): array
    {
        return match ($this) {
            self::TopLeft => [1, 0],
            self::TopRight => [0, 1],
            self::BottomRight => [-1, 0],
            self::BottomLeft => [0, -1],
        };
    }
}
