<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Textes (français / anglais) et filigrane modifiables des bandeaux de section de l'accueil. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_section_banners', function (Blueprint $table) {
            if (! Schema::hasColumn('home_section_banners', 'texts')) {
                $table->json('texts')->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('home_section_banners', 'watermark_url')) {
                $table->string('watermark_url', 500)->nullable()->after('texts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('home_section_banners', function (Blueprint $table) {
            foreach (['texts', 'watermark_url'] as $column) {
                if (Schema::hasColumn('home_section_banners', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
