<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecuperacionPasswordMail extends Mailable
{
    use Queueable;

    public function __construct(public Usuario $usuario, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recuperación de contraseña');
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.recuperacion',
            with: [
                'nombre' => $this->usuario->user_name,
                'url' => $this->url,
                'minutos' => config('gestion.reset_token_minutes'),
            ],
        );
    }
}
