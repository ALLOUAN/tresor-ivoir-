<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alertes envoyées aux membres (réservation confirmée, événement à proximité, nouvelles suggestions) : une alerte
 * n'est jamais envoyée deux fois pour le même sujet (ref), et les suggestions gardent les fiches déjà annoncées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);   // booking | nearby_event | suggestions
            $table->string('ref', 120);   // sujet : réservation, événement, semaine
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'kind', 'ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_alerts');
    }
};
