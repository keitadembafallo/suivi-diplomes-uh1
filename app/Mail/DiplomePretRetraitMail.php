<?php

namespace App\Mail;

use App\Models\Diplome;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DiplomePretRetraitMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Diplome $diplome,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre diplôme est disponible pour retrait',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.diplomes.pret-retrait',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
