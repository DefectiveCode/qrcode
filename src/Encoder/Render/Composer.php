<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;

class Composer
{
    public const int HALFTONE_CAP = 16;

    public const array BLACK_SCAN_LIMITS = [
        SquareModule::class => 40,
        RoundedModule::class => 40,
        ClassyModule::class => 40,
        ClassyRoundedModule::class => 40,
        LeafModule::class => 23,
        DotModule::class => 17,
        DiamondModule::class => 17,
        GappedSquareModule::class => 17,
        BarsModule::class => 19,
        ConnectedDotsModule::class => 17,
        SquircleModule::class => 20,
        VariedDotsModule::class => 17,
        StarModule::class => 17,
        HeartModule::class => 17,
        PlusModule::class => 20,
        HexagonModule::class => 17,
        TriangleModule::class => 17,
    ];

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

    protected const array CONNECTED = [
        SquareModule::class,
        RoundedModule::class,
        ClassyModule::class,
        ClassyRoundedModule::class,
        LeafModule::class,
        ConnectedDotsModule::class,
    ];

    public function compose(Matrix $matrix, Style $style): Canvas
    {
        $knockout = $this->check($matrix, $style);

        $paint = $style->fill->foreground;

        return new Canvas(
            size: $style->size,
            extent: $matrix->size + $style->margin * 2,
            background: $style->fill->background,
            layers: [
                ...match (true) {
                    $this->isHalftone($paint) => $this->halftone($matrix, $style, $paint, $knockout),
                    default => [...$this->tint($matrix, $style, $knockout), new Layer($this->modules($matrix, $style, $knockout), $paint)],
                },
                ...$this->logo($matrix, $style),
                ...$this->eyes($matrix, $style),
            ],
            margin: $style->margin,
        );
    }

    public function check(Matrix $matrix, Style $style): ?Knockout
    {
        $knockout = $style->logo === null ? null : Knockout::for($matrix, $style->logo);
        $halftone = $this->isHalftone($style->fill->foreground);

        if ($halftone && $style->module::class !== SquareModule::class) {
            throw UnsupportedShape::halftoneShape($style->module);
        }

        if ($style->ignoreScanLimits) {
            return $knockout;
        }

        $limit = $this->shapeLimit($style);

        if ($limit !== null && $matrix->version > $limit) {
            throw ScanLimitExceeded::shape($style->module, $matrix->version, $limit);
        }

        if ($knockout !== null) {
            $this->checkLogo($matrix, $style->module, $knockout);
        }

        if ($halftone && $matrix->version > self::HALFTONE_CAP) {
            throw ScanLimitExceeded::halftone($matrix->version, self::HALFTONE_CAP);
        }

        return $knockout;
    }

    public function maximumVersion(Style $style): int
    {
        if ($style->ignoreScanLimits) {
            return 40;
        }

        return min($this->shapeLimit($style) ?? 40, ($style->logo === null ? null : self::LOGO_SCAN_LIMITS[$style->module::class] ?? null) ?? 40);
    }

    protected function shapeLimit(Style $style): ?int
    {
        $plain = $style->logo === null
            && $style->fill->background == Color::white()
            && $style->fill->paints()->every(fn (Paint $paint) => $paint == Color::black());

        return ($plain ? self::BLACK_SCAN_LIMITS : self::SCAN_LIMITS)[$style->module::class] ?? null;
    }

    protected function checkLogo(Matrix $matrix, ModuleShape $module, Knockout $knockout): void
    {
        if ($matrix->errorCorrection !== ErrorCorrection::High) {
            throw ScanLimitExceeded::logoErrorCorrection($matrix->errorCorrection);
        }

        $limit = self::LOGO_SCAN_LIMITS[$module::class] ?? null;

        if ($limit !== null && $matrix->version > $limit) {
            throw ScanLimitExceeded::logoShape($module, $matrix->version, $limit);
        }

        $damage = $knockout->damage($matrix)->sortDesc();
        $capacity = Codewords::correctable($matrix->version, $matrix->errorCorrection);

        if (($damage->first() ?? 0) <= $capacity) {
            return;
        }

        throw ScanLimitExceeded::logo($matrix->version, $damage->keys()->firstOrFail(), $damage->firstOrFail(), $capacity);
    }

