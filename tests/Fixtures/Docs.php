<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Renderers;

class Docs
{
    public const array FILES = ['docs/en.md', 'README.md', 'UPGRADE.md'];

    /**
     * @return array<string, array{string}>
     */
    public static function blocks(string $language): array
    {
        return collect(self::FILES)
            ->flatMap(fn (string $file) => self::fences($file, $language))
            ->all();
    }

    public static function markdown(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/{$file}");
    }

    public static function directory(): string
    {
        return sys_get_temp_dir().'/qrcode-docs-'.getmypid();
    }

    public static function workspace(): string
    {
        $directory = self::directory();

        collect(["{$directory}/public", "{$directory}/storage"])->each(fn (string $path) => is_dir($path) || mkdir($path, recursive: true));

        collect([
            'logo.png' => Raster::picture('logo'),
            'public/logo.png' => Raster::picture('logo'),
            'photo.png' => Raster::picture('photo'),
            'logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 3 2"><rect width="3" height="2" fill="#0a7"/></svg>',
            'qrcode.png' => self::code('https://defectivecode.com'),
            'codes.png' => self::pair('https://defectivecode.com', 'WIFI:T:WPA;S:Home;P:secret;;'),
        ])->each(fn (string $bytes, string $name) => file_put_contents("{$directory}/{$name}", $bytes));

        return $directory;
    }

    /**
     * @return Collection<string, array{string}>
     */
    protected static function fences(string $file, string $language): Collection
    {
        $markdown = self::markdown($file);
        preg_match_all("/^```{$language}\\n(.*?)\\n```$/ms", $markdown, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return collect($matches)->mapWithKeys(fn (array $match) => [
            $file.':'.(substr_count($markdown, "\n", 0, $match[0][1]) + 1) => [$match[1][0]],
        ]);
    }

    protected static function code(string $text): string
    {
        return Renderers::for('png')->render(Encoders::make()->encode($text, new EncodeOptions), new Style(size: 400));
    }

    protected static function pair(string $left, string $right): string
    {
        $image = imagecreatetruecolor(840, 400);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        imagecopy($image, Raster::image(self::code($left)), 0, 0, 0, 0, 400, 400);
        imagecopy($image, Raster::image(self::code($right)), 440, 0, 0, 0, 400, 400);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
