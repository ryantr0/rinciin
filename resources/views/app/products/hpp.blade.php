@php
    $unitOptions = [
        'ml' => 'ml',
        'liter' => 'liter',
        'gr' => 'gr',
        'ons' => 'ons',
        'kg' => 'kg',
        'mg' => 'mg',
        'pcs' => 'pcs',
        'buah' => 'buah',
        'butir' => 'butir',
        'potong' => 'potong',
        'slice' => 'slice',
        'lembar' => 'lembar',
        'ekor' => 'ekor',
        'siung' => 'siung',
        'ikat' => 'ikat',
        'batang' => 'batang',
        'sdm' => 'sdm',
        'sdt' => 'sdt',
        'cup' => 'cup',
        'gelas' => 'gelas',
        'mangkok' => 'mangkok',
        'botol' => 'botol',
        'bungkus' => 'bungkus',
        'sachet' => 'sachet',
        'pack' => 'pack',
        'box' => 'box',
        'dus' => 'dus',
        'porsi' => 'porsi',
        'roll' => 'roll',
        '' => '-',
    ];

    $savedItems = $product->hppItems->map(fn ($i) => [
        'group_type' => $i->group_type->value,
        'item_name' => $i->item_name,
        'qty_amount' => $i->qty_amount !== null ? (string) ((float) $i->qty_amount) : '',
        'unit_name' => $i->unit_name ?? '',
        'cost_idr' => (int) $i->cost_idr,
    ])->values()->all();

    $bahanSeed = array_values(array_filter($savedItems, fn ($i) => $i['group_type'] === 'bahan_baku'));
    while (count($bahanSeed) < 3) {
        $bahanSeed[] = ['group_type' => 'bahan_baku', 'item_name' => '', 'qty_amount' => '', 'unit_name' => 'ml', 'cost_idr' => 0];
    }

    $kemasanSeed = array_values(array_filter($savedItems, fn ($i) => $i['group_type'] === 'kemasan'));
    while (count($kemasanSeed) < 3) {
        $kemasanSeed[] = ['group_type' => 'kemasan', 'item_name' => '', 'qty_amount' => '', 'unit_name' => 'pcs', 'cost_idr' => 0];
    }

    $initialItems = array_merge($bahanSeed, $kemasanSeed);
    $storeName = $product->businessProfile?->business_name_optional;
    $hppBadge = $storeName
        ? ($storeName.' · Offline Rp '.number_format($product->offline_price_idr, 0, ',', '.'))
        : ('Offline Rp '.number_format($product->offline_price_idr, 0, ',', '.'));
