<?php

namespace App\Support;

use App\Models\AppSetting;

class RinciinPixels
{
    /**
     * @return array{
     *   meta_pixel_id: string,
     *   ga4_measurement_id: string,
     *   google_ads_id: string,
     *   google_ads_signup_label: string,
     *   google_ads_purchase_label: string,
     *   tiktok_pixel_id: string,
     *   any_enabled: bool,
     * }
     */
    public static function config(): array
    {
        $meta = self::sanitizeMetaId((string) AppSetting::getValue('meta_pixel_id', ''));
        $ga4 = self::sanitizeGa4Id((string) AppSetting::getValue('ga4_measurement_id', ''));
        $gAds = self::sanitizeGoogleAdsId((string) AppSetting::getValue('google_ads_id', ''));
        $gAdsSignup = self::sanitizeLabel((string) AppSetting::getValue('google_ads_signup_label', ''));
        $gAdsPurchase = self::sanitizeLabel((string) AppSetting::getValue('google_ads_purchase_label', ''));
        $tiktok = self::sanitizeTiktokId((string) AppSetting::getValue('tiktok_pixel_id', ''));

        return [
            'meta_pixel_id' => $meta,
            'ga4_measurement_id' => $ga4,
            'google_ads_id' => $gAds,
            'google_ads_signup_label' => $gAdsSignup,
            'google_ads_purchase_label' => $gAdsPurchase,
            'tiktok_pixel_id' => $tiktok,
            'any_enabled' => $meta !== '' || $ga4 !== '' || $gAds !== '' || $tiktok !== '',
        ];
    }

    public static function sanitizeMetaId(string $raw): string
    {
        $clean = trim($raw);

        return preg_match('/^\d{8,20}$/', $clean) === 1 ? $clean : '';
    }

    public static function sanitizeGa4Id(string $raw): string
    {
        $clean = strtoupper(trim($raw));

        return preg_match('/^G-[A-Z0-9]{4,16}$/', $clean) === 1 ? $clean : '';
    }

    public static function sanitizeGoogleAdsId(string $raw): string
    {
        $clean = strtoupper(trim($raw));

        return preg_match('/^AW-\d{6,16}$/', $clean) === 1 ? $clean : '';
    }

    public static function sanitizeTiktokId(string $raw): string
    {
        $clean = strtoupper(trim($raw));

        return preg_match('/^[A-Z0-9]{8,32}$/', $clean) === 1 ? $clean : '';
    }

    public static function sanitizeLabel(string $raw): string
    {
        $clean = trim($raw);

        return preg_match('/^[A-Za-z0-9_-]{3,40}$/', $clean) === 1 ? $clean : '';
    }
}
