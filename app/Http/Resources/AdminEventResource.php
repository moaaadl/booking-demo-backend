<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Resolve thumbnail URL
        $thumbnailStr = $this->image;
        if ($thumbnailStr) {
            if (str_contains($thumbnailStr, '/storage/')) {
                $path = substr($thumbnailStr, strpos($thumbnailStr, '/storage/') + 9);
                $thumbnail = asset('storage/' . $path);
            } elseif (str_starts_with($thumbnailStr, 'http')) {
                $thumbnail = $thumbnailStr;
            } else {
                $thumbnail = asset('storage/' . $thumbnailStr);
            }
        } else {
            $thumbnail = '/images/event-placeholder.jpg';
        }

        // Status label + color mapping
        $statusMap = [
            'publie' => ['label' => 'Publié',    'color' => '#10B981'],
            'planifie' => ['label' => 'Planifié',  'color' => '#F59E0B'],
            'en_attente' => ['label' => 'En attente', 'color' => '#F59E0B'],
            'en_cours' => ['label' => 'En cours',  'color' => '#3B82F6'],
            'termine' => ['label' => 'Terminé',   'color' => '#6B7280'],
            'annule' => ['label' => 'Annulé',    'color' => '#EF4444'],
            'signale' => ['label' => 'Signalé',   'color' => '#DC2626'],
        ];

        $statusInfo = $statusMap[$this->statut] ?? ['label' => ucfirst($this->statut), 'color' => '#9CA3AF'];

        // Organizer name — organisateur relation points directly to User
        $organizerName = $this->whenLoaded('organisateur', function () {
            return $this->organisateur?->name ?? 'Inconnu';
        }, 'Inconnu');

        // Category name
        $categoryName = $this->whenLoaded('categorie', function () {
            return $this->categorie?->nom ?? null;
        }, null);

        // Reservations / sold tickets count
        $ticketsSold = (int) ($this->reservationTickets_count ?? 0);

        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'description' => $this->description,
            'thumbnail' => $thumbnail,
            'image' => $thumbnail,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'date_formatted' => Carbon::parse($this->date_debut)->translatedFormat('d F Y'),
            'time' => Carbon::parse($this->date_debut)->format('H:i')
                                  .' - '
                                  .Carbon::parse($this->date_fin)->format('H:i'),
            'lieu' => $this->lieu,
            'ville' => $this->ville,
            'adresse' => $this->adresse,
            'capacite' => (int) $this->capacite,
            'prix' => (float) $this->prix,
            'statut' => $this->statut,
            'status_label' => $statusInfo['label'],
            'status_color' => $statusInfo['color'],
            'categorie_id' => $this->categorie_id,
            'categorie' => $categoryName,
            'organisateur_id' => $this->organisateur_id,
            'organizer_name' => $organizerName,
            'tickets_sold' => $ticketsSold,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
