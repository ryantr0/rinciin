<?php

namespace App\Support;

class RinciinContact
{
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

        return self::whatsappUrl('Halo Admin Rinciin ('.self::supportWhatsappDisplay().'), saya mau gabung Komunitas Rinciin!');
    }

    public static function communityFacebookUrl(): ?string
    {
        $url = trim((string) config('services.rinciin.community_facebook_url', ''));

        return ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) ? $url : null;
    }

    public static function communityThreadsUrl(): ?string
    {
        $url = trim((string) config('services.rinciin.community_threads_url', ''));

        return ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) ? $url : null;
    }
}
