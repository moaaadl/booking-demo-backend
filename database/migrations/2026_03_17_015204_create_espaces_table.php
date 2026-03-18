<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('espaces', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organisateur_id');
            $table->string('nom');
            $table->text('description')->nullable();
            $table->string('type');
            $table->integer('capacite');
            $table->decimal('superficie', 8, 2)->nullable();
            $table->text('adresse');
            $table->string('ville');
            $table->decimal('prix_heure', 10, 2)->nullable();
            $table->decimal('prix_jour', 10, 2)->nullable();
            $table->enum('statut' , ['disponible', 'occupe', 'maintenance'])->default('disponible');
            $table->json('photos')->nullable();
            $table->timestamps();
            
            $table->foreign('organisateur_id')->references('user_id')->on('organisateurs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('espaces');
    }
};
