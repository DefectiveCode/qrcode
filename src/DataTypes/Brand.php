<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Shared\Image\Bitmap;

enum Brand: string
{
    case SwissCross = 'swiss-cross';

    public function svg(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/resources/logos/{$this->value}.svg");
    }

    public static function file(string $path): Logo
    {
        return str_ends_with(strtolower($path), '.svg') ? Logo::fromSvg(Bitmap::read($path)) : Logo::fromPath($path);
    }
}
