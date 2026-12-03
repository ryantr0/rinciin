@props([
    'title' => 'Aplikasi Rinciin',
    'activeMenu' => 'calculator',
    'headerTitle' => 'Hitung Cepat',
    'headerBadge' => null,
    'backUrl' => null,
])
@php
    $user = $currentUser ?? auth()->user();
    $profile = $activeProfile ?? null;
    $isPro = $user?->isProActive() ?? false;
    $entitlement = app(\App\Services\Billing\EntitlementService::class);
    $quotaLimit = $entitlement->freeQuotaLimit();
    $menuFeature = match ($activeMenu) {
        'products' => \App\Services\Billing\EntitlementService::FEATURE_HPP,
        'sales' => \App\Services\Billing\EntitlementService::FEATURE_SALES,
        'cashflow' => \App\Services\Billing\EntitlementService::FEATURE_CASHFLOW,
        default => \App\Services\Billing\EntitlementService::FEATURE_CALCULATOR,
    };
    $remaining = $entitlement->remainingFeatureQuota($user, $menuFeature);
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <x-seo-head :title="$title.' - Rinciin'" description="Workspace merchant Rinciin untuk hitung harga jual 4 platform, rincian HPP, penjualan, dan arus kas harian." robots="noindex, nofollow" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try { document.documentElement.classList.toggle('sidebar-ciut', localStorage.rinciinSidebarCiut === '1'); } catch (e) {}
    </script>