    /**
     * @phpstan-assert-if-true ImagePaint $paint
     */
    protected function isHalftone(Paint $paint): bool
    {
        return $paint instanceof ImagePaint && $paint->style === ImageStyle::Halftone;
    }

    protected function modules(Matrix $matrix, Style $style, ?Knockout $knockout): Path
    {
        $grid = ModuleGrid::withoutFinders($matrix, $knockout);
        $path = $style->module->path($grid);

        if ($this->paintsPieces($style->fill->foreground, $style->module)) {
            $path = $path->grouped($grid->pieces());
        }

        return $path->translate($style->margin, $style->margin);
    }

    protected function paintsPieces(Paint $paint, ModuleShape $module): bool
    {
        return $paint instanceof Gradient && $paint->space === Space::Shape && in_array($module::class, self::CONNECTED, true);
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

        $cells = $this->cells($matrix, $style, $knockout, dark: false);

        return [new Layer($this->squares($cells, 1), $paint->light())];
    }

    /**
     * @return array<int, Layer>
     */
    protected function halftone(Matrix $matrix, Style $style, ImagePaint $paint, ?Knockout $knockout): array
    {
        $light = $this->cells($matrix, $style, $knockout, dark: false);
        $dark = $this->cells($matrix, $style, $knockout, dark: true);

        return [
            new Layer(new HalftoneSurrounds($light), $paint->light()),
            new Layer($this->modules($matrix, $style, $knockout), $paint),
            new Layer($this->squares($dark, 0.5), Color::black()),
        ];
    }

    /**
     * @return Collection<int, Module>
     */
    protected function cells(Matrix $matrix, Style $style, ?Knockout $knockout, bool $dark): Collection
    {
        return collect(range(0, $matrix->size ** 2 - 1))
            ->map(fn (int $index) => new Module($index % $matrix->size, intdiv($index, $matrix->size)))
            ->filter(fn (Module $module) => $matrix->isDark($module->x, $module->y) === $dark && ! in_array($matrix->type($module->x, $module->y), [ModuleType::Finder, ModuleType::Separator], true) && ! $knockout?->covers($module->x, $module->y))
            ->map(fn (Module $module) => new Module($module->x + $style->margin, $module->y + $style->margin));
    }

    /**
     * @param  Collection<int, Module>  $cells
     */
    protected function squares(Collection $cells, float $side): Path
    {
        $inset = (1 - $side) / 2;

        return new Path($cells->flatMap(fn (Module $cell) => (new Path)->rectangle($cell->x + $inset, $cell->y + $inset, $side, $side)->operations())->all());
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
            $this->eye($style->eye->outer(), $style->fill->frameFor($corner), $corner, $matrix, $style),
            $this->eye($style->eye->inner(), $style->fill->ballFor($corner), $corner, $matrix, $style),
        ])->all();
    }

    protected function eye(Path $path, Paint $paint, Corner $corner, Matrix $matrix, Style $style): Layer
    {
        if ($style->eye instanceof ModuleEye && $this->paintsPieces($paint, $style->eye->module)) {
            $path = $path->grouped(fn () => 0);
        }

        return new Layer($this->place($path, $corner, $matrix, $style), $paint);
    }

    protected function place(Path $path, Corner $corner, Matrix $matrix, Style $style): Path
    {
        [$x, $y, $degrees] = $corner->placement($matrix->size);

        return $path->rotate($degrees, 3.5, 3.5)->translate($x + $style->margin, $y + $style->margin);
    }
}
