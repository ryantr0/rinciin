<x-layouts.admin :title="$meta['title']" activeTab="merchants" :backUrl="route('admin.merchants.show', $merchant)">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border {{ $meta['danger'] ? 'border-[#FECACA]' : 'border-[#E4E4E7]' }} p-6 space-y-4">
            <h1 class="font-extrabold text-lg {{ $meta['danger'] ? 'text-[#DC2626]' : 'text-[#18181B]' }}">{{ $meta['title'] }}</h1>
            <p class="text-xs text-[#71717A] leading-relaxed">
                Target Merchant: <strong>{{ $merchant->displayName() }}</strong> ({{ $merchant->formattedWhatsapp() }}). Catatan alasan akan tersimpan permanen di log audit admin.
            </p>

            <form method="POST" action="{{ $meta['url'] }}" class="space-y-4">
                @csrf
                @if ($meta['method'] === 'DELETE')
                    @method('DELETE')
                @endif

                <div>
                    <label class="block text-xs font-bold text-[#18181B] mb-1.5">Alasan Audit (Wajib)</label>
                    <input type="text" name="reason_note" required value="{{ old('reason_note') }}" placeholder="Contoh: Bantu cek selisih HPP / Mutasi QRIS terverifikasi"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm outline-none focus:border-[#EA580C]">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl {{ $meta['danger'] ? 'bg-[#DC2626] hover:bg-[#B91C1C]' : 'bg-[#EA580C] hover:bg-[#C2410C]' }} text-white text-sm font-bold cursor-pointer">
                    {{ $meta['buttonLabel'] }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
