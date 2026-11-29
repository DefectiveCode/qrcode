<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use Closure;

readonly class Close implements Operation
{
    public function map(Closure $point): self
    {
        return $this;
    }
}
