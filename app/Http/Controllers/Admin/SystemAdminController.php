<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\DataDeletionRequest;
use App\Models\DocsArticle;
use App\Models\User;
use App\Services\Auth\WhatsAppOtpService;
use App\Services\Compliance\AccountDeletionService;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class SystemAdminController extends Controller
{
    public function index(VexaHostWhatsAppGateway $gateway): View
    {
        $waConfig = $gateway->resolvedConfig();

        return view('admin.system.index', [
            'isWaLocked' => (bool) AppSetting::getValue('new_wa_registration_locked', false),
            'waConfig' => $waConfig,
            'senderLabel' => $waConfig['sender_label'],
            'waConfigured' => $gateway->isConfigured(),
            'waOtpUserCount' => User::query()->whereNull('anonymized_at')->where('security_mode', 'otp')->count(),
            'todayWaNewCount' => User::query()->whereNull('anonymized_at')->whereDate('created_at', today())->count(),
            'totalUsersCount' => User::query()->whereNull('anonymized_at')->count(),
            'recentUsers' => User::query()->whereNull('anonymized_at')->orderByDesc('updated_at')->limit(10)->get(),
            'demoConfig' => AppSetting::getValue('demo_blur_config', []),
            'docsCount' => DocsArticle::query()->where('section', '!=', 'hukum')->count(),
            'privacyDoc' => DocsArticle::query()->where('slug', 'kebijakan-privasi')->first(),
            'termsDoc' => DocsArticle::query()->where('slug', 'syarat-ketentuan')->first(),
            'deletionRequests' => DataDeletionRequest::query()->with('user')->where('status', 'pending')->orderBy('id')->get(),
            'auditLogs' => AdminAuditLog::query()->with('admin')->orderByDesc('id')->limit(25)->get(),
        ]);
    }

    public function testWaForm(VexaHostWhatsAppGateway $gateway): View
    {
        $waConfig = $gateway->resolvedConfig();

        return view('admin.system.test-wa', [
            'senderLabel' => $waConfig['sender_label'],
            'waConfigured' => $gateway->isConfigured(),
        ]);
    }

    public function updateWaGateway(Request $request, VexaHostWhatsAppGateway $gateway): RedirectResponse
    {
        $validated = $request->validate([
            'wa_base_url' => ['required', 'url', 'max:255'],
            'wa_api_key' => ['nullable', 'string', 'max:255'],
            'wa_sender_label' => ['required', 'string', 'max:40'],
            'wa_timeout' => ['required', 'integer', 'min:3', 'max:30'],
            'clear_api_key' => ['nullable', 'boolean'],
        ], [
            'wa_base_url.required' => 'URL Server VexaHost WA wajib diisi.',
            'wa_base_url.url' => 'Format URL Server WA tidak valid (contoh https://wa.vexahostcloud.my.id).',
            'wa_sender_label.required' => 'Label atau nomor pengirim WA wajib diisi.',
        ]);

        $admin = Auth::guard('admin')->user();
        $adminId = $admin?->id;

        AppSetting::setValue('vexahost_wa_url', rtrim(trim($validated['wa_base_url']), '/'), $adminId);
        AppSetting::setValue('vexahost_wa_sender', trim($validated['wa_sender_label']), $adminId);
        AppSetting::setValue('vexahost_wa_timeout', (int) $validated['wa_timeout'], $adminId);

        $newKey = trim((string) ($validated['wa_api_key'] ?? ''));
        $note = 'Pengaturan VexaHost WA Gateway diperbarui';

        if ($request->boolean('clear_api_key')) {
            AppSetting::setValue('vexahost_wa_key_mode', 'disabled', $adminId);
            AppSetting::setValue('vexahost_wa_api_key_enc', '', $adminId);
            $note = 'API Key WA Gateway dihapus (OTP user dinonaktifkan sementara)';
        } elseif ($newKey !== '') {
            AppSetting::setValue('vexahost_wa_key_mode', 'custom', $adminId);
            AppSetting::setValue('vexahost_wa_api_key_enc', Crypt::encryptString($newKey), $adminId);
            $note = 'Konfigurasi & API Key VexaHost WA Gateway disimpan (OTP user aktif)';
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'UPDATE_WA_GATEWAY',
            'target_type' => AppSetting::class,
            'target_id' => null,
            'target_label' => 'VexaHost WA Gateway',
            'reason_note' => $note,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $msg = $gateway->isConfigured()
            ? 'Konfigurasi WA Gateway tersimpan. Fitur OTP WhatsApp sekarang aktif untuk user.'
            : 'Konfigurasi WA Gateway tersimpan tanpa API Key. Fitur OTP WhatsApp dinonaktifkan sementara.';

        return redirect()->route('admin.system.index')->with('success', $msg);
    }

    public function toggleWaLock(Request $request): RedirectResponse
    {
        $current = (bool) AppSetting::getValue('new_wa_registration_locked', false);
        $next = ! $current;
        $admin = Auth::guard('admin')->user();

        AppSetting::setValue('new_wa_registration_locked', $next, $admin?->id);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'TOGGLE_WA_LOCK',
            'target_type' => AppSetting::class,
            'target_id' => null,
            'target_label' => 'Akses Nomor WhatsApp Baru',
            'reason_note' => $next ? 'Kunci akses nomor WA baru diaktifkan' : 'Kunci akses nomor WA baru dibuka kembali',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', $next ? 'Pendaftaran nomor WhatsApp baru dikunci sementara.' : 'Pendaftaran nomor WhatsApp baru dibuka kembali.');
    }

    public function testOtp(
        Request $request,
        WhatsAppOtpService $authService,
        VexaHostWhatsAppGateway $gateway
    ): RedirectResponse {
        $validated = $request->validate([
            'test_whatsapp' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $phone62 = $authService->normalizePhone($validated['test_whatsapp']);
        $result = $gateway->sendText($phone62, '[UJI ADMIN] Halo dari Rinciin! Gateway notifikasi WhatsApp berfungsi normal.');

        if ($result['ok']) {
            return redirect()->route('admin.system.index')->with('success', "Uji kirim pesan WA ke +{$phone62} berhasil ({$result['latency_ms']} ms).");
        }

        return back()->withInput()->with('error', "Gagal kirim pesan WA: {$result['error']}");
    }

    public function processDeletion(
        Request $request,
        DataDeletionRequest $deletionRequest,
        AccountDeletionService $deletionService
    ): RedirectResponse {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_note' => ['required', 'string', 'max:255'],
        ]);

        $admin = Auth::guard('admin')->user();

        if ($validated['action'] === 'reject') {
            $deletionRequest->update([
                'status' => 'rejected',
                'processed_by_admin_id' => $admin?->id,
                'admin_note' => trim($validated['admin_note']),
                'processed_at' => now(),
            ]);

            return back()->with('success', 'Permintaan penghapusan ditolak dengan catatan.');
        }

        if ($deletionRequest->user) {
            $deletionService->executePermanentDeletion(
                $deletionRequest->user,
                $admin,
                trim($validated['admin_note']),
                $deletionRequest,
                $request->ip()
            );
        } else {
            $deletionRequest->update([
                'status' => 'completed',
                'processed_by_admin_id' => $admin?->id,
                'admin_note' => trim($validated['admin_note']),
                'processed_at' => now(),
            ]);
        }

        return back()->with('success', "Permintaan UU PDP #{$deletionRequest->id} selesai diproses permanen.");
    }
}
