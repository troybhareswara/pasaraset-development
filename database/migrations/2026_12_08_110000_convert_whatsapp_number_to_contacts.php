<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Nomor WhatsApp tunggal lama menjadi kontak pertama berlabel "Admin" (Catatan Implementasi #25). */
return new class extends Migration
{
    public function up(): void
    {
        $number = DB::table('settings')->where('key', 'whatsapp_number')->value('value');

        if (filled($number) && ! DB::table('settings')->where('key', 'whatsapp_contacts')->exists()) {
            DB::table('settings')->insert([
                'key' => 'whatsapp_contacts',
                'value' => json_encode([['label' => 'Admin', 'number' => $number]], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('settings')->where('key', 'whatsapp_number')->delete();
        Settings::flush();
    }

    /** Kontak pertama dikembalikan sebagai nomor tunggal. */
    public function down(): void
    {
        $contacts = json_decode((string) DB::table('settings')->where('key', 'whatsapp_contacts')->value('value'), true);

        if (! empty($contacts[0]['number'])) {
            DB::table('settings')->updateOrInsert(['key' => 'whatsapp_number'], ['value' => $contacts[0]['number'], 'updated_at' => now(), 'created_at' => now()]);
        }

        DB::table('settings')->where('key', 'whatsapp_contacts')->delete();
        Settings::flush();
    }
};
