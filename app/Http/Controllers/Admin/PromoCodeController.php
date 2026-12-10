<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PromoCodeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'label' => ['required', 'string', 'max:100'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1', 'max:1000000'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.regex' => 'Kode promo hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
        ]);

        $upperCode = strtoupper(trim($validated['code']));
        if (PromoCode::query()->whereRaw('UPPER(code) = ?', [$upperCode])->exists()) {
            return back()->withErrors(['code' => "Kode promo {$upperCode} sudah ada."])->withInput();
        }

        if ($validated['discount_type'] === 'percent' && (int) $validated['discount_value'] > 95) {
            return back()->withErrors(['discount_value' => 'Diskon persentase maksimal 95% agar pembayaran QRIS minimal Rp 1.000 tetap valid.'])->withInput();
        }

        $promo = PromoCode::query()->create([
            'code' => $upperCode,
            'label' => trim($validated['label']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_uses' => $validated['max_uses'] !== null && $validated['max_uses'] !== '' ? (int) $validated['max_uses'] : null,
            'used_count' => 0,
            'is_active' => true,
            'expires_at' => ! empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'created_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_PROMO_CODE',
            'target_type' => PromoCode::class,
            'target_id' => $promo->id,
            'target_label' => $promo->code,
            'reason_note' => "{$promo->label} ({$promo->discount_type}: {$promo->discount_value})",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Kode promo {$promo->code} berhasil dibuat dan aktif.");
    }

    public function toggle(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $promoCode->update(['is_active' => ! $promoCode->is_active]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'TOGGLE_PROMO_CODE',
            'target_type' => PromoCode::class,
            'target_id' => $promoCode->id,
            'target_label' => $promoCode->code,
            'reason_note' => $promoCode->is_active ? 'Diaktifkan' : 'Dinonaktifkan',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Kode promo {$promoCode->code} kini ".($promoCode->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function destroy(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $code = $promoCode->code;
        if ($promoCode->subscriptions()->exists()) {
            $promoCode->update(['is_active' => false]);

            return back()->with('success', "Kode promo {$code} sudah pernah dipakai pada invoice, sehingga dinonaktifkan permanen.");
        }

        $promoCode->delete();

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'DELETE_PROMO_CODE',
            'target_type' => PromoCode::class,
            'target_id' => 0,
            'target_label' => $code,
            'reason_note' => 'Dihapus karena belum pernah digunakan',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Kode promo {$code} dihapus.");
    }
}
