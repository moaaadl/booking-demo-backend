<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vos billets - Eventify</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #FAFAFA;
            color: #333333;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .container {
            max-w-4xl: 600px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            border: 1px solid #f0f0f0;
        }
        .header {
            background-color: #0088FF;
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .header p {
            color: rgba(255, 255, 255, 0.8);
            margin: 10px 0 0 0;
            font-size: 15px;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 20px;
        }
        .message {
            font-size: 15px;
            line-height: 1.6;
            color: #4B5563;
            margin-bottom: 30px;
        }
        .event-card {
            background: #F9FAFB;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #E5E7EB;
            margin-bottom: 30px;
        }
        .event-title {
            font-size: 20px;
            font-weight: 800;
            color: #111827;
            margin: 0 0 16px 0;
        }
        .event-detail {
            display: table;
            width: 100%;
            margin-bottom: 12px;
        }
        .event-detail:last-child {
            margin-bottom: 0;
        }
        .detail-label {
            display: table-cell;
            width: 35%;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #9CA3AF;
        }
        .detail-value {
            display: table-cell;
            font-size: 15px;
            font-weight: 600;
            color: #1F2937;
        }
        .call-to-action {
            text-align: center;
            margin: 40px 0;
        }
        .btn {
            display: inline-block;
            background-color: #0088FF;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 8px;
        }
        .footer {
            text-align: center;
            padding: 30px;
            background-color: #F9FAFB;
            border-top: 1px solid #F3F4F6;
        }
        .footer p {
            margin: 0;
            font-size: 13px;
            color: #9CA3AF;
        }
        .footer a {
            color: #0088FF;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #FAFAFA; width: 100%;">
        <tr>
            <td align="center" style="padding: 40px 15px;">
                <table class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto;">
                    <!-- Header -->
                    <tr>
                        <td class="header">
                            <h1>Vos Billets sont Prêts !</h1>
                            <p>Merci pour votre réservation sur Eventify</p>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td class="content">
                            <div class="greeting">Bonjour {{ $reservation->user->name ?? 'Cher participant' }},</div>
                            
                            <div class="message">
                                Votre paiement a été confirmé avec succès. Vous trouverez ci-joint vos billets officiels au format PDF. Assurez-vous de les conserver et de les présenter (sur téléphone ou imprimés) à l'entrée de l'événement.
                            </div>
                            
                            <!-- Event Details Card -->
                            <div class="event-card">
                                <h2 class="event-title">{{ $reservation->evenement->titre ?? 'Événement' }}</h2>
                                
                                <div class="event-detail">
                                    <div class="detail-label">Date</div>
                                    <div class="detail-value">
                                        {{ \Carbon\Carbon::parse($reservation->evenement->date_debut)->translatedFormat('d F Y à H:i') }}
                                    </div>
                                </div>
                                
                                <div class="event-detail">
                                    <div class="detail-label">Lieu</div>
                                    <div class="detail-value">
                                        {{ $reservation->evenement->lieu ?? 'Lieu non spécifié' }}<br>
                                        <span style="font-size: 13px; color: #6B7280; font-weight: 500;">{{ $reservation->evenement->ville ?? '' }}</span>
                                    </div>
                                </div>
                                
                                <div class="event-detail">
                                    <div class="detail-label">Billets</div>
                                    <div class="detail-value">{{ $reservation->nb_tickets }} place(s)</div>
                                </div>
                                
                                <div class="event-detail">
                                    <div class="detail-label">Référence</div>
                                    <div class="detail-value" style="font-family: monospace;">{{ $reservation->reference }}</div>
                                </div>
                            </div>
                            
                            <div class="message" style="margin-top: 10px; font-size: 14px;">
                                <strong>💡 Astuce :</strong> Vous pouvez également retrouver ces billets à tout moment depuis votre espace personnel sur la plateforme.
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td class="footer">
                            <p>Besoin d'aide ? Consultez notre <a href="#">centre d'assistance</a>.</p>
                            <p style="margin-top: 10px;">&copy; {{ date('Y') }} Eventify. Tous droits réservés.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
