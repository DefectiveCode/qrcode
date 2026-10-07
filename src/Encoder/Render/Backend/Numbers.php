<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

trait Numbers
{
    protected function numbers(float ...$values): string
    {
        return implode(' ', array_map(fn (float $value) => rtrim(rtrim(sprintf('%.3F', $value), '0'), '.'), $values));
    }
}
