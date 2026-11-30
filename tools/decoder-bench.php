<?php

declare(strict_types=1);

use DefectiveCode\QrCode\Config;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

require __DIR__.'/../vendor/autoload.php';

$cache = __DIR__.'/../.cache/boofcv';
$archive = $cache.'/qrcodes_v3.zip';
$root = $cache.'/qrcodes/detection';
$options = getopt('', ['driver:']);
$driver = DecoderDriver::from(is_string($options['driver'] ?? null) ? $options['driver'] : 'native');

if (! is_file($archive)) {
    is_dir($cache) || mkdir($cache, 0777, true);
    copy('https://boofcv.org/notwiki/regression/fiducial/qrcodes_v3.zip', $archive);
}

if (! is_dir($root)) {
    $zip = new ZipArchive;
    $zip->open($archive);
    $zip->extractTo($cache);
    $zip->close();
}

Config::use(Config::current()->with(decoder: $driver));

/**
 * @return Collection<int, list<array{float, float}>>
 */
$polygons = function (string $labels): Collection {
    preg_match_all('/-?\d+(?:\.\d+)?/', (string) preg_replace('/^#.*$/m', '', $labels), $numbers);

    return collect(array_chunk(array_map(floatval(...), $numbers[0]), 8))
        ->filter(fn (array $numbers) => count($numbers) === 8)
        ->map(fn (array $numbers) => array_map(fn (array $pair) => [$pair[0], $pair[1]], array_chunk($numbers, 2)))
        ->values();
};

/**
 * @param  array{float, float}  $point
 * @param  list<array{float, float}>  $polygon
 */
function inside(array $point, array $polygon): bool
{
    return collect(range(0, 3))
        ->filter(fn (int $index) => ($polygon[$index][1] > $point[1]) !== ($polygon[($index + 1) % 4][1] > $point[1])
        && $point[0] < ($polygon[($index + 1) % 4][0] - $polygon[$index][0]) * ($point[1] - $polygon[$index][1]) / ($polygon[($index + 1) % 4][1] - $polygon[$index][1]) + $polygon[$index][0])
        ->count() % 2 === 1;
}

/**
 * @return array{float, float}
 */
$centroid = fn (DecodedCode $code): array => [
    ($code->corners->topLeft->x + $code->corners->topRight->x + $code->corners->bottomRight->x + $code->corners->bottomLeft->x) / 4,
    ($code->corners->topLeft->y + $code->corners->topRight->y + $code->corners->bottomRight->y + $code->corners->bottomLeft->y) / 4,
];

$decoder = Decoders::make();

/**
 * @return array{codes: Collection<int, DecodedCode>, ms: float, mb: float}
 */
$measure = function (string $bytes) use ($decoder): array {
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $started = hrtime(true);
    $codes = Rescue::from(InvalidImage::class, fn () => $decoder->readAll($bytes), collect());

    return ['codes' => $codes, 'ms' => (hrtime(true) - $started) / 1e6, 'mb' => (memory_get_peak_usage() - $before) / 1048576];
};

$resized = function (string $path, int $width, int $height): string {
    $image = new Imagick($path);
    $image->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1, true);
    $image->setImageFormat('JPEG');

    return $image->getImageBlob();
};

$tiled = function (): string {
    $tile = imagecreatetruecolor(8, 8);
    imagefill($tile, 0, 0, 0xFFFFFF);
    imagefilledrectangle($tile, 0, 0, 6, 6, 0x000000);
    imagefilledrectangle($tile, 1, 1, 5, 5, 0xFFFFFF);
    imagefilledrectangle($tile, 2, 2, 4, 4, 0x000000);
    $image = imagecreatetruecolor(2560, 2560);
    imagesettile($image, $tile);
    imagefilledrectangle($image, 0, 0, 2559, 2559, IMG_COLOR_TILED);
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
};

$started = hrtime(true);

