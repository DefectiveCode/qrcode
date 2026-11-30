<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

class Sampler
{
    public static function grid(BitImage $image, Perspective $transform, int $size): Grid
    {
        return new Grid($size, implode(array_map(fn (int $index) => self::module($image, $transform, $size, $index), range(0, $size * $size - 1))));
    }

    public static function module(BitImage $image, Perspective $transform, int $size, int $index): string
    {
        return $image->at(...$transform->map($index % $size + 0.5, intdiv($index, $size) + 0.5));
    }
}
