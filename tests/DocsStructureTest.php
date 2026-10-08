<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Tests\Fixtures\Docs;
use PHPUnit\Framework\Attributes\DataProvider;
use League\CommonMark\Normalizer\SlugNormalizer;

class DocsStructureTest extends TestCase
{
    public function testItLeavesTheSupportAndLicenseSectionsToTheSite(): void
    {
        $this->assertSame([], $this->headings(1)->filter(fn (string $heading) => $heading === 'Support Guidelines' || str_starts_with($heading, 'License'))->values()->all());
    }

    public function testItLeavesTheLogoAndBadgesToTheSite(): void
    {
        $markdown = Docs::markdown('docs/en.md');

        $this->assertStringNotContainsString('<picture>', $markdown);
        $this->assertStringNotContainsString('poser.pugx.org', $markdown);
    }

    public function testItLinksInPageOnlyToPermalinkedHeadings(): void
    {
        preg_match_all('/\]\(#([^)]+)\)/', $this->prose(), $anchors);

        $this->assertNotEmpty($anchors[1]);
        $this->assertSame([], array_values(array_diff($anchors[1], $this->slugs()->all())));
    }

    public function testItLinksElsewhereOnlyByAbsoluteUrl(): void
    {
        preg_match_all('/\]\(([^#)][^)]*)\)/', $this->prose(), $links);

        $this->assertSame([], collect($links[1])->reject(fn (string $link) => str_starts_with($link, 'https://'))->values()->all());
    }

    public function testItGivesEveryPermalinkedHeadingAUniqueSlug(): void
    {
        $this->assertSame([], $this->slugs()->duplicates()->values()->all());
    }

    public function testItImportsOnlyClassesThatExist(): void
    {
        $imports = collect(Docs::blocks('php'))
            ->flatMap(fn (array $block) => Str::matchAll('/^use ([^;]+);$/m', $block[0]))
            ->reject(fn (string $import) => str_starts_with($import, 'App\\'))
            ->unique();

        $this->assertSame([], $imports->reject(fn (string $import) => class_exists($import) || interface_exists($import) || trait_exists($import))->values()->all());
    }

    public function testItNamesALanguageOnEveryFence(): void
    {
        $this->assertSame([], $this->openers('docs/en.md')->reject(fn (string $line) => preg_match('/^```(php|blade|sh|ini|json|diff|text)$/D', $line) === 1)->values()->all());
    }

    #[DataProvider('files')]
    public function testItOpensEveryFenceWithABareLanguage(string $file): void
    {
        $this->assertSame([], $this->openers($file)->reject(fn (string $line) => preg_match('/^```[a-z]+$/D', $line) === 1)->values()->all());
    }

    #[DataProvider('files')]
    public function testItNeverLinksTheOldDocsDomain(string $file): void
    {
        $this->assertStringNotContainsString('simplesoftware.io', Docs::markdown($file));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function files(): array
    {
        return collect(Docs::FILES)->mapWithKeys(fn (string $file) => [$file => [$file]])->all();
    }

    /**
     * @return Collection<int, string>
     */
    protected function headings(int $depth): Collection
    {
        preg_match_all('/^#{1,'.$depth.'} (.+)$/m', $this->prose(), $headings);

        return collect($headings[1]);
    }

    /**
     * @return Collection<int, string>
     */
    protected function slugs(): Collection
    {
        return $this->headings(2)->map(fn (string $heading) => (new SlugNormalizer)->normalize($heading));
    }

    protected function prose(): string
    {
        return (string) preg_replace('/^```.*?^```$/ms', '', Docs::markdown('docs/en.md'));
    }

    /**
     * @return Collection<int, string>
     */
    protected function openers(string $file): Collection
    {
        return collect(explode("\n", Docs::markdown($file)))
            ->filter(fn (string $line) => preg_match('/^\s*(```|~~~)/', $line) === 1)
            ->values()
            ->filter(fn (string $line, int $index) => $index % 2 === 0)
            ->values();
    }
}
