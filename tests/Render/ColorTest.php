<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use InvalidArgumentException;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Tests\TestCase;

class ColorTest extends TestCase
{
    public function testItRejectsChannelsOutsideTheByteRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Color(0, 256, 0);
    }
}
