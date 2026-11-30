<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;

class VendoredCorpusTest extends TestCase
{
    protected const string SAMPLES = __DIR__.'/../Fixtures/Decoder/zxing-cpp/';

    protected const array OTHER_CODES = [
        'qrcode-2/16.webp' => "[\u{5916}\u{5074}QR\u{30B3}\u{30FC}\u{30C9}]\r\n \r\n*\u{FF80}\u{FF9E}\u{FF8C}\u{FF9E}\u{FF99}QR*\r\nhttp://d-qr.net/ex/",
    ];

    #[Group('native')]
    #[DataProvider('folders')]
    public function testTheNativeReaderReadsTheUpstreamMinimumOfEachFolderWithoutAMisread(string $folder, int $images, int $minimum): void
    {
        $this->assertFolder(DecoderDriver::Native, $folder, $images, $minimum);
    }

    #[DataProvider('floors')]
    public function testThePhpReaderReadsItsFloorOfEachFolderWithoutAMisread(string $folder, int $images, int $floor): void
    {
        $this->assertFolder(DecoderDriver::Php, $folder, $images, $floor);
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

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function floors(): array
    {
        return [
            'qrcode-1' => ['qrcode-1', 8, 7],
            'qrcode-2' => ['qrcode-2', 56, 37],
            'qrcode-3' => ['qrcode-3', 18, 12],
            'qrcode-4' => ['qrcode-4', 24, 14],
            'qrcode-5' => ['qrcode-5', 16, 16],
            'qrcode-6' => ['qrcode-6', 15, 15],
        ];
    }

    #[Group('native')]
    public function testTheNativeReaderReadsTheStructuredAppendSequence(): void
    {
        $this->assertSequence(DecoderDriver::Native);
    }

    public function testThePhpReaderReadsTheStructuredAppendSequence(): void
    {
        $this->assertSequence(DecoderDriver::Php);
    }

    protected function assertFolder(DecoderDriver $driver, string $folder, int $images, int $minimum): void
    {
        $decoder = Corpus::decoder($driver);
        $results = self::images($folder)->mapWithKeys(fn (string $image) => [basename($image) => [
            'expected' => (string) file_get_contents(preg_replace('/\.\w+$/', '.txt', $image) ?? $image),
            'other' => $driver === DecoderDriver::Php ? self::OTHER_CODES[$folder.'/'.basename($image)] ?? null : null,
            'read' => Rescue::from(CodeNotFound::class, fn () => $decoder->read((string) file_get_contents($image))->text),
        ]]);

        $this->assertCount($images, $results);
        $this->assertSame([], $results->filter(fn (array $result) => ! in_array($result['read'], [null, $result['expected'], $result['other']], true))->keys()->all());
        $this->assertGreaterThanOrEqual($minimum, $results->filter(fn (array $result) => $result['read'] === $result['expected'])->count());
    }

    protected function assertSequence(DecoderDriver $driver): void
    {
        $decoder = Corpus::decoder($driver);
        $codes = self::images('qrcode-7')->map(fn (string $image) => $decoder->read((string) file_get_contents($image)));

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
