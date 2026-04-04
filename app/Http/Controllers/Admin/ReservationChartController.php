<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReservationTicket;
use App\Models\ReservationEspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Contrôleur pour le graphique des réservations du dashboard admin.
 *
 * Retourne les données de réservations agrégées par semaine ou par mois,
 * en combinant les réservations de tickets et d'espaces.
 */
class ReservationChartController extends Controller
{
    /**
     * Retourne les données du graphique de réservations.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @queryParam period string  "week" (7 derniers jours) ou "month" (6 derniers mois).
     *                           Défaut : "month".
     */
    public function index(Request $request): JsonResponse
    {
        $period = $request->get('period', 'month');

        $data = match ($period) {
            'week'  => $this->getWeeklyData(),
            default => $this->getMonthlyData(),
        };

        return response()->json([
            'success' => true,
            'period'  => $period,
            'data'    => $data,
        ], 200);
    }

    /**
     * Données par mois — les 6 derniers mois.
     *
     * Agrège les réservations de tickets + espaces par mois calendaire.
     *
     * @return array
     */
    private function getMonthlyData(): array
    {
        $months = [];

        // Générer les 6 derniers mois (du plus ancien au plus récent)
        for ($i = 5; $i >= 0; $i--) {
            $date  = Carbon::now()->subMonths($i);
            $start = $date->copy()->startOfMonth();
            $end   = $date->copy()->endOfMonth();

            // Compter tickets + espaces pendant ce mois
            $ticketCount = ReservationTicket::whereBetween('created_at', [$start, $end])->count();
            $spaceCount  = ReservationEspace::whereBetween('created_at', [$start, $end])->count();

            $months[] = [
                'label' => $date->locale('fr')->isoFormat('MMM'), // Jan, Fév, Mar…
                'value' => $ticketCount + $spaceCount,
            ];
        }

        return $months;
    }

    /**
     * Données par jour — les 7 derniers jours.
     *
     * Agrège les réservations de tickets + espaces par jour de la semaine.
     *
     * @return array
     */
    private function getWeeklyData(): array
    {
        // Labels courts en français pour les jours de la semaine
        $dayLabels = [
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mer',
            4 => 'Jeu',
            5 => 'Ven',
            6 => 'Sam',
            7 => 'Dim',
        ];

        $days = [];

        // Générer les 7 derniers jours (du plus ancien au plus récent)
        for ($i = 6; $i >= 0; $i--) {
            $date  = Carbon::now()->subDays($i);
            $start = $date->copy()->startOfDay();
            $end   = $date->copy()->endOfDay();

            // Numéro ISO du jour (1=Lundi … 7=Dimanche)
            $dayNum = (int) $date->isoFormat('E');

            $ticketCount = ReservationTicket::whereBetween('created_at', [$start, $end])->count();
            $spaceCount  = ReservationEspace::whereBetween('created_at', [$start, $end])->count();

            $days[] = [
                'label' => $dayLabels[$dayNum] ?? $date->format('D'),
                'value' => $ticketCount + $spaceCount,
            ];
        }

        return $days;
    }
}
