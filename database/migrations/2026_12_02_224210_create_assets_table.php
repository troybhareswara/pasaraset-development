<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aset non-properti: mobil, motor, aset lainnya — hanya dijual (Catatan Implementasi #21).
 * Kolom per kategori diatur AssetCategory::FIELD_RULES.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('category', 20);
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('status', 15)->default('draft');
            $table->boolean('is_featured')->default(false)->index();

            $table->unsignedBigInteger('price')->index();
            $table->boolean('is_negotiable')->default(true);

            // Identitas
            $table->string('brand', 60)->nullable()->index();
            $table->string('model', 80)->nullable();
            $table->string('variant', 80)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('color', 40)->nullable();
            $table->string('condition', 15)->nullable();
            $table->string('subcategory', 60)->nullable(); // aset lainnya: "Alat berat", "Jam tangan", ...

            // Kendaraan
            $table->string('car_body', 20)->nullable();
            $table->string('motorcycle_type', 20)->nullable();
            $table->string('transmission', 15)->nullable();
            $table->string('fuel', 15)->nullable();
            $table->unsignedSmallInteger('engine_cc')->nullable();
            $table->unsignedInteger('mileage_km')->nullable();
            $table->unsignedTinyInteger('seats')->nullable();

            // Dokumen & legalitas (hanya yang "ya" ditampilkan publik)
            $table->boolean('has_bpkb')->default(false);
            $table->boolean('bpkb_own_name')->default(false);
            $table->boolean('stnk_active')->default(false);
            $table->boolean('has_invoice')->default(false);
            $table->boolean('has_spare_key')->default(false);
            $table->date('tax_valid_until')->nullable();
            $table->string('plate_region', 40)->nullable(); // wilayah saja, bukan nomor plat lengkap

            // Kondisi & riwayat
            $table->unsignedTinyInteger('owner_number')->nullable();
            $table->boolean('official_service')->default(false);
            $table->boolean('has_service_book')->default(false);
            $table->text('condition_notes')->nullable();

            $table->json('features')->nullable();
            $table->json('specs')->nullable(); // aset lainnya: {"Bahan": "Stainless", ...}
            $table->text('completeness')->nullable();

            // Lokasi (tanpa peta: aset bergerak)
            $table->string('regency', 20)->index();
            $table->string('area', 100);

            $table->longText('description');
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 160)->nullable();

            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
