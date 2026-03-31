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
        Schema::create('reservation_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('evenement_id')->constrained('evenements');
            $table->string('reference')->unique();
            $table->integer('nb_tickets');
            $table->decimal('montant_total', 10, 2);
<<<<<<< HEAD
            $table->enum('statut' , ['en_attente', 'confirme', 'annule'])->default('en_attente');
=======
            $table->enum('statut', ['en_attente', 'confirme', 'annule'])->default('en_attente');
            $table->longText('qr_code')->nullable();
>>>>>>> 004f5f58e2647f8d6f5ea0d85a240422896b744f
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_tickets');
    }
};
