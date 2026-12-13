<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

readonly class BitImage
{
    public function __construct(public int $width, public int $height, public string $bits, public float $scale = 1.0, public float $scaleY = 1.0) {}

    public function row(int $y): string
    {
        return substr($this->bits, $y * $this->width, $this->width);
    }

    public function at(float $x, float $y): string
    {
        return $x >= 0 && $y >= 0 && $x < $this->width && $y < $this->height ? $this->bits[(int) $y * $this->width + (int) $x] : "\x00";
    }

    public function ray(float $x, float $y, float $dx, float $dy, int $from, int $to): string
    {
        return implode(array_map(fn (int $step) => $this->at($x + $step * $dx, $y + $step * $dy), range($from, $to)));
    }

    public function inverted(): self
    {
        return new self($this->width, $this->height, strtr($this->bits, "\x00\x01", "\x01\x00"), $this->scale, $this->scaleY);
    }
}
