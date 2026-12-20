<x-layouts.admin title="Log Webhook Mayar & Rekonsiliasi" activeTab="webhooks" headerTitle="Webhook Mayar Explorer & Batch Reconcile" headerBadge="{{ $pendingMayarCount }} Pending Mayar" :backUrl="route('admin.billing.index')">
    <div class="space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-sm text-[#18181B]">Sinkronisasi Langsung Tagihan Mayar Pending ({{ $pendingMayarCount }})</div>
                <div class="text-xs text-[#71717A]">Menarik status transaksi terbaru dari API Mayar apabila webhook terlambat atau signature bermasalah (7h terakhir bermasalah: {{ $failedWebhookCount }}).</div>
            </div>
            <form method="POST" action="{{ route('admin.billing.webhooks.reconcile') }}">
                @csrf
                <button type="submit" class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                    Jalankan Rekonsiliasi Batch
                </button>
            </form>
        </div>

        <div class="flex flex-wrap gap-1.5 text-xs">
            @foreach ([
                'semua' => 'Semua Log',
                'issue' => 'Bermasalah / Belum Diproses',
                'processed' => 'Berhasil Diproses',
                'failed' => 'Gagal',
                'ignored' => 'Diabaikan',
            ] as $wKey => $wLabel)
                <a href="{{ route('admin.billing.webhooks', $wKey === 'issue' ? ['filter' => 'issue'] : ['status' => $wKey]) }}"
                   class="px-3 py-1.5 rounded-full border {{ $statusFilter === $wKey ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7]' }}">
                    {{ $wLabel }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-6 min-w-0 space-y-2.5">
                @forelse ($logs as $wlog)
                    @php $isSelected = $inspectedLog && (int) $inspectedLog->id === (int) $wlog->id; @endphp
                    <a href="{{ route('admin.billing.webhooks', array_merge(request()->except('page'), ['inspect' => $wlog->id])) }}"
                       class="block p-4 rounded-2xl border transition {{ $isSelected ? 'bg-[#FFF7ED] border-[#EA580C]' : (! $wlog->signature_valid ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]') }}">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-[#18181B]">#{{ $wlog->id }} · {{ strtoupper($wlog->provider) }} · {{ strtoupper($wlog->status) }}</span>
                            <span class="{{ $wlog->signature_valid ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                                {{ $wlog->signature_valid ? 'Signature Sah' : 'Signature Invalid' }}
                            </span>
                        </div>
                        <div class="text-xs text-[#71717A] mt-1 truncate">
                            Event: {{ $wlog->external_event_id ?: '-' }} · Invoice: {{ $wlog->subscription?->invoice_code ?? '-' }}
                        </div>
                        <div class="text-[11px] text-[#71717A] mt-0.5">
                            {{ $wlog->created_at?->format('d M Y H:i:s') }} · Attempt {{ $wlog->attempt_count }}
                        </div>
                    </a>
                @empty
                    <x-empty-state title="Belum ada webhook masuk" description="Log callback HTTP dari payment gateway Mayar akan tercatat di sini." />
                @endforelse

                <div>
                    {{ $logs->links() }}
                </div>
            </div>

            <div class="lg:col-span-6 min-w-0 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3 lg:sticky lg:top-20">
                <h2 class="text-base font-normal text-[#18181B]">Inspeksi Payload JSON</h2>
                @if ($inspectedLog)
                    <div class="text-xs text-[#52525B] space-y-1 pb-2 border-b border-[#E4E4E7]">
                        <div>Log ID: #{{ $inspectedLog->id }} · Status: {{ strtoupper($inspectedLog->status) }}</div>
                        @if ($inspectedLog->last_error)
                            <div class="text-[#DC2626]">Error Terakhir: {{ $inspectedLog->last_error }}</div>
                        @endif
                        @if ($inspectedLog->subscription)
                            <div>
                                Terhubung ke:
                                <a href="{{ route('admin.billing.show', $inspectedLog->subscription) }}" class="text-[#EA580C] hover:underline">
                                    {{ $inspectedLog->subscription->invoice_code }} ({{ $inspectedLog->subscription->user?->displayName() }})
                                </a>
                            </div>
                        @endif
                    </div>
                    <pre class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-[11px] font-mono text-[#18181B] overflow-x-auto max-h-[420px]">{{ json_encode($inspectedLog->payload_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <div class="text-xs text-[#71717A]">Pilih salah satu log webhook di sebelah kiri untuk melihat isi payload JSON.</div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
