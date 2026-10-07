<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Php;

use Generator;
use DefectiveCode\QrCode\Shared\Mode;

readonly class Run
{
    public function __construct(public Mode $mode, public int $start, public ?Run $previous) {}

    public static function after(?self $run, Mode $mode, int $index): self
    {
        return $run?->mode === $mode ? $run : new self($mode, $index, $run);
    }

    /**
     * @return list<self>
     */
    public function all(): array
    {
        return array_reverse(iterator_to_array($this->chain(), false));
    }

    /**
     * @return Generator<int, self>
     */
    protected function chain(): Generator
    {
        for ($run = $this; $run !== null; $run = $run->previous) {
            yield $run;
        }
    }
}
