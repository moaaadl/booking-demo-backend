<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\PaiementEspace;
use App\Models\PaiementEvenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use App\Models\Evenement;
use App\Models\Space;
use Carbon\Carbon;
use Stripe\Stripe;
use Stripe\Webhook;
use Stripe\PaymentIntent;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\EventTicketMail;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use GuzzleHttp\Client as GuzzleClient;

class PaymentController extends Controller
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * POST /api/payment/intent
     * Creates a Stripe PaymentIntent for a reservation (event or space).
     * 
     * Request body:
     *   - reservation_id: int (required)
     *   - type: "event" | "space" (required)
     */
    public function createIntent(Request $request)
    {
        $validated = $request->validate([
            'reservation_id' => 'required|integer',
            'type'           => 'required|in:event,space',
        ]);

        $reservationId = $validated['reservation_id'];
        $type = $validated['type'];

        if ($type === 'event') {
            $reservation = ReservationTicket::findOrFail($reservationId);

            // Authorization: only the owner
            if ($reservation->user_id !== $request->user()->id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            $amountCents = (int) round($reservation->montant_total * 100);
            $currency    = 'mad';
            $description = "Eventify — Tickets #{$reservation->reference}";
            $metadata    = [
                'type'           => 'event',
                'reservation_id' => $reservation->id,
                'reference'      => $reservation->reference,
            ];
        } else {
            $reservation = ReservationEspace::findOrFail($reservationId);

            // Authorization: only the owner
            if ($reservation->user_id !== $request->user()->id) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            $amountCents = (int) round($reservation->montant_total * 100);
            $currency    = 'mad';
            $description = "Eventify — Space Booking #{$reservation->reference}";
            $metadata    = [
                'type'           => 'space',
                'reservation_id' => $reservation->id,
                'reference'      => $reservation->reference,
            ];
        }

        try {
            $paymentIntent = PaymentIntent::create([
                'amount'      => $amountCents,
                'currency'    => $currency,
                'description' => $description,
                'metadata'    => $metadata,
                'automatic_payment_methods' => ['enabled' => true],
            ]);
        } catch (ApiErrorException $e) {
            Log::error('Stripe PaymentIntent creation failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Payment gateway error. Please try again.',
            ], 502);
        }

        // Persist the intent ID in the payment record
        if ($type === 'event') {
            PaiementEvenement::updateOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'montant'                   => $reservation->montant_total,
                    'methode'                   => 'stripe',
                    'statut'                    => 'en_attente',
                    'stripe_payment_intent_id'  => $paymentIntent->id,
                ]
            );
        } else {
            PaiementEspace::updateOrCreate(
                ['reservation_espace_id' => $reservation->id],
                [
                    'montant'                   => $reservation->montant_total,
                    'methode'                   => 'stripe',
                    'statut'                    => 'en_attente',
                    'stripe_payment_intent_id'  => $paymentIntent->id,
                ]
            );
        }

        return response()->json([
            'client_secret'      => $paymentIntent->client_secret,
            'payment_intent_id'  => $paymentIntent->id,
            'amount'             => $reservation->montant_total,
        ]);
    }

    public function confirmStripe(Request $request)
    {
        $validated = $request->validate([
            'payment_intent_id' => 'required|string',
            'reservation_id'    => 'required|integer',
            'type'              => 'required|in:event,space',
        ]);

        $reservationId = $validated['reservation_id'];
        $type = $validated['type'];

        try {
            $paymentIntent = PaymentIntent::retrieve($validated['payment_intent_id']);

            if ($paymentIntent->status === 'succeeded') {
                if ($type === 'event') {
                    $reservation = ReservationTicket::findOrFail($reservationId);
                    
                    // Only process if it's not already confirmed
                    if ($reservation->statut !== 'confirme') {
                        PaiementEvenement::updateOrCreate(
                            ['reservation_id' => $reservation->id],
                            [
                                'montant' => $reservation->montant_total,
                                'methode' => 'stripe',
                                'statut'  => 'paye',
                                'stripe_payment_intent_id' => $paymentIntent->id,
                            ]
                        );
                        $reservation->update(['statut' => 'confirme']);
                        $this->sendEventTicketEmail($reservation->load(['evenement', 'user']));
                        Log::info("Stripe confirmation successful for event reservation {$reservation->id}");
                    }
                } else {
                    $reservation = ReservationEspace::findOrFail($reservationId);
                    
                    // Only process if it's not already confirmed
                    if ($reservation->statut !== 'confirme') {
                        PaiementEspace::updateOrCreate(
                            ['reservation_espace_id' => $reservation->id],
                            [
                                'montant' => $reservation->montant_total,
                                'methode' => 'stripe',
                                'statut'  => 'paye',
                                'stripe_payment_intent_id' => $paymentIntent->id,
                            ]
                        );
                        $reservation->update(['statut' => 'confirme']);
                        
                        try {
                            $user = $reservation->user;
                            if ($user && $user->email) {
                                \Illuminate\Support\Facades\Mail::to($user->email)
                                    ->send(new \App\Mail\SpaceReservationConfirmedMail($reservation->load('espace')));
                            }
                        } catch (\Exception $e) {
                            Log::error("Space confirmation email failed for {$reservation->id}: " . $e->getMessage());
                        }
                        Log::info("Stripe confirmation successful for space reservation {$reservation->id}");
                    }
                }

                return response()->json(['status' => 'success']);
            }

            return response()->json(['status' => 'pending', 'message' => 'Payment intent not succeeded yet']);

        } catch (\Exception $e) {
            Log::error('Stripe frontend confirm failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/payment/paypal/create
     */
    public function createPaypalOrder(Request $request)
    {
        $validated = $request->validate([
            'reservation_id' => 'required|integer',
            'type'           => 'required|in:event,space',
        ]);

        $reservationId = $validated['reservation_id'];
        $type = $validated['type'];

        try {
            if ($type === 'event') {
                $reservation = ReservationTicket::findOrFail($reservationId);
                if ($reservation->user_id !== $request->user()->id) {
                    return response()->json(['message' => 'Forbidden'], 403);
                }
            } else {
                $reservation = ReservationEspace::findOrFail($reservationId);
                if ($reservation->user_id !== $request->user()->id) {
                    return response()->json(['message' => 'Forbidden'], 403);
                }
            }

            // PayPal explicitly uses USD, convert MAD (approx 1 USD = 10 MAD)
            $usdAmount = max(1, round($reservation->montant_total / 10, 2));

            $frontendUrl = config('app.frontend_url', 'http://localhost:5173');

            // Use our custom PayPal request method
            $order = $this->makePayPalRequest('POST', '/v2/checkout/orders', [
                "intent" => "CAPTURE",
                "purchase_units" => [
                    [
                        "reference_id" => $reservationId . '_' . $type,
                        "amount" => [
                            "currency_code" => "USD",
                            "value" => number_format($usdAmount, 2, '.', '')
                        ],
                        "description" => $type === 'event' ? 'Event Ticket Purchase' : 'Space Reservation'
                    ]
                ],
                "application_context" => [
                    "brand_name" => "Eventify",
                    "locale" => "en-US",
                    "landing_page" => "LOGIN",
                    "shipping_preference" => "NO_SHIPPING",
                    "user_action" => "PAY_NOW",
                    "return_url" => $frontendUrl . '/payment/success',
                    "cancel_url" => $frontendUrl . '/payment/cancel'
                ]
            ]);

            if (isset($order['error'])) {
                Log::error('PayPal Create Order Error: ', $order);
                return response()->json([
                    'error' => 'Failed to create PayPal order',
                    'details' => $order
                ], 500);
            }

            Log::info('PayPal Order Created Successfully: ', [
                'order_id' => $order['id'] ?? 'N/A',
                'status' => $order['status'] ?? 'N/A',
                'amount' => $usdAmount
            ]);

            return response()->json($order);
        } catch (\Exception $e) {
            Log::error('PayPal Order Creation Exception: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while creating PayPal order',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/payment/paypal/capture
     */
    public function capturePaypalOrder(Request $request)
    {
        $validated = $request->validate([
            'order_id'       => 'required|string',
            'reservation_id' => 'required|integer',
            'type'           => 'required|in:event,space',
        ]);

        try {
            // Use our custom PayPal request method
            $result = $this->makePayPalRequest('POST', '/v2/checkout/orders/' . $validated['order_id'] . '/capture');

            Log::info('PayPal Capture Result: ', $result);

            if (isset($result['status']) && $result['status'] == 'COMPLETED') {
                $reservationId = $validated['reservation_id'];
                $type = $validated['type'];

                if ($type === 'event') {
                    $reservation = ReservationTicket::findOrFail($reservationId);
                    PaiementEvenement::updateOrCreate(
                        ['reservation_id' => $reservation->id],
                        [
                            'montant' => $reservation->montant_total,
                            'methode' => 'paypal',
                            'statut'  => 'paye',
                        ]
                    );
                    $reservation->update(['statut' => 'confirme']);
                    $this->sendEventTicketEmail($reservation->load(['evenement', 'user']));
                } else {
                    $reservation = ReservationEspace::findOrFail($reservationId);
                    PaiementEspace::updateOrCreate(
                        ['reservation_espace_id' => $reservation->id],
                        [
                            'montant' => $reservation->montant_total,
                            'methode' => 'paypal',
                            'statut'  => 'paye',
                        ]
                    );
                    $reservation->update(['statut' => 'confirme']);
                    
                    try {
                        $user = $reservation->user;
                        if ($user && $user->email) {
                            \Illuminate\Support\Facades\Mail::to($user->email)
                                ->send(new \App\Mail\SpaceReservationConfirmedMail($reservation->load('espace')));
                        }
                    } catch (\Exception $e) {
                        Log::error("Space confirmation email failed for {$reservation->id}: " . $e->getMessage());
                    }
                }

                return response()->json(['status' => 'success']);
            }

            Log::error('PayPal Capture Failed: ', $result);
            return response()->json([
                'status' => 'error', 
                'message' => 'PayPal processing failed.',
                'details' => $result
            ], 400);
        } catch (\Exception $e) {
            Log::error('PayPal Capture Exception: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while capturing PayPal payment',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/payment/webhook
     * Handles Stripe webhook events (no auth middleware — raw body required).
     */
    public function webhook(Request $request)
    {
        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret    = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature mismatch: ' . $e->getMessage());
            return response()->json(['message' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            Log::error('Stripe webhook parse error: ' . $e->getMessage());
            return response()->json(['message' => 'Webhook error'], 400);
        }

        $intentId = $event->data->object->id ?? null;

        match ($event->type) {
            'payment_intent.succeeded'       => $this->handlePaymentSucceeded($intentId),
            'payment_intent.payment_failed'  => $this->handlePaymentFailed($intentId),
            default                          => null,
        };

        return response()->json(['received' => true]);
    }

    // ─── Private handlers ─────────────────────────────────────────────────────

    private function handlePaymentSucceeded(string $intentId): void
    {
        // Event payment
        $paiementEvent = PaiementEvenement::where('stripe_payment_intent_id', $intentId)->first();
        if ($paiementEvent) {
            $paiementEvent->update(['statut' => 'paye']);
            if ($paiementEvent->reservation) {
                $reservation = $paiementEvent->reservation;
                $reservation->update(['statut' => 'confirme']);
                $this->sendEventTicketEmail($reservation->load(['evenement', 'user']));
            }
            Log::info("Stripe: event payment succeeded for intent {$intentId}");
        }

        // Space payment
        $paiementEspace = PaiementEspace::where('stripe_payment_intent_id', $intentId)->first();
        if ($paiementEspace) {
            $paiementEspace->update(['statut' => 'paye']);
            if ($paiementEspace->reservationEspace) {
                $reservation = $paiementEspace->reservationEspace;
                $reservation->update(['statut' => 'confirme']);

                // Send confirmation email
                try {
                    $user = $reservation->user;
                    if ($user && $user->email) {
                        \Illuminate\Support\Facades\Mail::to($user->email)
                            ->send(new \App\Mail\SpaceReservationConfirmedMail($reservation->load('espace')));
                    }
                } catch (\Exception $e) {
                    Log::error("Space confirmation email failed for {$reservation->id}: " . $e->getMessage());
                }
            }
            Log::info("Stripe: space payment succeeded for intent {$intentId}");
        }
    }

    private function handlePaymentFailed(string $intentId): void
    {
        PaiementEvenement::where('stripe_payment_intent_id', $intentId)
            ->update(['statut' => 'echoue']);

        PaiementEspace::where('stripe_payment_intent_id', $intentId)
            ->update(['statut' => 'echoue']);

        Log::info("Stripe: payment failed for intent {$intentId}");
    }

    /**
     * Get PayPal Access Token using direct HTTP call
     * This bypasses the SDK's authentication method which seems to have issues
     */
    private function getPayPalAccessToken(): ?string
    {
        try {
            $client = new GuzzleClient();
            $clientId = config('paypal.sandbox.client_id');
            $clientSecret = config('paypal.sandbox.client_secret');
            $apiUrl = 'https://api-m.sandbox.paypal.com';

            $response = $client->post($apiUrl . '/v1/oauth2/token', [
                'auth' => [$clientId, $clientSecret],
                'headers' => [
                    'Accept' => 'application/json',
                    'Accept-Language' => 'en_US',
                ],
                'form_params' => [
                    'grant_type' => 'client_credentials',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['access_token'])) {
                return $data['access_token'];
            }

            Log::error('PayPal Access Token Error: No access_token in response', $data);
            return null;
        } catch (\Exception $e) {
            Log::error('PayPal Access Token Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Make a PayPal API request using direct HTTP call
     */
    private function makePayPalRequest(string $method, string $endpoint, array $data = [])
    {
        $accessToken = $this->getPayPalAccessToken();
        
        if (!$accessToken) {
            return ['error' => 'Failed to get PayPal access token'];
        }

        try {
            $client = new GuzzleClient();
            $apiUrl = 'https://api-m.sandbox.paypal.com';

            $options = [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
            ];

            if (!empty($data)) {
                $options['json'] = $data;
            }

            $response = $client->request($method, $apiUrl . $endpoint, $options);
            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('PayPal API Request Exception: ' . $e->getMessage());
            if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                Log::error('PayPal API Error Response: ' . $errorBody);
                return json_decode($errorBody, true) ?: ['error' => $e->getMessage()];
            }
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Helper to send event ticket via email
     */
    private function sendEventTicketEmail($reservation)
    {
        try {
            $user = $reservation->user;
            if (!$user || !$user->email) return;

            // Generate PDF inline
            $html = view('pdf.ticket', compact('reservation'))->render();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            $pdfContent = $pdf->output();

            \Illuminate\Support\Facades\Mail::to($user->email)
                ->send(new \App\Mail\EventTicketMail($reservation, $pdfContent));
            
            Log::info("Ticket email sent to {$user->email} for reservation {$reservation->id}");
        } catch (\Exception $e) {
            Log::error("Failed to send ticket email for reservation {$reservation->id}: " . $e->getMessage());
        }
    }
}
