<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use Closure;

readonly class Path
{
    protected const float KAPPA = 0.5522847498307936;

    /**
     * @param  array<int, Operation>  $operations
     */
    public function __construct(protected array $operations = []) {}

    /**
     * @return array<int, Operation>
     */
    public function operations(): array
    {
        return $this->operations;
    }

    public function move(float $x, float $y): self
    {
        return new self([...$this->operations, new Move($x, $y)]);
    }

    public function line(float $x, float $y): self
    {
        return new self([...$this->operations, new Line($x, $y)]);
    }

    public function curve(float $x1, float $y1, float $x2, float $y2, float $x, float $y): self
    {
        return new self([...$this->operations, new Curve($x1, $y1, $x2, $y2, $x, $y)]);
    }

    public function close(): self
    {
        return new self([...$this->operations, new Close]);
    }

    public function append(Path $path): self
    {
        return new self([...$this->operations, ...$path->operations]);
    }

    public function translate(float $x, float $y): self
    {
        return $this->map(fn (float $pointX, float $pointY) => [$pointX + $x, $pointY + $y]);
    }

    public function rotate(float $degrees, float $centreX, float $centreY): self
    {
        $cos = round(cos(deg2rad($degrees)), 12);
        $sin = round(sin(deg2rad($degrees)), 12);

        return $this->map(fn (float $x, float $y) => [
            $centreX + ($x - $centreX) * $cos - ($y - $centreY) * $sin,
            $centreY + ($x - $centreX) * $sin + ($y - $centreY) * $cos,
        ]);
    }

    public function rectangle(float $x, float $y, float $width, float $height, bool $clockwise = true): self
    {
        return $clockwise
            ? $this->move($x, $y)->line($x + $width, $y)->line($x + $width, $y + $height)->line($x, $y + $height)->close()
            : $this->move($x, $y)->line($x, $y + $height)->line($x + $width, $y + $height)->line($x + $width, $y)->close();
    }

    public function circle(float $centreX, float $centreY, float $radius, bool $clockwise = true): self
    {
        $handle = $radius * self::KAPPA;
        $direction = $clockwise ? 1 : -1;

        return $this->move($centreX + $radius, $centreY)
            ->curve($centreX + $radius, $centreY + $direction * $handle, $centreX + $handle, $centreY + $direction * $radius, $centreX, $centreY + $direction * $radius)
            ->curve($centreX - $handle, $centreY + $direction * $radius, $centreX - $radius, $centreY + $direction * $handle, $centreX - $radius, $centreY)
            ->curve($centreX - $radius, $centreY - $direction * $handle, $centreX - $handle, $centreY - $direction * $radius, $centreX, $centreY - $direction * $radius)
            ->curve($centreX + $handle, $centreY - $direction * $radius, $centreX + $radius, $centreY - $direction * $handle, $centreX + $radius, $centreY)
            ->close();
    }

    /**
     * @param  Closure(float, float): array{float, float}  $point
     */
    protected function map(Closure $point): self
    {
        return new self(collect($this->operations)->map(fn (Operation $operation) => $operation->map($point))->all());
    }
}
