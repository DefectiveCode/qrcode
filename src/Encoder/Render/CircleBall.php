<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class CircleBall implements EyeBall
{
    public function path(): Path
    {
        return (new Path)->circle(3.5, 3.5, 1.5);
    }
}
