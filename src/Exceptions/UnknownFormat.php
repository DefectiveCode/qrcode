<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class UnknownFormat extends InvalidArgumentException
{
    public static function named(string $format): self
    {
        return new self(sprintf('No renderer is registered for the %s format.', $format));
    }
}
