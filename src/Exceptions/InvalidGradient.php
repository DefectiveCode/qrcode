<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;

class InvalidGradient extends InvalidArgumentException
{
    public static function for(LinearGradient|RadialGradient $gradient): self
    {
        return new self(sprintf(
            'A gradient needs at least 2 stops with offsets from 0 to 1 in ascending order (%s).',
            collect($gradient->stops)->map(fn (Stop $stop) => $stop->offset)->implode(', '),
        ));
    }
}
