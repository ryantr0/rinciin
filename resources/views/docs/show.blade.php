@php
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title,
        'description' => $article->summary,
        'inLanguage' => 'id-ID',
    ];
@endphp
<x-layouts.docs :title="$article->title.' - Dokumentasi Rinciin'" :description="$article->summary" :grouped="$grouped" :schema="$articleSchema">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside class="hidden lg:block lg:col-span-3">
            @include('docs.partials.sidebar-links', ['grouped' => $grouped, 'activeSlug' => $article->slug])
        </aside>

        <article class="lg:col-span-6 space-y-6">
            <div class="flex items-center justify-between gap-3">
                <div class="text-xs text-[#71717A]">
                    <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                    <span class="mx-1.5">></span>
                    <span>{{ $article->sectionLabel() }}</span>
                    <span class="mx-1.5">></span>
                    <span class="font-semibold text-[#18181B]">{{ $article->title }}</span>
                </div>
                <a href="{{ route('docs.download', $article->slug) }}" class="px-3 py-1.5 rounded-xl border border-[#E4E4E7] bg-white text-xs font-semibold text-[#52525B] hover:border-[#EA580C] shrink-0">Unduh .md</a>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-5">
                <div class="space-y-2">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ strtoupper($article->sectionLabel()) }} · ~{{ $article->read_minutes }} menit baca</span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#18181B]">{{ $article->title }}</h1>
                    <p class="text-sm text-[#52525B]">{{ $article->summary }}</p>
                </div>

                <div class="prose prose-sm max-w-none text-[#18181B] space-y-4 leading-relaxed [&>h2]:text-lg [&>h2]:font-extrabold [&>h2]:mt-6 [&>h2]:mb-2 [&>ul]:list-disc [&>ul]:pl-5 [&>blockquote]:p-4 [&>blockquote]:rounded-2xl [&>blockquote]:bg-[#FFF7ED] [&>blockquote]:border [&>blockquote]:border-[#FED7AA] [&>blockquote]:text-[#C2410C]">
                    {!! $article->renderedHtml() !!}
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @if ($prevArticle)
                    <a href="{{ $prevArticle->slug === 'kebijakan-privasi' ? route('legal.privacy') : ($prevArticle->slug === 'syarat-ketentuan' ? route('legal.terms') : route('docs.show', $prevArticle->slug)) }}"
                       class="p-4 rounded-2xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] transition">
                        <div class="text-xs text-[#71717A]">Sebelumnya</div>
                        <div class="font-bold text-sm text-[#18181B] mt-0.5">{{ $prevArticle->title }}</div>
                    </a>
                @endif
                @if ($nextArticle)
                    <a href="{{ $nextArticle->slug === 'kebijakan-privasi' ? route('legal.privacy') : ($nextArticle->slug === 'syarat-ketentuan' ? route('legal.terms') : route('docs.show', $nextArticle->slug)) }}"
                       class="p-4 rounded-2xl bg-white border border-[#FED7AA] hover:border-[#EA580C] text-right transition">
                        <div class="text-xs text-[#C2410C] font-semibold">Berikutnya</div>
                        <div class="font-bold text-sm text-[#18181B] mt-0.5">{{ $nextArticle->title }}</div>
                    </a>
                @endif
            </div>
        </article>

        <aside class="hidden lg:block lg:col-span-3">
            <div class="sticky top-24 bg-white rounded-2xl border border-[#E4E4E7] p-5 space-y-3 text-xs">
                <div class="font-bold uppercase tracking-wider text-[#71717A]">Di Halaman Ini</div>
                <ul class="space-y-2 text-[#52525B]">
                    @forelse ($headings as $h)
                        <li>{{ $h['text'] }}</li>
                    @empty
                        <li>Ringkasan Panduan</li>
                    @endforelse
                </ul>
                <div class="pt-3 border-t border-[#E4E4E7]">
                    <a href="{{ route('docs.index') }}" class="font-bold text-[#EA580C]">Kembali ke Katalog Dokumentasi</a>
                </div>
            </div>
        </aside>
    </div>
</x-layouts.docs>
