<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $code,
        public int $expiresInMinutes = 10,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu código de verificación — LaU',
        );
    }

    public function content(): Content
    {
        $emitido = now();
        $expira  = $emitido->copy()->addMinutes($this->expiresInMinutes);

        return new Content(
            view: 'emails.verification-code',
            with: [
                'codigo'  => $this->code,
                'email'   => $this->user->email,
                'nombre'  => $this->user->name ?? $this->user->nombre ?? 'estudiante',
                'minutos' => $this->expiresInMinutes,
                'emitido' => $emitido->format('d M, g:i a'),
                'expira'  => $expira->format('g:i a'),
            ],
        );
    }
}
