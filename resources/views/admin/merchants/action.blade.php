<x-layouts.admin :title="$meta['title']" activeTab="merchants" headerTitle="{{ $meta['title'] }}" :backUrl="route('admin.merchants.show', $merchant)">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border {{ $meta['danger'] ? 'border-[#FECACA]' : 'border-[#E4E4E7]' }} p-6 space-y-4">
            <h2 class="text-lg font-normal {{ $meta['danger'] ? 'text-[#DC2626]' : 'text-[#18181B]' }}">{{ $meta['title'] }}</h2>
            <p class="text-xs text-[#71717A] leading-relaxed">
                Target Merchant: <span class="text-[#18181B]">{{ $merchant->displayName() }}</span> ({{ $merchant->formattedWhatsapp() }}).
                Semua tindakan dicatat di Log Audit Admin.
            </p>

            <form method="POST"
                  action="{{ $meta['url'] }}"
                  data-swal-confirm="{{ $meta['danger'] ? 'delete' : 'edit' }}"
                  data-swal-title="{{ $meta['title'] }}?"
                  data-swal-text="Tindakan untuk {{ $merchant->displayName() }} akan langsung diterapkan dan tercatat di Log Audit Admin."
                  class="space-y-4">
                @csrf
                @if ($meta['method'] === 'DELETE')
                    @method('DELETE')
                @endif

                @if ($meta['type'] === 'extend')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="days" class="block text-xs text-[#52525B]">Durasi Perpanjangan</label>
                            <select id="days" name="days" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                                <option value="7">7 Hari (Trial/Kompensasi)</option>
                                <option value="14">14 Hari</option>
                                <option value="30" selected>30 Hari (1 Bulan)</option>
                                <option value="90">90 Hari (3 Bulan)</option>
                                <option value="365">365 Hari (1 Tahun)</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="grant_type" class="block text-xs text-[#52525B]">Tipe Aktivasi</label>
                            <select id="grant_type" name="grant_type" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                                <option value="paid_manual">Kompensasi / Aktivasi Pro</option>
                                <option value="partner">Mitra Rekanan (Dikecualikan dari MRR)</option>
                            </select>
                        </div>
                    </div>
                @elseif ($meta['type'] === 'reset_security')
                    <div class="space-y-1">
                        <label for="security_reset_mode" class="block text-xs text-[#52525B]">Metode Pemulihan</label>
                        <select id="security_reset_mode" name="mode" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            <option value="clear_to_none">Kembalikan ke Masuk Langsung WA (Hapus PIN/Password)</option>
                            <option value="temp_password">Buat Password Sementara 1x Pakai (Acak 10 Karakter)</option>
                        </select>
                    </div>
                @endif

                <div class="space-y-1.5">
                    <label for="reason_note" class="block text-xs text-[#18181B]">Alasan Audit (Wajib)</label>
                    <input id="reason_note" type="text" name="reason_note" required value="{{ old('reason_note') }}"
                           class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm outline-none focus:border-[#EA580C]">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl {{ $meta['danger'] ? 'bg-[#DC2626] hover:bg-[#B91C1C]' : 'bg-[#EA580C] hover:bg-[#C2410C]' }} text-white text-sm font-normal cursor-pointer">
                    {{ $meta['buttonLabel'] }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
