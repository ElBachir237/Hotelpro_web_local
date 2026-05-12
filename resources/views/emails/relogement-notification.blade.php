<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changement de chambre</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: {{ $reservation->hotel->primary_color ?? '#1a4b8c' }}; color: #fff; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { padding: 24px; background: #f9f9f9; border: 1px solid #eee; border-top: none; border-radius: 0 0 8px 8px; }
        .highlight { background: #fff3cd; padding: 12px; border-radius: 6px; margin: 16px 0; }
        .info-row { margin: 8px 0; }
        .footer { margin-top: 24px; padding-top: 16px; border-top: 1px solid #ddd; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        @if($reservation->hotel->logo_url)
            <img src="{{ $reservation->hotel->logo_url }}" alt="{{ $reservation->hotel->name }}" style="max-height: 50px;">
        @else
            <h1 style="margin: 0;">{{ $reservation->hotel->name }}</h1>
        @endif
    </div>
    <div class="content">
        <p>Bonjour {{ $reservation->client_full_name ?? 'Client' }},</p>
        <p>Nous vous informons qu’en raison d’un incident, nous avons dû procéder à un <strong>changement de chambre</strong> pour votre confort et votre sécurité.</p>

        <div class="highlight">
            <strong>Motif :</strong> {{ $relogement->reason }}
        </div>

        <p><strong>Votre nouvelle chambre :</strong></p>
        <ul>
            <li><strong>Chambre n° {{ $reservation->room->room_number ?? '-' }}</strong></li>
            <li><strong>à l'étage n° {{ $reservation->room->floor ?? '-' }}</strong></li>
            <li>Type : {{ $reservation->roomType->name ?? '-' }}</li>
            <li>Date du changement : {{ $relogement->moved_at->format('d/m/Y à H:i') }}</li>
        </ul>

        <p>Notre équipe reste à votre disposition pour vous accompagner lors de ce transfert. Nous nous excusons pour la gêne occasionnée et vous remercions de votre compréhension.</p>

        <div class="footer">
            <p><strong>{{ $reservation->hotel->name }}</strong></p>
            @if($reservation->hotel->address)<p>{{ $reservation->hotel->address }}</p>@endif
            @if($reservation->hotel->phone)<p>Tél. : {{ $reservation->hotel->phone }}</p>@endif
            @if($reservation->hotel->email)<p>Email : {{ $reservation->hotel->email }}</p>@endif
        </div>
        <div class="footer-links">
                <p style="margin: 0; font-size: 12px; color: #9ca3af;">
                    HotelPro - Logiciel Africain de Gestion Hôtelière<br>
                    <a href="http://www.hotelproafrica.com" target="_blank">www.hotelproafrica.com</a>
                </p>
        </div>
    </div>
</body>
</html>
