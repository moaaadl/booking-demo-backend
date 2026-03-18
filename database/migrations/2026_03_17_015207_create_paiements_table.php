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
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_ticket_id')->nullable()->constrained('reservation_tickets');
            $table->foreignId('reservation_espace_id')->nullable()->constrained('reservation_espaces');
            $table->string('reference_transaction')->unique();
            $table->decimal('montant', 10, 2);
            $table->enum('methode' , ['stripe', 'paypal', 'cash']);
            $table->enum('statut' , ['en_attente', 'paye', 'echoue'])->default('en_attente');
            $table->enum('type_reservation', ['ticket', 'espace']);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
