<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use GdImage;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Exceptions\InsufficientContrast;

readonly class ImagePaint implements Paint
{
    public const int SIZE = 256;

    public const int BLOCK = 8;

    public const float FLOOR = 0.75;

    public const int GAP = 90;

    protected const int LIMIT = 2048;

    protected const int BYTES = 16 * 1024 * 1024;

    protected const int TRANSPARENT = 0x7F000000;

    public string $png;

    public function __construct(
        string $image,
        public ImageStyle $style = ImageStyle::Texture,
        public Fit $fit = Fit::Cover,
        public float $contrast = 4.5,
        public bool $tint = false,
        public Tone $tone = Tone::Dark,
        public float $scale = 1.0,
        public float $x = 0.5,
        public float $y = 0.5,
    ) {
        self::guard($contrast, $scale, $x, $y);

        $this->png = self::png(self::placed(self::fitted(self::decode($image), $fit, max(1, (int) round($scale * self::SIZE))), $x, $y));
    }

    public static function fromPath(string $path, ImageStyle $style = ImageStyle::Texture, Fit $fit = Fit::Cover, float $contrast = 4.5, bool $tint = false, float $scale = 1.0, float $x = 0.5, float $y = 0.5): self
    {
        if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path) || filesize($path) > self::BYTES) {
            throw InvalidImage::unreadable();
        }

        return self::fromBytes(file_get_contents($path, length: self::BYTES) ?: throw InvalidImage::unreadable(), $style, $fit, $contrast, $tint, $scale, $x, $y);
    }

    public static function fromBytes(string $bytes, ImageStyle $style = ImageStyle::Texture, Fit $fit = Fit::Cover, float $contrast = 4.5, bool $tint = false, float $scale = 1.0, float $x = 0.5, float $y = 0.5): self
    {
        return new self($bytes, $style, $fit, $contrast, $tint, scale: $scale, x: $x, y: $y);
    }

    public static function png(GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @return array{png: string, style: ImageStyle, fit: Fit, contrast: float, tint: bool, tone: Tone, scale: float, x: float, y: float}
     */
    public function __serialize(): array
    {
        return ['png' => $this->png, 'style' => $this->style, 'fit' => $this->fit, 'contrast' => $this->contrast, 'tint' => $this->tint, 'tone' => $this->tone, 'scale' => $this->scale, 'x' => $this->x, 'y' => $this->y];
    }

    /**
     * @param  array{png: string, style: ImageStyle, fit: Fit, contrast: float, tint: bool, tone: Tone, scale: float, x: float, y: float}  $data
     */
    public function __unserialize(array $data): void
    {
        self::guard($data['contrast'], $data['scale'], $data['x'], $data['y']);

        $texture = self::decode($data['png']);

        if (imagesx($texture) !== self::SIZE || imagesy($texture) !== self::SIZE) {
            throw InvalidImage::unreadable();
        }

        ['png' => $this->png, 'style' => $this->style, 'fit' => $this->fit, 'contrast' => $this->contrast, 'tint' => $this->tint, 'tone' => $this->tone, 'scale' => $this->scale, 'x' => $this->x, 'y' => $this->y] = $data;
    }

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return [Color::black()];
    }

    public function light(): self
    {
        return clone ($this, ['tone' => Tone::Light]);
    }

    /**
     * @param  int<1, max>  $modules
     */
    public function texture(Color $background, int $modules): GdImage
    {
        $image = self::decode($this->png);

        return $this->style === ImageStyle::Mosaic
            ? $this->blocks($this->clamp($this->average($image, $modules), $background), $modules * self::BLOCK)
            : $this->clamp($image, $background);
    }

    protected static function guard(float $contrast, float $scale, float $x, float $y): void
    {
        if (! ($contrast >= 3 && $contrast <= 21)) {
            throw InvalidImage::contrast($contrast);
        }

        if (! ($scale > 0 && $scale <= 1)) {
            throw InvalidImage::scale($scale);
        }

        if (! ($x >= 0 && $x <= 1 && $y >= 0 && $y <= 1)) {
            throw InvalidImage::position($x, $y);
        }
    }

    protected static function decode(string $bytes): GdImage
    {
        $allowed = collect(["\x89PNG\r\n\x1a\n", "\xFF\xD8\xFF", 'GIF87a', 'GIF89a'])->contains(fn (string $magic) => str_starts_with($bytes, $magic))
            || (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP');

        if (! $allowed) {
            throw InvalidImage::format();
        }

        [$width, $height] = getimagesizefromstring($bytes) ?: throw InvalidImage::unreadable();

        if (! ($width >= 1 && $width <= self::LIMIT && $height >= 1 && $height <= self::LIMIT)) {
            throw InvalidImage::size($width, $height, self::LIMIT);
        }

        return @imagecreatefromstring($bytes) ?: throw InvalidImage::unreadable();
    }

    /**
     * @param  int<1, max>  $size
     */
    protected static function fitted(GdImage $image, Fit $fit, int $size): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);
        $containedWidth = (int) round($width * $size / max($width, $height));
        $containedHeight = (int) round($height * $size / max($width, $height));
        $fitted = self::canvas($size);

        [$x, $y, $fittedWidth, $fittedHeight, $sourceX, $sourceY, $sourceWidth, $sourceHeight] = match ($fit) {
            Fit::Cover => [0, 0, $size, $size, intdiv($width - $side, 2), intdiv($height - $side, 2), $side, $side],
            Fit::Contain => [intdiv($size - $containedWidth, 2), intdiv($size - $containedHeight, 2), $containedWidth, $containedHeight, 0, 0, $width, $height],
            Fit::Stretch => [0, 0, $size, $size, 0, 0, $width, $height],
        };

        imagecopyresampled($fitted, $image, $x, $y, $sourceX, $sourceY, $fittedWidth, $fittedHeight, $sourceWidth, $sourceHeight);

        return $fitted;
    }

    protected static function placed(GdImage $image, float $x, float $y): GdImage
    {
        $side = imagesx($image);
        $placed = self::canvas(self::SIZE);

        imagecopy($placed, $image, (int) round($x * self::SIZE - $side / 2), (int) round($y * self::SIZE - $side / 2), 0, 0, $side, $side);

        return $placed;
    }

    /**
     * @param  int<1, max>  $size
     */
    protected static function canvas(int $size): GdImage
    {
        $canvas = imagecreatetruecolor($size, $size);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefilledrectangle($canvas, 0, 0, $size - 1, $size - 1, self::TRANSPARENT);

        return $canvas;
    }

    /**
     * @param  int<1, max>  $modules
     */
    protected function average(GdImage $image, int $modules): GdImage
    {
        $grid = self::canvas($modules);

        imagecopyresampled($grid, $image, 0, 0, 0, 0, $modules, $modules, imagesx($image), imagesy($image));

        return $grid;
    }

    /**
     * @param  int<1, max>  $size
     */
    protected function blocks(GdImage $image, int $size): GdImage
    {
        $blocks = self::canvas($size);

        imagecopyresized($blocks, $image, 0, 0, 0, 0, $size, $size, imagesx($image), imagesy($image));

        return $blocks;
    }

    protected function clamp(GdImage $image, Color $background): GdImage
    {
        [$ceiling, $luma] = $this->bounds($background);
        $size = imagesx($image);
        $clamped = self::canvas($size);

        collect(range(0, $size * $size - 1))->each(function (int $index) use ($image, $clamped, $size, $ceiling, $luma): void {
            $texel = $this->texel($image, $index % $size, intdiv($index, $size));

            imagesetpixel($clamped, $index % $size, intdiv($index, $size), match ($this->tone) {
                Tone::Dark => $this->darkTexel($texel, $ceiling, $luma),
                Tone::Light => $this->lightTexel($texel),
            });
        });

        return $clamped;
    }

    /**
     * @return array{float, float}
     */
    protected function bounds(Color $background): array
    {
        $color = [$background->red, $background->green, $background->blue];

        [$floor, $luma] = $this->tint || $this->style === ImageStyle::Halftone
            ? [min(Color::luminance(...$color), self::FLOOR), min($this->luma($color), $this->gamma(self::FLOOR))]
            : [Color::luminance(...$color), $this->luma($color)];

        if (Color::ratio($floor, 0.0) < $this->contrast) {
            throw InsufficientContrast::for(Color::black(), $background, $this->contrast);
        }

        return [($floor + 0.05) / $this->contrast - 0.05, $luma];
    }

    /**
     * @return array{int, int, int, int}
     */
    protected function texel(GdImage $image, int $x, int $y): array
    {
        $texel = (int) imagecolorat($image, $x, $y);

        return [($texel >> 16) & 0xFF, ($texel >> 8) & 0xFF, $texel & 0xFF, ($texel >> 24) & 0x7F];
    }

    /**
     * @param  array{int, int, int, int}  $texel
     */
    protected function darkTexel(array $texel, float $ceiling, float $luma): int
    {
        $opacity = 1 - $texel[3] / 127;
        [$red, $green, $blue] = array_map(fn (int $channel) => (int) round($channel * $opacity), $this->gap($this->down([$texel[0], $texel[1], $texel[2]], $ceiling), $luma));

        return ($red << 16) | ($green << 8) | $blue;
    }

    /**
     * @param  array{int, int, int, int}  $texel
     */
    protected function lightTexel(array $texel): int
    {
        [$red, $green, $blue] = $this->up([$texel[0], $texel[1], $texel[2]], self::FLOOR);

        return ($texel[3] << 24) | ($red << 16) | ($green << 8) | $blue;
    }

    /**
     * @param  list<int>  $color
     * @return list<int>
     */
    protected function down(array $color, float $ceiling): array
    {
        $luminance = Color::luminance(...$color);

        if ($luminance <= $ceiling) {
            return $color;
        }

        return array_map(fn (int $channel) => (int) floor($this->gamma(Color::linear($channel) * $ceiling / $luminance)), $color);
    }

    /**
     * @param  list<int>  $color
     * @return list<int>
     */
    protected function up(array $color, float $floor): array
    {
        $luminance = Color::luminance(...$color);

        if ($luminance >= $floor) {
            return $color;
        }

        $lift = ($floor - $luminance) / (1 - $luminance);

        return array_map(fn (int $channel) => (int) ceil($this->gamma(Color::linear($channel) + $lift * (1 - Color::linear($channel)))), $color);
    }

    /**
     * @param  list<int>  $color
     * @return list<int>
     */
    protected function gap(array $color, float $luma): array
    {
        $own = $this->luma($color);

        if ($luma - $own >= self::GAP || $own <= 0) {
            return $color;
        }

        return array_map(fn (int $channel) => (int) floor($channel * max(0, $luma - self::GAP) / $own), $color);
    }

    /**
     * @param  list<int>  $color
     */
    protected function luma(array $color): float
    {
        return 0.299 * $color[0] + 0.587 * $color[1] + 0.114 * $color[2];
    }

    protected function gamma(float $linear): float
    {
        $value = max(0.0, min(1.0, $linear));

        return 255 * ($value <= 0.0031308 ? $value * 12.92 : 1.055 * $value ** (1 / 2.4) - 0.055);
    }
}
