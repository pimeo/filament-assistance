<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportTicketStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SupportTicket $ticket,
        public SupportTicketStatus $fromStatus,
        public SupportTicketStatus $toStatus,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('filament-assistance::assistance.mail.status.subject', ['title' => $this->ticket->title]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'filament-assistance::mail.ticket-status',
            with: [
                'ticket' => $this->ticket,
                'fromLabel' => $this->fromStatus->getLabel(),
                'toLabel' => $this->toStatus->getLabel(),
                'url' => FilamentAssistance::ticketUrl($this->ticket),
            ],
        );
    }
}