$categories = collect(glob($root.'/*', GLOB_ONLYDIR) ?: [])->mapWithKeys(fn (string $directory) => [basename($directory) => collect(glob($directory.'/*') ?: [])
    ->filter(fn (string $image) => preg_match('/\.(jpg|png)$/', $image) === 1 && is_file(substr($image, 0, -4).'.txt'))
    ->map(/** @return array{codes: int, read: int, unmatched: int, ms: float, mb: float} */ function (string $image) use ($measure, $polygons, $centroid): array {
        $labelled = $polygons((string) file_get_contents(substr($image, 0, -4).'.txt'));
        $result = $measure((string) file_get_contents($image));
        $centroids = $result['codes']->map($centroid);

        return [
            'codes' => $labelled->count(),
            'read' => $labelled->filter(fn (array $polygon) => $centroids->contains(fn (array $point) => inside($point, $polygon)))->count(),
            'unmatched' => $centroids->reject(fn (array $point) => $labelled->contains(fn (array $polygon) => inside($point, $polygon)))->count(),
            'ms' => $result['ms'],
            'mb' => $result['mb'],
        ];
    })]);

$seconds = (hrtime(true) - $started) / 1e9;
$row = fn (string $name, int $codes, int $read, int $unmatched, float $ms, float $mb): string => sprintf("| %-14s | %5d | %5d | %5.1f%% | %9d | %8.0f | %7.1f |\n", $name, $codes, $read, $codes === 0 ? 0 : 100 * $read / $codes, $unmatched, $ms, $mb);
$sums = $categories->map(fn (Collection $images) => [
    (int) $images->sum(fn (array $image) => $image['codes']),
    (int) $images->sum(fn (array $image) => $image['read']),
    (int) $images->sum(fn (array $image) => $image['unmatched']),
    (float) $images->avg(fn (array $image) => $image['ms']),
    (float) $images->max(fn (array $image) => $image['mb']),
]);
/** @var Collection<int, array{codes: int, read: int, unmatched: int, ms: float, mb: float}> $images */
$images = $categories->flatten(1);

echo "Driver: {$driver->value}\n\n| category | codes | read | rate | unmatched | ms/image | peak MB |\n| --- | --- | --- | --- | --- | --- | --- |\n";
echo $sums->map(fn (array $sum, string $name) => $row($name, ...$sum))->implode('');
echo $row('total', (int) $sums->sum(fn (array $sum) => $sum[0]), (int) $sums->sum(fn (array $sum) => $sum[1]), (int) $sums->sum(fn (array $sum) => $sum[2]), (float) $images->avg(fn (array $image) => $image['ms']), (float) $images->max(fn (array $image) => $image['mb']));
printf("\n%d images in %.1f s\n", $images->count(), $seconds);

$text = 'https://defectivecode.com/qr';
$budgets = [
    '600 px render, v1–10' => collect(range(1, 10))->map(fn (int $version) => Corpus::render(Corpus::matrix($version < 3 ? 'HELLO' : $text, version: $version), new Style(600))),
    '1024 px photo, one code' => collect(glob($root.'/nominal/*.jpg') ?: [])->take(10)->map(fn (string $path) => $resized($path, 1024, 1024)),
    '12 MP JPEG (4032×3024), one code' => collect(glob($root.'/nominal/*.jpg') ?: [])->take(3)->map(fn (string $path) => $resized($path, 4032, 3024)),
    '`lots` frame, 1024 px' => collect(glob($root.'/lots/*.jpg') ?: [])->take(5)->map(fn (string $path) => $resized($path, 1024, 1024)),
    '2560 px frame tiled with finder patterns' => collect([$tiled()]),
];

echo "\n| budget set | images | read | median ms | max ms | max peak MB |\n| --- | --- | --- | --- | --- | --- |\n";
echo collect($budgets)->map(function (Collection $set, string $name) use ($measure): string {
    $results = $set->map($measure);
    $ms = $results->map(fn (array $result) => $result['ms']);

    return sprintf("| %s | %d | %d | %.0f | %.0f | %.1f |\n", $name, $set->count(), $results->sum(fn (array $result) => $result['codes']->count()), (float) $ms->median(), (float) $ms->max(), (float) $results->map(fn (array $result) => $result['mb'])->max());
})->implode('');
