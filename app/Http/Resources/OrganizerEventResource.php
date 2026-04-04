<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class OrganizerEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $statusLabel = 'ACTIF';
        $statusColor = '#10B981'; // Green
        
        if ($this->statut === 'planifie') {
            $statusLabel = 'BROUILLON';
            $statusColor = '#F59E0B'; // Orange / Amber
        } elseif ($this->statut === 'termine') {
            $statusLabel = 'ARCHIVÉ'; 
            $statusColor = '#6B7280'; // Gray
        } elseif ($this->statut === 'annule') {
            $statusLabel = 'ANNULÉ';
            $statusColor = '#EF4444'; // Red
        }

        $thumbnail = $this->image ? (str_starts_with($this->image, 'http') ? $this->image : asset('storage/' . $this->image)) : '/images/event-placeholder.jpg';

        $capacity = $this->capacite > 0 ? $this->capacite : 100;
        $participantsCount = (int) ($this->tickets_sold ?? 0);
        $revenue = (float) ($this->revenue ?? 0);
        $isSoldOut = $participantsCount >= $capacity;

        return [
            'id' => $this->id,
            'thumbnail' => $thumbnail,
            'name' => $this->titre,
            'location' => $this->ville ?: 'Lieu non spécifié',
            'date' => Carbon::parse($this->date_debut)->translatedFormat('d F Y'),
            'time' => Carbon::parse($this->date_debut)->format('H:i') . ' - ' . Carbon::parse($this->date_fin)->format('H:i'),
            'participants_count' => $participantsCount,
            'capacity' => $capacity,
            'revenue' => $revenue,
            'revenue_change' => '+12.5%',
            'is_sold_out' => $isSoldOut,
            'status' => strtolower($this->statut),
            'status_label' => $statusLabel,
            'status_color' => $statusColor,
            // Raw fields for edit form pre-population
            'titre' => $this->titre,
            'description' => $this->description,
            'cover_image' => $thumbnail,
            'image' => $thumbnail,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'lieu' => $this->lieu,
            'ville' => $this->ville,
            'adresse' => $this->adresse,
            'categorie_id' => $this->categorie_id,
            'capacite' => $this->capacite,
            'prix' => $this->prix,
        ];
    }
}
