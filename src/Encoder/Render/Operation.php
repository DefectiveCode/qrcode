<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;

interface Operation
{
    /**
     * @param  Closure(float, float): array{float, float}  $point
     */
    public function map(Closure $point): self;
}
