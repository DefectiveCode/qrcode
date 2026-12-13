<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class Memory
{
    public static function free(): int
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit < 0 ? PHP_INT_MAX : $limit - memory_get_usage(true);
    }
}
