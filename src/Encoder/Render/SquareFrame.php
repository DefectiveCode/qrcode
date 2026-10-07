<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class SquareFrame implements EyeFrame
{
    public function path(): Path
    {
        return (new Path)->rectangle(0, 0, 7, 7)->rectangle(1, 1, 5, 5, clockwise: false);
    }
}
