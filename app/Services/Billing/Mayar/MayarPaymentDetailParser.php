<?php

namespace App\Services\Billing\Mayar;

use Carbon\CarbonImmutable;

final class MayarPaymentDetailParser
{
    /**
     * Skema URL e-wallet yang diizinkan agar redirect / link pembayaran terhindar dari XSS skema berbahaya.
     *
     * @var list<string>
     */
    private const ALLOWED_SCHEMES = [
        'https',
        'dana',
        'gojek',
        'ovo',
        'linkaja',
        'jenius',
        'shopee',
        'shopeeid',
    ];

    /**
     * Normalisasi paymentDetail dari respons create Mayar V2 tanpa pernah melempar exception.
     *
     * @return array<string, mixed>|null
     */
    public static function parseFresh(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $type = strtoupper(trim((string) ($raw['type'] ?? '')));

        return match ($type) {
            'QR_CODE' => self::parseQris($raw),
            'VIRTUAL_ACCOUNT' => self::parseVirtualAccount($raw),
            'EWALLET' => self::parseEwallet($raw),
            'OVER_THE_COUNTER', 'RETAIL_OUTLET', 'OUTLET' => self::parseRetail($raw),
            default => null,
        };
    }

    /**
     * Validasi ulang objek tersimpan di DB sebelum dirender (never trust stored provider state blindly).
     *
     * @return array<string, mixed>|null
     */
    public static function readStored(mixed $stored): ?array
    {
        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : null;
        }

        if (! is_array($stored)) {
            return null;
        }

        $kind = strtolower(trim((string) ($stored['kind'] ?? '')));

