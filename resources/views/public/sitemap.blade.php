<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $u)
    <url>
        <loc>{{ $u }}</loc>
        <changefreq>weekly</changefreq>
        <priority>{{ $u === url('/') ? '1.0' : '0.8' }}</priority>
    </url>
@endforeach
@foreach ($articles as $article)
    <url>
        <loc>{{ route('docs.show', $article->slug) }}</loc>
        <lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach
</urlset>
