<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mode;

readonly class Segmentation
{
    protected const array MODES = [Mode::Byte, Mode::Alphanumeric, Mode::Numeric, Mode::Kanji];

    /**
     * @return list<array{string, Mode}>
     */
    public static function runs(string $data, int $version, bool $kanji): array
    {
        $characters = mb_str_split($data, 1, 'UTF-8');
        $costs = self::costs($characters);
        $utf8 = self::search($characters, $costs, $version, false);
        $sjis = $kanji && self::eligible($characters, $costs) ? self::search($characters, $costs, $version, true) : null;
        $cheapest = $sjis !== null && intdiv($sjis[0] + 5, 6) < intdiv($utf8[0] + 5, 6) ? $sjis : $utf8;
        $runs = $cheapest[1]?->all() ?? [];
        $ends = [...array_map(fn (Run $run) => $run->start, array_slice($runs, 1)), count($characters)];

        return array_map(fn (Run $run, int $end) => [implode('', array_slice($characters, $run->start, $end - $run->start)), $run->mode], $runs, $ends);
    }

    /**
     * @param  list<string>  $characters
     * @return array<string, array<string, ?int>>
     */
    protected static function costs(array $characters): array
    {
        return collect($characters)
            ->unique()
            ->mapWithKeys(fn (string $character) => [$character => collect(self::MODES)->mapWithKeys(fn (Mode $mode) => [$mode->name => Segment::cost($mode, $character)])->all()])
            ->all();
    }

    /**
     * @param  list<string>  $characters
     * @param  array<string, array<string, ?int>>  $costs
     */
    protected static function eligible(array $characters, array $costs): bool
    {
        return collect($characters)->contains(fn (string $character) => strlen($character) > 1)
            && collect($characters)->every(fn (string $character) => strlen($character) === 1 || $costs[$character][Mode::Kanji->name] !== null);
    }

    /**
     * @param  list<string>  $characters
     * @param  array<string, array<string, ?int>>  $costs
     * @return array{int, ?Run}
     */
    protected static function search(array $characters, array $costs, int $version, bool $kanji): array
    {
        $heads = array_map(fn (Mode $mode) => Segment::header($mode, $version), self::MODES);
        $states = collect($characters)->reduce(
            fn (array $states, string $character, int $index) => self::step($states, $character, $costs[$character], $index, $heads, $kanji),
            array_map(fn (int $head) => [$head, null], $heads),
        );

        return self::cheapest($states);
    }

    /**
     * @param  list<array{int, ?Run}>  $states
     * @param  array<string, ?int>  $costs
     * @param  list<int>  $heads
     * @return list<array{int, ?Run}>
     */
    protected static function step(array $states, string $character, array $costs, int $index, array $heads, bool $kanji): array
    {
        $extended = array_map(fn (Mode $mode, array $state, ?int $cost) => self::extend($state, $mode, $character, $cost, $index, $kanji), self::MODES, $states, $costs);
        $switch = self::cheapest(array_map(fn (?array $from) => $from === null ? null : [intdiv($from[0] + 5, 6) * 6, $from[1]], $extended));

        return array_map(fn (int $head, ?array $own) => $own !== null && $own[0] <= $switch[0] + $head ? $own : [$switch[0] + $head, $switch[1]], $heads, $extended);
    }

    /**
     * @param  list<array{int, ?Run}|null>  $candidates
     * @return array{int, ?Run}
     */
    protected static function cheapest(array $candidates): array
    {
        /** @var array{int, ?Run} */
        return array_reduce(array_filter($candidates), fn (?array $best, array $candidate) => $best === null || $candidate[0] < $best[0] ? $candidate : $best);
    }

    /**
     * @param  array{int, ?Run}  $state
     * @return array{int, Run}|null
     */
    protected static function extend(array $state, Mode $mode, string $character, ?int $cost, int $index, bool $kanji): ?array
    {
        $allowed = $mode === Mode::Kanji ? $kanji : ! $kanji || strlen($character) === 1;

        return $cost === null || ! $allowed ? null : [$state[0] + $cost, Run::after($state[1], $mode, $index)];
    }
}
