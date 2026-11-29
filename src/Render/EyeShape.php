<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

interface EyeShape
{
    public function outer(): Path;

    public function inner(): Path;
}
