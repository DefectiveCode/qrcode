<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use DateTimeInterface;
use BadMethodCallException;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Shared\Mode;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Encoder\Render\Modules;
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
 * @method HtmlString|string|null geo(int|float|string $latitude, int|float|string $longitude)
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
    public const array ECI = [
        'ISO8859_1' => 1,
        'ISO-8859-2' => 4,
        'ISO8859_2' => 4,
        'ISO-8859-3' => 5,
        'ISO8859_3' => 5,
        'ISO-8859-4' => 6,
        'ISO8859_4' => 6,
        'ISO-8859-5' => 7,
        'ISO8859_5' => 7,
        'ISO-8859-6' => 8,
        'ISO8859_6' => 8,
        'ISO-8859-7' => 9,
        'ISO8859_7' => 9,
        'ISO-8859-8' => 10,
        'ISO8859_8' => 10,
        'ISO-8859-9' => 11,
        'ISO8859_9' => 11,
        'ISO-8859-10' => 12,
        'ISO8859_10' => 12,
        'ISO-8859-11' => 13,
        'ISO8859_11' => 13,
        'ISO-8859-12' => 14,
        'ISO8859_12' => 14,
        'ISO-8859-13' => 15,
        'ISO8859_13' => 15,
        'ISO-8859-14' => 16,
        'ISO8859_14' => 16,
        'ISO-8859-15' => 17,
        'ISO8859_15' => 17,
        'ISO-8859-16' => 18,
        'ISO8859_16' => 18,
        'SJIS' => 20,
        'SHIFT_JIS' => 20,
        'CP1250' => 21,
        'WINDOWS-1250' => 21,
        'CP1251' => 22,
        'WINDOWS-1251' => 22,
        'CP1252' => 23,
        'WINDOWS-1252' => 23,
        'CP1256' => 24,
        'WINDOWS-1256' => 24,
        'UNICODE_BIG_UNMARKED' => 25,
        'UTF-16BE' => 25,
        'UNICODEBIG' => 25,
        'UTF8' => 26,
        'UTF-8' => 26,
        'ASCII' => 27,
        'US-ASCII' => 27,
        'BIG5' => 28,
        'GB18030' => 29,
        'GB2312' => 29,
        'EUC_CN' => 29,
        'GBK' => 29,
        'EUC_KR' => 30,
        'EUC-KR' => 30,
    ];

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

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): HtmlString|string|null
    {
        $type = DataTypes::named($method) ?? throw new BadMethodCallException(sprintf('Call to undefined method %s::%s()', static::class, $method));
        $overlay = $type::overlay();

        if ($overlay !== null && $this->logo !== null) {
            throw InvalidLogo::mandated($type);
        }

        $payload = new $type(...$arguments);

        return $this->render((string) $payload, $type::encoding() ?? $this->encoding, $type::errorCorrection(), $overlay ?? $this->brand($payload), $overlay !== null, null);
    }

    public function generate(string $text, ?string $filename = null): HtmlString|string|null
    {
        return $this->render($text, $this->encoding, null, null, false, $filename);
    }

    public function merge(string $filepath, float $percentage = .2, bool $absolute = false): self
    {
        $path = function_exists('base_path') && ! $absolute ? base_path().$filepath : $filepath;

        return $this->mergeString(str_contains($path, '://') ? RemoteImage::fetch($path) : Bitmap::read($path), $percentage);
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

    protected function render(string $text, string $encoding, ?ErrorCorrection $preferred, ?Logo $typeLogo, bool $mandated, ?string $filename): HtmlString|string|null
    {
        $bytes = @iconv('UTF-8', $encoding, $text);

        if ($bytes === false) {
            throw InvalidData::encoding($encoding);
        }

        $kanji = $encoding === 'SHIFT-JIS' && $this->kanji($bytes);
        $data = $kanji ? $text : $bytes;
        $options = [
            'errorCorrection' => ($mandated ? $preferred : $this->errorCorrection) ?? ($this->logo === null && $typeLogo === null ? $preferred ?? ErrorCorrection::Low : ErrorCorrection::High),
            'boostErrorCorrection' => ! $mandated,
            'mode' => $kanji ? Mode::Kanji : Mode::Auto,
            'eci' => $encoding === $this->encoding ? self::ECI[$encoding] ?? null : null,
            'version' => $this->version,
        ];
        $matrix = $this->grown($data, $options, $typeLogo, $mandated, Encoders::make()->encode($data, new EncodeOptions(...$options)));
        $output = Renderers::for($this->format)->render($matrix, $this->styleFor($matrix, $typeLogo, $mandated));

        if ($filename !== null) {
            file_put_contents($filename, $output);

            return null;
        }

        return class_exists(HtmlString::class) ? new HtmlString($output) : $output;
    }

    /**
     * @param  array{errorCorrection: ErrorCorrection, boostErrorCorrection: bool, mode: Mode, eci: ?int, version: ?int}  $options
     */
    protected function grown(string $data, array $options, ?Logo $typeLogo, bool $mandated, Matrix $matrix): Matrix
    {
        if ($this->version !== null || (! $mandated && (($this->logo === null && $typeLogo === null) || $matrix->errorCorrection !== ErrorCorrection::High))) {
            return $matrix;
        }

        return LazyCollection::range($matrix->version, max($matrix->version, $this->cap($mandated)))
            ->map(fn (int $version) => $version === $matrix->version ? $matrix : Encoders::make()->encode($data, new EncodeOptions(...[...$options, 'version' => $version])))
            ->first(fn (Matrix $candidate) => Rescue::from([ScanLimitExceeded::class, InvalidLogo::class], fn () => (bool) (new Composer)->compose($candidate, $this->styleFor($candidate, $typeLogo, $mandated)), false))
            ?? $matrix;
    }

    protected function cap(bool $mandated): int
    {
        $module = $this->module();

        return $mandated ? 40 : min(Composer::LOGO_SCAN_LIMITS[$module::class] ?? 40, Composer::SCAN_LIMITS[$module::class] ?? 40);
    }

    protected function styleFor(Matrix $matrix, ?Logo $typeLogo, bool $mandated): Style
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
            mandatedLogo: $mandated,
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
        if ($this->logo === null) {
            return null;
        }

        if ($this->logoPercentage > 1) {
            throw InvalidLogo::percentage();
        }

        return new Logo($this->logo->image, scale: $this->logoPercentage * ($matrix->size + 2 * $this->margin) / $matrix->size / min(1, $this->logo->aspect()));
    }

    protected function rgba(int $red, int $green, int $blue, ?int $alpha = null): Color
    {
        if ($alpha !== null && ($alpha < 0 || $alpha > 100)) {
            throw InvalidColor::alpha($alpha);
        }

        return new Color($red, $green, $blue, $alpha === null ? 255 : (int) round($alpha * 255 / 100));
    }

    protected function kanji(string $bytes): bool
    {
        return preg_match('/^(?:[\x81-\x9F\xE0-\xEB].)+$/sD', $bytes) === 1;
    }
}
