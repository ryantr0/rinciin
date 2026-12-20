<x-layouts.admin title="Kesehatan Sistem & Antrean Queue" activeTab="health" headerTitle="Kesehatan Infrastruktur, Queue & Storage WebP" headerBadge="{{ $dbOk ? 'DB '.$dbLatencyMs.'ms' : 'DB Error' }}" :backUrl="route('admin.system.index')">
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border p-5 space-y-1 {{ $dbOk ? 'bg-[#F0FDF4] border-[#BBF7D0]' : 'bg-[#FEF2F2] border-[#FECACA]' }}">
                <div class="text-xs {{ $dbOk ? 'text-[#15803D]' : 'text-[#DC2626]' }}">Database MySQL</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">{{ $dbOk ? 'Normal · '.$dbLatencyMs.' ms' : 'Gangguan' }}</div>
                <div class="text-[11px] text-[#71717A]">Driver: {{ strtoupper($runtime['db_driver']) }}</div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-xs text-[#71717A]">Koneksi WhatsApp &amp; QRIS</div>
                <div class="text-lg font-normal text-[#18181B]">{{ $waConfigured ? 'VexaHost Aktif' : 'WA Mode Lokal' }}</div>
                <div class="text-[11px] text-[#71717A]">Payment: {{ strtoupper($activeQrisGateway) }}</div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-xs text-[#71717A]">Storage Publik (WebP)</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">{{ number_format($storageStats['bytes'] / 1048576, 2) }} MB</div>
                <div class="text-[11px] text-[#71717A]">{{ $storageStats['files'] }} berkas ({{ $storageStats['webp_files'] }} WebP)</div>
            </div>

            <div class="rounded-3xl border p-5 space-y-1 {{ $failedJobsCount > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }}">
                <div class="text-xs {{ $failedJobsCount > 0 ? 'text-[#DC2626]' : 'text-[#71717A]' }}">Antrean Queue</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">{{ $pendingJobsCount }} Pending · {{ $failedJobsCount }} Gagal</div>
                <div class="text-[11px] text-[#71717A]">Driver Queue: {{ $runtime['queue_connection'] }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3 text-xs">
                <h2 class="text-base font-normal text-[#18181B]">Informasi Runtime Server</h2>
                <div class="space-y-2">
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">PHP / Laravel</span><span>{{ $runtime['php_version'] }} / {{ $runtime['laravel_version'] }}</span></div>
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">Environment</span><span>{{ strtoupper($runtime['app_env']) }} (Debug: {{ $runtime['app_debug'] ? 'ON' : 'OFF' }})</span></div>
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">Cache &amp; Queue</span><span>{{ $runtime['cache_store'] }} / {{ $runtime['queue_connection'] }}</span></div>
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">VexaHost Endpoint</span><span class="truncate max-w-[200px]">{{ $waBaseUrl }}</span></div>
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">Maintenance Mode</span><span class="{{ $isMaintenanceMode ? 'text-[#DC2626]' : 'text-[#15803D]' }}">{{ $isMaintenanceMode ? 'AKTIF (503)' : 'Normal' }}</span></div>
                    <div class="flex justify-between p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]"><span class="text-[#71717A]">Kunci Registrasi WA</span><span>{{ $isWaLocked ? 'Terkunci' : 'Terbuka' }}</span></div>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-normal text-[#18181B]">Daftar Failed Jobs ({{ $failedJobsCount }})</h2>
                    @if ($failedJobsCount > 0 && auth('admin')->user()?->isSuperadmin())
                        <form method="POST"
                              action="{{ route('admin.system.jobs.purge') }}"
                              data-swal-confirm="delete"
                              data-swal-title="Bersihkan Semua Failed Job?"
                              data-swal-text="Seluruh riwayat antrean gagal akan dihapus dari database.">
                            @csrf
                            <button type="submit" class="h-8 px-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-xs cursor-pointer">
                                Bersihkan Semua Failed
                            </button>
                        </form>
                    @endif
                </div>

                <div class="space-y-2.5">
                    @forelse ($failedJobs as $job)
                        <div class="p-3.5 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[#18181B]">#{{ $job->id }} · {{ $job->queue }}</span>
                                @if (auth('admin')->user()?->isSuperadmin())
                                    <form method="POST" action="{{ route('admin.system.jobs.retry', $job->uuid ?? $job->id) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-[#EA580C] text-white cursor-pointer">Retry Job</button>
                                    </form>
                                @endif
                            </div>
                            <div class="text-[#991B1B] line-clamp-2 font-mono text-[11px]">{{ \Illuminate\Support\Str::limit($job->exception, 220) }}</div>
                            <div class="text-[11px] text-[#71717A]">Gagal pada: {{ $job->failed_at }}</div>
                        </div>
                    @empty
                        <div class="p-4 rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] text-xs text-[#15803D]">
                            Antrean job bersih — tidak ada background job gagal.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
