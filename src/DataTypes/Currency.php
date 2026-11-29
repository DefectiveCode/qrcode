<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\DataTypes\Checksums\Base58;
use DefectiveCode\QrCode\DataTypes\Checksums\Bech32;
use DefectiveCode\QrCode\DataTypes\Checksums\Keccak;
use DefectiveCode\QrCode\DataTypes\Checksums\CashAddr;

enum Currency: string
{
    case Bitcoin = 'bitcoin';
    case Litecoin = 'litecoin';
    case Dogecoin = 'dogecoin';
    case BitcoinCash = 'bitcoincash';
    case Ethereum = 'ethereum';
    case Polygon = 'polygon';
    case BnbSmartChain = 'bnb';
    case Arbitrum = 'arbitrum';
    case Optimism = 'optimism';
    case Base = 'base';
    case Avalanche = 'avalanche';
    case Monero = 'monero';
    case Solana = 'solana';

    public const array MONERO = [18 => 69, 19 => 77, 42 => 69];

    public function scheme(): string
    {
        return $this->evm() ? 'ethereum' : $this->value;
    }

    public function chainId(): ?int
    {
        return match ($this) {
            self::Polygon => 137,
            self::BnbSmartChain => 56,
            self::Arbitrum => 42161,
            self::Optimism => 10,
            self::Base => 8453,
            self::Avalanche => 43114,
            default => null,
        };
    }

    public function evm(): bool
    {
        return in_array($this, [self::Ethereum, self::Polygon, self::BnbSmartChain, self::Arbitrum, self::Optimism, self::Base, self::Avalanche], true);
    }

    public function decimals(): int
    {
        return match (true) {
            $this->evm() => 18,
            $this === self::Monero => 12,
            $this === self::Solana => 9,
            default => 8,
        };
    }

    /**
     * @return array{amount: string, label: ?string, message: ?string}
     */
    public function keys(): array
    {
        return match (true) {
            $this->evm() => ['amount' => 'value', 'label' => null, 'message' => null],
            $this === self::Monero => ['amount' => 'tx_amount', 'label' => 'recipient_name', 'message' => 'tx_description'],
            default => ['amount' => 'amount', 'label' => 'label', 'message' => 'message'],
        };
    }

    public function valid(string $address): bool
    {
        return match ($this) {
            self::Bitcoin => self::base58($address, [0x00, 0x05]) || Bech32::witness('bc', $address) !== null,
            self::Litecoin => self::base58($address, [48, 50, 5]) || Bech32::witness('ltc', $address) !== null,
            self::Dogecoin => self::base58($address, [30, 22]),
            self::BitcoinCash => strlen($address) <= 128 && CashAddr::valid('bitcoincash', (string) preg_replace('/^bitcoincash:/i', '', $address)),
            self::Monero => self::monero($address),
            self::Solana => strlen($address) <= 44 && strlen((string) Base58::decode($address)) === 32,
            self::Ethereum, self::Polygon, self::BnbSmartChain, self::Arbitrum, self::Optimism, self::Base, self::Avalanche => self::hex($address),
        };
    }

    public function normalised(string $address): string
    {
        return match ($this) {
            self::Bitcoin => Bech32::witness('bc', $address) === null ? $address : strtolower($address),
            self::Litecoin => Bech32::witness('ltc', $address) === null ? $address : strtolower($address),
            self::BitcoinCash => strtolower((string) preg_replace('/^bitcoincash:/i', '', $address)),
            self::Ethereum, self::Polygon, self::BnbSmartChain, self::Arbitrum, self::Optimism, self::Base, self::Avalanche => self::eip55($address),
            default => $address,
        };
    }

    public static function eip55(string $address): string
    {
        $hex = str_split(strtolower(substr($address, 2)));
        $hash = bin2hex(Keccak::hash256(implode($hex)));

        return '0x'.implode(array_map(fn (string $character, int $index) => hexdec($hash[$index]) >= 8 ? strtoupper($character) : $character, $hex, array_keys($hex)));
    }

    /**
     * @param  list<int>  $versions
     */
    protected static function base58(string $address, array $versions): bool
    {
        $payload = strlen($address) <= 35 ? Base58::check($address) : null;

        return $payload !== null && strlen($payload) === 21 && in_array(ord($payload[0]), $versions, true);
    }

    protected static function monero(string $address): bool
    {
        $bytes = in_array(strlen($address), [95, 106], true) ? Base58::monero($address) : null;

        return $bytes !== null
            && (self::MONERO[ord($bytes[0])] ?? null) === strlen($bytes)
            && substr(Keccak::hash256(substr($bytes, 0, -4)), 0, 4) === substr($bytes, -4);
    }

    protected static function hex(string $address): bool
    {
        $hex = substr($address, 2);

        return preg_match('/^0x[0-9a-fA-F]{40}$/D', $address) === 1 && (strtolower($hex) === $hex || strtoupper($hex) === $hex || self::eip55($address) === $address);
    }
}
