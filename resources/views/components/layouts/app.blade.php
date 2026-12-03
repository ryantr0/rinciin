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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try { document.documentElement.classList.toggle('sidebar-ciut', localStorage.rinciinSidebarCiut === '1'); } catch (e) {}
    </script>
</head>
<body class="h-full min-h-screen bg-[#FAFAFA] text-[#18181B] antialiased lg:h-screen lg:overflow-hidden lg:bg-[#FFF7ED]"
      x-data="{
          ciut: document.documentElement.classList.contains('sidebar-ciut'),
          alihCiut() {
              this.ciut = ! this.ciut;
              document.documentElement.classList.toggle('sidebar-ciut', this.ciut);
              try { localStorage.rinciinSidebarCiut = this.ciut ? '1' : '0'; } catch (e) {}
          }
      }">

    {{-- Desktop Left Sidebar (Pesanvo-style fixed layer behind boxed page) --}}
    <aside class="panel-sidebar fixed inset-y-0 left-0 z-40 hidden lg:flex lg:w-64 flex-col bg-transparent p-4 justify-between">
        <div class="space-y-4 overflow-y-auto pr-0.5">
            <div class="flex items-center px-1">
                <a href="{{ route('app.calculator.index') }}" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#FED7AA] flex items-center justify-center p-1 shadow-xs">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-bold text-lg tracking-tight text-[#18181B]">Rinciin</span>
                </a>
            </div>

            {{-- 4 Main Navigation Menus --}}
            <nav class="space-y-1">
                <a href="{{ route('app.calculator.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeMenu === 'calculator' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Hitung Cepat</span>
                </a>

                <a href="{{ route('app.products.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeMenu === 'products' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Tambah Produk</span>
                </a>

                <a href="{{ route('app.sales.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeMenu === 'sales' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Penjualan &amp; Pendapatan</span>
                </a>

                <a href="{{ route('app.cashflow.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeMenu === 'cashflow' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Arus Kas</span>
                </a>
            </nav>

            <div class="p-3 rounded-2xl border border-[#FED7AA] bg-white/90">
                <div class="text-[11px] font-semibold text-[#71717A] mb-2">Platform Didukung</div>
                <div class="grid grid-cols-4 gap-2 items-center">
                    <div class="bg-[#FAFAFA] rounded-lg p-1.5 border border-[#E4E4E7] flex items-center justify-center h-8"><img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="h-5 object-contain"></div>
                    <div class="bg-[#FAFAFA] rounded-lg p-1.5 border border-[#E4E4E7] flex items-center justify-center h-8"><img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-4 object-contain"></div>
                    <div class="bg-[#FAFAFA] rounded-lg p-1.5 border border-[#E4E4E7] flex items-center justify-center h-8"><img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="h-5 object-contain"></div>
                    <div class="bg-[#FAFAFA] rounded-lg p-1.5 border border-[#E4E4E7] flex items-center justify-center h-8"><img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-4 object-contain"></div>
                </div>
            </div>
        </div>

        <a href="{{ route('app.profile.edit') }}" class="flex items-center gap-3 p-3 rounded-2xl border border-[#FED7AA] hover:border-[#EA580C] transition bg-white/95 shrink-0">
            <span class="w-9 h-9 rounded-full bg-[#EA580C] text-white font-bold text-xs flex items-center justify-center shrink-0">{{ $user?->initials() }}</span>
            <div class="min-w-0">
                <div class="text-sm font-bold text-[#18181B] truncate">{{ $user?->displayName() }}</div>
                <div class="text-xs text-[#71717A] truncate">{{ $user?->email_optional ?: $user?->formattedWhatsapp() }}</div>
            </div>
        </a>
    </aside>

    {{-- Inset Boxed Page Frame (Pesanvo desktop container) --}}
    <div class="konten-utama lg:h-screen lg:pl-64 lg:pr-2.5 lg:py-2.5">
        <div class="min-h-screen lg:min-h-0 lg:flex lg:h-full lg:flex-col lg:rounded-2xl lg:border lg:border-[#E4E4E7] lg:bg-white lg:overflow-y-auto lg:shadow-xs">

            {{-- GAP-02: Banner Mode Support Impersonation --}}
            @if (!empty($impersonatedByAdminName))
                <div class="sticky top-0 z-50 bg-[#DC2626] text-white px-4 py-2.5 text-xs sm:text-sm font-semibold flex flex-wrap items-center justify-between gap-2 shrink-0 lg:rounded-t-2xl">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-white text-[#DC2626] font-bold text-[11px]">MODE SUPPORT ADMIN</span>
                        <span>Anda ({{ $impersonatedByAdminName }}) sedang melihat akun {{ $profile?->business_name_optional ?? $user?->displayName() }} ({{ $user?->formattedWhatsapp() }})</span>
                    </div>
                    <form method="POST" action="{{ route('app.impersonate.exit') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-lg bg-white text-[#DC2626] font-bold text-xs hover:bg-[#FEF2F2] transition cursor-pointer">
                            Kembali ke Admin Panel
                        </button>
                    </form>
                </div>
            @endif

            {{-- Sticky Header Inside Boxed Window --}}
            <header class="sticky top-0 z-30 shrink-0 bg-[#FFFFFF]/95 backdrop-blur border-b border-[#E4E4E7] px-4 lg:px-6 h-16 flex items-center justify-between gap-3 {{ empty($impersonatedByAdminName) ? 'lg:rounded-t-2xl' : '' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" @click="alihCiut()"
                            class="-ml-1 hidden rounded-lg p-2 text-[#71717A] hover:bg-[#F4F4F5] hover:text-[#18181B] lg:inline-flex cursor-pointer"
                            :aria-label="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'"
                            :title="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'"
                            :aria-expanded="(! ciut).toString()">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                    </button>

                    @if ($backUrl)
                        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-full border border-[#E4E4E7] bg-white flex items-center justify-center text-[#18181B] shrink-0" aria-label="Kembali">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @else
                        <a href="{{ route('app.calculator.index') }}" class="lg:hidden w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center p-1 shrink-0">
                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                        </a>
                    @endif
                    <h1 class="font-bold text-lg lg:text-xl tracking-tight text-[#18181B] truncate">{{ $headerTitle }}</h1>
                </div>

                <div class="flex lg:hidden items-center gap-2 shrink-0">
                    @if ($headerBadge)
                        <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]">
                            {{ $headerBadge }}
                        </span>
                    @endif

                    @if ($isPro)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                            Pro Aktif
                        </span>
                    @else
                        <a href="{{ route('app.billing.paywall') }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                            Gratis: {{ $remaining }}x lagi
                        </a>
                    @endif

                    {{-- Header-Only Profile Button --}}
                    <a href="{{ route('app.profile.edit') }}"
                       class="relative inline-flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full border {{ $activeMenu === 'profile' ? 'border-[#EA580C] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-white hover:border-[#EA580C]' }} transition">
                        <span class="w-7 h-7 rounded-full bg-[#EA580C] text-white text-xs font-bold flex items-center justify-center">{{ $user?->initials() }}</span>
                        <span class="hidden md:inline text-xs font-semibold text-[#18181B]">Profil</span>
                        <svg class="w-3.5 h-3.5 text-[#71717A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </a>
                </div>
            </header>

            <main class="max-w-6xl w-full mx-auto px-4 lg:px-8 pt-5 pb-24 lg:pb-10 space-y-4">
                {{-- GAP-16: Expired Subscription Read-Only Banner --}}
                @if ($user?->plan_status?->value === 'expired')
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-sm text-[#991B1B]">
                            <span class="font-bold">Masa Pro Anda sudah berakhir.</span> Data lama Anda tetap aman tersimpan. Perpanjang Rp 12.000/bulan via QRIS untuk lanjut catat Rincian HPP, Penjualan &amp; Arus Kas.
                        </div>
                        <a href="{{ route('app.billing.paywall') }}" class="shrink-0 px-4 py-2.5 rounded-xl bg-[#EA580C] text-white text-sm font-bold text-center">Perpanjang QRIS</a>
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
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] px-4 py-3 text-sm font-semibold text-[#DC2626]">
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

    {{-- Mobile Bottom 4-Tab Floating Dock (NO Profile tab here!) --}}
    <nav class="lg:hidden fixed bottom-3 inset-x-3 z-40 bg-[#FFFFFF]/95 backdrop-blur border border-[#E4E4E7] rounded-3xl shadow-lg px-2 py-1.5 grid grid-cols-4 gap-1">
        <a href="{{ route('app.calculator.index') }}"
           class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold transition {{ $activeMenu === 'calculator' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            <span>Hitung Cepat</span>
        </a>
        <a href="{{ route('app.products.index') }}"
           class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold transition {{ $activeMenu === 'products' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span>Tambah Produk</span>
        </a>
        <a href="{{ route('app.sales.index') }}"
           class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold transition {{ $activeMenu === 'sales' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <span>Penjualan</span>
        </a>
        <a href="{{ route('app.cashflow.index') }}"
           class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold transition {{ $activeMenu === 'cashflow' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            <span>Arus Kas</span>
        </a>
    </nav>
</body>
</html>
