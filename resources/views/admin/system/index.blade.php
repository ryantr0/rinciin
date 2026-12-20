<x-layouts.admin title="Sistem, WA Gateway & Kepatuhan UU PDP" activeTab="system" headerTitle="Sistem, WA Gateway, Maintenance & UU PDP" headerBadge="{{ $waConfigured ? 'WA Tersambung' : 'WA Mode Lokal' }}">
    <div class="space-y-6">
        {{-- Quick System Navigation --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.system.health') }}" class="h-9 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] inline-flex items-center">
                    Kesehatan Infrastruktur &amp; Queue ›
                </a>
                @if (auth('admin')->user()?->isSuperadmin())
                    <a href="{{ route('admin.system.team') }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[#18181B] inline-flex items-center">
                        Tim Admin &amp; RBAC ›
                    </a>
                @endif
                <a href="{{ route('admin.system.audit') }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[#18181B] inline-flex items-center">
                    Log Audit Lengkap ›
                </a>
                <a href="{{ route('admin.cms.index') }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[#18181B] inline-flex items-center">
                    Editor CMS &amp; Status Layanan ›
                </a>
            </div>
            <a href="{{ route('admin.system.test-wa.form') }}" class="h-9 px-3.5 rounded-xl bg-[#16A34A] text-white text-xs inline-flex items-center">
                Uji Kirim Pesan WA
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Konfigurasi WA Gateway (Preserves 'Konfigurasi WA Gateway (wa.vexahostcloud)') --}}
            <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-normal text-[#18181B]">Konfigurasi WA Gateway (wa.vexahostcloud)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ $waConfigured ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#FAFAFA] text-[#71717A] border border-[#E4E4E7]' }}">
                        {{ $waConfigured ? 'Aktif' : 'Nonaktif / Tanpa Key' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.system.wa.update') }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label for="wa_base_url" class="block text-xs text-[#52525B]">Base URL Gateway VexaHost</label>
                        <input id="wa_base_url" type="url" name="wa_base_url" value="{{ old('wa_base_url', $wa['base_url'] ?? '') }}" required class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="space-y-1">
                        <label for="wa_api_key" class="block text-xs text-[#52525B]">API Key VexaHost Baru (Kosongkan jika tidak mengubah)</label>
                        <input id="wa_api_key" type="password" name="wa_api_key" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                        @if (!empty($wa['masked_api_key']))
                            <div class="text-[11px] text-[#71717A]">Tersimpan terenkripsi: {{ $wa['masked_api_key'] }}</div>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="wa_sender_label" class="block text-xs text-[#52525B]">Label Nomor Pengirim</label>
                            <input id="wa_sender_label" type="text" name="wa_sender_label" value="{{ old('wa_sender_label', $wa['sender_label'] ?? '+62') }}" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                        </div>
                        <div class="space-y-1">
                            <label for="wa_timeout" class="block text-xs text-[#52525B]">Timeout (Detik)</label>
                            <input id="wa_timeout" type="number" name="wa_timeout" min="3" max="30" value="{{ old('wa_timeout', $wa['timeout'] ?? 10) }}" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-[#DC2626] cursor-pointer">
                        <input type="checkbox" name="clear_api_key" value="1" class="rounded text-[#DC2626]">
                        <span>Hapus API Key WA Gateway (matikan pengiriman OTP/WA)</span>
                    </label>

                    @if (auth('admin')->user()?->isSuperadmin())
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                            Simpan Konfigurasi WA Gateway
                        </button>
                    @endif
                </form>
            </div>

            {{-- Guard Switches + PDP Queue --}}
            <div class="lg:col-span-6 space-y-5">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-3">
                    <h2 class="text-base font-normal text-[#18181B]">Sakelar Pengamanan Sistem</h2>

                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm text-[#18181B]">Kunci Pendaftaran Akun WA Baru</div>
                            <div class="text-xs text-[#71717A]">Nomor yang sudah terdaftar tetap bisa login.</div>
                        </div>
                        @if (auth('admin')->user()?->isSuperadmin())
                            <form method="POST"
                                  action="{{ route('admin.system.toggle-lock') }}"
                                  data-swal-confirm="edit"
                                  data-swal-title="{{ $isWaLocked ? 'Buka Kunci Pendaftaran WA Baru?' : 'Kunci Pendaftaran WA Baru?' }}"
                                  data-swal-text="Perubahan berlaku seketika untuk seluruh calon pendaftar baru.">
                                @csrf
                                <button type="submit" class="h-9 px-3.5 rounded-xl text-xs cursor-pointer {{ $isWaLocked ? 'bg-[#DC2626] text-white' : 'bg-white border border-[#E4E4E7] text-[#18181B]' }}">
                                    {{ $isWaLocked ? 'Terkunci (Buka)' : 'Dibuka (Kunci)' }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm text-[#18181B]">Mode Pemeliharaan Aplikasi (Maintenance)</div>
                            <div class="text-xs text-[#71717A]">User melihat halaman 503 rapi; Panel Admin tetap berjalan.</div>
                        </div>
                        @if (auth('admin')->user()?->isSuperadmin())
                            <form method="POST"
                                  action="{{ route('admin.system.toggle-maintenance') }}"
                                  data-swal-confirm="{{ $isMaintenanceMode ? 'edit' : 'delete' }}"
                                  data-swal-title="{{ $isMaintenanceMode ? 'Matikan Mode Maintenance?' : 'Aktifkan Mode Maintenance?' }}"
                                  data-swal-text="{{ $isMaintenanceMode ? 'Aplikasi user akan kembali normal.' : 'Seluruh user akan melihat halaman 503 sampai dimatikan kembali.' }}">
                                @csrf
                                <button type="submit" class="h-9 px-3.5 rounded-xl text-xs cursor-pointer {{ $isMaintenanceMode ? 'bg-[#DC2626] text-white' : 'bg-white border border-[#E4E4E7] text-[#18181B]' }}">
                                    {{ $isMaintenanceMode ? 'Aktif (Matikan)' : 'Normal (Aktifkan)' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Permintaan Hapus Data UU PDP --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-3">
                    <h2 class="text-base font-normal text-[#18181B]">Antrean Hapus Data UU PDP ({{ $pdpRequests->count() }})</h2>
                    <div class="space-y-2.5">
                        @forelse ($pdpRequests as $req)
                            <div class="p-4 rounded-2xl border {{ $req->status === 'pending' ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#18181B]">{{ $req->requester_name ?: '-' }} · {{ $req->whatsapp_number }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $req->status === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-white border border-[#E4E4E7] text-[#52525B]' }}">
                                        {{ strtoupper($req->status) }}
                                    </span>
                                </div>
                                <div class="text-[#52525B]">Alasan: {{ $req->reason }}</div>
                                @if ($req->status === 'pending' && auth('admin')->user()?->isSuperadmin())
                                    <form method="POST"
                                          action="{{ route('admin.system.pdp.process', $req) }}"
                                          data-swal-confirm="delete"
                                          data-swal-title="Proses Permintaan UU PDP?"
                                          data-swal-text="Tindakan ini mengubah status tiket #{{ $req->id }} dan (jika disetujui) menganonimkan data user secara permanen."
                                          class="flex flex-wrap gap-2 pt-2 border-t border-[#FECACA]">
                                        @csrf
                                        <input type="text" name="admin_note" value="Terverifikasi UU PDP" required class="flex-1 min-w-[140px] h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                                        <button type="submit" name="action" value="approve" class="h-9 px-3 rounded-xl bg-[#DC2626] text-white cursor-pointer">Setujui Hapus</button>
                                        <button type="submit" name="action" value="reject" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] cursor-pointer">Tolak</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="text-xs text-[#71717A]">Tidak ada pengajuan penghapusan data UU PDP.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
