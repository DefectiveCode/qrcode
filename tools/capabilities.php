<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Renderers;
use DefectiveCode\QrCode\Render\Formats\Bmp;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;

require __DIR__.'/../vendor/autoload.php';

$installed = collect([new SvgBackend, new EpsBackend, ...Renderers::engines()])->keyBy(fn (Backend $backend) => Str::before(class_basename($backend), 'Backend'));

$backends = ['Svg', 'Eps', 'Vips', 'Imagick', 'Gd'];

$formats = [new Svg, new Png, new Jpeg, new Gif, new WebP, new Avif, new Tiff, new Bmp, new Eps];

$row = fn (string $first, string ...$cells): string => '| '.str_pad($first, 6).' | '.collect($cells)->map(fn (string $cell) => str_pad($cell, 13))->implode(' | ')." |\n";

echo $row('Format', ...$backends);
echo $row(...array_fill(0, count($backends) + 1, '---'));
echo collect($formats)->map(fn (Format $format) => $row($format->name(), ...collect($backends)->map(fn (string $name) => match (true) {
    ! $installed->has($name) => 'not installed',
    $installed[$name]->supports($format) => 'yes',
    default => 'no',
})->all()))->implode('');
