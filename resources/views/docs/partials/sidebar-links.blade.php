<nav class="space-y-5 text-xs">
    <div>
        <div class="font-bold uppercase tracking-wider text-[#71717A] mb-2">Mulai</div>
        <ul class="space-y-1">
            @foreach (($grouped['mulai'] ?? collect()) as $item)
                <li>
                    <a href="{{ route('docs.show', $item->slug) }}"
                       class="block px-3 py-2 rounded-xl {{ $activeSlug === $item->slug ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">
                        {{ $item->title }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div>
        <div class="font-bold uppercase tracking-wider text-[#71717A] mb-2">4 Menu Utama</div>
        <ul class="space-y-1">
            @foreach (($grouped['menu'] ?? collect()) as $item)
                <li>
                    <a href="{{ route('docs.show', $item->slug) }}"
                       class="block px-3 py-2 rounded-xl {{ $activeSlug === $item->slug ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">
                        {{ $item->title }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div>
        <div class="font-bold uppercase tracking-wider text-[#71717A] mb-2">Akun & Usaha</div>
        <ul class="space-y-1">
            @foreach (($grouped['akun'] ?? collect()) as $item)
                <li>
                    <a href="{{ route('docs.show', $item->slug) }}"
                       class="block px-3 py-2 rounded-xl {{ $activeSlug === $item->slug ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">
                        {{ $item->title }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div>
        <div class="font-bold uppercase tracking-wider text-[#71717A] mb-2">Hukum & Bantuan</div>
        <ul class="space-y-1">
            <li>
                <a href="{{ route('legal.privacy') }}" class="block px-3 py-2 rounded-xl {{ $activeSlug === 'kebijakan-privasi' ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">Kebijakan Privasi</a>
            </li>
            <li>
                <a href="{{ route('legal.terms') }}" class="block px-3 py-2 rounded-xl {{ $activeSlug === 'syarat-ketentuan' ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">Syarat & Ketentuan</a>
            </li>
            <li>
                <a href="{{ route('support.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('support.index') ? 'bg-[#FFF7ED] text-[#C2410C] font-bold border border-[#FED7AA]' : 'text-[#52525B] hover:bg-white' }}">Pusat Bantuan & UU PDP</a>
            </li>
        </ul>
    </div>
</nav>
