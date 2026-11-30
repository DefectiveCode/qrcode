<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Decoder\Point;
use DefectiveCode\QrCode\Decoder\Corners;
use DefectiveCode\QrCode\Shared\FunctionMap;

class Detector
{
    protected const int FINDERS = 256;

    protected const int NEIGHBOURS = 8;

    protected const array RETRIES = [0, -4, 4, -8, 8];

    /**
     * @return Collection<int, array{list<Finder>, LazyCollection<int, Detection>}>
     */
    public static function triples(BitImage $image, int $max): Collection
    {
        $finders = collect(Finders::find($image))->sortByDesc(fn (Finder $finder) => $finder->count)->take(self::FINDERS)->values();

        /** @var Collection<int, array{Finder, Finder, Finder}> $triples */
        $triples = $finders
            ->flatMap(fn (Finder $corner) => self::pairs(self::neighbours($finders, $corner))->map(fn (array $pair) => self::ordered($corner, ...$pair))->filter(fn (?array $triple) => $triple !== null && $triple[0] === $corner))
            ->values();

        return $triples
            ->sortBy(fn (array $triple) => self::score(...$triple))
            ->take($max)
            ->map(fn (array $triple) => [$triple, self::detections($image, ...$triple)])
            ->values();
    }

    /**
     * @param  Collection<int, Finder>  $finders
     * @return list<Finder>
     */
    protected static function neighbours(Collection $finders, Finder $corner): array
    {
        $candidates = $finders
            ->reject(fn (Finder $finder) => $finder === $corner)
            ->filter(fn (Finder $finder) => max($finder->module, $corner->module) / min($finder->module, $corner->module) <= 2 && $finder->distance($corner) >= 7 * max($finder->module, $corner->module));

        return array_values($candidates
            ->sortBy(fn (Finder $finder) => $finder->distance($corner))
            ->take(self::NEIGHBOURS)
            ->concat($candidates->take(self::NEIGHBOURS))
            ->unique(fn (Finder $finder) => spl_object_id($finder))
            ->all());
    }

    /**
     * @param  list<Finder>  $finders
     * @return Collection<int, array{Finder, Finder}>
     */
    protected static function pairs(array $finders): Collection
    {
        return collect($finders)->flatMap(fn (Finder $first, int $index) => array_map(fn (Finder $second) => [$first, $second], array_slice($finders, $index + 1)));
    }

    /**
     * @return array{Finder, Finder, Finder}|null
     */
    protected static function ordered(Finder $a, Finder $b, Finder $c): ?array
    {
        $sides = [$b->distance($c), $a->distance($c), $a->distance($b)];
        $corner = array_search(max($sides), $sides, true);
        [$topLeft, $first, $second] = match ($corner) {
            0 => [$a, $b, $c],
            1 => [$b, $a, $c],
            default => [$c, $a, $b],
        };
        $cross = ($first->x - $topLeft->x) * ($second->y - $topLeft->y) - ($first->y - $topLeft->y) * ($second->x - $topLeft->x);
        [$topRight, $bottomLeft] = $cross > 0 ? [$first, $second] : [$second, $first];
        $modules = [$a->module, $b->module, $c->module];
        $legs = [$topLeft->distance($topRight), $topLeft->distance($bottomLeft)];

        return max($modules) / min($modules) <= 2 && max($legs) / max(1, min($legs)) <= 1.6 && abs(self::cosine($topLeft, $topRight, $bottomLeft)) <= 0.7 && min($legs) >= 7 * max($modules)
            ? [$topLeft, $topRight, $bottomLeft]
            : null;
    }

    protected static function score(Finder $topLeft, Finder $topRight, Finder $bottomLeft): float
    {
        return abs(log($topLeft->distance($topRight) / $topLeft->distance($bottomLeft)))
            + abs(self::cosine($topLeft, $topRight, $bottomLeft))
            + abs(log($topLeft->module / $topRight->module))
            + abs(log($topLeft->module / $bottomLeft->module));
    }

    protected static function cosine(Finder $topLeft, Finder $topRight, Finder $bottomLeft): float
    {
        return (($topRight->x - $topLeft->x) * ($bottomLeft->x - $topLeft->x) + ($topRight->y - $topLeft->y) * ($bottomLeft->y - $topLeft->y)) / ($topLeft->distance($topRight) * $topLeft->distance($bottomLeft));
    }

    /**
     * @return LazyCollection<int, Detection>
     */
    protected static function detections(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft): LazyCollection
    {
        return LazyCollection::make(function () use ($image, $topLeft, $topRight, $bottomLeft) {
            yield from self::candidates($image, $topLeft, $topRight, $bottomLeft);
        });
    }

