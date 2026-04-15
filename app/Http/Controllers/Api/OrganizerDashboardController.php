<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesOrganisateur;
use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\Notification;
use App\Models\ReservationTicket;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OrganizerDashboardController extends Controller
{
    use ResolvesOrganisateur;

    public function index(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([
                'published_count'  => 0,
                'total_revenue'    => 0,
                'tickets_sold'     => 0,
                'conversion_rate'  => 0,
            ]);
        }

        $eventIds = Evenement::where('organisateur_id', $organisateur->user_id)->pluck('id');

        $published_count = Evenement::where('organisateur_id', $organisateur->user_id)
            ->whereIn('statut', ['planifie', 'en_cours'])
            ->count();

        $total_revenue = ReservationTicket::whereIn('evenement_id', $eventIds)
            ->where('statut', '!=', 'annule')
            ->sum('montant_total');

        $tickets_sold = ReservationTicket::whereIn('evenement_id', $eventIds)
            ->where('statut', '!=', 'annule')
            ->sum('nb_tickets');

        $total_capacity = Evenement::where('organisateur_id', $organisateur->user_id)->sum('capacite');
        $conversion_rate = $total_capacity > 0 ? round(($tickets_sold / $total_capacity) * 100, 1) : 0;

        return response()->json([
            'published_count' => $published_count,
            'total_revenue'   => (float) $total_revenue,
            'tickets_sold'    => (int) $tickets_sold,
            'conversion_rate' => $conversion_rate,
        ]);
    }

    public function recentEvents(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([]);
        }

        $events = Evenement::where('organisateur_id', $organisateur->user_id)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        if ($events->isNotEmpty()) {
            $formattedEvents = $events->map(function ($event) {
                $statusColor = '#0088FF';
                $uiStatus    = 'EN COURS';

                if ($event->statut === 'termine' || Carbon::parse($event->date_fin)->isPast()) {
                    $uiStatus    = 'TERMINÉ';
                    $statusColor = '#10B981';
                } elseif ($event->statut === 'annule') {
                    $uiStatus    = 'ANNULÉ';
                    $statusColor = '#EF4444';
                }

                $thumbnail = $event->image
                    ? (str_starts_with($event->image, 'http') ? $event->image : asset('storage/'.$event->image))
                    : '/images/event-placeholder.jpg';

                $revenue = ReservationTicket::where('evenement_id', $event->id)
                    ->where('statut', '!=', 'annule')
                    ->sum('montant_total');

                return [
                    'id'          => $event->id,
                    'thumbnail'   => $thumbnail,
                    'name'        => $event->titre,
                    'city'        => $event->ville ?: 'Lieu non spécifié',
                    'date'        => Carbon::parse($event->date_debut)->translatedFormat('d F Y'),
                    'revenue'     => (float) $revenue,
                    'status'      => $uiStatus,
                    'statusColor' => $statusColor,
                ];
            });

            return response()->json($formattedEvents);
        }

        return response()->json([]);
    }

    public function activityFeed(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([]);
        }

        $colorMap = [
            'reservation_confirmed' => '#10B981',
            'ticket_sold'           => '#0088FF',
            'capacity_alert'        => '#F59E0B',
            'default'               => '#8B5CF6',
        ];

        $notifications = Notification::where('user_id', $organisateur->user_id)
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get()
            ->map(function ($n) use ($colorMap) {
                $color = $colorMap[$n->type] ?? $colorMap['default'];
                $diff  = Carbon::parse($n->created_at)->diffForHumans(null, true, true);

                return [
                    'id'        => $n->id,
                    'color'     => $color,
                    'text'      => $n->message,
                    'timestamp' => 'Il y a ' . $diff,
                ];
            });

        return response()->json($notifications);
    }

    public function chartData(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([]);
        }

        $eventIds = Evenement::where('organisateur_id', $organisateur->user_id)->pluck('id');

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[] = Carbon::now()->subMonths($i);
        }

        $result = [];
        foreach ($months as $month) {
            $tickets = ReservationTicket::whereIn('evenement_id', $eventIds)
                ->where('statut', '!=', 'annule')
                ->whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->sum('nb_tickets');

            $result[] = [
                'month'   => $month->locale('fr')->isoFormat('MMM'),
                'tickets' => (int) $tickets,
            ];
        }

        return response()->json($result);
    }
}
