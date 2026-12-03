<!DOCTYPE html>
<html lang="id">
<head>
    <x-seo-head title="Masuk Admin Panel - Rinciin" description="Portal internal pengelola Rinciin." robots="noindex, nofollow" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-rinciin-app class="bg-[#F8F9FA] text-[#18181B] antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="font-extrabold text-lg">Rinciin</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">ADMIN PANEL</span>
        </div>

        <div>
            <h1 class="text-2xl font-extrabold text-[#18181B]">Masuk Pengelola</h1>
            <p class="text-sm text-[#71717A] mt-1">Gunakan kredensial operator internal Rinciin.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-sm font-semibold text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#18181B] mb-1.5">Email Admin</label>
                <input type="email" name="email" required autofocus value="{{ old('email') }}" placeholder="admin@rinciin.com"
                       class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#EA580C] outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#18181B] mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#EA580C] outline-none">
            </div>

            <label class="flex items-center gap-2 text-xs text-[#52525B] cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-[#E4E4E7] text-[#EA580C]">
                <span>Ingat sesi admin di perangkat ini</span>
            </label>

            <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-sm cursor-pointer">
                Masuk ke Admin Panel
            </button>
        </form>

        <div class="text-center text-xs text-[#71717A]">
            <a href="{{ route('landing') }}" class="hover:text-[#EA580C]">Kembali ke rinciin.com</a>
        </div>
    </div>
</body>
</html>
