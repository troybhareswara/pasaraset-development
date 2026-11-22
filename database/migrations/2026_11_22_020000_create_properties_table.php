<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('listing_type', 10);
            $table->string('property_type', 20);
            $table->string('status', 15)->default('draft');
            $table->boolean('is_featured')->default(false)->index();

            $table->unsignedBigInteger('price')->index();
            $table->string('price_unit', 20)->default('total');
            $table->boolean('is_negotiable')->default(true);

            $table->decimal('land_area', 10, 2)->nullable();
            $table->decimal('building_area', 10, 2)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('floors')->nullable();
            $table->decimal('frontage', 6, 2)->nullable();
            $table->decimal('road_access', 5, 2)->nullable();

            $table->string('certificate', 20)->nullable();
            $table->unsignedSmallInteger('lease_years')->nullable();
            $table->string('zoning', 20)->nullable();
            $table->string('furnishing', 15)->nullable();
            $table->json('facilities')->nullable();

            $table->string('regency', 20)->index();
            $table->string('area', 100);
            $table->string('address')->nullable();
            $table->boolean('show_exact_location')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->longText('description');
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 160)->nullable();

            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'listing_type', 'property_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
