<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Membuat akun admin dari ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD di .env, hanya bila belum ada admin.
     * Akun yang sudah ada tidak disentuh: nama, email, dan kata sandinya diubah lewat halaman Akun saya di panel.
     */
    public function run(): void
    {
        if (User::query()->where('is_admin', true)->exists()) {
            $this->command?->info('Akun admin sudah ada, tidak diubah. Ganti nama, email, atau kata sandi di /admin/akun.');

            return;
        }

        ['name' => $name, 'email' => $email, 'password' => $password] = config('app.admin');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env terlebih dahulu.');
        }

        $admin = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password, // di-hash otomatis oleh cast 'hashed' di model User
        ]);

        // is_admin sengaja tidak ada di #[Fillable]: form profil tidak boleh bisa mengubahnya.
        $admin->forceFill(['is_admin' => true])->save();
    }
}
