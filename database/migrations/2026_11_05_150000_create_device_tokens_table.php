<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jetons Firebase Cloud Messaging des installations de l'application mobile : un jeton par installation, rattaché au
 * membre connecté (ou à personne après déconnexion). Supprimé quand Firebase le déclare invalide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token', 512);
            $table->char('token_hash', 64)->unique(); // le jeton est trop long pour un index unique en utf8mb4
            $table->string('platform', 16); // android | ios
            $table->string('locale', 8)->nullable();
            $table->string('app_version', 32)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
