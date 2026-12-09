<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hak akses panel pindah dari "email = ADMIN_EMAIL" ke kolom is_admin, supaya admin bisa mengganti emailnya
 * di halaman Akun saya tanpa terkunci (Catatan Implementasi #33). Akun dengan ADMIN_EMAIL ditandai admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        $email = config('app.admin.email');

        if (filled($email)) {
            DB::table('users')->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->update(['is_admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
