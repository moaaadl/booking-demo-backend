<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesOrganisateur;
use App\Http\Controllers\Controller;
use App\Models\PaiementEvenement;
use Illuminate\Http\Request;

class OrganizerPaymentController extends Controller
{
    use ResolvesOrganisateur;
    public function index(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['data' => [], 'meta' => []]);
        }

        $query = PaiementEvenement::with(['reservation.user', 'reservation.evenement'])
            ->whereHas('reservation.evenement', function ($q) use ($organisateur) {
                $q->where('organisateur_id', $organisateur->user_id);
            });

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('reservation.user', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('reservation.evenement', function ($q2) use ($search) {
                    $q2->where('titre', 'like', "%{$search}%");
                })->orWhereHas('reservation', function ($q2) use ($search) {
                    $q2->where('reference', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('statut', $request->input('status'));
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(15);

        $data = $payments->map(function ($payment) {
            $reservation = $payment->reservation;
            $user = $reservation?->user;
            $event = $reservation?->evenement;

            return [
                'id' => $payment->id,
                'reference' => $reservation?->reference ?? '—',
                'buyer_name' => $user?->name ?? 'Inconnu',
                'buyer_email' => $user?->email ?? '—',
                'event_name' => $event?->titre ?? 'Événement supprimé',
                'nb_tickets' => $reservation?->nb_tickets ?? 0,
                'amount' => (float) $payment->montant,
                'method' => $payment->methode,
                'status' => $payment->statut,
                'date' => $payment->created_at->format('d/m/Y H:i'),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
                'from' => $payments->firstItem(),
                'to' => $payments->lastItem(),
            ],
        ]);
    }
}
