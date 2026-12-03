# rinciin

Platform kalkulator harga jual F&B, rincian HPP, pencatatan penjualan harian, dan arus kas untuk merchant kuliner (`https://rinciin.com`) di ShopeeFood, GrabFood, GoFood, Maxim Food, serta penjualan offline/warung.

## Stack

- PHP 8.2+ & Laravel 12
- MySQL 8.0 & Redis
- Blade, Tailwind CSS v4, Alpine.js 3, Vite 6
- `barryvdh/laravel-dompdf` (export rekap PDF)

## Menjalankan Lokal

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --seed --seeder=RinciinCoreSeeder
composer dev
```

## Environment & Branching

- `dev` -> `https://dev.rinciin.com` (`.env.development`, ter-ignore di git)
- `staging` -> `https://staging.rinciin.com` (`.env.staging`, ter-ignore di git)
- `main` -> `https://rinciin.com` (`.env.production`, ter-ignore di git)

Seluruh file `.env` dan `.env.*` (kecuali `.env.example`) otomatis diabaikan oleh `.gitignore`.
