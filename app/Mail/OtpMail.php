<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PreReserva;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Fecha de la reserva formateada para mostrar en la vista.
     */
    public string $fechaFormateada;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public PreReserva $preReserva,
        public string $codigoPlano,
        public int $ttlOtp,
    ) {
        // Gracias al cast 'fecha' => 'date' del modelo,
        // ya disponemos de una instancia Carbon.
        $this->fechaFormateada = $preReserva->fecha->format('d/m/Y');
    }

    /**
     * Asunto del correo.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sistema de Reserva de Fichas - Código OTP',
        );
    }

    /**
     * Vista que renderiza el correo.
     */
    public function content(): Content
{
    return new Content(
        view: 'admin.emails.prereserva.otp',
    );
}

    /**
     * Archivos adjuntos.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}