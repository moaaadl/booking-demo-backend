<?php

namespace Database\Seeders;

use App\Models\Evenement;
use App\Models\Notification;
use App\Models\PaiementEspace;
use App\Models\PaiementEvenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use App\Models\Space;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReservationSeeder extends Seeder
{
    /**
     * Seed reservations, tickets, payments & notifications.
     */
    public function run(): void
    {
        // ── Grab existing data ────────────────────────────────────
        $client = User::where('email', 'client@eventify.com')->first();
        $admin  = User::where('email', 'admin@eventify.com')->first();

        if (!$client) {
            $this->command->warn('⚠ No client user found — skipping ReservationSeeder');
            return;
        }

        $evenements = Evenement::all();
        $espaces    = Space::all();

        if ($evenements->isEmpty()) {
            $this->command->warn('⚠ No events found — skipping event reservations');
        }

        if ($espaces->isEmpty()) {
            $this->command->warn('⚠ No spaces found — skipping space reservations');
        }

        // ── 1. Event Reservations ────────────────────────────────
        foreach ($evenements->take(4) as $index => $evenement) {
            $nbTickets    = rand(1, 3);
            $montantTotal = $evenement->prix * $nbTickets;
            $reference    = 'RES-' . strtoupper(Str::random(10));

            // Create reservation
            $reservation = ReservationTicket::create([
                'user_id'       => $client->id,
                'evenement_id'  => $evenement->id,
                'reference'     => $reference,
                'nb_tickets'    => $nbTickets,
                'montant_total' => $montantTotal,
                'statut'        => $index === 3 ? 'annule' : 'confirme',
            ]);

            // Create individual tickets
            for ($i = 0; $i < $nbTickets; $i++) {
                Ticket::create([
                    'reservation_id'     => $reservation->id,
                    'numero'             => 'TKT-' . strtoupper(Str::random(8)),
                    'statut'             => $index === 3 ? 'annule' : 'valide',
                    'image_path_qr_code' => null,
                ]);
            }

            // Create payment
            $paiementStatut = match ($index) {
                3       => 'rembourse',
                default => 'paye',
            };

            PaiementEvenement::create([
                'reservation_id' => $reservation->id,
                'montant'        => $montantTotal,
                'methode'        => $index % 2 === 0 ? 'stripe' : 'paypal',
                'statut'         => $paiementStatut,
            ]);

            // Notification for the client
            Notification::create([
                'user_id' => $client->id,
                'titre'   => 'Réservation confirmée',
                'message' => "Votre réservation {$reference} pour \"{$evenement->titre}\" a été confirmée. {$nbTickets} billet(s) réservé(s).",
                'type'    => 'success',
                'lu'      => $index < 2,
            ]);
        }

        // ── 2. Space Reservations ────────────────────────────────
        $spaceReservations = [
            [
                'date_debut'  => '2026-04-10',
                'date_fin'    => '2026-04-10',
                'heure_debut' => '09:00',
                'heure_fin'   => '18:00',
                'statut'      => 'confirme',
            ],
            [
                'date_debut'  => '2026-04-15',
                'date_fin'    => '2026-04-16',
                'heure_debut' => '08:00',
                'heure_fin'   => '20:00',
                'statut'      => 'en_attente',
            ],
            [
                'date_debut'  => '2026-05-01',
                'date_fin'    => '2026-05-01',
                'heure_debut' => '14:00',
                'heure_fin'   => '22:00',
                'statut'      => 'confirme',
            ],
        ];

        foreach ($espaces->take(3) as $index => $espace) {
            $resData   = $spaceReservations[$index];
            $prixJour  = $espace->price_per_day ?? 500;
            $nbJours   = max(1, (int) \Carbon\Carbon::parse($resData['date_debut'])->diffInDays(\Carbon\Carbon::parse($resData['date_fin'])) + 1);
            $montant   = $prixJour * $nbJours;
            $reference = 'ESP-' . strtoupper(Str::random(10));

            $reservationEspace = ReservationEspace::create([
                'user_id'       => $client->id,
                'espace_id'     => $espace->id,
                'reference'     => $reference,
                'date_debut'    => $resData['date_debut'],
                'date_fin'      => $resData['date_fin'],
                'heure_debut'   => $resData['heure_debut'],
                'heure_fin'     => $resData['heure_fin'],
                'montant_total' => $montant,
                'statut'        => $resData['statut'],
            ]);

            PaiementEspace::create([
                'reservation_espace_id' => $reservationEspace->id,
                'reference_transaction' => 'TXN-' . strtoupper(Str::random(12)),
                'montant'               => $montant,
                'methode'               => $index % 2 === 0 ? 'stripe' : 'paypal',
                'statut'                => $resData['statut'] === 'confirme' ? 'paye' : 'en_attente',
            ]);

            Notification::create([
                'user_id' => $client->id,
                'titre'   => 'Réservation espace',
                'message' => "Votre réservation {$reference} pour l'espace \"{$espace->title}\" ({$resData['date_debut']}) a été enregistrée.",
                'type'    => $resData['statut'] === 'confirme' ? 'success' : 'info',
                'lu'      => false,
            ]);
        }

        // ── 3. Extra Notifications ───────────────────────────────
        $extraNotifications = [
            [
                'user_id' => $client->id,
                'titre'   => 'Bienvenue sur Eventify !',
                'message' => 'Découvrez les meilleurs événements et espaces près de chez vous. Commencez à explorer dès maintenant !',
                'type'    => 'info',
                'lu'      => true,
            ],
            [
                'user_id' => $client->id,
                'titre'   => 'Nouvel événement disponible',
                'message' => 'Un nouvel événement "Workshop UI/UX Design" est disponible à Casablanca. Réservez vos places !',
                'type'    => 'info',
                'lu'      => false,
            ],
        ];

        if ($admin) {
            $extraNotifications[] = [
                'user_id' => $admin->id,
                'titre'   => 'Nouvelle inscription',
                'message' => 'Un nouvel utilisateur (client@eventify.com) s\'est inscrit sur la plateforme.',
                'type'    => 'info',
                'lu'      => false,
            ];
            $extraNotifications[] = [
                'user_id' => $admin->id,
                'titre'   => 'Rapport hebdomadaire',
                'message' => 'Le rapport de la semaine est prêt : 4 réservations événements, 3 réservations espaces.',
                'type'    => 'success',
                'lu'      => false,
            ];
        }

        foreach ($extraNotifications as $notif) {
            Notification::create($notif);
        }

        $this->command->info('✅ Seeded: 4 event reservations, 3 space reservations, tickets, payments & notifications');
    }
}
