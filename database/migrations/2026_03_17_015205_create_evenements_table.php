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
        Schema::create('evenements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organisateur_id');
            $table->foreignId('categorie_id')->constrained('categories');
            $table->string('titre');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->dateTime('date_debut');
            $table->dateTime('date_fin');
            $table->string('lieu');
            $table->string('ville');
            $table->integer('capacite');
            $table->decimal('prix', 10, 2)->default(0);
            $table->enum('statut', ['planifie', 'en_cours', 'publie', 'termine', 'annule', 'signale'])->default('planifie');
            $table->timestamps();

            $table->foreign('organisateur_id')->references('user_id')->on('organisateurs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evenements');
    }
};
