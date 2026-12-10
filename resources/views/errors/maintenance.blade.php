<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemeliharaan Sistem - Rinciin</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#FAFAFA] text-[#18181B] flex items-center justify-center p-4 font-sans antialiased">
    <div class="max-w-md w-full bg-white rounded-3xl border border-[#FED7AA] p-7 text-center space-y-4">
        <span class="inline-flex px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs text-[#C2410C]">
            Pemeliharaan Terjadwal
        </span>
        <h1 class="text-xl font-normal text-[#18181B]">Aplikasi Sedang Diperbarui Sebentar</h1>
        <p class="text-sm text-[#71717A]">
            Tim Rinciin sedang melakukan pemeliharaan singkat untuk menjaga kecepatan dan akurasi perhitungan. Data menu, penjualan, dan arus kas Anda tetap aman.
        </p>
        <div class="pt-2 flex items-center justify-center gap-3">
            <a href="{{ route('system.status') }}" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center">
                Cek Halaman Status
            </a>
            <a href="{{ route('landing') }}" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs text-[#52525B] inline-flex items-center">
                Halaman Depan
            </a>
        </div>
    </div>
</body>
</html>
