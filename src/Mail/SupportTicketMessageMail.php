<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportTicketMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SupportTicket $ticket,
        public SupportMessage $supportMessage,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('filament-assistance::assistance.mail.message.subject', ['title' => $this->ticket->title]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'filament-assistance::mail.ticket-message',
            with: [
                'ticket' => $this->ticket,
                'excerpt' => Str::limit(strip_tags($this->supportMessage->body), 200),
                'url' => FilamentAssistance::ticketUrl($this->ticket),
            ],
        );
    }
}
