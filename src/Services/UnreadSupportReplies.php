<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class UnreadSupportReplies
{
    /**
     * Tickets created by the user with a newer public reply from someone else.
     *
     * @return Collection<int, SupportTicket>
     */
    public function forUser(?Authenticatable $user, int $limit = 10): Collection
    {
        if ($user === null || ! FilamentAssistance::access()->canUseAssistance($user)) {
            return collect();
        }

        $latestReply = DB::table('support_messages')
            ->select('support_ticket_id')
            ->selectRaw('MAX(created_at) as latest_reply_at')
            ->where('is_internal', false)
            ->where('user_id', '!=', $user->getAuthIdentifier())
            ->groupBy('support_ticket_id');

        return SupportTicket::query()
            ->where('support_tickets.created_by', $user->getAuthIdentifier())
            ->joinSub($latestReply, 'latest_replies', function ($join): void {
                $join->on('support_tickets.id', '=', 'latest_replies.support_ticket_id');
            })
            ->where(function ($query): void {
                $query->whereNull('support_tickets.creator_last_read_at')
                    ->orWhereColumn('latest_replies.latest_reply_at', '>', 'support_tickets.creator_last_read_at');
            })
            ->orderByDesc('latest_replies.latest_reply_at')
            ->select('support_tickets.*')
            ->limit($limit)
            ->get();
    }

    public function markCreatorRead(SupportTicket $ticket, ?Authenticatable $user): void
    {
        if (! $ticket->isCreatedBy($user)) {
            return;
        }

        $ticket->forceFill(['creator_last_read_at' => now()])->saveQuietly();
    }
}
