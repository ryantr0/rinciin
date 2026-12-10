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

    public static function platformMeta(?string $code): array
    {
        $key = $code ?: 'offline';
        $options = self::platformOptions();

        return $options[$key] ?? $options['offline'];
    }

    public function platformLabel(): string
    {
        return self::platformMeta($this->platform_code)['name'];
    }

    public function platformLogo(): string
    {
        return self::platformMeta($this->platform_code)['logo'];
    }

    public function resolvedTimeLabel(): string
    {
        $explicit = $this->sale_time ?? $this->transacted_time ?? null;
        if (is_string($explicit) && preg_match('/^\d{2}:\d{2}/', $explicit) === 1) {
            return substr($explicit, 0, 5);
        }

        if ($this->created_at !== null) {
            return $this->created_at->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i');
        }

        return '-';
    }
}
