<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use Throwable;
use DateTimeInterface;
use BadMethodCallException;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Shared\Eci;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Kanji;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Exceptions\InvalidColor;
use DefectiveCode\QrCode\Exceptions\InvalidStyle;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleEye;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Shared\Image\RemoteImage;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Exceptions\InvalidGradient;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

/**
 * @phpstan-type Options array{errorCorrection: ErrorCorrection, mode: Mode, version: ?int, eci: ?int, boostErrorCorrection: bool, kanji: bool}
 *
 * @method HtmlString|string|null meCard(string $firstName, string $lastName, ?string $organization = null, ?string $title = null, list<string> $phones = [], list<string> $emails = [], ?string $url = null, ?string $address = null, ?string $note = null)
 * @method HtmlString|string|null vCard(string $firstName, string $lastName, ?string $organization = null, ?string $title = null, list<string> $phones = [], list<string> $emails = [], ?string $url = null, ?string $address = null, ?string $note = null)
 * @method HtmlString|string|null calendar(string $summary, DateTimeInterface $start, ?DateTimeInterface $end = null, ?string $location = null, ?string $description = null, ?string $url = null)
 * @method HtmlString|string|null EPC(string $name, string $iban, ?string $bic = null, int|float|string|null $amount = null, ?string $purpose = null, ?string $reference = null, ?string $text = null, ?string $information = null)
 * @method HtmlString|string|null swissQrBill(string $iban, Address $creditor, string $currency = 'CHF', int|float|string|null $amount = null, ?Address $debtor = null, ?string $reference = null, ?string $message = null, ?string $billInformation = null)
 * @method HtmlString|string|null pix(string $key, string $name, string $city, int|float|string|null $amount = null, ?string $txid = null, ?string $description = null, bool $singleUse = false)
 * @method HtmlString|string|null promptPay(string $account, int|float|string|null $amount = null)
 * @method HtmlString|string|null emvco(array<int|string, string|array<int|string, string>> $tags)
 * @method HtmlString|string|null email(?string $address = null, int|float|string|null $subject = null, int|float|string|null $body = null)
 * @method HtmlString|string|null phoneNumber(int|string $number)
 * @method HtmlString|string|null SMS(int|string|null $phoneNumber = null, int|float|string|null $message = null)
 * @method HtmlString|string|null geo(int|float|string $latitude, int|float|string $longitude, int|float|string|null $altitude = null, int|float|string|null $uncertainty = null)
 * @method HtmlString|string|null wiFi(array{ssid?: int|string|null, encryption?: int|string|null, password?: int|string|null, hidden?: bool|int|string|null, eap?: ?string, anonymousIdentity?: int|string|null, identity?: int|string|null, phase2?: ?string, transitionDisable?: int|string|null} $config = [])
 * @method HtmlString|string|null lightning(string $invoice, ?string $fallback = null)
 * @method HtmlString|string|null oneTimePassword(string $secret, string $account, ?string $issuer = null, string $algorithm = 'SHA1', int $digits = 6, int $period = 30, ?int $counter = null)
 * @method HtmlString|string|null upi(string $address, string $name, int|float|string|null $amount = null, ?string $note = null, ?string $reference = null, ?string $merchantCode = null)
 * @method HtmlString|string|null crypto(Currency $currency, string $address, int|float|string|null $amount = null, ?string $label = null, ?string $message = null)
 * @method HtmlString|string|null ethereumToken(string $token, string $recipient, int|string $amount, int $decimals, Currency $chain = Currency::Ethereum)
 * @method HtmlString|string|null BTC(int|string $address, int|float|string|null $amount = null, array{label?: int|float|string|null, message?: int|float|string|null, returnAddress?: ?string} $options = [])
 * @method HtmlString|string|null url(string $url, array<string, int|float|string> $query = [])
 */
class Generator
{
    protected string $format = 'svg';

    protected int $pixels = 100;

    protected int $margin = 0;

    protected ?ErrorCorrection $errorCorrection = null;

    protected string $encoding = 'ISO-8859-1';

    /** @var class-string<ModuleShape>|ModuleShape */
    protected string|ModuleShape $style = SquareModule::class;

