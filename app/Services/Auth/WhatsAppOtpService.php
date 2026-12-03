<?php

namespace App\Services\Auth;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class WhatsAppOtpService
{
    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?: '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public function isNewRegistrationLocked(): bool
    {
        return (bool) AppSetting::getValue('new_wa_registration_locked', false);
    }

    public function validateAndNormalizeForDirectLogin(string $rawPhone): string
    {
        $phone = $this->normalizePhone($rawPhone);

        if (strlen($phone) < 10 || strlen($phone) > 16) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Masukkan nomor WhatsApp aktif yang benar (minimal 9 digit setelah +62).',
            ]);
        }

        $existingUser = User::query()
            ->where('whatsapp_number', $phone)
            ->whereNull('anonymized_at')
            ->first();

        if (! $existingUser && $this->isNewRegistrationLocked()) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Pendaftaran nomor WhatsApp baru sedang ditutup sementara oleh admin. Akun lama tetap bisa masuk.',
            ]);
        }

        return $phone;
    }
}
