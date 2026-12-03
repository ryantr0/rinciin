<x-layouts.docs :title="$article->title.' - Rinciin'" :description="$article->summary" :grouped="$grouped">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside class="hidden lg:block lg:col-span-3">
            @include('docs.partials.sidebar-links', ['grouped' => $grouped, 'activeSlug' => $article->slug])
        </aside>

        <article class="lg:col-span-6 space-y-6">
            <div class="flex items-center justify-between gap-3">
                <div class="text-xs text-[#71717A]">
                    <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                    <span class="mx-1.5">></span>
                    <span>Hukum</span>
                    <span class="mx-1.5">></span>
                    <span class="font-semibold text-[#18181B]">{{ $article->title }}</span>
                </div>
                <a href="{{ route('docs.download', $article->slug) }}" class="px-3 py-1.5 rounded-xl border border-[#E4E4E7] bg-white text-xs font-semibold text-[#52525B] hover:border-[#EA580C]">Unduh .md</a>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-4">
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">HUKUM · ~{{ $article->read_minutes }} menit baca</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#18181B]">{{ $article->title }}</h1>
                <div class="text-xs font-bold text-[#C2410C]">
                    Berlaku sejak {{ $article->effective_date?->translatedFormat('j F Y') ?? '1 Desember 2026' }} · Versi {{ $article->version }} · Mengacu pada UU PDP No. 27 Tahun 2022
                </div>

                <div class="prose prose-sm max-w-none text-[#18181B] space-y-4 leading-relaxed [&>h2]:text-lg [&>h2]:font-extrabold [&>h2]:mt-6 [&>h2]:mb-2 [&>ul]:list-disc [&>ul]:pl-5 [&>blockquote]:p-4 [&>blockquote]:rounded-2xl [&>blockquote]:bg-[#FFF7ED] [&>blockquote]:border [&>blockquote]:border-[#FED7AA] [&>blockquote]:text-[#C2410C]">
                    {!! $article->renderedHtml() !!}
                </div>

                @if ($article->slug === 'kebijakan-privasi')
                    <div class="pt-4 border-t border-[#E4E4E7]">
                        <a href="{{ route('support.index') }}#hapus-data" class="inline-flex h-11 px-5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-bold text-xs items-center hover:border-[#EA580C]">
                            Ajukan Penghapusan Data Permanen (UU PDP) ->
                        </a>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="{{ route('docs.index') }}" class="p-4 rounded-2xl bg-white border border-[#E4E4E7] hover:border-[#EA580C]">
                    <div class="text-xs text-[#71717A]">Sebelumnya</div>
                    <div class="font-bold text-sm text-[#18181B]">Dokumentasi Lengkap</div>
                </a>
                <a href="{{ $article->slug === 'kebijakan-privasi' ? route('legal.terms') : route('legal.privacy') }}" class="p-4 rounded-2xl bg-white border border-[#FED7AA] hover:border-[#EA580C] text-right">
                    <div class="text-xs text-[#C2410C] font-semibold">Berikutnya</div>
                    <div class="font-bold text-sm text-[#18181B]">{{ $article->slug === 'kebijakan-privasi' ? 'Syarat & Ketentuan' : 'Kebijakan Privasi' }}</div>
                </a>
            </div>
        </article>

        <aside class="hidden lg:block lg:col-span-3">
            <div class="sticky top-24 bg-white rounded-2xl border border-[#E4E4E7] p-5 space-y-3 text-xs">
                <div class="font-bold uppercase tracking-wider text-[#71717A]">Di Halaman Ini</div>
                <ul class="space-y-2 text-[#52525B]">
                    @foreach ($headings as $h)
                        <li>{{ $h['text'] }}</li>
                    @endforeach
                </ul>
                <div class="pt-3 border-t border-[#E4E4E7]">
                    <a href="{{ route('docs.index') }}" class="font-bold text-[#EA580C]">Katalog Dokumentasi</a>
                </div>
            </div>
        </aside>
    </div>
</x-layouts.docs>
