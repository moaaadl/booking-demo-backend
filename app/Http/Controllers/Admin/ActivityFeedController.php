<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Contrôleur pour le feed d'activité récente du dashboard admin.
 *
 * Agrège les dernières actions (inscriptions, événements, réservations)
 * triées par date décroissante avec pagination.
 */
class ActivityFeedController extends Controller
{
    /**
     * Retourne le feed d'activité paginé.
     *
     *
     * @queryParam page     int  Page courante (défaut: 1)
     * @queryParam per_page int  Éléments par page (défaut: 10)
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 10);
        $page = (int) $request->get('page', 1);

        // =============================================
        // Collecter toutes les activités récentes
        // depuis les 3 sources : users, events, reservations
        // =============================================
        $activities = collect();

        // --- Nouveaux utilisateurs inscrits ---
        User::latest()->take(30)->get()->each(function (User $user) use (&$activities) {
            $activities->push([
                'id' => 'user_'.$user->id,
                'type' => 'success',
                'color' => 'green',
                'action' => "Nouvel utilisateur inscrit : {$user->name}",
                'timestamp' => $user->created_at->toIso8601String(),
                'sort_at' => $user->created_at,
                'relative_time' => $this->relativeTime($user->created_at),
            ]);
        });

        // --- Événements créés ou modifiés ---
        Evenement::latest()->take(30)->get()->each(function (Evenement $event) use (&$activities) {
            $eventActivity = $this->resolveEventActivity($event);

            // Création de l'événement
            $activities->push([
                'id' => 'event_created_'.$event->id,
                'type' => $eventActivity['type'],
                'color' => $eventActivity['color'],
                'action' => $eventActivity['action'],
                'timestamp' => $event->created_at->toIso8601String(),
                'sort_at' => $event->created_at,
                'relative_time' => $this->relativeTime($event->created_at),
            ]);

            // Mise à jour si différent de la création (updated_at > created_at d'au moins 10s)
            if ($event->updated_at->diffInSeconds($event->created_at) > 10) {
                $activities->push([
                    'id' => 'event_updated_'.$event->id,
                    'type' => 'warning',
                    'color' => 'amber',
                    'action' => "Événement modifié : {$event->titre}",
                    'timestamp' => $event->updated_at->toIso8601String(),
                    'sort_at' => $event->updated_at,
                    'relative_time' => $this->relativeTime($event->updated_at),
                ]);
            }
        });

        // --- Réservations de tickets ---
        ReservationTicket::with(['user', 'evenement'])
            ->latest()
            ->take(30)
            ->get()
            ->each(function (ReservationTicket $r) use (&$activities) {
                $userName = $r->user?->name ?? 'Un utilisateur';
                $eventName = $r->evenement?->titre ?? 'un événement';

                $activities->push([
                    'id' => 'ticket_'.$r->id,
                    'type' => 'info',
                    'color' => 'blue',
                    'action' => "Réservation confirmée pour \"{$eventName}\" par {$userName}",
                    'timestamp' => $r->created_at->toIso8601String(),
                    'sort_at' => $r->created_at,
                    'relative_time' => $this->relativeTime($r->created_at),
                ]);
            });

        // --- Réservations d'espaces ---
        ReservationEspace::with(['user', 'espace'])
            ->latest()
            ->take(20)
            ->get()
            ->each(function (ReservationEspace $r) use (&$activities) {
                $userName = $r->user?->name ?? 'Un utilisateur';
                $spaceName = $r->espace?->title ?? $r->espace?->nom ?? 'un espace';

                $activities->push([
                    'id' => 'space_'.$r->id,
                    'type' => 'info',
                    'color' => 'blue',
                    'action' => "Réservation d'espace \"{$spaceName}\" par {$userName}",
                    'timestamp' => $r->created_at->toIso8601String(),
                    'sort_at' => $r->created_at,
                    'relative_time' => $this->relativeTime($r->created_at),
                ]);
            });

        // =============================================
        // Trier par date décroissante + paginer
        // =============================================
        $sorted = $activities->sortByDesc('sort_at')->values();
        $total = $sorted->count();

        $paginated = $sorted
            ->slice(($page - 1) * $perPage, $perPage)
            ->map(fn ($item) => collect($item)->except('sort_at')->toArray())
            ->values();

        return response()->json([
            'success' => true,
            'data' => $paginated,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'has_more' => ($page * $perPage) < $total,
            ],
            'message' => 'Feed d\'activité récupéré avec succès',
        ], 200);
    }

    /**
     * Mappe le statut d'un événement vers les métadonnées d'activité.
     *
     * On garde des couleurs compatibles avec le frontend admin:
     * green, amber/orange, blue.
     *
     * @return array{type: string, color: string, action: string}
     */
    private function resolveEventActivity(Evenement $event): array
    {
        return match ($event->statut) {
            'publie', 'en_cours' => [
                'type' => 'info',
                'color' => 'blue',
                'action' => "Événement actif : {$event->titre}",
            ],
            'signale' => [
                'type' => 'warning',
                'color' => 'amber',
                'action' => "Événement signalé : {$event->titre}",
            ],
            'annule' => [
                'type' => 'warning',
                'color' => 'amber',
                'action' => "Événement annulé : {$event->titre}",
            ],
            'termine' => [
                'type' => 'success',
                'color' => 'green',
                'action' => "Événement terminé : {$event->titre}",
            ],
            default => [
                'type' => 'warning',
                'color' => 'amber',
                'action' => "Événement en attente : {$event->titre}",
            ],
        };
    }

    /**
     * Calcule le temps relatif en français.
     *
     * @param  \Carbon\Carbon  $date
     * @return string Ex: "il y a 2 min", "il y a 3h", "hier", "le 12 jan."
     */
    private function relativeTime(Carbon $date): string
    {
        $diffSeconds = Carbon::now()->diffInSeconds($date);
        $diffMinutes = (int) ($diffSeconds / 60);
        $diffHours = (int) ($diffMinutes / 60);
        $diffDays = (int) ($diffHours / 24);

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
