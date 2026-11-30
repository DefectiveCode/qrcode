<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Jcupitt\Vips\Image;
use Jcupitt\Vips\Config;
use DefectiveCode\QrCode\Shared\Rescue;
use Jcupitt\Vips\Exception as VipsException;

class Vips
{
    public static function loaded(): bool
    {
        return class_exists(Config::class) && Rescue::from(VipsException::class, fn () => Config::version() !== '', false);
    }

    public static function available(): bool
    {
        return static::loaded() && Rescue::from(VipsException::class, fn () => Image::findLoadBuffer('<svg xmlns="http://www.w3.org/2000/svg"/>') === 'VipsForeignLoadSvgBuffer', false);
    }
}
