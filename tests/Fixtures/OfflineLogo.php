<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use DefectiveCode\QrCode\Encoder\Render\Logo;

readonly class OfflineLogo extends Logo
{
    protected static function vipsLoads(): bool
    {
        return false;
    }
}
