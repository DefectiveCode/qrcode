<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

class SquareBall implements EyeBall
{
    public function path(): Path
    {
        return (new Path)->rectangle(2, 2, 3, 3);
    }
}
