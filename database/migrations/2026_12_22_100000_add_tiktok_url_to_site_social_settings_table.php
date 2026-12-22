<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_social_settings', 'tiktok_url')) {
            Schema::table('site_social_settings', function (Blueprint $table) {
                $table->string('tiktok_url', 500)->nullable()->after('youtube_url');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_social_settings', 'tiktok_url')) {
            Schema::table('site_social_settings', function (Blueprint $table) {
                $table->dropColumn('tiktok_url');
            });
        }
    }
};
