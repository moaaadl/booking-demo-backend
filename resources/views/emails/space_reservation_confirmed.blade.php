<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #333; }
        .container { width: 80%; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
        .header { text-align: center; border-bottom: 2px solid #3498db; padding-bottom: 20px; margin-bottom: 20px; }
        .content { margin-bottom: 30px; }
        .footer { text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eee; padding-top: 20px; }
        .button { background-color: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🎉 Votre réservation est confirmée !</h2>
        </div>
        <div class="content">
            <p>Bonjour,</p>
            <p>Nous avons le plaisir de vous confirmer que votre réservation pour l'espace <strong>{{ $reservation->espace->title }}</strong> a été effectuée avec succès.</p>
            
            <h3>Détails de la réservation :</h3>
            <ul>
                <li><strong>Référence :</strong> {{ $reservation->reference }}</li>
                <li><strong>Date de début :</strong> {{ $reservation->date_debut }}</li>
                <li><strong>Date de fin :</strong> {{ $reservation->date_fin }}</li>
                <li><strong>Montant total :</strong> {{ number_format($reservation->montant_total, 2) }} MAD</li>
            </ul>
            
            <p>L'organisateur a été informé de votre confirmation.</p>
        </div>
        <div class="footer">
            <p>Merci d'utiliser Eventify !</p>
        </div>
    </div>
</body>
</html>
