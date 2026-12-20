<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\AdminAuditLog;
use App\Models\AdminWaBroadcast;
use App\Models\AppSetting;
use App\Models\InAppAnnouncement;
use App\Models\PriceCalculation;
use App\Models\User;
use App\Models\WhatsappMessageLog;
use App\Services\Auth\WhatsAppOtpService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunicationAdminController extends Controller
{
    public function broadcastIndex(): View
    {
        $freeQuota = (int) AppSetting::getValue('free_calc_quota', 3);

        $audienceCounts = [
            'all' => $this->audienceQuery('all', $freeQuota)->count(),
            'free_exhausted' => $this->audienceQuery('free_exhausted', $freeQuota)->count(),
            'expiring_soon' => $this->audienceQuery('expiring_soon', $freeQuota)->count(),
            'pro' => $this->audienceQuery('pro', $freeQuota)->count(),
            'boncos' => $this->audienceQuery('boncos', $freeQuota)->count(),
        ];

        $broadcasts = AdminWaBroadcast::query()
            ->with('sentByAdmin')
            ->latest('id')
            ->limit(25)
            ->get();

        return view('admin.comms.broadcast', [
            'audienceLabels' => AdminWaBroadcast::audienceLabels(),
            'audienceCounts' => $audienceCounts,
            'broadcasts' => $broadcasts,
        ]);
    }

    public function sendBroadcast(Request $request, WhatsAppOtpService $otp): RedirectResponse
    {
        $validKeys = array_merge(array_keys(AdminWaBroadcast::audienceLabels()), ['custom']);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'audience_segment' => ['required', 'in:'.implode(',', $validKeys)],
            'message_template' => ['required', 'string', 'min:5', 'max:1500'],
            'custom_phones' => ['nullable', 'string', 'max:4000'],
        ]);

        $adminId = Auth::guard('admin')->id();
        $freeQuota = (int) AppSetting::getValue('free_calc_quota', 3);
        $segment = $validated['audience_segment'];
        $template = trim($validated['message_template']);

        $recipients = collect();
        if ($segment === 'custom') {
            $rawLines = preg_split('/[\r\n,;]+/', (string) ($validated['custom_phones'] ?? '')) ?: [];
            $phones = collect($rawLines)
                ->map(fn (string $v) => $otp->normalizePhone($v))
                ->filter(fn (string $p) => strlen($p) >= 9)
                ->unique()
                ->values();

            $usersByPhone = User::query()
                ->whereIn('whatsapp_number', $phones)
                ->whereNull('anonymized_at')
                ->whereNull('blocked_at')
                ->get()
                ->keyBy('whatsapp_number');

            $recipients = $phones->map(function (string $phone) use ($usersByPhone): array {
                $user = $usersByPhone->get($phone);

                return [
                    'phone' => $phone,
                    'user_id' => $user?->id,
                    'name' => $user?->displayName() ?? 'Pemilik Usaha',
                ];
            });
        } else {
            $recipients = $this->audienceQuery($segment, $freeQuota)
                ->get(['id', 'whatsapp_number', 'full_name_optional'])
                ->filter(fn (User $u) => filled($u->whatsapp_number))
                ->map(fn (User $u): array => [
                    'phone' => $u->whatsapp_number,
                    'user_id' => $u->id,
                    'name' => $u->displayName(),
                ]);
        }

        if ($recipients->isEmpty()) {
            return back()->withErrors(['audience_segment' => 'Tidak ada penerima aktif yang memenuhi kriteria segmen tersebut.'])->withInput();
        }

        $broadcast = AdminWaBroadcast::query()->create([
            'title' => trim($validated['title']),
            'audience_segment' => $segment,
            'message_template' => $template,
            'recipient_count' => $recipients->count(),
            'sent_count' => $recipients->count(),
            'failed_count' => 0,
            'status' => 'queued',
            'sent_by_admin_id' => $adminId,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        foreach ($recipients->values() as $idx => $rcpt) {
            $rendered = str_replace(
                ['{nama}', '{wa}'],
                [$rcpt['name'], $rcpt['phone']],
                $template
            );

            SendWhatsAppNotificationJob::dispatch(
                $rcpt['phone'],
                $rendered,
                'broadcast',
                $rcpt['user_id'],
                $adminId
            )->delay(now()->addSeconds($idx * 2));
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'SEND_WA_BROADCAST',
            'target_type' => AdminWaBroadcast::class,
            'target_id' => $broadcast->id,
            'target_label' => $broadcast->title,
            'reason_note' => "Segmen {$segment} ({$recipients->count()} penerima)",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Broadcast '{$broadcast->title}' dijadwalkan ke {$recipients->count()} nomor WhatsApp (throttled 2 detik/pesan).");
    }

    public function exportContacts(Request $request): StreamedResponse
    {
        $segment = (string) $request->query('segment', 'all');
        $freeQuota = (int) AppSetting::getValue('free_calc_quota', 3);
        $validKeys = array_keys(AdminWaBroadcast::audienceLabels());
        if (! in_array($segment, $validKeys, true)) {
            $segment = 'all';
        }

        $filename = 'rinciin-kontak-darurat-'.$segment.'-'.now()->format('Ymd-His').'.csv';

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'EXPORT_EMERGENCY_CONTACTS',
            'target_type' => User::class,
            'target_id' => 0,
            'target_label' => 'Kontak WA Darurat',
            'reason_note' => "Export kontak segmen {$segment}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->streamDownload(function () use ($segment, $freeQuota): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nama Merchant', 'Nomor WA', 'Paket', 'Pro Berakhir', 'Sumber Akuisisi', 'Login Terakhir']);

            $this->audienceQuery($segment, $freeQuota)
                ->orderBy('id')
                ->chunk(200, function ($users) use ($out): void {
                    foreach ($users as $u) {
                        fputcsv($out, [
                            $u->displayName(),
                            $u->whatsapp_number,
                            $u->plan_status->value,
                            optional($u->pro_expires_at)->toDateString() ?: '-',
                            $u->acquisitionSourceLabel(),
                            optional($u->last_login_at)->toDateTimeString() ?: '-',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function waLogs(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');
        $typeFilter = (string) $request->query('type', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = WhatsappMessageLog::query()->with(['user', 'sentByAdmin']);

        if ($statusFilter !== 'semua' && $statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($typeFilter !== 'semua' && $typeFilter !== '') {
            $query->where('message_type', $typeFilter);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('whatsapp_number', 'like', $like)
                    ->orWhere('message_preview', 'like', $like)
                    ->orWhere('gateway_message_id', 'like', $like);
            });
        }

        $logs = $query->orderByDesc('id')->paginate(30)->withQueryString();

        $total24h = WhatsappMessageLog::query()->where('created_at', '>=', now()->subDay())->count();
        $sent24h = WhatsappMessageLog::query()->where('created_at', '>=', now()->subDay())->where('status', 'sent')->count();
        $failed24h = WhatsappMessageLog::query()->where('created_at', '>=', now()->subDay())->where('status', 'failed')->count();
        $avgLatency = (int) round((float) WhatsappMessageLog::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->whereNotNull('delivery_latency_ms')
            ->avg('delivery_latency_ms'));

        $types = WhatsappMessageLog::query()->select('message_type')->distinct()->pluck('message_type')->filter()->values();

        return view('admin.comms.wa-logs', compact(
            'logs',
            'statusFilter',
            'typeFilter',
            'search',
            'total24h',
            'sent24h',
            'failed24h',
            'avgLatency',
            'types'
        ));
    }

    public function announcementsIndex(): View
    {
        $announcements = InAppAnnouncement::query()->with('createdByAdmin')->latest('id')->get();

        return view('admin.comms.announcements', [
            'announcements' => $announcements,
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:350'],
            'tone' => ['required', 'in:info,warning,promo'],
            'target_plan' => ['required', 'in:all,free,pro'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $ann = InAppAnnouncement::query()->create([
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'tone' => $validated['tone'],
            'target_plan' => $validated['target_plan'],
            'cta_label' => trim((string) ($validated['cta_label'] ?? '')) ?: null,
            'cta_url' => trim((string) ($validated['cta_url'] ?? '')) ?: null,
            'is_active' => true,
            'starts_at' => now(),
            'ends_at' => ! empty($validated['ends_at']) ? $validated['ends_at'] : null,
            'created_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_ANNOUNCEMENT',
            'target_type' => InAppAnnouncement::class,
            'target_id' => $ann->id,
            'target_label' => $ann->title,
            'reason_note' => "Target {$ann->target_plan} · Nada {$ann->tone}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Pengumuman '{$ann->title}' diterbitkan ke dashboard user ({$ann->target_plan}).");
    }

    public function toggleAnnouncement(Request $request, InAppAnnouncement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('success', "Pengumuman '{$announcement->title}' kini ".($announcement->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function destroyAnnouncement(Request $request, InAppAnnouncement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $announcement->delete();

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'DELETE_ANNOUNCEMENT',
            'target_type' => InAppAnnouncement::class,
            'target_id' => 0,
            'target_label' => $title,
            'reason_note' => 'Menghapus banner pengumuman in-app',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Pengumuman '{$title}' dihapus.");
    }

    private function audienceQuery(string $segment, int $freeQuota): Builder
    {
        $query = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->whereNotNull('whatsapp_number');

        return match ($segment) {
            'free_exhausted' => $query->where('plan_status', PlanStatus::Free)
                ->where(function (Builder $q) use ($freeQuota): void {
                    $q->where('free_calc_used', '>=', $freeQuota)
                        ->orWhere('free_hpp_used', '>=', $freeQuota)
                        ->orWhere('free_sales_used', '>=', $freeQuota)
                        ->orWhere('free_cashflow_used', '>=', $freeQuota);
                }),
            'expiring_soon' => $query->where('plan_status', PlanStatus::Pro)
                ->whereBetween('pro_expires_at', [now(), now()->addDays(3)]),
            'pro' => $query->where('plan_status', PlanStatus::Pro)
                ->where(fn (Builder $q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now())),
            'boncos' => $query->whereIn('id', function ($sub): void {
                $sub->from('price_calculations')
                    ->join('business_profiles', 'business_profiles.id', '=', 'price_calculations.business_profile_id')
                    ->where(function ($w): void {
                        $w->where('price_calculations.is_loss_alert', true)
                            ->orWhere('price_calculations.net_profit_idr', '<', 0);
                    })
                    ->select('business_profiles.user_id');
            }),
            default => $query,
        };
    }
}
