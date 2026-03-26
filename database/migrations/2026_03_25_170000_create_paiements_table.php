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
            $table->foreignId('reservation_ticket_id')->nullable()->constrained('reservation_tickets')->nullOnDelete();
            $table->foreignId('reservation_espace_id')->nullable()->constrained('reservation_espaces')->nullOnDelete();
            $table->string('reference_transaction')->unique();
            $table->decimal('montant', 10, 2);
            $table->enum('methode', ['stripe', 'paypal']);
            $table->enum('statut', ['en_attente', 'confirme', 'echoue', 'rembourse'])->default('en_attente');
            $table->string('type_reservation')->default('ticket'); // 'ticket' or 'espace'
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
