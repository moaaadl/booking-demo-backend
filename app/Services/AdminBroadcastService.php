<?php

namespace App\Services;

use App\Events\AdminActivityOccurred;
use App\Events\AdminDashboardUpdated;
use App\Models\Evenement;
use App\Models\Space;
use Carbon\Carbon;

/**
 * Centralises the logic for broadcasting real-time admin dashboard updates.
 *
 * Call AdminBroadcastService::broadcastActivity($item) to push a live feed item.
 * Call AdminBroadcastService::broadcastRecentItems()   to refresh the table.
 */
class AdminBroadcastService
{
    private const PAID_STATUSES = ['paye', 'completed'];

    private const EVENT_STATUS_LABELS = [
        'publie'     => 'Publié',
        'en_cours'   => 'En cours',
        'planifie'   => 'Planifié',
        'termine'    => 'Terminé',
        'annule'     => 'Annulé',
        'signale'    => 'Signalé',
        'approuve'   => 'Publié',
        'en_attente' => 'Planifié',
    ];

    private const SPACE_STATUS_LABELS = [
        'disponible'  => 'Disponible',
        'occupe'      => 'Occupé',
        'maintenance' => 'Maintenance',
    ];

    /**
     * Broadcast a single new activity item to the admin dashboard feed.
     */
    public static function broadcastActivity(array $activity): void
    {
        broadcast(new AdminActivityOccurred($activity))->toOthers();
    }

    /**
     * Re-build the recent items list (events + spaces merged, 8 latest)
     * and broadcast it to reconnect the admin dashboard table.
     */
    public static function broadcastRecentItems(): void
    {
        $items = self::buildRecentItems();
        broadcast(new AdminDashboardUpdated($items))->toOthers();
    }

    /**
     * Build the merged list of recent events + spaces (up to 8 items).
     */
    public static function buildRecentItems(): array
    {
        // --- 5 most recent events ---
        $events = Evenement::with(['reservationTickets.paiement'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function (Evenement $event) {
                $revenue = $event->reservationTickets
                    ->filter(fn ($r) => $r->paiement !== null)
                    ->sum(fn ($r) => in_array($r->paiement->statut, self::PAID_STATUSES, true)
                        ? (float) $r->paiement->montant
                        : 0
                    );

                $thumbnailUrl = null;
                if ($event->image) {
                    if (str_contains($event->image, '/storage/')) {
                        $path = substr($event->image, strpos($event->image, '/storage/') + 9);
                        $thumbnailUrl = asset('storage/' . $path);
                    } elseif (str_starts_with($event->image, 'http')) {
                        $thumbnailUrl = $event->image;
                    } else {
                        $thumbnailUrl = asset('storage/' . $event->image);
                    }
                }

                return [
                    'id'        => 'event_'.$event->id,
                    'kind'      => 'event',
                    'thumbnail' => $thumbnailUrl,
                    'name'      => $event->titre,
                    'date'      => $event->date_debut
                        ? Carbon::parse($event->date_debut)->format('Y-m-d')
                        : null,
                    'revenue'   => $revenue,
                    'status'    => self::EVENT_STATUS_LABELS[$event->statut] ?? ucfirst((string) $event->statut),
                    'statut_raw'=> $event->statut,
                    'sort_at'   => $event->created_at->timestamp,
                ];
            });

        // --- 3 most recent spaces ---
        $spaces = Space::with(['reservations'])
            ->latest()
            ->take(3)
            ->get()
            ->map(function (Space $space) {
                $revenue = $space->reservations
                    ->where('statut', '!=', 'annule')
                    ->sum('montant_total');

                $firstPhoto = null;
                if ($space->photos) {
                    $decoded = json_decode($space->photos, true);
                    $firstPhoto = is_array($decoded) && count($decoded) > 0 ? $decoded[0] : null;
                }

                $thumbnailUrl = null;
                if ($firstPhoto) {
                    if (str_contains($firstPhoto, '/storage/')) {
                        $path = substr($firstPhoto, strpos($firstPhoto, '/storage/') + 9);
                        $thumbnailUrl = asset('storage/' . $path);
                    } elseif (str_starts_with($firstPhoto, 'http')) {
                        $thumbnailUrl = $firstPhoto;
                    } else {
                        $thumbnailUrl = asset('storage/' . $firstPhoto);
                    }
                }

                return [
                    'id'        => 'space_'.$space->id,
                    'kind'      => 'space',
                    'thumbnail' => $thumbnailUrl,
                    'name'      => $space->title,
                    'date'      => $space->created_at->format('Y-m-d'),
                    'revenue'   => (float) $revenue,
                    'status'    => self::SPACE_STATUS_LABELS[$space->statut] ?? ucfirst((string) $space->statut),
                    'sort_at'   => $space->created_at->timestamp,
                ];
            });

        return $events->concat($spaces)
            ->sortByDesc('sort_at')
            ->take(8)
            ->map(fn ($item) => collect($item)->except('sort_at')->toArray())
            ->values()
            ->toArray();
    }

    /**
     * Relative time in French (mirrors ActivityFeedController::relativeTime).
     */
    public static function relativeTime(Carbon $date): string
    {
        $diffSeconds = Carbon::now()->diffInSeconds($date);
        $diffMinutes = (int) ($diffSeconds / 60);
        $diffHours   = (int) ($diffMinutes / 60);
        $diffDays    = (int) ($diffHours / 24);

        if ($diffSeconds < 60) {
            return 'il y a quelques secondes';
        }
        if ($diffMinutes < 60) {
            return "il y a {$diffMinutes} min";
        }
        if ($diffHours < 24) {
            return "il y a {$diffHours}h";
        }
        if ($diffDays === 1) {
            return 'hier';
        }
        if ($diffDays < 7) {
            return "il y a {$diffDays} jours";
        }

        return 'le '.$date->locale('fr')->isoFormat('D MMM');
    }
}
