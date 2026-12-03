<?php

namespace App\Services\Onboarding;

use App\Enums\HppGroupType;
use App\Enums\PlanStatus;
use App\Models\BusinessProfile;
use App\Models\Product;
use App\Models\ProductHppItem;
use App\Models\User;
use App\Services\Auth\WhatsAppOtpService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class OnboardingStarterService
{
    /**
     * Buat atau ambil user berdasarkan nomor WA ternormalisasi (tunggal per nomor aktif).
     * Jika baru, otomatis buat profil usaha default tanpa produk dummy.
     *
     * @return array{user: User, is_new: bool}
     */
    public function findOrProvisionUser(string $normalizedWhatsapp): array
    {
        $normalizedWhatsapp = app(WhatsAppOtpService::class)->normalizePhone($normalizedWhatsapp);

        $existing = User::query()
            ->where('whatsapp_number', $normalizedWhatsapp)
            ->whereNull('anonymized_at')
            ->first();

        if ($existing) {
            if ($existing->whatsapp_verified_at === null) {
                $existing->update(['whatsapp_verified_at' => now()]);
            }

            if ($existing->businessProfiles()->count() === 0) {
                $this->createDefaultBusinessAndSample($existing);
            }

            return ['user' => $existing->fresh(), 'is_new' => false];
        }

        try {
            $user = DB::transaction(function () use ($normalizedWhatsapp): User {
                $user = User::query()->create([
                    'whatsapp_number' => $normalizedWhatsapp,
                    'whatsapp_verified_at' => now(),
                    'free_calc_used' => 0,
                    'plan_status' => PlanStatus::Free,
                ]);

                $this->createDefaultBusinessAndSample($user);

                return $user;
            });

            return ['user' => $user, 'is_new' => true];
        } catch (UniqueConstraintViolationException) {
            $existing = User::query()
                ->where('whatsapp_number', $normalizedWhatsapp)
                ->firstOrFail();

            if ($existing->businessProfiles()->count() === 0) {
                $this->createDefaultBusinessAndSample($existing);
            }

            return ['user' => $existing->fresh(), 'is_new' => false];
        }
    }

    public function createDefaultBusinessAndSample(User $user): BusinessProfile
    {
        return BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Usaha Saya',
            'is_default' => true,
        ]);
    }
}
