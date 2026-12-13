<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

trait Boxes
{
    /**
     * @param  array{float, float, float, float}  $first
     * @param  array{float, float, float, float}  $second
     */
    protected function overlaps(array $first, array $second): bool
    {
        return $first[0] < $second[2] && $second[0] < $first[2] && $first[1] < $second[3] && $second[1] < $first[3];
    }
}
