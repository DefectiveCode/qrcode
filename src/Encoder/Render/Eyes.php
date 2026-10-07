<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Config;

class Eyes
{
    public const array BUILT_IN = ['square' => Eye::class, 'circle' => CircleEye::class];

    /**
     * @param  class-string<EyeShape>|EyeShape  $shape
     */
    public static function register(string $name, string|EyeShape $shape): void
    {
        Config::use(Config::current()->with(eyes: [...Config::current()->eyes, strtolower($name) => $shape]));
    }

    /**
     * @return class-string<EyeShape>|EyeShape|null
     */
    public static function named(string $name): string|EyeShape|null
    {
        return Config::current()->eyes[strtolower($name)] ?? null;
    }
}
