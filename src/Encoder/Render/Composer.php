<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;

class Composer
{
    public const int HALFTONE_CAP = 16;

    public const float LOGO_MARGIN = 1.0;

    public const array LOGO_SCAN_LIMITS = [
        DotModule::class => 11,
        DiamondModule::class => 8,
        GappedSquareModule::class => 12,
        ConnectedDotsModule::class => 11,
        SquircleModule::class => 14,
        VariedDotsModule::class => 11,
        StarModule::class => 10,
        HeartModule::class => 10,
        PlusModule::class => 9,
        HexagonModule::class => 12,
        TriangleModule::class => 10,
    ];

    public const array SCAN_LIMITS = [
        SquareModule::class => 19,
        RoundedModule::class => 20,
        ClassyModule::class => 20,
        ClassyRoundedModule::class => 20,
        LeafModule::class => 20,
        DotModule::class => 16,
        DiamondModule::class => 15,
        GappedSquareModule::class => 16,
        BarsModule::class => 16,
        ConnectedDotsModule::class => 16,
        SquircleModule::class => 16,
        VariedDotsModule::class => 17,
        StarModule::class => 16,
        HeartModule::class => 16,
        PlusModule::class => 15,
        HexagonModule::class => 16,
        TriangleModule::class => 16,
    ];

    public function compose(Matrix $matrix, Style $style): Canvas
    {
        $knockout = $style->logo === null ? null : Knockout::for($matrix, $style->logo);

        $this->limit($matrix, $style, $knockout);

        $paint = $style->fill->foreground;

        return new Canvas(
            size: $style->size,
            extent: $matrix->size + $style->margin * 2,
            background: $style->fill->background,
            layers: [
                ...match (true) {
                    $paint instanceof ImagePaint && $paint->style === ImageStyle::Halftone => $this->halftone($matrix, $style, $paint, $knockout),
                    default => [...$this->tint($matrix, $style, $knockout), new Layer($this->modules($matrix, $style, $knockout), $paint)],
                },
                ...$this->logo($matrix, $style),
                ...$this->eyes($matrix, $style),
            ],
            margin: $style->margin,
        );
    }

    protected function limit(Matrix $matrix, Style $style, ?Knockout $knockout): void
    {
        $paint = $style->fill->foreground;

        if ($paint instanceof ImagePaint && $paint->style === ImageStyle::Halftone && ! $style->module instanceof SquareModule) {
            throw UnsupportedShape::halftoneShape($style->module);
        }

        if ($style->ignoreScanLimits) {
            return;
        }

        $limit = $style->mandatedLogo ? null : self::SCAN_LIMITS[$style->module::class] ?? null;

        if ($limit !== null && $matrix->version > $limit) {
            throw ScanLimitExceeded::shape($style->module, $matrix->version, $limit);
        }

        if ($knockout === null) {
            return;
        }

        if (! $style->mandatedLogo && $matrix->errorCorrection !== ErrorCorrection::High) {
            throw ScanLimitExceeded::logoErrorCorrection($matrix->errorCorrection);
        }

        $logoLimit = $style->mandatedLogo ? null : self::LOGO_SCAN_LIMITS[$style->module::class] ?? null;

        if ($logoLimit !== null && $matrix->version > $logoLimit) {
            throw ScanLimitExceeded::logoShape($style->module, $matrix->version, $logoLimit);
        }

        $damage = $knockout->damage($matrix)->sortDesc();
        $capacity = (int) floor(self::LOGO_MARGIN * Codewords::correctable($matrix->version, $matrix->errorCorrection));

        if (($damage->first() ?? 0) <= $capacity) {
            return;
        }

        throw ScanLimitExceeded::logo($matrix->version, $damage->keys()->firstOrFail(), $damage->firstOrFail(), $capacity);
    }

    protected function modules(Matrix $matrix, Style $style, ?Knockout $knockout): Path
    {
        return $style->module->path(ModuleGrid::withoutFinders($matrix, $knockout))->translate($style->margin, $style->margin);
    }

    /**
     * @return array<int, Layer>
     */
    protected function tint(Matrix $matrix, Style $style, ?Knockout $knockout): array
    {
        $paint = $style->fill->foreground;

        if (! ($paint instanceof ImagePaint && $paint->tint)) {
            return [];
        }

        return [$this->lightSurrounds($matrix, $style, $paint, $knockout)];
    }

    /**
     * @return array<int, Layer>
     */
    protected function halftone(Matrix $matrix, Style $style, ImagePaint $paint, ?Knockout $knockout): array
    {
        if (! $style->ignoreScanLimits && $matrix->version > self::HALFTONE_CAP) {
            throw ScanLimitExceeded::halftone($matrix->version, self::HALFTONE_CAP);
        }

        return [
            $this->lightSurrounds($matrix, $style, $paint, $knockout),
            new Layer($this->modules($matrix, $style, $knockout), $paint),
            new Layer($this->squares($matrix, $style, $knockout, true, 0.5), Color::black()),
            new Layer($this->squares($matrix, $style, $knockout, false, 0.5), $style->fill->background),
        ];
    }

    protected function lightSurrounds(Matrix $matrix, Style $style, ImagePaint $paint, ?Knockout $knockout): Layer
    {
        return new Layer($this->squares($matrix, $style, $knockout, false, 1.0), $paint->light());
    }

    protected function squares(Matrix $matrix, Style $style, ?Knockout $knockout, bool $dark, float $side): Path
    {
        return new Path(collect(range(0, $matrix->size ** 2 - 1))
            ->map(fn (int $index) => new Module($index % $matrix->size, intdiv($index, $matrix->size)))
            ->filter(fn (Module $module) => $matrix->isDark($module->x, $module->y) === $dark && ! in_array($matrix->type($module->x, $module->y), [ModuleType::Finder, ModuleType::Separator], true) && ! $knockout?->covers($module->x, $module->y))
            ->flatMap(fn (Module $module) => (new Path)->rectangle($module->x + (1 - $side) / 2, $module->y + (1 - $side) / 2, $side, $side)->operations())
            ->values()
            ->all())->translate($style->margin, $style->margin);
    }

    /**
     * @return array<int, Layer>
     */
    protected function logo(Matrix $matrix, Style $style): array
    {
        if ($style->logo === null) {
            return [];
        }

        [$width, $height] = Knockout::extent($matrix, $style->logo);
        $centre = $matrix->size / 2 + $style->margin;

        return [new Layer((new Path)->rectangle($centre - $width / 2, $centre - $height / 2, $width, $height), $style->logo)];
    }

    /**
     * @return array<int, Layer>
     */
    protected function eyes(Matrix $matrix, Style $style): array
    {
        return collect(Corner::cases())->flatMap(fn (Corner $corner) => [
            new Layer($this->place($style->eye->outer(), $corner, $matrix, $style), $style->fill->frameFor($corner)),
            new Layer($this->place($style->eye->inner(), $corner, $matrix, $style), $style->fill->ballFor($corner)),
        ])->all();
    }

    protected function place(Path $path, Corner $corner, Matrix $matrix, Style $style): Path
    {
        [$x, $y, $degrees] = $corner->placement($matrix->size);

        return $path->rotate($degrees, 3.5, 3.5)->translate($x + $style->margin, $y + $style->margin);
    }
}