    /**
     * @return Generator<int, Detection>
     */
    protected static function candidates(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft): Generator
    {
        $estimate = self::size($topLeft, $topRight, $bottomLeft, self::module($image, $topLeft, $topRight, $bottomLeft));

        if ($estimate < 21 || $estimate > 177 || ! (self::timed($image, $topLeft, $topRight, $bottomLeft) || self::sampled(self::probe($image, self::quad($topLeft, $topRight, $bottomLeft, $estimate, null), $estimate)))) {
            return;
        }

        $version = $estimate < 45 ? null : self::probe($image, self::transform($image, $topLeft, $topRight, $bottomLeft, $estimate), $estimate)->version();

        foreach ($version === null ? self::RETRIES : [0] as $retry) {
            $size = ($version === null ? $estimate : $version * 4 + 17) + $retry;
            $detection = $size < 21 || $size > 177 ? null : self::detect($image, $topLeft, $topRight, $bottomLeft, $size);

            if ($detection !== null) {
                yield $detection;
            }
        }

        $outlined = $estimate < 25 ? self::outlined($image, $topLeft, $topRight, $bottomLeft) : null;

        if ($outlined !== null) {
            yield $outlined;
        }
    }

    protected static function outlined(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft): ?Detection
    {
        $transform = self::outline($image, $topLeft, $topRight, $bottomLeft, 21, ($topLeft->distance($topRight) + $topLeft->distance($bottomLeft)) / 28);

        return $transform === null ? null : new Detection(Sampler::grid($image, $transform, 21), self::corners($transform, $image, 21));
    }

    protected static function probe(BitImage $image, Perspective $transform, int $size): Grid
    {
        $edges = [...range(0, $size - 1)];
        $indices = array_values(array_unique([
            ...array_map(fn (int $position) => $position * $size + 8, $edges),
            ...array_map(fn (int $position) => 8 * $size + $position, $edges),
            ...array_map(fn (int $position) => $position * $size + 6, $edges),
            ...array_map(fn (int $position) => 6 * $size + $position, $edges),
            ...collect(range(0, 5))->crossJoin(range($size - 11, $size - 9))->flatMap(fn (array $position) => [$position[0] * $size + $position[1], $position[1] * $size + $position[0]])->all(),
        ]));

        return new Grid($size, implode(array_replace(array_fill(0, $size * $size, "\x00"), array_combine($indices, array_map(fn (int $index) => Sampler::module($image, $transform, $size, $index), $indices)))));
    }

    protected static function timed(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft): bool
    {
        $across = self::step($image, $topLeft, $topRight);
        $down = self::step($image, $topLeft, $bottomLeft);
        $matches = collect(range(8, 12))
            ->flatMap(fn (int $position) => [[$position, 6], [6, $position]])
            ->filter(fn (array $module) => ($image->at($topLeft->x + ($module[0] - 3) * $across[0] + ($module[1] - 3) * $down[0], $topLeft->y + ($module[0] - 3) * $across[1] + ($module[1] - 3) * $down[1]) === "\x01") === (max($module) % 2 === 0))
            ->count();

        return $matches >= 7;
    }

    protected static function sampled(Grid $grid): bool
    {
        return collect(range(8, min(12, $grid->size - 9)))
            ->flatMap(fn (int $position) => [[$position, 6], [6, $position]])
            ->filter(fn (array $module) => ($grid->modules[$module[1] * $grid->size + $module[0]] === "\x01") === (max($module) % 2 === 0))
            ->count() >= 7;
    }

    /**
     * @return array{float, float}
     */
    protected static function step(BitImage $image, Finder $from, Finder $to): array
    {
        $module = (self::span($image, $from, $to) ?? 7 * $from->module) / 7;

        return [($to->x - $from->x) / $from->distance($to) * $module, ($to->y - $from->y) / $from->distance($to) * $module];
    }

    protected static function detect(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft, int $size): ?Detection
    {
        $transform = self::transform($image, $topLeft, $topRight, $bottomLeft, $size);
        $probe = self::probe($image, $transform, $size);

        if ($probe->format() === null && $probe->transposed()->format() === null) {
            return null;
        }

        $module = ($topLeft->distance($topRight) + $topLeft->distance($bottomLeft)) / 2 / ($size - 7);

        return new Detection(
            $size < 45 ? Sampler::grid($image, $transform, $size) : self::refined($image, $transform, $size, $module),
            self::corners($transform, $image, $size),
        );
    }

    protected static function corners(Perspective $transform, BitImage $image, int $size): Corners
    {
        return new Corners(...array_map(fn (array $point) => self::point($transform, $image, ...$point), Perspective::box(0, 0, $size, $size)));
    }

