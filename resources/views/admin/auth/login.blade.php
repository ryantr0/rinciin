<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Panel Admin · Rinciin</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon-64.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAFAFA] text-[#18181B] flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] shadow-sm p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-2.5">
            <div class="inline-flex items-center justify-center gap-2.5">
                <img src="/images/rinciin/rinciin-logo-horizontal.png" alt="Rinciin" class="h-8 w-auto object-contain">
                <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C] uppercase tracking-wide">
                    Admin Console
                </span>
            </div>
            <h1 class="text-xl font-normal text-[#18181B]">Masuk Panel Pengelola Rinciin</h1>
            <p class="text-xs text-[#71717A]">Akses khusus tim internal Rinciin untuk CRM, Keuangan &amp; Sistem.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-xs text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="email" class="block text-xs text-[#52525B]">Email Admin</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm focus:border-[#EA580C] outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs text-[#52525B]">Kata Sandi</label>
                <input id="password" type="password" name="password" required
                       class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm focus:border-[#EA580C] outline-none">
            </div>

            <label class="flex items-center gap-2 text-xs text-[#52525B] cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-[#D4D4D8] text-[#EA580C]">
                <span>Ingat sesi login admin di perangkat ini</span>
            </label>

            <button type="submit" class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer transition">
                Masuk Panel Admin
            </button>
        </form>

        <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between text-xs text-[#71717A]">
            <span>Keamanan RBAC &amp; Audit Aktif</span>
            <a href="{{ route('landing') }}" class="text-[#EA580C] hover:underline">Kembali ke Situs ›</a>
        </div>
    </div>
</body>
</html>
