@props([
    'title' => 'Dokumentasi Lengkap Rinciin',
    'description' => 'Panduan lengkap pemakaian 4 menu Rinciin untuk pedagang F&B serta Kebijakan Privasi UU PDP dan Syarat & Ketentuan.',
    'activeSlug' => '',
    'grouped' => collect(),
    'schema' => null,
])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <x-seo-head :title="$title" :description="$description" :schema="$schema" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAFAFA] text-[#18181B] antialiased min-h-screen flex flex-col"
      @keydown.window.ctrl.k.prevent="window.location.href = '{{ route('docs.search.page') }}'"
      @keydown.window.meta.k.prevent="window.location.href = '{{ route('docs.search.page') }}'">

    {{-- Sticky Top Navbar --}}
    <header class="sticky top-0 z-40 bg-[#FFFFFF]/95 backdrop-blur border-b border-[#E4E4E7]">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 shrink-0">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center p-1 shadow-xs">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-bold text-lg tracking-tight text-[#18181B]">Rinciin</span>
                </a>
                <span class="px-2 py-0.5 text-[11px] font-bold tracking-wide uppercase rounded-md bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">DOCS</span>

                <a href="{{ route('docs.search.page') }}"
                   class="hidden md:flex items-center justify-between w-72 lg:w-80 h-10 px-3 rounded-xl bg-[#F8F9FA] border border-[#E4E4E7] text-sm text-[#71717A] hover:border-[#EA580C] transition">
                    <span class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                        Cari panduan atau pasal...
                    </span>
                    <kbd class="px-1.5 py-0.5 text-[11px] font-mono bg-white border border-[#E4E4E7] rounded text-[#52525B]">Ctrl K</kbd>
                </a>
            </div>

            <nav class="hidden lg:flex items-center gap-6 text-sm font-medium">
                <a href="{{ route('docs.index') }}" class="{{ request()->routeIs('docs.index') ? 'text-[#EA580C] font-semibold border-b-2 border-[#EA580C] pb-5 pt-5' : 'text-[#52525B] hover:text-[#18181B]' }}">Dokumentasi</a>
                <a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="{{ request()->routeIs('docs.show') ? 'text-[#EA580C] font-semibold border-b-2 border-[#EA580C] pb-5 pt-5' : 'text-[#52525B] hover:text-[#18181B]' }}">Panduan Menu</a>
                <a href="{{ route('legal.privacy') }}" class="{{ request()->routeIs('legal.privacy') ? 'text-[#EA580C] font-semibold border-b-2 border-[#EA580C] pb-5 pt-5' : 'text-[#52525B] hover:text-[#18181B]' }}">Kebijakan Privasi</a>
                <a href="{{ route('legal.terms') }}" class="{{ request()->routeIs('legal.terms') ? 'text-[#EA580C] font-semibold border-b-2 border-[#EA580C] pb-5 pt-5' : 'text-[#52525B] hover:text-[#18181B]' }}">Syarat & Ketentuan</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('docs.search.page') }}" class="md:hidden w-10 h-10 rounded-xl border border-[#E4E4E7] bg-white flex items-center justify-center text-[#52525B]" aria-label="Cari dokumentasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                </a>
                <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                   class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-semibold transition whitespace-nowrap">
                    {{ auth()->check() ? 'Buka Aplikasi' : 'Masuk via WhatsApp' }}
                </a>
            </div>
        </div>

        {{-- Compact Mobile Tabs --}}
        <div class="lg:hidden border-t border-[#E4E4E7] bg-[#FFFFFF] overflow-x-auto">
            <div class="flex items-center gap-2 px-4 py-2 text-xs font-semibold whitespace-nowrap">
                <a href="{{ route('docs.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('docs.index') ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Docs Lengkap</a>
                <a href="{{ route('legal.privacy') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('legal.privacy') ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Privasi</a>
                <a href="{{ route('legal.terms') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('legal.terms') ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Syarat & Ketentuan</a>
                <a href="{{ route('support.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('support.index') ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'text-[#52525B]' }}">Pusat Bantuan</a>
            </div>
        </div>
    </header>

    <div class="flex-1 max-w-7xl w-full mx-auto px-4 lg:px-8 py-6 lg:py-10">
        {{ $slot }}
    </div>

    {{-- Clean Light Enterprise Docs Footer --}}
    <footer class="bg-[#FFFFFF] border-t border-[#E4E4E7] mt-auto">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-4 gap-8 text-sm">
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-7 h-7">
                    <span class="font-bold text-[#18181B]">Rinciin</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-medium">rinciin.com</span>
                </div>
                <p class="text-[#52525B] text-xs leading-relaxed">Panduan pemakaian dan dokumen legal resmi Rinciin untuk kalkulator harga jual delivery, kontrol HPP, dan buku kas warung.</p>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Panduan Menu</h4>
                <ul class="space-y-2 text-[#52525B]">
                    <li><a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi Lengkap</a></li>
                    <li><a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="hover:text-[#EA580C]">Masuk via WhatsApp</a></li>
                    <li><a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="hover:text-[#EA580C]">Hitung Cepat 4 Platform</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Produk & Rincian HPP</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Operasional</h4>
                <ul class="space-y-2 text-[#52525B]">
                    <li><a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="hover:text-[#EA580C]">Penjualan & Refund</a></li>
                    <li><a href="{{ route('docs.show', 'arus-kas-per-satuan') }}" class="hover:text-[#EA580C]">Arus Kas per Satuan</a></li>
                    <li><a href="{{ route('docs.show', 'multi-profil-dan-pengaturan') }}" class="hover:text-[#EA580C]">Multi-Profil Usaha</a></li>
                    <li><a href="{{ route('docs.show', 'langganan-dan-qris') }}" class="hover:text-[#EA580C]">Langganan QRIS</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Hukum & Legal</h4>
                <ul class="space-y-2 text-[#52525B]">
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat & Ketentuan</a></li>
                    <li><a href="{{ route('support.index') }}#hapus-data" class="hover:text-[#EA580C]">Perlindungan Data UU PDP</a></li>
                    <li><a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[#E4E4E7] py-4 px-4 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#71717A]">
            <span>&copy; {{ date('Y') }} Rinciin (rinciin.com) · Dokumentasi & Dokumen Hukum</span>
            <span class="px-2.5 py-1 rounded-lg border border-[#E4E4E7] text-[#52525B] bg-[#FAFAFA]">IDR (Rp) · Tanpa Persen</span>
        </div>
    </footer>
</body>
</html>
