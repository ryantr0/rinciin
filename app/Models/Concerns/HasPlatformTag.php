<?php

namespace App\Models\Concerns;

trait HasPlatformTag
{
    /**
     * Daftar lengkap platform/sumber resmi Rinciin.
     *
     * @return array<string, array{code: string, name: string, logo: string}>
     */
    public static function platformOptions(): array
    {
        return [
            'offline' => [
                'code' => 'offline',
                'name' => 'Offline / Warung',
                'logo' => '/images/platforms/warung_icon.svg',
            ],
            'shopeefood' => [
                'code' => 'shopeefood',
                'name' => 'ShopeeFood',
                'logo' => '/images/platforms/shopeefood_icon.svg',
            ],
            'grabfood' => [
                'code' => 'grabfood',
                'name' => 'GrabFood',
                'logo' => '/images/platforms/grabfood_green.png',
            ],
            'gofood' => [
                'code' => 'gofood',
                'name' => 'GoFood',
                'logo' => '/images/platforms/gofood_icon.svg',
            ],
            'maxim' => [
                'code' => 'maxim',
                'name' => 'Maxim Food',
                'logo' => '/images/platforms/maxim_badge.png',
            ],
            'umum' => [
                'code' => 'umum',
                'name' => 'Umum / Lainnya',
                'logo' => '/images/platforms/warung_icon.svg',
            ],
        ];
    }

    /**
     * 5 saluran penjualan resmi (4 platform delivery + Offline / Warung).
     *
     * @return array<string, array{code: string, name: string, logo: string}>
     */
    public static function salesPlatformOptions(): array
    {
        $all = self::platformOptions();

        return [
            'shopeefood' => $all['shopeefood'],
            'grabfood' => $all['grabfood'],
            'gofood' => $all['gofood'],
            'maxim' => $all['maxim'],
            'offline' => $all['offline'],
        ];
    }

    public function platformLabel(): string
    {
        $code = $this->platform_code ?: 'offline';

        return self::platformOptions()[$code]['name'] ?? 'Offline / Warung';
    }

    public function platformLogo(): string
    {
        $code = $this->platform_code ?: 'offline';

        return self::platformOptions()[$code]['logo'] ?? '/images/platforms/warung_icon.svg';
    }
}
