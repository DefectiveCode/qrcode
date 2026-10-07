<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;

#[Group('native')]
class VendoredCorpusTest extends TestCase
{
    protected const string SAMPLES = __DIR__.'/../Fixtures/Decoder/zxing-cpp/';

    #[DataProvider('folders')]
    public function testItReadsTheUpstreamMinimumOfEachFolderWithoutAMisread(string $folder, int $images, int $minimum): void
    {
        $results = self::images($folder)->mapWithKeys(fn (string $image) => [basename($image) => [
            'expected' => (string) file_get_contents(preg_replace('/\.\w+$/', '.txt', $image) ?? $image),
            'read' => Rescue::from(CodeNotFound::class, fn () => Decoders::make()->read((string) file_get_contents($image))->text),
        ]]);

        $this->assertCount($images, $results);
        $this->assertSame([], $results->filter(fn (array $result) => $result['read'] !== null && $result['read'] !== $result['expected'])->keys()->all());
        $this->assertGreaterThanOrEqual($minimum, $results->filter(fn (array $result) => $result['read'] !== null)->count());
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function folders(): array
    {
        return [
            'qrcode-1' => ['qrcode-1', 8, 8],
            'qrcode-2' => ['qrcode-2', 56, 51],
            'qrcode-3' => ['qrcode-3', 18, 18],
            'qrcode-4' => ['qrcode-4', 24, 15],
            'qrcode-5' => ['qrcode-5', 16, 16],
            'qrcode-6' => ['qrcode-6', 15, 15],
        ];
    }

    public function testItReadsTheStructuredAppendSequence(): void
    {
        $codes = self::images('qrcode-7')->map(fn (string $image) => Decoders::make()->read((string) file_get_contents($image)));

        $this->assertSame([0, 1, 2, 3], $codes->map(fn (DecodedCode $code) => $code->sequence?->index)->sort()->values()->all());
        $this->assertSame([4], $codes->map(fn (DecodedCode $code) => $code->sequence?->size)->unique()->values()->all());
        $this->assertCount(1, $codes->map(fn (DecodedCode $code) => $code->sequence?->parity)->unique());
        $this->assertSame(file_get_contents(self::SAMPLES.'qrcode-7/01.txt'), $codes->sortBy(fn (DecodedCode $code) => $code->sequence?->index)->pluck('text')->implode(''));
    }

    /**
     * @return Collection<int, string>
     */
    protected static function images(string $folder): Collection
    {
        return collect(glob(self::SAMPLES.$folder.'/*') ?: [])->filter(fn (string $path) => preg_match('/\.(png|jpe?g|gif|webp)$/', $path) === 1)->values();
    }
}
