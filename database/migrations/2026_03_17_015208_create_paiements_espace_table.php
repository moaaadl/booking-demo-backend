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
        Schema::create('paiements_espace', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_espace_id')->constrained('reservation_espaces');
            $table->string('reference_transaction')->nullable();
            $table->decimal('montant', 10, 2);
            $table->enum('methode', ['stripe', 'paypal'])->default('stripe');
            $table->enum('statut', ['en_attente', 'paye', 'rembourse', 'echoue'])->default('en_attente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements_espace');
    }
};
