<x-layouts.admin title="Uji Kirim Notifikasi WhatsApp" activeTab="system" :backUrl="route('admin.system.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <h1 class="font-extrabold text-lg text-[#18181B]">Uji Kirim Notifikasi WhatsApp</h1>
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C]">
                Pengirim: <strong>Rinciin Official ({{ $senderLabel }})</strong> · Status: <strong>{{ $waConfigured ? 'Tersambung' : 'Mode Lokal Siaga' }}</strong>
            </div>

            <form method="POST" action="{{ route('admin.system.test-otp') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">Nomor WhatsApp Tujuan</label>
                    <input type="tel" name="test_whatsapp" required value="{{ old('test_whatsapp') }}" placeholder="0812-8845-2190"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-bold focus:border-[#EA580C] outline-none">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold cursor-pointer">
                    Kirim Pesan Uji Sekarang
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
