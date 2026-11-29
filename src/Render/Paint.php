<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

interface Paint
{
    /**
     * @return list<Color>
     */
    public function colors(): array;
}
