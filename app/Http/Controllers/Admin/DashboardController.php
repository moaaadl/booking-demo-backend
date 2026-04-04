<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use App\Models\PaiementEvenement;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * Contrôleur pour le tableau de bord administrateur.
 *
 * Fournit les statistiques et métriques générales de la plateforme,
 * incluant les variations par rapport au mois précédent.
 */
class DashboardController extends Controller
{
    /**
     * Calcule le pourcentage de variation entre deux valeurs.
     *
     * @param  float|int  $current  Valeur du mois actuel
     * @param  float|int  $previous Valeur du mois précédent
     * @return int  Pourcentage arrondi (positif = hausse, négatif = baisse)
     */
    private function calcChange($current, $previous): int
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return (int) round((($current - $previous) / $previous) * 100);
    }

    /**
     * Affiche les statistiques du tableau de bord.
     *
     * Retourne les 4 KPIs principaux avec leurs variations mensuelles :
     *   - Utilisateurs inscrits
     *   - Événements publiés
     *   - Revenus totaux (paiements complétés)
     *   - Signalements en attente (événements statut 'en_attente')
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        $now       = Carbon::now();
        $startOfThisMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth   = $now->copy()->subMonth()->endOfMonth();

        // =============================================
        // KPI 1 — Utilisateurs inscrits
        // =============================================
        $totalUsers    = User::count();
        $usersThisMonth = User::where('created_at', '>=', $startOfThisMonth)->count();
        $usersLastMonth = User::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
        $usersChange    = $this->calcChange($usersThisMonth, $usersLastMonth);

        // =============================================
        // KPI 2 — Événements publiés
        // =============================================
        $totalEvents    = Evenement::count();
        $eventsThisMonth = Evenement::where('created_at', '>=', $startOfThisMonth)->count();
        $eventsLastMonth = Evenement::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
        $eventsChange    = $this->calcChange($eventsThisMonth, $eventsLastMonth);

        // =============================================
        // KPI 3 — Revenus totaux (paiements complétés)
        // =============================================
        $totalRevenue = PaiementEvenement::where('statut', 'completed')->sum('montant');

        $revenueThisMonth = PaiementEvenement::where('statut', 'completed')
            ->where('created_at', '>=', $startOfThisMonth)
            ->sum('montant');

        $revenueLastMonth = PaiementEvenement::where('statut', 'completed')
            ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
            ->sum('montant');

        $revenueChange = $this->calcChange($revenueThisMonth, $revenueLastMonth);

        // =============================================
        // KPI 4 — Signalements en attente
        // (événements avec statut 'en_attente' = en attente de validation)
        // =============================================
        $pendingReports    = Evenement::where('statut', 'en_attente')->count();
        $pendingThisMonth  = Evenement::where('statut', 'en_attente')
            ->where('created_at', '>=', $startOfThisMonth)
            ->count();
        $pendingLastMonth  = Evenement::where('statut', 'en_attente')
            ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
            ->count();
        $pendingChange     = $this->calcChange($pendingThisMonth, $pendingLastMonth);

        // =============================================
        // Événements récents (5 derniers)
        // =============================================
        $recentEvents = Evenement::latest()
            ->take(5)
            ->get(['id', 'titre', 'date_debut', 'statut']);

        // =============================================
        // Statistiques par rôle (info complémentaire)
        // =============================================
        $usersByRole = User::selectRaw('role, count(*) as count')
            ->groupBy('role')
            ->pluck('count', 'role');

        return response()->json([
            'success' => true,
            'data' => [
                // KPIs avec valeurs et variations mensuelles
                'kpis' => [
                    'user_count' => [
                        'value'  => $totalUsers,
                        'change' => $usersChange,
                    ],
                    'events_count' => [
                        'value'  => $totalEvents,
                        'change' => $eventsChange,
                    ],
                    'total_revenue' => [
                        'value'  => (float) $totalRevenue,
                        'change' => $revenueChange,
                    ],
                    'pending_reports' => [
                        'value'  => $pendingReports,
                        'change' => $pendingChange,
                    ],
                ],
                // Statistiques brutes (rétrocompatibilité)
                'statistics' => [
                    'total_users'        => $totalUsers,
                    'total_events'       => $totalEvents,
                    'total_reservations' => ReservationTicket::count(),
                    'total_revenue'      => number_format($totalRevenue, 2),
                    'pending_reports'    => $pendingReports,
                ],
                'users_by_role'  => $usersByRole,
                'recent_events'  => $recentEvents,
            ],
            'message' => 'Statistiques du tableau de bord récupérées avec succès',
        ], 200);
    }
}
