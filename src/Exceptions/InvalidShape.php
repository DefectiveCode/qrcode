<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidShape extends InvalidArgumentException
{
    public static function for(string $parameter, float $value, float $maximum): self
    {
        return new self(sprintf('The shape %s must be greater than 0 and at most %g (%g).', $parameter, $maximum, $value));
    }

    public static function between(string $parameter, float $value, float $minimum, float $maximum): self
    {
        return new self(sprintf('The shape %s must be from %g to %g (%g).', $parameter, $minimum, $maximum, $value));
    }
}
