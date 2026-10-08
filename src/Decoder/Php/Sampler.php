<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

class Sampler
{
    public static function grid(BitImage $image, Perspective $transform, int $size): Grid
    {
        return new Grid($size, implode(array_map(fn (int $index) => $image->at(...$transform->map($index % $size + 0.5, intdiv($index, $size) + 0.5)), range(0, $size * $size - 1))));
    }
}
