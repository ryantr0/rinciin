@props([
    'title' => 'Panel Admin Rinciin',
    'activeTab' => 'dashboard',
    'activeMenu' => null,
    'headerTitle' => null,
    'headerSubtitle' => null,
    'headerBadge' => null,
    'backUrl' => null,
])
@php
    $admin = \Illuminate\Support\Facades\Auth::guard('admin')->user();
    $currentMenu = $activeMenu ?: $activeTab;
    $resolvedTitle = $headerTitle ?? $title;
    $appearanceMode = $admin?->resolvedAppearanceMode() ?? 'light';
    $themeColor = $admin?->resolvedThemeColor() ?? 'shopeefood';
    $actionCenterCount = \App\Services\Admin\ActionCenterService::totalCount();
    $newPromoResearchCount = \Illuminate\Support\Facades\Schema::hasTable('custom_campaign_submissions')
        ? \App\Models\CustomCampaignSubmission::query()->where('review_status', \App\Models\CustomCampaignSubmission::STATUS_NEW)->count()
        : 0;
    $isMaintenance = (bool) \App\Models\AppSetting::getValue('maintenance_mode', false);

    $pinnedItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard Utama', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['key' => 'action-center', 'label' => 'Pusat Tindakan', 'route' => 'admin.action-center', 'icon' => 'inbox', 'badge' => $actionCenterCount],
    ];

    $collapsibleGroups = [
        [
            'id' => 'customers',
            'label' => 'Pelanggan & Ads',
            'items' => [
                ['key' => 'merchants', 'label' => 'Customer 360', 'route' => 'admin.merchants.index', 'icon' => 'users'],
                ['key' => 'acquisition', 'label' => 'Funnel & Grafik Ads', 'route' => 'admin.customers.acquisition', 'icon' => 'funnel'],
                ['key' => 'marketing-links', 'label' => 'Link Tracking Ads', 'route' => 'admin.customers.links.index', 'icon' => 'link'],
                ['key' => 'segments', 'label' => 'Segmen & Prospek', 'route' => 'admin.customers.segments', 'icon' => 'segments'],
                ['key' => 'boncos', 'label' => 'Monitor Boncos', 'route' => 'admin.customers.boncos', 'icon' => 'alert'],
            ],
        ],
        [
            'id' => 'billing',
            'label' => 'Keuangan',
            'items' => [
                ['key' => 'billing', 'label' => 'Langganan & Promo', 'route' => 'admin.billing.index', 'icon' => 'wallet'],
                ['key' => 'analytics', 'label' => 'Analitik MRR', 'route' => 'admin.billing.analytics', 'icon' => 'chart'],
                ['key' => 'webhooks', 'label' => 'Webhook Mayar', 'route' => 'admin.billing.webhooks', 'icon' => 'webhook'],
            ],
        ],
        [
            'id' => 'pricing',
            'label' => 'Mesin Harga',
            'items' => [
                ['key' => 'pricing', 'label' => 'Platform & Campaign', 'route' => 'admin.pricing.index', 'icon' => 'calc'],
                ['key' => 'promo-research', 'label' => 'Riset Promo User', 'route' => 'admin.pricing.research', 'icon' => 'chart', 'badge' => $newPromoResearchCount],
                ['key' => 'units', 'label' => 'Satuan Standar', 'route' => 'admin.pricing.units', 'icon' => 'tag'],
            ],
        ],
        [
            'id' => 'comms',
            'label' => 'Komunikasi',
            'items' => [
                ['key' => 'broadcast', 'label' => 'Broadcast WA', 'route' => 'admin.comms.broadcast', 'icon' => 'send'],
                ['key' => 'wa-logs', 'label' => 'Log Pesan WA', 'route' => 'admin.comms.wa-logs', 'icon' => 'log'],
                ['key' => 'announcements', 'label' => 'Pengumuman App', 'route' => 'admin.comms.announcements', 'icon' => 'megaphone'],
            ],
        ],
        [
            'id' => 'system',
            'label' => 'Sistem & Tim',
            'items' => array_values(array_filter([
                ['key' => 'system', 'label' => 'Sistem & UU PDP', 'route' => 'admin.system.index', 'icon' => 'settings'],
                ['key' => 'health', 'label' => 'Kesehatan Sistem', 'route' => 'admin.system.health', 'icon' => 'health'],
                $admin?->isSuperadmin() ? ['key' => 'team', 'label' => 'Tim Admin', 'route' => 'admin.system.team', 'icon' => 'shield'] : null,
                ['key' => 'audit', 'label' => 'Log Audit', 'route' => 'admin.system.audit', 'icon' => 'audit'],
                ['key' => 'cms', 'label' => 'CMS & Status', 'route' => 'admin.cms.index', 'icon' => 'doc'],
            ])),
        ],
    ];

    $defaultOpenGroup = 'customers';
    foreach ($collapsibleGroups as $group) {
        if (collect($group['items'])->contains(fn (array $it): bool => $it['key'] === $currentMenu)) {
            $defaultOpenGroup = $group['id'];
            break;
        }
    }

    $mobileTabs = [
        ['key' => 'dashboard', 'label' => 'Ringkas', 'route' => 'admin.dashboard', 'active' => $currentMenu === 'dashboard'],
        ['key' => 'action-center', 'label' => 'Tindakan', 'route' => 'admin.action-center', 'active' => $currentMenu === 'action-center'],
        ['key' => 'merchants', 'label' => 'Customer', 'route' => 'admin.merchants.index', 'active' => in_array($currentMenu, ['merchants', 'acquisition', 'marketing-links', 'segments', 'boncos'], true)],
        ['key' => 'billing', 'label' => 'Keuangan', 'route' => 'admin.billing.index', 'active' => in_array($currentMenu, ['billing', 'analytics', 'webhooks'], true)],
        ['key' => 'system', 'label' => 'Sistem', 'route' => 'admin.system.index', 'active' => in_array($currentMenu, ['system', 'health', 'team', 'audit', 'cms', 'pricing', 'promo-research', 'units', 'broadcast', 'wa-logs', 'announcements', 'profile'], true)],
    ];
