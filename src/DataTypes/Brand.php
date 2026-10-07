<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

enum Brand: string
{
    case SwissCross = 'swiss-cross';

    public function svg(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/resources/logos/{$this->value}.svg");
    }
}
