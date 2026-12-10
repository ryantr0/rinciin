<x-layouts.admin title="Uji Kirim Notifikasi WhatsApp" activeTab="system" headerTitle="Uji Kirim Notifikasi WhatsApp" :backUrl="route('admin.system.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <h2 class="text-lg font-normal text-[#18181B]">Uji Kirim Pesan via VexaHost</h2>
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C]">
                Pengirim: Rinciin Official ({{ $senderLabel }}) · Status: {{ $waConfigured ? 'Tersambung' : 'Mode Lokal Siaga' }}
            </div>

            <form method="POST" action="{{ route('admin.system.test-otp') }}" class="space-y-4">
                @csrf
                <div class="space-y-1">
                    <label for="test_whatsapp" class="block text-xs text-[#52525B]">Nomor WhatsApp Tujuan (mis. 081234567890)</label>
                    <input id="test_whatsapp" type="tel" name="test_whatsapp" required value="{{ old('test_whatsapp') }}"
                           class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm focus:border-[#EA580C] outline-none">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                    Kirim Pesan Uji Sekarang
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
