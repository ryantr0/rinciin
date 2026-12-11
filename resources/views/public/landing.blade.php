@php
    $landingSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Rinciin',
        'url' => url('/'),
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web, Android, iOS',
        'inLanguage' => 'id-ID',
        'description' => 'Kalkulator harga jual F&B untuk ShopeeFood, GrabFood, GoFood, Maxim Food, rincian HPP bahan baku dan kemasan, penjualan harian, serta arus kas warung.',
    ];
@endphp
<x-layouts.public
    title="Rinciin Hitung Harga Jual F&B Tanpa Nombok"
    description="Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food. Hitung modal HPP bahan dan kemasan, penjualan harian, refund, hingga arus kas warung dalam satu aplikasi."
    :schema="$landingSchema">

<div data-rinciin-landing class="relative overflow-x-clip bg-[#FFFFFF]">
    {{-- Top Framer Scroll Progress Hairline --}}
    <div data-fm-progress
         class="fixed top-0 left-0 right-0 h-[2.5px] bg-gradient-to-r from-[#EA580C] via-[#FB923C] to-[#FFFFFF] origin-left z-50 pointer-events-none"
         style="transform: scaleX(0);"></div>

    {{-- Floating Scroll-Aware Frosted Pill Navbar --}}
    <header data-fm-navbar class="rinciin-landing-nav fixed top-0 inset-x-0 z-40 px-4 lg:px-8 pt-3.5 pointer-events-none">
        <div class="rinciin-nav-shell max-w-6xl mx-auto h-13 px-3 sm:px-4 rounded-full border border-white/25 bg-white/12 backdrop-blur-md flex items-center justify-between gap-4 pointer-events-auto">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
                <span class="w-8 h-8 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-xs">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="rinciin-nav-brand font-bold text-base tracking-tight text-white transition-colors">Rinciin</span>
            </a>

            <nav class="rinciin-nav-links hidden md:flex items-center gap-1 text-xs font-medium">
                <a href="#demo-hitung-cepat" class="px-3.5 py-1.5 rounded-full text-white/90 hover:text-white hover:bg-white/15 transition">Simulasi</a>
                <a href="#showcase-mobile" class="px-3.5 py-1.5 rounded-full text-white/90 hover:text-white hover:bg-white/15 transition">Aplikasi HP</a>
                <a href="#fitur-bento" class="px-3.5 py-1.5 rounded-full text-white/90 hover:text-white hover:bg-white/15 transition">Fitur</a>
                <a href="#showcase-laptop" class="px-3.5 py-1.5 rounded-full text-white/90 hover:text-white hover:bg-white/15 transition">Web Desktop</a>
            </nav>

            <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
               data-fm-magnetic
               class="rinciin-nav-cta inline-flex items-center justify-center h-9 px-4 sm:px-5 rounded-full bg-white text-[#C2410C] font-medium text-xs shadow-xs hover:bg-[#FFF7ED] transition whitespace-nowrap shrink-0">
                {{ auth()->check() ? 'Buka Aplikasi' : 'Login' }}
            </a>
        </div>
    </header>

    {{-- HERO: Confident Editorial Layout + Hand-Held iPhone Demo --}}
    <section class="rinciin-hero-gradient relative overflow-hidden min-h-[100dvh] flex flex-col justify-between pt-20 lg:pt-16">
        <div class="pointer-events-none select-none absolute inset-0 rinciin-hero-dots z-0 opacity-75"></div>
        <div class="pointer-events-none select-none absolute -top-24 -left-24 w-[420px] h-[420px] rounded-full rinciin-hero-orb-1 z-0"></div>
        <div class="pointer-events-none select-none absolute bottom-10 -right-24 w-[460px] h-[460px] rounded-full rinciin-hero-orb-2 z-0"></div>

        <div data-fm-watermark class="hidden lg:flex pointer-events-none select-none absolute inset-x-0 bottom-12 justify-center overflow-hidden z-0">
            <span class="text-[200px] xl:text-[250px] font-bold tracking-tight leading-none text-white/10">RINCIIN</span>
        </div>

        <div id="demo-hitung-cepat" class="scroll-mt-24 relative z-10 max-w-7xl w-full mx-auto px-4 lg:px-8 pt-4 pb-0 mt-auto"
             x-data="landingDemo({
                 demoProducts: @js($demoProducts),
                 selectedDemoId: '{{ $demoProducts[0]['id'] }}',
                 platformCode: @js($demoConfig['platform'] ?? 'shopeefood'),
                 campaignIds: @js($campaigns->where('is_active', true)->filter(fn ($c) => $c->platform?->code === ($demoConfig['platform'] ?? 'shopeefood'))->filter(fn ($c) => $c->is_mandatory || $c->code === 'voucher_premium')->pluck('id')->values()),
                 mandatoryIds: @js($campaigns->where('is_active', true)->where('is_mandatory', true)->pluck('id')->values()),
                 campaignMeta: @js($campaigns->where('is_active', true)->map(fn ($c) => ['id' => (int) $c->id, 'code' => $c->code, 'platform' => $c->platform?->code, 'campaign_group' => $c->campaign_group ?? 'co_funding', 'exclusive_group' => $c->exclusive_group, 'is_mandatory' => (bool) $c->is_mandatory])->values()),
             })">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-4 items-center lg:items-end">
                {{-- Left Editorial Headline + Clean Platform Badges --}}
                <div class="lg:col-span-3 text-white space-y-5 lg:pb-24">
                    <h1 data-fm-hero-item class="text-3xl sm:text-4xl xl:text-[42px] font-bold leading-[1.06] tracking-[-0.03em]">
                        Jangan sampai orderanmu boncos, daftar sekarang!
                    </h1>

                    <p data-fm-hero-item class="text-sm text-white/90 leading-relaxed">
                        Hitung harga jual ShopeeFood, GrabFood, GoFood, dan Maxim dengan hitungan bersih masuk kantong serta buku kas warung.
                    </p>

                    <div data-fm-hero-item class="flex items-center gap-2.5 pt-1">
                        <span class="w-9 h-9 rounded-full bg-white flex items-center justify-center p-1.5 shadow-sm" title="ShopeeFood">
                            <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-full h-full object-contain">
                        </span>
                        <span class="w-9 h-9 rounded-full bg-white flex items-center justify-center p-1.5 shadow-sm" title="GrabFood">
                            <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="w-full h-full object-contain">
                        </span>
                        <span class="w-9 h-9 rounded-full bg-white flex items-center justify-center p-1.5 shadow-sm" title="GoFood">
                            <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-full h-full object-contain">
                        </span>
                        <span class="w-9 h-9 rounded-full bg-white flex items-center justify-center p-1.5 shadow-sm" title="Maxim Food">
                            <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="w-full h-full object-contain">
                        </span>
                    </div>

                    {{-- Supported by Pradipa Group (logo PNG transparan) --}}
                    <div data-fm-hero-item class="pt-1">
                        <div class="inline-flex items-center gap-3 px-3.5 py-2 rounded-2xl bg-white/92 backdrop-blur-md border border-white/50 shadow-sm text-[#18181B]">
                            <div class="text-[11px] leading-tight">
                                <div class="text-[#52525B]">Supported by</div>
                                <div class="font-bold text-[#0B2249]">Pradipa Group</div>
                            </div>
                            <span class="h-6 w-px bg-[#E4E4E7]"></span>
                            <img src="/images/rinciin/pradipa-group.png" alt="Supported by Pradipa Group" class="h-7 w-auto object-contain shrink-0">
                        </div>
                    </div>
                </div>

                {{-- Center Studio Hand + iPhone Cutout with Elastic Demo Inside HP --}}
                <div class="lg:col-span-6 flex justify-center relative" data-fm-hero-parallax>
                    <div data-fm-hero-phone data-fm-phone-bezel class="rinciin-hero-phone-crop shrink-0">
                        <div class="rinciin-hero-phone-stage relative">
                            <img src="/images/landing/hand-phone-cutout.png" alt="Demo Rinciin di HP"
                                 class="block w-[662px] h-[1005px] max-w-none pointer-events-none select-none drop-shadow-[0_18px_28px_rgba(124,45,18,0.28)]">

                            {{-- Screen Overlay Aligned Inside iPhone Bezel --}}
                            <div class="bg-white absolute left-[305px] top-[20px] w-[285px] h-[602px] rounded-[34px] p-3.5 overflow-y-auto no-scrollbar space-y-3">
                                <div class="flex items-center justify-between px-1.5 pb-1 text-[10px] font-medium text-[#18181B]">
                                    <span>9:41</span>
                                    <div data-fm-island
                                         class="h-4 px-2.5 rounded-full bg-[#18181B] text-white flex items-center justify-center gap-1.5 text-[9px] transition-all duration-500 shadow-xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#4ADE80] shrink-0"></span>
                                        <span class="truncate max-w-[96px]" x-text="islandTicker"></span>
                                    </div>
                                    <span>5G</span>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] p-0.5 flex items-center justify-center shrink-0">
                                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                                        </span>
                                        <span class="font-medium text-xs text-[#18181B] truncate">Demo Hitung Cepat</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] shrink-0">
                                        <span x-text="hasCalculated ? 'Hasil Di-Blur' : 'Mode Demo'"></span>
                                    </span>
                                </div>

                                {{-- Step 1 Inside HP --}}
                                <div x-show="!hasCalculated" x-ref="demoStep1" class="space-y-3">
                                    <div>
                                        <label class="block text-[11px] font-medium text-[#18181B] mb-1">Pilih Produk</label>
                                        <select x-model="selectedDemoId"
                                                class="w-full h-9 px-2.5 rounded-xl border border-[#EA580C] bg-white text-[11px] font-normal text-[#18181B] outline-none">
                                            <template x-for="item in demoProducts" :key="item.id">
                                                <option :value="item.id" x-text="item.name"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-medium text-[#18181B] mb-1">Pilih 1 Platform</label>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            @foreach ($platforms as $pl)
                                                <button type="button"
                                                        @click="platformCode = '{{ $pl->code }}'; window.rinciinPulseEl?.($el)"
                                                        :class="platformCode === '{{ $pl->code }}' ? 'border-[#EA580C] bg-[#FFF7ED] text-[#C2410C] shadow-xs' : 'border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FED7AA]'"
                                                        class="h-9 px-2 rounded-xl border flex items-center gap-1.5 text-[11px] font-medium transition cursor-pointer">
                                                    <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-4 h-4 object-contain shrink-0">
                                                    <span class="truncate">{{ $pl->name }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <label class="text-[11px] font-medium text-[#18181B]">Campaign / Voucher / Promo</label>
                                            <span x-show="platformCode === 'shopeefood' || platformCode === 'gofood'"
                                                  x-cloak
                                                  class="text-[9px] text-[#C2410C] bg-[#FFF7ED] px-1.5 py-0.5 rounded-full"
                                                  x-text="platformCode === 'gofood' ? 'Maksimal pilih 1' : 'Eksklusif pilih 1'"></span>
                                        </div>
                                        <div class="space-y-1">
                                            @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => $c->is_mandatory || $c->campaign_group === 'co_funding') as $camp)
                                                @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                                <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                                       x-cloak
                                                       class="flex items-center justify-between px-2.5 py-1.5 rounded-xl border text-[11px] font-normal cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F4F4F5] border-[#E4E4E7]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]' }} transition">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        @if ($camp->is_mandatory)
                                                            <input type="checkbox" value="{{ $camp->id }}" checked disabled class="rounded border-[#E4E4E7] text-[#EA580C] shrink-0">
                                                        @else
                                                            <input type="checkbox" :checked="campaignIds.includes({{ $camp->id }})" @change="toggleDemoCampaign({{ $camp->id }})" class="rounded border-[#E4E4E7] text-[#EA580C] shrink-0">
                                                        @endif
                                                        <span class="truncate">{{ $camp->label }}</span>
                                                    </span>
                                                    @if ($camp->is_mandatory)
                                                        <span class="px-1.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[9px] font-medium shrink-0">Wajib</span>
                                                    @elseif ($camp->exclusive_group)
                                                        <span class="px-1.5 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] text-[9px] font-medium shrink-0">Pilih 1</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>

                                        <div x-show="hasExtendedForPlatform()" x-cloak class="mt-1.5 space-y-1">
                                            <button type="button"
                                                    @click="showExtendedPromos = !showExtendedPromos"
                                                    class="w-full h-8 px-2.5 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] flex items-center justify-between text-[10px] font-medium text-[#52525B] cursor-pointer">
                                                <span class="flex items-center gap-1.5 min-w-0">
                                                    <span class="truncate">Iklan &amp; Layanan Lainnya</span>
                                                    <span x-show="extendedCount > 0" class="px-1.5 py-0.2 rounded-full bg-[#FFF7ED] text-[#C2410C]" x-text="extendedCount"></span>
                                                </span>
                                                <span x-text="showExtendedPromos ? '−' : '+'"></span>
                                            </button>
                                            <div x-show="showExtendedPromos" x-cloak class="space-y-1 pt-0.5">
                                                @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => ! $c->is_mandatory && in_array($c->campaign_group, ['ads', 'other'], true)) as $camp)
                                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                                    <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                                           x-cloak
                                                           class="flex items-center justify-between px-2.5 py-1.5 rounded-xl border bg-white border-[#E4E4E7] hover:border-[#FED7AA] text-[11px] font-normal cursor-pointer transition">
                                                        <span class="flex items-center gap-2 min-w-0">
                                                            <input type="checkbox" :checked="campaignIds.includes({{ $camp->id }})" @change="toggleDemoCampaign({{ $camp->id }})" class="rounded border-[#E4E4E7] text-[#EA580C] shrink-0">
                                                            <span class="truncate">{{ $camp->label }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="calculateDemo()"
                                            :disabled="loading"
                                            class="rinciin-cta-sheen w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] active:scale-[0.97] text-white text-xs font-medium transition cursor-pointer shadow-xs">
                                        <span x-show="!loading">Buatkan Estimasi Harga Jual</span>
                                        <span x-show="loading" x-cloak>Menghitung estimasi...</span>
                                    </button>
                                </div>

                                {{-- Step 2 Inside HP --}}
                                <div x-show="hasCalculated" x-ref="demoStep2" x-cloak class="space-y-3 pt-1">
                                    <div class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] p-2.5 text-[11px] flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-medium text-[#18181B] truncate" x-text="preview?.product_name"></div>
                                            <div class="text-[#71717A]" x-text="preview?.platform_name"></div>
                                        </div>
                                        <button type="button" @click="backToStep1()" class="text-[11px] font-medium text-[#EA580C] underline shrink-0 cursor-pointer">Ubah</button>
                                    </div>

                                    <div class="relative rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] p-3.5 overflow-hidden space-y-2.5">
                                        <div class="select-none blur-md opacity-75 pointer-events-none space-y-2">
                                            <div class="text-[11px] text-[#C2410C]">Estimasi Harga Jual</div>
                                            <div class="text-2xl font-medium tabular-nums text-[#18181B]" x-text="preview?.masked_price || 'Rp 37.500'"></div>
                                            <div class="space-y-1 border-t border-[#FED7AA] pt-2 text-[11px] text-[#52525B]">
                                                <div class="flex justify-between"><span>Estimasi Uang Diterima</span><span x-text="preview ? 'Rp ' + Number(preview.net_payout_idr || 0).toLocaleString('id-ID') : 'Rp 20.125'"></span></div>
                                                <div class="flex justify-between"><span>Estimasi Untung Bersih</span><span x-text="preview ? '+Rp ' + Number(preview.net_profit_idr || 0).toLocaleString('id-ID') : '+Rp 6.125'"></span></div>
                                            </div>
                                        </div>

                                        <div class="relative z-10 -mt-12 bg-white/95 backdrop-blur rounded-xl border border-[#FED7AA] p-3 text-center space-y-2 shadow-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] text-[10px] font-medium">HASIL DI-BLUR</span>
                                            <div class="text-xs font-medium text-[#18181B]">Login untuk lihat hasil penuh</div>
                                            <a :href="loginUrl"
                                               class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-medium flex items-center justify-center transition">
                                                Login
                                            </a>
                                            <div class="text-[10px] text-[#71717A]">Tanpa daftar · Hasil otomatis terbuka</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Focused Preview Toast + Calm CTA + Join Komunitas (WhatsApp, Facebook, Threads) --}}
                @php
                    $communityWaUrl = \App\Support\RinciinContact::communityWhatsappUrl();
                    $communityWaDisplay = \App\Support\RinciinContact::supportWhatsappDisplay();
                    $communityFbUrl = \App\Support\RinciinContact::communityFacebookUrl();
                    $communityThreadsUrl = \App\Support\RinciinContact::communityThreadsUrl();
                @endphp
                <div class="lg:col-span-3 text-white space-y-4 pb-10 lg:pb-20">
                    <div data-fm-popout="right"
                         class="hidden lg:block rounded-2xl bg-white/14 backdrop-blur-md border border-white/25 p-4 shadow-[0_20px_44px_-16px_rgba(124,45,18,0.45)] space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] text-white/85">
                            <span>Estimasi Harga Jual</span>
                            <span class="w-2 h-2 rounded-full bg-[#4ADE80]"></span>
                        </div>
                        <div class="text-2xl font-bold tabular-nums tracking-tight">Rp 37.500</div>
                        <div class="text-xs text-[#DCFCE7] tabular-nums">+Rp 6.125 estimasi untung / porsi</div>
                    </div>

                    <div data-fm-hero-item class="space-y-2.5 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                               data-fm-magnetic
                               class="inline-flex items-center justify-center px-6 h-11 rounded-full bg-white text-[#C2410C] font-medium text-sm shadow-md hover:bg-[#FFF7ED] transition">
                                {{ auth()->check() ? 'Buka Aplikasi' : 'Daftar Sekarang' }}
                            </a>
                            <button type="button"
                                    @click="$dispatch('rinciin-open-community', { channel: '' })"
                                    class="inline-flex items-center justify-center px-4 h-11 rounded-full bg-white/15 hover:bg-white/25 border border-white/35 text-white font-medium text-xs backdrop-blur-xs transition cursor-pointer">
                                Join Komunitas
                            </button>
                        </div>
                        <div class="text-xs text-white/85">Masuk cepat dengan nomor WhatsApp tanpa OTP</div>
                    </div>

                    {{-- Box Join Komunitas langsung di Hero Section --}}
                    <div data-fm-hero-item class="rounded-2xl bg-white/14 backdrop-blur-md border border-white/25 p-3.5 space-y-2.5 shadow-[0_18px_36px_-18px_rgba(124,45,18,0.45)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-white">Join Komunitas Rinciin</span>
                            <button type="button"
                                    @click="$dispatch('rinciin-open-community', { channel: '' })"
                                    class="text-[11px] text-[#FFEDD5] hover:text-white underline cursor-pointer">
                                Pop-up
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <a href="{{ $communityWaUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs transition shadow-xs">
                                <span class="flex items-center gap-2 min-w-0">
                                    <svg class="w-4 h-4 shrink-0 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.26-1.38c1.45.79 3.08 1.21 4.78 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2m5.79 14.07c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.12 0-1.48.78-2.21 1.05-2.51.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.52.24.59.84 2.04.91 2.19.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.63.18.3.78 1.29 1.68 2.09 1.15 1.03 2.13 1.35 2.43 1.5.3.15.48.13.65-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.28.1 1.74.82 2.04.97.3.15.5.23.57.35.08.13.08.73-.17 1.41"/></svg>
                                    <span class="truncate">WhatsApp ({{ $communityWaDisplay }})</span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] shrink-0">Gabung</span>
                            </a>

                            <div class="grid grid-cols-2 gap-1.5">
                                @if ($communityFbUrl)
                                    <a href="{{ $communityFbUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-[11px] text-white transition">
                                        <svg class="w-3.5 h-3.5 shrink-0 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                                        <span>Facebook</span>
                                    </a>
                                @else
                                    <button type="button"
                                            @click="$dispatch('rinciin-open-community', { channel: 'facebook' })"
                                            class="flex items-center justify-between gap-1 h-8 px-2.5 rounded-xl bg-white/12 hover:bg-white/20 border border-white/20 text-[11px] text-white/95 transition cursor-pointer">
                                        <span class="flex items-center gap-1.5 truncate">
                                            <svg class="w-3.5 h-3.5 shrink-0 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                                            <span>Facebook</span>
                                        </span>
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-white/20 shrink-0">Segera</span>
                                    </button>
                                @endif

                                @if ($communityThreadsUrl)
                                    <a href="{{ $communityThreadsUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-[11px] text-white transition">
                                        <span class="font-bold text-xs leading-none">@</span>
                                        <span>Threads</span>
                                    </a>
                                @else
                                    <button type="button"
                                            @click="$dispatch('rinciin-open-community', { channel: 'threads' })"
                                            class="flex items-center justify-between gap-1 h-8 px-2.5 rounded-xl bg-white/12 hover:bg-white/20 border border-white/20 text-[11px] text-white/95 transition cursor-pointer">
                                        <span class="flex items-center gap-1.5 truncate">
                                            <span class="font-bold text-xs leading-none">@</span>
                                            <span>Threads</span>
                                        </span>
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-white/20 shrink-0">Segera</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- TRANSITION BAND: Clean Editorial Marquee with Real Menu Icons & Channel Logos --}}
    <div class="bg-[#FFFFFF] py-7 overflow-hidden">
        <div class="rinciin-marquee-mask max-w-7xl mx-auto">
            <div class="rinciin-marquee-track items-center gap-3.5">
                @for ($copy = 0; $copy < 2; $copy++)
                    <div class="flex items-center gap-3.5 pr-3.5 shrink-0">
                        <div class="h-11 px-4 rounded-full bg-white border border-[#E4E4E7] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(24,24,27,0.04)] shrink-0">
                            <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-4 h-4 object-contain">
                            <span>ShopeeFood</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#FED7AA] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(234,88,12,0.06)] shrink-0">
                            <span class="w-6 h-6 rounded-lg bg-[#FFF7ED] text-[#EA580C] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </span>
                            <span>Hitung Cepat 4 Platform</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#E4E4E7] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(24,24,27,0.04)] shrink-0">
                            <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-3.5 object-contain">
                            <span>GrabFood</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#FED7AA] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(234,88,12,0.06)] shrink-0">
                            <span class="w-6 h-6 rounded-lg bg-[#FFF7ED] text-[#EA580C] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            </span>
                            <span>Pecah Bahan HPP per Gram &amp; ml</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#E4E4E7] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(24,24,27,0.04)] shrink-0">
                            <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-4 h-4 object-contain">
                            <span>GoFood</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#FECACA] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(220,38,38,0.05)] shrink-0">
                            <span class="w-6 h-6 rounded-lg bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </span>
                            <span>Deteksi Alarm Boncos</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#E4E4E7] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(24,24,27,0.04)] shrink-0">
                            <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-4 object-contain">
                            <span>Maxim Food</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#FED7AA] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(234,88,12,0.06)] shrink-0">
                            <span class="w-6 h-6 rounded-lg bg-[#FFF7ED] text-[#EA580C] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </span>
                            <span>Penjualan &amp; Refund Terpisah</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#E4E4E7] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(24,24,27,0.04)] shrink-0">
                            <img src="/images/platforms/warung_icon.svg" alt="Warung Offline" class="w-4 h-4 object-contain">
                            <span>Warung Offline</span>
                        </div>

                        <div class="h-11 px-4 rounded-full bg-white border border-[#BBF7D0] flex items-center gap-2.5 text-xs font-medium text-[#18181B] shadow-[0_2px_10px_rgba(22,163,74,0.05)] shrink-0">
                            <span class="w-6 h-6 rounded-lg bg-[#F0FDF4] text-[#15803D] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </span>
                            <span>Arus Kas &amp; Rekap PDF CSV</span>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- SECTION 01: STUDIO ASYMMETRIC MOBILE SHOWCASE (Pure White Canvas, Clean Feature Rail Left + Studio iPhone Right) --}}
    <section id="showcase-mobile" class="scroll-mt-24 bg-[#FFFFFF] py-16 lg:py-24"
             x-data="phoneShowcaseController()"
             @mouseenter="paused = true"
             @mouseleave="paused = false">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 space-y-14">
            <div data-fm-reveal class="max-w-3xl mx-auto text-center">
                <h2 class="text-2xl sm:text-4xl lg:text-[40px] font-bold tracking-[-0.025em] leading-[1.12] text-[#18181B]">
                    Masih kira-kira untung harian? Cek modal HPP, penjualan, refund, dan kas dalam satu aplikasi.
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center max-w-6xl mx-auto">
                {{-- Left Clean Editorial Rail --}}
                <div data-fm-reveal class="lg:col-span-5">
                    <button type="button"
                            @click="selectScreen(0, true)"
                            class="w-full text-left py-5 pl-5 pr-3 border-l-2 border-b border-b-[#F4F4F5] transition-all cursor-pointer space-y-1.5"
                            :class="activeScreen === 0 ? 'border-l-[#EA580C]' : 'border-l-transparent hover:border-l-[#FED7AA]'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base sm:text-lg transition-colors" :class="activeScreen === 0 ? 'text-[#18181B]' : 'text-[#71717A]'">Penjualan &amp; Refund Terpisah</span>
                            <span class="text-xs font-medium tabular-nums" :class="activeScreen === 0 ? 'text-[#EA580C]' : 'text-[#A1A1AA]'">01</span>
                        </div>
                        <p class="text-sm text-[#52525B] leading-relaxed">Catat porsi terjual per menu beserta omzet bersih harian, dan pisahkan pesanan direfund secara otomatis.</p>
                        <div class="h-0.5 w-full rounded-full bg-[#F4F4F5] overflow-hidden" x-show="activeScreen === 0">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>

                    <button type="button"
                            @click="selectScreen(1, true)"
                            class="w-full text-left py-5 pl-5 pr-3 border-l-2 border-b border-b-[#F4F4F5] transition-all cursor-pointer space-y-1.5"
                            :class="activeScreen === 1 ? 'border-l-[#EA580C]' : 'border-l-transparent hover:border-l-[#FED7AA]'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base sm:text-lg transition-colors" :class="activeScreen === 1 ? 'text-[#18181B]' : 'text-[#71717A]'">Rincian HPP &amp; Alarm Boncos</span>
                            <span class="text-xs font-medium tabular-nums" :class="activeScreen === 1 ? 'text-[#EA580C]' : 'text-[#A1A1AA]'">02</span>
                        </div>
                        <p class="text-sm text-[#52525B] leading-relaxed">Pecah modal bumbu, protein, dan kemasan sampai ukuran gram serta ml, lengkap dengan deteksi otomatis Alarm Boncos.</p>
                        <div class="h-0.5 w-full rounded-full bg-[#F4F4F5] overflow-hidden" x-show="activeScreen === 1">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>

                    <button type="button"
                            @click="selectScreen(2, true)"
                            class="w-full text-left py-5 pl-5 pr-3 border-l-2 transition-all cursor-pointer space-y-1.5"
                            :class="activeScreen === 2 ? 'border-l-[#EA580C]' : 'border-l-transparent hover:border-l-[#FED7AA]'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base sm:text-lg transition-colors" :class="activeScreen === 2 ? 'text-[#18181B]' : 'text-[#71717A]'">Arus Kas &amp; Rekap Rentang</span>
                            <span class="text-xs font-medium tabular-nums" :class="activeScreen === 2 ? 'text-[#EA580C]' : 'text-[#A1A1AA]'">03</span>
                        </div>
                        <p class="text-sm text-[#52525B] leading-relaxed">Input keluar masuk kas per Kg, Tabung, atau Porsi, pilih rentang tanggal, lalu ekspor rekap PDF monokrom dan CSV.</p>
                        <div class="h-0.5 w-full rounded-full bg-[#F4F4F5] overflow-hidden" x-show="activeScreen === 2">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>
                </div>

                {{-- Right Studio Stage: Warm Halo + iPhone 16 Pro Frame + Non-Occluding Floating Toast --}}
                <div class="lg:col-span-7 flex justify-center relative rinciin-perspective py-4">
                    {{-- Soft Radial Studio Warm Halo (Seamless into #FFFFFF) --}}
                    <div class="pointer-events-none select-none absolute inset-0 flex items-center justify-center">
                        <div class="w-[460px] h-[460px] rounded-full bg-[radial-gradient(circle,rgba(255,237,213,0.75)_0%,rgba(255,255,255,0)_72%)]"></div>
                    </div>

                    {{-- Single Intentional Architectural Floating Card Parked Cleanly Outside Bezel --}}
                    <div data-fm-popout="right"
                         class="hidden xl:flex items-center gap-3 absolute -right-4 top-20 z-20 w-[184px] px-3.5 py-3 rounded-2xl bg-white/95 backdrop-blur-md border border-[#E4E4E7] shadow-[0_20px_50px_-14px_rgba(24,24,27,0.16)]">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                              :class="activeScreen === 1 ? 'bg-[#FEF2F2] text-[#DC2626]' : 'bg-[#F0FDF4] text-[#16A34A]'">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <div class="text-xs">
                            <div class="text-[#71717A] text-[10px]" x-text="activeScreen === 1 ? 'Cek Modal Menu' : (activeScreen === 2 ? 'Saldo Akhir Periode' : 'Omzet Hari Ini')"></div>
                            <div class="font-bold tabular-nums text-sm"
                                 :class="activeScreen === 1 ? 'text-[#DC2626]' : 'text-[#15803D]'"
                                 x-text="activeScreen === 1 ? 'HPP Rp 14.000' : (activeScreen === 2 ? 'Rp 621.000' : '+Rp 150.000')"></div>
                        </div>
                    </div>

                    <div data-fm-tilt="3.5" data-fm-reveal data-fm-phone-bezel
                         class="rinciin-tilt-stage w-full max-w-[344px] rounded-[46px] bg-[#18181B] p-[11px] ring-1 ring-[#D4D4D8]/60 shadow-[0_40px_100px_-22px_rgba(24,24,27,0.28),0_12px_32px_-12px_rgba(234,88,12,0.14)] relative z-10">
                        <div class="rounded-[35px] bg-white p-4 space-y-3 min-h-[540px] flex flex-col justify-between">
                            <div class="space-y-3">
                                {{-- Dynamic Island --}}
                                <div class="flex items-center justify-between px-2 pt-0.5 pb-1 text-[10px] font-medium text-[#18181B]">
                                    <span>9:41</span>
                                    <div data-fm-island
                                         class="h-4.5 px-3 rounded-full bg-[#18181B] text-white flex items-center gap-1.5 text-[9px] shadow-xs">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="activeScreen === 1 ? 'bg-[#F87171]' : 'bg-[#4ADE80]'"></span>
                                        <span x-text="islandStatus"></span>
                                    </div>
                                    <span>5G</span>
                                </div>

                                {{-- Screen 0: Penjualan & Kas --}}
                                <div x-show="activeScreen === 0" x-ref="screen0" data-fm-iphone-active class="space-y-2.5">
                                    <div data-fm-phone-item class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#18181B]">Penjualan &amp; Kas</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] font-medium">Hari Ini</span>
                                    </div>

                                    <div data-fm-phone-item class="rinciin-orange-card rounded-2xl p-4 text-white grid grid-cols-2 gap-3 shadow-xs">
                                        <div>
                                            <div class="text-[10px] uppercase opacity-80">Estimasi Terjual Hari Ini</div>
                                            <div class="text-lg font-medium tabular-nums" data-fm-count="40" data-fm-suffix=" Porsi">40 Porsi</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-[10px] uppercase opacity-80">Estimasi Pendapatan Bersih</div>
                                            <div class="text-lg font-medium tabular-nums" data-fm-count="137500" data-fm-prefix="+Rp ">+Rp 137.500</div>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="p-3 rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between text-xs">
                                        <div>
                                            <div class="font-medium text-[#18181B]">Ayam Geprek Sambal Matah</div>
                                            <div class="text-[#15803D]">25 porsi · Offline Rp 20.000</div>
                                        </div>
                                        <span class="font-medium tabular-nums text-[#16A34A]" data-fm-count="150000" data-fm-prefix="+Rp ">+Rp 150.000</span>
                                    </div>

                                    <div data-fm-phone-item class="p-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                                        <div>
                                            <div class="font-medium text-[#DC2626]">Produk Direfund</div>
                                            <div class="text-[#991B1B]">Budi Santoso · #ORD-241202-08</div>
                                        </div>
                                        <span class="font-medium tabular-nums text-[#DC2626]">-Rp 20.000</span>
                                    </div>

                                    <div data-fm-phone-item class="p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1.5">
                                        <div class="flex justify-between text-[10px] uppercase font-medium text-[#71717A]">
                                            <span>Saldo Kas Akhir Hari Ini</span>
                                            <span class="text-[#15803D]">Terkumpul</span>
                                        </div>
                                        <div class="text-base font-medium tabular-nums text-[#18181B]" data-fm-count="637500" data-fm-prefix="Rp ">Rp 637.500</div>
                                        <div class="h-1.5 rounded-full bg-[#E4E4E7] overflow-hidden">
                                            <div data-fm-bar="78%" class="h-full rounded-full bg-[#EA580C]"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Screen 1: Rincian HPP & Boncos --}}
                                <div x-show="activeScreen === 1" x-ref="screen1" x-cloak class="space-y-2.5">
                                    <div data-fm-phone-item class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#18181B]">Rincian HPP Lengkap</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[10px]">Alarm Boncos</span>
                                    </div>

                                    <div data-fm-phone-item class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3 space-y-2 text-xs">
                                        <div class="flex justify-between font-medium text-[#18181B]">
                                            <span>Bahan Baku per Porsi</span>
                                            <span class="tabular-nums text-[#C2410C]" data-fm-count="12600" data-fm-prefix="Rp ">Rp 12.600</span>
                                        </div>
                                        <div class="flex justify-between text-[11px] text-[#52525B]">
                                            <span>Mie basah mentah · 120 gr</span>
                                            <span class="tabular-nums">Rp 2.500</span>
                                        </div>
                                        <div class="flex justify-between text-[11px] text-[#52525B]">
                                            <span>Ayam toping · 80 gr</span>
                                            <span class="tabular-nums">Rp 4.800</span>
                                        </div>
                                        <div class="flex justify-between text-[11px] text-[#52525B]">
                                            <span>Minyak &amp; bumbu · 15 ml</span>
                                            <span class="tabular-nums">Rp 5.300</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3 space-y-1.5 text-xs">
                                        <div class="flex justify-between font-medium text-[#C2410C]">
                                            <span>Kemasan &amp; Sendok</span>
                                            <span class="tabular-nums">Rp 1.400</span>
                                        </div>
                                        <div class="flex justify-between text-[11px] text-[#52525B]">
                                            <span>Box ivory ukuran M · 1 pcs</span>
                                            <span class="tabular-nums">Rp 1.400</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3 space-y-1.5 text-xs">
                                        <div class="font-medium text-[#DC2626]">Total Modal HPP: <span data-fm-count="14000" data-fm-prefix="Rp ">Rp 14.000</span>/porsi</div>
                                        <div class="h-1.5 rounded-full bg-[#FECACA] overflow-hidden">
                                            <div data-fm-bar="88%" class="h-full rounded-full bg-[#DC2626]"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Screen 2: Arus Kas & Rekap --}}
                                <div x-show="activeScreen === 2" x-ref="screen2" x-cloak class="space-y-2.5">
                                    <div data-fm-phone-item class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#18181B]">Arus Kas Rentang</span>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-[#18181B] text-white text-[10px]">Rekap PDF · CSV</span>
                                    </div>

                                    <div data-fm-phone-item class="rinciin-orange-card rounded-2xl p-3.5 text-white space-y-2">
                                        <div class="flex justify-between items-center text-[10px] opacity-85">
                                            <span>PERIODE 7 HARI</span>
                                            <span>Saldo Awal Rp 250.000</span>
                                        </div>
                                        <div class="text-lg font-medium tabular-nums" data-fm-count="621000" data-fm-prefix="Saldo Akhir Rp ">Saldo Akhir Rp 621.000</div>
                                        <div class="grid grid-cols-2 gap-1.5 text-[10px]">
                                            <div class="rounded-lg bg-[#F0FDF4] text-[#15803D] px-2 py-1">Masuk +Rp 690.000</div>
                                            <div class="rounded-lg bg-[#FEF2F2] text-[#DC2626] px-2 py-1">Keluar -Rp 69.000</div>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] flex justify-between text-[11px]">
                                        <div>
                                            <div class="font-medium text-[#18181B]">Katering Kantor</div>
                                            <div class="text-[#15803D]">1 Paket · QRIS</div>
                                        </div>
                                        <span class="text-[#16A34A] tabular-nums" data-fm-count="250000" data-fm-prefix="+Rp ">+Rp 250.000</span>
                                    </div>

                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex justify-between text-[11px]">
                                        <div>
                                            <div class="font-medium text-[#18181B]">Gas Elpiji 3kg</div>
                                            <div class="text-[#991B1B]">2 Tabung · Operasional</div>
                                        </div>
                                        <span class="text-[#DC2626] tabular-nums">-Rp 44.000</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-center gap-1.5 pt-2">
                                <button type="button" @click="selectScreen(0, true)" :class="activeScreen === 0 ? 'w-6 bg-[#EA580C]' : 'w-1.5 bg-[#E4E4E7]'" class="h-1.5 rounded-full transition-all cursor-pointer" aria-label="Layar Penjualan"></button>
                                <button type="button" @click="selectScreen(1, true)" :class="activeScreen === 1 ? 'w-6 bg-[#EA580C]' : 'w-1.5 bg-[#E4E4E7]'" class="h-1.5 rounded-full transition-all cursor-pointer" aria-label="Layar HPP"></button>
                                <button type="button" @click="selectScreen(2, true)" :class="activeScreen === 2 ? 'w-6 bg-[#EA580C]' : 'w-1.5 bg-[#E4E4E7]'" class="h-1.5 rounded-full transition-all cursor-pointer" aria-label="Layar Arus Kas"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ARCHITECTURAL BENTO GRID SHOWCASE (Pure #FFFFFF Canvas, High Visual Contrast, Zero Eyebrow Pills) --}}
    <section id="fitur-bento" class="scroll-mt-24 bg-[#FFFFFF] py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 space-y-12">
            <div data-fm-reveal class="max-w-2xl space-y-2">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-[-0.025em] text-[#18181B]">
                    Dirancang agar harga menu aman dan uang dapur rapi.
                </h2>
                <p class="text-sm sm:text-base text-[#52525B]">Setiap angka penjualan, potongan promo, dan pengeluaran bahan baku langsung terhubung.</p>
            </div>

            <div data-fm-stagger-group class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {{-- Bento 1 (7 cols): Warm Architectural Canvas Simulator Margin --}}
                <div data-fm-stagger-item data-fm-spotlight
                     x-data="{
                         compareMode: 'rinciin',
                         userLocked: false,
                         init() {
                             setInterval(() => {
                                 if (this.userLocked) return;
                                 this.compareMode = this.compareMode === 'rinciin' ? 'manual' : 'rinciin';
                                 window.rinciinSpringThumb?.(this.$refs.compareThumb, this.compareMode === 'manual' ? 0 : 108);
                             }, 3200);
                         },
                         pickMode(next) {
                             this.userLocked = true;
                             this.compareMode = next;
                             window.rinciinSpringThumb?.(this.$refs.compareThumb, next === 'manual' ? 0 : 108);
                         }
                     }"
                     class="rinciin-spotlight-card lg:col-span-7 rounded-3xl bg-gradient-to-br from-[#FFF7ED] via-[#FFFFFF] to-[#FFF7ED]/40 border border-[#FED7AA] shadow-[0_20px_50px_-24px_rgba(234,88,12,0.18)] p-6 sm:p-8 flex flex-col justify-between gap-7">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="text-xl sm:text-2xl font-bold tracking-tight text-[#18181B]">Jangan tebak harga mark up aplikasi</h3>
                            <p class="text-xs sm:text-sm text-[#71717A]">Lihat beda untung bersih dari tebakan biasa dengan rumus potongan channel.</p>
                        </div>
                        <div class="relative inline-grid grid-cols-2 p-1 rounded-full bg-white border border-[#FED7AA] w-[224px] shadow-xs">
                            <span x-ref="compareThumb"
                                  style="transform: translateX(108px);"
                                  class="absolute top-1 left-1 bottom-1 w-[106px] rounded-full shadow-xs pointer-events-none transition-colors duration-300"
                                  :class="compareMode === 'rinciin' ? 'bg-[#EA580C]' : 'bg-[#FEF2F2]'"></span>
                            <button type="button"
                                    @click="pickMode('manual')"
                                    :class="compareMode === 'manual' ? 'text-[#DC2626]' : 'text-[#52525B]'"
                                    class="relative z-10 py-1.5 rounded-full text-xs font-medium transition cursor-pointer text-center">
                                Cara Lama
                            </button>
                            <button type="button"
                                    @click="pickMode('rinciin')"
                                    :class="compareMode === 'rinciin' ? 'text-white' : 'text-[#52525B]'"
                                    class="relative z-10 py-1.5 rounded-full text-xs font-medium transition cursor-pointer text-center">
                                Rumus Rinciin
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white border border-[#FED7AA]/70 p-5 sm:p-6 space-y-5 shadow-xs">
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            <div>
                                <div class="text-xs text-[#71717A]">Estimasi Harga Aplikasi</div>
                                <div class="text-xl sm:text-2xl font-bold tabular-nums tracking-tight text-[#18181B]"
                                     x-text="compareMode === 'rinciin' ? 'Rp 37.500' : 'Rp 22.000'"></div>
                            </div>
                            <div>
                                <div class="text-xs text-[#71717A]">Potongan Channel</div>
                                <div class="text-xl sm:text-2xl font-bold tabular-nums tracking-tight text-[#EA580C]"
                                     x-text="compareMode === 'rinciin' ? '-Rp 17.375' : '-Rp 6.800'"></div>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <div class="text-xs text-[#71717A]">Estimasi Untung Diterima</div>
                                <div class="text-xl sm:text-2xl font-bold tabular-nums tracking-tight transition-colors duration-300"
                                     :class="compareMode === 'rinciin' ? 'text-[#15803D]' : 'text-[#DC2626]'"
                                     x-text="compareMode === 'rinciin' ? '+Rp 6.125' : '-Rp 2.400'"></div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <div class="h-3.5 rounded-full bg-[#F4F4F5] overflow-hidden flex">
                                <div class="h-full bg-[#18181B] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 39 : 64}%`"></div>
                                <div class="h-full bg-[#EA580C] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 43 : 36}%`"></div>
                                <div class="h-full bg-[#16A34A] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 18 : 0}%`"></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-5 text-[11px] text-[#52525B]">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#18181B]"></span>Modal HPP</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>Komisi &amp; Promo</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>Estimasi Untung</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bento 2 (5 cols): Tactile Layered HPP Ingredient Stack --}}
                <div data-fm-stagger-item data-fm-spotlight
                     x-data="{
                         activeIng: 0,
                         init() { setInterval(() => { this.activeIng = (this.activeIng + 1) % 3; }, 2000); }
                     }"
                     class="rinciin-spotlight-card lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] shadow-[0_20px_50px_-28px_rgba(24,24,27,0.12)] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-tight text-[#18181B]">Pecah bahan sampai gram &amp; ml</h3>
                            <p class="text-xs text-[#71717A]">Dari belanja kiloan langsung jadi modal akurat per porsi.</p>
                        </div>
                        <span class="text-sm font-bold tabular-nums text-[#EA580C] shrink-0">Rp 6.800</span>
                    </div>

                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-2xl border flex items-center justify-between text-xs transition-all duration-300"
                             :class="activeIng === 0 ? 'bg-[#FFF7ED] border-[#EA580C] -translate-y-0.5 shadow-sm' : 'bg-[#FAFAFA] border-[#E4E4E7]'">
                            <div>
                                <div class="font-medium text-[#18181B]">Minyak Ayam Bawang</div>
                                <div class="text-[#71717A]">15 ml per porsi</div>
                            </div>
                            <span class="font-bold tabular-nums" :class="activeIng === 0 ? 'text-[#C2410C]' : 'text-[#18181B]'">Rp 600</span>
                        </div>
                        <div class="p-3.5 rounded-2xl border flex items-center justify-between text-xs transition-all duration-300"
                             :class="activeIng === 1 ? 'bg-[#FFF7ED] border-[#EA580C] -translate-y-0.5 shadow-sm' : 'bg-[#FAFAFA] border-[#E4E4E7]'">
                            <div>
                                <div class="font-medium text-[#18181B]">Ayam Fillet Dada</div>
                                <div class="text-[#71717A]">120 gr per porsi</div>
                            </div>
                            <span class="font-bold tabular-nums" :class="activeIng === 1 ? 'text-[#C2410C]' : 'text-[#18181B]'">Rp 4.800</span>
                        </div>
                        <div class="p-3.5 rounded-2xl border flex items-center justify-between text-xs transition-all duration-300"
                             :class="activeIng === 2 ? 'bg-[#FFF7ED] border-[#EA580C] -translate-y-0.5 shadow-sm' : 'bg-[#FAFAFA] border-[#E4E4E7]'">
                            <div>
                                <div class="font-medium text-[#18181B]">Box Ivory &amp; Sendok</div>
                                <div class="text-[#71717A]">Kemasan 1 pcs</div>
                            </div>
                            <span class="font-bold tabular-nums" :class="activeIng === 2 ? 'text-[#C2410C]' : 'text-[#18181B]'">Rp 1.400</span>
                        </div>
                    </div>
                </div>

                {{-- Bento 3 (5 cols): Interactive Calendar Stepping + SVG Sparkline --}}
                <div data-fm-stagger-item data-fm-spotlight
                     x-data="{
                         activeDay: 4,
                         omzetMap: { 2: '+Rp 410.000', 3: '+Rp 525.000', 4: '+Rp 680.000' },
                         init() {
                             const seq = [2, 3, 4];
                             let idx = 2;
                             setInterval(() => {
                                 idx = (idx + 1) % seq.length;
                                 this.activeDay = seq[idx];
                             }, 2200);
                         }
                     }"
                     class="rinciin-spotlight-card lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] shadow-[0_20px_50px_-28px_rgba(24,24,27,0.12)] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-tight text-[#18181B]">Kalender omzet sekali tap</h3>
                            <p class="text-xs text-[#71717A]">Pantau transaksi harian dan order refund tanpa tertukar.</p>
                        </div>
                        <span class="text-sm font-bold tabular-nums text-[#15803D] shrink-0" x-text="omzetMap[activeDay]"></span>
                    </div>

                    <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-3">
                        <div class="flex items-center justify-between text-xs font-medium text-[#18181B]">
                            <span>Desember 2026</span>
                            <span class="text-[#EA580C]">19 Porsi Terjual</span>
                        </div>
                        <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] tabular-nums">
                            <span class="py-2 rounded-xl bg-white border border-[#E4E4E7] text-[#71717A]">1</span>
                            <button type="button" @click="activeDay = 2" class="py-2 rounded-xl border transition cursor-pointer" :class="activeDay === 2 ? 'bg-[#EA580C] border-[#EA580C] text-white scale-105 shadow-xs font-medium' : 'bg-white border-[#FED7AA] text-[#C2410C]'">2</button>
                            <button type="button" @click="activeDay = 3" class="py-2 rounded-xl border transition cursor-pointer" :class="activeDay === 3 ? 'bg-[#EA580C] border-[#EA580C] text-white scale-105 shadow-xs font-medium' : 'bg-white border-[#FED7AA] text-[#C2410C]'">3</button>
                            <button type="button" @click="activeDay = 4" class="py-2 rounded-xl border transition cursor-pointer" :class="activeDay === 4 ? 'bg-[#EA580C] border-[#EA580C] text-white scale-105 shadow-xs font-medium' : 'bg-white border-[#FED7AA] text-[#C2410C]'">4</button>
                            <span class="py-2 rounded-xl bg-white border border-[#F4F4F5] text-[#D4D4D8]">5</span>
                            <span class="py-2 rounded-xl bg-white border border-[#F4F4F5] text-[#D4D4D8]">6</span>
                            <span class="py-2 rounded-xl bg-white border border-[#F4F4F5] text-[#D4D4D8]">7</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-[#71717A]">
                            <span>Klik tanggal mana saja di HP</span>
                            <span class="text-[#DC2626]">1 Order Direfund</span>
                        </div>
                    </div>
                </div>

                {{-- Bento 4 (7 cols): Monochrome Rekap PDF & CSV Statement Fan-Out --}}
                <div data-fm-stagger-item data-fm-spotlight
                     class="rinciin-spotlight-card group lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] shadow-[0_20px_50px_-28px_rgba(24,24,27,0.12)] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <h3 class="text-xl sm:text-2xl font-bold tracking-tight text-[#18181B]">Rekap Arus Kas Monokrom PDF &amp; CSV</h3>
                            <p class="text-xs sm:text-sm text-[#71717A]">Pilih rentang tanggal lalu cetak laporan hitam putih bersih siap arsip akuntansi.</p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-xl bg-[#18181B] text-white text-xs font-medium shrink-0">Rekap ⌄</span>
                    </div>

                    <div class="relative pt-2">
                        <div class="hidden sm:block absolute inset-x-3 top-0 h-full rounded-2xl bg-[#F4F4F5] border border-[#D4D4D8] transform -rotate-1 group-hover:-rotate-2 group-hover:-translate-y-1.5 transition duration-300"></div>
                        <div class="relative rounded-2xl border border-[#18181B] bg-white p-5 space-y-3.5 shadow-sm group-hover:-translate-y-1.5 transition duration-300">
                            <div class="flex items-center justify-between border-b border-[#18181B] pb-3">
                                <div class="flex items-center gap-2.5">
                                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-6 h-6 object-contain">
                                    <span class="text-xs font-bold tracking-wide text-[#18181B]">LAPORAN REKAP ARUS KAS</span>
                                </div>
                                <span class="text-[11px] text-[#52525B]">Rentang 7 Hari</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5 text-xs tabular-nums">
                                <div class="p-3 border border-[#D4D4D8] rounded-xl">
                                    <div class="text-[10px] text-[#71717A] uppercase">Pemasukan</div>
                                    <div class="font-bold text-[#15803D] text-sm">+Rp 690.000</div>
                                </div>
                                <div class="p-3 border border-[#D4D4D8] rounded-xl">
                                    <div class="text-[10px] text-[#71717A] uppercase">Pengeluaran</div>
                                    <div class="font-bold text-[#B91C1C] text-sm">-Rp 69.000</div>
                                </div>
                                <div class="p-3 bg-[#18181B] text-white rounded-xl">
                                    <div class="text-[10px] text-[#D4D4D8] uppercase">Saldo Akhir</div>
                                    <div class="font-bold text-sm">Rp 621.000</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02: Interactive Laptop Web Dashboard Showcase + Scroll-Driven 3D Unfold --}}
    <section id="showcase-laptop" class="scroll-mt-24 bg-[#FFFFFF] py-16 lg:py-24"
             x-data="laptopShowcaseController()"
             @mouseenter="paused = true"
             @mouseleave="paused = false">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div data-fm-reveal class="lg:col-span-5 space-y-6">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-[-0.025em] text-[#18181B]">
                    Kelola dapur dan kas lebih lega di layar laptop.
                </h2>
                <p class="text-sm text-[#52525B] leading-relaxed">
                    Satu akun WhatsApp untuk HP kasir maupun web desktop. Pantau HPP bahan, order direfund, dan buku kas warung dalam tampilan penuh.
                </p>

                <div class="divide-y divide-[#E4E4E7] border-y border-[#E4E4E7]">
                    <button type="button" @click="selectLaptopTab(0, true)"
                            class="w-full py-3.5 px-3 flex items-start gap-3 text-left transition cursor-pointer"
                            :class="laptopTab === 0 ? 'bg-[#FFF7ED]' : 'hover:bg-[#FAFAFA]'">
                        <span class="text-xs font-medium mt-0.5 tabular-nums" :class="laptopTab === 0 ? 'text-[#EA580C]' : 'text-[#71717A]'">01</span>
                        <div class="flex-1">
                            <div class="font-medium text-sm text-[#18181B]">Hitung Cepat 4 Platform</div>
                            <div class="text-xs text-[#71717A]">ShopeeFood, GrabFood, GoFood, Maxim otomatis.</div>
                        </div>
                    </button>

                    <button type="button" @click="selectLaptopTab(1, true)"
                            class="w-full py-3.5 px-3 flex items-start gap-3 text-left transition cursor-pointer"
                            :class="laptopTab === 1 ? 'bg-[#FFF7ED]' : 'hover:bg-[#FAFAFA]'">
                        <span class="text-xs font-medium mt-0.5 tabular-nums" :class="laptopTab === 1 ? 'text-[#EA580C]' : 'text-[#71717A]'">02</span>
                        <div class="flex-1">
                            <div class="font-medium text-sm text-[#18181B]">Produk &amp; Rincian HPP</div>
                            <div class="text-xs text-[#71717A]">Pecah bahan + kemasan dengan Alarm Boncos.</div>
                        </div>
                    </button>

                    <button type="button" @click="selectLaptopTab(2, true)"
                            class="w-full py-3.5 px-3 flex items-start gap-3 text-left transition cursor-pointer"
                            :class="laptopTab === 2 ? 'bg-[#FFF7ED]' : 'hover:bg-[#FAFAFA]'">
                        <span class="text-xs font-medium mt-0.5 tabular-nums" :class="laptopTab === 2 ? 'text-[#EA580C]' : 'text-[#71717A]'">03</span>
                        <div class="flex-1">
                            <div class="font-medium text-sm text-[#18181B]">Penjualan &amp; Daftar Refund</div>
                            <div class="text-xs text-[#71717A]">Pisahkan omzet bersih &amp; pesanan direfund.</div>
                        </div>
                    </button>

                    <button type="button" @click="selectLaptopTab(3, true)"
                            class="w-full py-3.5 px-3 flex items-start gap-3 text-left transition cursor-pointer"
                            :class="laptopTab === 3 ? 'bg-[#FFF7ED]' : 'hover:bg-[#FAFAFA]'">
                        <span class="text-xs font-medium mt-0.5 tabular-nums" :class="laptopTab === 3 ? 'text-[#EA580C]' : 'text-[#71717A]'">04</span>
                        <div class="flex-1">
                            <div class="font-medium text-sm text-[#18181B]">Arus Kas per Qty &amp; Satuan</div>
                            <div class="text-xs text-[#71717A]">Catat Kg, Ons, Gram, Tabung, Dus &amp; Porsi.</div>
                        </div>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                       data-fm-magnetic
                       class="inline-flex items-center justify-center h-11 px-7 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-medium transition shadow-sm">
                        {{ auth()->check() ? 'Buka Aplikasi' : 'Login' }}
                    </a>
                    <span class="text-xs text-[#71717A]">Tanpa form daftar manual</span>
                </div>
            </div>

            <div class="lg:col-span-7 rinciin-perspective">
                <div data-fm-laptop-frame class="rinciin-tilt-stage relative px-1 sm:px-0">
                    <div class="rounded-t-[20px] sm:rounded-t-[24px] rounded-b-none border-[6px] sm:border-[10px] border-[#18181B] bg-white shadow-[0_36px_90px_-24px_rgba(24,24,27,0.28)] overflow-hidden">
                        <div class="bg-[#F4F4F5] px-3 sm:px-4 py-1.5 sm:py-2 border-b border-[#E4E4E7] flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                            </div>
                            <span class="text-[10px] sm:text-[11px] font-medium text-[#71717A] bg-white px-3 sm:px-4 py-0.5 rounded-full border border-[#E4E4E7]">rinciin.com/app</span>
                            <span class="text-[10px] sm:text-[11px] font-medium text-[#C2410C]">Sinkron Aktif</span>
                        </div>
                        <div class="p-2.5 sm:p-4 grid grid-cols-12 gap-2 sm:gap-3 bg-[#FFF7ED]">
                            <div class="col-span-4 sm:col-span-3 p-1.5 sm:p-2.5 space-y-1.5 sm:space-y-2 text-[10px] sm:text-xs">
                                <div class="flex items-center gap-1.5 font-medium text-[#18181B] pb-1">
                                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-4 h-4 object-contain">
                                    <span>Rinciin</span>
                                </div>
                                <button type="button" @click="selectLaptopTab(0, true)" :class="laptopTab === 0 ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/60'" class="w-full text-left px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-lg font-medium truncate transition cursor-pointer">Hitung Cepat</button>
                                <button type="button" @click="selectLaptopTab(1, true)" :class="laptopTab === 1 ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/60'" class="w-full text-left px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-lg font-medium truncate transition cursor-pointer">Tambah Menu</button>
                                <button type="button" @click="selectLaptopTab(2, true)" :class="laptopTab === 2 ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/60'" class="w-full text-left px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-lg font-medium truncate transition cursor-pointer">Penjualan</button>
                                <button type="button" @click="selectLaptopTab(3, true)" :class="laptopTab === 3 ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#52525B] hover:bg-white/60'" class="w-full text-left px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-lg font-medium truncate transition cursor-pointer">Arus Kas</button>
                            </div>
                            <div x-ref="laptopScreen" class="col-span-8 sm:col-span-9 bg-white rounded-xl sm:rounded-2xl border border-[#E4E4E7] p-2.5 sm:p-4 space-y-2 sm:space-y-3 shadow-xs min-h-[215px]">
                                <div x-show="laptopTab === 0" x-ref="lap0" class="space-y-2.5">
                                    <div data-fm-phone-item class="rinciin-orange-card rounded-xl p-2.5 sm:p-3.5 text-white grid grid-cols-3 gap-1.5 sm:gap-2">
                                        <div>
                                            <div class="text-[8px] sm:text-[10px] opacity-80 truncate">SHOPEEFOOD</div>
                                            <div class="text-[11px] sm:text-base font-medium tabular-nums" data-fm-count="37500" data-fm-prefix="Rp ">Rp 37.500</div>
                                        </div>
                                        <div>
                                            <div class="text-[8px] sm:text-[10px] opacity-80 truncate">UNTUNG</div>
                                            <div class="text-[11px] sm:text-base font-medium tabular-nums" data-fm-count="6125" data-fm-prefix="+Rp ">+Rp 6.125</div>
                                        </div>
                                        <div>
                                            <div class="text-[8px] sm:text-[10px] opacity-80 truncate">SALDO KAS</div>
                                            <div class="text-[11px] sm:text-base font-medium tabular-nums" data-fm-count="637500" data-fm-prefix="Rp ">Rp 637.500</div>
                                        </div>
                                    </div>
                                    <div data-fm-phone-item class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 text-[10px] sm:text-xs">
                                        <div class="bg-[#FAFAFA] rounded-xl border border-[#E4E4E7] p-2 sm:p-3 space-y-1.5">
                                            <div class="font-medium text-[#18181B]">Rincian HPP &amp; Margin</div>
                                            <div class="p-1.5 sm:p-2 rounded-lg bg-white border border-[#E4E4E7] flex justify-between">
                                                <span>Ayam Geprek</span>
                                                <span class="font-medium text-[#C2410C]">+Rp 6.000</span>
                                            </div>
                                            <div class="p-1.5 sm:p-2 rounded-lg bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] font-medium">
                                                Alarm Boncos: Nasi Goreng -Rp 1.500
                                            </div>
                                        </div>
                                        <div class="bg-[#FAFAFA] rounded-xl border border-[#E4E4E7] p-2 sm:p-3 space-y-1.5">
                                            <div class="font-medium text-[#18181B]">Penjualan, Refund &amp; Kas</div>
                                            <div class="flex justify-between text-[#15803D]"><span>40 Porsi Terjual</span><span class="font-medium">+Rp 680.000</span></div>
                                            <div class="flex justify-between text-[#DC2626]"><span>Refund Budi</span><span class="font-medium">-Rp 20.000</span></div>
                                            <div class="flex justify-between text-[#DC2626]"><span>Belanja Ayam 5 Kg</span><span class="font-medium">-Rp 150.000</span></div>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="laptopTab === 1" x-ref="lap1" x-cloak class="space-y-2.5 text-[10px] sm:text-xs">
                                    <div data-fm-phone-item class="flex items-center justify-between">
                                        <span class="font-medium text-[#18181B]">Daftar Menu &amp; Modal HPP</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C]">4 Menu Aktif</span>
                                    </div>
                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex justify-between items-center">
                                        <div>
                                            <div class="font-medium text-[#18181B]">Bakmi Ayam Komplit</div>
                                            <div class="text-[#71717A]">Offline Rp 25.000 · HPP Rp 11.500</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full bg-[#F0FDF4] text-[#15803D]">Aman</span>
                                    </div>
                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex justify-between items-center">
                                        <div>
                                            <div class="font-medium text-[#DC2626]">Nasi Goreng Spesial</div>
                                            <div class="text-[#991B1B]">Offline Rp 18.000 · HPP Rp 19.500</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white">Boncos</span>
                                    </div>
                                </div>

                                <div x-show="laptopTab === 2" x-ref="lap2" x-cloak class="space-y-2.5 text-[10px] sm:text-xs">
                                    <div data-fm-phone-item class="rinciin-orange-card rounded-xl p-3 text-white flex justify-between items-center">
                                        <div>
                                            <div class="opacity-80 text-[10px]">OMZET TERJUAL HARI INI</div>
                                            <div class="text-sm sm:text-base font-medium tabular-nums" data-fm-count="680000" data-fm-prefix="+Rp ">+Rp 680.000</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="opacity-80 text-[10px]">REFUND ORDER</div>
                                            <div class="text-sm sm:text-base font-medium tabular-nums">-Rp 20.000</div>
                                        </div>
                                    </div>
                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex justify-between">
                                        <span>Ayam Geprek Sambal Matah (25 porsi)</span>
                                        <span class="text-[#15803D] font-medium">+Rp 500.000</span>
                                    </div>
                                    <div data-fm-phone-item class="p-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex justify-between">
                                        <span>Refund Ayam Geprek (Budi · #ORD-08)</span>
                                        <span class="text-[#DC2626] font-medium">-Rp 20.000</span>
                                    </div>
                                </div>

                                <div x-show="laptopTab === 3" x-ref="lap3" x-cloak class="space-y-2.5 text-[10px] sm:text-xs">
                                    <div data-fm-phone-item class="flex items-center justify-between">
                                        <span class="font-medium text-[#18181B]">Periode 7 Hari Terakhir</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-[#18181B] text-white text-[10px]">Rekap PDF · CSV</span>
                                    </div>
                                    <div data-fm-phone-item class="grid grid-cols-3 gap-2 tabular-nums">
                                        <div class="p-2 rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]">
                                            <div class="text-[9px]">Masuk</div>
                                            <div class="font-medium">+Rp 690.000</div>
                                        </div>
                                        <div class="p-2 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]">
                                            <div class="text-[9px]">Keluar</div>
                                            <div class="font-medium">-Rp 69.000</div>
                                        </div>
                                        <div class="p-2 rounded-xl bg-[#18181B] text-white">
                                            <div class="text-[9px] text-[#D4D4D8]">Saldo Akhir</div>
                                            <div class="font-medium" data-fm-count="621000" data-fm-prefix="Rp ">Rp 621.000</div>
                                        </div>
                                    </div>
                                    <div data-fm-phone-item class="p-2 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex justify-between">
                                        <span>Gas Elpiji 3kg (2 Tabung · Operasional)</span>
                                        <span class="text-[#DC2626] font-medium">-Rp 44.000</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-center">
                        <div class="w-full sm:w-[104%] h-3 sm:h-4 rounded-b-2xl bg-gradient-to-b from-[#E4E4E7] via-[#D4D4D8] to-[#A1A1AA] shadow-md flex justify-center">
                            <div class="w-16 sm:w-20 h-1 sm:h-1.5 rounded-b-lg bg-[#71717A]/60"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 03: Pre-Footer Spotlight Conversion Box --}}
    <section class="bg-[#FFFFFF] py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div data-fm-reveal data-fm-spotlight
                 class="rinciin-spotlight-card rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-6 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="space-y-2 relative z-10">
                    <div class="text-xs font-medium uppercase tracking-wider text-[#EA580C]">Mulai Operasional Lebih Terukur</div>
                    <h3 class="text-2xl sm:text-3xl font-bold text-[#18181B]">Siap rapikan harga jual dan arus kas usaha F&amp;B?</h3>
                    <p class="text-sm text-[#52525B]">Langsung masuk cukup pakai nomor WhatsApp Anda. Nama dan profil usaha dilengkapi belakangan di Profil Setting.</p>
                </div>
                <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                   data-fm-magnetic
                   class="relative z-10 shrink-0 h-11 px-7 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm inline-flex items-center justify-center transition shadow-sm">
                    {{ auth()->check() ? 'Buka Aplikasi' : 'Login' }}
                </a>
            </div>
        </div>
    </section>

    {{-- 5-Column Enterprise Light Footer --}}
    <footer class="bg-[#FFFFFF]">
        <div data-fm-stagger-group class="max-w-7xl mx-auto px-4 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8 text-sm">
            <div data-fm-stagger-item class="lg:col-span-1 space-y-3">
                <div class="flex items-center gap-2">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-8 h-8">
                    <span class="font-bold text-base text-[#18181B]">Rinciin</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-medium">rinciin.com</span>
                </div>
                <p class="text-xs text-[#52525B] leading-relaxed">Platform kalkulator harga jual delivery, kontrol HPP per bahan &amp; kemasan, pencatatan refund, serta arus kas harian untuk pelaku usaha kuliner di Indonesia.</p>
                <div class="flex items-center gap-2 pt-1">
                    <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-6 h-6 object-contain">
                    <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-4 object-contain">
                    <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-6 h-6 object-contain">
                    <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-5 object-contain">
                    <img src="/images/platforms/warung_icon.svg" alt="Warung Offline" class="w-6 h-6 object-contain">
                </div>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Modul Produk</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="hover:text-[#EA580C]">Hitung Cepat 4 Platform</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Produk &amp; Rincian HPP</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Deteksi Alarm Boncos</a></li>
                    <li><a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="hover:text-[#EA580C]">Penjualan &amp; Refund</a></li>
                    <li><a href="{{ route('docs.show', 'arus-kas-per-satuan') }}" class="hover:text-[#EA580C]">Arus Kas per Satuan</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Solusi Channel</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator ShopeeFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GrabFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GoFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator Maxim Food</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Harga Warung Offline</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Alur &amp; Akses</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.show', 'demo-kalkulator-blur') }}" class="hover:text-[#EA580C]">Demo Kalkulator Blur</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Masuk Nomor WhatsApp</a></li>
                    <li><a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="hover:text-[#EA580C]">Masuk Langsung Tanpa OTP</a></li>
                    <li><a href="{{ route('docs.show', 'multi-profil-dan-pengaturan') }}" class="hover:text-[#EA580C]">Multi-Profil Usaha</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Tampilan Web Desktop</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Tata Kelola &amp; Dukungan</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Panduan &amp; Docs Lengkap</a></li>
                    <li><a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a></li>
                    <li>
                        <a href="{{ $communityWaUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#EA580C]">
                            Komunitas WA ({{ $communityWaDisplay }})
                        </a>
                    </li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat &amp; Ketentuan</a></li>
                    <li class="pt-1">
                        <a href="{{ route('system.status') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-medium">
                            <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span> Sistem Operasional Normal
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[#E4E4E7] py-5 px-4 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#71717A]">
            <div class="flex flex-wrap items-center gap-2.5">
                <span>&copy; {{ date('Y') }} Rinciin · rinciin.com · Supported by Pradipa Group</span>
                <img src="/images/rinciin/pradipa-group.png" alt="Pradipa Group" class="h-4 w-auto object-contain">
            </div>
            <div class="flex items-center gap-4">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('rinciin-open-community', { detail: { channel: '' } }))" class="hover:text-[#EA580C] cursor-pointer">Join Komunitas</button>
                <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat Layanan</a>
                <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                <span class="px-2.5 py-1 rounded-lg border border-[#E4E4E7] text-[#52525B] bg-[#FAFAFA]">IDR (Rp) · Tanpa Persen</span>
            </div>
        </div>
    </footer>

    {{-- Pop-up Join Komunitas (WhatsApp +62 819-9864-0246, Facebook, Threads) --}}
    <div x-data="communityPopup()"
         x-show="open"
         x-cloak
         @rinciin-open-community.window="openModal($event.detail?.channel || '')"
         @keydown.escape.window="dismiss()"
         role="dialog"
         aria-modal="true"
         aria-labelledby="community-popup-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/65 backdrop-blur-xs">
        <div @click.outside="dismiss()"
             class="w-full max-w-md rounded-3xl bg-white border border-[#FED7AA] p-5 sm:p-6 shadow-2xl space-y-4 text-[#18181B]">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-1.5 flex items-center justify-center shrink-0">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] font-medium text-[#C2410C]">KOMUNITAS RINCIIN</span>
                        <h3 id="community-popup-title" class="text-lg font-bold text-[#18181B] mt-0.5">Join Komunitas Seller F&amp;B</h3>
                    </div>
                </div>
                <button type="button"
                        @click="dismiss()"
                        aria-label="Tutup pop-up komunitas"
                        class="w-8 h-8 rounded-full bg-[#FAFAFA] hover:bg-[#F4F4F5] border border-[#E4E4E7] flex items-center justify-center text-sm text-[#52525B] cursor-pointer shrink-0">
                    ✕
                </button>
            </div>

            <p class="text-xs sm:text-sm text-[#52525B] leading-relaxed">
                Gabung komunitas untuk diskusi hitungan harga delivery, tips modal HPP, dan update promo platform bareng seller kuliner lain.
            </p>

            <div x-show="channelNote" x-cloak class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C]" x-text="channelNote"></div>

            <div class="space-y-2.5">
                <a href="{{ $communityWaUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full rounded-2xl bg-[#16A34A] hover:bg-[#15803D] text-white p-3.5 flex items-center justify-between gap-3 transition shadow-xs">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-white/18 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.26-1.38c1.45.79 3.08 1.21 4.78 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2m5.79 14.07c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.12 0-1.48.78-2.21 1.05-2.51.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.52.24.59.84 2.04.91 2.19.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.63.18.3.78 1.29 1.68 2.09 1.15 1.03 2.13 1.35 2.43 1.5.3.15.48.13.65-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.28.1 1.74.82 2.04.97.3.15.5.23.57.35.08.13.08.73-.17 1.41"/></svg>
                        </span>
                        <span class="min-w-0 text-left">
                            <span class="block text-sm font-medium">WhatsApp Komunitas</span>
                            <span class="block text-xs text-white/90">{{ $communityWaDisplay }}</span>
                        </span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-white text-[#15803D] text-xs font-medium shrink-0">Gabung WA</span>
                </a>

                @if ($communityFbUrl)
                    <a href="{{ $communityFbUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#EA580C] p-3 flex items-center justify-between gap-3 transition">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                            </span>
                            <span class="min-w-0 text-left">
                                <span class="block text-sm font-medium text-[#18181B]">Facebook Komunitas</span>
                                <span class="block text-xs text-[#71717A]">Buka grup Facebook resmi Rinciin</span>
                            </span>
                        </span>
                        <span class="text-xs font-medium text-[#EA580C] shrink-0">Buka ›</span>
                    </a>
                @else
                    <button type="button"
                            @click="selectPending('Facebook')"
                            class="w-full rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] p-3 flex items-center justify-between gap-3 transition text-left cursor-pointer">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-[#18181B]">Facebook Komunitas</span>
                                <span class="block text-xs text-[#71717A]">Grup diskusi Facebook Rinciin</span>
                            </span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[11px] text-[#71717A] shrink-0">Segera Hadir</span>
                    </button>
                @endif

                @if ($communityThreadsUrl)
                    <a href="{{ $communityThreadsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#EA580C] p-3 flex items-center justify-between gap-3 transition">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#18181B] text-white flex items-center justify-center font-bold text-base shrink-0">@</span>
                            <span class="min-w-0 text-left">
                                <span class="block text-sm font-medium text-[#18181B]">Threads Rinciin</span>
                                <span class="block text-xs text-[#71717A]">Ikuti update &amp; insight di Threads</span>
                            </span>
                        </span>
                        <span class="text-xs font-medium text-[#EA580C] shrink-0">Buka ›</span>
                    </a>
                @else
                    <button type="button"
                            @click="selectPending('Threads')"
                            class="w-full rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] p-3 flex items-center justify-between gap-3 transition text-left cursor-pointer">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#18181B] text-white flex items-center justify-center font-bold text-base shrink-0">@</span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-[#18181B]">Threads Rinciin</span>
                                <span class="block text-xs text-[#71717A]">Update &amp; insight harian seller F&amp;B</span>
                            </span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[11px] text-[#71717A] shrink-0">Segera Hadir</span>
                    </button>
                @endif
            </div>

            <div class="pt-2 border-t border-[#F4F4F5] flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-[11px] text-[#71717A]">
                    <span>Supported by</span>
                    <img src="/images/rinciin/pradipa-group.png" alt="Pradipa Group" class="h-4 w-auto object-contain">
                </div>
                <button type="button" @click="dismiss()" class="text-xs text-[#71717A] hover:text-[#18181B] cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

    <script>
    function communityPopup() {
        const storageKey = 'rinciin_community_popup_seen_v1';
        return {
            open: false,
            channelNote: '',
            init() {
                let seen = false;
                try {
                    seen = localStorage.getItem(storageKey) === '1';
                } catch (e) {}
                if (!seen) {
                    setTimeout(() => {
                        this.open = true;
                    }, 1500);
                }
            },
            openModal(channel = '') {
                this.channelNote = '';
                if (channel === 'facebook' || channel === 'threads') {
                    const label = channel === 'facebook' ? 'Facebook' : 'Threads';
                    this.channelNote = 'Link resmi ' + label + ' Rinciin segera hadir. Gabung duluan lewat WhatsApp Komunitas di {{ $communityWaDisplay }}.';
                }
                this.open = true;
            },
            selectPending(label) {
                this.channelNote = 'Link resmi ' + label + ' Rinciin segera hadir. Gabung duluan lewat WhatsApp Komunitas di {{ $communityWaDisplay }}.';
            },
            dismiss() {
                this.open = false;
                try {
                    localStorage.setItem(storageKey, '1');
                } catch (e) {}
            },
        };
    }

    function phoneShowcaseController() {
        return {
            activeScreen: 0,
            paused: false,
            progress: 0,
            islandMessages: [
                '+Rp 150.000 Masuk',
                'HPP Rp 14.000 · Aman',
                'Rekap PDF Siap',
            ],
            get islandStatus() {
                return this.islandMessages[this.activeScreen] || '+Rp 150.000 Masuk';
            },
            init() {
                setInterval(() => {
                    if (this.paused) return;
                    this.progress += 4;
                    if (this.progress >= 100) {
                        this.progress = 0;
                        this.selectScreen((this.activeScreen + 1) % 3, false);
                    }
                }, 160);
            },
            selectScreen(idx, manual = false) {
                if (manual) {
                    this.paused = true;
                }
                this.progress = 0;
                this.activeScreen = idx;
                this.$nextTick(() => {
                    window.rinciinAnimatePhoneScreen?.(this.$refs[`screen${idx}`]);
                });
            },
        };
    }

    function laptopShowcaseController() {
        return {
            laptopTab: 0,
            paused: false,
            init() {
                setInterval(() => {
                    if (this.paused) return;
                    this.selectLaptopTab((this.laptopTab + 1) % 4, false);
                }, 4600);
            },
            selectLaptopTab(idx, manual = false) {
                if (manual) {
                    this.paused = true;
                }
                this.laptopTab = idx;
                this.$nextTick(() => {
                    window.rinciinAnimatePhoneScreen?.(this.$refs[`lap${idx}`]);
                });
            },
        };
    }

    function landingDemo(initial) {
        return {
            demoProducts: initial.demoProducts || [],
            selectedDemoId: initial.selectedDemoId,
            platformCode: initial.platformCode,
            campaignIds: (initial.campaignIds || []).map(Number),
            mandatoryIds: (initial.mandatoryIds || []).map(Number),
            campaignMeta: initial.campaignMeta || [],
            showExtendedPromos: false,
            hasCalculated: false,
            loading: false,
            preview: null,
            loginUrl: '{{ route('login') }}',
            islandIdx: 0,
            islandLabels: ['4 Channel', 'ShopeeFood Rp 37.500', 'Hitung Akurat'],
            get islandTicker() {
                if (this.hasCalculated) return 'Hasil Siap';
                return this.islandLabels[this.islandIdx] || '4 Channel';
            },
            isCampaignForPlatform(campPlatform) {
                return !campPlatform || campPlatform === this.platformCode;
            },
            hasExtendedForPlatform() {
                return this.campaignMeta.some(c =>
                    !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform)
                );
            },
            get extendedCount() {
                const extIds = new Set(
                    this.campaignMeta
                        .filter(c => !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform))
                        .map(c => c.id)
                );
                return this.campaignIds.filter(id => extIds.has(id)).length;
            },
            enforceExclusiveGroups() {
                const seen = new Set();
                const cleaned = [];
                for (const id of this.campaignIds) {
                    const meta = this.campaignMeta.find(c => c.id === id);
                    if (meta && meta.exclusive_group) {
                        if (seen.has(meta.exclusive_group)) continue;
                        seen.add(meta.exclusive_group);
                    }
                    cleaned.push(id);
                }
                this.campaignIds = cleaned;
            },
            init() {
                setInterval(() => {
                    if (!this.hasCalculated) {
                        this.islandIdx = (this.islandIdx + 1) % this.islandLabels.length;
                    }
                }, 3000);
                this.$watch('platformCode', (plat) => {
                    const allowed = new Set(
                        this.campaignMeta
                            .filter(c => !c.is_mandatory && (!c.platform || c.platform === plat))
                            .map(c => c.id)
                    );
                    this.campaignIds = this.campaignIds.filter(id => allowed.has(id));
                    this.enforceExclusiveGroups();
                    this.showExtendedPromos = false;
                });
                this.enforceExclusiveGroups();
            },
            backToStep1() {
                this.hasCalculated = false;
                this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep1, -1));
            },
            toggleDemoCampaign(id) {
                id = Number(id);
                if (this.campaignIds.includes(id)) {
                    this.campaignIds = this.campaignIds.filter(cid => cid !== id);
                    return;
                }
                const meta = this.campaignMeta.find(c => c.id === id);
                let next = [...this.campaignIds];
                if (meta && meta.exclusive_group) {
                    const siblings = this.campaignMeta
                        .filter(c => c.exclusive_group === meta.exclusive_group)
                        .map(c => c.id);
                    next = next.filter(cid => !siblings.includes(cid));
                }
                next.push(id);
                this.campaignIds = next;
            },
            get currentProduct() {
                return this.demoProducts.find(p => p.id === this.selectedDemoId) || this.demoProducts[0] || {
                    name: 'Ayam Geprek Sambal Matah',
                    offline_idr: 20000,
                    hpp_idr: 14000,
                };
            },
            async calculateDemo() {
                this.loading = true;
                try {
                    const p = this.currentProduct;
                    const allowed = new Set(
                        this.campaignMeta
                            .filter(c => !c.platform || c.platform === this.platformCode)
                            .map(c => c.id)
                    );
                    const selected = Array.from(new Set([...this.mandatoryIds, ...this.campaignIds.map(Number)]))
                        .filter(id => allowed.has(id));
                    const res = await fetch('{{ route('landing.demo') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            product_name: p.name,
                            hpp_idr: Math.max(0, parseInt(p.hpp_idr || 0, 10)),
                            offline_idr: Math.max(500, parseInt(p.offline_idr || 20000, 10)),
                            platform_code: this.platformCode,
                            campaign_ids: selected,
                        }),
                    });
                    const json = await res.json();
                    this.preview = json.blurred_preview || null;
                    this.loginUrl = json.login_url || '{{ route('login') }}';
                    this.hasCalculated = true;
                    this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep2, 1));
                } catch (e) {
                    this.loginUrl = '{{ route('login') }}';
                    this.hasCalculated = true;
                    this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep2, 1));
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
</x-layouts.public>
