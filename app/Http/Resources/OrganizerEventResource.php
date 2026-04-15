<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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

        $thumbnailStr = $this->image;
        if ($thumbnailStr) {
            if (str_contains($thumbnailStr, '/storage/')) {
                // Ignore any hardcoded domain/localhost that was saved and rebuild the link dynamically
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
            'time' => Carbon::parse($this->date_debut)->format('H:i').' - '.Carbon::parse($this->date_fin)->format('H:i'),
            'participants_count' => $participantsCount,
            'capacity' => $capacity,
            'revenue' => $revenue,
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
