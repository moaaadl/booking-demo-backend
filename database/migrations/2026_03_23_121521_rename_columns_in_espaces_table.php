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
        Schema::table('espaces', function (Blueprint $table) {
            $table->renameColumn('nom', 'title');
            $table->renameColumn('ville', 'city');
            $table->renameColumn('prix_jour', 'price_per_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('espaces', function (Blueprint $table) {
            $table->renameColumn('title', 'nom');
            $table->renameColumn('city', 'ville');
            $table->renameColumn('price_per_day', 'prix_jour');
        });
    }
};
