<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use GdImage;
use SimpleXMLElement;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Shared\Image\Vips;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

readonly class Logo implements Paint
{
    public const int SIZE = 1024;

    public string $image;

    public function __construct(
        string $image,
        public bool $svg = false,
        public float $scale = 0.2,
        public int $padding = 1,
        public ?string $fallback = null,
    ) {
        self::guard($scale, $padding);

        $this->image = self::normalised($image, $svg);
    }

    public static function fromPath(string $path, float $scale = 0.2, int $padding = 1): self
    {
        return self::fromBytes(Images::read($path), $scale, $padding);
    }

    public static function fromBytes(string $bytes, float $scale = 0.2, int $padding = 1): self
    {
        return new self($bytes, scale: $scale, padding: $padding);
    }

    public static function fromSvg(string $svg, float $scale = 0.2, int $padding = 1, ?string $fallback = null): self
    {
        return new self($svg, true, $scale, $padding, $fallback);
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

        $this->image = self::normalised($data['image'], $data['svg']);
        $this->fallback = $data['fallback'] === null ? null : self::normalised($data['fallback'], false);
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

    public function raster(): GdImage
    {
        return match (true) {
            ! $this->svg => Bitmap::decode($this->image),
            static::vipsLoads() => static::rasterise($this->image),
            $this->fallback !== null => Bitmap::decode($this->fallback),
            default => throw UnsupportedPaint::vips(),
        };
    }

    protected static function guard(float $scale, int $padding): void
    {
        if (! ($scale > 0 && $scale <= 1) || $padding < 0 || $padding > 4) {
            throw InvalidLogo::bounds($scale, $padding);
        }
    }

    protected static function normalised(string $image, bool $svg): string
    {
        return $svg ? self::scalable($image) : Bitmap::png(Bitmap::bounded(Bitmap::decode(Images::png($image, Images::LIMIT)), self::SIZE));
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
        $xml = @simplexml_load_string($svg, options: LIBXML_NONET);

        if ($xml === false) {
            throw InvalidLogo::svg();
        }

        if (dom_import_simplexml($xml)->ownerDocument?->doctype !== null) {
            throw InvalidLogo::declaration();
        }

        return $xml->getName() === 'svg' ? $xml : throw InvalidLogo::svg();
    }

    /**
     * @return array{float, float}
     */
    protected static function size(SimpleXMLElement $xml): array
    {
        $viewBox = preg_split('/[\s,]+/', trim((string) $xml['viewBox'])) ?: [];
        [$width, $height] = count($viewBox) === 4 ? [(float) $viewBox[2], (float) $viewBox[3]] : [(float) $xml['width'], (float) $xml['height']];

        return $width > 0 && $height > 0 ? [$width, $height] : throw InvalidLogo::size();
    }

    protected static function rasterise(string $svg): GdImage
    {
        return Bitmap::decode(Image::thumbnail_buffer($svg, self::SIZE, ['height' => self::SIZE])->writeToBuffer('.png'));
    }

    protected static function vipsLoads(): bool
    {
        return Vips::available();
    }
}
