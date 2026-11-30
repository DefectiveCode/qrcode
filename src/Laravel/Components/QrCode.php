<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Laravel\Components;

use Illuminate\Support\Str;
use Illuminate\View\Component;
use DefectiveCode\QrCode\Generator;
use Illuminate\Contracts\View\View;
use Illuminate\View\ComponentAttributeBag;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

class QrCode extends Component
{
    /**
     * @param  string|list<int>|null  $color
     * @param  string|list<int>|null  $backgroundColor
     * @param  list<list<int>>  $eyeColor
     * @param  list<int|float|string>|null  $gradient
     */
    public function __construct(
        public string $data,
        public int $size = 100,
        public string $format = 'svg',
        public int $margin = 0,
        public string|array|null $color = null,
        public string|array|null $backgroundColor = null,
        public array $eyeColor = [],
        public ?array $gradient = null,
        public string|ModuleShape|null $module = null,
        public float $moduleSize = 0.5,
        public string|EyeShape|null $eye = null,
        public ?string $encoding = null,
        public ?string $errorCorrection = null,
        public ?int $version = null,
        public ?bool $kanji = null,
        public ?string $merge = null,
        public float $mergePercentage = .2,
        public bool $mergeAbsolute = false,
    ) {}

    public function render(): View
    {
        return view('qrcode::qrcode');
    }

    public function svg(ComponentAttributeBag $attributes): string
    {
        return Str::replaceFirst('<svg', trim('<svg '.$attributes->toHtml()), (string) $this->generator()->generate($this->data));
    }

    public function source(): string
    {
        $type = match ($this->format) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'tif', 'tiff' => 'image/tiff',
            'bmp' => 'image/bmp',
            'eps' => 'application/postscript',
            default => 'application/octet-stream',
        };

        return "data:{$type};base64,".base64_encode((string) $this->generator()->generate($this->data));
    }

    protected function generator(): Generator
    {
        return tap(new Generator, fn (Generator $generator) => collect([
            ['size', [$this->size]],
            ['format', [$this->format]],
            ['margin', [$this->margin]],
            ['color', $this->rgba($this->color)],
            ['backgroundColor', $this->rgba($this->backgroundColor)],
            ['gradient', $this->gradient],
            ['style', $this->module === null ? null : [$this->module, $this->moduleSize]],
            ['eye', $this->eye === null ? null : [$this->eye]],
            ['encoding', $this->encoding === null ? null : [$this->encoding]],
            ['errorCorrection', $this->errorCorrection === null ? null : [$this->errorCorrection]],
            ['version', $this->version === null ? null : [$this->version]],
            ['kanji', $this->kanji === null ? null : [$this->kanji]],
            ['merge', $this->merge === null ? null : [$this->merge, $this->mergePercentage, $this->mergeAbsolute]],
            ...array_map(fn (array $arguments) => ['eyeColor', $arguments], $this->eyeColor),
        ])->filter(fn (array $call) => $call[1] !== null)->each(fn (array $call) => $generator->{$call[0]}(...$call[1])));
    }

    /**
     * @param  string|list<int>|null  $color
     * @return list<int|null>|null
     */
    protected function rgba(string|array|null $color): ?array
    {
        if (! is_string($color)) {
            return $color;
        }

        $hex = Color::hex($color);

        return [$hex->red, $hex->green, $hex->blue, $hex->alpha === 255 ? null : (int) round($hex->alpha * 100 / 255)];
    }
}
