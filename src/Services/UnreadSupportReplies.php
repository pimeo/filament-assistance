<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Models\SupportTicketRead;

class UnreadSupportReplies
{
    /**
     * Tickets the user created or is assigned to, with a newer public reply from someone else.
     *
     * @return Collection<int, SupportTicket>
     */
    public function forUser(?Authenticatable $user, int $limit = 10): Collection
    {
        if ($user === null || ! $this->canTrack($user)) {
            return collect();
        }

        return SupportTicket::query()
            ->visibleTo($user)
            ->unreadFor($user)
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }

    public function countForUser(?Authenticatable $user): int
    {
        if ($user === null || ! $this->canTrack($user)) {
            return 0;
        }

        return SupportTicket::query()->visibleTo($user)->unreadFor($user)->count();
    }

    /** Marks the whole thread as read by the user, now. */
    public function markRead(SupportTicket $ticket, ?Authenticatable $user): void
    {
        if ($user === null) {
            return;
        }

        $now = now();

        SupportTicketRead::query()->updateOrCreate(
            ['support_ticket_id' => $ticket->getKey(), 'user_id' => $user->getAuthIdentifier()],
            ['last_read_at' => $now],
        );

        // Legacy column, kept in sync for apps that still read it.
        if ($ticket->isCreatedBy($user)) {
            $ticket->forceFill(['creator_last_read_at' => $now])->saveQuietly();
        }
    }

    /** @deprecated Use markRead(), which tracks every participant. */
    public function markCreatorRead(SupportTicket $ticket, ?Authenticatable $user): void
    {
        $this->markRead($ticket, $user);
    }

    private function canTrack(Authenticatable $user): bool
    {
        return FilamentAssistance::access()->canUseAssistance($user)
            || FilamentAssistance::access()->isAgent($user);
    }
}
