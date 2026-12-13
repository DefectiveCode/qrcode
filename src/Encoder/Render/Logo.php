<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use GdImage;
use SimpleXMLElement;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\DataTypes\Brand;
use DefectiveCode\QrCode\Shared\Image\Vips;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Shared\Image\Engine;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

readonly class Logo implements Paint
{
    public const int SIZE = 1024;

    protected const string NAMESPACE = 'http://www.w3.org/2000/svg';

    protected const string LENGTH = '/^\s*(\+?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?)(?:px)?\s*$/i';

    public string $image;

    public ?string $fallback;

    public function __construct(
        string $image,
        public bool $svg = false,
        public float $scale = 0.2,
        public int $padding = 1,
        ?string $fallback = null,
    ) {
        self::guard($scale, $padding);

        $this->image = static::normalised($image, $svg);
        $this->fallback = $fallback === null ? null : static::normalised($fallback, false);
    }

    public static function fromPath(string $path, float $scale = 0.2, int $padding = 1): self
    {
        $bytes = Images::read($path);

        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg' ? self::fromSvg($bytes, $scale, $padding) : self::fromBytes($bytes, $scale, $padding);
    }

    public static function fromBytes(string $bytes, float $scale = 0.2, int $padding = 1): self
    {
        return new self($bytes, scale: $scale, padding: $padding);
    }

    public static function fromSvg(string $svg, float $scale = 0.2, int $padding = 1, ?string $fallback = null): self
    {
        return new self($svg, true, $scale, $padding, $fallback);
    }

    public static function fromBrand(Brand $brand, float $scale, int $padding): self
    {
        $logo = self::fromSvg($brand->svg(), $scale, $padding);

        return clone ($logo, ['fallback' => $brand->png()]);
    }

    /**
     * @return array{image: string, svg: bool, scale: float, padding: int, fallback: ?string}
     */
    public function __serialize(): array
    {
        return ['image' => $this->image, 'svg' => $this->svg, 'scale' => $this->scale, 'padding' => $this->padding, 'fallback' => $this->fallback];
    }

    /**
     * @param  array{image: string, svg: bool, scale: float, padding: int, fallback: ?string}  $data
     */
    public function __unserialize(array $data): void
    {
        self::guard($data['scale'], $data['padding']);

        $this->image = static::normalised($data['image'], $data['svg']);
        $this->fallback = $data['fallback'] === null ? null : static::normalised($data['fallback'], false);
        ['svg' => $this->svg, 'scale' => $this->scale, 'padding' => $this->padding] = $data;
    }

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return [];
    }

    public function aspect(): float
    {
        [$width, $height] = $this->svg ? self::size(self::parse($this->image)) : (getimagesizefromstring($this->image) ?: throw InvalidImage::unreadable());

        return $width / $height;
    }

    public function scaled(float $scale): static
    {
        self::guard($scale, $this->padding);

        return clone ($this, ['scale' => $scale]);
    }

    public function png(): string
    {
        return match (true) {
            ! $this->svg => $this->image,
            static::vipsLoads() => static::rasterise($this->image),
            $this->fallback !== null => $this->fallback,
            default => throw UnsupportedPaint::vips(),
        };
    }

    public function raster(): GdImage
    {
        return Bitmap::decode($this->png());
    }

    protected static function guard(float $scale, int $padding): void
    {
        if (! ($scale > 0 && $scale <= 1) || $padding < 0 || $padding > 4) {
            throw InvalidLogo::bounds($scale, $padding);
        }
    }

    protected static function normalised(string $image, bool $svg): string
    {
        if ($svg) {
            return self::scalable($image);
        }

        $png = Images::png($image, Images::LIMIT);

        return static::gdLoaded() ? Bitmap::png(Bitmap::bounded(Bitmap::decode($png), self::SIZE)) : $png;
    }

    protected static function gdLoaded(): bool
    {
        return extension_loaded('gd');
    }

    protected static function scalable(string $svg): string
    {
        $xml = self::parse($svg);
        [$width, $height] = self::size($xml);
        $xml['viewBox'] = (string) $xml['viewBox'] ?: "0 0 {$width} {$height}";
        unset($xml['width'], $xml['height']);
        $root = dom_import_simplexml($xml);

        return (string) $root->ownerDocument?->saveXML($root);
    }

    protected static function parse(string $svg): SimpleXMLElement
    {
        $xml = strlen($svg) <= Engine::BYTES ? @simplexml_load_string($svg, options: LIBXML_NONET | (defined('LIBXML_NO_XXE') ? LIBXML_NO_XXE : 0)) : false;

        if ($xml === false) {
            throw InvalidLogo::svg();
        }

        $root = dom_import_simplexml($xml);

        if ($root->ownerDocument?->doctype !== null) {
            throw InvalidLogo::declaration();
        }

        return $root->localName === 'svg' && $root->namespaceURI === self::NAMESPACE ? $xml : throw InvalidLogo::svg();
    }

    /**
     * @return array{float, float}
     */
    protected static function size(SimpleXMLElement $xml): array
    {
        [$width, $height] = isset($xml['viewBox']) ? self::viewBox((string) $xml['viewBox']) : [self::length((string) $xml['width']), self::length((string) $xml['height'])];

        return is_finite($width) && is_finite($height) && $width > 0 && $height > 0 ? [$width, $height] : throw InvalidLogo::size();
    }

    /**
     * @return array{float, float}
     */
    protected static function viewBox(string $viewBox): array
    {
        $numbers = preg_split('/[\s,]+/', trim($viewBox)) ?: [];

        return count($numbers) === 4 && array_all($numbers, fn (string $number) => is_numeric($number) && is_finite((float) $number))
            ? [(float) $numbers[2], (float) $numbers[3]]
            : throw InvalidLogo::size();
    }

    protected static function length(string $length): float
    {
        return preg_match(self::LENGTH, $length, $matches) === 1 ? (float) $matches[1] : throw InvalidLogo::size();
    }

    protected static function rasterise(string $svg): string
    {
        return Image::thumbnail_buffer($svg, self::SIZE, ['height' => self::SIZE])->writeToBuffer('.png');
    }

    protected static function vipsLoads(): bool
    {
        return Vips::available();
    }
}
