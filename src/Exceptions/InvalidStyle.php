<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidStyle extends InvalidArgumentException
{
    public static function for(int $size, int $margin): self
    {
        return new self(sprintf('The style size must be at least 1 and the margin at least 0 (%d, %d).', $size, $margin));
    }
}
