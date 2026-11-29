<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class CircleFrame implements EyeFrame
{
    public function path(): Path
    {
        return (new Path)->circle(3.5, 3.5, 3.5)->circle(3.5, 3.5, 2.5, clockwise: false);
    }
}
