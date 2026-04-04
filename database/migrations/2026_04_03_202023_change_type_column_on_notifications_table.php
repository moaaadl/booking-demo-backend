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
        Schema::table('notifications', function (Blueprint $table) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE notifications MODIFY type VARCHAR(255) NOT NULL");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE notifications MODIFY type ENUM('info', 'success', 'error', 'warning') NOT NULL");
        });
    }
};
