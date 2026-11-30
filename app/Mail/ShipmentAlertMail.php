<?php

namespace App\Mail;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShipmentAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $alertTitle,
        public readonly string $alertMessage,
        public readonly ?Shipment $shipment = null
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[CargoTrace] ' . $this->alertTitle
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.shipment-alert'
        );
    }
}