    protected static function transform(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft, int $size): Perspective
    {
        $module = ($topLeft->distance($topRight) + $topLeft->distance($bottomLeft)) / 2 / ($size - 7);
        $estimate = self::quad($topLeft, $topRight, $bottomLeft, $size, null)->map($size - 6.5, $size - 6.5);
        $alignment = $size < 25 ? null : Alignment::near($image, $estimate[0], $estimate[1], $module, fn (array $centre) => self::aligned($image, self::quad($topLeft, $topRight, $bottomLeft, $size, $centre), $size - 6.5, $size - 6.5));

        return self::quad($topLeft, $topRight, $bottomLeft, $size, $alignment);
    }

    protected static function outline(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft, int $size, float $module): ?Perspective
    {
        $across = [($topRight->x - $topLeft->x) / $topLeft->distance($topRight), ($topRight->y - $topLeft->y) / $topLeft->distance($topRight)];
        $down = [($bottomLeft->x - $topLeft->x) / $topLeft->distance($bottomLeft), ($bottomLeft->y - $topLeft->y) / $topLeft->distance($bottomLeft)];
        $corners = [
            self::corner($image, $topLeft, [-$across[0] - $down[0], -$across[1] - $down[1]], $module),
            self::corner($image, $topRight, [$across[0] - $down[0], $across[1] - $down[1]], $module),
            self::corner($image, $topRight, [$across[0] + $down[0], $across[1] + $down[1]], $module),
            self::corner($image, $bottomLeft, [$down[0] - $across[0], $down[1] - $across[1]], $module),
            self::corner($image, $bottomLeft, [$across[0] + $down[0], $across[1] + $down[1]], $module),
        ];

        if (in_array(null, $corners, true)) {
            return null;
        }

        [$origin, $right, $rightLower, $lower, $lowerRight] = $corners;
        $far = self::intersection($right, $rightLower, $lower, $lowerRight);

        return $far === null ? null : Perspective::quad(Perspective::box(0, 0, $size, $size), [$origin, $right, $far, $lower]);
    }

    /**
     * @param  array{float, float}  $direction
     * @return array{float, float}|null
     */
    protected static function corner(BitImage $image, Finder $finder, array $direction, float $module): ?array
    {
        $reach = (int) ceil(6 * $module);
        $angle = atan2($direction[1], $direction[0]);

        /** @var array{float, float}|null */
        return collect(range(-10, 10))
            ->map(fn (int $step) => [cos($angle + deg2rad($step * 1.5)), sin($angle + deg2rad($step * 1.5))])
            ->map(fn (array $ray) => [$ray, preg_match('/\A\x01+\x00+\x01+/', $image->ray($finder->x, $finder->y, $ray[0], $ray[1], 0, $reach), $run) === 1 ? strlen($run[0]) : 0])
            ->filter(fn (array $ray) => $ray[1] > 0 && $ray[1] < $reach)
            ->sortByDesc(fn (array $ray) => $ray[1])
            ->map(fn (array $ray) => [$finder->x + $ray[0][0] * $ray[1], $finder->y + $ray[0][1] * $ray[1]])
            ->first();
    }

    /**
     * @param  array{float, float}  $first
     * @param  array{float, float}  $second
     * @param  array{float, float}  $third
     * @param  array{float, float}  $fourth
     * @return array{float, float}|null
     */
    protected static function intersection(array $first, array $second, array $third, array $fourth): ?array
    {
        $denominator = ($first[0] - $second[0]) * ($third[1] - $fourth[1]) - ($first[1] - $second[1]) * ($third[0] - $fourth[0]);
        $cross = $first[0] * $second[1] - $first[1] * $second[0];
        $other = $third[0] * $fourth[1] - $third[1] * $fourth[0];

        return abs($denominator) < 1e-9 ? null : [($cross * ($third[0] - $fourth[0]) - ($first[0] - $second[0]) * $other) / $denominator, ($cross * ($third[1] - $fourth[1]) - ($first[1] - $second[1]) * $other) / $denominator];
    }

    /**
     * @param  array{float, float}|null  $alignment
     */
    protected static function quad(Finder $topLeft, Finder $topRight, Finder $bottomLeft, int $size, ?array $alignment): Perspective
    {
        return Perspective::quad(
            [[3.5, 3.5], [$size - 3.5, 3.5], $alignment === null ? [$size - 3.5, $size - 3.5] : [$size - 6.5, $size - 6.5], [3.5, $size - 3.5]],
            [[$topLeft->x, $topLeft->y], [$topRight->x, $topRight->y], $alignment ?? [$topRight->x + $bottomLeft->x - $topLeft->x, $topRight->y + $bottomLeft->y - $topLeft->y], [$bottomLeft->x, $bottomLeft->y]],
        );
    }

