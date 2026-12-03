@props([
    'title' => 'Masuk Pakai WhatsApp - Rinciin',
    'description' => 'Masuk cepat ke Rinciin cukup dengan nomor WhatsApp aktif dan kode verifikasi 4 digit.',
])
<!DOCTYPE html>
<html lang="id">
<head>
    <x-seo-head :title="$title" :description="$description" robots="noindex, follow" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F9FA] text-[#18181B] antialiased min-h-screen flex flex-col justify-between">
    <main class="flex-1 flex items-center justify-center p-4 lg:p-8">
        {{ $slot }}
    </main>
    <footer class="py-4 text-center text-xs text-[#71717A]">
        <a href="{{ route('landing') }}" class="hover:text-[#EA580C]">Kembali ke Halaman Depan</a>
        <span class="mx-2">·</span>
        <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
        <span class="mx-2">·</span>
        <a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Bantuan</a>
    </footer>
</body>
</html>
