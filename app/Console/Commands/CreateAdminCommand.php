<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

class CreateAdminCommand extends Command
{
    protected $signature = 'rinciin:admin:create';

    protected $description = 'Provision atau sinkronisasi akun Superadmin Rinciin dari config/services.php';

    public function handle(): int
    {
        $email = (string) config('services.rinciin.admin_email');
        $password = (string) config('services.rinciin.admin_password');
        $name = (string) config('services.rinciin.admin_name', 'Admin Utama');

        if ($email === '' || $password === '') {
            $this->warn('ADMIN_SEED_EMAIL atau ADMIN_SEED_PASSWORD kosong, skip admin bootstrap.');
            return self::SUCCESS;
        }

        $admin = Admin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => 'superadmin',
            ]
        );

        $this->info("Admin siap: {$admin->email} ({$admin->role})");

        return self::SUCCESS;
    }
}
