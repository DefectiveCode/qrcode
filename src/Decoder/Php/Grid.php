<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Symbol;
use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\FunctionMap;
use DefectiveCode\QrCode\Shared\ReedSolomon;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

readonly class Grid
{
    public function __construct(public int $size, public string $modules) {}

    /**
     * @return array{ErrorCorrection, Mask}|null
     */
    public function format(): ?array
    {
        $words = [$this->formatWord(0), $this->formatWord(1)];

        /** @var array{ErrorCorrection, Mask}|null */
        return collect(ErrorCorrection::cases())
            ->flatMap(fn (ErrorCorrection $errorCorrection) => array_map(fn (Mask $mask) => [$errorCorrection, $mask], Mask::cases()))
            ->map(fn (array $format) => [$format[0], $format[1], min(array_map(fn (int $word) => self::distance($word, Symbol::formatBits($format[0], $format[1])), $words))])
            ->filter(fn (array $format) => $format[2] <= 3)
            ->sortBy(fn (array $format) => $format[2])
            ->map(fn (array $format) => [$format[0], $format[1]])
            ->first();
    }

    /**
     * @return int<1, 40>|null
     */
    public function version(): ?int
    {
        $provisional = intdiv($this->size - 17, 4);

        /** @var int<1, 40>|null */
        return $provisional < 7 ? $provisional : collect([$this->versionWord(0), $this->versionWord(1)])
            ->crossJoin(range(7, 40))
            ->map(fn (array $candidate) => [self::distance($candidate[0], Symbol::versionBits($candidate[1])), $candidate[1]])
            ->filter(fn (array $candidate) => $candidate[0] <= 3)
            ->sortBy(fn (array $candidate) => [$candidate[1] !== $provisional, $candidate[0]])
            ->map(fn (array $candidate) => $candidate[1])
            ->first();
    }

    /**
     * @param  int<1, 40>  $version
     * @return list<int>|null
     */
    public function data(int $version, ErrorCorrection $errorCorrection, Mask $mask): ?array
    {
        $ecc = Version::eccCodewordsPerBlock($version, $errorCorrection);
        $bits = implode(array_map(fn (int $index) => ($this->modules[$index] === "\x01") !== $mask->flips($index % $this->size, intdiv($index, $this->size)) ? '1' : '0', Symbol::order(FunctionMap::for($version))));
        $codewords = array_map(fn (string $codeword) => (int) bindec($codeword), str_split(substr($bits, 0, Codewords::total($version) * 8), 8));
        $blocks = collect($codewords)->groupBy(fn (int $codeword, int $index) => Codewords::block($index, $version, $errorCorrection))->sortKeys();
        /** @var Collection<int, list<int>> $corrected */
        $corrected = $blocks->map(fn (Collection $block) => ReedSolomon::correct(array_values($block->all()), $ecc, Codewords::correctable($version, $errorCorrection)))->filter();

        return $corrected->count() === $blocks->count() ? array_values($corrected->flatMap(fn (array $block) => array_slice($block, 0, -$ecc))->all()) : null;
    }

    public function transposed(): self
    {
        return new self($this->size, implode(array_map(fn (int $index) => $this->modules[$index % $this->size * $this->size + intdiv($index, $this->size)], range(0, $this->size * $this->size - 1))));
    }

    protected function formatWord(int $copy): int
    {
        $last = $this->size - 1;
        $positions = $copy === 0
            ? [...array_map(fn (int $y) => [8, $y], [0, 1, 2, 3, 4, 5, 7, 8]), ...array_map(fn (int $x) => [$x, 8], [7, 5, 4, 3, 2, 1, 0])]
            : [...array_map(fn (int $x) => [$x, 8], range($last, $last - 7)), ...array_map(fn (int $y) => [8, $y], range($last - 6, $last))];

        return $this->word($positions, fn (int $x, int $y) => Symbol::formatIndex($x, $y, $this->size));
    }

    protected function versionWord(int $copy): int
    {
        /** @var array<int, array{int, int}> $positions */
        $positions = collect(range(0, 5))
            ->crossJoin(range($this->size - 11, $this->size - 9))
            ->map(fn (array $position) => $copy === 0 ? [$position[1], $position[0]] : $position)
            ->all();

        return $this->word($positions, fn (int $x, int $y) => Symbol::versionIndex($x, $y, $this->size));
    }

    /**
     * @param  array<int, array{int, int}>  $positions
     * @param  callable(int, int): int  $index
     */
    protected function word(array $positions, callable $index): int
    {
        return array_sum(array_map(fn (array $position) => $this->modules[$position[1] * $this->size + $position[0]] === "\x01" ? 1 << $index(...$position) : 0, $positions));
    }

    protected static function distance(int $x, int $y): int
    {
        return substr_count(decbin($x ^ $y), '1');
    }
}
