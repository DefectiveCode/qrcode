<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Exceptions\InvalidStyle;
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
        $halftoneEye = collect([$eye, $topLeft, $topRight, $bottomLeft])
            ->flatMap(fn (?EyeFill $fill) => [$fill?->frame, $fill?->ball])
            ->contains(fn (?Paint $paint) => $paint instanceof ImagePaint && $paint->style === ImageStyle::Halftone);

        if ($halftoneEye) {
            throw InvalidStyle::halftoneEye();
        }

        if (! $checkContrast) {
            return;
        }

        $illegible = $this->paints()
            ->flatMap(fn (Paint $paint) => $paint->colors())
            ->first(fn (Color $color) => $this->contrast($color) < 3.0);

        if ($illegible !== null) {
            throw InsufficientContrast::for($illegible, $this->background);
        }
    }

    /**
     * @return Collection<int, Paint>
     */
    public function paints(): Collection
    {
        return collect(Corner::cases())
            ->flatMap(fn (Corner $corner) => [$this->frameFor($corner), $this->ballFor($corner)])
            ->prepend($this->foreground);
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
        $flattened = $color->over($this->background);

        return Color::luminance($flattened->red, $flattened->green, $flattened->blue);
    }
}
