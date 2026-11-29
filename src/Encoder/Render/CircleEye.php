<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class CircleEye extends Eye
{
    public function __construct()
    {
        parent::__construct(new SquareFrame, new CircleBall);
    }
}
