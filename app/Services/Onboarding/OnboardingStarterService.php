<?php

namespace App\Services\Onboarding;

use App\Enums\HppGroupType;
use App\Enums\PlanStatus;
use App\Models\BusinessProfile;
use App\Models\Product;
use App\Models\ProductHppItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OnboardingStarterService
{
    /**
     * Buat atau ambil user berdasarkan nomor WA ternormalisasi.
     * Jika baru, otomatis buat profil usaha default + 1 produk contoh lengkap dengan HPP.
     *
     * @return array{user: User, is_new: bool}
     */
    public function findOrProvisionUser(string $normalizedWhatsapp): array
    {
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
    }

    public function createDefaultBusinessAndSample(User $user): BusinessProfile
    {
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Usaha Saya',
            'is_default' => true,
        ]);

        $sample = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Ayam Geprek Sambal Matah (Contoh)',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 14000,
            'is_boncos' => false,
            'is_sample' => true,
        ]);

        $items = [
            ['group_type' => HppGroupType::BahanBaku->value, 'item_name' => 'Ayam fillet + bumbu', 'cost_idr' => 7500, 'sort_order' => 1],
            ['group_type' => HppGroupType::BahanBaku->value, 'item_name' => 'Nasi putih + sambal matah', 'cost_idr' => 3500, 'sort_order' => 2],
            ['group_type' => HppGroupType::BahanBaku->value, 'item_name' => 'Minyak goreng + gas', 'cost_idr' => 1000, 'sort_order' => 3],
            ['group_type' => HppGroupType::Kemasan->value, 'item_name' => 'Box kraft + sendok + tisu', 'cost_idr' => 2000, 'sort_order' => 4],
        ];

        foreach ($items as $row) {
            ProductHppItem::query()->create([
                'product_id' => $sample->id,
                ...$row,
            ]);
        }

        return $profile;
    }
}
