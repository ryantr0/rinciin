<x-layouts.admin title="Broadcast WhatsApp Massal" activeTab="broadcast" headerTitle="Broadcast WhatsApp Segmen & Kontak Darurat">
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4" x-data="{ seg: '{{ old('audience_segment', 'free_exhausted') }}' }">
                <h2 class="text-base font-normal text-[#18181B]">Kirim Broadcast WhatsApp (Throttled 2 dtk/pesan)</h2>

                @if (auth('admin')->user()?->isSuperadmin())
                    <form method="POST"
                          action="{{ route('admin.comms.broadcast.send') }}"
                          data-swal-confirm="edit"
                          data-swal-title="Kirim Broadcast WhatsApp?"
                          data-swal-text="Pesan akan dijadwalkan ke antrean VexaHost untuk seluruh penerima segmen yang dipilih."
                          class="space-y-4">
                        @csrf
                        <div class="space-y-1">
                            <label for="bc_title" class="block text-xs text-[#52525B]">Nama Kampanye Broadcast</label>
                            <input id="bc_title" type="text" name="title" value="{{ old('title') }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                        </div>

                        <div class="space-y-1">
                            <label for="bc_segment" class="block text-xs text-[#52525B]">Target Segmen Penerima</label>
                            <select id="bc_segment" name="audience_segment" x-model="seg" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                                @foreach ($audienceLabels as $segKey => $segLabel)
                                    <option value="{{ $segKey }}">{{ $segLabel }} ({{ $audienceCounts[$segKey] ?? 0 }} akun)</option>
                                @endforeach
                                <option value="custom">Daftar Nomor Manual (Dipisahkan baris/koma)</option>
                            </select>
                        </div>

                        <div x-show="seg === 'custom'" x-cloak class="space-y-1">
                            <label for="bc_custom_phones" class="block text-xs text-[#52525B]">Nomor WhatsApp Tujuan (1 nomor per baris)</label>
                            <textarea id="bc_custom_phones" name="custom_phones" rows="3" class="w-full p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs font-mono">{{ old('custom_phones') }}</textarea>
                        </div>

                        <div class="space-y-1">
                            <label for="bc_template" class="block text-xs text-[#52525B]">Isi Pesan (Variabel tersedia: {nama}, {wa})</label>
                            <textarea id="bc_template" name="message_template" rows="5" required class="w-full p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">{{ old('message_template', 'Halo {nama}, kami dari tim Rinciin ingin membantu kelancaran pencatatan keuntungan outlet Anda.') }}</textarea>
                        </div>

                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                            Jadwalkan Kirim Broadcast ke Antrean VexaHost
                        </button>
                    </form>
                @else
                    <div class="p-4 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-xs text-[#C2410C]">
                        Broadcast massal WA hanya dapat dikirim oleh akun berstatus Superadmin.
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 space-y-5">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <h2 class="text-base font-normal text-[#18181B]">Cadangan Kontak Darurat (Download CSV per Segmen)</h2>
                    <p class="text-xs text-[#71717A]">Ekspor daftar WhatsApp aktif terfilter untuk kebutuhan darurat atau pindah perangkat WA Gateway.</p>
                    <div class="grid grid-cols-1 gap-2.5">
                        @foreach ($audienceLabels as $segKey => $segLabel)
                            <a href="{{ route('admin.comms.broadcast.export', ['segment' => $segKey]) }}"
                               class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] flex items-center justify-between gap-3 text-xs">
                                <span class="text-[#18181B] leading-snug">{{ $segLabel }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] tabular-nums text-[#C2410C] shrink-0">
                                    {{ $audienceCounts[$segKey] ?? 0 }} · CSV
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-normal text-[#18181B]">Riwayat Kampanye Broadcast ({{ $broadcasts->count() }})</h2>
                        <a href="{{ route('admin.comms.wa-logs') }}" class="text-xs text-[#EA580C] hover:underline">Log WA ›</a>
                    </div>
                    <div class="space-y-2">
                        @forelse ($broadcasts as $bc)
                            <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#18181B]">{{ $bc->title }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-[10px]">
                                        {{ $bc->recipient_count }} penerima · {{ strtoupper($bc->status) }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-[#71717A]">
                                    Segmen: {{ $audienceLabels[$bc->audience_segment] ?? $bc->audience_segment }}
                                    · Oleh: {{ $bc->sentByAdmin?->name ?? '-' }} · {{ $bc->created_at?->format('d M Y H:i') }}
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada kampanye broadcast dikirim.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
