<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QR codes imprimés par l'administration (plaques des sites, éléments culturels, établissements, affiches
 * d'événements) : un code court et stable (/q/{code}) qui mène à la page du contenu — sur le site, ou dans
 * l'application quand on le scanne avec elle. Les lectures sont comptées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_links', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('label', 120);                   // nom affiché sous le QR imprimé
            $table->string('target_type', 32);              // cultural_element | establishment | event | article | page
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_sector', 64)->nullable(); // secteur de l'annuaire (établissement)
            $table->string('target_path', 255)->nullable();  // page du site (type page)
            $table->unsignedInteger('scans_web')->default(0);
            $table->unsignedInteger('scans_app')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_links');
    }
};
