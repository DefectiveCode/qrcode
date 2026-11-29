<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

class SquareEye implements EyeShape
{
    public function outer(): Path
    {
        return (new Path)->rectangle(0, 0, 7, 7)->rectangle(1, 1, 5, 5, clockwise: false);
    }

    public function inner(): Path
    {
        return (new Path)->rectangle(2, 2, 3, 3);
    }
}
