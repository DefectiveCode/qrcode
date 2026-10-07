<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

interface EyeFrame
{
    public function path(): Path;
}
