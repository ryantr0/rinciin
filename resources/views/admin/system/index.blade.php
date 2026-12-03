<x-layouts.admin title="Akses WhatsApp, CMS & Catatan Audit" activeTab="system">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Akses WhatsApp, CMS &amp; Catatan Audit</h1>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white border border-[#E4E4E7]">{{ $waConfigured ? 'VexaHost Tersambung' : 'Mode Lokal Siaga' }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">UU PDP Patuh</span>
                <a href="{{ route('docs.index') }}" target="_blank" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-bold inline-flex items-center">Buka Docs Publik -></a>
            </div>
        </div>

        {{-- Emergency Lock Toggle Banner --}}
        <div class="rounded-2xl border {{ $isWaLocked ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }} p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-extrabold text-sm {{ $isWaLocked ? 'text-[#DC2626]' : 'text-[#18181B]' }}">
                    Status Akses Masuk Nomor WhatsApp Baru: {{ $isWaLocked ? 'TERKUNCI SEMENTARA' : 'TERBUKA (TANPA OTP)' }}
                </div>
                <div class="text-xs text-[#71717A]">Pelaku usaha baru dapat langsung masuk pakai nomor WhatsApp tanpa kode OTP dan tanpa form daftar terpisah.</div>
            </div>
            <form method="POST" action="{{ route('admin.system.toggle-lock') }}">
                @csrf
                <button type="submit" class="h-10 px-4 rounded-xl text-xs font-bold cursor-pointer {{ $isWaLocked ? 'bg-[#EA580C] text-white' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                    {{ $isWaLocked ? 'Buka Kembali Akses Baru' : 'Kunci Akses Sementara' }}
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Direct Login, VexaHost WA Gateway & Notification Monitor --}}
            <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-extrabold text-base">Konfigurasi WA Gateway (wa.vexahostcloud)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $waConfigured ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                        {{ $waConfigured ? 'OTP AKTIF' : 'OTP NONAKTIF' }}
                    </span>
                </div>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 space-y-1 text-xs">
                    <div class="font-bold text-sm text-[#18181B]">Pengirim: Rinciin Official ({{ $senderLabel }})</div>
                    <div class="text-[#C2410C] font-semibold">
                        {{ $waConfigured ? 'API Key tersambung · Menu OTP WhatsApp terbuka untuk seluruh user.' : 'API Key WA Gateway belum diisi · Fitur OTP WhatsApp otomatis dinonaktifkan di pilihan keamanan user.' }}
                    </div>
                    <div class="text-[#71717A]">Akun Baru Hari Ini: {{ $todayWaNewCount }} · Total Akun: {{ $totalUsersCount }} · Pemakai OTP: {{ $waOtpUserCount }}</div>
                </div>

                <form method="POST" action="{{ route('admin.system.wa.update') }}" class="space-y-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-[#18181B] mb-1">URL Server WA Gateway</label>
                        <input type="url" name="wa_base_url" required value="{{ old('wa_base_url', $waConfig['base_url']) }}"
                               class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-xs sm:text-sm outline-none focus:border-[#EA580C]">
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-bold text-[#18181B]">API Key VexaHost (X-Api-Key)</label>
                            @if ($waConfig['has_api_key'])
                                <span class="text-[11px] font-semibold text-[#15803D]">Tersimpan ({{ $waConfig['masked_api_key'] }})</span>
                            @else
                                <span class="text-[11px] font-semibold text-[#DC2626]">Kosong</span>
                            @endif
                        </div>
                        <input type="password" name="wa_api_key" autocomplete="new-password"
                               class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-xs sm:text-sm outline-none focus:border-[#EA580C]">
                        <div class="text-[11px] text-[#71717A] mt-1">Kosongkan bila tidak ingin mengubah API Key yang sudah tersimpan.</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#18181B] mb-1">Nomor / Label Pengirim</label>
                            <input type="text" name="wa_sender_label" required value="{{ old('wa_sender_label', $waConfig['sender_label']) }}"
                                   class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-xs sm:text-sm outline-none focus:border-[#EA580C]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#18181B] mb-1">Timeout Request (Detik)</label>
                            <input type="number" name="wa_timeout" min="3" max="30" required value="{{ old('wa_timeout', $waConfig['timeout']) }}"
                                   class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-xs sm:text-sm tabular-nums outline-none focus:border-[#EA580C]">
                        </div>
                    </div>

                    @if ($waConfig['has_api_key'])
                        <label class="inline-flex items-center gap-2 text-xs text-[#DC2626] cursor-pointer pt-1">
                            <input type="checkbox" name="clear_api_key" value="1" class="rounded border-[#FECACA]">
                            <span>Hapus API Key &amp; Nonaktifkan Fitur OTP Sementara</span>
                        </label>
                    @endif

                    <button type="submit" class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold cursor-pointer transition">
                        Simpan Pengaturan WA Gateway
                    </button>
                </form>

                <div class="space-y-2 text-xs">
                    <div class="font-bold text-[#71717A]">Aktivitas Nomor WhatsApp Terbaru</div>
                    @forelse ($recentUsers as $ru)
                        <div class="p-3 rounded-xl bg-[#FAFAFA] flex items-center justify-between gap-2">
                            <span class="font-bold">{{ $ru->formattedWhatsapp() }}</span>
                            <span class="text-[#71717A] truncate">{{ $ru->displayName() }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] font-bold shrink-0">{{ strtoupper($ru->plan_status->value) }}</span>
                        </div>
                    @empty
                        <div class="text-[#71717A]">Belum ada akun masuk.</div>
                    @endforelse
                </div>
                <a href="{{ route('admin.system.test-wa.form') }}" class="w-full h-11 rounded-xl border border-[#E4E4E7] hover:border-[#EA580C] font-bold text-xs inline-flex items-center justify-center">
                    Uji Kirim Pesan Notifikasi WhatsApp
                </a>
            </div>

            {{-- Public Content CMS Hub --}}
            <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <h2 class="font-extrabold text-base">Konten Publik: Demo Blur, Docs, Privasi & Syarat</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#71717A]">DEMO KALKULATOR BLUR (D00 / M00)</div>
                            <div class="font-bold text-sm text-[#18181B]">{{ $demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah' }}</div>
                        </div>
                        <a href="{{ route('admin.cms.index') }}#demo" class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] font-bold">Ganti Menu</a>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#71717A]">DOKUMENTASI LENGKAP (D07 / M14)</div>
                            <div class="font-bold text-sm text-[#18181B]">{{ $docsCount }} Artikel Panduan Aktif</div>
                        </div>
                        <a href="{{ route('admin.cms.index') }}" class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] font-bold">Kelola Docs</a>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#71717A]">KEBIJAKAN PRIVASI (UU PDP NO. 27/2022)</div>
                            <div class="font-bold text-sm text-[#18181B]">Versi {{ $privacyDoc?->version ?? '1.0' }}</div>
                        </div>
                        <a href="{{ route('admin.cms.index', ['slug' => 'kebijakan-privasi']) }}" class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] font-bold">Edit Pasal</a>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                        <div>
                            <div class="font-bold text-[#71717A]">SYARAT & KETENTUAN LAYANAN</div>
                            <div class="font-bold text-sm text-[#18181B]">Versi {{ $termsDoc?->version ?? '1.0' }}</div>
                        </div>
                        <a href="{{ route('admin.cms.index', ['slug' => 'syarat-ketentuan']) }}" class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] font-bold">Edit Pasal</a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <a href="{{ route('landing') }}" target="_blank" class="h-11 rounded-xl border border-[#E4E4E7] font-bold text-xs flex items-center justify-center">Pratinjau Landing Page</a>
                    <a href="{{ route('admin.cms.index') }}" class="h-11 rounded-xl bg-[#EA580C] text-white font-bold text-xs flex items-center justify-center">Buka Editor CMS -></a>
                </div>
            </div>
        </div>

        {{-- Antrean Permintaan Hapus Data UU PDP --}}
        @if ($deletionRequests->isNotEmpty())
            <div class="bg-white rounded-3xl border border-[#FECACA] p-5 sm:p-6 space-y-3">
                <h2 class="font-extrabold text-base text-[#DC2626]">Antrean Permintaan Hapus Data UU PDP ({{ $deletionRequests->count() }})</h2>
                @foreach ($deletionRequests as $req)
                    <div class="p-4 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs">
                            <div class="font-bold text-[#DC2626]">+{{ $req->whatsapp_number }} ({{ $req->requester_name ?: 'Tanpa Nama' }})</div>
                            <div class="text-[#991B1B]">Alasan: {{ $req->reason }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.system.pdp.process', $req) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="admin_note" value="Diproses sesuai UU PDP No. 27/2022" class="h-9 px-3 rounded-xl border border-[#FECACA] bg-white text-xs">
                            <button type="submit" name="action" value="approve" class="h-9 px-3.5 rounded-xl bg-[#DC2626] text-white text-xs font-bold cursor-pointer">Hapus Permanen</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Log Audit Admin --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="font-extrabold text-base">Catatan Audit Admin & Penghapusan Data</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] text-[#71717A] uppercase">
                            <th class="py-2 pr-4">Aktor</th>
                            <th class="py-2 pr-4">Aksi Sistem</th>
                            <th class="py-2 pr-4">Objek Target</th>
                            <th class="py-2">Keterangan & Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7]">
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="py-2.5 pr-4 font-bold">{{ $log->admin?->name ?? 'Sistem Otomatis' }}</td>
                                <td class="py-2.5 pr-4"><span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] font-bold">{{ $log->action_code }}</span></td>
                                <td class="py-2.5 pr-4 font-semibold">{{ $log->target_label }}</td>
                                <td class="py-2.5 text-[#52525B]">{{ $log->reason_note }} · {{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-5 text-center text-[#71717A]">Belum ada log aktivitas admin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-layouts.admin>
