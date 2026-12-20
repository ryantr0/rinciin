<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamAdminController extends Controller
{
    public function index(): View
    {
        $admins = Admin::query()
            ->withCount('auditLogs')
            ->orderByDesc('role')
            ->orderBy('id')
            ->get();

        return view('admin.system.team', [
            'admins' => $admins,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:admins,email'],
            'role' => ['required', 'in:superadmin,support'],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
        ]);

        $plainPassword = trim((string) ($validated['password'] ?? '')) ?: Str::password(12, true, true, false, false);

        $newAdmin = Admin::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'password' => $plainPassword,
            'is_active' => true,
            'appearance_mode' => 'light',
            'theme_color' => 'shopeefood',
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_TEAM_ADMIN',
            'target_type' => Admin::class,
            'target_id' => $newAdmin->id,
            'target_label' => "{$newAdmin->name} ({$newAdmin->email})",
            'reason_note' => "Tambah admin peran {$newAdmin->role}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()
            ->with('success', "Akun admin {$newAdmin->name} ({$newAdmin->role}) berhasil dibuat.")
            ->with('generated_admin_password', [
                'email' => $newAdmin->email,
                'password' => $plainPassword,
            ]);
    }

    public function toggleStatus(Request $request, Admin $admin): RedirectResponse
    {
        $actor = Auth::guard('admin')->user();
        if ($actor && (int) $actor->id === (int) $admin->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $nextActive = ! $admin->is_active;
        if (! $nextActive && $admin->isSuperadmin()) {
            $otherActiveSupers = Admin::query()
                ->where('role', 'superadmin')
                ->where('is_active', true)
                ->whereNull('blocked_at')
                ->where('id', '!=', $admin->id)
                ->count();

            if ($otherActiveSupers < 1) {
                return back()->with('error', 'Tidak boleh menonaktifkan Superadmin aktif terakhir.');
            }
        }

        $admin->update([
            'is_active' => $nextActive,
            'blocked_at' => $nextActive ? null : now(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $actor?->id,
            'action_code' => $nextActive ? 'ACTIVATE_TEAM_ADMIN' : 'BLOCK_TEAM_ADMIN',
            'target_type' => Admin::class,
            'target_id' => $admin->id,
            'target_label' => $admin->email,
            'reason_note' => $nextActive ? 'Aktifkan kembali akun admin' : 'Nonaktifkan akses admin',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Akses admin {$admin->name} kini ".($nextActive ? 'Aktif' : 'Dinonaktifkan').'.');
    }

    public function toggleRole(Request $request, Admin $admin): RedirectResponse
    {
        $actor = Auth::guard('admin')->user();
        if ($actor && (int) $actor->id === (int) $admin->id) {
            return back()->with('error', 'Ubah peran akun sendiri dilarang untuk mencegah terkunci keluar.');
        }

        $nextRole = $admin->isSuperadmin() ? 'support' : 'superadmin';
        if ($nextRole === 'support' && $admin->isSuperadmin()) {
            $otherActiveSupers = Admin::query()
                ->where('role', 'superadmin')
                ->where('is_active', true)
                ->whereNull('blocked_at')
                ->where('id', '!=', $admin->id)
                ->count();

            if ($otherActiveSupers < 1) {
                return back()->with('error', 'Minimal harus ada 1 Superadmin aktif di sistem.');
            }
        }

        $admin->update(['role' => $nextRole]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $actor?->id,
            'action_code' => 'CHANGE_TEAM_ROLE',
            'target_type' => Admin::class,
            'target_id' => $admin->id,
            'target_label' => $admin->email,
            'reason_note' => "Ubah peran menjadi {$nextRole}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Peran {$admin->name} diubah menjadi ".strtoupper($nextRole).'.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        $newPassword = Str::password(12, true, true, false, false);
        $admin->update(['password' => $newPassword]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RESET_TEAM_ADMIN_PASSWORD',
            'target_type' => Admin::class,
            'target_id' => $admin->id,
            'target_label' => $admin->email,
            'reason_note' => 'Generate password sementara 1x pakai',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()
            ->with('success', "Password sementara untuk {$admin->email} berhasil dibuat. Segera catat, hanya ditampilkan sekali.")
            ->with('generated_admin_password', [
                'email' => $admin->email,
                'password' => $newPassword,
            ]);
    }
}
