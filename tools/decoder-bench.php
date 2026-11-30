<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Decoder\DecodedCode;

require __DIR__.'/../vendor/autoload.php';

$cache = __DIR__.'/../.cache/boofcv';
$archive = $cache.'/qrcodes_v3.zip';
$root = $cache.'/qrcodes/detection';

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
$started = hrtime(true);

$categories = collect(glob($root.'/*', GLOB_ONLYDIR) ?: [])->mapWithKeys(fn (string $directory) => [basename($directory) => collect(glob($directory.'/*') ?: [])
    ->filter(fn (string $image) => preg_match('/\.(jpg|png)$/', $image) === 1 && is_file(substr($image, 0, -4).'.txt'))
    ->map(function (string $image) use ($decoder, $polygons, $centroid): array {
        $labelled = $polygons((string) file_get_contents(substr($image, 0, -4).'.txt'));
        $centroids = $decoder->readAll((string) file_get_contents($image))->map($centroid);

        return ['codes' => $labelled->count(), 'read' => $labelled->filter(fn (array $polygon) => $centroids->contains(fn (array $point) => inside($point, $polygon)))->count()];
    })]);

$seconds = (hrtime(true) - $started) / 1e9;
$row = fn (string $name, int $codes, int $read): string => sprintf("| %-14s | %5d | %5d | %5.1f%% |\n", $name, $codes, $read, $codes === 0 ? 0 : 100 * $read / $codes);
$sums = $categories->map(fn (Collection $images) => [(int) $images->sum(fn (array $image) => $image['codes']), (int) $images->sum(fn (array $image) => $image['read'])]);

echo "| category | codes | read | rate |\n| --- | --- | --- | --- |\n";
echo $sums->map(fn (array $sum, string $name) => $row($name, ...$sum))->implode('');
echo $row('total', (int) $sums->sum(fn (array $sum) => $sum[0]), (int) $sums->sum(fn (array $sum) => $sum[1]));
printf("\n%d images in %.1f s\n", $categories->flatten(1)->count(), $seconds);