    protected static function aligned(BitImage $image, Perspective $transform, float $x, float $y): bool
    {
        return collect(range(-2, 2))
            ->crossJoin(range(-2, 2))
            ->reject(fn (array $offset) => ($image->at(...$transform->map($x + $offset[0], $y + $offset[1])) === "\x01") === (max(abs($offset[0]), abs($offset[1])) !== 1))
            ->count() <= 2;
    }

    protected static function refined(BitImage $image, Perspective $transform, int $size, float $module): Grid
    {
        $centres = array_map(fn (int $centre) => $centre + 0.5, FunctionMap::alignmentCentres(intdiv($size - 17, 4)));
        $last = count($centres) - 1;
        $finders = [[$centres[0], $centres[0]], [$centres[$last], $centres[0]], [$centres[0], $centres[$last]]];
        $anchors = array_map(fn (float $y) => array_map(fn (float $x) => in_array([$x, $y], $finders, true) ? $transform->map($x, $y) : self::anchor($image, $transform, $x, $y, $module), $centres), $centres);
        $cells = array_map(fn (int $row) => array_map(fn (int $column) => Perspective::quad(
            Perspective::box($centres[$column], $centres[$row], $centres[$column + 1], $centres[$row + 1]),
            [$anchors[$row][$column], $anchors[$row][$column + 1], $anchors[$row + 1][$column + 1], $anchors[$row + 1][$column]],
        ), range(0, $last - 1)), range(0, $last - 1));
        $cell = array_map(fn (int $position) => max(0, min($last - 1, count(array_filter($centres, fn (float $centre) => $centre <= $position + 0.5)) - 1)), range(0, $size - 1));

        return new Grid($size, implode(array_map(fn (int $index) => Sampler::module($image, $cells[$cell[intdiv($index, $size)]][$cell[$index % $size]], $size, $index), range(0, $size * $size - 1))));
    }

    /**
     * @return array{float, float}
     */
    protected static function anchor(BitImage $image, Perspective $transform, float $x, float $y, float $module): array
    {
        $predicted = $transform->map($x, $y);
        $offsets = array_values(array_map(fn (array $offset) => [$transform->map($x + $offset[0], $y + $offset[1])[0] - $predicted[0], $transform->map($x + $offset[0], $y + $offset[1])[1] - $predicted[1]], collect(range(-2, 2))->crossJoin(range(-2, 2))->all()));

        return Alignment::near($image, $predicted[0], $predicted[1], $module, fn (array $centre) => self::matches($image, $centre, $offsets), [3]) ?? $predicted;
    }

    /**
     * @param  array{float, float}  $centre
     * @param  list<array{float, float}>  $offsets
     */
    protected static function matches(BitImage $image, array $centre, array $offsets): bool
    {
        return collect($offsets)
            ->reject(fn (array $offset, int $index) => ($image->at($centre[0] + $offset[0], $centre[1] + $offset[1]) === "\x01") === (max(abs(intdiv($index, 5) - 2), abs($index % 5 - 2)) !== 1))
            ->count() <= 2;
    }

    protected static function module(BitImage $image, Finder $topLeft, Finder $topRight, Finder $bottomLeft): float
    {
        $spans = array_filter([self::span($image, $topLeft, $topRight), self::span($image, $topRight, $topLeft), self::span($image, $topLeft, $bottomLeft), self::span($image, $bottomLeft, $topLeft)]);

        return $spans === [] ? ($topLeft->module + $topRight->module + $bottomLeft->module) / 3 : array_sum($spans) / count($spans) / 7;
    }

    protected static function span(BitImage $image, Finder $from, Finder $to): ?int
    {
        $reach = (int) ceil(5 * $from->module);
        $length = $from->distance($to);
        $line = $image->ray($from->x, $from->y, ($to->x - $from->x) / $length, ($to->y - $from->y) / $length, -$reach, $reach);
        $ahead = preg_match('/\A\x01+\x00+\x01+/', substr($line, $reach), $forward);
        $back = preg_match('/\A\x01+\x00+\x01+/', strrev(substr($line, 0, $reach + 1)), $backward);

        return $ahead === 1 && $back === 1 ? strlen($forward[0]) + strlen($backward[0]) - 1 : null;
    }

    protected static function size(Finder $topLeft, Finder $topRight, Finder $bottomLeft, float $module): int
    {
        $raw = intdiv((int) round($topLeft->distance($topRight) / $module) + (int) round($topLeft->distance($bottomLeft) / $module), 2) + 7;

        return match ($raw % 4) {
            0 => $raw + 1,
            2 => $raw - 1,
            3 => $raw - 2,
            default => $raw,
        };
    }

    protected static function point(Perspective $transform, BitImage $image, float $x, float $y): Point
    {
        [$mappedX, $mappedY] = $transform->map($x, $y);

        return new Point((int) round($mappedX * $image->scale), (int) round($mappedY * $image->scaleY));
    }
}
