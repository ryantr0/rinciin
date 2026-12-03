<?php

namespace App\Services\Auth;

use App\Models\AppSetting;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class WhatsAppOtpService
{
    public const OTP_EXPIRY_MINUTES = 5;

    public const OTP_RESEND_COOLDOWN_SECONDS = 45;

    public const OTP_MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly VexaHostWhatsAppGateway $gateway
    ) {}

    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?: '';

        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif ($digits !== '' && ! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public function formatDisplay(string $phone62): string
    {
        if (str_starts_with($phone62, '62')) {
            $local = substr($phone62, 2);

            return '+62 '.preg_replace('/(\d{3})(\d{4})(\d+)/', '$1-$2-$3', $local);
        }

        return '+'.$phone62;
    }

    public function isNewRegistrationLocked(): bool
    {
        return (bool) AppSetting::getValue('new_wa_registration_locked', false);
    }

    public function isWaOtpAvailable(): bool
    {
        return $this->gateway->isConfigured();
    }

    public function findActiveUserByPhone(string $phone62): ?User
    {
        return User::query()
            ->where('whatsapp_number', $phone62)
            ->whereNull('anonymized_at')
            ->first();
    }

    public function validateAndNormalizeForDirectLogin(string $rawPhone): string
    {
        $phone = $this->normalizePhone($rawPhone);

        if (strlen($phone) < 10 || strlen($phone) > 16) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Masukkan nomor WhatsApp aktif yang benar (minimal 9 digit setelah +62).',
            ]);
        }

        $existingUser = $this->findActiveUserByPhone($phone);

        if (! $existingUser && $this->isNewRegistrationLocked()) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Pendaftaran nomor WhatsApp baru sedang ditutup sementara oleh admin. Akun lama tetap bisa masuk.',
            ]);
        }

        return $phone;
    }

    /**
     * Validasi nomor & cek metode keamanan aktif user tanpa membocorkan status jika tidak perlu.
     *
     * @return array{phone62: string, phone_display: string, user: ?User, is_new: bool, method: string}
     */
    public function inspectLoginCandidate(string $rawPhone): array
    {
        $phone62 = $this->validateAndNormalizeForDirectLogin($rawPhone);
        $user = $this->findActiveUserByPhone($phone62);
        $waConfigured = $this->isWaOtpAvailable();
        $method = $user ? $user->resolvedSecurityMode($waConfigured) : 'none';

        return [
            'phone62' => $phone62,
            'phone_display' => $this->formatDisplay($phone62),
            'user' => $user,
            'is_new' => $user === null,
            'method' => $method,
        ];
    }

    /**
     * Buat & kirim OTP 6 digit ke WhatsApp melalui VexaHost Gateway.
     *
     * @return array{ok: bool, cooldown: int, reused: bool}
     */
    public function issueOtp(string $phone62, ?string $ipAddress = null): array
    {
        if (! $this->isWaOtpAvailable()) {
            throw ValidationException::withMessages([
                'otp_code' => 'OTP WhatsApp sedang dinonaktifkan karena API Key WA Gateway belum diatur di Admin Panel.',
            ]);
        }

        $recent = WhatsappOtp::query()
            ->where('whatsapp_number', $phone62)
            ->where('status', 'sent')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if ($recent && $recent->last_sent_at) {
            $elapsed = max(0, (int) $recent->last_sent_at->diffInSeconds(now(), false));
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                return [
                    'ok' => true,
                    'cooldown' => self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed,
                    'reused' => true,
                ];
            }
        }

        WhatsappOtp::query()
            ->where('whatsapp_number', $phone62)
            ->whereIn('status', ['pending', 'sent'])
            ->update(['status' => 'expired']);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = WhatsappOtp::query()->create([
            'whatsapp_number' => $phone62,
            'code_hash' => Hash::make($plainCode),
            'status' => 'pending',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'gateway_provider' => 'vexahost',
            'ip_address' => $ipAddress,
        ]);

        $message = "Kode masuk Rinciin Anda: *{$plainCode}*\nBerlaku ".self::OTP_EXPIRY_MINUTES.' menit. Jangan berikan kode ini kepada siapa pun.';
        $result = $this->gateway->sendText($phone62, $message);

        if ($result['ok']) {
            $otp->update([
                'status' => 'sent',
                'last_sent_at' => now(),
                'gateway_message_id' => $result['message_id'],
                'delivery_latency_ms' => $result['latency_ms'],
            ]);

            return [
                'ok' => true,
                'cooldown' => self::OTP_RESEND_COOLDOWN_SECONDS,
                'reused' => false,
            ];
        }

        $otp->update([
            'status' => 'failed',
            'delivery_latency_ms' => $result['latency_ms'] ?? null,
        ]);

        throw ValidationException::withMessages([
            'otp_code' => 'Gagal mengirim kode OTP ke WhatsApp Anda. Pastikan layanan WA Gateway aktif.',
        ]);
    }

    public function verifyOtp(string $phone62, string $rawCode): bool
    {
        $code = preg_replace('/\D+/', '', $rawCode) ?: '';
        if (strlen($code) !== 6) {
            return false;
        }

        $otp = WhatsappOtp::query()
            ->where('whatsapp_number', $phone62)
            ->whereIn('status', ['sent', 'pending'])
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $otp || $otp->attempts >= self::OTP_MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $nextAttempts = $otp->attempts + 1;
            $otp->update([
                'attempts' => $nextAttempts,
                'status' => $nextAttempts >= self::OTP_MAX_ATTEMPTS ? 'expired' : $otp->status,
            ]);

            return false;
        }

        $otp->update([
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        return true;
    }
}
