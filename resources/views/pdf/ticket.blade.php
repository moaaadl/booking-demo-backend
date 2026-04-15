<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Billet Officiel — {{ $reservation->reference }}</title>
    <style>
        /* ── Reset ───────────────────────────────────────── */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background: #f0f4ff;
            color: #1a1a2e;
            font-size: 13px;
        }

        /* ── Page wrapper ────────────────────────────────── */
        .page {
            width: 750px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #dde3f0;
        }

        /* ── HEADER ──────────────────────────────────────── */
        .header {
            background: #1a1a2e;
            padding: 0;
            position: relative;
            overflow: hidden;
        }
        .header-inner {
            padding: 34px 40px 28px 40px;
            position: relative;
        }
        /* Decorative circles */
        .deco-circle-1 {
            position: absolute;
            top: -40px;
            right: -40px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.15);
        }
        .deco-circle-2 {
            position: absolute;
            bottom: -60px;
            right: 120px;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.10);
        }

        /* Logo row */
        .logo-row {
            margin-bottom: 24px;
        }
        .logo-text {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #ffffff;
        }
        .logo-text span {
            color: #6366f1;
        }
        .logo-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            margin-left: 3px;
            vertical-align: middle;
            margin-bottom: 4px;
        }
        .logo-tagline {
            font-size: 9px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.4);
            margin-top: 2px;
        }

        /* Badge */
        .official-badge {
            display: inline-block;
            background: #10b981;
            color: #ffffff;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 16px;
        }

        /* Event name */
        .event-name {
            font-size: 28px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.15;
            margin-bottom: 6px;
            max-width: 500px;
        }
        .event-category {
            font-size: 11px;
            color: rgba(255,255,255,0.5);
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* ── TEAR LINE ───────────────────────────────────── */
        .tear-line {
            border: none;
            border-top: 2px dashed #dde3f0;
            margin: 0;
        }

        /* ── BODY: 2-column layout ───────────────────────── */
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .body-left {
            width: 63%;
            padding: 32px 36px;
            vertical-align: top;
            border-right: 2px dashed #dde3f0;
        }
        .body-right {
            width: 37%;
            padding: 32px 24px;
            vertical-align: top;
            text-align: center;
            background: #fafbff;
        }

        /* ── Info grid ───────────────────────────────────── */
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .info-cell {
            padding-bottom: 22px;
            vertical-align: top;
            width: 50%;
        }
        .info-label {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 5px;
        }
        .info-value {
            font-size: 14px;
            font-weight: 700;
            color: #1a1a2e;
            line-height: 1.3;
        }
        .info-value.mono {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            color: #6366f1;
            letter-spacing: 0.5px;
        }
        .info-value.price {
            font-size: 20px;
            color: #10b981;
        }

        /* ── Divider ─────────────────────────────────────── */
        .section-divider {
            border: none;
            border-top: 1px solid #f0f0f8;
            margin: 4px 0 20px 0;
        }

        /* ── Per-ticket rows ─────────────────────────────── */
        .tickets-section-title {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 10px;
        }
        .ticket-row {
            background: #f5f7ff;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 7px;
            border-left: 3px solid #6366f1;
        }
        .ticket-row-num {
            font-size: 10px;
            font-weight: 700;
            color: #6366f1;
            letter-spacing: 0.5px;
        }
        .ticket-row-ref {
            font-size: 11px;
            font-weight: 600;
            color: #374151;
            font-family: 'Courier New', Courier, monospace;
        }
        .ticket-status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .badge-valid { background: #d1fae5; color: #065f46; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }

        /* ── QR section ──────────────────────────────────── */
        .qr-label {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 14px;
        }
        .qr-box {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            display: inline-block;
        }
        .qr-image {
            width: 140px;
            height: 140px;
            display: block;
            margin: 0 auto;
        }
        .no-qr {
            width: 140px;
            height: 140px;
            background: #f3f4f6;
            border-radius: 8px;
            display: block;
            margin: 0 auto;
            line-height: 140px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
        }
        .qr-ref {
            font-size: 11px;
            font-weight: 800;
            color: #374151;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            font-family: 'Courier New', Courier, monospace;
        }
        .qr-scan-hint {
            font-size: 8.5px;
            color: #9ca3af;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Vertical info pills in right column */
        .right-info-pill {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px 14px;
            margin-top: 14px;
            text-align: left;
        }
        .right-info-pill .pill-label {
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 3px;
        }
        .right-info-pill .pill-value {
            font-size: 12px;
            font-weight: 700;
            color: #1a1a2e;
        }

        /* ── FOOTER BANNER ───────────────────────────────── */
        .footer-banner {
            background: #1a1a2e;
            padding: 16px 40px;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-left {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.5);
            vertical-align: middle;
        }
        .footer-left span {
            color: #ffffff;
        }
        .footer-right {
            text-align: right;
            font-size: 9px;
            color: rgba(255,255,255,0.35);
            vertical-align: middle;
        }

        /* ── WATERMARK ───────────────────────────────────── */
        .watermark {
            position: absolute;
            bottom: 60px;
            right: 36px;
            font-size: 7px;
            letter-spacing: 1px;
            color: rgba(99, 102, 241, 0.12);
            text-transform: uppercase;
            font-weight: 800;
            transform: rotate(-30deg);
            transform-origin: bottom right;
        }

    </style>
</head>
<body>
<div class="page">

    {{-- ══ HEADER ══ --}}
    <div class="header">
        <div class="header-inner">
            <div class="deco-circle-1"></div>
            <div class="deco-circle-2"></div>

            {{-- Logo --}}
            <div class="logo-row">
                <div class="logo-text">
                    Event<span>ify</span><span class="logo-dot"></span>
                </div>
                <div class="logo-tagline">Plateforme d'événements au Maroc</div>
            </div>

            {{-- Badge + Event title --}}
            <div class="official-badge">✦ Billet Officiel</div>
            <div class="event-name">
                {{ $reservation->evenement->titre ?? 'Événement' }}
            </div>
            @if($reservation->evenement->categorie)
                <div class="event-category">{{ $reservation->evenement->categorie->nom }}</div>
            @endif
        </div>
    </div>

    {{-- ══ TEAR LINE ══ --}}
    <hr class="tear-line"/>

    {{-- ══ BODY ══ --}}
    <table class="body-table">
        <tr>
            {{-- LEFT — event details + ticket list --}}
            <td class="body-left">

                {{-- Main info grid --}}
                <table class="info-grid">
                    <tr>
                        <td class="info-cell">
                            <div class="info-label">Titulaire</div>
                            <div class="info-value">{{ $reservation->user->name ?? 'Participant' }}</div>
                        </td>
                        <td class="info-cell">
                            <div class="info-label">Date de l'événement</div>
                            <div class="info-value">
                                {{ $reservation->evenement->date_debut
                                    ? \Carbon\Carbon::parse($reservation->evenement->date_debut)->translatedFormat('d M Y')
                                    : '—' }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="info-cell">
                            <div class="info-label">Heure</div>
                            <div class="info-value">
                                {{ $reservation->evenement->date_debut
                                    ? \Carbon\Carbon::parse($reservation->evenement->date_debut)->format('H:i')
                                    : '—' }}
                            </div>
                        </td>
                        <td class="info-cell">
                            <div class="info-label">Lieu</div>
                            <div class="info-value">
                                {{ $reservation->evenement->lieu ?? '—' }}<br>
                                <span style="font-size:11px;color:#6b7280;font-weight:500;">
                                    {{ $reservation->evenement->ville ?? '' }}
                                </span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="info-cell">
                            <div class="info-label">Nombre de billets</div>
                            <div class="info-value">{{ $reservation->nb_tickets }} billet(s)</div>
                        </td>
                        <td class="info-cell">
                            <div class="info-label">Montant total</div>
                            <div class="info-value price">
                                {{ number_format($reservation->montant_total, 2) }} MAD
                            </div>
                        </td>
                    </tr>
                </table>

                {{-- Reference --}}
                <hr class="section-divider"/>
                <div class="info-label">Référence de réservation</div>
                <div class="info-value mono" style="margin-top:5px;font-size:15px;">
                    {{ $reservation->reference }}
                </div>

                {{-- Per-ticket breakdown --}}
                @if($reservation->tickets && $reservation->tickets->count() > 0)
                    <hr class="section-divider" style="margin-top:20px;"/>
                    <div class="tickets-section-title">Détail des billets</div>
                    @foreach($reservation->tickets as $i => $ticket)
                        <div class="ticket-row">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <div class="ticket-row-num">Billet {{ $i + 1 }} / {{ $reservation->tickets->count() }}</div>
                                        <div class="ticket-row-ref">{{ $ticket->numero }}</div>
                                    </td>
                                    <td style="text-align:right;vertical-align:middle;">
                                        @if($ticket->statut === 'valide')
                                            <span class="ticket-status-badge badge-valid">✓ Valide</span>
                                        @else
                                            <span class="ticket-status-badge badge-cancelled">Annulé</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    @endforeach
                @endif

                <div class="watermark">EVENTIFY &bull; BILLET OFFICIEL</div>
            </td>

            {{-- RIGHT — QR + summary pills --}}
            <td class="body-right">
                <div class="qr-label">Scan à l'entrée</div>

                <div class="qr-box">
                    @if($reservation->qr_code)
                        <img src="{{ $reservation->qr_code }}" class="qr-image" alt="QR Code"/>
                    @else
                        <div class="no-qr">QR Code</div>
                    @endif
                </div>

                <div class="qr-ref">{{ $reservation->reference }}</div>
                <div class="qr-scan-hint">Présenter à l'entrée</div>

                {{-- Summary pills --}}
                <div class="right-info-pill">
                    <div class="pill-label">Statut</div>
                    <div class="pill-value" style="color:{{ $reservation->statut === 'confirme' ? '#059669' : ($reservation->statut === 'annule' ? '#dc2626' : '#d97706') }};">
                        @if($reservation->statut === 'confirme') ✓ Confirmé
                        @elseif($reservation->statut === 'annule') ✗ Annulé
                        @else ⏳ En attente
                        @endif
                    </div>
                </div>

                <div class="right-info-pill">
                    <div class="pill-label">Date d'achat</div>
                    <div class="pill-value">
                        {{ $reservation->created_at
                            ? \Carbon\Carbon::parse($reservation->created_at)->format('d/m/Y')
                            : '—' }}
                    </div>
                </div>

                <div class="right-info-pill">
                    <div class="pill-label">Prix / billet</div>
                    <div class="pill-value">
                        {{ $reservation->nb_tickets > 0
                            ? number_format($reservation->montant_total / $reservation->nb_tickets, 2)
                            : '0.00' }} MAD
                    </div>
                </div>
            </td>
        </tr>
    </table>

    {{-- ══ FOOTER BANNER ══ --}}
    <div class="footer-banner">
        <table class="footer-table">
            <tr>
                <td class="footer-left">
                    <span>Eventify</span> &bull; Billet officiel non transférable
                </td>
                <td class="footer-right">
                    eventify.ma &bull; {{ date('Y') }}
                </td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
