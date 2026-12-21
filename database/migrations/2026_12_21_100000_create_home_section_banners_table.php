<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bannières (photos d'en-tête) des sections de la page d'accueil : une ligne par section. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_section_banners', function (Blueprint $table) {
            $table->id();
            $table->string('section_key', 40)->unique();
            $table->string('image_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_section_banners');
    }
};
