<x-layouts.admin title="Log Pesan WhatsApp Keluar" activeTab="wa-logs" headerTitle="Log Pesan WhatsApp VexaHost Gateway">
    <div class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5">
                <div class="text-xs text-[#71717A]">Total Pesan (24 Jam)</div>
                <div class="text-2xl tabular-nums mt-1 text-[#18181B]">{{ number_format($total24h) }}</div>
            </div>
            <div class="bg-[#F0FDF4] rounded-3xl border border-[#BBF7D0] p-5">
                <div class="text-xs text-[#15803D]">Terkirim (24 Jam)</div>
                <div class="text-2xl tabular-nums mt-1 text-[#15803D]">{{ number_format($sent24h) }}</div>
            </div>
            <div class="{{ $failed24h > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }} rounded-3xl border p-5">
                <div class="text-xs {{ $failed24h > 0 ? 'text-[#DC2626]' : 'text-[#71717A]' }}">Gagal (24 Jam)</div>
                <div class="text-2xl tabular-nums mt-1 {{ $failed24h > 0 ? 'text-[#DC2626]' : 'text-[#18181B]' }}">{{ number_format($failed24h) }}</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5">
                <div class="text-xs text-[#71717A]">Rata-rata Latensi (7 Hari)</div>
                <div class="text-2xl tabular-nums mt-1 text-[#18181B]">{{ $avgLatency > 0 ? $avgLatency.' ms' : '-' }}</div>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.comms.wa-logs') }}" class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5 space-y-1">
                <label for="walog_q" class="block text-xs text-[#52525B]">Cari Nomor WA, Isi Pesan, atau ID Gateway</label>
                <input id="walog_q" type="text" name="q" value="{{ $search }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label for="walog_status" class="block text-xs text-[#52525B]">Status</label>
                <select id="walog_status" name="status" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="sent" {{ $statusFilter === 'sent' ? 'selected' : '' }}>Terkirim (sent)</option>
                    <option value="failed" {{ $statusFilter === 'failed' ? 'selected' : '' }}>Gagal (failed)</option>
                </select>
            </div>
            <div class="sm:col-span-2 space-y-1">
                <label for="walog_type" class="block text-xs text-[#52525B]">Tipe Pesan</label>
                <select id="walog_type" name="type" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="semua">Semua Tipe</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" {{ $typeFilter === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 h-10 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Filter</button>
                @if ($search !== '' || $statusFilter !== 'semua' || $typeFilter !== 'semua')
                    <a href="{{ route('admin.comms.wa-logs') }}" class="h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs inline-flex items-center">Reset</a>
                @endif
            </div>
        </form>

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2.5">
            @forelse ($logs as $log)
                <div class="p-3.5 rounded-2xl border {{ $log->status === 'failed' ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} text-xs space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-[#18181B]">{{ $log->whatsapp_number }}</span>
                            @if ($log->user)
                                <a href="{{ route('admin.merchants.show', $log->user) }}" class="text-[#EA580C] hover:underline">{{ $log->user->displayName() }}</a>
                            @endif
                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px]">{{ $log->message_type }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($log->delivery_latency_ms)
                                <span class="text-[11px] text-[#71717A] tabular-nums">{{ $log->delivery_latency_ms }}ms</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[10px] {{ $log->status === 'sent' ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#DC2626] text-white' }}">
                                {{ strtoupper($log->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="text-[#18181B]">{{ $log->message_preview }}</div>
                    @if ($log->error_message)
                        <div class="text-[#DC2626]">Error: {{ $log->error_message }}</div>
                    @endif
                    <div class="text-[11px] text-[#71717A]">
                        {{ $log->created_at?->format('d M Y H:i:s') }} · Ref {{ $log->gateway_message_id ?: '-' }}
                        @if ($log->sentByAdmin)
                            · Admin: {{ $log->sentByAdmin->name }}
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state title="Belum ada log pesan WhatsApp" description="Semua OTP, pengingat langganan, dan follow-up CRM tercatat di sini." />
            @endforelse
        </div>

        <div>
            {{ $logs->links() }}
        </div>
    </div>
</x-layouts.admin>
