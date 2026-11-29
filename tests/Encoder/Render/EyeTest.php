<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\EyeBall;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\EyeFrame;
use DefectiveCode\QrCode\Exceptions\InvalidShape;
use DefectiveCode\QrCode\Encoder\Render\RoundedBall;
use DefectiveCode\QrCode\Encoder\Render\SquareFrame;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

class EyeTest extends TestCase
{
    public function testItTurnsAnAsymmetricFrameToFaceEachCorner(): void
    {
        $matrix = (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: 1));
        $style = new Style(eye: new Eye(frame: new class implements EyeFrame
        {
            public function path(): Path
            {
                return (new SquareFrame)->path()->rectangle(1, 1, 2, 1)->rectangle(1, 2, 1, 1);
            }
        }));
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));
        $eye = fn (int $left, int $top) => Raster::grid(7, fn (int $x, int $y) => $paths->contains(fn (SvgPath $path) => $path->contains($left + $x + $style->margin + 0.5, $top + $y + $style->margin + 0.5)));

        $this->assertSame("#######\n###...#\n#####.#\n#.###.#\n#.###.#\n#.....#\n#######", $eye(0, 0));
        $this->assertSame("#######\n#...###\n#.#####\n#.###.#\n#.###.#\n#.....#\n#######", $eye($matrix->size - 7, 0));
        $this->assertSame("#######\n#.....#\n#.###.#\n#.###.#\n#####.#\n###...#\n#######", $eye(0, $matrix->size - 7));
    }

    /**
     * @param  Closure(): (EyeFrame|EyeBall)  $shape
     */
    #[DataProvider('invalid')]
    public function testItRejectsARadiusOutOfRange(Closure $shape, string $message): void
    {
        $this->expectException(InvalidShape::class);
        $this->expectExceptionMessage($message);

        $shape();
    }

    /**
     * @return array<string, array{Closure(): (EyeFrame|EyeBall), string}>
     */
    public static function invalid(): array
    {
        return [
            'a frame radius of 0' => [fn () => new RoundedFrame(0), 'The shape radius must be greater than 0 and at most 3.5 (0).'],
            'a frame radius over half the frame' => [fn () => new RoundedFrame(3.6), 'The shape radius must be greater than 0 and at most 3.5 (3.6).'],
            'a frame radius of NAN' => [fn () => new RoundedFrame(NAN), 'The shape radius must be greater than 0 and at most 3.5 (NaN).'],
            'a ball radius below 0' => [fn () => new RoundedBall(-0.1), 'The shape radius must be greater than 0 and at most 1.5 (-0.1).'],
            'a ball radius over half the ball' => [fn () => new RoundedBall(1.51), 'The shape radius must be greater than 0 and at most 1.5 (1.51).'],
            'a ball radius of NAN' => [fn () => new RoundedBall(NAN), 'The shape radius must be greater than 0 and at most 1.5 (NaN).'],
        ];
    }
}
