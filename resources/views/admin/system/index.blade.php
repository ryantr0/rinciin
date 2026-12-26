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

        {{-- Konfigurasi Pixel & Analytics Iklan (Meta, Google, TikTok) --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Pixel &amp; Analytics Iklan (Meta, Google, TikTok)</h2>
                    <div class="text-xs text-[#71717A] mt-0.5">Kosongkan kolom jika platform iklan belum digunakan. Event otomatis aktif begitu ID valid disimpan.</div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ !empty($pixels['any_enabled']) ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#FAFAFA] text-[#71717A] border border-[#E4E4E7]' }}">
                    {{ !empty($pixels['any_enabled']) ? 'Aktif' : 'Belum Diisi' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.system.pixels.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="space-y-1">
                        <label for="meta_pixel_id" class="block text-xs text-[#52525B]">Meta Pixel ID (Facebook / Instagram)</label>
                        <input id="meta_pixel_id" type="text" name="meta_pixel_id" value="{{ old('meta_pixel_id', $pixels['meta_pixel_id'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Angka 8 sampai 20 digit dari Meta Events Manager.</div>
                    </div>

                    <div class="space-y-1">
                        <label for="tiktok_pixel_id" class="block text-xs text-[#52525B]">TikTok Pixel ID</label>
                        <input id="tiktok_pixel_id" type="text" name="tiktok_pixel_id" value="{{ old('tiktok_pixel_id', $pixels['tiktok_pixel_id'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm uppercase"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Huruf dan angka 8 sampai 32 karakter dari TikTok Events Manager.</div>
                    </div>

                    <div class="space-y-1">
                        <label for="ga4_measurement_id" class="block text-xs text-[#52525B]">Google Analytics 4 (Measurement ID)</label>
                        <input id="ga4_measurement_id" type="text" name="ga4_measurement_id" value="{{ old('ga4_measurement_id', $pixels['ga4_measurement_id'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm uppercase"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Diawali G-, format G-XXXXXXXXXX.</div>
                    </div>

                    <div class="space-y-1">
                        <label for="google_ads_id" class="block text-xs text-[#52525B]">Google Ads Conversion ID</label>
                        <input id="google_ads_id" type="text" name="google_ads_id" value="{{ old('google_ads_id', $pixels['google_ads_id'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm uppercase"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Diawali AW-, format AW-123456789.</div>
                    </div>

                    <div class="space-y-1">
                        <label for="google_ads_signup_label" class="block text-xs text-[#52525B]">Google Ads Label Daftar</label>
                        <input id="google_ads_signup_label" type="text" name="google_ads_signup_label" value="{{ old('google_ads_signup_label', $pixels['google_ads_signup_label'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Bagian setelah garis miring untuk event CompleteRegistration.</div>
                    </div>

                    <div class="space-y-1">
                        <label for="google_ads_purchase_label" class="block text-xs text-[#52525B]">Google Ads Label Bayar</label>
                        <input id="google_ads_purchase_label" type="text" name="google_ads_purchase_label" value="{{ old('google_ads_purchase_label', $pixels['google_ads_purchase_label'] ?? '') }}"
                               class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm"
                               {{ auth('admin')->user()?->isSuperadmin() ? '' : 'disabled' }}>
                        <div class="text-[11px] text-[#71717A]">Bagian setelah garis miring untuk event Purchase lunas.</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] px-4 py-3 text-xs text-[#52525B]">
                    Event otomatis: <span class="text-[#18181B]">PageView</span> (semua halaman), <span class="text-[#18181B]">ViewContent</span> (hitung demo landing), <span class="text-[#18181B]">CompleteRegistration</span> (khusus pendaftar baru), <span class="text-[#18181B]">InitiateCheckout</span> (halaman paket), dan <span class="text-[#18181B]">Purchase</span> (1x per invoice lunas).
                </div>

                @if (auth('admin')->user()?->isSuperadmin())
                    <div class="flex justify-end">
                        <button type="submit" class="h-11 px-6 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                            Simpan Konfigurasi Pixel &amp; Analytics
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</x-layouts.admin>
