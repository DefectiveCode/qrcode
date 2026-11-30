<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Laravel\Facades;

use DateTimeInterface;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;
use Illuminate\Support\Facades\Facade;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

/**
 * @method static HtmlString|string|null generate(string $text, ?string $filename = null)
 * @method static Generator merge(string $filepath, float $percentage = 0.2, bool $absolute = false)
 * @method static Generator mergeString(string $content, float $percentage = 0.2)
 * @method static Generator size(int $pixels)
 * @method static Generator format(string $format)
 * @method static Generator color(int $red, int $green, int $blue, ?int $alpha = null)
 * @method static Generator backgroundColor(int $red, int $green, int $blue, ?int $alpha = null)
 * @method static Generator eyeColor(int $eyeNumber, int $innerRed, int $innerGreen, int $innerBlue, int $outterRed = 0, int $outterGreen = 0, int $outterBlue = 0)
 * @method static Generator gradient(int|float|string $startRed, int|float|string $startGreen, int|float|string $startBlue, int|float|string $endRed, int|float|string $endGreen, int|float|string $endBlue, string $type)
 * @method static Generator eye(string|EyeShape $style)
 * @method static Generator style(string|ModuleShape $style, float $size = 0.5)
 * @method static Generator encoding(string $encoding)
 * @method static Generator kanji(bool $enabled = true)
 * @method static Generator errorCorrection(string $errorCorrection)
 * @method static Generator margin(int $margin)
 * @method static Generator version(int $version)
 * @method static Generator ignoreScanLimits(bool $ignore = true)
 * @method static HtmlString|string|null meCard(string $firstName, string $lastName, ?string $organization = null, ?string $title = null, list<string> $phones = [], list<string> $emails = [], ?string $url = null, ?string $address = null, ?string $note = null)
 * @method static HtmlString|string|null vCard(string $firstName, string $lastName, ?string $organization = null, ?string $title = null, list<string> $phones = [], list<string> $emails = [], ?string $url = null, ?string $address = null, ?string $note = null)
 * @method static HtmlString|string|null calendar(string $summary, DateTimeInterface $start, ?DateTimeInterface $end = null, ?string $location = null, ?string $description = null, ?string $url = null)
 * @method static HtmlString|string|null EPC(string $name, string $iban, ?string $bic = null, int|float|string|null $amount = null, ?string $purpose = null, ?string $reference = null, ?string $text = null, ?string $information = null)
 * @method static HtmlString|string|null swissQrBill(string $iban, Address $creditor, string $currency = 'CHF', int|float|string|null $amount = null, ?Address $debtor = null, ?string $reference = null, ?string $message = null, ?string $billInformation = null)
 * @method static HtmlString|string|null pix(string $key, string $name, string $city, int|float|string|null $amount = null, ?string $txid = null, ?string $description = null, bool $singleUse = false)
 * @method static HtmlString|string|null promptPay(string $account, int|float|string|null $amount = null)
 * @method static HtmlString|string|null emvco(array<int|string, string|array<int|string, string>> $tags)
 * @method static HtmlString|string|null email(?string $address = null, int|float|string|null $subject = null, int|float|string|null $body = null)
 * @method static HtmlString|string|null phoneNumber(int|string $number)
 * @method static HtmlString|string|null SMS(int|string|null $phoneNumber = null, int|float|string|null $message = null)
 * @method static HtmlString|string|null geo(int|float|string $latitude, int|float|string $longitude, int|float|string|null $altitude = null, int|float|string|null $uncertainty = null)
 * @method static HtmlString|string|null wiFi(array{ssid?: int|string|null, encryption?: int|string|null, password?: int|string|null, hidden?: bool|int|string|null, eap?: ?string, anonymousIdentity?: int|string|null, identity?: int|string|null, phase2?: ?string, transitionDisable?: int|string|null} $config = [])
 * @method static HtmlString|string|null lightning(string $invoice, ?string $fallback = null)
 * @method static HtmlString|string|null oneTimePassword(string $secret, string $account, ?string $issuer = null, string $algorithm = 'SHA1', int $digits = 6, int $period = 30, ?int $counter = null)
 * @method static HtmlString|string|null upi(string $address, string $name, int|float|string|null $amount = null, ?string $note = null, ?string $reference = null, ?string $merchantCode = null)
 * @method static HtmlString|string|null crypto(Currency $currency, string $address, int|float|string|null $amount = null, ?string $label = null, ?string $message = null)
 * @method static HtmlString|string|null ethereumToken(string $token, string $recipient, int|string $amount, int $decimals, Currency $chain = Currency::Ethereum)
 * @method static HtmlString|string|null BTC(int|string $address, int|float|string|null $amount = null, array{label?: int|float|string|null, message?: int|float|string|null, returnAddress?: ?string} $options = [])
 * @method static HtmlString|string|null url(string $url, array<string, int|float|string> $query = [])
 */
class QrCode extends Facade
{
    protected static $cached = false;

    protected static function getFacadeAccessor(): string
    {
        return 'qrcode';
    }
}
