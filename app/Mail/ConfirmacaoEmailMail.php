<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * R.F. 02 / RN04 – e-mail com o link de confirmação do autocadastro.
 * Comprova que quem se cadastrou tem acesso à caixa do e-mail corporativo informado.
 */
class ConfirmacaoEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Usuario $usuario, public string $link)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'MR Biblioteca – confirme seu e-mail');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.confirmacao-email', with: [
            'minutos' => (int) config('biblioteca.verificacao_minutos'),
        ]);
    }
}
