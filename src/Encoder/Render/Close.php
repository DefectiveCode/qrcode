<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;

readonly class Close implements Operation
{
    public function map(Closure $point): self
    {
        return $this;
    }
}
