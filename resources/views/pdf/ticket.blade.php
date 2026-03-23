<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Ticket - {{ $reservation->reference }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 30px;
            background-color: #ffffff;
        }
        .ticket-wrapper {
            background-color: #ffffff;
            border-radius: 12px;
            width: 100%;
            margin: 0 auto;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        table.layout-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        td {
            vertical-align: top;
        }
        .left-col {
            width: 65%;
            padding: 0;
        }
        .left-content {
            padding: 40px;
        }
        .right-col {
            width: 35%;
            padding: 40px 20px;
            border-left: 2px dashed #e5e7eb;
            text-align: center;
        }
        
        .brand {
            color: #2563eb;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .title {
            font-size: 26px;
            font-weight: 800;
            color: #111827;
            margin: 0 0 30px 0;
            line-height: 1.2;
        }
        
        .info-grid {
            width: 100%;
            margin-bottom: 25px;
            table-layout: fixed;
        }
        .info-grid td {
            padding-bottom: 20px;
        }
        .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 800;
            letter-spacing: 0.8px;
            margin: 0 0 6px 0;
        }
        .value {
            font-size: 15px;
            color: #111827;
            font-weight: 800;
            margin: 0;
        }
        
        .reference-section {
            margin-top: 10px;
        }
        
        .footer-banner {
            background-color: #2563eb;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            padding: 14px 40px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        
        .qr-image {
            width: 100%;
            max-width: 140px;
            height: auto;
            margin: 0 auto 15px auto;
            display: block;
        }
        .qr-ref {
            font-size: 11px;
            color: #6b7280;
            font-weight: 800;
            margin: 0 0 5px 0;
        }
        .qr-scan {
            font-size: 9px;
            color: #9ca3af;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="ticket-wrapper">
        <table class="layout-table">
            <tr>
                <td class="left-col">
                    <div class="left-content">
                        <div class="brand">EVENTIFY</div>
                        <h1 class="title">{{ $reservation->evenement->titre ?? 'Event Ticket' }}</h1>
                        
                        <table class="info-grid">
                            <tr>
                                <td>
                                    <p class="label">Attendee</p>
                                    <p class="value">{{ $reservation->user->name ?? 'Guest' }}</p>
                                </td>
                                <td>
                                    <p class="label">Date</p>
                                    <p class="value">{{ $reservation->evenement->date_debut ? \Carbon\Carbon::parse($reservation->evenement->date_debut)->format('M d, Y') : '' }}</p>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <p class="label">Tickets</p>
                                    <p class="value">{{ $reservation->nb_tickets }} Passes</p>
                                </td>
                                <td>
                                    <p class="label">Total</p>
                                    <p class="value">{{ number_format($reservation->montant_total, 2) }} MAD</p>
                                </td>
                            </tr>
                        </table>
                        
                        <div class="reference-section">
                            <p class="label">Reference</p>
                            <p class="value">{{ $reservation->reference }}</p>
                        </div>
                    </div>
                    
                    <div class="footer-banner">
                        ENTRÉE STANDARD &bull; ACCÈS COMPLET À L'ÉVÉNEMENT
                    </div>
                </td>
                
                <td class="right-col">
                    @if($reservation->qr_code)
                        <img src="{{ $reservation->qr_code }}" class="qr-image" alt="QR Code">
                    @endif
                    <p class="qr-ref">#{{ $reservation->reference }}</p>
                    <p class="qr-scan">SCAN AT<br>ENTRANCE</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
