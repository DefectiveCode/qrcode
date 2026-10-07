<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

enum Corner
{
    case TopLeft;
    case TopRight;
    case BottomLeft;

    /**
     * @return array{int, int, int}
     */
    public function placement(int $size): array
    {
        return match ($this) {
            self::TopLeft => [0, 0, 0],
            self::TopRight => [$size - 7, 0, 90],
            self::BottomLeft => [0, $size - 7, 270],
        };
    }
}
