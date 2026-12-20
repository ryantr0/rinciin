<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    public function index(VexaHostWhatsAppGateway $waGateway, GatewayRegistry $gatewayRegistry): View
    {
        $dbOk = true;
        $dbLatencyMs = 0;
        $dbError = null;
        $start = microtime(true);
        try {
            DB::select('SELECT 1');
            $dbLatencyMs = (int) round((microtime(true) - $start) * 1000);
        } catch (\Throwable $e) {
            $dbOk = false;
            $dbError = $e->getMessage();
        }

        $pendingJobsCount = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->orderByDesc('failed_at')->limit(20)->get()
            : collect();
        $failedJobsCount = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;

        // Hitung ukuran storage publik (WebP logos & foto produk)
        $storagePublicPath = storage_path('app/public');
        $storageStats = [
            'files' => 0,
            'bytes' => 0,
            'webp_files' => 0,
            'webp_bytes' => 0,
        ];
        if (File::isDirectory($storagePublicPath)) {
            foreach (File::allFiles($storagePublicPath) as $file) {
                $size = $file->getSize();
                $storageStats['files']++;
                $storageStats['bytes'] += $size;
                if (strtolower($file->getExtension()) === 'webp') {
                    $storageStats['webp_files']++;
                    $storageStats['webp_bytes'] += $size;
                }
            }
        }

        $waCfg = $waGateway->resolvedConfig();

        return view('admin.system.health', [
            'dbOk' => $dbOk,
            'dbLatencyMs' => $dbLatencyMs,
            'dbError' => $dbError,
            'pendingJobsCount' => $pendingJobsCount,
            'failedJobsCount' => $failedJobsCount,
            'failedJobs' => $failedJobs,
            'storageStats' => $storageStats,
            'waConfigured' => $waGateway->isConfigured(),
            'waBaseUrl' => $waCfg['base_url'] ?? '-',
            'activeQrisGateway' => $gatewayRegistry->activeCode(),
            'isMaintenanceMode' => (bool) AppSetting::getValue('maintenance_mode', false),
            'isWaLocked' => (bool) AppSetting::getValue('new_wa_registration_locked', false),
            'runtime' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'app_env' => config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'queue_connection' => config('queue.default'),
                'cache_store' => config('cache.default'),
                'db_driver' => config('database.default'),
            ],
        ]);
    }

    public function retryJob(Request $request, string $id): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return back()->with('error', 'Tabel failed_jobs tidak tersedia.');
        }

        Artisan::call('queue:retry', ['id' => [$id]]);
        \App\Services\Admin\ActionCenterService::invalidate();

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RETRY_FAILED_JOB',
            'target_type' => 'failed_jobs',
            'target_id' => 0,
            'target_label' => 'Job #'.$id,
            'reason_note' => 'Menjadwalkan ulang failed job',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Job gagal #{$id} dijadwalkan ulang ke antrean.");
    }

    public function purgeFailed(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return back()->with('error', 'Tabel failed_jobs tidak tersedia.');
        }

        $count = (int) DB::table('failed_jobs')->count();
        Artisan::call('queue:flush');
        \App\Services\Admin\ActionCenterService::invalidate();

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'PURGE_FAILED_JOBS',
            'target_type' => 'failed_jobs',
            'target_id' => 0,
            'target_label' => 'Queue Failed Jobs',
            'reason_note' => "Membersihkan {$count} failed job",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "{$count} antrean gagal berhasil dibersihkan.");
    }
}
