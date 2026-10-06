<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use GdImage;
use SimpleXMLElement;
use Jcupitt\Vips\Image;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

readonly class Logo implements Paint
{
    public const int SIZE = 1024;

    public function __construct(
        public string $image,
        public bool $svg = false,
        public float $scale = 0.2,
        public int $padding = 1,
    ) {
        self::guard($scale, $padding);
    }

    public static function fromPath(string $path, float $scale = 0.2, int $padding = 1): self
    {
        return self::fromBytes(Bitmap::read($path), $scale, $padding);
    }

    public static function fromBytes(string $bytes, float $scale = 0.2, int $padding = 1): self
    {
        return new self(Bitmap::png(Bitmap::bounded(Bitmap::decode($bytes), self::SIZE)), scale: $scale, padding: $padding);
    }

    public static function fromSvg(string $svg, float $scale = 0.2, int $padding = 1): self
    {
        return new self(self::scalable($svg), true, $scale, $padding);
    }

    /**
     * @return array{image: string, svg: bool, scale: float, padding: int}
     */
    public function __serialize(): array
    {
        return ['image' => $this->image, 'svg' => $this->svg, 'scale' => $this->scale, 'padding' => $this->padding];
    }

    /**
     * @param  array{image: string, svg: bool, scale: float, padding: int}  $data
     */
    public function __unserialize(array $data): void
    {
        self::guard($data['scale'], $data['padding']);
        self::stored($data['image'], $data['svg']);

        ['image' => $this->image, 'svg' => $this->svg, 'scale' => $this->scale, 'padding' => $this->padding] = $data;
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
        [$width, $height] = $this->svg ? self::box($this->image) : (getimagesizefromstring($this->image) ?: throw InvalidImage::unreadable());

        return $width / $height;
    }

    public function raster(): GdImage
    {
        return $this->svg ? static::rasterise($this->image) : Bitmap::decode($this->image);
    }

    protected static function guard(float $scale, int $padding): void
    {
        if (! ($scale > 0 && $scale <= 1) || $padding < 0 || $padding > 4) {
            throw InvalidLogo::bounds($scale, $padding);
        }
    }

    protected static function stored(string $image, bool $svg): void
    {
        if ($svg) {
            self::box($image);

            return;
        }

        $raster = Bitmap::decode($image);

        if (max(imagesx($raster), imagesy($raster)) > self::SIZE) {
            throw InvalidImage::unreadable();
        }
    }

    protected static function scalable(string $svg): string
    {
        [$width, $height] = self::box($svg);
        $xml = new SimpleXMLElement($svg, LIBXML_NONET);

        if (isset($xml['viewBox'])) {
            return $svg;
        }

        $xml->addAttribute('viewBox', "0 0 {$width} {$height}");

        return (string) $xml->asXML();
    }

    /**
     * @return array{float, float}
     */
    protected static function box(string $svg): array
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg) === 1) {
            throw InvalidLogo::declaration();
        }

        $xml = @simplexml_load_string($svg, options: LIBXML_NONET);

        if ($xml === false || $xml->getName() !== 'svg') {
            throw InvalidLogo::svg();
        }

        $viewBox = preg_split('/[\s,]+/', trim((string) $xml['viewBox'])) ?: [];
        [$width, $height] = count($viewBox) === 4 ? [(float) $viewBox[2], (float) $viewBox[3]] : [(float) $xml['width'], (float) $xml['height']];

        return $width > 0 && $height > 0 ? [$width, $height] : throw InvalidLogo::size();
    }

    protected static function rasterise(string $svg): GdImage
    {
        if (! static::vipsLoads()) {
            throw UnsupportedPaint::vips();
        }

        return Bitmap::decode(Image::thumbnail_buffer($svg, self::SIZE, ['height' => self::SIZE])->writeToBuffer('.png'));
    }

    protected static function vipsLoads(): bool
    {
        return Renderers::vipsLoads();
    }
}
