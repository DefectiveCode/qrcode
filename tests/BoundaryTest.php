<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;
use PhpParser\NodeVisitor\NameResolver;
use Symfony\Component\Finder\SplFileInfo;
use PHPUnit\Framework\Attributes\DataProvider;

class BoundaryTest extends TestCase
{
    #[DataProvider('boundaries')]
    public function testItKeepsEachLayerFromReferencingTheOnesAboveIt(string $directory, string $forbidden): void
    {
        $this->assertSame([], collect(Finder::create()->files()->name('*.php')->in(dirname(__DIR__)."/src/{$directory}"))
            ->flatMap(fn (SplFileInfo $file) => array_map(fn (string $name) => "{$file->getRelativePathname()}: {$name}", self::forbidden($file->getContents(), $forbidden)))
            ->values()
            ->all());
    }

    public function testItSeesAliasedAndGroupedReferencesButNotSimilarNames(): void
    {
        $code = <<<'PHP'
        <?php
        namespace DefectiveCode\QrCode\Shared;
        use DefectiveCode\QrCode as Root;
        use DefectiveCode\QrCode\{Config, Shared\ReEncoder};
        // Encoder|Decoder
        new Root\Encoder\Encoders;
        Config::current();
        new ReEncoder;
        PHP;

        $this->assertSame(['DefectiveCode\QrCode\Config', 'DefectiveCode\QrCode\Encoder\Encoders'], self::forbidden($code, 'Encoder|Config'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function boundaries(): array
    {
        return [
            'Shared names neither side nor the root' => ['Shared', 'Encoder|Decoder|DataTypes|Config|Generator'],
            'Decoder never names Encoder' => ['Decoder', 'Encoder'],
            'Encoder never names Decoder' => ['Encoder', 'Decoder'],
        ];
    }

    /**
     * @return list<string>
     */
    protected static function forbidden(string $code, string $forbidden): array
    {
        $statements = (new NodeTraverser(new NameResolver(options: ['replaceNodes' => true])))
            ->traverse((new ParserFactory)->createForHostVersion()->parse($code) ?? []);

        return array_values(collect((new NodeFinder)->findInstanceOf($statements, Name::class))
            ->map(fn (Name $name) => $name->toString())
            ->filter(fn (string $name) => preg_match("/^DefectiveCode\\\\QrCode\\\\(?:{$forbidden})(?![A-Za-z0-9_])/", $name) === 1)
            ->unique()
            ->sort()
            ->all());
    }
}
