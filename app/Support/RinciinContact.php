<?php

namespace App\Support;

class RinciinContact
{
    public const DEFAULT_COMMUNITY_WA_URL = 'https://chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV?s=hd&p=i&iam=2';

    public const DEFAULT_COMMUNITY_FB_URL = 'https://web.facebook.com/groups/1118736307859277/?ref=share&mibextid=wwXIfr&rdid=7bSh9ZFDbLpCvvri&share_url=https%3A%2F%2Fweb.facebook.com%2Fshare%2Fg%2F18yFK9ASDh%2F%3Fmibextid%3DwwXIfr%26_rdc%3D1%26_rdr';

    public static function supportWhatsappDigits(): string
    {
        $raw = (string) config('services.rinciin.support_whatsapp', '6281998640246');
        $digits = preg_replace('/\D+/', '', $raw) ?: '6281998640246';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return str_starts_with($digits, '62') ? $digits : '62'.$digits;
    }

    public static function supportWhatsappDisplay(): string
    {
        $configured = trim((string) config('services.rinciin.support_whatsapp_display', ''));
        if ($configured !== '') {
            return $configured;
        }

        $digits = self::supportWhatsappDigits();
        $local = substr($digits, 2);

        return '+62 '.preg_replace('/(\d{3})(\d{4})(\d+)/', '$1-$2-$3', $local);
    }

    public static function whatsappUrl(?string $message = null): string
    {
        $url = 'https://wa.me/'.self::supportWhatsappDigits();
        $text = trim((string) ($message ?? ''));

        return $text !== '' ? $url.'?text='.rawurlencode($text) : $url;
    }

    public static function communityWhatsappUrl(): string
    {
        $groupUrl = trim((string) config('services.rinciin.community_wa_group_url', ''));
        if ($groupUrl !== '' && filter_var($groupUrl, FILTER_VALIDATE_URL)) {
            return $groupUrl;
        }

        return self::DEFAULT_COMMUNITY_WA_URL;
    }

    public static function communityFacebookUrl(): ?string
    {
        $url = trim((string) config('services.rinciin.community_facebook_url', ''));
        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        return self::DEFAULT_COMMUNITY_FB_URL;
    }
}
