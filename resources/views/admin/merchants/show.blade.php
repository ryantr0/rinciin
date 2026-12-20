@php
    $tabs = [
        'ringkasan' => 'Ringkasan 360°',
        'outlet' => 'Outlet & Menu ('.$stores->count().')',
        'aktivitas' => 'Aktivitas & Kas',
        'billing' => 'Langganan & Kuota',
        'crm' => 'CRM, Tag & WA ('.$merchant->customerNotes->count().')',
        'keamanan' => 'Keamanan & UU PDP',
    ];
    $tabUrl = fn (string $key): string => route('admin.merchants.show', ['user' => $merchant, 'tab' => $key]);
@endphp
<x-layouts.admin :title="'Customer 360° · '.$merchant->displayName()" activeTab="merchants" headerTitle="Customer 360° · {{ $merchant->displayName() }}" headerBadge="{{ strtoupper($merchant->plan_status->value) }}" :backUrl="route('admin.merchants.index')">
    <div class="space-y-5">
        {{-- Customer 360 Hero Profile Card --}}
        <div class="bg-white rounded-3xl border {{ $merchant->isBlocked() ? 'border-[#FECACA]' : 'border-[#E4E4E7]' }} p-5 sm:p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="flex items-start gap-4 min-w-0">
                    @if ($merchant->avatarUrl())
                        <img src="{{ $merchant->avatarUrl() }}" alt="{{ $merchant->displayName() }}" class="w-14 h-14 rounded-2xl object-cover border border-[#FED7AA] shrink-0">
                    @else
                        <span class="w-14 h-14 rounded-2xl bg-[#EA580C] text-white text-base font-medium flex items-center justify-center shrink-0">
                            {{ $merchant->initials() }}
                        </span>
                    @endif
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-normal text-[#18181B]">{{ $merchant->displayName() }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ $merchant->isProActive() ? 'bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C]' : ($merchant->plan_status->value === 'expired' ? 'bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]' : 'bg-[#F4F4F5] text-[#52525B]') }}">
                                {{ strtoupper($merchant->plan_status->value) }}
                                @if ($merchant->isProActive() && $merchant->pro_expires_at)
                                    · Aktif s/d {{ $merchant->pro_expires_at->format('d M Y') }}
                                @endif
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] border {{ $health['tone'] === 'success' ? 'bg-[#F0FDF4] border-[#BBF7D0] text-[#15803D]' : ($health['tone'] === 'warning' ? 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]' : 'bg-[#FEF2F2] border-[#FECACA] text-[#DC2626]') }}">
                                Health {{ $health['score'] }}/100 · {{ $health['label'] }}
                            </span>
                            @if ($merchant->is_partner)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">Mitra Rekanan</span>
                            @endif
                            @if ($merchant->isBlocked())
                                <span class="px-2.5 py-0.5 rounded-full bg-[#DC2626] text-white text-[11px]">AKUN DIBLOKIR</span>
                            @endif
                        </div>

                        <div class="text-xs text-[#71717A] flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>WA: <span class="text-[#18181B]">{{ $merchant->formattedWhatsapp() }}</span></span>
                            @if ($merchant->email_optional)
                                <span>Email: {{ $merchant->email_optional }}</span>
                            @endif
                            <span>Daftar: {{ $merchant->created_at?->format('d M Y H:i') }}</span>
                            <span>Login terakhir: {{ $merchant->last_login_at ? $merchant->last_login_at->diffForHumans() : 'Belum tercatat' }}</span>
                            @if ($merchant->acquisition_source)
                                <span>Sumber: {{ $merchant->acquisitionSourceLabel() }}</span>
                            @endif
                        </div>

                        @if ($merchant->tags->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach ($merchant->tags as $tag)
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[11px] text-[#52525B]">#{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Quick Action Strip --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('admin.merchants.impersonate', $merchant) }}">
                        @csrf
                        <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                            Masuk ke Dashboard User
                        </button>
                    </form>
                    <a href="{{ route('admin.merchants.action', [$merchant, 'extend']) }}" class="h-9 px-3 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs inline-flex items-center">
                        + Pro / Rekanan
                    </a>
                    <a href="{{ route('admin.merchants.action', [$merchant, 'reset-quota']) }}" class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[#18181B] text-xs inline-flex items-center">
                        Reset Kuota 0/{{ $quotaLimit }}
                    </a>
                    <a href="{{ route('admin.merchants.export-pdp', $merchant) }}" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] text-[#52525B] text-xs inline-flex items-center">
                        Export JSON PDP
                    </a>
                </div>
            </div>

            {{-- 6 Customer 360 Navigation Tabs --}}
            <div class="flex flex-wrap gap-2 pt-3 border-t border-[#E4E4E7]">
                @foreach ($tabs as $tKey => $tLabel)
                    <a href="{{ $tabUrl($tKey) }}"
                       class="px-3.5 py-2 rounded-full text-xs border transition {{ $activeTab === $tKey ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#FED7AA]' }}">
                        {{ $tLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- TAB 1: RINGKASAN 360 --}}
        @if ($activeTab === 'ringkasan')
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rinciin-orange-card rounded-3xl p-5 text-white space-y-1">
                    <div class="text-xs text-white/85">Omzet 30 Hari ({{ $stores->count() }} Outlet)</div>
                    <div class="text-2xl tabular-nums">@rupiah($ledger30d['omzet_masuk'] ?? 0)</div>
                    <div class="text-[11px] text-white/90">{{ number_format($ledger30d['total_porsi'] ?? 0) }} porsi terjual</div>
                </div>
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                    <div class="text-xs text-[#71717A]">Lifetime Value (LTV Dibayar)</div>
                    <div class="text-2xl tabular-nums text-[#18181B]">@rupiah($lifetimeStats['ltv_idr'])</div>
                    <div class="text-[11px] text-[#71717A]">{{ $lifetimeStats['paid_count'] }} invoice lunas</div>
                </div>
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                    <div class="text-xs text-[#71717A]">Total Hitung &amp; Transaksi</div>
                    <div class="text-2xl tabular-nums text-[#18181B]">{{ number_format($lifetimeStats['calc_count']) }} <span class="text-xs text-[#71717A]">hitung</span></div>
                    <div class="text-[11px] text-[#71717A]">{{ number_format($lifetimeStats['sale_qty']) }} porsi · {{ $lifetimeStats['cash_entries'] }} arus kas</div>
                </div>
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                    <div class="text-xs text-[#71717A]">Menu Terdeteksi Boncos</div>
                    <div class="text-2xl tabular-nums {{ $boncosProducts->isNotEmpty() ? 'text-[#DC2626]' : 'text-[#15803D]' }}">{{ $boncosProducts->count() }} menu</div>
                    <div class="text-[11px] text-[#71717A]">Total {{ $stores->sum(fn ($s) => $s->products->count()) }} menu tersimpan</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- 5 Pilar Health Score & Channel Penjualan --}}
                <div class="lg:col-span-6 space-y-5">
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-normal text-[#18181B]">Rincian Health Score ({{ $health['score'] }}/100)</h3>
                            <span class="text-xs text-[#71717A]">{{ $health['label'] }}</span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($health['pillars'] as $pillar)
                                <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between text-xs">
                                    <span class="text-[#18181B]">{{ $pillar['label'] }}</span>
                                    <span class="{{ $pillar['ok'] ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                                        {{ $pillar['ok'] ? 'Terpenuhi (+'.$pillar['pts'].')' : 'Belum (0)' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                        <h3 class="text-base font-normal text-[#18181B]">Distribusi Penjualan per Channel</h3>
                        @forelse ($channelBreakdown as $ch)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between text-xs">
                                <span class="uppercase text-[#18181B]">{{ $ch->platform_code }}</span>
                                <span class="tabular-nums text-[#52525B]">{{ number_format($ch->total_qty) }} porsi · @rupiah($ch->total_omzet)</span>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada pencatatan penjualan di outlet manapun.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Konsumsi Kuota Gratis & Alarm Boncos --}}
                <div class="lg:col-span-6 space-y-5">
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                        <h3 class="text-base font-normal text-[#18181B]">Pemakaian Kuota Gratis per Fitur</h3>
                        @foreach ([
                            'Hitung Cepat' => $merchant->free_calc_used,
                            'Rincian HPP' => $merchant->free_hpp_used,
                            'Penjualan' => $merchant->free_sales_used,
                            'Arus Kas' => $merchant->free_cashflow_used,
                        ] as $fLabel => $fUsed)
                            @php $pct = $quotaLimit > 0 ? min(100, (int) round(($fUsed / $quotaLimit) * 100)) : 100; @endphp
                            <div class="space-y-1">
                                <div class="flex justify-between text-xs">
                                    <span class="text-[#52525B]">{{ $fLabel }}</span>
                                    <span class="tabular-nums text-[#18181B]">{{ $fUsed }}/{{ $quotaLimit }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] overflow-hidden">
                                    <div class="h-full rounded-full {{ $fUsed >= $quotaLimit ? 'bg-[#DC2626]' : 'bg-[#EA580C]' }}" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($boncosProducts->isNotEmpty())
                        <div class="bg-[#FEF2F2] rounded-3xl border border-[#FECACA] p-5 space-y-3">
                            <h3 class="text-base font-normal text-[#DC2626]">Menu Boncos Perlu Perhatian ({{ $boncosProducts->count() }})</h3>
                            <div class="space-y-2">
                                @foreach ($boncosProducts as $bp)
                                    <div class="p-3 rounded-2xl bg-white border border-[#FECACA] flex items-center justify-between text-xs">
                                        <div>
                                            <div class="text-[#18181B]">{{ $bp->name }}</div>
                                            <div class="text-[#DC2626]">HPP @rupiah($bp->cached_hpp_idr) vs Offline @rupiah($bp->offline_price_idr)</div>
                                        </div>
                                        <span class="text-[#71717A]">Outlet #{{ $bp->business_profile_id }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        {{-- TAB 2: OUTLET & MENU --}}
        @elseif ($activeTab === 'outlet')
            <div class="space-y-4">
                @forelse ($stores as $store)
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E4E4E7]">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($store->photoUrl())
                                    <img src="{{ $store->photoUrl() }}" alt="{{ $store->business_name_optional }}" class="w-11 h-11 rounded-2xl object-cover border border-[#FED7AA] shrink-0">
                                @else
                                    <span class="w-11 h-11 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs flex items-center justify-center shrink-0">{{ $store->initials() }}</span>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-base font-normal text-[#18181B]">{{ $store->business_name_optional ?: 'Outlet Tanpa Nama' }}</h3>
                                        @if ($store->is_default)
                                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">Utama</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#71717A]">
                                        {{ collect([$store->category_optional, $store->city_optional, $store->phone_optional])->filter()->implode(' · ') ?: 'Detail kategori/kota belum diisi' }}
                                    </div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#52525B]">
                                {{ $store->products->count() }} Menu · {{ $store->priceCalculations->count() }} Hitungan Tersimpan
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @forelse ($store->products as $prod)
                                <div class="p-3.5 rounded-2xl border {{ $prod->is_boncos ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} space-y-1.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-sm text-[#18181B]">{{ $prod->name }}</span>
                                        @if ($prod->is_boncos)
                                            <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px]">Boncos</span>
                                        @elseif ($prod->is_sample)
                                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] text-[#71717A]">Sampel</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#71717A] tabular-nums">
                                        Offline @rupiah($prod->offline_price_idr) · Modal HPP @rupiah($prod->cached_hpp_idr)
                                    </div>
                                    <div class="text-[11px] text-[#71717A]">
                                        {{ $prod->hppItems->count() }} rincian bahan/kemasan · Kategori: {{ $prod->category ?: '-' }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-xs text-[#71717A] col-span-full">Outlet ini belum memiliki menu.</div>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada outlet" description="Akun ini belum membuat profil usaha." />
                @endforelse
            </div>

        {{-- TAB 3: AKTIVITAS & KAS --}}
        @elseif ($activeTab === 'aktivitas')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h3 class="text-base font-normal text-[#18181B]">Simulasi Hitung Cepat Terbaru ({{ $recentCalculations->count() }})</h3>
                    <div class="space-y-2">
                        @forelse ($recentCalculations as $calc)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="text-[#18181B] truncate">{{ $calc->platform?->name ?? $calc->platform_id }} · {{ $calc->businessProfile?->business_name_optional }}</div>
                                    <div class="text-[#71717A]">HPP @rupiah($calc->hpp_snapshot_idr) → Offline @rupiah($calc->offline_price_snapshot_idr)</div>
                                </div>
                                <div class="text-right shrink-0 tabular-nums">
                                    <div class="text-[#C2410C]">Jual @rupiah($calc->recommended_price_idr)</div>
                                    <div class="{{ $calc->net_profit_idr < 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">Untung @rupiah($calc->net_profit_idr)</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada riwayat kalkulasi.</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h3 class="text-base font-normal text-[#18181B]">Penjualan Harian Terbaru ({{ $recentSales->count() }})</h3>
                    <div class="space-y-2">
                        @forelse ($recentSales as $sale)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="text-[#18181B] truncate">
                                        {{ $sale->order_number ? '#'.$sale->order_number.' · ' : '' }}{{ $sale->product_name_snapshot }}
                                    </div>
                                    <div class="text-[#71717A]">
                                        {{ $sale->sale_date?->format('d M Y') }} · {{ strtoupper($sale->platform_code) }} · {{ $sale->businessProfile?->business_name_optional }}
                                    </div>
                                </div>
                                <div class="text-right shrink-0 tabular-nums">
                                    <div class="text-[#18181B]">{{ $sale->qty }} porsi</div>
                                    <div class="text-[#15803D]">@rupiah($sale->total_omzet_idr)</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada catatan penjualan.</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h3 class="text-base font-normal text-[#18181B]">Refund / Batal Order ({{ $recentRefunds->count() }})</h3>
                    <div class="space-y-2">
                        @forelse ($recentRefunds as $ref)
                            <div class="p-3 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="text-[#18181B]">{{ $ref->product?->name ?? 'Menu' }} ({{ $ref->qty }} porsi)</div>
                                    <div class="text-[#991B1B]">{{ $ref->sale_date?->format('d M Y') }} · {{ $ref->item_note ?: 'Tanpa keterangan' }}</div>
                                </div>
                                <div class="text-[#DC2626] tabular-nums">-@rupiah($ref->manual_refund_idr ?? 0)</div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Tidak ada catatan refund.</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h3 class="text-base font-normal text-[#18181B]">Mutasi Arus Kas Terbaru ({{ $recentCashEntries->count() }})</h3>
                    <div class="space-y-2">
                        @forelse ($recentCashEntries as $ce)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="text-[#18181B] truncate">{{ $ce->description }} ({{ $ce->formattedQty() }} {{ $ce->unit_name }})</div>
                                    <div class="text-[#71717A]">{{ $ce->cash_date?->format('d M Y') }} · {{ $ce->businessProfile?->business_name_optional }}</div>
                                </div>
                                <div class="{{ $ce->entry_type === \App\Enums\CashflowEntryType::Masuk ? 'text-[#15803D]' : 'text-[#DC2626]' }} tabular-nums shrink-0">
                                    {{ $ce->entry_type === \App\Enums\CashflowEntryType::Masuk ? '+' : '-' }}@rupiah($ce->amount_idr)
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada mutasi arus kas.</div>
                        @endforelse
                    </div>
                </div>
            </div>

        {{-- TAB 4: BILLING & KUOTA --}}
        @elseif ($activeTab === 'billing')
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-normal text-[#18181B]">Riwayat Tagihan Langganan ({{ $merchant->subscriptions->count() }})</h3>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.merchants.action', [$merchant, 'extend']) }}" class="h-9 px-3.5 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center">+ Perpanjang / Mitra</a>
                        <a href="{{ route('admin.merchants.action', [$merchant, 'reset-quota']) }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs inline-flex items-center">Reset Kuota</a>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse ($merchant->subscriptions->sortByDesc('id') as $sub)
                        <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.billing.show', $sub) }}" class="text-sm text-[#18181B] hover:text-[#EA580C]">{{ $sub->invoice_code }}</a>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $sub->status->value === 'paid' ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : ($sub->status->value === 'pending' ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-white text-[#71717A] border border-[#E4E4E7]') }}">
                                        {{ strtoupper($sub->status->value) }}
                                    </span>
                                    @if ($sub->promoCode)
                                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-[10px]">Promo: {{ $sub->promoCode->code }}</span>
                                    @endif
                                </div>
                                <div class="text-[#71717A]">
                                    {{ strtoupper($sub->gateway_provider) }} · {{ $sub->channelLabel() }} · {{ $sub->planDisplayLabel() }} · Dibuat {{ $sub->created_at?->format('d M Y H:i') }}
                                    @if ($sub->paid_at)
                                        · Lunas {{ $sub->paid_at->format('d M Y H:i') }}
                                    @endif
                                    @if ($sub->verifiedByAdmin)
                                        · Verifikasi oleh {{ $sub->verifiedByAdmin->name }}
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm tabular-nums text-[#18181B]">@rupiah($sub->amount_idr)</span>
                                <a href="{{ route('admin.billing.show', $sub) }}" class="h-8 px-3 rounded-xl bg-white border border-[#E4E4E7] inline-flex items-center">Detail</a>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Merchant ini belum pernah membuat invoice pembayaran.</div>
                    @endforelse
                </div>
            </div>

        {{-- TAB 5: CRM, TAGS & PERSONAL WA --}}
        @elseif ($activeTab === 'crm')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-5 space-y-5">
                    {{-- Tag Manager --}}
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                        <h3 class="text-base font-normal text-[#18181B]">Tag Segmentasi Customer</h3>

                        <div class="flex flex-wrap gap-2">
                            @forelse ($merchant->tags as $tag)
                                <form method="POST" action="{{ route('admin.merchants.tags.detach', [$merchant, $tag]) }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs text-[#C2410C]">
                                    @csrf @method('DELETE')
                                    <span>#{{ $tag->name }}</span>
                                    <button type="submit" aria-label="Lepas tag {{ $tag->name }}" class="text-[#DC2626] hover:underline cursor-pointer">×</button>
                                </form>
                            @empty
                                <span class="text-xs text-[#71717A]">Belum ada tag terpasang pada akun ini.</span>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('admin.merchants.tags.attach', $merchant) }}" class="flex gap-2 items-end">
                            @csrf
                            <div class="flex-1 space-y-1">
                                <label for="attach_tag_id" class="block text-xs text-[#52525B]">Tempel Tag Tersedia</label>
                                <select id="attach_tag_id" name="tag_id" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                                    @foreach ($allTags as $tagOpt)
                                        <option value="{{ $tagOpt->id }}">#{{ $tagOpt->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer shrink-0">Tempel</button>
                        </form>

                        <form method="POST" action="{{ route('admin.merchants.tags.store', $merchant) }}" class="pt-3 border-t border-[#E4E4E7] grid grid-cols-12 gap-2 items-end">
                            @csrf
                            <div class="col-span-6 space-y-1">
                                <label for="new_tag_name" class="block text-xs text-[#52525B]">Buat Tag Baru</label>
                                <input id="new_tag_name" type="text" name="name" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                            </div>
                            <div class="col-span-3 space-y-1">
                                <label for="new_tag_color" class="block text-xs text-[#52525B]">Warna</label>
                                <select id="new_tag_color" name="color_hex" class="w-full h-10 px-2 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                                    <option value="#EA580C">Oranye</option>
                                    <option value="#15803D">Hijau</option>
                                    <option value="#DC2626">Merah</option>
                                    <option value="#0284C7">Biru</option>
                                    <option value="#D97706">Kuning</option>
                                    <option value="#52525B">Abu</option>
                                </select>
                            </div>
                            <button type="submit" class="col-span-3 h-10 rounded-xl bg-[#18181B] text-white text-xs cursor-pointer">Buat</button>
                        </form>
                    </div>

                    {{-- Kirim Pesan WA Personal --}}
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                        <h3 class="text-base font-normal text-[#18181B]">Kirim WhatsApp Personal ke Merchant</h3>
                        <form method="POST" action="{{ route('admin.merchants.wa.send', $merchant) }}" class="space-y-3">
                            @csrf
                            <div class="space-y-1">
                                <label for="personal_wa_msg" class="block text-xs text-[#52525B]">Isi Pesan ke {{ $merchant->formattedWhatsapp() }}</label>
                                <textarea id="personal_wa_msg" name="message" rows="4" required class="w-full p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm"></textarea>
                            </div>
                            <button type="submit" class="w-full h-10 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs cursor-pointer">
                                Kirim via Gateway VexaHost
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-5">
                    {{-- Catatan Internal Tim Admin --}}
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                        <h3 class="text-base font-normal text-[#18181B]">Catatan CRM Internal Tim Admin</h3>

                        <form method="POST" action="{{ route('admin.merchants.notes.store', $merchant) }}" class="space-y-3">
                            @csrf
                            <div class="space-y-1">
                                <label for="crm_note_body" class="block text-xs text-[#52525B]">Tulis Catatan Follow-up / Profil Usaha / Keluhan</label>
                                <textarea id="crm_note_body" name="note" rows="3" required class="w-full p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm"></textarea>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-2 text-xs text-[#52525B] cursor-pointer">
                                    <input type="checkbox" name="is_pinned" value="1" class="rounded text-[#EA580C]">
                                    <span>Sematkan catatan di atas (Pin)</span>
                                </label>
                                <button type="submit" class="h-9 px-4 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Simpan Catatan</button>
                            </div>
                        </form>

                        <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                            @forelse ($merchant->customerNotes as $note)
                                <div class="p-3.5 rounded-2xl border {{ $note->is_pinned ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} space-y-2">
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-[#71717A]">
                                        <span>{{ $note->admin?->name ?? 'Admin' }} · {{ $note->created_at?->diffForHumans() }} {{ $note->is_pinned ? '· DISÉMATKAN' : '' }}</span>
                                        <div class="flex items-center gap-2">
                                            <form method="POST" action="{{ route('admin.merchants.notes.pin', [$merchant, $note]) }}">
                                                @csrf
                                                <button type="submit" class="text-[#C2410C] hover:underline cursor-pointer">{{ $note->is_pinned ? 'Lepas Pin' : 'Pin' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.merchants.notes.destroy', [$merchant, $note]) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-[#DC2626] hover:underline cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="text-xs text-[#18181B] whitespace-pre-line">{{ $note->note }}</div>
                                </div>
                            @empty
                                <div class="text-xs text-[#71717A]">Belum ada catatan internal untuk merchant ini.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Riwayat Pesan WA ke Akun Ini --}}
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                        <h3 class="text-base font-normal text-[#18181B]">Log Pesan WhatsApp ke Akun Ini ({{ $merchant->whatsappMessageLogs->count() }})</h3>
                        <div class="space-y-2">
                            @forelse ($merchant->whatsappMessageLogs->sortByDesc('id')->take(15) as $wlog)
                                <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs space-y-1">
                                    <div class="flex items-center justify-between text-[11px] text-[#71717A]">
                                        <span>{{ strtoupper($wlog->message_type) }} · {{ $wlog->created_at?->format('d M Y H:i') }}</span>
                                        <span class="{{ $wlog->status === 'sent' ? 'text-[#15803D]' : 'text-[#DC2626]' }}">{{ strtoupper($wlog->status) }}</span>
                                    </div>
                                    <div class="text-[#18181B]">{{ $wlog->message_preview }}</div>
                                </div>
                            @empty
                                <div class="text-xs text-[#71717A]">Belum ada log pengiriman pesan WhatsApp ke merchant ini.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

        {{-- TAB 6: KEAMANAN & UU PDP --}}
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-6 space-y-5">
                    @if ($tempPasswordFlash)
                        <div class="rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-5 space-y-2">
                            <div class="text-xs text-[#C2410C]">Password Sementara 1x Tampil:</div>
                            <div class="text-lg font-mono text-[#18181B] select-all">{{ $tempPasswordFlash }}</div>
                            <div class="text-[11px] text-[#71717A]">Berikan sandi ini ke merchant dan minta mereka menggantinya di menu Profil setelah masuk.</div>
                        </div>
                    @endif

                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                        <h3 class="text-base font-normal text-[#18181B]">Kontrol Keamanan &amp; Penangguhan Akun</h3>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                                <span class="text-[#71717A]">Mode Login Saat Ini</span>
                                <span class="text-[#18181B] uppercase">{{ $merchant->security_mode ?: 'none' }}</span>
                            </div>
                            <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                                <span class="text-[#71717A]">Status Akses Akun</span>
                                <span class="{{ $merchant->isBlocked() ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                                    {{ $merchant->isBlocked() ? 'DIBLOKIR ('.$merchant->blocked_reason.')' : 'Normal / Aktif' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.merchants.action', [$merchant, 'reset-keamanan']) }}" class="h-10 px-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs inline-flex items-center">
                                Reset PIN / Sandi / OTP
                            </a>
                            <a href="{{ route('admin.merchants.action', [$merchant, 'blokir']) }}" class="h-10 px-4 rounded-xl {{ $merchant->isBlocked() ? 'bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]' : 'bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]' }} text-xs inline-flex items-center">
                                {{ $merchant->isBlocked() ? 'Buka Blokir Akun' : 'Tangguhkan / Blokir Akun' }}
                            </a>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl border border-[#FECACA] p-5 space-y-3">
                        <h3 class="text-base font-normal text-[#DC2626]">Kepatuhan UU PDP No. 27/2022</h3>
                        <p class="text-xs text-[#71717A]">Unduh seluruh arsip data akun (Portabilitas JSON) atau lakukan penghapusan/anonimisasi permanen (Khusus Superadmin).</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.merchants.export-pdp', $merchant) }}" class="h-10 px-4 rounded-xl bg-white border border-[#E4E4E7] text-xs text-[#18181B] inline-flex items-center">
                                Export Portabilitas JSON
                            </a>
                            @if (auth('admin')->user()?->isSuperadmin())
                                <a href="{{ route('admin.merchants.action', [$merchant, 'hapus-pdp']) }}" class="h-10 px-4 rounded-xl bg-[#DC2626] text-white text-xs inline-flex items-center">
                                    Hapus Permanen UU PDP
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h3 class="text-base font-normal text-[#18181B]">Jejak Audit Admin pada Akun Ini ({{ $auditTrail->count() }})</h3>
                    <div class="space-y-2">
                        @forelse ($auditTrail as $log)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs space-y-1">
                                <div class="flex items-center justify-between text-[11px] text-[#71717A]">
                                    <span class="text-[#C2410C]">{{ $log->action_code }}</span>
                                    <span>{{ $log->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <div class="text-[#18181B]">{{ $log->reason_note ?: '-' }}</div>
                                <div class="text-[11px] text-[#71717A]">Oleh: {{ $log->admin?->name ?? 'Sistem' }} · IP {{ $log->ip_address }}</div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada riwayat tindakan admin pada akun ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
