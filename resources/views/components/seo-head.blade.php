@props([
    'title' => 'Rinciin Hitung Harga Jual F&B Tanpa Nombok',
    'description' => 'Kalkulator harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food plus rincian HPP bahan baku, penjualan harian, dan arus kas warung tanpa ribet.',
    'canonical' => url()->current(),
    'image' => asset('images/rinciin/rinciin-icon-512.png'),
    'robots' => 'index, follow',
    'type' => 'website',
    'schema' => null,
])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="theme-color" content="#EA580C">
<meta name="application-name" content="Rinciin">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Rinciin">

{{-- Official Rinciin Favicons --}}
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="64x64" href="/favicon-64.png">
<link rel="icon" type="image/png" sizes="192x192" href="/images/rinciin/rinciin-icon-192.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">

{{-- OpenGraph --}}
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="Rinciin">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">

{{-- Twitter Card --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">

@if ($schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
