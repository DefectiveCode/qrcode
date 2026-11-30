<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use Generator;
use Throwable;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Decoder\Decoder;
use DefectiveCode\QrCode\Shared\Image\Luma;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;
use DefectiveCode\QrCode\Exceptions\InvalidImage;

class PhpDecoder implements Decoder
{
    protected const int LIMIT = 8192;

    protected const int MAX_TRIPLES = 512;

    protected const array PASSES = [1280, 640, 2560];

    public function read(string $image): DecodedCode
    {
        return $this->scan($image)->first() ?? throw CodeNotFound::in();
    }

    public function readAll(string $image): Collection
    {
        /** @var Collection<int, DecodedCode> $codes */
        $codes = $this->scan($image)->reduce(
            fn (Collection $kept, DecodedCode $code) => $kept->contains(fn (DecodedCode $seen) => $seen->bytes === $code->bytes && $seen->corners->matches($code->corners)) ? $kept : $kept->concat([$code]),
            collect(),
        );

        return $codes
            ->sortBy(fn (DecodedCode $code) => [$code->corners->topLeft->y, $code->corners->topLeft->x])
            ->values();
    }

    /**
     * @return LazyCollection<int, DecodedCode>
     */
    protected function scan(string $image): LazyCollection
    {
        return LazyCollection::make(function () use ($image) {
            $first = Images::luma($image, self::LIMIT, self::PASSES[0]);
            $long = (int) round(max($first->width, $first->height) * $first->scale);

            foreach (collect(self::PASSES)->map(fn (int $side) => min($side, $long))->unique()->values() as $pass => $side) {
                $luma = $pass === 0 ? $first : $this->retry($image, $side);

                if ($luma !== null) {
                    yield from $this->codes($luma);
                }
            }
        });
    }

    protected function retry(string $image, int $side): ?Luma
    {
        return Rescue::from(InvalidImage::class, fn () => Images::luma($image, self::LIMIT, $side), fn (Throwable $refusal) => $refusal->getCode() === InvalidImage::MEMORY ? null : throw $refusal);
    }

    /**
     * @return Generator<int, DecodedCode>
     */
    protected function codes(Luma $luma): Generator
    {
        $image = Binarizer::bits($luma);

        foreach ([false, true] as $inverted) {
            yield from $this->found($inverted ? $image->inverted() : $image, $inverted);
        }
    }

    /**
     * @return Generator<int, DecodedCode>
     */
    protected function found(BitImage $image, bool $inverted): Generator
    {
        $used = [];

        foreach (Detector::triples($image, self::MAX_TRIPLES) as [$finders, $detections]) {
            if (array_any($finders, fn (Finder $finder) => in_array($finder, $used, true))) {
                continue;
            }

            $code = $detections->map(fn (Detection $detection) => MatrixReader::read($detection, $inverted))->filter()->first();

            if ($code !== null) {
                $used = array_merge($used, $finders);

                yield $code;
            }
        }
    }
}
