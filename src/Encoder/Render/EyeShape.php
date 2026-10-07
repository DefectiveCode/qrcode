<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

interface EyeShape
{
    public function outer(): Path;

    public function inner(): Path;
}