    protected float $styleSize = 0.5;

    /** @var class-string<EyeShape>|EyeShape|null */
    protected string|EyeShape|null $eye = null;

    protected ?Color $color = null;

    protected ?Color $backgroundColor = null;

    /** @var array<int, EyeFill> */
    protected array $eyeColors = [];

    protected ?Gradient $gradient = null;

    protected ?Logo $logo = null;

    protected float $logoPercentage = .2;

    protected ?int $version = null;

    protected ?bool $kanji = null;

    protected bool $ignoreScanLimits = false;

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): HtmlString|string|null
    {
        $type = DataTypes::named($method) ?? throw new BadMethodCallException(sprintf('Call to undefined method %s::%s()', static::class, $method));
        $overlay = $type::overlay();

        if ($overlay !== null && $this->logo !== null) {
            throw InvalidLogo::required($type);
        }

        $payload = new $type(...$arguments);
        $brand = $overlay === null ? $this->brand($payload) : null;

        return $this->render((string) $payload, $type, $overlay, $brand);
    }

    public function generate(string $text, ?string $filename = null): HtmlString|string|null
    {
        return $this->render($text, DataType::class, filename: $filename);
    }

    public function merge(string $filepath, float $percentage = .2, bool $absolute = false): self
    {
        $path = function_exists('base_path') && ! $absolute ? base_path().$filepath : $filepath;

        return $this->mergeString(str_contains($path, '://') ? RemoteImage::fetch($path) : Images::read($path), $percentage);
    }

    public function mergeString(string $content, float $percentage = .2): self
    {
        $this->logo = Logo::fromBytes($content);
        $this->logoPercentage = $percentage;

        return $this;
    }

    public function size(int $pixels): self
    {
        $this->pixels = $pixels;

        return $this;
    }

    public function format(string $format): self
    {
        Renderers::for($format);

        $this->format = $format;

        return $this;
    }

    public function color(int $red, int $green, int $blue, ?int $alpha = null): self
    {
        $this->color = $this->rgba($red, $green, $blue, $alpha);

        return $this;
    }

    public function backgroundColor(int $red, int $green, int $blue, ?int $alpha = null): self
    {
        $this->backgroundColor = $this->rgba($red, $green, $blue, $alpha);

        return $this;
    }

    public function eyeColor(int $eyeNumber, int $innerRed, int $innerGreen, int $innerBlue, int $outterRed = 0, int $outterGreen = 0, int $outterBlue = 0): self
    {
        if ($eyeNumber < 0 || $eyeNumber > 2) {
            throw InvalidStyle::eyeNumber($eyeNumber);
        }

        $this->eyeColors = array_replace($this->eyeColors, [$eyeNumber => new EyeFill($this->rgba($innerRed, $innerGreen, $innerBlue), $this->rgba($outterRed, $outterGreen, $outterBlue))]);

        return $this;
    }

    public function gradient(int|float|string $startRed, int|float|string $startGreen, int|float|string $startBlue, int|float|string $endRed, int|float|string $endGreen, int|float|string $endBlue, string $type): self
    {
        $stops = [new Stop(0, $this->rgba((int) $startRed, (int) $startGreen, (int) $startBlue)), new Stop(1, $this->rgba((int) $endRed, (int) $endGreen, (int) $endBlue))];

        $this->gradient = match (strtolower($type)) {
            'vertical' => new LinearGradient($stops, 90),
            'horizontal' => new LinearGradient($stops, 0),
            'diagonal' => new LinearGradient($stops, 45),
            'inverse_diagonal' => new LinearGradient($stops, -45),
            'radial' => new RadialGradient($stops),
            default => throw InvalidGradient::type($type),
        };

        return $this;
    }

    public function eye(string|EyeShape $style): self
    {
        $this->eye = is_string($style) ? Eyes::named($style) ?? throw InvalidStyle::eye($style, array_keys(Config::current()->eyes)) : $style;

        return $this;
    }

    public function style(string|ModuleShape $style, float $size = 0.5): self
    {
        $shape = is_string($style) ? Modules::named($style) ?? throw InvalidStyle::module($style, array_keys(Config::current()->modules)) : $style;

        if ($size < 0 || $size >= 1) {
            throw InvalidStyle::moduleSize($size);
        }

        $this->style = $shape;
        $this->styleSize = $size;

        return $this;
    }

    public function encoding(string $encoding): self
    {
        $this->encoding = strtoupper($encoding);

        return $this;
    }

    public function kanji(bool $enabled = true): self
    {
        $this->kanji = $enabled;

        return $this;
    }

    public function errorCorrection(string $errorCorrection): self
    {
        $this->errorCorrection = match (strtoupper($errorCorrection)) {
            'L' => ErrorCorrection::Low,
            'M' => ErrorCorrection::Medium,
            'Q' => ErrorCorrection::Quartile,
            'H' => ErrorCorrection::High,
            default => throw InvalidOptions::errorCorrection($errorCorrection),
        };

        return $this;
    }

    public function margin(int $margin): self
    {
        $this->margin = $margin;

        return $this;
    }

    public function version(int $version): self
    {
        $this->version = (new EncodeOptions(version: $version))->version;

        return $this;
    }

    public function ignoreScanLimits(bool $ignore = true): self
    {
        $this->ignoreScanLimits = $ignore;

        return $this;
    }

    /**
     * @param  class-string<DataType>  $type
     */
    protected function render(string $text, string $type, ?Logo $overlay = null, ?Logo $brand = null, ?string $filename = null): HtmlString|string|null
    {
        $declared = $type::encoding();
        $encoding = $declared ?? $this->encoding;
        $eligible = $declared === null && $this->searchable($text, $encoding);
        $searchKanji = $eligible && ($this->kanji ?? Config::current()->kanji);
        $forceKanji = ! $searchKanji && $encoding === 'SHIFT-JIS' && Kanji::covers($text);
        $data = $searchKanji || $forceKanji ? $text : $this->transcoded($text, $encoding);

        if ($this->logo !== null && $this->logoPercentage > 1) {
            throw InvalidLogo::percentage();
        }

        $options = [
            'errorCorrection' => $this->correction($type, $overlay),
            'mode' => $forceKanji ? Mode::Kanji : Mode::Auto,
            'version' => $this->version,
            'eci' => $declared === null && ! $searchKanji ? Eci::number($encoding) : null,
            'boostErrorCorrection' => $type::boostErrorCorrection(),
            'kanji' => $searchKanji,
        ];

        $output = Rescue::from(
            ScanLimitExceeded::class,
            fn () => $this->output($data, $options, $type, $overlay, $brand),
            fn (Throwable $exceeded) => throw $eligible && ! $searchKanji && $exceeded instanceof ScanLimitExceeded ? ScanLimitExceeded::kanji($exceeded) : $exceeded,
        );

        if ($filename !== null) {
            file_put_contents($filename, $output);

            return null;
        }

        return class_exists(HtmlString::class) ? new HtmlString($output) : $output;
    }

    protected function searchable(string $text, string $encoding): bool
    {
        return ($encoding === 'ISO-8859-1' || Eci::number($encoding) === 26)
            && Config::current()->optimizeFor === Optimize::Size
            && Kanji::eligible($text);
    }

    protected function transcoded(string $text, string $encoding): string
    {
        $bytes = @iconv('UTF-8', $encoding, $text);

        return $bytes === false ? throw InvalidData::encoding($encoding) : $bytes;
    }

    /**
     * @param  class-string<DataType>  $type
     */
    protected function correction(string $type, ?Logo $overlay): ErrorCorrection
    {
        if ($overlay !== null) {
            return $type::errorCorrection() ?? ErrorCorrection::High;
        }

        if ($this->errorCorrection !== null) {
            return $this->errorCorrection;
        }

        if ($this->logo !== null) {
            return ErrorCorrection::High;
        }

        return $type::errorCorrection() ?? ErrorCorrection::Low;
    }

    /**
     * @param  Options  $options
     * @param  class-string<DataType>  $type
     */
    protected function output(string $data, array $options, string $type, ?Logo $overlay, ?Logo $brand): string
    {
        $layout = null;

        if ($brand !== null) {
            $branded = [...$options, 'errorCorrection' => ErrorCorrection::High];
            $layout = Rescue::from(
                DataTooLong::class,
                fn () => $this->layout($data, $branded, $type, $brand, optional: true),
            );
        }

        [$matrix, $style] = $layout ?? $this->layout($data, $options, $type, $overlay);

        return Renderers::for($this->format)->render($matrix, $style);
    }

    /**
     * @param  Options  $options
     * @param  class-string<DataType>  $type
     * @return ($optional is true ? array{Matrix, Style}|null : array{Matrix, Style})
     */
    protected function layout(string $data, array $options, string $type, ?Logo $typeLogo, bool $optional = false): ?array
    {
        $encoder = Encoders::make();
        $matrix = $encoder->encode($data, new EncodeOptions(...$options));
        $style = $this->styleFor($matrix, $type, $typeLogo);
        $natural = [$matrix, $style];
        $canGrow = $this->version === null && ($style->ignoreScanLimits || $matrix->errorCorrection === ErrorCorrection::High);

        if ($style->logo === null || (! $canGrow && ! $optional)) {
            return $natural;
        }

        $composer = new Composer;
        $limit = $canGrow ? $composer->maximumVersion($style) : $matrix->version;

        for ($version = $matrix->version; $version <= $limit; $version++) {
            if ($version > $matrix->version) {
                $options['version'] = $version;
                $matrix = $encoder->encode($data, new EncodeOptions(...$options));
                $style = $this->logo === null ? $style : $this->styleFor($matrix, $type, $typeLogo);
            }

            $knockout = Rescue::from(
                [ScanLimitExceeded::class, InvalidLogo::class],
                fn () => $composer->check($matrix, $style),
            );

            if ($knockout !== null) {
                return [$matrix, $style];
            }
        }

        return $optional ? null : $natural;
    }

    /**
     * @param  class-string<DataType>  $type
     */
    protected function styleFor(Matrix $matrix, string $type, ?Logo $typeLogo): Style
    {
        $module = $this->module();

        return new Style(
            size: $this->pixels,
            margin: $this->margin,
            module: $module,
            eye: $this->eyeShape($module),
            fill: new Fill(
                foreground: $this->gradient ?? $this->color ?? Color::black(),
                background: $this->backgroundColor ?? Color::white(),
                topLeft: $this->eyeColors[0] ?? null,
                topRight: $this->eyeColors[1] ?? null,
                bottomLeft: $this->eyeColors[2] ?? null,
            ),
            logo: $typeLogo ?? $this->scaledLogo($matrix),
            ignoreScanLimits: $this->ignoreScanLimits || $type::ignoreScanLimits(),
        );
    }

    protected function module(): ModuleShape
    {
        return match (true) {
            $this->style instanceof ModuleShape => $this->style,
            $this->style === DotModule::class => new DotModule($this->styleSize),
            $this->style === RoundedModule::class => new RoundedModule($this->styleSize / 2),
            default => new ($this->style),
        };
    }

    protected function eyeShape(ModuleShape $module): EyeShape
    {
        return match (true) {
            $this->eye === null => new ModuleEye($module),
            $this->eye instanceof EyeShape => $this->eye,
            default => new ($this->eye),
        };
    }

    protected function brand(DataType $payload): ?Logo
    {
        return $this->logo === null && in_array($this->errorCorrection, [null, ErrorCorrection::High], true) ? DataTypes::logoFor($payload) : null;
    }

    protected function scaledLogo(Matrix $matrix): ?Logo
    {
        return $this->logo?->scaled($this->logoPercentage * ($matrix->size + 2 * $this->margin) / $matrix->size / min(1, $this->logo->aspect()));
    }

    protected function rgba(int $red, int $green, int $blue, ?int $alpha = null): Color
    {
        if ($alpha !== null && ($alpha < 0 || $alpha > 100)) {
            throw InvalidColor::alpha($alpha);
        }

        return new Color($red, $green, $blue, $alpha === null ? 255 : (int) round($alpha * 255 / 100));
    }
}
