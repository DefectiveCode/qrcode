<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Shared\Mode;

class InvalidData extends InvalidArgumentException
{
    public static function for(Mode $mode): self
    {
        return new self(sprintf('The data cannot be encoded in %s mode.', $mode->name));
    }
}
