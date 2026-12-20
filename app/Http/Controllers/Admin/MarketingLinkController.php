<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\MarketingLink;
use App\Models\MarketingLinkClick;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MarketingLinkController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $channelFilter = trim((string) $request->query('channel', 'semua'));

        $query = MarketingLink::query()->with('createdByAdmin');

        if ($channelFilter !== '' && $channelFilter !== 'semua') {
            $query->where('channel', $channelFilter);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('utm_campaign', 'like', $like)
                    ->orWhere('utm_source', 'like', $like);
            });
        }

        $links = $query->orderByDesc('id')->paginate(25)->withQueryString();
        $linkIds = $links->pluck('id')->all();

        $clickStats = collect();
        $signupStats = collect();
        $paidStats = collect();

        if ($linkIds !== []) {
            $clickStats = MarketingLinkClick::query()
                ->whereIn('marketing_link_id', $linkIds)
                ->where('is_bot', false)
                ->selectRaw('marketing_link_id, count(*) as total_clicks, sum(case when is_unique_daily = 1 then 1 else 0 end) as unique_clicks')
                ->groupBy('marketing_link_id')
                ->get()
                ->keyBy('marketing_link_id');

            $signupStats = User::query()
                ->whereNull('anonymized_at')
                ->whereIn('marketing_link_id', $linkIds)
                ->selectRaw('marketing_link_id, count(*) as signups')
                ->groupBy('marketing_link_id')
                ->pluck('signups', 'marketing_link_id');

            $paidStats = DB::table('users')
                ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
                ->whereNull('users.anonymized_at')
                ->where('users.is_partner', false)
                ->whereIn('users.marketing_link_id', $linkIds)
                ->where('subscriptions.status', SubscriptionStatus::Paid->value)
                ->where('subscriptions.amount_idr', '>', 0)
                ->selectRaw('users.marketing_link_id, count(distinct users.id) as paid_users, sum(subscriptions.amount_idr) as revenue_idr')
                ->groupBy('users.marketing_link_id')
                ->get()
                ->keyBy('marketing_link_id');
        }

        $totals = [
            'links_active' => MarketingLink::query()->where('is_active', true)->count(),
            'total_clicks' => (int) MarketingLinkClick::query()->where('is_bot', false)->count(),
            'total_attributed_signups' => User::query()->whereNull('anonymized_at')->whereNotNull('marketing_link_id')->count(),
            'total_budget_idr' => (int) MarketingLink::query()->sum('budget_idr'),
        ];

        return view('admin.customers.links', [
            'links' => $links,
            'clickStats' => $clickStats,
            'signupStats' => $signupStats,
            'paidStats' => $paidStats,
            'totals' => $totals,
            'search' => $search,
            'channelFilter' => $channelFilter,
            'channels' => MarketingLink::CHANNELS,
            'targetPaths' => MarketingLink::TARGET_PATHS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:60', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'channel' => ['required', Rule::in(array_keys(MarketingLink::CHANNELS))],
            'utm_source' => ['nullable', 'string', 'max:60'],
            'utm_medium' => ['nullable', 'string', 'max:60'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
            'utm_content' => ['nullable', 'string', 'max:100'],
            'target_path' => ['required', Rule::in(array_keys(MarketingLink::TARGET_PATHS))],
            'budget_idr' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.regex' => 'Kode link hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
        ]);

        $baseSlug = Str::lower(trim((string) ($validated['slug'] ?? '')));
        if ($baseSlug === '') {
            $baseSlug = Str::slug(mb_substr($validated['name'], 0, 50), '-');
        }
        if ($baseSlug === '') {
            $baseSlug = 'ads-'.time();
        }
        $baseSlug = substr($baseSlug, 0, 60);

        $slug = $baseSlug;
        $suffix = 2;
        while (MarketingLink::query()->where('slug', $slug)->exists()) {
            $tail = '-'.$suffix;
            $slug = substr($baseSlug, 0, 60 - strlen($tail)).$tail;
            $suffix++;
        }

        $channel = $validated['channel'];
        $defaultMedium = str_ends_with($channel, '_ads') ? 'paid_social' : ($channel === 'google_ads' ? 'cpc' : 'organic');
        $utmSource = trim((string) ($validated['utm_source'] ?? '')) ?: $channel;
        $utmMedium = trim((string) ($validated['utm_medium'] ?? '')) ?: $defaultMedium;
        $utmCampaign = trim((string) ($validated['utm_campaign'] ?? '')) ?: $slug;

        $link = MarketingLink::query()->create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'channel' => $channel,
            'utm_source' => mb_substr($utmSource, 0, 60),
            'utm_medium' => mb_substr($utmMedium, 0, 60),
            'utm_campaign' => mb_substr($utmCampaign, 0, 100),
            'utm_content' => trim((string) ($validated['utm_content'] ?? '')) ?: null,
            'target_path' => $validated['target_path'],
            'budget_idr' => (int) ($validated['budget_idr'] ?? 0),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'is_active' => true,
            'created_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_MARKETING_LINK',
            'target_type' => MarketingLink::class,
            'target_id' => $link->id,
            'target_label' => "{$link->name} (/go/{$link->slug})",
            'reason_note' => "Channel {$link->channel} · Budget Rp ".number_format($link->budget_idr, 0, ',', '.'),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.customers.links.index')
            ->with('success', "Link tracking \"{$link->name}\" berhasil dibuat: {$link->shortUrl()}");
    }

    public function edit(MarketingLink $marketingLink): View
    {
        return view('admin.customers.link-edit', [
            'link' => $marketingLink,
            'channels' => MarketingLink::CHANNELS,
            'targetPaths' => MarketingLink::TARGET_PATHS,
        ]);
    }

    public function update(Request $request, MarketingLink $marketingLink): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'channel' => ['required', Rule::in(array_keys(MarketingLink::CHANNELS))],
            'utm_source' => ['required', 'string', 'max:60'],
            'utm_medium' => ['required', 'string', 'max:60'],
            'utm_campaign' => ['required', 'string', 'max:100'],
            'utm_content' => ['nullable', 'string', 'max:100'],
            'target_path' => ['required', Rule::in(array_keys(MarketingLink::TARGET_PATHS))],
            'budget_idr' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $marketingLink->update([
            'name' => trim($validated['name']),
            'channel' => $validated['channel'],
            'utm_source' => trim($validated['utm_source']),
            'utm_medium' => trim($validated['utm_medium']),
            'utm_campaign' => trim($validated['utm_campaign']),
            'utm_content' => trim((string) ($validated['utm_content'] ?? '')) ?: null,
            'target_path' => $validated['target_path'],
            'budget_idr' => (int) ($validated['budget_idr'] ?? 0),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'UPDATE_MARKETING_LINK',
            'target_type' => MarketingLink::class,
            'target_id' => $marketingLink->id,
            'target_label' => "{$marketingLink->name} (/go/{$marketingLink->slug})",
            'reason_note' => "Update budget Rp ".number_format($marketingLink->budget_idr, 0, ',', '.').' · '.($marketingLink->is_active ? 'Aktif' : 'Nonaktif'),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.customers.links.index')
            ->with('success', "Link tracking \"{$marketingLink->name}\" diperbarui.");
    }

    public function toggle(Request $request, MarketingLink $marketingLink): RedirectResponse
    {
        $marketingLink->update(['is_active' => ! $marketingLink->is_active]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'TOGGLE_MARKETING_LINK',
            'target_type' => MarketingLink::class,
            'target_id' => $marketingLink->id,
            'target_label' => "/go/{$marketingLink->slug}",
            'reason_note' => $marketingLink->is_active ? 'Aktifkan link tracking' : 'Nonaktifkan link tracking',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status link \"{$marketingLink->name}\" diubah menjadi ".($marketingLink->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function destroy(Request $request, MarketingLink $marketingLink): RedirectResponse
    {
        $label = "{$marketingLink->name} (/go/{$marketingLink->slug})";
        $linkId = $marketingLink->id;
        $marketingLink->delete();

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'DELETE_MARKETING_LINK',
            'target_type' => MarketingLink::class,
            'target_id' => $linkId,
            'target_label' => $label,
            'reason_note' => 'Hapus link tracking (data historis klik & user tetap tersimpan)',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.customers.links.index')
            ->with('success', "Link tracking \"{$label}\" berhasil dihapus.");
    }
}