@endphp
<!DOCTYPE html>
<html lang="id"
      data-rinciin-mode="{{ $appearanceMode }}"
      data-rinciin-theme="{{ $themeColor }}"
      style="color-scheme: {{ $appearanceMode }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="rinciin-appearance-url" content="{{ route('admin.profile.appearance') }}">
    <title>{{ $title }} · Rinciin Admin</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon-64.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/rinciin/rinciin-icon-192.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <script>
        try {
            if (localStorage.getItem('rinciin_admin_sidebar_ciut') === '1') {
                document.documentElement.classList.add('admin-sidebar-ciut');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="rinciin-app-shell min-h-screen bg-[#FAFAFA] text-[#18181B] antialiased font-sans lg:h-screen lg:overflow-hidden lg:bg-[#EA580C]"
      data-rinciin-app
      x-data="{
          ciut: document.documentElement.classList.contains('admin-sidebar-ciut'),
          openGroup: @js($defaultOpenGroup),
          alihAdminCiut() {
              this.ciut = ! this.ciut;
              document.documentElement.classList.toggle('admin-sidebar-ciut', this.ciut);
              try { localStorage.setItem('rinciin_admin_sidebar_ciut', this.ciut ? '1' : '0'); } catch (e) {}
          },
          toggleGroup(id) {
              this.openGroup = this.openGroup === id ? '' : id;
          }
      }">

    {{-- Desktop Left Sidebar (Solid Brand Color, zero visible scrollbar, accordion groups) --}}
    <aside class="panel-sidebar admin-panel-sidebar hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:bg-[#EA580C] z-30 overflow-hidden">
        <div class="sidebar-kepala h-14 px-4 border-b border-white/20 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="rinciin-logo-plate w-8 h-8 rounded-xl bg-white flex items-center justify-center p-1 shadow-xs shrink-0">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="text-base text-white tracking-tight truncate">Rinciin</span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] text-white uppercase tracking-wide shrink-0">Admin</span>
            </a>
            <button type="button"
                    @click="alihAdminCiut()"
                    aria-label="Sembunyikan sidebar"
                    title="Sembunyikan sidebar"
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>
        </div>

        <nav class="sidebar-nav admin-sidebar-nav flex-1 overflow-y-auto px-3 py-3 space-y-2">
            {{-- Pinned Ringkasan --}}
            <div class="space-y-0.5 pb-2 border-b border-white/15">
                @foreach ($pinnedItems as $item)
                    @php $isActive = $currentMenu === $item['key']; @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center justify-between gap-2 px-3 py-2 rounded-full text-[13px] transition {{ $isActive ? 'bg-white text-[#EA580C]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            @if ($item['icon'] === 'dashboard')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                            @else
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13h4l2 3h4l2-3h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5.45 5.11L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.45-6.89A2 2 0 0016.76 4H7.24a2 2 0 00-1.79 1.11z"/></svg>
                            @endif
                            <span class="truncate">{{ $item['label'] }}</span>
                        </span>
                        @if (!empty($item['badge']) && $item['badge'] > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] tabular-nums {{ $isActive ? 'bg-[#EA580C] text-white' : 'bg-white text-[#C2410C]' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Collapsible Accordion Groups (fits cleanly inside 720p/800p without scrollbar) --}}
            @foreach ($collapsibleGroups as $group)
                @php
                    $groupBadgeSum = (int) collect($group['items'])->sum(fn (array $it): int => (int) ($it['badge'] ?? 0));
                    $groupHasActive = collect($group['items'])->contains(fn (array $it): bool => $it['key'] === $currentMenu);
                @endphp
                <div class="space-y-0.5">
                    <button type="button"
                            @click="toggleGroup('{{ $group['id'] }}')"
                            :aria-expanded="(openGroup === '{{ $group['id'] }}').toString()"
                            class="w-full px-3 py-2 rounded-xl flex items-center justify-between gap-2 text-[11px] uppercase tracking-wider transition cursor-pointer {{ $groupHasActive ? 'text-white bg-white/10' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                        <span class="truncate">{{ $group['label'] }}</span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            @if ($groupBadgeSum > 0)
                                <span x-show="openGroup !== '{{ $group['id'] }}'" class="px-1.5 py-0.2 rounded-full bg-white text-[#C2410C] text-[10px] tabular-nums">
                                    {{ $groupBadgeSum }}
                                </span>
                            @endif
                            <svg class="w-3.5 h-3.5 transition-transform duration-150"
                                 :class="openGroup === '{{ $group['id'] }}' ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </button>

                    <div x-show="openGroup === '{{ $group['id'] }}'" x-collapse class="space-y-0.5 pt-0.5 pl-1">
                        @foreach ($group['items'] as $item)
                            @php $isActive = $currentMenu === $item['key']; @endphp
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-full text-[13px] transition {{ $isActive ? 'bg-white text-[#EA580C]' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    @switch($item['icon'])
                                        @case('users')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87m-4-12a4 4 0 010 7.75"/></svg>
                                            @break
                                        @case('funnel')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/></svg>
                                            @break
                                        @case('link')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                                            @break
                                        @case('segments')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.21 15.89A10 10 0 118 2.83"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 12A10 10 0 0012 2v10z"/></svg>
                                            @break
                                        @case('alert')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/></svg>
                                            @break
                                        @case('wallet')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg>
                                            @break
                                        @case('chart')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M7 16v-5m5 5V7m5 9v-3"/></svg>
                                            @break
                                        @case('webhook')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                            @break
                                        @case('calc')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8"/></svg>
                                            @break
                                        @case('tag')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><circle cx="7" cy="7" r="1.5"/></svg>
                                            @break
                                        @case('send')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                                            @break
                                        @case('log')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                                            @break
                                        @case('megaphone')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l18-5v12L3 13v-2zm3 3l2 6h3l-1.5-5.5"/></svg>
                                            @break
                                        @case('settings')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                                            @break
                                        @case('health')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                                            @break
                                        @case('shield')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                            @break
                                        @case('audit')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            @break
                                        @default
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                                    @endswitch
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if (!empty($item['badge']) && $item['badge'] > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] tabular-nums {{ $isActive ? 'bg-[#EA580C] text-white' : 'bg-white text-[#C2410C]' }}">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="sidebar-bawah p-2.5 border-t border-white/20 shrink-0">
            <a href="{{ route('admin.profile.edit') }}"
               class="flex items-center gap-2.5 p-2 rounded-2xl bg-white/15 hover:bg-white/25 text-white transition">
                <span class="w-9 h-9 rounded-full bg-white text-[#EA580C] text-xs flex items-center justify-center shrink-0">
                    {{ $admin?->initials() ?? 'AD' }}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs text-white truncate">{{ $admin?->name ?? 'Admin Rinciin' }}</div>
                    <div class="text-[10px] text-white/80 uppercase tracking-wide truncate">{{ $admin?->role ?? 'superadmin' }}</div>
                </div>
            </a>
        </div>
    </aside>

    {{-- Inset Boxed Content Frame (locked viewport height on desktop so header never leaks corners) --}}
    <div class="admin-konten-utama min-h-screen flex flex-col lg:h-screen lg:pl-64 lg:pr-3 lg:pb-3 lg:pt-2">
        {{-- Top Admin Context Strip (Desktop Only) --}}
        <div class="admin-context-strip hidden lg:flex items-center justify-between gap-4 px-4 pb-2 text-xs text-white/95 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[11px]">
                    {{ strtoupper($admin?->role ?? 'superadmin') }}
                </span>
                <span class="text-white/90 truncate">Panel Kontrol &amp; Customer 360 Rinciin</span>
                @if ($isMaintenance)
                    <a href="{{ route('admin.system.health') }}" class="px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px]">
                        Mode Maintenance Aktif
                    </a>
                @endif
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('admin.action-center') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 text-white text-[11px] transition">
                    <span>Pusat Tindakan</span>
                    <span class="px-1.5 py-0.2 rounded-full bg-white text-[#C2410C] text-[10px] tabular-nums">{{ $actionCenterCount }}</span>
                </a>
                <a href="{{ route('landing') }}" target="_blank" rel="noopener noreferrer" class="text-white/90 hover:text-white hover:underline text-[11px]">
                    Lihat Situs Publik ↗
                </a>
            </div>
        </div>

        <div class="rinciin-main-frame min-h-screen flex-1 flex flex-col min-w-0 bg-[#FAFAFA] lg:min-h-0 lg:bg-white lg:rounded-[28px] lg:shadow-[0_12px_36px_rgba(24,24,27,0.14)] lg:overflow-y-auto lg:overflow-x-clip">
            {{-- Mobile Liquid Glass Header --}}
            <div class="lg:hidden sticky top-2 z-30 px-4 pt-2.5">
                <header class="rinciin-glass-pill h-14 px-3.5 rounded-full flex items-center justify-between gap-2 text-white">
                    <div class="flex items-center gap-2 min-w-0">
                        @if ($backUrl)
                            <a href="{{ $backUrl }}" aria-label="Kembali" class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </a>
                        @else
                            <a href="{{ route('admin.dashboard') }}" class="rinciin-logo-plate w-8 h-8 rounded-full bg-white flex items-center justify-center p-1 shrink-0">
                                <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-5 h-5 object-contain">
                            </a>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm leading-tight truncate">{{ $resolvedTitle }}</div>
                            @if ($headerBadge)
                                <div class="text-[10px] text-white/85 truncate">{{ $headerBadge }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick="window.setRinciinAppearance && window.setRinciinAppearance({ mode: document.documentElement.dataset.rinciinMode === 'dark' ? 'light' : 'dark' })"
                                aria-label="Ganti mode terang atau gelap"
                                class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                        </button>
                        <a href="{{ route('admin.profile.edit') }}" class="rinciin-header-avatar w-8 h-8 rounded-full bg-white text-[#EA580C] text-[11px] flex items-center justify-center">
                            {{ $admin?->initials() ?? 'AD' }}
                        </a>
                    </div>
                </header>
            </div>

            {{-- Desktop Sticky Top Header (always contains sidebar expand/collapse button!) --}}
            <header class="hidden lg:flex h-16 px-6 lg:bg-[#FFFFFF]/95 backdrop-blur-md lg:border-b lg:border-[#E4E4E7] items-center justify-between gap-4 sticky top-0 z-20 shrink-0 lg:rounded-t-[28px]">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="alihAdminCiut()"
                            class="-ml-1 inline-flex rounded-xl p-2 text-[#71717A] hover:bg-[#F4F4F5] hover:text-[#18181B] cursor-pointer shrink-0 transition"
                            :aria-label="ciut ? 'Tampilkan sidebar admin' : 'Sembunyikan sidebar admin'"
                            :title="ciut ? 'Tampilkan sidebar admin' : 'Sembunyikan sidebar admin'"
                            :aria-expanded="(! ciut).toString()">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                    </button>

                    @if ($backUrl)
                        <a href="{{ $backUrl }}" aria-label="Kembali" class="w-9 h-9 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] text-[#52525B] flex items-center justify-center shrink-0 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @endif
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-base font-normal text-[#18181B] truncate">{{ $resolvedTitle }}</h1>
                            @if ($headerBadge)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">{{ $headerBadge }}</span>
                            @endif
                        </div>
                        @if ($headerSubtitle)
                            <p class="text-xs text-[#71717A] truncate">{{ $headerSubtitle }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0" x-data="{ openMenu: false }">
                    <button type="button"
                            onclick="window.setRinciinAppearance && window.setRinciinAppearance({ mode: document.documentElement.dataset.rinciinMode === 'dark' ? 'light' : 'dark' })"
                            class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#FED7AA] text-xs text-[#52525B] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 text-[#EA580C]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                        <span>Mode</span>
                    </button>

                    <div class="relative" @click.outside="openMenu = false">
                        <button type="button"
                                @click="openMenu = !openMenu"
                                class="h-9 pl-2 pr-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] inline-flex items-center gap-2 text-xs text-[#18181B] cursor-pointer transition">
                            <span class="w-6 h-6 rounded-full bg-[#EA580C] text-white text-[10px] flex items-center justify-center">
                                {{ $admin?->initials() ?? 'AD' }}
                            </span>
                            <span class="max-w-[120px] truncate">{{ $admin?->name ?? 'Admin' }}</span>
                            <svg class="w-3.5 h-3.5 text-[#71717A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="openMenu"
                             x-cloak
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-[#E4E4E7] shadow-lg p-2 space-y-1 z-40">
                            <div class="px-3 py-2 border-b border-[#E4E4E7]">
                                <div class="text-xs text-[#18181B] truncate">{{ $admin?->name }}</div>
                                <div class="text-[11px] text-[#71717A] truncate">{{ $admin?->email }}</div>
                            </div>
                            <a href="{{ route('admin.profile.edit') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-[#FAFAFA] text-xs text-[#18181B]">
                                <span>Tampilan, Tema &amp; Sandi</span>
                                <span class="text-[#71717A]">›</span>
                            </a>
                            <div class="px-3 py-1.5 flex items-center justify-between gap-1.5">
                                @foreach (['shopeefood' => '#EA580C', 'gofood' => '#EE2737', 'grabfood' => '#00B14F', 'maximfood' => '#F5C400'] as $tKey => $tHex)
                                    <button type="button"
                                            onclick="window.setRinciinAppearance && window.setRinciinAppearance({ theme: '{{ $tKey }}' })"
                                            class="w-7 h-7 rounded-full border border-[#E4E4E7] cursor-pointer"
                                            style="background-color: {{ $tHex }}"
                                            aria-label="Tema {{ $tKey }}"></button>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('admin.logout') }}" class="pt-1 border-t border-[#E4E4E7]">
                                @csrf
                                <button type="submit" class="w-full text-left px-3 py-2 rounded-xl hover:bg-[#FEF2F2] text-xs text-[#DC2626] cursor-pointer">
                                    Keluar Panel Admin
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Content --}}
            <main class="flex-1 min-w-0 w-full max-w-6xl mx-auto px-4 lg:px-6 py-5 pb-28 lg:pb-8 space-y-5">
                @if (session('success'))
                    <div class="rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] px-4 py-3 text-sm text-[#15803D]">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] px-4 py-3 text-sm text-[#DC2626]">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] px-4 py-3 text-sm text-[#DC2626]">
                        <ul class="list-disc pl-5 space-y-0.5 text-xs">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Floating Liquid Glass Dock (5 Tabs matching User Dashboard) --}}
    <div class="lg:hidden fixed inset-x-0 bottom-0 z-30 px-4 pb-3 pointer-events-none">
        <nav class="rinciin-glass-dock pointer-events-auto relative mx-auto max-w-md h-[74px] rounded-full flex items-center p-1.5" aria-label="Navigasi admin">
            @foreach ($mobileTabs as $tab)
                <a href="{{ route($tab['route']) }}" class="relative flex-1 h-full flex items-center justify-center rounded-full">
                    <div class="{{ $tab['active'] ? 'rinciin-liquid-bubble w-full h-full rounded-full flex flex-col items-center justify-center gap-0.5 text-[10px] leading-tight' : 'rinciin-dock-idle w-full h-full rounded-full flex flex-col items-center justify-center gap-0.5 text-[10px] leading-tight' }}">
                        @switch($tab['key'])
                            @case('dashboard')
                                <svg class="w-4 h-4 {{ $tab['active'] ? 'rinciin-dock-active' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                                @break
                            @case('action-center')
                                <svg class="w-4 h-4 {{ $tab['active'] ? 'rinciin-dock-active' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13h4l2 3h4l2-3h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5.45 5.11L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.45-6.89A2 2 0 0016.76 4H7.24a2 2 0 00-1.79 1.11z"/></svg>
                                @break
                            @case('merchants')
                                <svg class="w-4 h-4 {{ $tab['active'] ? 'rinciin-dock-active' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                @break
                            @case('billing')
                                <svg class="w-4 h-4 {{ $tab['active'] ? 'rinciin-dock-active' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg>
                                @break
                            @default
                                <svg class="w-4 h-4 {{ $tab['active'] ? 'rinciin-dock-active' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33"/></svg>
                        @endswitch
                        <span class="{{ $tab['active'] ? 'rinciin-dock-active' : '' }}">{{ $tab['label'] }}</span>
                    </div>
                </a>
            @endforeach
        </nav>
    </div>
</body>
</html>
