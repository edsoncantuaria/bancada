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
            subject: 'Convite para a equipe da '.$this->convite->loja->nome.' na Bancada',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.convite-equipe',
            with: [
                'convite' => $this->convite,
                'url' => route('convite.show', $this->convite->token),
            ],
        );
    }
}
