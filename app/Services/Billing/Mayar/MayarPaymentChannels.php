<?php

namespace App\Services\Billing\Mayar;

use InvalidArgumentException;

final class MayarPaymentChannels
{
    public const DEFAULT_CHANNEL = 'qris';

    /**
     * Daftar resmi metode bayar Mayar V2 yang aktif di akun merchant Rinciin.
     *
     * Catatan API V2 (terverifikasi langsung terhadap GET /payment-channels & POST /invoices/create):
     * - qris, va/mandiri, va/bni, va/bsi, va/bri, ewallet/gopay, ewallet/dana, ewallet/shopeepay
     *   mengembalikan paymentDetail instrumen native langsung di halaman checkout Rinciin.
     * - ewallet/ovo, retail/alfamart, retail/indomaret, dan retail/bri (BRILink) aktif pada akun
     *   dan membuat invoice Mayar V2 (HTTP 200) dengan fallback otomatis ke halaman aman Mayar.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function catalog(): array
    {
        return [
            'qris' => [
                'code' => 'qris',
                'kind' => 'qris',
                'group' => 'Pembayaran Instan',
                'label' => 'QRIS',
                'short_label' => 'QRIS',
                'badge' => 'Instan',
                'subtitle' => 'GoPay, DANA, OVO, ShopeePay & m-Banking',
                'bank_code' => null,
                'accent' => '#EA580C',
                'grace_minutes' => 0,
                'enabled' => true,
            ],
            'ewallet/gopay' => [
                'code' => 'ewallet/gopay',
                'kind' => 'ewallet',
                'group' => 'E-Wallet',
                'label' => 'GoPay',
                'short_label' => 'GoPay',
                'badge' => 'Otomatis',
                'subtitle' => 'Bayar langsung lewat aplikasi GoPay / Gojek',
                'bank_code' => 'GOPAY',
                'accent' => '#00AED6',
                'grace_minutes' => 15,
                'enabled' => true,
            ],
            'ewallet/dana' => [
                'code' => 'ewallet/dana',
                'kind' => 'ewallet',
                'group' => 'E-Wallet',
                'label' => 'DANA',
                'short_label' => 'DANA',
                'badge' => 'Otomatis',
                'subtitle' => 'Bayar instan lewat dompet digital DANA',
                'bank_code' => 'DANA',
                'accent' => '#118EEA',
                'grace_minutes' => 15,
                'enabled' => true,
            ],
            'ewallet/shopeepay' => [
                'code' => 'ewallet/shopeepay',
                'kind' => 'ewallet',
                'group' => 'E-Wallet',
                'label' => 'ShopeePay',
                'short_label' => 'ShopeePay',
                'badge' => 'Otomatis',
                'subtitle' => 'QR ShopeePay atau buka aplikasi ShopeePay',
                'bank_code' => 'SHOPEEPAY',
                'accent' => '#EE4D2D',
                'grace_minutes' => 15,
                'enabled' => true,
            ],
            'ewallet/ovo' => [
                'code' => 'ewallet/ovo',
                'kind' => 'ewallet',
                'group' => 'E-Wallet',
                'label' => 'OVO',
                'short_label' => 'OVO',
                'badge' => 'Otomatis',
                'subtitle' => 'Bayar pakai nomor OVO via Halaman Aman Mayar',
                'bank_code' => 'OVO',
                'accent' => '#4C3494',
                'grace_minutes' => 15,
                'enabled' => true,
            ],
            'va/mandiri' => [
                'code' => 'va/mandiri',
                'kind' => 'virtual_account',
                'group' => 'Transfer Virtual Account',
                'label' => 'Bank Transfer Mandiri',
                'short_label' => 'Mandiri VA',
                'badge' => 'Otomatis',
                'subtitle' => "Livin' by Mandiri atau ATM Mandiri",
                'bank_code' => 'MANDIRI',
                'accent' => '#003D79',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'va/bni' => [
                'code' => 'va/bni',
                'kind' => 'virtual_account',
                'group' => 'Transfer Virtual Account',
                'label' => 'Bank Transfer BNI',
                'short_label' => 'BNI VA',
                'badge' => 'Otomatis',
                'subtitle' => 'wondr, BNI Mobile atau ATM BNI',
                'bank_code' => 'BNI',
                'accent' => '#E55300',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'va/bsi' => [
                'code' => 'va/bsi',
                'kind' => 'virtual_account',
                'group' => 'Transfer Virtual Account',
                'label' => 'Bank Transfer BSI',
                'short_label' => 'BSI VA',
                'badge' => 'Otomatis',
                'subtitle' => 'BYOND by BSI, BSI Mobile atau ATM BSI',
                'bank_code' => 'BSI',
                'accent' => '#00A39D',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'va/bri' => [
                'code' => 'va/bri',
                'kind' => 'virtual_account',
                'group' => 'Transfer Virtual Account',
                'label' => 'Bank Transfer BRI',
                'short_label' => 'BRI VA',
                'badge' => 'Otomatis',
                'subtitle' => 'BRImo atau ATM BRI',
                'bank_code' => 'BRI',
                'accent' => '#00529C',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'retail/alfamart' => [
                'code' => 'retail/alfamart',
                'kind' => 'retail',
                'group' => 'Gerai Retail & Agen',
                'label' => 'Retail Alfamart',
                'short_label' => 'Alfamart',
                'badge' => 'Kasir',
                'subtitle' => 'Bayar tunai di kasir Alfamart terdekat',
                'bank_code' => 'ALFAMART',
                'accent' => '#D9232E',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'retail/indomaret' => [
                'code' => 'retail/indomaret',
                'kind' => 'retail',
                'group' => 'Gerai Retail & Agen',
                'label' => 'Retail Indomaret',
                'short_label' => 'Indomaret',
                'badge' => 'Kasir',
                'subtitle' => 'Bayar tunai di kasir Indomaret terdekat',
                'bank_code' => 'INDOMARET',
                'accent' => '#005BAC',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
            'retail/bri' => [
                'code' => 'retail/bri',
                'kind' => 'retail',
                'group' => 'Gerai Retail & Agen',
                'label' => 'Agen BRILink',
                'short_label' => 'BRILink',
                'badge' => 'Agen',
                'subtitle' => 'Bayar langsung lewat Agen BRILink terdekat',
                'bank_code' => 'BRILINK',
                'accent' => '#0857C3',
                'grace_minutes' => 60,
                'enabled' => true,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function activeChannels(): array
    {
        return array_values(array_filter(
            self::catalog(),
            static fn (array $item): bool => (bool) ($item['enabled'] ?? false)
        ));
    }

    /**
     * @return list<string>
     */
    public static function activeCodes(): array
    {
        return array_map(
            static fn (array $item): string => (string) $item['code'],
            self::activeChannels()
        );
    }

    public static function isValid(string $code): bool
    {
        $normalized = strtolower(trim($code));

        return in_array($normalized, self::activeCodes(), true);
    }

    public static function normalizeOrFail(string $code): string
    {
        $normalized = strtolower(trim($code));
        if (! self::isValid($normalized)) {
            throw new InvalidArgumentException("Metode pembayaran \"{$code}\" tidak tersedia.");
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(?string $code): ?array
    {
        $normalized = strtolower(trim((string) $code));

        return self::catalog()[$normalized] ?? null;
    }

    public static function labelFor(?string $code): string
    {
        return (string) (self::find($code)['label'] ?? strtoupper((string) ($code ?: 'QRIS')));
    }

    public static function graceMinutesFor(?string $code): int
    {
        return (int) (self::find($code)['grace_minutes'] ?? 0);
    }

    public static function isVirtualAccount(?string $code): bool
    {
        return str_starts_with(strtolower(trim((string) $code)), 'va/');
    }
}
