<x-layouts.docs title="Pusat Bantuan & Permintaan Hapus Data UU PDP" :grouped="$grouped">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside class="hidden lg:block lg:col-span-3">
            @include('docs.partials.sidebar-links', ['grouped' => $grouped, 'activeSlug' => ''])
        </aside>

        <div class="lg:col-span-9 space-y-6">
            @if (session('success'))
                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 text-sm font-bold text-[#C2410C]">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-4">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">PUSAT BANTUAN RESMI</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#18181B]">Pusat Bantuan & Hak Data UU PDP</h1>
                <p class="text-sm text-[#52525B]">Butuh bantuan verifikasi QRIS, pindah cabang usaha, atau ingin mengajukan penghapusan akun permanen sesuai UU PDP No. 27 Tahun 2022?</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 text-sm">
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                        <div class="font-bold text-[#18181B]">Apa bedanya Laba Bersih & Saldo Kas?</div>
                        <p class="text-xs text-[#52525B]">Menu Penjualan menghitung Laba Bersih dari omzet dikurangi HPP per porsi, refund, dan operasional non-bahan. Menu Arus Kas menghitung uang riil di laci termasuk belanja bahan baku.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                        <div class="font-bold text-[#18181B]">Sudah bayar QRIS tapi status masih menunggu?</div>
                        <p class="text-xs text-[#52525B]">Klik tombol <strong>Saya Sudah Bayar</strong> di halaman QRIS agar sistem langsung memeriksa status terbaru atau meneruskannya ke antrean prioritas admin.</p>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="font-bold text-sm text-[#18181B]">WhatsApp Resmi Bantuan &amp; Komunitas Rinciin</div>
                        <div class="text-xs text-[#C2410C]">Chat langsung dengan tim Rinciin di {{ \App\Support\RinciinContact::supportWhatsappDisplay() }} untuk bantuan teknis maupun info komunitas.</div>
                    </div>
                    <a href="{{ \App\Support\RinciinContact::whatsappUrl('Halo Admin Rinciin, saya butuh bantuan terkait akun Rinciin.') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="h-10 px-4 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-bold inline-flex items-center justify-center gap-2 shrink-0 transition">
                        <span>Chat {{ \App\Support\RinciinContact::supportWhatsappDisplay() }}</span>
                    </a>
                </div>
            </div>

            {{-- Form Permintaan Hapus Data Permanen UU PDP --}}
            <div id="hapus-data" class="bg-white rounded-3xl border border-[#FECACA] p-6 sm:p-8 space-y-5">
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">UU PDP NO. 27 / 2022</span>
                    <h2 class="text-xl font-extrabold text-[#18181B]">Formulir Permintaan Penghapusan Akun &amp; Data Permanen</h2>
                    <p class="text-xs text-[#52525B]">Seluruh data produk, rincian HPP, catatan penjualan, dan buku kas Anda akan dihapus permanen setelah diverifikasi admin.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3 text-sm text-[#DC2626]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('support.deletion.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-[#18181B] mb-1.5">Nomor WhatsApp Terdaftar</label>
                            <input type="tel" name="whatsapp_number" required value="{{ old('whatsapp_number') }}"
                                   class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#EA580C] outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-[#18181B] mb-1.5">Nama Pemilik / Usaha (Opsional)</label>
                            <input type="text" name="requester_name" value="{{ old('requester_name') }}"
                                   class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#EA580C] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-[#18181B] mb-1.5">Alasan Penghapusan Data</label>
                        <textarea name="reason" rows="3" required
                                  class="w-full p-3.5 rounded-xl border border-[#E4E4E7] text-sm focus:border-[#EA580C] outline-none">{{ old('reason') }}</textarea>
                    </div>

                    <label class="flex items-start gap-2.5 text-xs text-[#52525B] cursor-pointer">
                        <input type="checkbox" name="confirm_permanent" value="1" required class="mt-0.5 rounded border-[#E4E4E7] text-[#DC2626]">
                        <span>Saya memahami bahwa penghapusan data bersifat permanen dan seluruh produk, HPP, penjualan, serta catatan arus kas tidak dapat dikembalikan.</span>
                    </label>

                    <button type="submit" class="h-12 px-6 rounded-xl bg-[#DC2626] hover:bg-[#991B1B] text-white text-sm font-bold transition cursor-pointer">
                        Kirim Permintaan Hapus Data
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.docs>
