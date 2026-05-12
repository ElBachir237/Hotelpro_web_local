<?php

namespace App\Mail;

use App\Models\Relogement;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RelogementNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public Relogement $relogement
    ) {
        $this->reservation->loadMissing(['hotel', 'room', 'roomType']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Changement de chambre – ' . $this->reservation->hotel->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.relogement-notification',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
