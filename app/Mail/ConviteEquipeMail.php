<?php

namespace App\Mail;

use App\Models\Convite;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConviteEquipeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Convite $convite) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Invitation to the :shop team on Bancada', ['shop' => $this->convite->loja->nome]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.convite-equipe',
            with: [
                'convite' => $this->convite,
                'url' => $this->convite->link(),
            ],
        );
    }
}
