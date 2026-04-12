<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Étend l'enum `statut` de la table `evenements` pour inclure
     * les valeurs `publie` (approuvé/actif) et `signale` (signalé par l'admin).
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // MySQL ne supporte pas ENUM modification via Schema::table directement.
        // On utilise une requête brute ALTER TABLE.
        DB::statement("ALTER TABLE evenements
            MODIFY COLUMN statut ENUM(
                'planifie',
                'en_cours',
                'publie',
                'termine',
                'annule',
                'signale'
            ) NOT NULL DEFAULT 'planifie'"
        );
    }

    /**
     * Reverse the migrations.
     *
     * Restaure l'enum original sans `publie` et `signale`.
     * Attention : les lignes ayant `publie` ou `signale` seront remises à `planifie`.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Réinitialise les statuts inconnus avant de réduire l'enum
        DB::statement("UPDATE evenements
            SET statut = 'planifie'
            WHERE statut IN ('publie', 'signale')"
        );

        DB::statement("ALTER TABLE evenements
            MODIFY COLUMN statut ENUM(
                'planifie',
                'en_cours',
                'termine',
                'annule'
            ) NOT NULL DEFAULT 'planifie'"
        );
    }
};
