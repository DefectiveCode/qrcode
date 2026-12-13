<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\MeCard;
use DefectiveCode\QrCode\DataTypes\Calendar;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\DataTypes\PromptPay;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\DataTypes\EthereumToken;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;

class DataTypes
{
    public const array TYPES = [
        'mecard' => MeCard::class,
        'vcard' => VCard::class,
        'calendar' => Calendar::class,
        'epc' => EPC::class,
        'swissqrbill' => SwissQrBill::class,
        'pix' => Pix::class,
        'promptpay' => PromptPay::class,
        'emvco' => Emvco::class,
        'email' => Email::class,
        'phonenumber' => PhoneNumber::class,
        'sms' => SMS::class,
        'geo' => Geo::class,
        'wifi' => WiFi::class,
        'lightning' => Lightning::class,
        'onetimepassword' => OneTimePassword::class,
        'upi' => Upi::class,
        'crypto' => Crypto::class,
        'ethereumtoken' => EthereumToken::class,
        'btc' => BTC::class,
        'url' => Url::class,
    ];

    public const array CATCH_ALL = ['btc', 'url'];

    /**
     * @return class-string<DataType>|null
     */
    public static function named(string $name): ?string
    {
        return Config::current()->dataTypes[strtolower($name)] ?? null;
    }

    /**
     * @param  class-string<DataType>  $class
     */
    public static function register(string $name, string $class): void
    {
        Config::use(Config::current()->with(dataTypes: [...Config::current()->dataTypes, strtolower($name) => $class]));
    }

    public static function logoFor(DataType $type): ?Logo
    {
        $config = Config::current();
        $override = $config->typeLogoOverrides[$type->logoKey()] ?? null;

        return match (true) {
            $type::errorCorrection() !== null, ! $config->typeLogos, $override === false => null,
            $override instanceof Logo => $override,
            is_string($override) => Logo::fromPath($override),
            default => $type->logo(),
        };
    }

    public static function detect(string $text): ?DataType
    {
        $types = Config::current()->dataTypes;
        $order = [...array_diff(array_keys(self::TYPES), self::CATCH_ALL), ...array_keys(array_diff_key($types, self::TYPES)), ...self::CATCH_ALL];

        return collect($order)->lazy()->filter(fn (string $name) => isset($types[$name]))->map(fn (string $name) => $types[$name]::parse($text))->filter()->first();
    }
}
