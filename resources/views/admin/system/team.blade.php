<x-layouts.admin title="Tim Admin & Hak Akses RBAC" activeTab="team" headerTitle="Manajemen Tim Admin & Role RBAC" headerBadge="{{ $admins->count() }} Anggota" :backUrl="route('admin.system.index')">
    <div class="space-y-6">
        @if (session('generated_admin_password'))
            @php $gen = session('generated_admin_password'); @endphp
            <div class="rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-5 space-y-1.5">
                <div class="text-xs text-[#C2410C]">Kredensial Login Sementara (Hanya Tampil 1 Kali):</div>
                <div class="text-sm text-[#18181B]">Email: <span class="font-mono">{{ $gen['email'] }}</span> · Sandi: <span class="font-mono select-all">{{ $gen['password'] }}</span></div>
                <div class="text-[11px] text-[#71717A]">Segera salin dan serahkan ke anggota tim terkait. Minta mereka mengganti sandi di menu Profil Admin.</div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-normal text-[#18181B]">Tambah Anggota Tim Admin Baru</h2>
                <p class="text-xs text-[#71717A]">Superadmin punya akses penuh (Keuangan, UU PDP, Tim, Gateway). Support hanya CRM, Customer 360 &amp; pemantauan.</p>

                <form method="POST" action="{{ route('admin.system.team.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="space-y-1">
                        <label for="team_name" class="block text-xs text-[#52525B]">Nama Lengkap</label>
                        <input id="team_name" type="text" name="name" value="{{ old('name') }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="space-y-1">
                        <label for="team_email" class="block text-xs text-[#52525B]">Email Kerja</label>
                        <input id="team_email" type="email" name="email" value="{{ old('email') }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="space-y-1">
                        <label for="team_role" class="block text-xs text-[#52525B]">Peran Akses (Role)</label>
                        <select id="team_role" name="role" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            <option value="support">Support / CS CRM (Terbatas)</option>
                            <option value="superadmin">Superadmin (Akses Penuh)</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label for="team_pass" class="block text-xs text-[#52525B]">Password Awal (Opsional, kosongkan untuk acak otomatis)</label>
                        <input id="team_pass" type="text" name="password" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <button type="submit" class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                        + Tambah Admin Baru
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-normal text-[#18181B]">Daftar Anggota Tim Pengelola</h2>
                <div class="space-y-3">
                    @foreach ($admins as $adm)
                        @php $isSelf = (int) auth('admin')->id() === (int) $adm->id; @endphp
                        <div class="p-4 rounded-2xl border {{ ! $adm->is_active || $adm->blocked_at ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-[#18181B]">{{ $adm->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $adm->isSuperadmin() ? 'bg-[#EA580C] text-white' : 'bg-white border border-[#E4E4E7] text-[#52525B]' }}">
                                        {{ strtoupper($adm->role) }}
                                    </span>
                                    @if ($isSelf)
                                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-[10px]">Anda</span>
                                    @endif
                                    @if (! $adm->is_active || $adm->blocked_at)
                                        <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px]">NONAKTIF</span>
                                    @endif
                                </div>
                                <div class="text-xs text-[#71717A]">
                                    {{ $adm->email }} · {{ $adm->audit_logs_count }} aksi audit · Login {{ $adm->last_login_at ? $adm->last_login_at->diffForHumans() : 'belum pernah' }}
                                </div>
                            </div>

                            @if (! $isSelf)
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <form method="POST" action="{{ route('admin.system.team.role', $adm) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-2.5 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#EA580C] cursor-pointer">
                                            Ubah ke {{ $adm->isSuperadmin() ? 'Support' : 'Superadmin' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.system.team.reset-password', $adm) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-2.5 rounded-lg bg-white border border-[#E4E4E7] cursor-pointer">
                                            Reset Sandi
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.system.team.toggle', $adm) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-2.5 rounded-lg cursor-pointer {{ $adm->is_active ? 'bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]' : 'bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]' }}">
                                            {{ $adm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
