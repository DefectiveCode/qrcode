<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use ZipArchive;
use PHPUnit\Framework\Assert;

class RealWorldCorpus
{
    public const string URL = 'https://downloads.defectivecode.com/packages/qrcode/corpus/';

    protected const string CACHE = __DIR__.'/../../.cache/corpus/';

    protected const string FIXTURES = __DIR__.'/Decoder/real-world/';

    /**
     * @return list<array{file: string, source: string, scene: string, url: string, author: string, licence: string, licenceUrl: string, redistribution: string, codes: list<array{text: string, type: ?string}>}>
     */
    public static function manifest(): array
    {
        /** @var list<array{file: string, source: string, scene: string, url: string, author: string, licence: string, licenceUrl: string, redistribution: string, codes: list<array{text: string, type: ?string}>}> */
        return json_decode((string) file_get_contents(self::FIXTURES.'manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function directory(): string
    {
        /** @var array{version: string, sha256: string} $pin */
        $pin = json_decode((string) file_get_contents(self::FIXTURES.'corpus.json'), true, flags: JSON_THROW_ON_ERROR);
        $directory = self::CACHE.$pin['version'];
        $archive = $directory.'.zip';

        if (is_dir($directory)) {
            return $directory;
        }

        is_dir(self::CACHE) || mkdir(self::CACHE, 0777, true);

        if (! is_file($archive) && ! @copy(self::URL.$pin['version'].'.zip', $archive)) {
            Assert::fail('The real-world corpus could not be downloaded from '.self::URL.$pin['version'].'.zip.');
        }

        if (! hash_equals($pin['sha256'], (string) hash_file('sha256', $archive))) {
            unlink($archive);
            Assert::fail('The real-world corpus does not match its pinned SHA-256.');
        }

        $zip = new ZipArchive;
        $zip->open($archive);
        $zip->extractTo($directory);
        $zip->close();

        return $directory;
    }

    public static function report(string $driver, string $report): void
    {
        file_put_contents(self::CACHE."report-{$driver}.md", $report);
        fwrite(STDERR, "\n{$driver}:{$report}");
    }
}
