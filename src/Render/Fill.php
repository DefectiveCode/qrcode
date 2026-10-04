<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Exceptions\InsufficientContrast;

readonly class Fill
{
    /**
     * @param  array<string, EyeFill>  $corners
     */
    public function __construct(
        public Paint $foreground = new Color(0, 0, 0),
        public Color $background = new Color(255, 255, 255),
        public EyeFill $eye = new EyeFill,
        public array $corners = [],
        bool $checkContrast = true,
    ) {
        if (! $checkContrast) {
            return;
        }

        $illegible = collect(Corner::cases())
            ->flatMap(fn (Corner $corner) => [$this->frameFor($corner), $this->ballFor($corner)])
            ->prepend($this->foreground)
            ->flatMap(fn (Paint $paint) => $paint->colors())
            ->first(fn (Color $color) => $this->contrast($color) < 3.0);

        if ($illegible !== null) {
            throw InsufficientContrast::for($illegible, $this->background);
        }
    }

    public function frameFor(Corner $corner): Paint
    {
        return $this->corners[$corner->name]->frame ?? $this->eye->frame ?? $this->foreground;
    }

    public function ballFor(Corner $corner): Paint
    {
        return $this->corners[$corner->name]->ball ?? $this->eye->ball ?? $this->foreground;
    }

    protected function contrast(Color $color): float
    {
        return ($this->luminance($this->background) + 0.05) / ($this->luminance($color) + 0.05);
    }

    protected function luminance(Color $color): float
    {
        $opacity = $color->alpha / 255;
        $channel = fn (int $value, int $under): float => $this->linear(($value * $opacity + $under * (1 - $opacity)) / 255);

        return 0.2126 * $channel($color->red, $this->background->red) + 0.7152 * $channel($color->green, $this->background->green) + 0.0722 * $channel($color->blue, $this->background->blue);
    }

    protected function linear(float $value): float
    {
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }
}
