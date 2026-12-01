<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Mail\SupportTicketCreatedMail;
use Pimeo\FilamentAssistance\Mail\SupportTicketMessageMail;
use Pimeo\FilamentAssistance\Mail\SupportTicketStatusChangedMail;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportNotifier
{
    /** New ticket → every agent except the creator. */
    public function ticketCreated(SupportTicket $ticket): void
    {
        $ticket->loadMissing('creator');

        FilamentAssistance::access()->agentsQuery()
            ->where((new (FilamentAssistance::userModel()))->getKeyName(), '!=', $ticket->created_by)
            ->get()
            ->each(fn (Model $agent) => $this->send($agent, new SupportTicketCreatedMail($ticket)));
    }

    /** Public message → creator + assignee, minus the author. Internal notes never mail. */
    public function messageCreated(SupportMessage $message, Authenticatable $actor): void
    {
        if ($message->is_internal) {
            return;
        }

        $ticket = $message->ticket()->with(['creator', 'assignee'])->firstOrFail();

        foreach ($this->creatorAndAssignee($ticket, $actor) as $recipient) {
            $this->send($recipient, new SupportTicketMessageMail($ticket, $message));
        }
    }

    public function statusChanged(
        SupportTicket $ticket,
        SupportTicketStatus $from,
        SupportTicketStatus $to,
        Authenticatable $actor,
    ): void {
        if ($from === $to) {
            return;
        }

        $ticket->loadMissing(['creator', 'assignee']);

        foreach ($this->creatorAndAssignee($ticket, $actor) as $recipient) {
            $this->send($recipient, new SupportTicketStatusChangedMail($ticket, $from, $to));
        }
    }

    /**
     * @return list<Model>
     */
    private function creatorAndAssignee(SupportTicket $ticket, Authenticatable $actor): array
    {
        return collect([$ticket->creator, $ticket->assignee])
            ->filter()
            ->unique(fn (Model $user): string => (string) $user->getKey())
            ->reject(fn (Model $user): bool => (string) $user->getKey() === (string) $actor->getAuthIdentifier())
            ->values()
            ->all();
    }

    private function send(Model $recipient, Mailable $mail): void
    {
        if (! config('filament-assistance.mail.enabled', true)) {
            return;
        }

        $pending = Mail::to($recipient);

        config('filament-assistance.mail.queue', false)
            ? $pending->queue($mail)
            : $pending->send($mail);
    }
}
