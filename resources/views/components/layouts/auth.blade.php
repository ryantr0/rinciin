@props([
    'title' => 'Masuk Pakai WhatsApp Rinciin',
    'description' => 'Masuk cepat ke Rinciin cukup dengan nomor WhatsApp aktif tanpa form daftar dan tanpa kode OTP.',
])
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <x-seo-head :title="$title" :description="$description" robots="noindex, follow" />
    <x-tracking-pixels />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-rinciin-app class="min-h-full bg-[#FFFFFF] text-[#18181B] antialiased">
    {{ $slot }}
</body>
</html>
