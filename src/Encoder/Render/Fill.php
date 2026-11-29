<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InsufficientContrast;

readonly class Fill
{
    public function __construct(
        public Paint $foreground = new Color(0, 0, 0),
        public Color $background = new Color(255, 255, 255),
        public EyeFill $eye = new EyeFill,
        public ?EyeFill $topLeft = null,
        public ?EyeFill $topRight = null,
        public ?EyeFill $bottomLeft = null,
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
        return $this->corner($corner)->frame ?? $this->eye->frame ?? $this->foreground;
    }

    public function ballFor(Corner $corner): Paint
    {
        return $this->corner($corner)->ball ?? $this->eye->ball ?? $this->foreground;
    }

    protected function corner(Corner $corner): ?EyeFill
    {
        return match ($corner) {
            Corner::TopLeft => $this->topLeft,
            Corner::TopRight => $this->topRight,
            Corner::BottomLeft => $this->bottomLeft,
        };
    }

    protected function contrast(Color $color): float
    {
        return Color::ratio($this->luminance($this->background), $this->luminance($color));
    }

    protected function luminance(Color $color): float
    {
        $opacity = $color->alpha / 255;
        $channel = fn (int $value, int $under): float => $value * $opacity + $under * (1 - $opacity);

        return Color::luminance($channel($color->red, $this->background->red), $channel($color->green, $this->background->green), $channel($color->blue, $this->background->blue));
    }
}