</head>
<body data-rinciin-app class="h-full min-h-screen bg-[#FAFAFA] text-[#18181B] antialiased lg:h-screen lg:overflow-hidden lg:bg-[#EA580C]"
      x-data="{
          ciut: document.documentElement.classList.contains('sidebar-ciut'),
          alihCiut() {
              this.ciut = ! this.ciut;
              document.documentElement.classList.toggle('sidebar-ciut', this.ciut);
              try { localStorage.rinciinSidebarCiut = this.ciut ? '1' : '0'; } catch (e) {}
          }
      }">

    {{-- Desktop Left Sidebar (Orange Rinciin layer behind boxed page) --}}
    <aside class="panel-sidebar fixed inset-y-0 left-0 z-40 hidden lg:flex lg:w-72 flex-col bg-transparent px-5 py-6 justify-between">
        <div class="space-y-6 overflow-y-auto overflow-x-hidden px-0.5">
            <div class="flex items-center px-1">
                <a href="{{ route('app.calculator.index') }}" class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-white flex items-center justify-center p-1.5 shadow-sm">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-medium text-lg tracking-tight text-white">Rinciin</span>
                </a>
            </div>

            {{-- 4 Main Navigation Menus on Orange Sidebar --}}
            <nav class="space-y-2.5">
                <a href="{{ route('app.calculator.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-[15px] font-medium transition {{ $activeMenu === 'calculator' ? 'bg-white text-[#EA580C] shadow-sm' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Hitung Cepat</span>
                </a>

                <a href="{{ route('app.products.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-[15px] font-medium transition {{ $activeMenu === 'products' ? 'bg-white text-[#EA580C] shadow-sm' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Tambah Menu</span>
                </a>

                <a href="{{ route('app.sales.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-[15px] font-medium transition {{ $activeMenu === 'sales' ? 'bg-white text-[#EA580C] shadow-sm' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Penjualan &amp; Pendapatan</span>
                </a>

                <a href="{{ route('app.cashflow.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-[15px] font-medium transition {{ $activeMenu === 'cashflow' ? 'bg-white text-[#EA580C] shadow-sm' : 'text-white/90 hover:bg-white/15 hover:text-white' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Arus Kas</span>
                </a>
            </nav>

            {{-- Platform Didukung 2x2 rapat dengan background putih per logo agar jelas di sidebar orange --}}
            <div class="px-1 pt-2 space-y-2.5">
                <div class="text-xs font-medium text-white/85">Platform Didukung</div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-white rounded-xl h-10 px-2.5 flex items-center justify-center shadow-xs">
                        <img src="/images/platforms/shopeefood_full.svg" alt="ShopeeFood" class="h-7 w-auto object-contain">
                    </div>
                    <div class="bg-white rounded-xl h-10 px-2.5 flex items-center justify-center shadow-xs">
                        <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-3.5 w-auto object-contain">
                    </div>
                    <div class="bg-white rounded-xl h-10 px-2.5 flex items-center justify-center shadow-xs">
                        <img src="/images/platforms/Gofood_logo.svg" alt="GoFood" class="h-4 w-auto object-contain">
                    </div>
                    <div class="bg-white rounded-xl h-10 px-2.5 flex items-center justify-center shadow-xs">
                        <img src="/images/platforms/maxim_full.png" alt="Maxim Food" class="h-4 w-auto object-contain">
                    </div>
                </div>
            </div>
        </div>

        {{-- Sidebar Footer Profil bersih tanpa background kartu di atas sidebar orange --}}
        <a href="{{ route('app.profile.edit') }}"
           class="group flex items-center justify-between gap-3 pt-3.5 px-1 border-t border-white/20 transition shrink-0">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                @if ($user?->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user?->displayName() }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-white/90 shadow-xs shrink-0">
                @else
                    <span class="w-10 h-10 rounded-full bg-white text-[#EA580C] font-medium text-xs flex items-center justify-center shadow-xs shrink-0">{{ $user?->initials() }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium text-white group-hover:text-white/90 transition truncate">{{ $user?->displayName() }}</div>
                    <div class="text-xs text-white/80 truncate">{{ $user?->email_optional ?: $user?->formattedWhatsapp() }}</div>
                </div>
            </div>
            <svg class="w-4 h-4 text-white/80 group-hover:text-white group-hover:translate-x-0.5 transition shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </aside>

    {{-- Inset Boxed Page Frame (Pesanvo desktop container) --}}
    <div class="konten-utama lg:h-screen lg:pl-72 lg:pr-2.5 lg:py-2.5">
        <div class="min-h-screen lg:min-h-0 lg:flex lg:h-full lg:flex-col lg:rounded-2xl lg:border lg:border-white/20 lg:bg-white lg:overflow-y-auto lg:shadow-lg">

            {{-- GAP-02: Banner Mode Support Impersonation --}}
            @if (!empty($impersonatedByAdminName))
                <div class="sticky top-0 z-50 bg-[#DC2626] text-white px-4 py-2.5 text-xs sm:text-sm font-normal flex flex-wrap items-center justify-between gap-2 shrink-0 lg:rounded-t-2xl">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-white text-[#DC2626] font-normal text-[11px]">MODE SUPPORT ADMIN</span>
                        <span>Anda ({{ $impersonatedByAdminName }}) sedang melihat akun {{ $profile?->business_name_optional ?? $user?->displayName() }} ({{ $user?->formattedWhatsapp() }})</span>
                    </div>
                    <form method="POST" action="{{ route('app.impersonate.exit') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-lg bg-white text-[#DC2626] font-normal text-xs hover:bg-[#FEF2F2] transition cursor-pointer">
                            Kembali ke Admin Panel
                        </button>
                    </form>
                </div>
            @endif

            {{-- Unified Header: Mobile Clear Liquid Glass Pill / Desktop Clean Sticky Header --}}
            <header class="fixed {{ !empty($impersonatedByAdminName) ? 'top-14' : 'top-3.5' }} inset-x-4 max-w-lg mx-auto z-40 h-16 px-3.5 rounded-full rinciin-glass-pill lg:sticky lg:top-0 lg:inset-x-auto lg:max-w-none lg:mx-0 lg:z-30 lg:h-16 lg:px-6 lg:rounded-none lg:bg-[#FFFFFF]/95 lg:backdrop-blur lg:shadow-none lg:border-0 lg:border-b lg:border-[#E4E4E7] flex items-center justify-between gap-2.5 shrink-0 {{ empty($impersonatedByAdminName) ? 'lg:rounded-t-2xl' : '' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" @click="alihCiut()"
                            class="-ml-1 hidden rounded-lg p-2 text-[#71717A] hover:bg-[#F4F4F5] hover:text-[#18181B] lg:inline-flex cursor-pointer"
                            :aria-label="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'"
                            :title="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'"
                            :aria-expanded="(! ciut).toString()">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                    </button>

                    @if ($backUrl)
                        <a href="{{ $backUrl }}" class="w-10 h-10 rounded-full border border-white/80 lg:border-[#E4E4E7] bg-white/80 lg:bg-white flex items-center justify-center text-[#18181B] shadow-2xs shrink-0 hover:bg-white transition" aria-label="Kembali">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @else
                        <a href="{{ route('app.calculator.index') }}" class="lg:hidden w-10 h-10 rounded-[13px] bg-white/90 border border-white shadow-xs flex items-center justify-center p-1.5 shrink-0">
                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                        </a>
                    @endif
                    <h1 class="font-medium text-[15px] sm:text-base lg:text-[17px] tracking-tight text-[#18181B] truncate">{{ $headerTitle }}</h1>
                </div>

                <div class="flex lg:hidden items-center shrink-0">
                    {{-- Mobile Header Right: Avatar Profil saja tanpa badge/icon setting --}}
                    <a href="{{ route('app.profile.edit') }}"
                       class="w-9 h-9 rounded-full overflow-hidden border {{ $activeMenu === 'profile' ? 'border-[#EA580C] ring-2 ring-[#EA580C]/25' : 'border-white/90' }} bg-[#EA580C] text-white flex items-center justify-center shadow-xs transition shrink-0"
                       aria-label="Profil"
                       title="Profil">
                        @if ($user?->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user?->displayName() }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-xs font-medium">{{ $user?->initials() }}</span>
                        @endif
                    </a>
                </div>
            </header>

            <main class="max-w-6xl w-full mx-auto px-4 lg:px-8 pt-24 lg:pt-5 pb-28 lg:pb-10 space-y-4">
                {{-- GAP-16: Expired Subscription Read-Only Banner --}}
                @if ($user?->plan_status?->value === 'expired')
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-sm text-[#991B1B]">
                            <span class="font-normal">Masa Pro Anda sudah berakhir.</span> Data lama Anda tetap aman tersimpan. Perpanjang Rp 12.000/bulan via QRIS untuk lanjut catat Rincian HPP, Penjualan &amp; Arus Kas.
                        </div>
                        <a href="{{ route('app.billing.paywall') }}" class="shrink-0 px-4 py-2.5 rounded-xl bg-[#EA580C] text-white text-sm font-normal text-center">Perpanjang QRIS</a>
                    </div>
                @endif

                {{-- Flash Messages --}}
                @if (session('success'))
                    <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] px-4 py-3 text-sm font-medium text-[#C2410C]">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('info'))
                    <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] px-4 py-3 text-sm font-medium text-[#18181B]">
                        {{ session('info') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] px-4 py-3 text-sm font-normal text-[#DC2626]">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] px-4 py-3 text-sm text-[#DC2626] space-y-1">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile Bottom 5-Tab Clear Liquid Glass Floating Dock (gaya Flustra mobile) --}}
    @php
        $dockActiveIndex = match ($activeMenu) {
            'calculator' => 0,
            'products' => 1,
            'sales' => 2,
            'cashflow' => 3,
            'profile' => 4,
            default => -1,
        };
    @endphp
    <div class="fixed bottom-4 rinciin-dock-safe inset-x-3 z-50 max-w-lg mx-auto lg:hidden transition-all duration-300 ease-out origin-bottom"
         x-data="{
             activeTab: {{ $dockActiveIndex }},
             hoverTab: null,
             isShrunk: false,
             lastScrollY: 0,
             initScrollListener() {
                 window.addEventListener('scroll', () => {
                     const currentScrollY = window.scrollY || document.documentElement.scrollTop || 0;
                     if (currentScrollY > this.lastScrollY && currentScrollY > 60) {
                         this.isShrunk = true;
                     } else if (currentScrollY < this.lastScrollY) {
                         this.isShrunk = false;
                     }
                     this.lastScrollY = currentScrollY <= 0 ? 0 : currentScrollY;
                 }, { passive: true });
             }
         }"
         x-init="initScrollListener()"
         :class="isShrunk ? 'scale-[0.92] translate-y-1.5 opacity-90' : 'scale-100 translate-y-0 opacity-100'">
        <nav class="rinciin-glass-dock rounded-full px-1 py-1.5 flex items-center relative w-full h-16 transition-all duration-300" aria-label="Navigasi utama">
            {{-- Sliding Active Liquid Glass Bubble Indicator --}}
            <div class="absolute inset-y-1.5 transition-all duration-500 rinciin-cubic-spring pointer-events-none z-0"
                 :style="'width: 20%; left: ' + (activeTab >= 0 ? (activeTab * 20) : 0) + '%; opacity: ' + (activeTab >= 0 ? 1 : 0) + ';'">
                <div class="rinciin-liquid-bubble w-full h-full relative overflow-hidden">
                    <div class="rinciin-shimmer-beam"></div>
                </div>
            </div>

            {{-- Ghost Hover Pill Indicator --}}
            <div class="absolute inset-y-1.5 transition-all duration-300 ease-out pointer-events-none z-0"
                 :style="'width: 20%; left: ' + (hoverTab !== null && hoverTab !== activeTab ? (hoverTab * 20) : 0) + '%; opacity: ' + (hoverTab !== null && hoverTab !== activeTab ? 1 : 0) + ';'">
                <div class="rinciin-ghost-bubble w-full h-full"></div>
            </div>

            {{-- 1: Hitung Cepat --}}
            <a href="{{ route('app.calculator.index') }}"
               @click="activeTab = 0"
               @mouseenter="hoverTab = 0"
               @mouseleave="hoverTab = null"
               class="flex-1 min-w-0 inline-flex flex-col items-center justify-center h-full relative z-10 group px-0.5">
                <div class="flex flex-col items-center justify-center transition-all duration-300 transform group-active:scale-90 {{ $activeMenu === 'calculator' ? 'text-[#EA580C] scale-[1.03]' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    <svg class="w-[18px] h-[18px] mb-0.5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="{{ $activeMenu === 'calculator' ? '2.2' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span class="text-[9px] sm:text-[10px] font-normal tracking-tight leading-none whitespace-nowrap">Hitung Cepat</span>
                </div>
            </a>

            {{-- 2: Tambah Menu --}}
            <a href="{{ route('app.products.index') }}"
               @click="activeTab = 1"
               @mouseenter="hoverTab = 1"
               @mouseleave="hoverTab = null"
               class="flex-1 min-w-0 inline-flex flex-col items-center justify-center h-full relative z-10 group px-0.5">
                <div class="flex flex-col items-center justify-center transition-all duration-300 transform group-active:scale-90 {{ $activeMenu === 'products' ? 'text-[#EA580C] scale-[1.03]' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    <svg class="w-[18px] h-[18px] mb-0.5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="{{ $activeMenu === 'products' ? '2.2' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span class="text-[9px] sm:text-[10px] font-normal tracking-tight leading-none whitespace-nowrap">Tambah Menu</span>
                </div>
            </a>

            {{-- 3: Penjualan --}}
            <a href="{{ route('app.sales.index') }}"
               @click="activeTab = 2"
               @mouseenter="hoverTab = 2"
               @mouseleave="hoverTab = null"
               class="flex-1 min-w-0 inline-flex flex-col items-center justify-center h-full relative z-10 group px-0.5">
                <div class="flex flex-col items-center justify-center transition-all duration-300 transform group-active:scale-90 {{ $activeMenu === 'sales' ? 'text-[#EA580C] scale-[1.03]' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    <svg class="w-[18px] h-[18px] mb-0.5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="{{ $activeMenu === 'sales' ? '2.2' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span class="text-[9px] sm:text-[10px] font-normal tracking-tight leading-none whitespace-nowrap">Penjualan</span>
                </div>
            </a>

            {{-- 4: Arus Kas --}}
            <a href="{{ route('app.cashflow.index') }}"
               @click="activeTab = 3"
               @mouseenter="hoverTab = 3"
               @mouseleave="hoverTab = null"
               class="flex-1 min-w-0 inline-flex flex-col items-center justify-center h-full relative z-10 group px-0.5">
                <div class="flex flex-col items-center justify-center transition-all duration-300 transform group-active:scale-90 {{ $activeMenu === 'cashflow' ? 'text-[#EA580C] scale-[1.03]' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    <svg class="w-[18px] h-[18px] mb-0.5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="{{ $activeMenu === 'cashflow' ? '2.2' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span class="text-[9px] sm:text-[10px] font-normal tracking-tight leading-none whitespace-nowrap">Arus Kas</span>
                </div>
            </a>

            {{-- 5: Setting (Profil & Usaha) --}}
            <a href="{{ route('app.profile.edit') }}"
               @click="activeTab = 4"
               @mouseenter="hoverTab = 4"
               @mouseleave="hoverTab = null"
               class="flex-1 min-w-0 inline-flex flex-col items-center justify-center h-full relative z-10 group px-0.5">
                <div class="flex flex-col items-center justify-center transition-all duration-300 transform group-active:scale-90 {{ $activeMenu === 'profile' ? 'text-[#EA580C] scale-[1.03]' : 'text-[#52525B] hover:text-[#18181B]' }}">
                    <svg class="w-[18px] h-[18px] mb-0.5 transition-transform duration-300 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="{{ $activeMenu === 'profile' ? '2.2' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span class="text-[9px] sm:text-[10px] font-normal tracking-tight leading-none whitespace-nowrap">Setting</span>
                </div>
            </a>
        </nav>
    </div>
</body>
</html>
