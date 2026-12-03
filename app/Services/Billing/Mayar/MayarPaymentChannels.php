<?php

namespace App\Services\Billing\Mayar;

use InvalidArgumentException;

final class MayarPaymentChannels
{
    public const DEFAULT_CHANNEL = 'qris';

    /**
     * Daftar resmi metode bayar native yang aktif terverifikasi di API Mayar V2 akun Rinciin.
     *
     * Catatan: outlet/alfamart ada di enum docs create.md tetapi API mengembalikan 400 disabled pada
     * akun saat ini, sehingga hanya diaktifkan jika MAYAR_ENABLE_OUTLET_ALFAMART=true.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function catalog(): array
    {
        $channels = [
            'qris' => [
                'code' => 'qris',
                'kind' => 'qris',
                'group' => 'QRIS Instan',
                'label' => 'QRIS',
                'short_label' => 'QRIS',
                'badge' => 'Instan',
                'subtitle' => 'GoPay, DANA, OVO, ShopeePay & m-Banking',
                'bank_code' => null,
                'accent' => '#EA580C',
                'grace_minutes' => 0,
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
            'outlet/alfamart' => [
                'code' => 'outlet/alfamart',
                'kind' => 'retail',
                'group' => 'Gerai Retail',
                'label' => 'Retail Alfamart',
                'short_label' => 'Alfamart',
                'badge' => 'Kasir',
                'subtitle' => 'Bayar tunai di kasir Alfamart terdekat',
                'bank_code' => 'ALFAMART',
                'accent' => '#D9232E',
                'grace_minutes' => 60,
                'enabled' => (bool) config('services.qris.mayar.enable_alfamart', false),
            ],
        ];

        return $channels;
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
