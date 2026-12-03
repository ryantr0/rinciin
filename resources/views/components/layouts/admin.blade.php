@props([
    'title' => 'Admin Rinciin',
    'activeTab' => 'dashboard',
    'pendingQrisCount' => 0,
    'backUrl' => null,
])
@php
    $admin = auth('admin')->user();
    $pendingQrisBadge = \App\Models\Subscription::query()->where('status', \App\Enums\SubscriptionStatus::Pending)->count();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <x-seo-head :title="$title.' - Admin Panel Rinciin'" description="Panel internal pengelola platform Rinciin." robots="noindex, nofollow" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try { document.documentElement.classList.toggle('sidebar-ciut', localStorage.rinciinAdminSidebarCiut === '1'); } catch (e) {}
    </script>
</head>
<body data-rinciin-app class="h-full min-h-screen bg-[#FAFAFA] text-[#18181B] antialiased lg:h-screen lg:overflow-hidden lg:bg-[#FFF7ED]"
      x-data="{
          ciut: document.documentElement.classList.contains('sidebar-ciut'),
          alihCiut() {
              this.ciut = ! this.ciut;
              document.documentElement.classList.toggle('sidebar-ciut', this.ciut);
              try { localStorage.rinciinAdminSidebarCiut = this.ciut ? '1' : '0'; } catch (e) {}
          }
      }">

    {{-- Desktop Admin Sidebar (Fixed Layer Behind Boxed Window) --}}
    <aside class="panel-sidebar fixed inset-y-0 left-0 z-40 hidden lg:flex lg:w-72 flex-col bg-transparent px-5 py-6 justify-between">
        <div class="space-y-5 overflow-y-auto pr-0.5">
            <div class="flex items-center justify-between px-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#FED7AA] flex items-center justify-center p-1 shadow-xs">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-bold text-lg tracking-tight">Rinciin</span>
                </a>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-white text-[#C2410C] border border-[#FED7AA]">ADMIN PANEL</span>
            </div>

            <div class="p-3 rounded-2xl bg-white/90 border border-[#FED7AA] text-xs space-y-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A]">Status Gateway Live</div>
                <div class="font-semibold text-[#18181B] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span> Login WA &amp; QRIS Aktif
                </div>
                <div class="text-[#71717A]">Tanpa OTP · {{ $pendingQrisBadge }} cek QRIS pending</div>
            </div>

            <nav class="space-y-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A] px-2 pt-1">Dasbor</div>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === 'dashboard' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    Ringkasan Platform
                </a>

                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A] px-2 pt-3">Pelanggan</div>
                <a href="{{ route('admin.merchants.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === 'merchants' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    Merchant &amp; Multi-Profil
                </a>

                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A] px-2 pt-3">Fitur Inti User</div>
                <a href="{{ route('admin.pricing.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === 'pricing' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    Mesin Harga &amp; Satuan
                </a>

                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A] px-2 pt-3">Keuangan</div>
                <a href="{{ route('admin.billing.index') }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === 'billing' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    <span>Tagihan QRIS &amp; Paket</span>
                    @if ($pendingQrisBadge > 0)
                        <span class="px-2 py-0.5 rounded-full text-[11px] {{ $activeTab === 'billing' ? 'bg-white text-[#EA580C]' : 'bg-[#EA580C] text-white' }}">{{ $pendingQrisBadge }}</span>
                    @endif
                </a>

                <div class="text-[10px] font-bold uppercase tracking-wider text-[#71717A] px-2 pt-3">Sistem &amp; Hukum</div>
                <a href="{{ route('admin.system.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === 'system' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/80 hover:text-[#18181B]' }}">
                    WA Notif, CMS &amp; Audit
                </a>
            </nav>
        </div>

        <div class="space-y-3 shrink-0">
            <a href="{{ route('docs.index') }}" target="_blank" class="block p-3 rounded-2xl border border-[#FED7AA] bg-white/90 hover:border-[#EA580C] transition">
                <div class="text-xs font-bold text-[#18181B]">Konten Publik &amp; Hukum</div>
                <div class="text-[11px] text-[#71717A]">Docs, Kebijakan Privasi &amp; Syarat</div>
                <div class="text-xs font-semibold text-[#EA580C] mt-1">Buka Halaman Publik -></div>
            </a>

            <div class="flex items-center justify-between gap-2 p-2.5 rounded-2xl border border-[#FED7AA] bg-white/95">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-full bg-[#18181B] text-white text-xs font-bold flex items-center justify-center shrink-0">AD</span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold truncate">{{ $admin?->name }}</div>
                        <div class="text-[11px] text-[#71717A] truncate">{{ $admin?->role }} · rinciin.com</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline px-2 py-1 cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Inset Boxed Page Frame --}}
    <div class="konten-utama lg:h-screen lg:pl-72 lg:pr-2.5 lg:py-2.5">
        <div class="min-h-screen lg:min-h-0 lg:flex lg:h-full lg:flex-col lg:rounded-2xl lg:border lg:border-[#E4E4E7] lg:bg-white lg:overflow-y-auto lg:shadow-xs">
            {{-- Header inside Admin Box --}}
            <header class="sticky top-0 z-30 shrink-0 bg-[#FFFFFF]/95 backdrop-blur border-b border-[#E4E4E7] px-4 lg:px-6 h-16 flex items-center justify-between lg:rounded-t-2xl">
                <div class="flex items-center gap-2.5">
                    <button type="button" @click="alihCiut()"
                            class="-ml-1 hidden rounded-lg p-2 text-[#71717A] hover:bg-[#F4F4F5] hover:text-[#18181B] lg:inline-flex cursor-pointer"
                            :aria-label="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'"
                            :title="ciut ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                    </button>
                    @if ($backUrl)
                        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-full border border-[#E4E4E7] bg-white flex items-center justify-center text-[#18181B] hover:border-[#EA580C] transition shrink-0" aria-label="Kembali">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="lg:hidden flex items-center gap-2">
                            <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                                <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                            </span>
                            <span class="font-bold text-base">Admin Rinciin</span>
                        </a>
                    @endif
                    <span class="{{ $backUrl ? 'inline' : 'hidden lg:inline' }} font-bold text-base tracking-tight text-[#18181B]">{{ $title }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Live</span>
                    <a href="{{ route('admin.system.index') }}" class="lg:hidden w-9 h-9 rounded-full bg-[#EA580C] text-white text-xs font-bold flex items-center justify-center" title="WA Notif &amp; Audit">AD</a>
                </div>
            </header>

            <main class="max-w-7xl w-full mx-auto px-4 lg:px-8 pt-6 pb-24 lg:pb-10 space-y-5">
                @if (session('success'))
                    <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] px-4 py-3 text-sm font-medium text-[#C2410C]">
                        {{ session('success') }}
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

    {{-- Mobile Admin 4-Tab Bottom Nav (AM01-AM04 + System via header) --}}
    <nav class="lg:hidden fixed bottom-3 inset-x-3 z-40 bg-[#FFFFFF]/95 backdrop-blur border border-[#E4E4E7] rounded-3xl shadow-lg px-2 py-1.5 grid grid-cols-4 gap-1">
        <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold {{ $activeTab === 'dashboard' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Ringkasan</a>
        <a href="{{ route('admin.merchants.index') }}" class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold {{ $activeTab === 'merchants' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Merchant</a>
        <a href="{{ route('admin.pricing.index') }}" class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold {{ $activeTab === 'pricing' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Tarif</a>
        <a href="{{ route('admin.billing.index') }}" class="flex flex-col items-center justify-center py-2 rounded-2xl text-[11px] font-semibold {{ $activeTab === 'billing' ? 'bg-[#FFF7ED] text-[#EA580C] border border-[#FED7AA]' : 'text-[#52525B]' }}">QRIS</a>
    </nav>
</body>
</html>
