<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

readonly class Perspective
{
    /**
     * @param  array{float, float, float, float, float, float, float, float, float}  $matrix
     */
    public function __construct(public array $matrix) {}

    /**
     * @param  array{array{float, float}, array{float, float}, array{float, float}, array{float, float}}  $from
     * @param  array{array{float, float}, array{float, float}, array{float, float}, array{float, float}}  $to
     */
    public static function quad(array $from, array $to): self
    {
        return self::square($to)->times(self::square($from)->adjoint());
    }

    /**
     * @return array{array{float, float}, array{float, float}, array{float, float}, array{float, float}}
     */
    public static function box(float $left, float $top, float $right, float $bottom): array
    {
        return [[$left, $top], [$right, $top], [$right, $bottom], [$left, $bottom]];
    }

    /**
     * @return array{float, float}
     */
    public function map(float $x, float $y): array
    {
        [$a11, $a21, $a31, $a12, $a22, $a32, $a13, $a23, $a33] = $this->matrix;
        $denominator = $a13 * $x + $a23 * $y + $a33;

        return $denominator == 0 ? [-1.0, -1.0] : [($a11 * $x + $a21 * $y + $a31) / $denominator, ($a12 * $x + $a22 * $y + $a32) / $denominator];
    }

    /**
     * @param  array{array{float, float}, array{float, float}, array{float, float}, array{float, float}}  $quad
     */
    protected static function square(array $quad): self
    {
        [[$x0, $y0], [$x1, $y1], [$x2, $y2], [$x3, $y3]] = $quad;
        $dx3 = $x0 - $x1 + $x2 - $x3;
        $dy3 = $y0 - $y1 + $y2 - $y3;
        $denominator = ($x1 - $x2) * ($y3 - $y2) - ($x3 - $x2) * ($y1 - $y2);
        $a13 = $denominator == 0 ? 0.0 : ($dx3 * ($y3 - $y2) - ($x3 - $x2) * $dy3) / $denominator;
        $a23 = $denominator == 0 ? 0.0 : (($x1 - $x2) * $dy3 - $dx3 * ($y1 - $y2)) / $denominator;

        return new self([$x1 - $x0 + $a13 * $x1, $x3 - $x0 + $a23 * $x3, $x0, $y1 - $y0 + $a13 * $y1, $y3 - $y0 + $a23 * $y3, $y0, $a13, $a23, 1.0]);
    }

    protected function adjoint(): self
    {
        [$a11, $a21, $a31, $a12, $a22, $a32, $a13, $a23, $a33] = $this->matrix;

        return new self([
            $a22 * $a33 - $a23 * $a32, $a23 * $a31 - $a21 * $a33, $a21 * $a32 - $a22 * $a31,
            $a13 * $a32 - $a12 * $a33, $a11 * $a33 - $a13 * $a31, $a12 * $a31 - $a11 * $a32,
            $a12 * $a23 - $a13 * $a22, $a13 * $a21 - $a11 * $a23, $a11 * $a22 - $a12 * $a21,
        ]);
    }

    protected function times(self $other): self
    {
        [$a11, $a21, $a31, $a12, $a22, $a32, $a13, $a23, $a33] = $this->matrix;
        [$b11, $b21, $b31, $b12, $b22, $b32, $b13, $b23, $b33] = $other->matrix;

        return new self([
            $a11 * $b11 + $a21 * $b12 + $a31 * $b13, $a11 * $b21 + $a21 * $b22 + $a31 * $b23, $a11 * $b31 + $a21 * $b32 + $a31 * $b33,
            $a12 * $b11 + $a22 * $b12 + $a32 * $b13, $a12 * $b21 + $a22 * $b22 + $a32 * $b23, $a12 * $b31 + $a22 * $b32 + $a32 * $b33,
            $a13 * $b11 + $a23 * $b12 + $a33 * $b13, $a13 * $b21 + $a23 * $b22 + $a33 * $b23, $a13 * $b31 + $a23 * $b32 + $a33 * $b33,
        ]);
    }
}
