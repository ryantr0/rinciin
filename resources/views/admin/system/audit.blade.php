<x-layouts.admin title="Log Audit Aktivitas Admin" activeTab="audit" headerTitle="Log Audit & Riwayat Keputusan Admin" :backUrl="route('admin.system.index')">
    <div class="space-y-5">
        @if (!empty($pendingPdpRequests) && $pendingPdpRequests->isNotEmpty())
            <div class="bg-[#FEF2F2] rounded-3xl border border-[#FECACA] p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-normal text-[#DC2626]">Permintaan Hapus Data UU PDP Menunggu ({{ $pendingPdpRequests->count() }})</h2>
                    <a href="{{ route('admin.system.index') }}" class="text-xs text-[#DC2626] hover:underline">Buka Halaman Sistem ›</a>
                </div>
                <div class="space-y-2">
                    @foreach ($pendingPdpRequests as $req)
                        <div class="p-3.5 rounded-2xl bg-white border border-[#FECACA] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="text-[#18181B]">{{ $req->requester_name ?: '-' }} · {{ $req->whatsapp_number }}</div>
                                <div class="text-[#71717A]">{{ $req->reason }}</div>
                            </div>
                            @if (auth('admin')->user()?->isSuperadmin())
                                <form method="POST" action="{{ route('admin.system.pdp.process', $req) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="Diproses dari Antrean Audit">
                                    <button type="submit" name="action" value="approve" class="h-8 px-3 rounded-lg bg-[#DC2626] text-white cursor-pointer">Setujui Hapus</button>
                                    <button type="submit" name="action" value="reject" class="h-8 px-3 rounded-lg border border-[#E4E4E7] cursor-pointer">Tolak</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.system.audit') }}" class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4 space-y-1">
                <label for="audit_q" class="block text-xs text-[#52525B]">Cari Target, Aksi, atau Catatan Alasan</label>
                <input id="audit_q" type="text" name="q" value="{{ $search }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="audit_action" class="block text-xs text-[#52525B]">Jenis Aksi</label>
                <select id="audit_action" name="action" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="semua">Semua Aksi</option>
                    @foreach ($actionCodes as $code)
                        <option value="{{ $code }}" {{ $actionFilter === $code ? 'selected' : '' }}>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="audit_admin" class="block text-xs text-[#52525B]">Pelaksana Admin</label>
                <select id="audit_admin" name="admin_id" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="0">Semua Admin</option>
                    @foreach ($admins as $adm)
                        <option value="{{ $adm->id }}" {{ (int) $adminFilter === (int) $adm->id ? 'selected' : '' }}>{{ $adm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 h-10 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Filter</button>
                <a href="{{ route('admin.system.audit.export') }}" class="h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs inline-flex items-center">CSV</a>
            </div>
        </form>

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2.5">
            @forelse ($logs as $log)
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-[10px]">{{ $log->action_code }}</span>
                            <span class="text-[#18181B]">{{ $log->target_label }}</span>
                        </div>
                        <div class="text-[#52525B]">{{ $log->reason_note }}</div>
                    </div>
                    <div class="text-right text-[11px] text-[#71717A] shrink-0">
                        <div>{{ $log->admin?->name ?? strtoupper($log->actor_type) }} · {{ $log->created_at?->format('d M Y H:i:s') }}</div>
                        <div>IP: {{ $log->ip_address ?: '-' }}</div>
                    </div>
                </div>
            @empty
                <x-empty-state title="Log audit masih kosong" description="Semua keputusan perubahan tarif, billing, blokir, dan sistem tercatat di sini." />
            @endforelse
        </div>

        <div>
            {{ $logs->links() }}
        </div>
    </div>
</x-layouts.admin>
