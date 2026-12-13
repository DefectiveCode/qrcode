<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

class Eci
{
    public const array WIDE = [
        self::ASSIGNMENTS[25][0],
        self::ASSIGNMENTS[33][0],
        self::ASSIGNMENTS[34][0],
        self::ASSIGNMENTS[35][0],
    ];

    protected const array ASSIGNMENTS = [
        0 => ['CP437', []],
        1 => ['ISO-8859-1', []],
        2 => ['CP437', []],
        3 => ['ISO-8859-1', []],
        4 => ['ISO-8859-2', ['ISO-8859-2']],
        5 => ['ISO-8859-3', ['ISO-8859-3']],
        6 => ['ISO-8859-4', ['ISO-8859-4']],
        7 => ['ISO-8859-5', ['ISO-8859-5']],
        8 => ['ISO-8859-6', ['ISO-8859-6']],
        9 => ['ISO-8859-7', ['ISO-8859-7']],
        10 => ['ISO-8859-8', ['ISO-8859-8']],
        11 => ['ISO-8859-9', ['ISO-8859-9']],
        12 => ['ISO-8859-10', ['ISO-8859-10']],
        13 => ['ISO-8859-11', ['ISO-8859-11']],
        15 => ['ISO-8859-13', ['ISO-8859-13']],
        16 => ['ISO-8859-14', ['ISO-8859-14']],
        17 => ['ISO-8859-15', ['ISO-8859-15']],
        18 => ['ISO-8859-16', ['ISO-8859-16']],
        20 => ['SJIS', ['SJIS', 'SHIFT_JIS']],
        21 => ['CP1250', ['CP1250', 'WINDOWS-1250']],
        22 => ['Windows-1251', ['CP1251', 'WINDOWS-1251']],
        23 => ['Windows-1252', ['CP1252', 'WINDOWS-1252']],
        24 => ['CP1256', ['CP1256', 'WINDOWS-1256']],
        25 => ['UTF-16BE', ['UTF-16BE', 'UNICODE_BIG_UNMARKED', 'UNICODEBIG']],
        26 => ['UTF-8', ['UTF-8', 'UTF8']],
        27 => ['ASCII', ['ASCII', 'US-ASCII']],
        28 => ['BIG-5', ['BIG5']],
        29 => ['GB18030', ['GB2312', 'EUC_CN']],
        30 => ['EUC-KR', ['EUC-KR', 'EUC_KR']],
        31 => ['CP936', ['GBK']],
        32 => ['GB18030', ['GB18030']],
        33 => ['UTF-16LE', []],
        34 => ['UTF-32BE', []],
        35 => ['UTF-32LE', []],
        899 => ['ISO-8859-1', []],
    ];

    public static function number(string $encoding): ?int
    {
        return array_find_key(self::ASSIGNMENTS, fn (array $assignment) => in_array($encoding, $assignment[1], true));
    }

    public static function charset(int $number): ?string
    {
        return self::ASSIGNMENTS[$number][0] ?? null;
    }
}