@endphp
<x-layouts.app title="Rincian HPP Lengkap" activeMenu="products" headerTitle="Rincian HPP Lengkap" :backUrl="$backUrl ?? route('app.products.show', $product)" :headerBadge="$hppBadge">
    <div x-data="{
            items: @js($initialItems),
            offlinePrice: {{ (int) $product->offline_price_idr }},
            showImport: false,
            importMode: 'auto',
            notesText: '',
            importStatus: '',
            showBulkCalc: false,
            bulk: { name: '', group: 'bahan_baku', totalCost: 0, totalQty: '', unit: 'kg', portions: 25 },
            addItem(group) {
                this.items.push({
                    group_type: group,
                    item_name: '',
                    qty_amount: '',
                    unit_name: group === 'kemasan' ? 'pcs' : 'ml',
                    cost_idr: 0
                });
            },
            removeItem(idx) {
                this.items.splice(idx, 1);
            },
            totalByGroup(group) {
                return this.items
                    .filter(i => i.group_type === group && (String(i.item_name || '').trim() !== '' || parseInt(i.cost_idr || 0, 10) > 0))
                    .reduce((acc, i) => acc + parseInt(i.cost_idr || 0, 10), 0);
            },
            get totalHpp() {
                return this.totalByGroup('bahan_baku') + this.totalByGroup('kemasan');
            },
            get offlineProfit() {
                return this.offlinePrice - this.totalHpp;
            },
            fmt(n) {
                return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID');
            },
            normalizeUnit(raw) {
                const u = String(raw || '').toLowerCase().trim();
                const map = {
                    gram: 'gr', g: 'gr', gr: 'gr',
                    kilogram: 'kg', kg: 'kg',
                    milligram: 'mg', mg: 'mg',
                    milliliter: 'ml', ml: 'ml', cc: 'ml',
                    l: 'liter', ltr: 'liter', liter: 'liter',
                    ons: 'ons',
                    pc: 'pcs', pcs: 'pcs', buah: 'buah', bh: 'buah',
                    butir: 'butir', btr: 'butir', potong: 'potong', ptg: 'potong',
                    slice: 'slice', lembar: 'lembar', lbr: 'lembar',
                    ekor: 'ekor', siung: 'siung', ikat: 'ikat', batang: 'batang', btg: 'batang',
                    sdm: 'sdm', sdt: 'sdt', cup: 'cup', gelas: 'gelas',
                    mangkok: 'mangkok', mangkuk: 'mangkok',
                    botol: 'botol', btl: 'botol',
                    bungkus: 'bungkus', bks: 'bungkus', bngks: 'bungkus',
                    sachet: 'sachet', sach: 'sachet', pack: 'pack', pak: 'pack',
                    box: 'box', dus: 'dus', porsi: 'porsi', roll: 'roll'
                };
                return map[u] || '';
            },
            guessGroup(text) {
                if (this.importMode === 'bahan_baku' || this.importMode === 'kemasan') {
                    return this.importMode;
                }
                const lower = text.toLowerCase();
                const packagingWords = ['box', 'plastik', 'sumpit', 'cup', 'gelas', 'sendok', 'garpu', 'sedotan', 'kardus', 'dus', 'paper', 'bowl', 'sterofoam', 'styrofoam', 'thinwall', 'kantong', 'kresek', 'tutup', 'lid', 'wrap', 'stiker', 'label', 'kemasan', 'bungkus', 'mika'];
                return packagingWords.some(w => new RegExp('\\b' + w + '\\b', 'i').test(lower)) ? 'kemasan' : 'bahan_baku';
            },
            parseMoney(token) {
                const digits = String(token || '').replace(/[^\d]/g, '');
                return digits ? parseInt(digits, 10) : 0;
            },
            parseNotes() {
                const lines = String(this.notesText || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
                if (lines.length === 0) {
                    this.importStatus = 'Tempel daftar bahan dari Notes atau WhatsApp dulu.';
                    return;
                }
                const unitPattern = '(?:kg|gr|gram|g|ml|liter|ltr|l|ons|mg|pcs|pc|buah|bh|butir|btr|potong|ptg|slice|lembar|lbr|ekor|siung|ikat|batang|btg|sdm|sdt|cup|gelas|mangkok|mangkuk|botol|btl|bungkus|bks|sachet|pack|pak|box|dus|porsi|roll)';
                const parsed = [];

                for (const rawLine of lines) {
                    let line = rawLine.replace(/^[\-\–\—\•\*\d\.\)\s]+/, '').trim();
                    if (!line) continue;

                    let cost = 0;
                    const rpMatch = line.match(/rp\.?\s*([\d.,]+)/i);
                    if (rpMatch) {
                        cost = this.parseMoney(rpMatch[1]);
                        line = (line.slice(0, rpMatch.index) + ' ' + line.slice(rpMatch.index + rpMatch[0].length)).trim();
                    } else {
                        const tailPriceMatch = line.match(/\s([\d]{3,}(?:[.,]\d{3})*)$/);
                        if (tailPriceMatch) {
                            cost = this.parseMoney(tailPriceMatch[1]);
                            line = line.slice(0, tailPriceMatch.index).trim();
                        }
                    }

                    let qtyAmount = '';
                    let unitName = '';
                    const qtyRe = new RegExp('(\\d+(?:[.,]\\d+)?)\\s*(' + unitPattern + ')\\b(?![^(]*\\))', 'i');
                    const qtyMatch = line.match(qtyRe);
                    if (qtyMatch) {
                        qtyAmount = qtyMatch[1].replace(',', '.');
                        unitName = this.normalizeUnit(qtyMatch[2]);
                        line = (line.slice(0, qtyMatch.index) + ' ' + line.slice(qtyMatch.index + qtyMatch[0].length)).trim();
                    }

                    const cleanName = line.replace(/\s{2,}/g, ' ').replace(/^[\s\-:]+|[\s\-:]+$/g, '').trim();
                    if (!cleanName) continue;

                    parsed.push({
                        group_type: this.guessGroup(rawLine),
                        item_name: cleanName,
                        qty_amount: qtyAmount,
                        unit_name: unitName,
                        cost_idr: cost
                    });
                }

                if (parsed.length === 0) {
                    this.importStatus = 'Tidak ada baris bahan yang terbaca. Contoh: Minyak ayam 15 ml Rp 600';
                    return;
                }

                this.items = this.items.filter(i => String(i.item_name || '').trim() !== '' || parseInt(i.cost_idr || 0, 10) > 0);
                this.items.push(...parsed);
                this.importStatus = parsed.length + ' baris berhasil dimasukkan ke daftar.';
                this.notesText = '';
            },
            get bulkCostPerPortion() {
                const p = parseFloat(this.bulk.portions || 0);
                const c = parseFloat(this.bulk.totalCost || 0);
                if (p <= 0 || c <= 0) return 0;
                return Math.round(c / p);
            },
            get bulkQtyPerPortion() {
                const p = parseFloat(this.bulk.portions || 0);
                const q = parseFloat(String(this.bulk.totalQty || '').replace(',', '.'));
                if (p <= 0 || isNaN(q) || q <= 0) return { qty: '', unit: '' };
                if (this.bulk.unit === 'kg') {
                    return { qty: String(Math.round((q * 1000 / p) * 100) / 100), unit: 'gr' };
                }
                if (this.bulk.unit === 'liter') {
                    return { qty: String(Math.round((q * 1000 / p) * 100) / 100), unit: 'ml' };
                }
                return { qty: String(Math.round((q / p) * 100) / 100), unit: this.bulk.unit };
            },
            applyBulkToItems() {
                const name = String(this.bulk.name || '').trim();
                const cost = this.bulkCostPerPortion;
                if (!name || cost <= 0) return;
                const portion = this.bulkQtyPerPortion;
                const targetIdx = this.items.findIndex(i => i.group_type === this.bulk.group && String(i.item_name || '').trim() === '' && parseInt(i.cost_idr || 0, 10) === 0);
                const newRow = {
                    group_type: this.bulk.group,
                    item_name: name,
                    qty_amount: portion.qty,
                    unit_name: portion.unit,
                    cost_idr: cost
                };
                if (targetIdx >= 0) {
                    this.items.splice(targetIdx, 1, newRow);
                } else {
                    this.items.push(newRow);
                }
                this.bulk.name = '';
                this.bulk.totalCost = 0;
                this.bulk.totalQty = '';
            }
         }"
         class="space-y-5">

        @if (($isHppLockedByPlan ?? false) || ($isStoreLocked ?? false))
            <div class="rounded-3xl bg-[#FFF7ED] border border-[#EA580C] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-sm text-[#C2410C]">
                        {{ ($isStoreLocked ?? false) ? 'Cabang Ini Sedang Terkunci Sementara' : 'Rincian HPP Lengkap Tersedia di Paket Pro+ & Pro Max' }}
                    </div>
                    <p class="text-xs text-[#52525B]">
                        Data HPP lama Anda tetap aman tersimpan dan bisa dilihat kembali. Upgrade paket untuk lanjut mengedit rincian bahan per porsi &amp; kemasan.
                        @if (! empty($proPlusOffer))
                            Cukup bayar selisih @rupiah($proPlusOffer['payable_idr']) untuk naik ke {{ $proPlusOffer['target_label'] }}.
                        @endif
                    </p>
                </div>
                <a href="{{ route('app.billing.paywall', ['reason' => ($isStoreLocked ?? false) ? 'store_locked' : 'plan_upgrade', 'feature' => 'hpp', 'tier' => 'pro_plus']) }}"
                   class="shrink-0 h-11 px-5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs sm:text-sm font-normal inline-flex items-center justify-center transition">
                    {{ ! empty($proPlusOffer) ? 'Naik ke Pro+ (Rp '.number_format((int) $proPlusOffer['payable_idr'], 0, ',', '.').')' : 'Upgrade ke Pro+' }}
                </a>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="w-full sm:w-auto grid grid-cols-2 sm:flex sm:items-center gap-2">
                <button type="button"
                        @click="showImport = !showImport; if (showImport) showBulkCalc = false"
                        :class="showImport ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#18181B] border-[#FED7AA] hover:border-[#EA580C]'"
                        class="w-full sm:w-auto h-10 px-3 sm:px-3.5 rounded-xl border text-xs font-normal inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span>Tempel dari Catatan</span>
                </button>
                <button type="button"
                        @click="showBulkCalc = !showBulkCalc; if (showBulkCalc) showImport = false"
                        :class="showBulkCalc ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#18181B] border-[#FED7AA] hover:border-[#EA580C]'"
                        class="w-full sm:w-auto h-10 px-3 sm:px-3.5 rounded-xl border text-xs font-normal inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Hitung Beli Borongan</span>
                </button>
            </div>

            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-normal text-[#18181B]">
                @if ($product->photoUrl())
                    <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-8 h-8 rounded-lg object-cover border border-[#E4E4E7]">
                @endif
                <span>Menu Aktif: {{ $product->name }} (Harga Offline @rupiah($product->offline_price_idr))</span>
            </div>
        </div>

        {{-- Panel Inline: Tempel dari Catatan (Notes/WA) --}}
        <div x-show="showImport" x-cloak class="bg-white rounded-3xl border border-[#FED7AA] p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm text-[#18181B]">Tempel Catatan Bahan dari HP / WhatsApp</div>
                <div class="flex items-center gap-1.5 text-xs">
                    <span class="text-[#71717A]">Masukkan ke:</span>
                    <select x-model="importMode" class="h-8 px-2.5 rounded-lg border border-[#E4E4E7] bg-white text-xs text-[#18181B] outline-none">
                        <option value="auto">Otomatis (Bahan / Kemasan)</option>
                        <option value="bahan_baku">Semua ke Bahan per Porsi</option>
                        <option value="kemasan">Semua ke Kemasan</option>
                    </select>
                </div>
            </div>
            <textarea x-model="notesText" rows="5"
                      class="w-full p-3 rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs sm:text-sm font-normal outline-none focus:border-[#EA580C]"></textarea>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span x-text="importStatus" class="text-xs text-[#C2410C]"></span>
                <button type="button" @click="parseNotes()" class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer">
                    + Masukkan ke Rincian HPP
                </button>
            </div>
        </div>

        {{-- Panel Inline: Hitung Beli Borongan ke Modal per Porsi --}}
        <div x-show="showBulkCalc" x-cloak class="bg-white rounded-3xl border border-[#FED7AA] p-4 sm:p-5 space-y-3">
            <div class="text-sm text-[#18181B]">Hitung Modal per Porsi dari Belanja Borongan</div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-3">
                    <label class="block text-[11px] text-[#71717A] mb-1">Nama Bahan / Kemasan</label>
                    <input type="text" x-model="bulk.name" class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs sm:text-sm outline-none focus:border-[#EA580C]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] text-[#71717A] mb-1">Total Harga Beli (Rp)</label>
                    <input type="number" x-model.number="bulk.totalCost" min="0" class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs sm:text-sm tabular-nums outline-none focus:border-[#EA580C]">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-[11px] text-[#71717A] mb-1">Isi Total &amp; Satuan (Opsional)</label>
                    <div class="flex items-center gap-1.5">
                        <input type="number" step="any" min="0" x-model="bulk.totalQty" class="w-20 h-10 px-2.5 rounded-xl border border-[#E4E4E7] text-xs sm:text-sm tabular-nums outline-none focus:border-[#EA580C]">
                        <select x-model="bulk.unit" class="flex-1 h-10 px-2 rounded-xl border border-[#E4E4E7] bg-white text-xs outline-none focus:border-[#EA580C]">
                            <option value="kg">kg</option>
                            <option value="gr">gr</option>
                            <option value="liter">liter</option>
                            <option value="ml">ml</option>
                            <option value="pcs">pcs</option>
                            <option value="pack">pack</option>
                            <option value="bungkus">bungkus</option>
                        </select>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] text-[#71717A] mb-1">Jadi Berapa Porsi</label>
                    <input type="number" min="1" x-model.number="bulk.portions" class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs sm:text-sm tabular-nums outline-none focus:border-[#EA580C]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] text-[#71717A] mb-1">Kelompok</label>
                    <select x-model="bulk.group" class="w-full h-10 px-2.5 rounded-xl border border-[#E4E4E7] bg-white text-xs outline-none focus:border-[#EA580C]">
                        <option value="bahan_baku">Bahan</option>
                        <option value="kemasan">Kemasan</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="text-xs text-[#C2410C]">
                    Hasil per porsi: <span class="tabular-nums">Rp <span x-text="fmt(bulkCostPerPortion)"></span></span>
                    <span x-show="bulkQtyPerPortion.qty" x-text="'(' + bulkQtyPerPortion.qty + ' ' + bulkQtyPerPortion.unit + '/porsi)'"></span>
                </div>
                <button type="button" @click="applyBulkToItems()" class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer">
                    + Masukkan ke Baris Kosong
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" action="{{ route('app.products.hpp.update', $product) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Rincian HPP?"
                  data-swal-text="Modal HPP menu {{ $product->name }} akan dihitung ulang sesuai daftar bahan dan kemasan."
                  data-swal-confirm-text="Ya, Simpan"
                  class="lg:col-span-7 space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_to" value="{{ old('return_to', $returnTo ?? 'show') }}">

                {{-- 1. Rincian Bahan per Porsi --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-6 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-normal text-base text-[#18181B]">1. Rincian Bahan per Porsi</h2>
                        <span class="font-normal text-sm tabular-nums text-[#C2410C]">Rp <span x-text="fmt(totalByGroup('bahan_baku'))"></span></span>
                    </div>

                    <div class="grid grid-cols-12 gap-2 px-1 text-[11px] text-[#71717A]">
                        <span class="col-span-4">Nama Bahan</span>
                        <span class="col-span-4">Takaran &amp; Satuan</span>
                        <span class="col-span-3">Biaya (Rp)</span>
                        <span class="col-span-1"></span>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div x-show="item.group_type === 'bahan_baku'" class="grid grid-cols-12 gap-1.5 sm:gap-2 items-center bg-[#FAFAFA] p-2 rounded-2xl border border-[#E4E4E7]">
                                <input type="hidden" :name="`items[${idx}][group_type]`" :value="item.group_type" :disabled="item.group_type !== 'bahan_baku'">

                                {{-- Kolom 1: Nama Bahan --}}
                                <input type="text"
                                       :name="`items[${idx}][item_name]`"
                                       x-model="item.item_name"
                                       :disabled="item.group_type !== 'bahan_baku'"
                                       class="col-span-4 h-10 px-2.5 sm:px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs sm:text-sm font-normal outline-none focus:border-[#EA580C]">

                                {{-- Kolom 2: Takaran + Satuan --}}
                                <div class="rinciin-input-group col-span-4 flex items-center h-10 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden focus-within:border-[#EA580C]">
                                    <input type="number"
                                           step="any"
                                           min="0"
                                           :name="`items[${idx}][qty_amount]`"
                                           x-model="item.qty_amount"
                                           :disabled="item.group_type !== 'bahan_baku'"
                                           class="w-11 sm:w-14 px-1.5 sm:px-2 text-xs sm:text-sm font-normal tabular-nums outline-none min-w-0">
                                    <select :name="`items[${idx}][unit_name]`"
                                            x-model="item.unit_name"
                                            :disabled="item.group_type !== 'bahan_baku'"
                                            class="rinciin-input-addon flex-1 min-w-[52px] h-full px-1.5 bg-[#FAFAFA] border-l border-[#E4E4E7] text-xs font-normal text-[#18181B] outline-none">
                                        @foreach ($unitOptions as $uVal => $uLabel)
                                            <option value="{{ $uVal }}">{{ $uLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Kolom 3: Harga / Biaya Rp --}}
                                <div class="rinciin-input-group col-span-3 flex items-center h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 focus-within:border-[#EA580C]">
                                    <span class="text-[11px] font-normal text-[#71717A] mr-1">Rp</span>
                                    <input type="number"
                                           :name="`items[${idx}][cost_idr]`"
                                           x-model.number="item.cost_idr"
                                           :disabled="item.group_type !== 'bahan_baku'"
                                           min="0"
                                           class="w-full min-w-0 text-xs sm:text-sm font-normal tabular-nums outline-none">
                                </div>

                                <button type="button" @click="removeItem(idx)" class="col-span-1 h-10 rounded-xl text-[#71717A] hover:text-[#DC2626] hover:bg-[#F4F4F5] font-normal cursor-pointer flex items-center justify-center" title="Hapus baris">×</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem('bahan_baku')" class="w-full h-11 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-normal text-sm hover:bg-[#FFEDD5] transition cursor-pointer">
                        + Tambah Bahan per Porsi
                    </button>
                </div>

                {{-- 2. Kemasan & Bungkus --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-6 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-normal text-base text-[#18181B]">2. Kemasan &amp; Bungkus</h2>
                        <span class="font-normal text-sm tabular-nums text-[#C2410C]">Rp <span x-text="fmt(totalByGroup('kemasan'))"></span></span>
                    </div>

                    <div class="grid grid-cols-12 gap-2 px-1 text-[11px] text-[#71717A]">
                        <span class="col-span-4">Nama Kemasan</span>
                        <span class="col-span-4">Jumlah &amp; Satuan</span>
                        <span class="col-span-3">Biaya (Rp)</span>
                        <span class="col-span-1"></span>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(item, idx) in items" :key="'k'+idx">
                            <div x-show="item.group_type === 'kemasan'" class="grid grid-cols-12 gap-1.5 sm:gap-2 items-center bg-[#FAFAFA] p-2 rounded-2xl border border-[#E4E4E7]">
                                <input type="hidden" :name="`items[${idx}][group_type]`" :value="item.group_type" :disabled="item.group_type !== 'kemasan'">

                                <input type="text"
                                       :name="`items[${idx}][item_name]`"
                                       x-model="item.item_name"
                                       :disabled="item.group_type !== 'kemasan'"
                                       class="col-span-4 h-10 px-2.5 sm:px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs sm:text-sm font-normal outline-none focus:border-[#EA580C]">

                                <div class="rinciin-input-group col-span-4 flex items-center h-10 rounded-xl bg-white border border-[#E4E4E7] overflow-hidden focus-within:border-[#EA580C]">
                                    <input type="number"
                                           step="any"
                                           min="0"
                                           :name="`items[${idx}][qty_amount]`"
                                           x-model="item.qty_amount"
                                           :disabled="item.group_type !== 'kemasan'"
                                           class="w-11 sm:w-14 px-1.5 sm:px-2 text-xs sm:text-sm font-normal tabular-nums outline-none min-w-0">
                                    <select :name="`items[${idx}][unit_name]`"
                                            x-model="item.unit_name"
                                            :disabled="item.group_type !== 'kemasan'"
                                            class="rinciin-input-addon flex-1 min-w-[52px] h-full px-1.5 bg-[#FAFAFA] border-l border-[#E4E4E7] text-xs font-normal text-[#18181B] outline-none">
                                        @foreach ($unitOptions as $uVal => $uLabel)
                                            <option value="{{ $uVal }}">{{ $uLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="rinciin-input-group col-span-3 flex items-center h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 focus-within:border-[#EA580C]">
                                    <span class="text-[11px] font-normal text-[#71717A] mr-1">Rp</span>
                                    <input type="number"
                                           :name="`items[${idx}][cost_idr]`"
                                           x-model.number="item.cost_idr"
                                           :disabled="item.group_type !== 'kemasan'"
                                           min="0"
                                           class="w-full min-w-0 text-xs sm:text-sm font-normal tabular-nums outline-none">
                                </div>

                                <button type="button" @click="removeItem(idx)" class="col-span-1 h-10 rounded-xl text-[#71717A] hover:text-[#DC2626] hover:bg-[#F4F4F5] font-normal cursor-pointer flex items-center justify-center" title="Hapus baris">×</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem('kemasan')" class="w-full h-11 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-normal text-sm hover:bg-[#FFEDD5] transition cursor-pointer">
                        + Tambah Biaya Kemasan
                    </button>
                </div>

                {{-- Live Summary Hero --}}
                <div :class="offlineProfit < 0 ? 'bg-[#DC2626]' : 'rinciin-orange-card'" class="rounded-2xl p-4 sm:p-5 text-white space-y-3">
                    <div class="grid grid-cols-2 gap-4 pb-3 border-b border-white/25">
                        <div>
                            <div class="text-[11px] uppercase opacity-80">Total Modal HPP</div>
                            <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">Rp <span x-text="fmt(totalHpp)"></span></div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase opacity-80">Harga Offline</div>
                            <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">@rupiah($product->offline_price_idr)</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-sm font-normal">
                        <span x-text="offlineProfit < 0 ? 'ALARM BONCOS OFFLINE:' : 'Untung Bersih Offline:'"></span>
                        <span class="text-base sm:text-lg tabular-nums">
                            <span x-text="offlineProfit < 0 ? '-Rp ' : '+Rp '"></span><span x-text="fmt(offlineProfit)"></span> / porsi
                        </span>
                    </div>
                </div>

                @if (($isHppLockedByPlan ?? false) || ($isStoreLocked ?? false))
                    <a href="{{ route('app.billing.paywall', ['reason' => ($isStoreLocked ?? false) ? 'store_locked' : 'plan_upgrade', 'feature' => 'hpp', 'tier' => 'pro_plus']) }}"
                       class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm inline-flex items-center justify-center transition">
                        Buka Edit Rincian HPP dengan Paket Pro+
                    </a>
                @else
                    <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                        Simpan Rincian HPP
                    </button>
                @endif
                @if (!($isPro ?? false))
                    <div class="text-center text-xs font-normal text-[#71717A]">
                        Sisa {{ $remainingHppQuota ?? 0 }}x simpan gratis Rincian HPP sebelum paket Pro
                    </div>
                @endif
            </form>

            {{-- Right Panel: Rekap Modal HPP Semua Menu (Tanpa Platform) --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <h3 class="font-normal text-base text-[#18181B]">Rekap Modal HPP Semua Menu (Tanpa Platform)</h3>

                @foreach ($boncosProducts as $b)
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-normal">ALARM BONCOS · HPP &gt; OFFLINE</span>
                        <div class="font-normal text-sm text-[#DC2626]">{{ $b->name }} Rugi @rupiah($b->cached_hpp_idr - $b->offline_price_idr) / porsi</div>
                        <div class="text-xs text-[#991B1B]">Modal HPP @rupiah($b->cached_hpp_idr) lebih tinggi dari Harga Offline @rupiah($b->offline_price_idr)</div>
                    </div>
                @endforeach

                <div class="space-y-2.5">
                    @foreach ($allProducts as $item)
                        <a href="{{ route('app.products.hpp.edit', [$item, 'from' => $returnTo ?? 'show']) }}"
                           class="flex items-center justify-between p-3.5 rounded-2xl border {{ $item->id === $product->id ? 'border-[#EA580C] bg-[#FFF7ED]' : ($item->is_boncos ? 'border-[#FECACA] bg-[#FEF2F2]' : 'border-[#E4E4E7] bg-[#FAFAFA]') }}">
                            <div class="min-w-0 pr-2">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-normal text-sm text-[#18181B] truncate">{{ $item->name }}</span>
                                    @if ($item->businessProfile?->business_name_optional)
                                        <span class="px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[10px] font-normal text-[#C2410C] shrink-0">{{ $item->businessProfile->business_name_optional }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-[#71717A]">HPP @rupiah($item->cached_hpp_idr) · Offline @rupiah($item->offline_price_idr)</div>
                            </div>
                            <span class="shrink-0 px-3 py-1 rounded-full text-xs font-normal {{ $item->is_boncos ? 'bg-white border border-[#FECACA] text-[#DC2626]' : 'bg-white border border-[#FED7AA] text-[#C2410C]' }}">
                                {{ $item->offlineProfitIdr() < 0 ? 'Rugi -Rp '.number_format(abs($item->offlineProfitIdr()), 0, ',', '.') : 'Untung +Rp '.number_format($item->offlineProfitIdr(), 0, ',', '.') }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('app.sales.index') }}" class="w-full h-12 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-normal text-sm flex items-center justify-center hover:bg-[#FFEDD5]">
                    Buka Menu Penjualan &amp; Pendapatan -&gt;
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