        return match ($kind) {
            'qris' => self::validateQrisStored($stored),
            'virtual_account' => self::validateVaStored($stored),
            'ewallet' => self::validateEwalletStored($stored),
            'retail' => self::validateRetailStored($stored),
            default => null,
        };
    }

    /**
     * API V2 GET /transactions/{id} kadang mengembalikan extraData sebagai JSON string, bukan object.
     *
     * @return array<string, mixed>
     */
    public static function decodeExtraData(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $trim = trim($raw);
            if ($trim !== '' && str_starts_with($trim, '{')) {
                $decoded = json_decode($trim, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    public static function safeActionUrl(mixed $value): ?string
    {
        $url = self::nonEmptyText($value);
        if ($url === null) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, self::ALLOWED_SCHEMES, true) ? $url : null;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>|null
     */
    private static function parseQris(array $raw): ?array
    {
        $qrNode = is_array($raw['qr_code'] ?? null) ? $raw['qr_code'] : [];
        $props = is_array($qrNode['channel_properties'] ?? null) ? $qrNode['channel_properties'] : [];

        $qrString = self::nonEmptyText($props['qr_string'] ?? $props['qrString'] ?? null);
        if ($qrString === null) {
            return null;
        }

        return [
            'kind' => 'qris',
            'qr_string' => $qrString,
            'expires_at' => self::isoMoment($props['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>|null
     */
    private static function parseVirtualAccount(array $raw): ?array
    {
        $vaNode = is_array($raw['virtual_account'] ?? null) ? $raw['virtual_account'] : [];
        $props = is_array($vaNode['channel_properties'] ?? null) ? $vaNode['channel_properties'] : [];

        $bank = self::nonEmptyText($vaNode['channel_code'] ?? null);
        $vaNumber = self::nonEmptyText($props['virtual_account_number'] ?? null);

        if ($bank === null || $vaNumber === null) {
            return null;
        }

        return [
            'kind' => 'virtual_account',
            'bank' => strtoupper($bank),
            'account_number' => $vaNumber,
            'account_name' => self::nonEmptyText($props['customer_name'] ?? null),
            'expires_at' => self::isoMoment($props['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>|null
     */
    private static function parseEwallet(array $raw): ?array
    {
        $wallet = is_array($raw['ewallet'] ?? null) ? $raw['ewallet'] : [];
        $props = is_array($wallet['channel_properties'] ?? null) ? $wallet['channel_properties'] : [];
        $channel = self::nonEmptyText($wallet['channel_code'] ?? null);

        if ($channel === null) {
            return null;
        }

        $links = [];
        $qrString = null;

        foreach ((array) ($raw['actions'] ?? []) as $action) {
            if (! is_array($action)) {
                continue;
            }

            $qrString ??= self::nonEmptyText($action['qr_code'] ?? null);
            $urlType = strtolower(trim((string) ($action['url_type'] ?? '')));
            $safeUrl = self::safeActionUrl($action['url'] ?? null);

            if ($safeUrl !== null && in_array($urlType, ['web', 'mobile', 'deeplink'], true)) {
                $links[] = [
                    'kind' => $urlType,
                    'url' => $safeUrl,
                ];
            }
        }

        if ($links === [] && $qrString === null) {
            return null;
        }

        return [
            'kind' => 'ewallet',
            'channel' => strtoupper($channel),
            'links' => $links,
            'qr_string' => $qrString,
            'expires_at' => self::isoMoment($props['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>|null
     */
    private static function parseRetail(array $raw): ?array
    {
        $otc = is_array($raw['over_the_counter'] ?? null)
            ? $raw['over_the_counter']
            : (is_array($raw['retail_outlet'] ?? null) ? $raw['retail_outlet'] : []);
        $props = is_array($otc['channel_properties'] ?? null) ? $otc['channel_properties'] : $otc;

        $outlet = self::nonEmptyText($otc['channel_code'] ?? $props['retail_outlet_name'] ?? null);
        $paymentCode = self::nonEmptyText($props['payment_code'] ?? $otc['payment_code'] ?? null);

        if ($outlet === null || $paymentCode === null) {
            return null;
        }

        return [
            'kind' => 'retail',
            'outlet' => strtoupper($outlet),
            'payment_code' => $paymentCode,
            'customer_name' => self::nonEmptyText($props['customer_name'] ?? null),
            'expires_at' => self::isoMoment($props['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $stored
     * @return array<string, mixed>|null
     */
    private static function validateQrisStored(array $stored): ?array
    {
        $qr = self::nonEmptyText($stored['qr_string'] ?? null);
        if ($qr === null) {
            return null;
        }

        return [
            'kind' => 'qris',
            'qr_string' => $qr,
            'expires_at' => self::isoMoment($stored['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $stored
     * @return array<string, mixed>|null
     */
    private static function validateVaStored(array $stored): ?array
    {
        $bank = self::nonEmptyText($stored['bank'] ?? null);
        $number = self::nonEmptyText($stored['account_number'] ?? null);
        if ($bank === null || $number === null) {
            return null;
        }

        return [
            'kind' => 'virtual_account',
            'bank' => strtoupper($bank),
            'account_number' => $number,
            'account_name' => self::nonEmptyText($stored['account_name'] ?? null),
            'expires_at' => self::isoMoment($stored['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $stored
     * @return array<string, mixed>|null
     */
    private static function validateEwalletStored(array $stored): ?array
    {
        $channel = self::nonEmptyText($stored['channel'] ?? null);
        if ($channel === null) {
            return null;
        }

        $safeLinks = [];
        foreach ((array) ($stored['links'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $kind = strtolower(trim((string) ($entry['kind'] ?? '')));
            $url = self::safeActionUrl($entry['url'] ?? null);
            if ($url !== null && in_array($kind, ['web', 'mobile', 'deeplink'], true)) {
                $safeLinks[] = ['kind' => $kind, 'url' => $url];
            }
        }

        $qrString = self::nonEmptyText($stored['qr_string'] ?? null);
        if ($safeLinks === [] && $qrString === null) {
            return null;
        }

        return [
            'kind' => 'ewallet',
            'channel' => strtoupper($channel),
            'links' => $safeLinks,
            'qr_string' => $qrString,
            'expires_at' => self::isoMoment($stored['expires_at'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $stored
     * @return array<string, mixed>|null
     */
    private static function validateRetailStored(array $stored): ?array
    {
        $outlet = self::nonEmptyText($stored['outlet'] ?? null);
        $paymentCode = self::nonEmptyText($stored['payment_code'] ?? null);
        if ($outlet === null || $paymentCode === null) {
            return null;
        }

        return [
            'kind' => 'retail',
            'outlet' => strtoupper($outlet),
            'payment_code' => $paymentCode,
            'customer_name' => self::nonEmptyText($stored['customer_name'] ?? null),
            'expires_at' => self::isoMoment($stored['expires_at'] ?? null),
        ];
    }

    private static function nonEmptyText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private static function isoMoment(mixed $value): ?string
    {
        if (is_int($value) || (is_numeric($value) && ! is_string($value))) {
            $ms = (int) $value;
            if ($ms <= 0) {
                return null;
            }

            return CarbonImmutable::createFromTimestampMsUTC($ms)->toIso8601String();
        }

        $raw = self::nonEmptyText($value);
        if ($raw === null) {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw)->utc()->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }
}
