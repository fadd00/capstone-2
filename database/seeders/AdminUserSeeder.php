<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin utama dari .env (ADMIN_EMAIL / ADMIN_PASSWORD), tanpa kredensial di repo.
        // firstOrCreate: menjalankan ulang seeder tidak mereset password yang sudah diganti.
        $email = config('app.admin_email');
        $password = config('app.admin_password');
        if ($email && $password) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Administrator Utama',
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ]
            )->syncRoles(['admin']);
        }
    }
}
