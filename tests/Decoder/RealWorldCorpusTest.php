<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use DefectiveCode\QrCode\Config;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Tests\Fixtures\RealWorldCorpus;

#[Group('native')]
class RealWorldCorpusTest extends TestCase
{
    public function testItReadsThePhotosWithoutAMisread(): void
    {
        $directory = RealWorldCorpus::directory();
        $names = array_flip(Config::current()->dataTypes);
        $decoder = Decoders::make();

        $results = collect(RealWorldCorpus::manifest())->map(function (array $image) use ($directory, $names, $decoder): array {
            $decoded = $decoder->readAll((string) file_get_contents("{$directory}/{$image['file']}"))
                ->map(fn (DecodedCode $code) => ['text' => $code->text, 'type' => $code->type === null ? null : $names[$code->type::class]]);

            return [
                'source' => $image['source'],
                'scene' => $image['scene'],
                'codes' => count($image['codes']),
                'read' => $decoded->filter(fn (array $code) => in_array($code, $image['codes'], true))->count(),
                'misreads' => $decoded->reject(fn (array $code) => in_array($code, $image['codes'], true))->map(fn (array $code) => "{$image['file']}: {$code['text']} ({$code['type']})")->values()->all(),
            ];
        });

        RealWorldCorpus::report($this->report($results, 'source').$this->report($results, 'scene'));

        $this->assertSame([], $results->flatMap(fn (array $result) => $result['misreads'])->all());
    }

    /**
     * @param  Collection<int, array{source: string, scene: string, codes: int, read: int, misreads: array<int, string>}>  $results
     * @param  'source'|'scene'  $key
     */
    protected function report(Collection $results, string $key): string
    {
        return collect(["\n| {$key} | codes | read | rate |", '| --- | --- | --- | --- |'])
            ->merge($results->groupBy(fn (array $result) => $result[$key])->sortKeys()->map(fn (Collection $group, int|string $name) => sprintf(
                '| %s | %d | %d | %.1f%% |',
                $name,
                $group->sum(fn (array $result) => $result['codes']),
                $group->sum(fn (array $result) => $result['read']),
                100 * $group->sum(fn (array $result) => $result['read']) / max(1, $group->sum(fn (array $result) => $result['codes'])),
            ))->values())
            ->implode("\n")."\n";
    }
}
