<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Corner;
use DefectiveCode\QrCode\Tests\TestCase;

class CornerTest extends TestCase
{
    public function testItPlacesEachEyeInItsCorner(): void
    {
        $this->assertSame(
            ['TopLeft' => [0, 0, 0], 'TopRight' => [14, 0, 90], 'BottomLeft' => [0, 14, 270]],
            collect(Corner::cases())->mapWithKeys(fn (Corner $corner) => [$corner->name => $corner->placement(21)])->all(),
        );
    }
}
