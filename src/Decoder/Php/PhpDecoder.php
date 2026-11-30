<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Decoder\Decoder;
use DefectiveCode\QrCode\Shared\Image\Luma;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;

class PhpDecoder implements Decoder
{
    protected const int LIMIT = 8192;

    protected const int MAX_TRIPLES = 512;

    protected const array PASSES = [1280, 640, 2560];

    public function read(string $image): DecodedCode
    {
        return $this->readAll($image)->first() ?? throw CodeNotFound::in();
    }

    public function readAll(string $image): Collection
    {
        $first = Images::luma($image, self::LIMIT, self::PASSES[0]);
        $long = (int) round(max($first->width, $first->height) * $first->scale);
        /** @var Collection<int, DecodedCode> $codes */
        $codes = collect(self::PASSES)
            ->map(fn (int $side) => min($side, $long))
            ->unique()
            ->skip(1)
            ->reduce(fn (Collection $found, int $side) => $found->isNotEmpty() ? $found : $this->codes(Images::luma($image, self::LIMIT, $side)), $this->codes($first));

        return $codes
            ->sortBy(fn (DecodedCode $code) => [$code->corners->topLeft->y, $code->corners->topLeft->x])
            ->values();
    }

    /**
     * @return Collection<int, DecodedCode>
     */
    protected function codes(Luma $luma): Collection
    {
        $image = Binarizer::bits($luma);

        /** @var Collection<int, DecodedCode> */
        return collect([false, true])
            ->flatMap(fn (bool $inverted) => $this->found($inverted ? $image->inverted() : $image, $inverted))
            ->reduce(fn (Collection $kept, DecodedCode $code) => $kept->contains(fn (DecodedCode $seen) => $seen->corners->overlaps($code->corners)) ? $kept : $kept->concat([$code]), collect());
    }

    /**
     * @return list<DecodedCode>
     */
    protected function found(BitImage $image, bool $inverted): array
    {
        return Detector::triples($image, self::MAX_TRIPLES)->reduce(fn (array $found, array $triple) => $this->decoded($found, $triple, $inverted), ['codes' => [], 'used' => []])['codes'];
    }

    /**
     * @param  array{codes: list<DecodedCode>, used: list<Finder>}  $found
     * @param  array{list<Finder>, LazyCollection<int, Detection>}  $triple
     * @return array{codes: list<DecodedCode>, used: list<Finder>}
     */
    protected function decoded(array $found, array $triple, bool $inverted): array
    {
        [$finders, $detections] = $triple;

        if (array_any($finders, fn (Finder $finder) => in_array($finder, $found['used'], true))) {
            return $found;
        }

        $code = $detections->map(fn (Detection $detection) => MatrixReader::read($detection, $inverted))->filter()->first();

        return $code === null ? $found : ['codes' => [...$found['codes'], $code], 'used' => [...$found['used'], ...$finders]];
    }
}
