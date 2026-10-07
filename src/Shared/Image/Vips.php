<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

use Jcupitt\Vips\Image;
use Jcupitt\Vips\Config;
use DefectiveCode\QrCode\Shared\Rescue;
use Jcupitt\Vips\Exception as VipsException;

class Vips
{
    public static function available(): bool
    {
        if (! class_exists(Config::class)) {
            return false;
        }

        return Rescue::from(VipsException::class, fn () => Config::version() !== '' && Image::findLoadBuffer('<svg xmlns="http://www.w3.org/2000/svg"/>') === 'VipsForeignLoadSvgBuffer', false);
    }
}
