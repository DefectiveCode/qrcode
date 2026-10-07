<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use FilesystemIterator;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use PHPUnit\Framework\Attributes\DataProvider;

class BoundaryTest extends TestCase
{
    #[DataProvider('boundaries')]
    public function testItKeepsEachSideFromReferencingTheOther(string $directory, string $forbidden): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/src', FilesystemIterator::SKIP_DOTS));

        $this->assertSame([], collect(iterator_to_array($files))
            ->keys()
            ->filter(fn (string $path) => str_contains($path, "/src/{$directory}/"))
            ->filter(fn (string $path) => preg_match('/DefectiveCode\\\\QrCode\\\\(?:\\{[^}]*)?(?:'.$forbidden.')(?![A-Za-z0-9_])/', (string) file_get_contents($path)) === 1)
            ->values()
            ->all());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function boundaries(): array
    {
        return [
            'Shared names neither side' => ['Shared', 'Encoder|Decoder'],
            'Decoder never names Encoder' => ['Decoder', 'Encoder'],
            'Encoder never names Decoder' => ['Encoder', 'Decoder'],
        ];
    }
}
