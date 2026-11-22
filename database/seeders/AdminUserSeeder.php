<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /** Membuat/memperbarui akun admin dari ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD di .env. */
    public function run(): void
    {
        ['name' => $name, 'email' => $email, 'password' => $password] = config('app.admin');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env terlebih dahulu.');
        }

        User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password, // di-hash otomatis oleh cast 'hashed' di model User
        ]);
    }
}
