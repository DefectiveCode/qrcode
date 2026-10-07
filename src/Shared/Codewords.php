<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Encoder\Php\Segment;

class Codewords
{
    /**
     * @param  list<Segment>  $segments
     * @return list<int>
     */
    public static function for(array $segments, int $version, ErrorCorrection $errorCorrection): array
    {
        $blocks = self::blocks(self::data($segments, $version, $errorCorrection), $version, $errorCorrection);
        $divisor = ReedSolomon::divisor(Version::eccCodewordsPerBlock($version, $errorCorrection));

        return [...self::interleave($blocks), ...self::interleave($blocks->map(fn (array $block) => ReedSolomon::remainder($block, $divisor)))];
    }

    public static function total(int $version): int
    {
        return intdiv(Version::rawDataModules($version), 8);
    }

    public static function block(int $codeword, int $version, ErrorCorrection $errorCorrection): int
    {
        $count = Version::errorCorrectionBlocks($version, $errorCorrection);
        $data = Version::dataCodewords($version, $errorCorrection);

        return match (true) {
            $codeword >= $data => ($codeword - $data) % $count,
            $codeword >= $data - self::total($version) % $count => $codeword - $data + $count,
            default => $codeword % $count,
        };
    }

    public static function correctable(int $version, ErrorCorrection $errorCorrection): int
    {
        $protection = match ([$version, $errorCorrection]) {
            [1, ErrorCorrection::Low] => 3,
            [1, ErrorCorrection::Medium], [2, ErrorCorrection::Low] => 2,
            [1, ErrorCorrection::Quartile], [1, ErrorCorrection::High], [3, ErrorCorrection::Low] => 1,
            default => 0,
        };

        return intdiv(Version::eccCodewordsPerBlock($version, $errorCorrection) - $protection, 2);
    }

    /**
     * @param  list<Segment>  $segments
     * @return list<int>
     */
    protected static function data(array $segments, int $version, ErrorCorrection $errorCorrection): array
    {
        $capacity = Version::dataCodewords($version, $errorCorrection) * 8;
        $bits = collect($segments)->map(fn (Segment $segment) => $segment->encode($version))->implode('');
        $terminated = str_pad($bits, min(strlen($bits) + 4, $capacity), '0');
        $aligned = str_pad($terminated, intdiv(strlen($terminated) + 7, 8) * 8, '0');

        return array_map(fn (string $byte) => intval($byte, 2), str_split(str_pad($aligned, $capacity, '1110110000010001'), 8));
    }

    /**
     * @param  list<int>  $data
     * @return Collection<int, list<int>>
     */
    protected static function blocks(array $data, int $version, ErrorCorrection $errorCorrection): Collection
    {
        $total = self::total($version);
        $count = Version::errorCorrectionBlocks($version, $errorCorrection);
        $shortLength = intdiv($total, $count) - Version::eccCodewordsPerBlock($version, $errorCorrection);
        $shortBlocks = $count - $total % $count;

        return collect(range(0, $count - 1))->map(fn (int $index) => array_slice(
            $data,
            $index * $shortLength + max(0, $index - $shortBlocks),
            $shortLength + ($index >= $shortBlocks ? 1 : 0),
        ));
    }

    /**
     * @param  Collection<int, list<int>>  $blocks
     * @return list<int>
     */
    protected static function interleave(Collection $blocks): array
    {
        return array_values(collect(range(0, count($blocks->last() ?? []) - 1))
            ->flatMap(fn (int $column) => $blocks->filter(fn (array $block) => isset($block[$column]))->map(fn (array $block) => $block[$column]))
            ->all());
    }
}
