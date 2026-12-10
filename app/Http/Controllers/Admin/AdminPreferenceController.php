<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminPreferenceController extends Controller
{
    public function edit(): View
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        return view('admin.profile', [
            'admin' => $admin,
            'activeMode' => $admin->resolvedAppearanceMode(),
            'activeTheme' => $admin->resolvedThemeColor(),
        ]);
    }

    public function updateAppearance(Request $request): RedirectResponse|JsonResponse
    {
        $modes = implode(',', User::APPEARANCE_MODES);
        $themes = implode(',', User::THEME_COLORS);

        $validated = $request->validate([
            'appearance_mode' => ['required', "in:{$modes}"],
            'theme_color' => ['required', "in:{$themes}"],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $admin->update([
            'appearance_mode' => $validated['appearance_mode'],
            'theme_color' => $validated['theme_color'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'appearance_mode' => $admin->resolvedAppearanceMode(),
                'theme_color' => $admin->resolvedThemeColor(),
            ]);
        }

        return back()->with('success', 'Tampilan Panel Admin berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if (! Hash::check($validated['current_password'], (string) $admin->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }

        $admin->update(['password' => $validated['new_password']]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin->id,
            'action_code' => 'ADMIN_PASSWORD_CHANGED',
            'target_type' => Admin::class,
            'target_id' => $admin->id,
            'target_label' => $admin->email,
            'reason_note' => 'Admin memperbarui password pribadi',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Password akun Admin berhasil diperbarui.');
    }
}
