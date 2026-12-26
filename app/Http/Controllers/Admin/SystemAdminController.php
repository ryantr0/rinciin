<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\DataDeletionRequest;
use App\Models\DocsArticle;
use App\Models\User;
use App\Models\WhatsappMessageLog;
use App\Services\Admin\ActionCenterService;
use App\Services\Auth\WhatsAppOtpService;
use App\Services\Compliance\AccountDeletionService;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemAdminController extends Controller
{
    public function index(VexaHostWhatsAppGateway $gateway): View
    {
        return view('admin.system.index', [
            'wa' => $gateway->resolvedConfig(),
            'waConfigured' => $gateway->isConfigured(),
            'pixels' => \App\Support\RinciinPixels::config(),
            'isWaLocked' => (bool) AppSetting::getValue('new_wa_registration_locked', false),
            'isMaintenanceMode' => (bool) AppSetting::getValue('maintenance_mode', false),
            'pdpRequests' => DataDeletionRequest::query()->with(['user', 'processedByAdmin'])->latest('id')->get(),
            'auditLogs' => AdminAuditLog::query()->with('admin')->latest('id')->limit(30)->get(),
            'articlesCount' => DocsArticle::query()->count(),
            'demoConfig' => AppSetting::getValue('demo_blur_config', []),
        ]);
    }

    public function testWaForm(VexaHostWhatsAppGateway $gateway): View
    {
        $cfg = $gateway->resolvedConfig();

        return view('admin.system.test-wa', [
            'waConfigured' => $gateway->isConfigured(),
            'senderLabel' => $cfg['sender_label'] ?? '+62',
        ]);
    }

    public function updatePixels(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meta_pixel_id' => ['nullable', 'string', 'max:32', 'regex:/^(\d{8,20})?$/'],
            'ga4_measurement_id' => ['nullable', 'string', 'max:32', 'regex:/^(G-[A-Za-z0-9]{4,16})?$/i'],
            'google_ads_id' => ['nullable', 'string', 'max:32', 'regex:/^(AW-\d{6,16})?$/i'],
            'google_ads_signup_label' => ['nullable', 'string', 'max:40', 'regex:/^([A-Za-z0-9_-]{3,40})?$/'],
            'google_ads_purchase_label' => ['nullable', 'string', 'max:40', 'regex:/^([A-Za-z0-9_-]{3,40})?$/'],
            'tiktok_pixel_id' => ['nullable', 'string', 'max:40', 'regex:/^([A-Za-z0-9]{8,32})?$/'],
        ], [
            'meta_pixel_id.regex' => 'Meta Pixel ID hanya boleh angka (8 sampai 20 digit).',
            'ga4_measurement_id.regex' => 'Format GA4 Measurement ID harus diawali G- (contoh: G-ABC12345).',
            'google_ads_id.regex' => 'Format Google Ads ID harus diawali AW- diikuti angka.',
            'tiktok_pixel_id.regex' => 'TikTok Pixel ID hanya boleh huruf dan angka (8 sampai 32 karakter).',
        ]);

        $adminId = Auth::guard('admin')->id();
        AppSetting::setValue('meta_pixel_id', trim((string) ($validated['meta_pixel_id'] ?? '')), $adminId);
        AppSetting::setValue('ga4_measurement_id', strtoupper(trim((string) ($validated['ga4_measurement_id'] ?? ''))), $adminId);
        AppSetting::setValue('google_ads_id', strtoupper(trim((string) ($validated['google_ads_id'] ?? ''))), $adminId);
        AppSetting::setValue('google_ads_signup_label', trim((string) ($validated['google_ads_signup_label'] ?? '')), $adminId);
        AppSetting::setValue('google_ads_purchase_label', trim((string) ($validated['google_ads_purchase_label'] ?? '')), $adminId);
        AppSetting::setValue('tiktok_pixel_id', strtoupper(trim((string) ($validated['tiktok_pixel_id'] ?? ''))), $adminId);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'UPDATE_TRACKING_PIXELS',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'Pixel Meta, Google & TikTok',
            'reason_note' => 'Update ID Pixel tracking iklan',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Konfigurasi Pixel Meta, Google, dan TikTok berhasil disimpan.');
    }

    public function updateWaGateway(Request $request, VexaHostWhatsAppGateway $gateway): RedirectResponse
    {
        $validated = $request->validate([
            'wa_base_url' => ['required', 'url', 'max:255'],
            'wa_api_key' => ['nullable', 'string', 'max:255'],
            'wa_sender_label' => ['required', 'string', 'max:40'],
            'wa_timeout' => ['required', 'integer', 'min:3', 'max:30'],
            'clear_api_key' => ['nullable', 'boolean'],
        ]);

        $adminId = Auth::guard('admin')->id();
        AppSetting::setValue('vexahost_wa_url', rtrim(trim($validated['wa_base_url']), '/'), $adminId);
        AppSetting::setValue('vexahost_wa_sender', trim($validated['wa_sender_label']), $adminId);
        AppSetting::setValue('vexahost_wa_timeout', (int) $validated['wa_timeout'], $adminId);

        $newKey = trim((string) ($validated['wa_api_key'] ?? ''));
        $note = 'Update konfigurasi gateway VexaHost';

        if ($request->boolean('clear_api_key')) {
            AppSetting::setValue('vexahost_wa_key_mode', 'disabled', $adminId);
            AppSetting::setValue('vexahost_wa_api_key_enc', '', $adminId);
            $note = 'Hapus API Key VexaHost (kembali nonaktif)';
        } elseif ($newKey !== '') {
            AppSetting::setValue('vexahost_wa_key_mode', 'custom', $adminId);
            AppSetting::setValue('vexahost_wa_api_key_enc', Crypt::encryptString($newKey), $adminId);
            $note = 'Perbarui API Key VexaHost terenkripsi';
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'UPDATE_WA_GATEWAY',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'VexaHost WA Gateway',
            'reason_note' => $note,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return redirect()->route('admin.system.index')->with('success', 'Konfigurasi WhatsApp Gateway VexaHost disimpan.');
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
            'action_code' => 'TOGGLE_WA_REG_LOCK',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'Pendaftaran Akun Baru WA',
            'reason_note' => $next ? 'Pendaftaran nomor baru dikunci sementara' : 'Pendaftaran nomor baru dibuka kembali',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', $next ? 'Pendaftaran akun WA baru dikunci sementara.' : 'Pendaftaran akun WA baru dibuka kembali.');
    }

    public function toggleMaintenance(Request $request): RedirectResponse
    {
        $current = (bool) AppSetting::getValue('maintenance_mode', false);
        $next = ! $current;
        $admin = Auth::guard('admin')->user();

        AppSetting::setValue('maintenance_mode', $next, $admin?->id);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'TOGGLE_MAINTENANCE_MODE',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'Mode Pemeliharaan Aplikasi',
            'reason_note' => $next ? 'Aplikasi masuk Mode Maintenance (503)' : 'Aplikasi kembali Normal',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', $next ? 'Mode Maintenance diaktifkan. Panel Admin tetap dapat diakses.' : 'Mode Maintenance dimatikan. Merchant dapat mengakses aplikasi kembali.');
    }

    public function testOtp(
        Request $request,
        VexaHostWhatsAppGateway $gateway,
        WhatsAppOtpService $otp
    ): RedirectResponse {
        $validated = $request->validate([
            'test_whatsapp' => ['required', 'string', 'min:9', 'max:20'],
        ]);

        $phone62 = $otp->normalizePhone($validated['test_whatsapp']);
        $message = 'Tes koneksi WA Gateway Rinciin pada '.now()->format('d M Y H:i:s').' WIB. Gateway berfungsi normal.';
        $result = $gateway->sendText($phone62, $message);

        WhatsappMessageLog::recordFromResult(
            $phone62,
            $message,
            $result,
            'test_gateway',
            null,
            Auth::guard('admin')->id()
        );

        if ($result['ok']) {
            return redirect()->route('admin.system.index')->with('success', "Pesan uji terkirim ke {$phone62} (ID: {$result['message_id']}).");
        }

        return back()->withErrors(['test_whatsapp' => 'Gagal mengirim pesan uji: '.($result['error'] ?? 'Unknown error')])->withInput();
    }

    public function processDeletion(
        Request $request,
        DataDeletionRequest $deletionRequest,
        AccountDeletionService $deletionService
    ): RedirectResponse {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($deletionRequest->status !== 'pending') {
            return back()->with('error', "Permintaan penghapusan #{$deletionRequest->id} sudah berstatus {$deletionRequest->status} dan tidak dapat diubah lagi.");
        }

        $admin = Auth::guard('admin')->user();
        $note = trim((string) ($validated['admin_note'] ?? '')) ?: 'Diproses oleh Admin Rinciin';

        if ($validated['action'] === 'approve') {
            $user = $deletionRequest->user_id ? User::query()->find($deletionRequest->user_id) : null;
            if ($user && ! $user->anonymized_at) {
                $deletionService->executePermanentDeletion($user, $admin, $note, $deletionRequest, $request->ip());
            } else {
                $deletionRequest->update([
                    'status' => 'completed',
                    'processed_by_admin_id' => $admin?->id,
                    'admin_note' => $note,
                    'processed_at' => now(),
                ]);
                AdminAuditLog::query()->create([
                    'actor_type' => 'admin',
                    'admin_id' => $admin?->id,
                    'action_code' => 'PROCESS_PDP_DELETE',
                    'target_type' => DataDeletionRequest::class,
                    'target_id' => $deletionRequest->id,
                    'target_label' => $deletionRequest->whatsapp_number,
                    'reason_note' => $note,
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            ActionCenterService::invalidate();

            return back()->with('success', "Permintaan penghapusan UU PDP #{$deletionRequest->id} disetujui dan data dianonimkan.");
        }

        $deletionRequest->update([
            'status' => 'rejected',
            'processed_by_admin_id' => $admin?->id,
            'admin_note' => $note,
            'processed_at' => now(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'REJECT_PDP_DELETE',
            'target_type' => DataDeletionRequest::class,
            'target_id' => $deletionRequest->id,
            'target_label' => $deletionRequest->whatsapp_number,
            'reason_note' => $note,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return back()->with('success', "Permintaan penghapusan #{$deletionRequest->id} ditolak.");
    }

    public function auditIndex(Request $request): View
    {
        $actionFilter = (string) $request->query('action', 'semua');
        $adminFilter = (int) $request->query('admin_id', 0);
        $search = trim((string) $request->query('q', ''));

        $query = AdminAuditLog::query()->with('admin');

        if ($actionFilter !== 'semua' && $actionFilter !== '') {
            $query->where('action_code', $actionFilter);
        }
        if ($adminFilter > 0) {
            $query->where('admin_id', $adminFilter);
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('target_label', 'like', $like)
                    ->orWhere('reason_note', 'like', $like)
                    ->orWhere('action_code', 'like', $like);
            });
        }

        $logs = $query->orderByDesc('id')->paginate(35)->withQueryString();
        $actionCodes = AdminAuditLog::query()->select('action_code')->distinct()->orderBy('action_code')->pluck('action_code');
        $admins = \App\Models\Admin::query()->orderBy('name')->get(['id', 'name']);
        $pendingPdpRequests = DataDeletionRequest::query()->with('user')->where('status', 'pending')->latest('id')->get();

        return view('admin.system.audit', compact('logs', 'actionCodes', 'admins', 'actionFilter', 'adminFilter', 'search', 'pendingPdpRequests'));
    }

    public function exportAuditCsv(Request $request): StreamedResponse
    {
        $filename = 'rinciin-audit-log-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Waktu', 'Admin', 'Aksi', 'Target', 'Alasan / Catatan', 'IP']);

            AdminAuditLog::query()
                ->with('admin')
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->id,
                            optional($row->created_at)->toDateTimeString() ?: '',
                            $row->admin?->name ?? $row->actor_type,
                            $row->action_code,
                            $row->target_label,
                            $row->reason_note,
                            $row->ip_address,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
