@props([
    'title' => 'Rinciin - Hitung Harga Jual F&B Tanpa Nombok',
    'description' => 'Kalkulator harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food plus rincian HPP bahan baku, penjualan harian, dan arus kas warung tanpa ribet.',
    'robots' => 'index, follow',
    'schema' => null,
])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <x-seo-head :title="$title" :description="$description" :robots="$robots" :schema="$schema" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FFFFFF] text-[#18181B] antialiased selection:bg-[#FFF7ED] selection:text-[#C2410C]">
    {{ $slot }}
</body>
</html>
