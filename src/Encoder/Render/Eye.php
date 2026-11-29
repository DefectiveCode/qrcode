<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Eye implements EyeShape
{
    public function __construct(public EyeFrame $frame = new SquareFrame, public EyeBall $ball = new SquareBall) {}

    public function outer(): Path
    {
        return $this->frame->path();
    }

    public function inner(): Path
    {
        return $this->ball->path();
    }
}
