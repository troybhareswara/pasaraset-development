<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Versi English opsional untuk properti dan aset (PROMPT-REVISI-CLIENT Fase 2). */
    public function up(): void
    {
        foreach (['properties', 'assets'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('title_en', 150)->nullable();
                $t->longText('description_en')->nullable();
                $t->string('meta_title_en', 70)->nullable();
                $t->string('meta_description_en', 160)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['properties', 'assets'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['title_en', 'description_en', 'meta_title_en', 'meta_description_en']));
        }
    }
};
