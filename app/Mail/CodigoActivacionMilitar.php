<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodigoActivacionMilitar extends Mailable
{
    public function __construct(public string $codigo, public int $minutos) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Código de verificación para activar su cuenta');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo-activacion-militar');
    }
}
