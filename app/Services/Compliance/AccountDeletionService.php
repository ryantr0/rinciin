<?php

namespace App\Services\Compliance;

use App\Enums\PlanStatus;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\DataDeletionRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountDeletionService
{
    /**
     * Eksekusi penghapusan & anonimisasi permanen sesuai UU PDP No. 27/2022.
     */
    public function executePermanentDeletion(
        User $user,
        ?Admin $admin,
        string $reasonNote,
        ?DataDeletionRequest $requestRecord = null,
        ?string $ipAddress = null
    ): void {
        DB::transaction(function () use ($user, $admin, $reasonNote, $requestRecord, $ipAddress): void {
            $originalWa = $user->formattedWhatsapp();

            foreach ($user->businessProfiles()->withTrashed()->get() as $profile) {
                $profile->priceCalculations()->delete();
                $profile->dailySales()->withTrashed()->forceDelete();
                $profile->dailyRefunds()->withTrashed()->forceDelete();
                $profile->cashflowEntries()->withTrashed()->forceDelete();
                $profile->cashflowDays()->delete();
                foreach ($profile->products()->withTrashed()->get() as $product) {
                    $product->hppItems()->delete();
                    $product->forceDelete();
                }
                $profile->forceDelete();
            }

            $user->update([
                'whatsapp_number' => substr('del_'.$user->id.'_'.base_convert((string) time(), 10, 36), 0, 20),
                'full_name_optional' => null,
                'email_optional' => null,
                'pin_hash' => null,
                'password_hash' => null,
                'remember_token' => null,
                'plan_status' => PlanStatus::Expired,
                'anonymized_at' => now(),
            ]);

            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if ($requestRecord) {
                $requestRecord->update([
                    'status' => 'completed',
                    'processed_by_admin_id' => $admin?->id,
                    'admin_note' => $reasonNote,
                    'processed_at' => now(),
                ]);
            }

            AdminAuditLog::query()->create([
                'actor_type' => $admin ? 'admin' : 'system',
                'admin_id' => $admin?->id,
                'action_code' => 'PROCESS_PDP_DELETE',
                'target_type' => User::class,
                'target_id' => $user->id,
                'target_label' => 'Akun '.$originalWa,
                'reason_note' => $reasonNote,
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);
        });
    }
}
