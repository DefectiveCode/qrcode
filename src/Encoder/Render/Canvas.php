<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;
use GdImage;
use Illuminate\Support\Collection;

readonly class Canvas
{
    protected const int MAX_PIXELS = 2048;

    /**
     * @param  int<1, max>  $size
     * @param  int<1, max>  $extent
     * @param  array<int, Layer>  $layers
     * @param  int<0, max>  $margin
     */
    public function __construct(public int $size, public int $extent, public Color $background, public array $layers, public int $margin = 0) {}

    public function opaque(): self
    {
        return new self($this->size, $this->extent, new Color($this->background->red, $this->background->green, $this->background->blue), $this->layers, $this->margin);
    }

    /**
     * @return int<1, max>
     */
    public function supersample(): int
    {
        return max(1, min((int) ceil(2 * $this->size / $this->extent), intdiv(self::MAX_PIXELS, $this->extent)));
    }

    /**
     * @return array{int, int, int}
     */
    public function symbol(int $scale = 1): array
    {
        return [$this->margin * $scale, $this->margin * $scale, ($this->extent - 2 * $this->margin) * $scale];
    }

    /**
     * @return int<1, max>
     */
    public function modules(): int
    {
        return max(1, $this->extent - 2 * $this->margin);
    }

    /**
     * @return Collection<int, Collection<int, Layer>>
     */
    public function paintRuns(): Collection
    {
        return collect($this->layers)
            ->chunkWhile(fn (Layer $layer, int $index, Collection $run) => $run->last()?->paint == $layer->paint);
    }

    /**
     * @return Closure(ImagePaint): GdImage
     */
    public function textureSource(): Closure
    {
        $previous = $texture = null;

        return function (ImagePaint $paint) use (&$previous, &$texture): GdImage {
            if ($paint != $previous) {
                $previous = $paint;
                $texture = null;
            }

            $image = $texture ?? $paint->texture($this->background, $this->modules());
            $texture = imagesx($image) <= ImagePaint::SIZE ? $image : null;

            return $image;
        };
    }

    /**
     * @return Collection<string, ImagePaint>
     */
    public function images(): Collection
    {
        return collect($this->layers)
            ->map(fn (Layer $layer) => $layer->paint)
            ->whereInstanceOf(ImagePaint::class)
            ->keyBy(fn (ImagePaint $paint) => serialize($paint));
    }
}
