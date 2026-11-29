<?php

declare(strict_types=1);

use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Encoder\Render\Logo;

require __DIR__.'/../vendor/autoload.php';

$written = collect(glob(__DIR__.'/../resources/logos/*.svg') ?: [])
    ->each(fn (string $svg) => file_put_contents(
        substr($svg, 0, -4).'.png',
        Image::thumbnail_buffer(Logo::fromSvg((string) file_get_contents($svg))->image, Logo::SIZE, ['height' => Logo::SIZE])->writeToBuffer('.png'),
    ));

echo collect($written)->map(fn (string $svg) => basename($svg, '.svg').".png\n")->implode('');
