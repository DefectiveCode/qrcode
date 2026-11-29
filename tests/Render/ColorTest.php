<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidColor;

class ColorTest extends TestCase
{
    public function testItRejectsChannelsOutsideTheByteRange(): void
    {
        $this->expectException(InvalidColor::class);

        new Color(0, 256, 0);
    }
}
